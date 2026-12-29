<?php

namespace App\Http\Controllers;

use App\Models\Degree;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Major;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class MajorController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->integer('per_page', 10);
        $perPage = in_array($perPage, [10, 20, 50, 100], true) ? $perPage : 10;

        $majors = Major::query()
            ->with(['department', 'faculty', 'degree'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%' . mb_strtolower($request->string('search')->toString()) . '%';

                $query->where(function ($majorQuery) use ($search) {
                    $majorQuery->whereRaw('LOWER(major_code) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(major_name_kh) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(major_name_en) LIKE ?', [$search]);
                });
            })
            ->when($request->integer('department_id'), fn ($query, $departmentId) =>
                $query->where('department_id', $departmentId))
            ->orderByDesc('major_id')
            ->paginate($perPage)
            ->withQueryString();

        return view('layouts.majors.index', [
            'majors' => $majors,
            'departments' => Department::orderBy('department_name_en')->get(),
        ]);
    }

    public function create()
    {
        return view('layouts.majors.create', $this->formData(new Major()));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $data['is_active'] = $request->boolean('is_active');
        $data['created_at'] = now();
        $data['created_by'] = Auth::id();

        Major::create($data);

        return redirect()
            ->route('majors.index')
            ->with('success', 'Major added successfully.');
    }

    public function edit(Major $major)
    {
        return view('layouts.majors.create', $this->formData($major));
    }

    public function update(Request $request, Major $major)
    {
        $data = $this->validatedData($request, $major);
        $data['is_active'] = $request->boolean('is_active');
        $data['updated_at'] = now();
        $data['updated_by'] = Auth::id();

        $major->update($data);

        return redirect()
            ->route('majors.index')
            ->with('success', 'Major updated successfully.');
    }

    public function destroy(Major $major)
    {
        foreach (['courses', 'classes', 'universityStudents', 'applications'] as $relationship) {
            if ($major->{$relationship}()->exists()) {
                return redirect()
                    ->route('majors.index')
                    ->with('error', 'This major cannot be deleted because academic records are linked to it.');
            }
        }

        $major->delete();

        return redirect()
            ->route('majors.index')
            ->with('success', 'Major deleted successfully.');
    }

    private function formData(Major $major): array
    {
        return [
            'major' => $major,
            'departments' => Department::orderBy('department_name_en')->get(),
            'faculties' => Faculty::orderBy('faculty_name_en')->get(),
            'degrees' => Degree::orderBy('degree_name_en')->get(),
        ];
    }

    private function validatedData(Request $request, ?Major $major = null): array
    {
        $majorCodeRule = Rule::unique('majors', 'major_code');

        if ($major) {
            $majorCodeRule->ignore($major->major_id, 'major_id');
        }

        return $request->validate([
            'major_code' => ['required', 'string', 'max:20', $majorCodeRule],
            'major_name_kh' => ['required', 'string', 'max:100'],
            'major_name_en' => ['required', 'string', 'max:100'],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'department_id')],
            'faculty_id' => [
                'required',
                'integer',
                Rule::exists('faculties', 'faculty_id'),
                Rule::exists('departments', 'faculty_id')
                    ->where(fn ($query) => $query->where('department_id', $request->input('department_id'))),
            ],
            'degree_id' => ['required', 'integer', Rule::exists('degrees', 'degree_id')],
            'total_credits' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}