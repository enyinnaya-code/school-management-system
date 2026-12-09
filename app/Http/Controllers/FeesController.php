<?php

namespace App\Http\Controllers;

use App\Models\AppSetting as S;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Services\Fees\FeeService;
use App\Services\Fees\PaystackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * School fees as parents see them: what is owed, pay online with Paystack, pay by bank transfer and upload the
 * proof, history and receipts.
 */
class FeesController extends Controller
{
    public function __construct(private FeeService $fees, private PaystackService $paystack)
    {
    }

    private function bankAccounts(): array
    {
        return array_values(array_filter(S::json('bank_accounts'), fn ($a) => !empty($a['number'])));
    }

    /** Parents (and admins acting for a parent) may pay an invoice. */
    private function mayPay(FeeInvoice $invoice): bool
    {
        $u = Auth::user();

        return $u->user_type == 5
            ? DB::table('parent_student')->where('parent_id', $u->id)->where('student_id', $invoice->student_id)->exists()
            : in_array($u->user_type, [1, 2, 6]);
    }

    public function pay()
    {
        $user = Auth::user();
        if (in_array($user->user_type, [1, 2, 6, 7, 8, 11])) {
            return redirect()->route('fees.admin.overview');
        }

        abort_unless(in_array($user->user_type, [4, 5]), 403);
        $wards = $user->user_type == 5 ? $this->fees->wardsOf($user) : collect([$user]);
        $invoices = FeeInvoice::with(['items', 'term', 'schoolClass', 'payments'])
            ->whereIn('student_id', $wards->pluck('id'))->orderByDesc('term_id')->get()->groupBy('student_id');

        return view('fees.pay', [
            'wards' => $wards,
            'invoices' => $invoices,
            'canPay' => $user->user_type == 5,
            'paystackReady' => PaystackService::configured(),
            'banks' => $this->bankAccounts(),
            'instructions' => S::get('fee_instructions'),
        ]);
    }

    public function invoice(FeeInvoice $invoice)
    {
        abort_unless($this->fees->canView(Auth::user(), $invoice), 403);
        $invoice->load(['items', 'term', 'schoolClass', 'student', 'payments' => fn ($q) => $q->latest()]);

        return view('fees.invoice', [
            'invoice' => $invoice,
            'canPay' => $this->mayPay($invoice),
            'paystackReady' => PaystackService::configured(),
            'banks' => $this->bankAccounts(),
            'instructions' => S::get('fee_instructions'),
        ]);
    }

    public function history()
    {
        $user = Auth::user();
        abort_unless(in_array($user->user_type, [4, 5]), 403);
        $studentIds = $user->user_type == 5 ? $this->fees->wardsOf($user)->pluck('id') : collect([$user->id]);

        return view('fees.history', [
            'payments' => FeePayment::with(['invoice.term', 'student'])->whereIn('student_id', $studentIds)->latest()->paginate(20),
        ]);
    }

    /* ---------------------------------------------------------------- Paystack */

    public function paystack(Request $request, FeeInvoice $invoice)
    {
        abort_unless($this->mayPay($invoice), 403);
        if (!PaystackService::configured()) {
            return back()->with('error', 'Online payment is not available yet. Please pay by bank transfer.');
        }
        $data = $request->validate(['amount' => 'required|numeric|min:100|max:' . max(100, $invoice->balance)]);
        abort_if($invoice->balance <= 0, 422, 'This invoice is already fully paid.');

        $payment = FeePayment::create([
            'invoice_id' => $invoice->id, 'student_id' => $invoice->student_id, 'payer_id' => Auth::id(),
            'amount' => round($data['amount'], 2), 'method' => 'paystack', 'status' => 'pending',
            'reference' => $this->fees->newReference('PSK'),
        ]);

        $email = filter_var(Auth::user()->email, FILTER_VALIDATE_EMAIL) ? Auth::user()->email : (S::get('smtp_from') ?: 'payments@' . parse_url(url('/'), PHP_URL_HOST) . '.com');

        try {
            $url = $this->paystack->initialize($payment, $email, route('fees.paystack.callback'));
        } catch (\Throwable $e) {
            $payment->update(['status' => 'failed', 'note' => $e->getMessage()]);

            return back()->with('error', 'We could not open the payment page. Please try again, or pay by bank transfer. (' . $e->getMessage() . ')');
        }

        return redirect()->away($url);
    }

    /** Paystack sends the parent's browser back here after paying (or giving up). */
    public function callback(Request $request)
    {
        $reference = (string) ($request->query('reference') ?: $request->query('trxref'));
        $payment = FeePayment::where('reference', $reference)->first();
        abort_unless($payment, 404);

        $this->settle($payment);
        $payment->refresh();

        $message = match ($payment->status) {
            'successful' => ['success', 'Payment received. Thank you! Your receipt is ready below.'],
            'failed' => ['error', 'The payment did not go through, so you have not been charged. You can try again.'],
            default => ['info', 'We are still waiting for your bank to confirm the payment. It will show here as soon as it arrives.'],
        };

        if (!Auth::check()) {
            return redirect()->route('login')->with('info', 'Your payment was ' . ($payment->status === 'successful' ? 'received' : 'recorded') . '. Sign in to see your receipt.');
        }

        return redirect()->route('fees.invoice', $payment->invoice_id)->with($message[0], $message[1]);
    }

