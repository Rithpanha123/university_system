<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Temporary access an Admin gives to an unpaid student, with a reason and an
 * end date. Every grant / revoke is written to audit_logs.
 */
class StudentAccessGrant extends Model
{
    use HasFactory;

    protected $table = 'student_access_grants';
    protected $primaryKey = 'grant_id';

    protected $fillable = [
        'student_id',
        'reason',
        'starts_on',
        'ends_on',
        'granted_by',
        'revoked_at',
        'revoked_by',
        'reminded_at',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'revoked_at' => 'datetime',
        'reminded_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(UniversityStudent::class, 'student_id', 'student_id');
    }

    public function grantedBy()
    {
        return $this->belongsTo(User::class, 'granted_by', 'user_id');
    }
}
