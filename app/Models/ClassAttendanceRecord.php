<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassAttendanceRecord extends Model
{
    protected $table = 'class_attendance_records';
    protected $primaryKey = 'attendance_record_id';

    protected $fillable = [
        'attendance_session_id',
        'student_id',
        'status',
        'remarks',
        'scanned_at',
        'marked_by',
        'marked_at',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
        'marked_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(
            ClassAttendanceSession::class,
            'attendance_session_id',
            'attendance_session_id'
        );
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(UniversityStudent::class, 'student_id', 'student_id');
    }

    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by', 'user_id');
    }
}
