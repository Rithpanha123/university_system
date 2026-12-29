<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One cell of the Admin permission matrix: role x feature with the four
 * View / Create / Edit / Delete flags.
 */
class RoleFeaturePermission extends Model
{
    use HasFactory;

    protected $table = 'role_feature_permissions';
    protected $primaryKey = 'id';

    protected $fillable = [
        'role_id',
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

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }
}
