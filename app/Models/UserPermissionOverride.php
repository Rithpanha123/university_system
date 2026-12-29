<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A per-user override of the role permission matrix (wins over the role row).
 */
class UserPermissionOverride extends Model
{
    use HasFactory;

    protected $table = 'user_permission_overrides';
    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id',
        'feature_key',
        'can_view',
        'can_create',
        'can_edit',
        'can_delete',
        'updated_by',
    ];

    protected $casts = [
        'can_view' => 'boolean',
        'can_create' => 'boolean',
        'can_edit' => 'boolean',
        'can_delete' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
