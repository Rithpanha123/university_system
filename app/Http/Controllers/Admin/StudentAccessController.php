<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudentAccessGrant;
use App\Models\UniversityStudent;
use App\Services\Access\StudentAccessService;
use App\Services\Access\TermService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admin → Student access: who is unlocked / locked, why, until when, and
 * temporary access for an unpaid student (reason + end date, audit logged).
 */
class StudentAccessController extends Controller
{
    public function __construct(
        private readonly StudentAccessService $access,
        private readonly TermService $terms,
    ) {}

    public function index(Request $request): \Illuminate\Http\Response
    {
        $search = mb_strtolower(trim((string) $request->query('search')));

        $students = UniversityStudent::query()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.$search.'%';

                $query->where(function ($match) use ($term) {
                    $match->whereRaw("LOWER(COALESCE(s_name_kh, '')) LIKE ?", [$term])
                        ->orWhereRaw("LOWER(COALESCE(s_name_en, '')) LIKE ?", [$term])
                        ->orWhereRaw("LOWER(COALESCE(student_code, '')) LIKE ?", [$term])
                        ->orWhereRaw("LOWER(COALESCE(email, '')) LIKE ?", [$term]);
                });
            })
            ->orderBy('student_code')
            ->paginate(20)
            ->withQueryString();

        $statuses = [];
        $grants = [];

        foreach ($students as $student) {
            $statuses[$student->student_id] = $this->access->status($student);

            try {
                $grants[$student->student_id] = StudentAccessGrant::query()
                    ->where('student_id', $student->student_id)
                    ->orderByDesc('grant_id')
                    ->limit(5)
                    ->get();
            } catch (\Throwable) {
                $grants[$student->student_id] = collect();
            }
        }

        return response()->view('layouts.admin.student-access', [
            'students' => $students,
            'statuses' => $statuses,
            'grants' => $grants,
            'search' => $search,
            'academicYear' => $this->terms->currentYear()?->name,
            'graceDays' => $this->access->graceDays(),
            'reminderDays' => $this->access->reminderDaysBefore(),
        ]);
    }

    public function storeGrant(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:university_students,student_id'],
            'ends_on' => ['required', 'date', 'after_or_equal:today'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $student = UniversityStudent::query()->findOrFail($validated['student_id']);

        $grant = $this->access->grant(
            $student,
            (string) $validated['ends_on'],
            (string) $validated['reason'],
            Auth::id() !== null ? (int) Auth::id() : null
        );

        return redirect()
            ->route('admin.access.index', array_filter(['search' => $request->query('search')]))
            ->with('success', 'បានផ្តល់សិទ្ធិបណ្តោះអាសន្នរហូតដល់ '.$grant->ends_on->format('d/m/Y').'។ (Temporary access granted.)');
    }

    public function revokeGrant(StudentAccessGrant $grant): RedirectResponse
    {
        $this->access->revoke($grant, Auth::id() !== null ? (int) Auth::id() : null);

        return redirect()
            ->route('admin.access.index')
            ->with('success', 'បានដកសិទ្ធិបណ្តោះអាសន្នវិញ។ (Temporary access revoked.)');
    }
}