    /** Paystack tells us directly too, so a payment is recorded even if the parent closes the browser early. */
    public function webhook(Request $request)
    {
        if (!$this->paystack->validSignature($request->getContent(), $request->header('x-paystack-signature'))) {
            return response('invalid signature', 401);
        }
        $event = $request->input('event');
        $reference = $request->input('data.reference');

        if ($event === 'charge.success' && $reference && ($payment = FeePayment::where('reference', $reference)->first())) {
            $this->settle($payment);
        }

        return response('ok', 200);
    }

    /** Ask Paystack what happened and record it (safe to call any number of times). */
    private function settle(FeePayment $payment): void
    {
        if ($payment->method !== 'paystack' || in_array($payment->status, ['successful', 'rejected'], true)) {
            return;
        }
        try {
            [$ok, $data] = $this->paystack->verify($payment->reference);
        } catch (\Throwable $e) {
            return; // cannot reach Paystack right now: stays pending, the webhook or a refresh will finish it
        }

        if ($ok) {
            $paidKobo = (int) ($data['amount'] ?? 0);
            if ($paidKobo !== (int) round(((float) $payment->amount) * 100)) {
                $payment->update(['status' => 'failed', 'note' => 'Amount mismatch: Paystack reports ' . ($paidKobo / 100) . ', expected ' . $payment->amount, 'gateway_response' => $data]);

                return;
            }
            $this->fees->markSuccessful($payment->id, null, $data);
        } elseif (in_array($data['status'] ?? '', ['failed', 'abandoned', 'reversed'], true)) {
            $payment->update(['status' => 'failed', 'gateway_response' => $data]);
        }
    }

    /* ---------------------------------------------------------------- bank transfer */

    public function transfer(Request $request, FeeInvoice $invoice)
    {
        abort_unless($this->mayPay($invoice), 403);
        abort_if($invoice->balance <= 0, 422, 'This invoice is already fully paid.');

        $data = $request->validate([
            'amount' => 'required|numeric|min:1|max:' . max(1, $invoice->balance),
            'transfer_date' => 'required|date|before_or_equal:today',
            'bank_name' => 'required|string|max:100',
            'depositor_name' => 'required|string|max:150',
            'note' => 'nullable|string|max:500',
            'proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'proof.required' => 'Please attach your proof of payment (a photo, screenshot or PDF of the receipt).',
            'proof.mimes' => 'The proof must be a JPG, PNG or PDF file.',
            'proof.max' => 'The proof file is too large (the limit is 5 MB).',
        ]);

        // the same transfer sent twice within minutes is one transfer
        $dup = FeePayment::where('invoice_id', $invoice->id)->where('payer_id', Auth::id())->where('method', 'bank_transfer')
            ->where('amount', round($data['amount'], 2))->whereDate('transfer_date', $data['transfer_date'])
            ->where('created_at', '>=', now()->subMinutes(10))->exists();
        if ($dup) {
            return redirect()->route('fees.invoice', $invoice)->with('success', 'We already have this transfer. The school will confirm it shortly.');
        }

        $path = $request->file('proof')->store('fee_proofs');

        FeePayment::create([
            'invoice_id' => $invoice->id, 'student_id' => $invoice->student_id, 'payer_id' => Auth::id(),
            'amount' => round($data['amount'], 2), 'method' => 'bank_transfer', 'status' => 'pending',
            'reference' => $this->fees->newReference('BT'), 'depositor_name' => $data['depositor_name'], 'bank_name' => $data['bank_name'],
            'transfer_date' => $data['transfer_date'], 'proof_path' => $path, 'note' => $data['note'] ?? null,
        ]);

        return redirect()->route('fees.invoice', $invoice)
            ->with('success', 'Thank you. We have your proof of payment. The school will confirm it, usually within one working day, and you will be told here.');
    }

    public function proof(FeePayment $payment)
    {
        $payment->loadMissing('invoice');
        abort_unless($payment->proof_path && $this->fees->canView(Auth::user(), $payment->invoice), 403);
        abort_unless(Storage::exists($payment->proof_path), 404);

        return Storage::download($payment->proof_path, 'proof-' . $payment->reference . '.' . pathinfo($payment->proof_path, PATHINFO_EXTENSION));
    }

    public function receipt(FeePayment $payment)
    {
        $payment->load(['invoice.items', 'invoice.term', 'invoice.schoolClass', 'student', 'payer']);
        abort_unless($payment->status === 'successful' && $this->fees->canView(Auth::user(), $payment->invoice), 403);

        return view('fees.receipt', ['p' => $payment]);
    }
}
