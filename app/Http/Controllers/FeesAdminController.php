<?php

namespace App\Http\Controllers;

use App\Models\AppSetting as S;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Services\Fees\FeeService;
use App\Services\Fees\PaystackService;
use App\Services\Messaging\EmailGateway;
use App\Services\Messaging\SmsGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Fees for the school office: set the fees, bill the students, confirm bank transfers, record cash, see who owes what.
 * Administrators and the bursar can change things; the principal's team can look.
 */
class FeesAdminController extends Controller
{
    public function __construct(private FeeService $fees)
    {
    }

    private function guard(bool $write = false): void
    {
        abort_unless(in_array(Auth::user()->user_type, $write ? [1, 2, 6] : [1, 2, 6, 7, 8, 11]), 403);
    }

    private function terms()
    {
        return Term::with('session')->orderByDesc('id')->get();
    }

    public function overview(Request $request)
    {
        $this->guard();
        $term = $this->terms()->firstWhere('id', (int) $request->query('term')) ?? $this->fees->currentTerm() ?? $this->terms()->first();

        $inv = FeeInvoice::where('term_id', $term?->id);
        $billed = (float) (clone $inv)->sum('total');
        $collected = (float) (clone $inv)->sum('paid');

        return view('fees.admin.overview', [
            'terms' => $this->terms(), 'term' => $term,
            'billed' => $billed, 'collected' => $collected, 'outstanding' => max(0, $billed - $collected),
            'counts' => (clone $inv)->select('status', DB::raw('count(*) c'))->groupBy('status')->pluck('c', 'status'),
            'pending' => FeePayment::where('status', 'pending')->where('method', 'bank_transfer')->count(),
            'recent' => FeePayment::with(['student', 'invoice'])->where('status', 'successful')->latest('paid_at')->limit(8)->get(),
            'byClass' => FeeInvoice::where('term_id', $term?->id)->with('schoolClass')->get()->groupBy('school_class_id')
                ->map(fn ($g) => ['name' => $g->first()->schoolClass?->name ?? '-', 'billed' => $g->sum('total'), 'paid' => $g->sum('paid'), 'students' => $g->count()])->sortBy('name')->values(),
            'paystackReady' => PaystackService::configured(),
            'canWrite' => in_array(Auth::user()->user_type, [1, 2, 6]),
        ]);
    }

    /* ---------------------------------------------------------------- fee structure */

    public function structure(Request $request)
    {
        $this->guard();
        $termId = (int) ($request->query('term') ?: ($this->fees->currentTerm()?->id));

        return view('fees.admin.structure', [
            'terms' => $this->terms(), 'termId' => $termId,
            'classes' => SchoolClass::orderBy('section_id')->orderBy('id')->get(),
            'items' => FeeStructure::with('schoolClass')->where('term_id', $termId)->orderByRaw('school_class_id IS NULL DESC')->orderBy('school_class_id')->orderBy('id')->get(),
            'canWrite' => in_array(Auth::user()->user_type, [1, 2, 6]),
        ]);
    }

    public function storeStructure(Request $request)
    {
        $this->guard(true);
        $d = $request->validate([
            'term_id' => 'required|exists:terms,id',
            'school_class_id' => 'nullable|exists:school_classes,id',
            'title' => 'required|string|max:120',
            'amount' => 'required|numeric|min:1|max:99999999',
        ]);
        $term = Term::findOrFail($d['term_id']);

        // adding the same fee line twice is one fee line
        $item = FeeStructure::firstOrCreate(
            ['term_id' => $term->id, 'school_class_id' => $d['school_class_id'] ?: null, 'title' => trim($d['title'])],
            ['session_id' => $term->session_id, 'amount' => round($d['amount'], 2), 'created_by' => Auth::id()]
        );
        if (!$item->wasRecentlyCreated) {
            $item->update(['amount' => round($d['amount'], 2)]);
        }

        return redirect()->route('fees.admin.structure', ['term' => $term->id])
            ->with('success', $item->wasRecentlyCreated ? 'Fee added. Generate invoices to bill students.' : 'That fee already existed, so its amount was updated.');
    }

