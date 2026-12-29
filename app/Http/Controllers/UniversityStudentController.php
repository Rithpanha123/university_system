<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Degree;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Gender;
use App\Models\Major;
use App\Models\Nationality;
use App\Models\Religion;
use App\Models\Scholarship;
use App\Models\StudentStatus;
use App\Models\StudyShift;
use App\Models\UniversityStudent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UniversityStudentController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = (int) $request->query('per_page', 10);

        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 10;
        }

        $students = UniversityStudent::query()
            ->with([
                'gender',
                'faculty',
                'major',
                'status',
                'homeCity',
                'homeDistrict',
                'classes.staff',
                'classes.major',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . mb_strtolower($search) . '%';

                $query->where(function ($q) use ($like) {
                    foreach (['student_code', 's_name_kh', 's_name_en', 'phone_number', 'email'] as $column) {
                        $q->orWhereRaw("LOWER($column) LIKE ?", [$like]);
                    }
                });
            })
            ->when($request->integer('faculty_id'), fn ($q, $id) => $q->where('faculty_id', $id))
            ->when($request->integer('status_id'), fn ($q, $id) => $q->where('status_id', $id))
            ->when($request->integer('home_city_id'), fn ($q, $id) => $q->where('home_city_id', $id))
            ->orderByDesc('student_id')
            ->paginate($perPage)
            ->withQueryString();

        return view('layouts.students.index', [
            'students'  => $students,
            'perPage'   => $perPage,
            'totalStudents' => UniversityStudent::count(),
            'faculties' => Faculty::all(),
            'statuses'  => StudentStatus::all(),
            'cities'    => City::orderBy('city_id')->get(),
        ]);
    }

    public function show(UniversityStudent $student)
    {
        $student->load([
            'gender',
            'nationality',
            'religion',
            'faculty',
            'department',
            'major',
            'classes.staff',
            'degree',
            'studyShift',
            'scholarship',
            'status',
            'homeVillage',
            'homeCommune',
            'homeDistrict',
            'homeCity',
            'currentVillage',
            'currentCommune',
            'currentDistrict',
            'currentCity',
        ]);

        return view('layouts.students.show', compact('student'));
    }

    public function create()
    {
        return $this->form(new UniversityStudent());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, new UniversityStudent());

        $data['created_at'] = now();
        $data['created_by'] = Auth::id();

        UniversityStudent::create($data);

        return redirect()->route('students.index')->with('success', 'Student created.');
    }

    public function edit(UniversityStudent $student)
    {
        return $this->form($student);
    }

    public function update(Request $request, UniversityStudent $student)
    {
        $data = $this->validated($request, $student);

        $data['updated_at'] = now();
        $data['updated_by'] = Auth::id();

        $student->update($data);

        return redirect()->route('students.index')->with('success', 'Student updated.');
    }

    public function destroy(UniversityStudent $student)
    {
        $relationships = [
            'studentCourses',
            'classes',
            'transferCredits',
            'studentDocuments',
            'studentAttendances',
            'examAttendances',
            'studentScores',
            'invoices',
            'payments',
            'bookLoans',
        ];

        foreach ($relationships as $relationship) {
            if ($student->{$relationship}()->exists()) {
                return redirect()->route('students.index')->with(
                    'error',
                    'This student cannot be deleted because related academic or financial records exist.'
                );
            }
        }

        $student->delete();

        return redirect()->route('students.index')->with('success', 'Student deleted successfully.');
    }

    private function form(UniversityStudent $student)
    {
        return view('layouts.students.create', [
            'student'       => $student,
            'genders'       => Gender::all(),
            'nationalities' => Nationality::all(),
            'religions'     => Religion::all(),
            'faculties'     => Faculty::all(),
            'departments'   => Department::all(),
            'majors'        => Major::all(),
            'degrees'       => Degree::all(),
            'studyShifts'   => StudyShift::all(),
            'scholarships'  => Scholarship::all(),
            'statuses'      => StudentStatus::all(),
        ]);
    }

    private function validated(Request $request, UniversityStudent $student): array
    {
        $rules = [
            'student_code' => ['required', 'string', 'max:20',
                Rule::unique('university_students', 'student_code')->ignore($student->student_id, 'student_id')],
            's_name_kh'       => ['required', 'string', 'max:100'],
            's_name_en'       => ['required', 'string', 'max:100'],
            'date_of_birth'   => ['nullable', 'date'],
            'enrollment_date' => ['nullable', 'date'],
            'email'           => [
                'nullable',
                'email',
                'max:100',
                Rule::unique('university_students', 'email')->ignore($student->student_id, 'student_id'),
            ],
            'admission_year'  => ['nullable', 'integer'],
            'photo'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        foreach (['phone_number', 'academic_year', 'generation', 'dad_name', 'dad_phone', 'mom_name',
                  'mom_phone', 'home_number', 'home_street', 'current_home_number', 'current_street'] as $field) {
            $rules[$field] = ['nullable', 'string', 'max:100'];
        }

        $lookups = [
            'gender_id'      => Gender::class,
            'nationality_id' => Nationality::class,
            'religion_id'    => Religion::class,
            'faculty_id'     => Faculty::class,
            'department_id'  => Department::class,
            'degree_id'      => Degree::class,
            'scholarship_id' => Scholarship::class,
            'status_id'      => StudentStatus::class,
        ];

        foreach ($lookups as $field => $model) {
            $rules[$field] = ['nullable', 'integer', Rule::exists((new $model)->getTable(), $field)];
        }

        $rules['major_id'] = ['required', 'integer', Rule::exists('majors', 'major_id')];
        $rules['study_shift_id'] = ['nullable', 'integer', Rule::exists((new StudyShift)->getTable(), 'shift_id')];

        foreach (['home', 'current'] as $prefix) {
            $rules["{$prefix}_city_id"]     = ['nullable', 'integer', Rule::exists((new City)->getTable(), 'city_id')];
            $rules["{$prefix}_district_id"] = ['nullable', 'integer', 'exists:districts,district_id'];
            $rules["{$prefix}_commune_id"]  = ['nullable', 'integer', 'exists:communes,commune_id'];
            $rules["{$prefix}_village_id"]  = ['nullable', 'integer', 'exists:villages,village_id'];
        }

        $data = $request->validate($rules, [
            'email.unique' => 'អ៊ីមែលនេះត្រូវបានប្រើប្រាស់រួចហើយ សូមប្រើអ៊ីមែលផ្សេង។',
        ]);

        $major = Major::findOrFail($data['major_id']);
        $data['faculty_id'] = $major->faculty_id;
        $data['department_id'] = $major->department_id;

        // each level must belong to the one above it
        $chain = [
            ['districts', 'district_id', 'city_id'],
            ['communes', 'commune_id', 'district_id'],
            ['villages', 'village_id', 'commune_id'],
        ];

        foreach (['home', 'current'] as $prefix) {
            foreach ($chain as [$table, $id, $parent]) {
                $child = $data["{$prefix}_{$id}"] ?? null;

                if ($child && ! DB::table($table)->where($id, $child)
                        ->where($parent, $data["{$prefix}_{$parent}"] ?? null)->exists()) {
                    throw ValidationException::withMessages([
                        "{$prefix}_{$id}" => "The selected {$prefix} address does not match the level above.",
                    ]);
                }
            }
        }

        unset($data['photo']);

        if ($request->hasFile('photo')) {
            if ($student->photo) {
                Storage::disk('public')->delete($student->photo);
            }

            $data['photo'] = $request->file('photo')->store('students', 'public');
        }

        return $data;
    }
}