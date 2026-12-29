<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $table = 'invoice_items';

    protected $primaryKey = 'item_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'invoice_id',
        'fee_type_id',
        'source_invoice_id',
        'description',
        'quantity',
        'unit_amount',
        'amount',
        'amount_usd',
        'created_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_amount' => 'decimal:2',
        'amount' => 'decimal:2',
        'amount_usd' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    // Relationships
    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class, 'fee_type_id', 'fee_type_id');
    }

    public function sourceInvoice()
    {
        return $this->belongsTo(Invoice::class, 'source_invoice_id', 'invoice_id');
    }
}
