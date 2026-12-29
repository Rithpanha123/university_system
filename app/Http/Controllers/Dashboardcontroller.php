<?php

namespace App\Http\Controllers;

use App\Models\Classes;
use App\Models\Course;
use App\Models\Staff;
use App\Models\StudentScore;
use App\Models\UniversityStudent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    /** លំដាប់និទ្ទេសសម្រាប់បង្ហាញក្រាប */
    private const GRADE_ORDER = ['A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'F'];

    /** ឈ្មោះភេទជាភាសាខ្មែរ */
    private const GENDER_LABELS = [
        'male' => 'ប្រុស',
        'female' => 'ស្រី',
        'other' => 'ផ្សេងៗ',
    ];

    public function index()
    {
        $viewer = auth()->user();
        $canViewUsers = $viewer->canViewModule('users');
        $canViewStudents = $viewer->canViewModule('students');
        $canViewClasses = $viewer->canViewModule('classes');
        $canViewStaff = $viewer->canViewModule('staff');
        $canViewScores = $viewer->canViewModule('scores');

        /* ============================================================
           USERS
           ============================================================ */
        $totalUsers = $canViewUsers ? User::count() : 0;
        $activeUsers = $canViewUsers ? User::where('is_active', true)->count() : 0;
        $inactiveUsers = $canViewUsers ? User::where('is_active', false)->count() : 0;
        $newThisMonth = $canViewUsers
            ? User::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count()
            : 0;

        $usersByRole = $canViewUsers
            ? User::with('role')
                ->get()
                ->groupBy(fn ($user) => $user->role->role_name ?? 'N/A')
                ->map->count()
                ->sortDesc()
            : collect();

        $recentUsers = $canViewUsers
            ? User::with(['role', 'gender'])
                ->orderByDesc('created_at')
                ->take(8)
                ->get()
            : collect();

        /* ============================================================
           STUDENTS
           ============================================================ */
        $totalStudents = $canViewStudents ? UniversityStudent::count() : 0;
        $newStudentsThisMonth = $canViewStudents
            ? UniversityStudent::whereMonth('enrollment_date', now()->month)
                ->whereYear('enrollment_date', now()->year)
                ->count()
            : 0;

        $studentsByGender = [];
        if ($canViewStudents) {
            $studentsByGender = UniversityStudent::with('gender')
                ->get()
                ->groupBy(fn ($student) => $this->genderLabel($student->gender->gender_name ?? null))
                ->map->count()
                ->sortDesc()
                ->map(fn ($count, $label) => ['label' => $label, 'value' => (int) $count])
                ->values()
                ->all();
        }

        /* ============================================================
           DISTRIBUTION BARS — និស្សិតតាមថ្នាក់រៀន (fallback: តាមជំនាញ)
           ============================================================ */
        $classBars = [];
        $classBarsTitle = 'និស្សិតតាមថ្នាក់រៀន';
        $classBarsEn = 'Students by class';
        $classBarsUrl = null;

        if ($canViewClasses) {
            $classBarsUrl = route('classes.index');
            $classBars = Classes::withCount('students')
                ->orderByDesc('students_count')
                ->take(6)
                ->get()
                ->map(fn ($class) => [
                    'label' => $class->class_name ?: ($class->class_code ?: 'Class #' . $class->class_id),
                    'value' => (int) $class->students_count,
                ])
                ->all();
        }

        if (collect($classBars)->sum('value') === 0 && $canViewStudents) {
            $classBarsTitle = 'និស្សិតតាមជំនាញ';
            $classBarsEn = 'Students by major';
            $classBarsUrl = route('students.index');
            $classBars = UniversityStudent::with('major')
                ->get()
                ->groupBy(fn ($student) => $student->major->major_name_kh ?? 'គ្មានជំនាញ')
                ->map(fn ($group) => $group->count())
                ->sortDesc()
                ->take(6)
                ->map(fn ($count, $label) => ['label' => $label, 'value' => (int) $count])
                ->values()
                ->all();
        }

        /* ============================================================
           SCORES
           ============================================================ */
        $scoreSummary = [
            'count' => 0,
            'average' => 0,
            'passed' => 0,
            'pass_rate' => 0,
            'grades' => [],
            'url' => $canViewScores ? route('student-scores.index') : null,
        ];
        if ($canViewScores) {
            $count = StudentScore::whereNotNull('total_score')->count();
            $average = $count > 0 ? (float) StudentScore::avg('total_score') : 0;
            $passed = StudentScore::whereNotNull('total_score')->where('total_score', '>=', 50)->count();
            $gradeCounts = StudentScore::whereNotNull('grade')->pluck('grade')->countBy();

            $standardGrades = collect(self::GRADE_ORDER)
                ->filter(fn ($grade) => $gradeCounts->has($grade))
                ->map(fn ($grade) => ['label' => $grade, 'value' => (int) $gradeCounts->get($grade)]);

            $otherGrades = $gradeCounts
                ->reject(fn ($value, $grade) => in_array($grade, self::GRADE_ORDER, true))
                ->map(fn ($value, $grade) => ['label' => (string) $grade, 'value' => (int) $value]);

            $scoreSummary = [
                'count' => $count,
                'average' => round($average, 1),
                'passed' => $passed,
                'pass_rate' => $count > 0 ? (int) round(($passed / $count) * 100) : 0,
                'grades' => $standardGrades->concat($otherGrades)->values()->all(),
                'url' => route('student-scores.index'),
            ];
        }


        /* ============================================================
           UNIVERSITY OVERVIEW (module totals)
           ============================================================ */
        $overviewStats = [];
        if ($canViewStudents) {
            $overviewStats[] = [
                'label' => 'និស្សិតសរុប',
                'en' => 'Students',
                'value' => $totalStudents,
                'icon' => 'fa-user-graduate',
                'accent' => '#7a1424',
                'bg' => '#fbe9ec',
                'url' => route('students.index'),
            ];
        }
        if ($canViewClasses) {
            $overviewStats[] = [
                'label' => 'ថ្នាក់រៀនសរុប',
                'en' => 'Classes',
                'value' => Classes::count(),
                'icon' => 'fa-chalkboard',
                'accent' => '#0f9d8f',
                'bg' => '#e3f6f3',
                'url' => route('classes.index'),
            ];
            $overviewStats[] = [
                'label' => 'មុខវិជ្ជាសរុប',
                'en' => 'Courses',
                'value' => Course::count(),
                'icon' => 'fa-book-open',
                'accent' => '#6366f1',
                'bg' => '#eef0ff',
                'url' => route('courses.index'),
            ];
        }
        if ($canViewStaff) {
            $overviewStats[] = [
                'label' => 'បុគ្គលិកសរុប',
                'en' => 'Staff',
                'value' => Staff::count(),
                'icon' => 'fa-user-tie',
                'accent' => '#c1554a',
                'bg' => '#fdecea',
                'url' => route('staff.index'),
            ];
        }

        /* ============================================================
           MONTHLY TREND — ១២ ខែចុងក្រោយ
           ============================================================ */
        $chartStart = now()->startOfMonth()->subMonths(11);
        $chartEnd = now()->endOfMonth();
        $chartMonths = collect(range(0, 11))
            ->map(fn ($offset) => $chartStart->copy()->addMonths($offset));
        $chartSeries = [];

        if ($canViewStudents) {
            $dates = UniversityStudent::whereBetween('enrollment_date', [
                $chartStart->toDateString(),
                $chartEnd->toDateString(),
            ])->pluck('enrollment_date');
            $chartSeries[] = $this->makeMonthlySeries('និស្សិត', '#7a1424', $dates, $chartMonths);
        }
        if ($canViewUsers) {
            $dates = User::whereBetween('created_at', [$chartStart, $chartEnd])->pluck('created_at');
            $chartSeries[] = $this->makeMonthlySeries('អ្នកប្រើប្រាស់', '#d9a521', $dates, $chartMonths);
        }
        if ($canViewClasses) {
            $dates = Classes::whereBetween('created_at', [$chartStart, $chartEnd])->pluck('created_at');
            $chartSeries[] = $this->makeMonthlySeries('ថ្នាក់រៀន', '#0f9d8f', $dates, $chartMonths);
        }

        return view('layouts.dashboard.home', compact(
            'totalUsers',
            'activeUsers',
            'inactiveUsers',
            'newThisMonth',
            'usersByRole',
            'recentUsers',
            'totalStudents',
            'newStudentsThisMonth',
            'studentsByGender',
            'classBars',
            'classBarsTitle',
            'classBarsEn',
            'classBarsUrl',
            'scoreSummary',
            'overviewStats',
            'chartMonths',
            'chartSeries'
        ));
    }


    private function makeMonthlySeries(
        string $name,
        string $color,
        Collection $dates,
        Collection $months
    ): array {
        $counts = $dates
            ->filter()
            ->countBy(fn ($date) => Carbon::parse($date)->format('Y-m'));

        return [
            'name' => $name,
            'color' => $color,
            'values' => $months
                ->map(fn ($month) => $counts->get($month->format('Y-m'), 0))
                ->all(),
        ];
    }

    private function genderLabel(?string $genderName): string
    {
        $key = mb_strtolower(trim((string) $genderName));
        if ($key === '') {
            return 'មិនបានបញ្ជាក់';
        }

        return self::GENDER_LABELS[$key] ?? $genderName;
    }
}

