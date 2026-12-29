<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BakongToken extends Model
{
    use HasFactory;

    protected $table = 'bakong_tokens';

    protected $primaryKey = 'id';

    protected $fillable = [
        'token',
        'obtained_at',
        'expires_at',
    ];

    protected $hidden = [
        'token',
    ];

    protected $casts = [
        'token' => 'encrypted',
        'obtained_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public static function latestValid(): ?self
    {
        return static::query()
            ->orderByDesc('id')
            ->first();
    }
}
