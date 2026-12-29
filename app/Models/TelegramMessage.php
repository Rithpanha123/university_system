<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelegramMessage extends Model
{
    use HasFactory;

    public const TYPE_QR_PHOTO = 'qr_photo';

    public const TYPE_RECEIPT_PDF = 'receipt_pdf';

    public const TYPE_STAFF_RECEIPT = 'staff_receipt';

    public const TYPE_ADMIN_ALERT = 'admin_alert';

    public const TYPE_DUE_REMINDER = 'due_reminder';

    public const TYPE_ACCESS_REMINDER = 'access_reminder';

    public const TYPE_TEXT = 'text';

    protected $table = 'telegram_messages';

    protected $primaryKey = 'id';

    protected $fillable = [
        'invoice_id',
        'payment_id',
        'chat_id',
        'type',
        'telegram_message_id',
        'status',
        'error',
        'created_by',
    ];

    protected $casts = [
        'chat_id' => 'integer',
        'telegram_message_id' => 'integer',
    ];

    // Relationships
    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id', 'payment_id');
    }
}
