<?php

namespace App\Http\Controllers;

use App\Models\Classes;
use App\Models\ClassCourseScoreSetting;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Instructor;
use App\Models\Major;
use App\Models\Semester;
use App\Models\Staff;
use App\Models\StudyShift;
use App\Models\StudentCourse;
use App\Models\StudentScore;
use App\Models\UniversityStudent;
use App\Services\AttendanceScoreService;
use App\Services\StudentScoreCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentScoreController extends Controller
{
    private const DEFAULT_MAX_POINTS = [
        'attendance_weight' => 15,
        'assignment_weight' => 20,
        'midterm_weight' => 20,
        'final_weight' => 45,
    ];

    public function __construct(
        private AttendanceScoreService $attendanceScoreService,
        private StudentScoreCalculator $scoreCalculator
    ) {
    }

    public function index(Request $request)
    {
        if ($this->hasRole('student')) {
            return $this->studentScores($request);
        }

        abort_unless($this->hasRole('admin') || $this->hasRole('teacher'), 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'course_id' => ['nullable', 'integer', 'exists:courses,course_id'],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,faculty_id'],
            'major_id' => ['nullable', 'integer', 'exists:majors,major_id'],
            'year_level' => ['nullable', 'integer', 'min:1', 'max:6'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,semester_id'],
            'study_shift_id' => ['nullable', 'integer', 'exists:study_shifts,shift_id'],
            'student_count' => ['nullable', 'integer', 'min:0'],
        ]);

        $query = Classes::query()
            ->with([
                'major.faculty',
                'semester',
                'studyShift',
                'studentCourses.course',
            ])
            ->withCount('students');

        $this->scopeToTeacherClasses($query);

        $query
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $term = '%' . mb_strtolower($search) . '%';
                $query->where(function (Builder $match) use ($term) {
                    $match->whereRaw('LOWER(class_name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(class_code, \'\')) LIKE ?', [$term])
                        ->orWhereHas('studentCourses.course', function (Builder $course) use ($term) {
                            $course->whereRaw('LOWER(course_name) LIKE ?', [$term])
                                ->orWhereRaw('LOWER(course_code) LIKE ?', [$term]);
                        })
                        ->orWhereHas('major', function (Builder $major) use ($term) {
                            $major->whereRaw('LOWER(COALESCE(major_name_kh, \'\')) LIKE ?', [$term])
                                ->orWhereRaw('LOWER(COALESCE(major_name_en, \'\')) LIKE ?', [$term]);
                        })
                        ->orWhereHas('major.faculty', function (Builder $faculty) use ($term) {
                            $faculty->whereRaw('LOWER(COALESCE(faculty_name_kh, \'\')) LIKE ?', [$term])
                                ->orWhereRaw('LOWER(COALESCE(faculty_name_en, \'\')) LIKE ?', [$term]);
                        });
                });
            })
            ->when($filters['course_id'] ?? null, fn (Builder $query, int $id) =>
                $query->whereHas('studentCourses', fn (Builder $enrollments) =>
                    $enrollments->where('course_id', $id)->where('status', '!=', 'Dropped')))
            ->when($filters['faculty_id'] ?? null, fn (Builder $query, int $id) =>
                $query->whereHas('major', fn (Builder $major) => $major->where('faculty_id', $id)))
            ->when($filters['major_id'] ?? null, fn (Builder $query, int $id) => $query->where('major_id', $id))
            ->when($filters['year_level'] ?? null, fn (Builder $query, int $level) => $query->where('year_level', $level))
            ->when($filters['semester_id'] ?? null, fn (Builder $query, int $id) => $query->where('semester_id', $id))
            ->when($filters['study_shift_id'] ?? null, fn (Builder $query, int $id) => $query->where('study_shift_id', $id))
            ->when(array_key_exists('student_count', $filters), fn (Builder $query) =>
                $query->has('students', '=', (int) $filters['student_count']))
            ->orderBy('class_name');

        $classes = $query->paginate(12)->withQueryString();

        return view('layouts.student-scores.index', [
            'classes' => $classes,
            'courses' => Course::orderBy('course_name')->get(),
            'faculties' => Faculty::orderBy('faculty_name_kh')->get(),
            'majors' => Major::orderBy('major_name_kh')->get(),
            'semesters' => Semester::orderByDesc('semester_id')->get(),
            'studyShifts' => StudyShift::orderBy('shift_name')->get(),
        ]);
    }

    public function showClass(Request $request, Classes $class)
    {
        $this->authorizeClassAccess($class);
        $class->load(['major.faculty', 'semester', 'studyShift', 'instructor']);

        $allOfferings = $this->offeringsFor($class);
        $semesterOptions = $allOfferings
            ->map(fn (StudentCourse $offering) => $offering->semester)
            ->unique('semester_id')
            ->values();
        $semesterId = $request->integer('semester_id')
            ?: ((int) $class->semester_id ?: (int) $allOfferings->first()?->semester_id);
        $offerings = $allOfferings
            ->filter(fn (StudentCourse $offering) => (int) $offering->semester_id === $semesterId)
            ->values();

        foreach ($offerings as $offering) {
            $studentIds = $this->enrolledStudentIds($class, (int) $offering->course_id, $semesterId);
            $scores = StudentScore::query()
                ->where('class_id', $class->class_id)
                ->where('course_id', $offering->course_id)
                ->where('semester_id', $semesterId)
                ->whereIn('student_id', $studentIds)
                ->get();
            $offering->enrolled_count = $studentIds->count();
            $offering->scored_count = $scores
                ->filter(fn (StudentScore $score) => $this->hasAnyComponent($score))
                ->count();
            $offering->submitted_count = $scores->whereNotNull('submitted_at')->count();
            $offering->score_status = $this->offeringStatus(
                $offering->enrolled_count,
                $offering->scored_count,
                $offering->submitted_count
            );
        }

        $submittedOfferings = $offerings->where('score_status', 'submitted')->count();

        return view('layouts.student-scores.class', compact(
            'class',
            'offerings',
            'semesterOptions',
            'semesterId',
            'submittedOfferings'
        ));
    }

    public function showCourse(Request $request, Classes $class, Course $course)
    {
        $this->authorizeClassAccess($class);
        $class->load(['major.faculty', 'semester', 'studyShift', 'instructor']);

        $offerings = $this->offeringsFor($class);
        $courseOfferings = $offerings
            ->where('course_id', $course->course_id)
            ->values();
        abort_if($courseOfferings->isEmpty(), 404);

        $semesterId = $request->integer('semester_id') ?: (int) $courseOfferings->first()->semester_id;
        $offering = $courseOfferings->first(fn (StudentCourse $item) =>
            (int) $item->semester_id === $semesterId);
        abort_unless($offering, 404);

        $offerings = $offerings
            ->filter(fn (StudentCourse $item) => (int) $item->semester_id === $semesterId)
            ->values();
        $studentIds = $this->enrolledStudentIds($class, (int) $course->course_id, $semesterId);
        $gradeStudents = UniversityStudent::query()
            ->whereIn('student_id', $studentIds)
            ->orderBy('s_name_kh')
            ->get();
        $scores = StudentScore::query()
            ->where('class_id', $class->class_id)
            ->where('course_id', $course->course_id)
            ->where('semester_id', $semesterId)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');
        $setting = $this->scoreSetting($class, $course, $semesterId);
        $attendanceScores = $this->attendanceScoreService->scoresForStudents(
            (int) $class->class_id,
            (int) $course->course_id,
            $semesterId,
            $studentIds->all(),
            (float) $setting->attendance_weight
        );
        $isAdmin = $this->hasRole('admin');

        return view('layouts.student-scores.entry', compact(
            'class',
            'course',
            'semesterId',
            'offerings',
            'offering',
            'gradeStudents',
            'scores',
            'attendanceScores',
            'setting',
            'isAdmin'
        ));
    }

    public function summary(Request $request, Classes $class)
    {
        $this->authorizeClassAccess($class);
        $class->load(['major.faculty', 'semester', 'studyShift']);

        $allOfferings = $this->offeringsFor($class);
        abort_if($allOfferings->isEmpty(), 404, 'No courses are enrolled in this class.');
        $semesterId = $request->integer('semester_id')
            ?: ((int) $class->semester_id ?: (int) $allOfferings->first()->semester_id);
        $offerings = $allOfferings
            ->where('semester_id', $semesterId)
            ->unique('course_id')
            ->values();
        abort_if($offerings->isEmpty(), 404);

        $courseIds = $offerings->pluck('course_id')->map(fn ($id) => (int) $id);
        $enrollments = StudentCourse::query()
            ->where('class_id', $class->class_id)
            ->whereIn('course_id', $courseIds)
            ->where(function (Builder $query) use ($semesterId, $class) {
                $query->where('semester_id', $semesterId);
                if ((int) $class->semester_id === $semesterId) {
                    $query->orWhereNull('semester_id');
                }
            })
            ->where('status', '!=', 'Dropped')
            ->get(['student_id', 'course_id']);
        $studentIds = $enrollments->pluck('student_id')->unique()->values();
        $students = UniversityStudent::query()
            ->whereIn('student_id', $studentIds)
            ->orderBy('s_name_kh')
            ->get();
        $submittedScores = StudentScore::query()
            ->where('class_id', $class->class_id)
            ->where('semester_id', $semesterId)
            ->whereIn('course_id', $courseIds)
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('submitted_at')
            ->get()
            ->keyBy(fn (StudentScore $score) => $score->student_id . ':' . $score->course_id);

        $results = $students->map(function (UniversityStudent $student) use ($enrollments, $offerings, $submittedScores) {
            $studentCourseIds = $enrollments
                ->where('student_id', $student->student_id)
                ->pluck('course_id')
                ->unique()
                ->values();
            $courseScores = [];
            $sum = 0.0;
            $complete = $studentCourseIds->isNotEmpty();

            foreach ($offerings->whereIn('course_id', $studentCourseIds) as $offering) {
                $score = $submittedScores->get($student->student_id . ':' . $offering->course_id);
                $courseScores[$offering->course_id] = $score?->total_score;
                if (! $score) {
                    $complete = false;
                    continue;
                }
                $sum += (float) $score->total_score;
            }

            $courseCount = $studentCourseIds->count();
            $average = $complete && $courseCount > 0 ? round($sum / $courseCount, 2) : null;

            return (object) [
                'student' => $student,
                'course_scores' => $courseScores,
                'total' => $complete ? round($sum, 2) : null,
                'average' => $average,
                'complete' => $complete,
                'grade' => $average === null ? null : $this->scoreCalculator->resultForTotal($average)['grade'],
                'rank' => null,
            ];
        });

        $ranked = $results
            ->where('complete', true)
            ->sortByDesc('average')
            ->values();
        $rank = 0;
        $position = 0;
        $previousAverage = null;
        foreach ($ranked as $result) {
            $position++;
            if ($previousAverage === null || abs($result->average - $previousAverage) >= 0.01) {
                $rank = $position;
            }
            $result->rank = $rank;
            $previousAverage = $result->average;
        }

        return view('layouts.student-scores.summary', compact(
            'class',
            'offerings',
            'semesterId',
            'results'
        ));
    }

    public function saveClassScores(Request $request, Classes $class)
    {
        $this->authorizeClassAccess($class);
        $isSubmitting = $request->input('action') === 'submit';
        $scoreRules = [$isSubmitting ? 'required' : 'nullable', 'numeric', 'min:0'];
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,course_id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,semester_id'],
            'action' => ['required', 'in:save,submit'],
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.attendance_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'scores.*.assignment_score' => $scoreRules,
            'scores.*.midterm_score' => $scoreRules,
            'scores.*.final_score' => $scoreRules,
            'scores.*.remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $courseId = (int) $validated['course_id'];
        $semesterId = (int) $validated['semester_id'];
        abort_unless($this->offeringExists($class, $courseId, $semesterId), 404);
        $setting = $this->scoreSetting($class, Course::findOrFail($courseId), $semesterId);
        $maxima = [
            'attendance_score' => (float) $setting->attendance_weight,
            'assignment_score' => (float) $setting->assignment_weight,
            'midterm_score' => (float) $setting->midterm_weight,
            'final_score' => (float) $setting->final_weight,
        ];

        $scores = $validated['scores'];
        $scoreErrors = [];
        foreach ($scores as $studentId => $input) {
            foreach ($maxima as $field => $maximum) {
                if ($field === 'attendance_score') {
                    continue;
                }
                $value = $input[$field] ?? null;
                if ($value !== null && (float) $value > $maximum) {
                    $scoreErrors["scores.{$studentId}.{$field}"] =
                        "ពិន្ទុនេះមិនអាចលើស {$maximum} បានទេ។";
                }
            }
        }
        if ($scoreErrors) {
            throw ValidationException::withMessages($scoreErrors);
        }

        $submittedIds = array_map('intval', array_keys($scores));
        $eligibleIds = $this->enrolledStudentIds($class, $courseId, $semesterId)->all();
        abort_if(array_diff($submittedIds, $eligibleIds), 403);

        DB::transaction(function () use ($class, $courseId, $semesterId, $scores, $submittedIds, $validated, $maxima) {
            $attendanceScores = $this->attendanceScoreService->scoresForStudents(
                (int) $class->class_id,
                $courseId,
                $semesterId,
                $submittedIds,
                $maxima['attendance_score']
            );
            $allExistingScores = StudentScore::query()
                ->where('course_id', $courseId)
                ->where('semester_id', $semesterId)
                ->whereIn('student_id', $this->enrolledStudentIds($class, $courseId, $semesterId))
                ->lockForUpdate()
                ->get();

            $existingScores = $allExistingScores->groupBy('student_id');

            foreach ($existingScores as $studentScores) {
                foreach ($studentScores as $score) {
                    abort_if(
                        $score->class_id && (int) $score->class_id !== (int) $class->class_id,
                        403,
                        'This score belongs to another class.'
                    );
                    abort_if(
                        in_array((int) $score->student_id, $submittedIds, true) && $score->submitted_at,
                        403,
                        'ពិន្ទុបានបញ្ជូនរួចហើយ។ សូមឱ្យ Admin បើកឱ្យកែជាមុន។'
                    );
                }
            }

            if ($validated['action'] === 'submit') {
                $alreadySubmittedIds = $allExistingScores
                    ->whereNotNull('submitted_at')
                    ->pluck('student_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $openIds = array_diff(
                    $this->enrolledStudentIds($class, $courseId, $semesterId)->all(),
                    $alreadySubmittedIds
                );

                if (array_diff($openIds, $submittedIds)) {
                    throw ValidationException::withMessages([
                        'scores' => 'សូមបញ្ចូលពិន្ទុនិស្សិតទាំងអស់ដែលមិនទាន់បញ្ជូន មុនពេលបញ្ជូន។',
                    ]);
                }
            }

            foreach ($scores as $studentId => $input) {
                $input['attendance_score'] = $attendanceScores[(int) $studentId] ?? 0;
                $result = $this->scoreCalculator->calculate($input);
                $score = StudentScore::query()
                    ->where('student_id', $studentId)
                    ->where('course_id', $courseId)
                    ->where('semester_id', $semesterId)
                    ->where(fn (Builder $query) => $query->where('class_id', $class->class_id)->orWhereNull('class_id'))
                    ->first();

                $attributes = array_merge($result, [
                    'class_id' => $class->class_id,
                    'attendance_score' => $input['attendance_score'] ?? null,
                    'assignment_score' => $input['assignment_score'] ?? null,
                    'midterm_score' => $input['midterm_score'] ?? null,
                    'final_score' => $input['final_score'] ?? null,
                    'remarks' => $input['remarks'] ?? null,
                    'updated_at' => now(),
                    'updated_by' => Auth::id(),
                    'submitted_at' => $validated['action'] === 'submit' ? now() : null,
                ]);

                if ($score) {
                    $score->update($attributes);
                } else {
                    StudentScore::create(array_merge($attributes, [
                        'student_id' => $studentId,
                        'course_id' => $courseId,
                        'semester_id' => $semesterId,
                    ]));
                }
            }
        });

        return redirect()
            ->route('student-scores.classes.courses.show', [
                'class' => $class->class_id,
                'course' => $courseId,
                'semester_id' => $semesterId,
            ])
            ->with('success', $validated['action'] === 'submit'
                ? 'ពិន្ទុត្រូវបានបញ្ជូនដោយជោគជ័យ។'
                : 'ពិន្ទុព្រាងត្រូវបានរក្សាទុក។');
    }

    public function updateWeights(Request $request, Classes $class)
    {
        abort_unless($this->hasRole('admin'), 403);
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,course_id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,semester_id'],
            'attendance_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'assignment_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'midterm_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'final_weight' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $courseId = (int) $validated['course_id'];
        $semesterId = (int) $validated['semester_id'];
        abort_unless($this->offeringExists($class, $courseId, $semesterId), 404);

        $maxTotal = round(
            (float) $validated['attendance_weight']
            + (float) $validated['assignment_weight']
            + (float) $validated['midterm_weight']
            + (float) $validated['final_weight'],
            2
        );
        if ($maxTotal !== 100.0) {
            throw ValidationException::withMessages([
                'attendance_weight' => 'ពិន្ទុអតិបរមាទាំងអស់ត្រូវសរុបឱ្យបាន 100។',
            ]);
        }

        $maxima = [
            'attendance_score' => (float) $validated['attendance_weight'],
            'assignment_score' => (float) $validated['assignment_weight'],
            'midterm_score' => (float) $validated['midterm_weight'],
            'final_score' => (float) $validated['final_weight'],
        ];

        DB::transaction(function () use ($class, $courseId, $semesterId, $validated, $maxima) {
            $scores = StudentScore::query()
                ->where('class_id', $class->class_id)
                ->where('course_id', $courseId)
                ->where('semester_id', $semesterId)
                ->lockForUpdate()
                ->get();

            if ($scores->contains(fn (StudentScore $score) => $score->submitted_at !== null)) {
                throw ValidationException::withMessages([
                    'attendance_weight' => 'សូមបើកពិន្ទុដែលបានបញ្ជូនឱ្យកែឡើងវិញ មុនពេលប្តូរពិន្ទុអតិបរមា។',
                ]);
            }

            $draftErrors = [];
            foreach ($scores as $draft) {
                foreach ($maxima as $field => $maximum) {
                    if ($draft->{$field} !== null && (float) $draft->{$field} > $maximum) {
                        $draftErrors[$this->weightFieldForScore($field)] =
                            'មានពិន្ទុព្រាងលើសពីអតិបរមាថ្មី។ សូមកែពិន្ទុព្រាងទាំងនោះជាមុន។';
                    }
                }
            }
            if ($draftErrors) {
                throw ValidationException::withMessages($draftErrors);
            }

            $setting = ClassCourseScoreSetting::query()->updateOrCreate(
                [
                    'class_id' => $class->class_id,
                    'course_id' => $courseId,
                    'semester_id' => $semesterId,
                ],
                collect($validated)->only(array_keys(self::DEFAULT_MAX_POINTS))->all()
            );

            $scores
                ->whereNull('submitted_at')
                ->each(fn (StudentScore $score) => $score->update($this->scoreCalculator->calculate(
                    $score->only(array_map(
                        fn ($field) => str_replace('_weight', '_score', $field),
                        array_keys(self::DEFAULT_MAX_POINTS)
                    ))
                )));
        });

        return redirect()
            ->route('student-scores.classes.courses.show', [
                'class' => $class->class_id,
                'course' => $courseId,
                'semester_id' => $semesterId,
            ])
            ->with('success', 'ទម្ងន់ពិន្ទុត្រូវបានរក្សាទុក។');
    }

    public function reopen(StudentScore $studentScore)
    {
        abort_unless($this->hasRole('admin'), 403);
        abort_unless($studentScore->class_id, 404, 'ពិន្ទុចាស់នេះមិនមានថ្នាក់ភ្ជាប់ទេ។');

        $studentScore->update([
            'submitted_at' => null,
            'updated_at' => now(),
            'updated_by' => Auth::id(),
        ]);
        $this->attendanceScoreService->syncForOffering(
            (int) $studentScore->class_id,
            (int) $studentScore->course_id,
            (int) $studentScore->semester_id,
            [(int) $studentScore->student_id]
        );

        return redirect()
            ->route('student-scores.classes.courses.show', [
                'class' => $studentScore->class_id,
                'course' => $studentScore->course_id,
                'semester_id' => $studentScore->semester_id,
            ])
            ->with('success', 'បានបើកពិន្ទុឱ្យកែឡើងវិញ។');
    }

    /**
     * ពិន្ទុរបស់និស្សិត (student self-service) — មាន filter តាម
     * ឆ្នាំសិក្សា (academic year) · ឆមាស (semester) · កម្រិតឆ្នាំ (year level)។
     */
    private function studentScores(Request $request)
    {
        $email = mb_strtolower(trim((string) Auth::user()->email));
        $student = UniversityStudent::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();
        abort_unless($email !== '' && $student, 403, 'No student record is linked to this account.');

        $base = fn () => StudentScore::query()
            ->where('student_id', $student->student_id)
            ->where(fn (Builder $query) => $query->whereNotNull('submitted_at')->orWhereNull('class_id'));

        /* ---------- ជម្រើស filter (យកតែអ្វីដែលនិស្សិតនេះមានពិន្ទុពិត) ---------- */
        $rows = $base()->with(['semester', 'classes'])->get();

        $semesters = $rows->pluck('semester')
            ->filter()
            ->unique('semester_id')
            ->sortByDesc(fn (Semester $semester) => sprintf('%s-%02d', (string) $semester->academic_year, (int) ($semester->semester_number ?? 0)))
            ->values();

        $academicYears = $rows->pluck('semester.academic_year')
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $yearLevels = $rows->pluck('classes.year_level')
            ->filter(fn ($level) => $level !== null && $level !== '')
            ->map(fn ($level) => (int) $level)
            ->unique()
            ->sort()
            ->values();

        /* ---------- អាន filter ពី query string (whitelist ត្រឹមតែតម្លៃដែលមាន) ---------- */
        $academicYear = trim((string) $request->query('academic_year', ''));
        $semesterId = (int) $request->query('semester_id', 0);
        $yearLevel = (int) $request->query('year_level', 0);

        if ($academicYear !== '' && ! $academicYears->contains($academicYear)) {
            $academicYear = '';
        }

        if ($semesterId && ! $semesters->contains(fn (Semester $semester) => (int) $semester->semester_id === $semesterId)) {
            $semesterId = 0;
        }

        if ($yearLevel && ! $yearLevels->contains($yearLevel)) {
            $yearLevel = 0;
        }

        $filtered = function () use ($base, $academicYear, $semesterId, $yearLevel) {
            $query = $base()->with(['course', 'semester', 'classes']);

            if ($semesterId) {
                $query->where('semester_id', $semesterId);
            } elseif ($academicYear !== '') {
                $query->whereIn('semester_id', Semester::query()
                    ->where('academic_year', $academicYear)
                    ->pluck('semester_id'));
            }

            if ($yearLevel) {
                $query->whereHas('classes', fn (Builder $class) => $class->where('year_level', $yearLevel));
            }

            return $query;
        };

        /* ---------- សរុប (តាម filter ដែលបានជ្រើស) ---------- */
        $summary = [
            'count' => $filtered()->count(),
            'average' => (float) $filtered()->avg('total_score'),
            'gpa' => (float) $filtered()->avg('gpa_point'),
            'passed' => $filtered()->where('total_score', '>=', 60)->count(),
            'total' => $rows->count(),
        ];
        $summary['failed'] = max(0, $summary['count'] - $summary['passed']);
        $summary['pass_rate'] = $summary['count'] > 0 ? (int) round($summary['passed'] / $summary['count'] * 100) : 0;

        $scores = $filtered()
            ->orderByDesc('semester_id')
            ->orderBy('course_id')
            ->paginate(15)
            ->withQueryString();

        return view('layouts.student-scores.student-index', [
            'student' => $student,
            'scores' => $scores,
            'semesters' => $semesters,
            'academicYears' => $academicYears,
            'yearLevels' => $yearLevels,
            'academicYear' => $academicYear,
            'semesterId' => $semesterId,
            'yearLevel' => $yearLevel,
            'summary' => $summary,
        ]);
    }

    private function offeringsFor(Classes $class)
    {
        $offerings = StudentCourse::query()
            ->where('class_id', $class->class_id)
            ->where('status', '!=', 'Dropped')
            ->select(['course_id', 'semester_id'])
            ->distinct()
            ->get()
            ->map(function (StudentCourse $enrollment) use ($class) {
                $enrollment->semester_id = $enrollment->semester_id ?: $class->semester_id;

                return $enrollment;
            })
            ->unique(fn (StudentCourse $enrollment) => $enrollment->course_id . ':' . $enrollment->semester_id);

        // ទាញមុខវិជ្ជា និងឆមាសម្តងគត់ ជំនួសការ query ម្តងមួយៗ
        $courses = Course::whereIn('course_id', $offerings->pluck('course_id')->filter())->get()->keyBy('course_id');
        $semesters = Semester::whereIn('semester_id', $offerings->pluck('semester_id')->filter())->get()->keyBy('semester_id');

        return $offerings
            ->map(function (StudentCourse $enrollment) use ($courses, $semesters) {
                $enrollment->course = $courses->get($enrollment->course_id);
                $enrollment->semester = $semesters->get($enrollment->semester_id);

                return $enrollment;
            })
            ->filter(fn (StudentCourse $enrollment) => $enrollment->course && $enrollment->semester)
            ->values();
    }

    private function offeringExists(Classes $class, int $courseId, int $semesterId): bool
    {
        return $this->offeringsFor($class)->contains(fn (StudentCourse $offering) =>
            (int) $offering->course_id === $courseId && (int) $offering->semester_id === $semesterId);
    }

    private function enrollmentQuery(Classes $class, int $courseId, int $semesterId): Builder
    {
        return StudentCourse::query()
            ->where('class_id', $class->class_id)
            ->where('course_id', $courseId)
            ->where('status', '!=', 'Dropped')
            ->where(function (Builder $query) use ($class, $semesterId) {
                $query->where('semester_id', $semesterId);
                if ((int) $class->semester_id === $semesterId) {
                    $query->orWhereNull('semester_id');
                }
            });
    }

    private function enrolledStudentIds(Classes $class, int $courseId, int $semesterId)
    {
        return $this->enrollmentQuery($class, $courseId, $semesterId)
            ->distinct()
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id);
    }

    private function scoreSetting(Classes $class, Course $course, int $semesterId): ClassCourseScoreSetting
    {
        return ClassCourseScoreSetting::query()->firstOrNew([
            'class_id' => $class->class_id,
            'course_id' => $course->course_id,
            'semester_id' => $semesterId,
        ], self::DEFAULT_MAX_POINTS);
    }

    private function hasAnyComponent(StudentScore $score): bool
    {
        return collect(['attendance_score', 'assignment_score', 'midterm_score', 'final_score'])
            ->contains(fn ($field) => $score->{$field} !== null);
    }

    private function offeringStatus(int $enrolled, int $scored, int $submitted): string
    {
        if ($enrolled > 0 && $submitted >= $enrolled) {
            return 'submitted';
        }

        return $scored > 0 || $submitted > 0 ? 'draft' : 'not_started';
    }

    private function weightFieldForScore(string $field): string
    {
        return str_replace('_score', '_weight', $field);
    }

    private function scopeToTeacherClasses(Builder $query): void
    {
        if (! $this->hasRole('teacher') || $this->hasRole('admin')) {
            return;
        }

        $assignments = $this->teacherAssignments();
        $query->where(function (Builder $classes) use ($assignments) {
            if ($assignments['instructor_ids']) {
                $classes->whereIn('instructor_id', $assignments['instructor_ids']);
            }
            if ($assignments['staff_ids']) {
                $method = $assignments['instructor_ids'] ? 'orWhereIn' : 'whereIn';
                $classes->{$method}('staff_id', $assignments['staff_ids']);
            }
        });
    }

    private function teacherAssignments(): array
    {
        $email = mb_strtolower(trim((string) Auth::user()?->email));
        abort_unless($email !== '', 403, 'No instructor or staff record is linked to this account.');

        $assignments = [
            'instructor_ids' => Instructor::query()
                ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->pluck('instructor_id')
                ->map(fn ($id) => (int) $id)
                ->all(),
            'staff_ids' => Staff::query()
                ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->pluck('staff_id')
                ->map(fn ($id) => (int) $id)
                ->all(),
        ];

        abort_unless(
            $assignments['instructor_ids'] || $assignments['staff_ids'],
            403,
            'No instructor or staff record is linked to this account.'
        );

        return $assignments;
    }

    private function authorizeClassAccess(Classes $class): void
    {
        abort_unless($this->hasRole('admin') || $this->hasRole('teacher'), 403);
        if ($this->hasRole('teacher') && ! $this->hasRole('admin')) {
            $assignments = $this->teacherAssignments();
            $isAssigned = in_array((int) $class->instructor_id, $assignments['instructor_ids'], true)
                || in_array((int) $class->staff_id, $assignments['staff_ids'], true);

            abort_unless($isAssigned, 403, 'You are not assigned to this class.');
        }
    }

    private function hasRole(string $role): bool
    {
        $identifiers = collect([Auth::user()?->role?->role_name, Auth::user()?->role?->role_code])
            ->filter()
            ->map(fn ($identifier) => mb_strtolower(trim($identifier)));
        $allowed = array_map(
            fn ($identifier) => mb_strtolower(trim($identifier)),
            array_merge([$role], config("permissions.role_aliases.{$role}", []))
        );

        return $identifiers->intersect($allowed)->isNotEmpty();
    }
}