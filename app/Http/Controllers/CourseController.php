<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Department;
use App\Models\Major;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->integer('per_page', 10);
        $perPage = in_array($perPage, [10, 20, 50, 100], true) ? $perPage : 10;

        $courses = Course::query()
            ->with(['major', 'department'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%' . mb_strtolower($request->string('search')->toString()) . '%';

                // Group the OR conditions so the major and department filters still apply
                $query->where(function ($query) use ($search) {
                    $query->whereRaw('LOWER(course_code) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(course_name) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$search]);
                });
            })
            ->when($request->integer('major_id'), fn ($query, $majorId) =>
                $query->where('major_id', $majorId))
            ->when($request->integer('department_id'), fn ($query, $departmentId) =>
                $query->where('department_id', $departmentId))
            ->orderByDesc('course_id')
            ->paginate($perPage)
            ->withQueryString();

        return view('layouts.courses.index', [
            'courses' => $courses,
            'majors' => Major::orderBy('major_name_kh')->get(),
            'departments' => Department::orderBy('department_name_kh')->get(),
            'isTeacher' => $this->isTeacher(),
        ]);
    }

    public function create()
    {
        $this->authorizeCourseManagement();

        return view('layouts.courses.create', $this->formData(new Course()));
    }

    public function store(Request $request)
    {
        $this->authorizeCourseManagement();
        $data = $this->validatedData($request);
        $data['created_at'] = now();
        $data['created_by'] = Auth::id();

        Course::create($data);

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course added successfully.');
    }

    public function edit(Course $course)
    {
        $this->authorizeCourseManagement();

        return view('layouts.courses.create', $this->formData($course));
    }

    public function update(Request $request, Course $course)
    {
        $this->authorizeCourseManagement();
        $course->update($this->validatedData($request, $course));

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course updated successfully.');
    }

    public function destroy(Course $course)
    {
        $this->authorizeCourseManagement();

        foreach (['studentCourses', 'studentAttendances', 'examSchedules', 'studentScores', 'transferCredits'] as $relationship) {
            if ($course->{$relationship}()->exists()) {
                return redirect()
                    ->route('courses.index')
                    ->with('error', 'This course cannot be deleted because academic records are linked to it.');
            }
        }

        $course->delete();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully.');
    }

    private function formData(Course $course): array
    {
        return [
            'course' => $course,
            'majors' => Major::orderBy('major_name_kh')->get(),
            'departments' => Department::orderBy('department_name_kh')->get(),
        ];
    }

    private function isTeacher(): bool
    {
        $user = Auth::user();
        $identifiers = collect([$user?->role?->role_name, $user?->role?->role_code])
            ->filter()
            ->map(fn ($identifier) => mb_strtolower(trim($identifier)));
        $allowed = array_map(
            fn ($identifier) => mb_strtolower(trim($identifier)),
            array_merge(['teacher'], config('permissions.role_aliases.teacher', []))
        );

        return $identifiers->intersect($allowed)->isNotEmpty();
    }

    private function authorizeCourseManagement(): void
    {
        abort_if($this->isTeacher(), 403, 'Teachers can only view courses.');
    }

    private function validatedData(Request $request, ?Course $course = null): array
    {
        $courseCodeRule = Rule::unique('courses', 'course_code');

        if ($course) {
            $courseCodeRule->ignore($course->course_id, 'course_id');
        }

        return $request->validate([
            'course_code' => ['required', 'string', 'max:20', $courseCodeRule],
            'course_name' => ['required', 'string', 'max:255'],
            'credits' => ['required', 'integer', 'min:1', 'max:30'],
            'major_id' => ['nullable', 'integer', Rule::exists('majors', 'major_id')],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'department_id')],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}