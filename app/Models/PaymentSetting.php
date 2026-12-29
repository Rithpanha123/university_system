<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Encrypted key/value store for the admin payment settings page
 * (Bakong, ABA PayWay, Telegram). Values override config/tuition.php at boot.
 */
class PaymentSetting extends Model
{
    use HasFactory;

    protected $table = 'payment_settings';

    protected $primaryKey = 'setting_id';

    protected $fillable = [
        'setting_key',
        'setting_value',
        'updated_by',
    ];

    protected $hidden = [
        'setting_value',
    ];

    protected $casts = [
        'setting_value' => 'encrypted',
    ];

    // Relationships
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by', 'user_id');
    }
}
