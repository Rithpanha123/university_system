<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelegramChatLink extends Model
{
    use HasFactory;

    protected $table = 'telegram_chat_links';

    protected $primaryKey = 'id';

    protected $fillable = [
        'chat_id',
        'student_id',
        'display_name',
        'username',
        'phone',
        'linked_at',
        'last_seen_at',
    ];

    protected $casts = [
        'chat_id' => 'integer',
        'linked_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    // Relationships
    public function student()
    {
        return $this->belongsTo(UniversityStudent::class, 'student_id', 'student_id');
    }
}
