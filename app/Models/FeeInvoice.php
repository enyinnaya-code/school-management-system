<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeInvoice extends Model
{
    protected $fillable = ['invoice_no', 'student_id', 'session_id', 'term_id', 'school_class_id', 'total', 'paid', 'status', 'created_by'];

    protected $casts = ['total' => 'decimal:2', 'paid' => 'decimal:2'];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    public function term()
    {
        return $this->belongsTo(Term::class, 'term_id');
    }

    public function items()
    {
        return $this->hasMany(FeeInvoiceItem::class, 'invoice_id');
    }

    public function payments()
    {
        return $this->hasMany(FeePayment::class, 'invoice_id');
    }

    public function getBalanceAttribute(): float
    {
        return max(0, (float) $this->total - (float) $this->paid);
    }

    /** Recalculate what has been paid from the successful payments and set the status. */
    public function refreshTotals(): void
    {
        $paid = (float) $this->payments()->where('status', 'successful')->sum('amount');
        $this->paid = $paid;
        $this->status = $paid <= 0 ? 'unpaid' : ($paid + 0.001 >= (float) $this->total ? 'paid' : 'partial');
        $this->save();
    }
}
