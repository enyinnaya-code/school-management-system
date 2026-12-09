<?php

namespace App\Services\Fees;

use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Term;
use App\Models\User;
use App\Services\Messaging\EmailGateway;
use App\Services\Messaging\SmsGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FeeService
{
    public static function naira($amount): string
    {
        return '₦' . number_format((float) $amount, 2);
    }

    public function currentTerm(): ?Term
    {
        return Term::where('is_current', 1)->latest('id')->first();
    }

    /** The parent's children (parent_student links). */
    public function wardsOf(User $parent)
    {
        return User::where('user_type', 4)
            ->whereIn('id', DB::table('parent_student')->where('parent_id', $parent->id)->pluck('student_id'))
            ->orderBy('name')->get();
    }

    public function canView(User $user, FeeInvoice $invoice): bool
    {
        if (in_array($user->user_type, [1, 2, 6, 7, 8, 11])) {
            return true;
        }
        if ($user->user_type == 5) {
            return DB::table('parent_student')->where('parent_id', $user->id)->where('student_id', $invoice->student_id)->exists();
        }

        return $user->user_type == 4 && $user->id === $invoice->student_id;
    }

    /**
     * Bills every active student of the chosen classes for a term, from the fee structure.
     * Safe to run again: a student is billed once per term; invoices nobody has paid yet are brought up to date.
     */
    public function generate(Term $term, ?array $classIds, User $by): array
    {
        $created = $updated = $unchanged = $noFees = 0;
        $structures = FeeStructure::where('term_id', $term->id)->get();

        $students = User::where('user_type', 4)->where('is_active', 1)->whereNotNull('class_id')
            ->when($classIds, fn ($q) => $q->whereIn('class_id', $classIds))->get(['id', 'class_id']);

        foreach ($students as $s) {
            $items = $structures->filter(fn ($f) => $f->school_class_id === null || (int) $f->school_class_id === (int) $s->class_id);
            if ($items->isEmpty()) {
                $noFees++;
                continue;
            }
            $total = round($items->sum('amount'), 2);

            DB::transaction(function () use ($s, $term, $items, $total, $by, &$created, &$updated, &$unchanged) {
                $invoice = FeeInvoice::where('student_id', $s->id)->where('term_id', $term->id)->lockForUpdate()->first();

                if (!$invoice) {
                    $invoice = FeeInvoice::create([
                        'invoice_no' => 'TMP-' . Str::random(10), 'student_id' => $s->id, 'session_id' => $term->session_id,
                        'term_id' => $term->id, 'school_class_id' => $s->class_id, 'total' => $total, 'created_by' => $by->id,
                    ]);
                    $invoice->update(['invoice_no' => 'INV-' . str_pad($invoice->id, 6, '0', STR_PAD_LEFT)]);
                    $created++;
                } elseif ((float) $invoice->paid == 0.0 && (abs((float) $invoice->total - $total) > 0.001 || $invoice->items()->count() !== $items->count())) {
                    $invoice->items()->delete();
                    $invoice->update(['total' => $total, 'school_class_id' => $s->class_id]);
                    $updated++;
                } else {
                    $unchanged++;

                    return;
                }
                foreach ($items as $f) {
                    $invoice->items()->create(['title' => $f->title, 'amount' => $f->amount]);
                }
            });
        }

        return compact('created', 'updated', 'unchanged', 'noFees');
    }

    public function newReference(string $prefix): string
    {
        return $prefix . '-' . strtoupper(Str::random(12));
    }

    /** Marks a payment as received (once, however many times this is called) and tells the payer. */
    public function markSuccessful(int $paymentId, ?User $reviewer = null, ?array $gateway = null, ?float $amount = null): ?FeePayment
    {
        $payment = DB::transaction(function () use ($paymentId, $reviewer, $gateway, $amount) {
            $p = FeePayment::whereKey($paymentId)->lockForUpdate()->first();
            if (!$p || $p->status === 'successful') {
                return null; // already done: nothing more to do
            }
            if ($amount !== null) {
                $p->amount = $amount;
            }
            $p->status = 'successful';
            $p->paid_at = now();
            $p->receipt_no = 'RCP-' . date('Y') . '-' . str_pad($p->id, 5, '0', STR_PAD_LEFT);
            if ($reviewer) {
                $p->reviewed_by = $reviewer->id;
                $p->reviewed_at = now();
            }
            if ($gateway) {
                $p->gateway_response = $gateway;
            }
            $p->save();
            $p->invoice->refreshTotals();

            return $p;
        });

        if ($payment) {
            $this->notifyReceipt($payment->fresh(['invoice', 'student', 'payer']));
        }

        return $payment;
    }

    private function notifyReceipt(FeePayment $p): void
    {
        $who = $p->payer ?: null;
        if (!$who) {
            return;
        }
        $text = 'Payment of ' . self::naira($p->amount) . ' received for ' . ($p->student?->name ?? 'your child') . ' (' . $p->invoice->invoice_no . '). '
            . 'Receipt ' . $p->receipt_no . '. Balance: ' . self::naira($p->invoice->balance) . '. Thank you. - ' . school_name();
        try {
            if ($who->email && EmailGateway::configured()) {
                app(EmailGateway::class)->send($who->email, $who->name, 'Payment receipt ' . $p->receipt_no, $text);
            }
            if ($who->phone && SmsGateway::configured()) {
                app(SmsGateway::class)->send($who->phone, $text);
            }
        } catch (\Throwable $e) {
            // a failed receipt message must never undo a payment
        }
    }
}
