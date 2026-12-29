<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassAttendanceSession extends Model
{
    protected $table = 'class_attendance_sessions';
    protected $primaryKey = 'attendance_session_id';

    protected $fillable = [
        'class_id',
        'course_id',
        'semester_id',
        'session_at',
        'late_after_minutes',
        'status',
        'opened_by',
        'closed_by',
        'opened_at',
        'closed_at',
    ];

    protected $casts = [
        'session_at' => 'datetime',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(Classes::class, 'class_id', 'class_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id', 'semester_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(ClassAttendanceRecord::class, 'attendance_session_id', 'attendance_session_id');
    }
}