    public function destroyStructure(FeeStructure $item)
    {
        $this->guard(true);
        $term = $item->term_id;
        $item->delete();

        return redirect()->route('fees.admin.structure', ['term' => $term])->with('success', 'Fee removed. Invoices already created keep their amounts.');
    }

    /* ---------------------------------------------------------------- invoices */

    public function invoices(Request $request)
    {
        $this->guard();
        $term = $this->terms()->firstWhere('id', (int) $request->query('term')) ?? $this->fees->currentTerm() ?? $this->terms()->first();

        $q = FeeInvoice::with(['student', 'schoolClass'])->where('term_id', $term?->id)
            ->when($request->filled('class'), fn ($q) => $q->where('school_class_id', $request->class))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('name', 'like', '%' . $request->q . '%')->orWhere('admission_no', 'like', '%' . $request->q . '%')));

        return view('fees.admin.invoices', [
            'terms' => $this->terms(), 'term' => $term,
            'classes' => SchoolClass::orderBy('section_id')->orderBy('id')->get(),
            'invoices' => $q->orderBy('school_class_id')->orderBy('id')->paginate(25)->withQueryString(),
            'canWrite' => in_array(Auth::user()->user_type, [1, 2, 6]),
        ]);
    }

    public function generate(Request $request)
    {
        $this->guard(true);
        $d = $request->validate(['term_id' => 'required|exists:terms,id', 'class_ids' => 'nullable|array', 'class_ids.*' => 'integer|exists:school_classes,id']);
        $r = $this->fees->generate(Term::findOrFail($d['term_id']), $d['class_ids'] ?? null, Auth::user());

        $msg = "{$r['created']} new invoice(s) created";
        if ($r['updated']) { $msg .= ", {$r['updated']} unpaid invoice(s) brought up to date"; }
        if ($r['unchanged']) { $msg .= ", {$r['unchanged']} already up to date"; }
        if ($r['noFees']) { $msg .= ". {$r['noFees']} student(s) have no fees set for their class in this term"; }

        return redirect()->route('fees.admin.invoices', ['term' => $d['term_id']])->with($r['created'] + $r['updated'] ? 'success' : 'info', $msg . '.');
    }

    /** Cash or POS paid at the school office. */
    public function record(Request $request, FeeInvoice $invoice)
    {
        $this->guard(true);
        $d = $request->validate([
            'amount' => 'required|numeric|min:1|max:' . max(1, $invoice->balance),
            'method' => 'required|in:cash,bank_transfer',
            'note' => 'nullable|string|max:300',
        ]);

        $dup = FeePayment::where('invoice_id', $invoice->id)->where('amount', round($d['amount'], 2))->whereIn('method', ['cash', 'bank_transfer'])
            ->where('status', 'successful')->where('reviewed_by', Auth::id())->where('created_at', '>=', now()->subMinutes(5))->exists();
        if ($dup) {
            return back()->with('success', 'This payment was already recorded a moment ago.');
        }

        $p = FeePayment::create([
            'invoice_id' => $invoice->id, 'student_id' => $invoice->student_id, 'payer_id' => null, 'amount' => round($d['amount'], 2),
            'method' => $d['method'], 'status' => 'pending', 'reference' => $this->fees->newReference('REC'), 'note' => $d['note'] ?? null,
        ]);
        $this->fees->markSuccessful($p->id, Auth::user());

        return back()->with('success', 'Payment of ' . FeeService::naira($p->amount) . ' recorded. Receipt ' . $p->fresh()->receipt_no . '.');
    }

    /* ---------------------------------------------------------------- payments */

    public function payments(Request $request)
    {
        $this->guard();
        $status = $request->query('status', 'pending');

        $q = FeePayment::with(['student', 'invoice.term', 'payer', 'reviewer'])
            ->when($status === 'pending', fn ($q) => $q->where('status', 'pending')->where('method', 'bank_transfer'))
            ->when(in_array($status, ['successful', 'failed', 'rejected']), fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('name', 'like', '%' . $request->q . '%')));

        return view('fees.admin.payments', [
            'status' => $status,
            'payments' => $q->latest()->paginate(20)->withQueryString(),
            'pendingCount' => FeePayment::where('status', 'pending')->where('method', 'bank_transfer')->count(),
            'canWrite' => in_array(Auth::user()->user_type, [1, 2, 6]),
        ]);
    }

    public function review(Request $request, FeePayment $payment)
    {
        $this->guard(true);
        abort_unless($payment->status === 'pending' && $payment->method === 'bank_transfer', 422, 'This payment has already been dealt with.');
        $payment->load('invoice', 'payer', 'student');

        if ($request->input('decision') === 'approve') {
            $d = $request->validate(['amount' => 'required|numeric|min:1|max:' . max(1, $payment->invoice->balance)]);
            $this->fees->markSuccessful($payment->id, Auth::user(), null, round($d['amount'], 2));

            return back()->with('success', 'Payment confirmed. The parent has been sent the receipt.');
        }

        $d = $request->validate(['review_note' => 'required|string|max:300'], ['review_note.required' => 'Tell the parent why the payment was not accepted.']);
        $payment->update(['status' => 'rejected', 'reviewed_by' => Auth::id(), 'reviewed_at' => now(), 'review_note' => $d['review_note']]);

        if ($payment->payer) {
            $text = 'Your bank transfer of ' . FeeService::naira($payment->amount) . ' for ' . ($payment->student?->name ?? 'your child') . ' could not be confirmed: ' . $d['review_note'] . ' Please contact the school office or upload a clearer proof. - ' . school_name();
            try {
                if ($payment->payer->email && EmailGateway::configured()) { app(EmailGateway::class)->send($payment->payer->email, $payment->payer->name, 'Payment not confirmed', $text); }
                if ($payment->payer->phone && SmsGateway::configured()) { app(SmsGateway::class)->send($payment->payer->phone, $text); }
            } catch (\Throwable $e) {
            }
        }

        return back()->with('success', 'Payment declined and the parent has been told why.');
    }

    /* ---------------------------------------------------------------- settings */

    public function settings()
    {
        $this->guard(true);
        $banks = S::json('bank_accounts');
        while (count($banks) < 3) { $banks[] = ['bank' => '', 'name' => '', 'number' => '']; }

        return view('fees.admin.settings', [
            'publicKey' => S::get('paystack_public', ''),
            'secretSaved' => S::has('paystack_secret'),
            'mode' => PaystackService::configured() ? PaystackService::mode() : null,
            'banks' => $banks,
            'instructions' => S::get('fee_instructions', ''),
            'webhookUrl' => route('paystack.webhook'),
            'callbackUrl' => route('fees.paystack.callback'),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $this->guard(true);
        $d = $request->validate([
            'paystack_public' => 'nullable|string|max:200',
            'paystack_secret' => 'nullable|string|max:200',
            'banks.*.bank' => 'nullable|string|max:100',
            'banks.*.name' => 'nullable|string|max:150',
            'banks.*.number' => 'nullable|string|max:30',
            'fee_instructions' => 'nullable|string|max:1500',
            'action' => 'nullable|in:save,test',
        ]);

        S::put('paystack_public', trim((string) ($d['paystack_public'] ?? '')) ?: null);
        if (!empty($d['paystack_secret'])) {
            S::put('paystack_secret', trim($d['paystack_secret']));
        } elseif ($request->boolean('clear_paystack_secret')) {
            S::put('paystack_secret', null);
        }
        S::put('bank_accounts', json_encode(array_values(array_filter($d['banks'] ?? [], fn ($b) => !empty($b['number'])))));
        S::put('fee_instructions', trim((string) ($d['fee_instructions'] ?? '')) ?: null);

        $back = redirect()->route('fees.admin.settings')->with('success', 'Fee settings saved.');
        if (($d['action'] ?? 'save') === 'test') {
            [$ok, $msg] = app(PaystackService::class)->test();

            return $back->with('fee_test', ['ok' => $ok, 'message' => $msg]);
        }

        return $back;
    }
}
