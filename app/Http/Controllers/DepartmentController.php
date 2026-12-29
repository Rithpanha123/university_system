<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Faculty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeManagement();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,faculty_id'],
        ]);

        $perPage = $request->integer('per_page', 10);
        $perPage = in_array($perPage, [10, 20, 50, 100], true) ? $perPage : 10;

        $departments = Department::query()
            ->with('faculty')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $term = '%' . mb_strtolower($search) . '%';
                $query->where(function ($matches) use ($term) {
                    $matches->whereRaw('LOWER(department_code) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(department_name_kh) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(department_name_en) LIKE ?', [$term]);
                });
            })
            ->when($filters['faculty_id'] ?? null, fn ($query, int $facultyId) =>
                $query->where('faculty_id', $facultyId))
            ->orderBy('department_name_kh')
            ->paginate($perPage)
            ->withQueryString();

        return view('layouts.departments.index', [
            'departments' => $departments,
            'faculties' => Faculty::query()->orderBy('faculty_name_kh')->get(),
        ]);
    }

    public function create()
    {
        $this->authorizeManagement();

        return view('layouts.departments.form', $this->formData(new Department()));
    }

    public function store(Request $request)
    {
        $this->authorizeManagement();
        $data = $this->validatedData($request);
        $data['is_active'] = $request->boolean('is_active');
        $data['created_at'] = now();
        $data['created_by'] = Auth::id();

        Department::query()->create($data);

        return redirect()
            ->route('departments.index')
            ->with('success', 'បានបញ្ចូលដេប៉ាតឺម៉ង់ដោយជោគជ័យ។');
    }

    public function edit(Department $department)
    {
        $this->authorizeManagement();

        return view('layouts.departments.form', $this->formData($department));
    }

    public function update(Request $request, Department $department)
    {
        $this->authorizeManagement();
        $data = $this->validatedData($request, $department);
        $data['is_active'] = $request->boolean('is_active');
        $data['updated_at'] = now();
        $data['updated_by'] = Auth::id();

        $department->update($data);

        return redirect()
            ->route('departments.index')
            ->with('success', 'បានកែប្រែដេប៉ាតឺម៉ង់ដោយជោគជ័យ។');
    }

    public function destroy(Department $department)
    {
        $this->authorizeManagement();

        foreach (['majors', 'instructors', 'courses', 'universityStudents', 'applications'] as $relationship) {
            if ($department->{$relationship}()->exists()) {
                return redirect()
                    ->route('departments.index')
                    ->with('error', 'មិនអាចលុបបានទេ ព្រោះមានទិន្នន័យសិក្សា ឬបុគ្គលិកភ្ជាប់នឹងដេប៉ាតឺម៉ង់នេះ។ សូមប្តូរស្ថានភាពទៅអសកម្មជំនួស។');
            }
        }

        $department->delete();

        return redirect()
            ->route('departments.index')
            ->with('success', 'បានលុបដេប៉ាតឺម៉ង់ដោយជោគជ័យ។');
    }

    private function formData(Department $department): array
    {
        return [
            'department' => $department,
            'faculties' => Faculty::query()->orderBy('faculty_name_kh')->get(),
        ];
    }

    private function validatedData(Request $request, ?Department $department = null): array
    {
        $codeRule = Rule::unique('departments', 'department_code');
        if ($department) {
            $codeRule->ignore($department->department_id, 'department_id');
        }

        return $request->validate([
            'department_code' => ['required', 'string', 'max:20', $codeRule],
            'department_name_kh' => ['required', 'string', 'max:255'],
            'department_name_en' => ['required', 'string', 'max:100'],
            'faculty_id' => ['required', 'integer', Rule::exists('faculties', 'faculty_id')],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function authorizeManagement(): void
    {
        abort_unless(Auth::user()?->canViewModule('users'), 403);
    }
}