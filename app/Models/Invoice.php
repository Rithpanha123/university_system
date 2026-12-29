<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    protected $table = 'invoices';
    protected $primaryKey = 'invoice_id';
    public $timestamps = false;

    protected $fillable = [
        'invoice_number',
        'student_id',
        'fee_type_id',
        'semester_id',
        'total_amount',
        'discount_amount',
        'net_amount',
        'net_amount_usd',
        'currency_code',
        'exchange_rate',
        'payment_method',
        'due_date',
        'status_id',
        'expires_at',
        'paid_at',
        'reminded_at',
        'notes',
        'cancel_reason',
        'created_at',
        'created_by',
        'updated_at',
        'updated_by',
        'academic_year_id',
        'term_id',
        'period',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'net_amount_usd' => 'decimal:2',
        'exchange_rate' => 'decimal:2',
        'due_date' => 'date',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'reminded_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function student()
    {
        return $this->belongsTo(UniversityStudent::class, 'student_id', 'student_id');
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class, 'fee_type_id', 'fee_type_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id', 'semester_id');
    }

    public function status()
    {
        return $this->belongsTo(InvoiceStatus::class, 'status_id', 'status_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'invoice_id', 'invoice_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by', 'user_id');
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id', 'invoice_id');
    }

    public function transactions()
    {
        return $this->hasMany(PaymentTransaction::class, 'invoice_id', 'invoice_id');
    }

    public function latestTransaction()
    {
        return $this->hasOne(PaymentTransaction::class, 'invoice_id', 'invoice_id')->latestOfMany('transaction_id');
    }
}