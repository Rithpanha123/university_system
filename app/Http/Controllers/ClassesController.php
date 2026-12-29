<?php

namespace App\Http\Controllers;

use App\Models\Classes;
use App\Models\Instructor;
use App\Models\Major;
use App\Models\Semester;
use App\Models\Staff;
use App\Models\StudyShift;
use App\Models\UniversityStudent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClassesController extends Controller
{
    private function formData(): array
    {
        return [
            'majors'      => Major::all(),
            'semesters'   => Semester::all(),
            'studyShifts' => StudyShift::orderBy('shift_name')->get(),
            'instructors' => Instructor::orderBy('s_name_kh')->get(),
            'staffMembers' => Staff::orderByDesc('is_active')->orderBy('staff_name_kh')->get(),
        ];
    }

    public function index(Request $request)
    {
        $perPage = in_array((int) $request->get('per_page'), [10, 25, 50, 100])
            ? (int) $request->get('per_page')
            : 10;

        $query = Classes::with(['major', 'semester', 'staff', 'students']);

        $classes = $query
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%' . mb_strtolower($request->search) . '%';
                $q->where(function ($w) use ($s) {
                    $w->whereRaw('LOWER(class_code) LIKE ?', [$s])
                      ->orWhereRaw('LOWER(class_name) LIKE ?', [$s]);
                });
            })
            ->when($request->filled('major_id'), fn ($q) => $q->where('major_id', $request->major_id))
            ->when($request->filled('semester_id'), fn ($q) => $q->where('semester_id', $request->semester_id))
            ->when($request->filled('staff_id'), fn ($q) => $q->where('staff_id', $request->staff_id))
            ->orderByDesc('class_id')
            ->paginate($perPage)
            ->withQueryString();

        $statsQuery = Classes::query();
        $stats = [
            'total'      => (clone $statsQuery)->count(),
            'assigned'   => (clone $statsQuery)->whereNotNull('staff_id')->count(),
            'unassigned' => (clone $statsQuery)->whereNull('staff_id')->count(),
        ];

        $isTeacher = $this->isTeacher();

        return view('layouts.classes.index', array_merge($this->formData(), compact('classes', 'stats', 'isTeacher')));
    }

    public function create()
    {
        $this->authorizeClassManagement();

        return view('layouts.classes.create', $this->formData());
    }

    public function show(Classes $class)
    {
        $class->load(['major', 'semester', 'staff', 'students']);
        $availableStudents = UniversityStudent::whereNotIn('student_id', $class->students->pluck('student_id'))
            ->orderBy('s_name_kh')
            ->get();

        $isTeacher = $this->isTeacher();

        return view('layouts.classes.show', compact('class', 'availableStudents', 'isTeacher'));
    }

    public function store(Request $request)
    {
        $this->authorizeClassManagement();
        $data = $this->validatedClass($request);

        $data['created_at'] = now();
        Classes::create($data);

        return redirect()->route('classes.index')->with('success', 'Class added successfully.');
    }

    public function edit(Classes $class)
    {
        $this->authorizeClassManagement();

        return view('layouts.classes.edit', array_merge($this->formData(), ['class' => $class]));
    }

    public function update(Request $request, Classes $class)
    {
        $this->authorizeClassManagement();
        $data = $this->validatedClass($request, $class);

        $class->update($data);

        return redirect()->route('classes.index')->with('success', 'Class updated successfully.');
    }

    public function addStudents(Request $request, Classes $class)
    {
        $this->authorizeClassManagement();
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('university_students', 'student_id'),
            ],
        ]);

        DB::transaction(function () use ($class, $data) {
            $class->students()->syncWithoutDetaching($data['student_ids']);
        });

        return redirect()->route('classes.index')->with('success', 'Students assigned successfully.');
    }

    public function removeStudent(Classes $class, UniversityStudent $student)
    {
        $this->authorizeClassManagement();

        if (! $class->students()->where('university_students.student_id', $student->student_id)->exists()) {
            abort(404);
        }

        $class->students()->detach($student->student_id);

        return redirect()->route('classes.index')->with('success', 'Student removed from class.');
    }

    public function destroy(Classes $class)
    {
        $this->authorizeClassManagement();

        $hasAcademicRecords = $class->studentCourses()->exists()
            || $class->students()->exists()
            || $class->schedules()->exists()
            || $class->examSchedules()->exists()
            || $class->scoreSettings()->exists()
            || $class->studentScores()->exists();

        if ($hasAcademicRecords) {
            return redirect()
                ->route('classes.index')
                ->with('error', 'មិនអាចលុបថ្នាក់នេះបានទេ ព្រោះមានការចុះឈ្មោះ ឬកំណត់ត្រាសិក្សាភ្ជាប់។');
        }

        $class->delete();

        return redirect()->route('classes.index')->with('success', 'Class deleted successfully.');
    }

    private function validatedClass(Request $request, ?Classes $class = null): array
    {
        $classCodeRule = Rule::unique('classes', 'class_code');

        if ($class) {
            $classCodeRule->ignore($class->class_id, 'class_id');
        }

        return $request->validate([
            'class_code' => ['required', 'string', 'max:50', $classCodeRule],
            'class_name' => ['required', 'string', 'max:100'],
            'major_id' => ['required', 'integer', Rule::exists('majors', 'major_id')],
            'year_level' => ['required', 'integer', 'min:1', 'max:6'],
            'semester_id' => ['required', 'integer', Rule::exists('semesters', 'semester_id')],
            'study_shift_id' => ['nullable', 'integer', Rule::exists('study_shifts', 'shift_id')],
            'instructor_id' => ['nullable', 'integer', Rule::exists('instructors', 'instructor_id')],
            'staff_id' => ['nullable', 'integer', Rule::exists('staff', 'staff_id')],
        ]);
    }

    private function isTeacher(): bool
    {
        return $this->hasRole('teacher');
    }

    private function hasRole(string $role): bool
    {
        $user = auth()->user();
        $identifiers = collect([$user?->role?->role_name, $user?->role?->role_code])
            ->filter()
            ->map(fn ($identifier) => mb_strtolower(trim($identifier)));
        $aliases = config("permissions.role_aliases.{$role}", []);

        return $identifiers->intersect(array_map('mb_strtolower', array_merge([$role], $aliases)))->isNotEmpty();
    }

    private function authorizeClassManagement(): void
    {
        abort_if($this->isTeacher(), 403, 'Teachers cannot manage class records.');
    }
}