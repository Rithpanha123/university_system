<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Commune;
use App\Models\Degree;
use App\Models\District;
use App\Models\Gender;
use App\Models\Nationality;
use App\Models\Position;
use App\Models\Staff;
use App\Models\Village;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request)
{
    // Get per_page value (default: 10)
    $perPage = (int) $request->query('per_page', 10);

    // Allow only 10, 20, 50, 100
    if (!in_array($perPage, [10, 20, 50, 100])) {
        $perPage = 10;
    }

    $query = Staff::with(['position', 'currentCity', 'classes.major'])
        ->when($request->filled('search'), function ($query) use ($request) {
            $search = $request->input('search');

            $query->where(function ($query) use ($search) {
                $query->where('staff_code', 'like', "%{$search}%")
                    ->orWhere('staff_name_en', 'like', "%{$search}%")
                    ->orWhere('staff_name_kh', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        });

    if (in_array($request->query('is_active'), ['0', '1'], true)) {
        $query->where('is_active', $request->query('is_active') === '1');
    }

    $staffList = $query->orderBy('staff_name_en')
        ->paginate($perPage)
        ->withQueryString();

    return view('layouts.staffs.index', compact('staffList', 'perPage'));
}

    public function create()
    {
        return view('layouts.staffs.create', $this->formOptions() + [
            'staff' => new Staff(),
        ]);
    }

    public function show(Staff $staff)
    {
        $staff->load([
            'gender',
            'nationality',
            'degree',
            'position',
            'homeVillage',
            'homeCommune',
            'homeDistrict',
            'homeCity',
            'currentVillage',
            'currentCommune',
            'currentDistrict',
            'currentCity',
            'createdBy',
            'updatedBy',
        ]);

        return view('layouts.staffs.show', compact('staff'));
    }

    public function edit(Staff $staff)
    {
        return view('layouts.staffs.create', $this->formOptions() + [
            'staff' => $staff,
        ]);
    }

    private function formOptions(): array
    {
        return [
            'genders' => Gender::orderBy('gender_name')->get(),
            'nationalities' => Nationality::orderBy('nationality_name')->get(),
            'degrees' => Degree::orderBy('degree_name_en')->get(),
            'positions' => Position::where('is_active', true)->orderBy('position_name')->get(),
            'cities' => City::orderBy('city_name')->get(),
            'districts' => District::orderBy('district_name')->get(),
            'communes' => Commune::orderBy('commune_name')->get(),
            'villages' => Village::orderBy('village_name')->get(),
        ];
    }

    private function validationRules(?Staff $staff = null): array
    {
        $unique = function (string $column) use ($staff) {
            $rule = Rule::unique('staff', $column);

            return $staff ? $rule->ignore($staff->staff_id, 'staff_id') : $rule;
        };

        return [
            'staff_code' => ['required', 'string', 'max:20', $unique('staff_code')],
            'staff_name_kh' => 'required|string|max:255',
            'staff_name_en' => 'required|string|max:100',
            'gender_id' => 'nullable|integer|exists:genders,gender_id',
            'date_of_birth' => 'nullable|date',
            'nationality_id' => 'nullable|integer|exists:nationalities,nationality_id',
            'degree_id' => 'nullable|integer|exists:degrees,degree_id',
            'id_card_number' => 'required|string|max:20',
            'ntfs_number' => 'nullable|string|max:20',
            'phone_number' => ['nullable', 'string', 'max:20', $unique('phone_number')],
            'email' => ['nullable', 'email', 'max:50', $unique('email')],
            'position_id' => 'nullable|integer|exists:positions,position_id',
            'salary' => 'nullable|string|max:10',
            'hire_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'home_number' => 'nullable|string|max:10',
            'home_street' => 'nullable|string|max:20',
            'home_village_id' => 'nullable|integer|exists:villages,village_id',
            'home_commune_id' => 'nullable|integer|exists:communes,commune_id',
            'home_district_id' => 'nullable|integer|exists:districts,district_id',
            'home_city_id' => 'nullable|integer|exists:cities,city_id',
            'current_home_number' => 'nullable|string|max:10',
            'current_street' => 'nullable|string|max:20',
            'current_village_id' => 'nullable|integer|exists:villages,village_id',
            'current_commune_id' => 'nullable|integer|exists:communes,commune_id',
            'current_district_id' => 'nullable|integer|exists:districts,district_id',
            'current_city_id' => 'nullable|integer|exists:cities,city_id',
            'photo' => 'nullable|image|max:2048',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->validationRules());

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('staff-photos', 'public');
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['created_by'] = Auth::id();
        Staff::create($validated);

        return redirect()->route('staff.index')->with('success', 'Staff member created successfully.');
    }

    public function update(Request $request, Staff $staff)
    {
        $validated = $request->validate($this->validationRules($staff));

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('staff-photos', 'public');
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['updated_by'] = Auth::id();
        $validated['updated_at'] = now();
        $staff->update($validated);

        return redirect()->route('staff.index')->with('success', 'Staff member updated successfully.');
    }

    public function destroy(Staff $staff)
    {
        $staff->delete();

        return redirect()->route('staff.index')->with('success', 'Staff member deleted successfully.');
    }
}
