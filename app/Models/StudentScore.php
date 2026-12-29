<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentScore extends Model
{
    use HasFactory;

    protected $table = 'student_scores';
    protected $primaryKey = 'score_id';
    public $timestamps = false;

    protected $fillable = [
        'student_id',
        'course_id',
        'semester_id',
        'class_id',
        'attendance_score',
        'assignment_score',
        'midterm_score',
        'final_score',
        'total_score',
        'grade',
        'gpa_point',
        'remarks',
        'updated_at',
        'updated_by',
        'submitted_at',
    ];

    protected $casts = [
        'attendance_score' => 'decimal:2',
        'assignment_score' => 'decimal:2',
        'midterm_score' => 'decimal:2',
        'final_score' => 'decimal:2',
        'total_score' => 'decimal:2',
        'gpa_point' => 'decimal:2',
        'updated_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'score_id';
    }

    // Relationships
    public function student()
    {
        return $this->belongsTo(UniversityStudent::class, 'student_id', 'student_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id', 'semester_id');
    }

    public function classes()
    {
        return $this->belongsTo(Classes::class, 'class_id', 'class_id');
    }
}