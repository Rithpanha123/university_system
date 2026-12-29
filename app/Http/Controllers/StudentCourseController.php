<?php

namespace App\Http\Controllers;

use App\Models\Classes;
use App\Models\Course;
use App\Models\Semester;
use App\Models\StudentCourse;
use App\Models\UniversityStudent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentCourseController extends Controller
{
    public function index(Request $request)
    {
        $enrollments = StudentCourse::query()
            ->with(['student', 'course', 'classes', 'semester'])
            ->when($request->integer('student_id'), fn ($query, $studentId) =>
                $query->where('student_id', $studentId))
            ->when($request->integer('course_id'), fn ($query, $courseId) =>
                $query->where('course_id', $courseId))
            ->when($request->filled('status'), fn ($query) =>
                $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%' . mb_strtolower($request->string('search')->toString()) . '%';

                $query->whereHas('student', function ($studentQuery) use ($search) {
                    $studentQuery->whereRaw('LOWER(student_code) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(COALESCE(s_name_kh, \'\')) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(COALESCE(s_name_en, \'\')) LIKE ?', [$search]);
                })->orWhereHas('course', function ($courseQuery) use ($search) {
                    $courseQuery->whereRaw('LOWER(course_code) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(course_name) LIKE ?', [$search]);
                });
            })
            ->orderByDesc('enrollment_id')
            ->paginate(10)
            ->withQueryString();

        return view('layouts.student-courses.index', [
            'enrollments' => $enrollments,
            'students' => UniversityStudent::orderBy('s_name_kh')->get(),
            'courses' => Course::orderBy('course_name')->get(),
            'statuses' => ['Enrolled', 'Dropped', 'Passed', 'Failed'],
        ]);
    }

    public function create()
    {
        return view('layouts.student-courses.create', $this->formData(new StudentCourse()));
    }

    public function store(Request $request)
    {
        StudentCourse::create($this->validatedData($request));

        return redirect()
            ->route('student-courses.index')
            ->with('success', 'Student course enrollment added successfully.');
    }

    public function edit(StudentCourse $studentCourse)
    {
        return view('layouts.student-courses.create', $this->formData($studentCourse));
    }

    public function update(Request $request, StudentCourse $studentCourse)
    {
        $studentCourse->update($this->validatedData($request, $studentCourse));

        return redirect()
            ->route('student-courses.index')
            ->with('success', 'Student course enrollment updated successfully.');
    }

    public function destroy(StudentCourse $studentCourse)
    {
        $studentCourse->delete();

        return redirect()
            ->route('student-courses.index')
            ->with('success', 'Student course enrollment deleted successfully.');
    }

    private function formData(StudentCourse $enrollment): array
    {
        return [
            'enrollment' => $enrollment,
            'students' => UniversityStudent::orderBy('s_name_kh')->get(),
            'courses' => Course::orderBy('course_name')->get(),
            'classes' => Classes::orderBy('class_name')->get(),
            'semesters' => Semester::orderByDesc('semester_id')->get(),
            'statuses' => ['Enrolled', 'Dropped', 'Passed', 'Failed'],
        ];
    }

    private function validatedData(Request $request, ?StudentCourse $enrollment = null): array
    {
        $uniqueEnrollment = Rule::unique('student_courses', 'student_id')
            ->where(fn ($query) => $query
                ->where('course_id', $request->input('course_id'))
                ->where('semester_id', $request->input('semester_id')));

        if ($enrollment) {
            $uniqueEnrollment->ignore($enrollment->enrollment_id, 'enrollment_id');
        }

        return $request->validate([
            'student_id' => [
                'required',
                'integer',
                Rule::exists('university_students', 'student_id'),
                $uniqueEnrollment,
            ],
            'course_id' => ['required', 'integer', Rule::exists('courses', 'course_id')],
            'class_id' => ['nullable', 'integer', Rule::exists('classes', 'class_id')],
            'semester_id' => ['nullable', 'integer', Rule::exists('semesters', 'semester_id')],
            'enrollment_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['Enrolled', 'Dropped', 'Passed', 'Failed'])],
        ]);
    }
}
