<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassCourseScoreSetting extends Model
{
    protected $table = 'class_course_score_settings';
    protected $primaryKey = 'setting_id';

    protected $fillable = [
        'class_id',
        'course_id',
        'semester_id',
        'attendance_weight',
        'assignment_weight',
        'midterm_weight',
        'final_weight',
    ];

    protected $casts = [
        'attendance_weight' => 'decimal:2',
        'assignment_weight' => 'decimal:2',
        'midterm_weight' => 'decimal:2',
        'final_weight' => 'decimal:2',
    ];

    public function classes()
    {
        return $this->belongsTo(Classes::class, 'class_id', 'class_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id', 'semester_id');
    }
}
