<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeePayment extends Model
{
    protected $fillable = [
        'invoice_id', 'student_id', 'payer_id', 'amount', 'method', 'reference', 'status', 'paid_at', 'receipt_no',
        'depositor_name', 'bank_name', 'transfer_date', 'proof_path', 'note', 'reviewed_by', 'reviewed_at', 'review_note', 'gateway_response',
    ];

    protected $casts = [
        'amount' => 'decimal:2', 'paid_at' => 'datetime', 'reviewed_at' => 'datetime',
        'transfer_date' => 'date', 'gateway_response' => 'array',
    ];

    public const METHODS = ['paystack' => 'Paystack (online)', 'bank_transfer' => 'Bank transfer', 'cash' => 'Cash / POS at school'];

    public function invoice()
    {
        return $this->belongsTo(FeeInvoice::class, 'invoice_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function payer()
    {
        return $this->belongsTo(User::class, 'payer_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
