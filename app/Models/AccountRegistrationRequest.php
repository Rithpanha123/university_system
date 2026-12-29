<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountRegistrationRequest extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone_number',
        'account_type',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];
}
