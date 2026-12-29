<?php

namespace App\Http\Controllers;

use App\Models\ClassAttendanceRecord;
use App\Models\ClassAttendanceSession;
use App\Models\Classes;
use App\Models\Instructor;
use App\Models\Staff;
use App\Models\StudentCourse;
use App\Models\UniversityStudent;
use App\Services\AttendanceScoreService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClassAttendanceController extends Controller
{
    private const STATUSES = ['Present', 'Late', 'Excused', 'Absent'];

    public function __construct(private AttendanceScoreService $attendanceScoreService)
    {
    }

    public function index()
    {
        if ($this->hasRole('student')) {
            return redirect()->route('attendance.scan.page');
        }
        $this->authorizeAttendanceManagement();

        $classes = $this->assignedClasses();
        $sessions = ClassAttendanceSession::query()
            ->with(['classRoom', 'course', 'semester'])
            ->whereIn('class_id', $classes->pluck('class_id'))
            ->orderByDesc('session_at')
            ->limit(500)
            ->get();
        $sessionLimit = $this->dailySessionLimit();
        $isAdmin = $this->hasRole('admin');

        return view('layouts.attendance.index', compact('classes', 'sessions', 'sessionLimit', 'isAdmin'));
    }

    public function store(Request $request)
    {
        $this->authorizeAttendanceManagement();
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,class_id'],
            'course_id' => ['required', 'integer', 'exists:courses,course_id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,semester_id'],
            'session_at' => ['required', 'date'],
            'late_after_minutes' => ['required', 'integer', 'min:0', 'max:180'],
        ]);

        $class = Classes::query()->findOrFail($validated['class_id']);
        $this->authorizeClassAccess($class);
        $students = $this->enrolledStudents(
            $class,
            (int) $validated['course_id'],
            (int) $validated['semester_id']
        );
        abort_if($students->isEmpty(), 422, 'មុខវិជ្ជានេះមិនមាននិស្សិតបានចុះឈ្មោះទេ។');

        $session = DB::transaction(function () use ($validated, $students) {
            Classes::query()
                ->whereKey($validated['class_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $this->hasRole('admin')) {
                $sessionDate = Carbon::parse($validated['session_at'])->toDateString();
                $sessionsToday = ClassAttendanceSession::query()
                    ->where('class_id', $validated['class_id'])
                    ->where('course_id', $validated['course_id'])
                    ->whereDate('session_at', $sessionDate)
                    ->count();

                if ($sessionsToday >= $this->dailySessionLimit()) {
                    throw ValidationException::withMessages([
                        'session_at' => "មុខវិជ្ជានេះបានបើកវគ្គវត្តមាន {$sessionsToday} ដងរួចហើយនៅថ្ងៃទី "
                            . Carbon::parse($validated['session_at'])->format('d/m/Y')
                            . " ដល់កម្រិត {$this->dailySessionLimit()} ដងក្នុងមួយថ្ងៃ។ Admin អាចបើកបន្ថែមបាន។",
                    ]);
                }
            }

            $now = now();
            $session = ClassAttendanceSession::query()->create([
                'class_id' => $validated['class_id'],
                'course_id' => $validated['course_id'],
                'semester_id' => $validated['semester_id'],
                'session_at' => $validated['session_at'],
                'late_after_minutes' => $validated['late_after_minutes'],
                'status' => 'open',
                'opened_by' => Auth::id(),
                'opened_at' => $now,
            ]);

            $records = $students->map(fn (object $student) => [
                'attendance_session_id' => $session->attendance_session_id,
                'student_id' => $student->student_id,
                'status' => 'Absent',
                'marked_by' => Auth::id(),
                'marked_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

            ClassAttendanceRecord::query()->insert($records);
            $this->attendanceScoreService->syncForSession(
                $session,
                $students->pluck('student_id')->map(fn ($id) => (int) $id)->all()
            );

            return $session;
        });

        return redirect()
            ->route('attendance.sessions.show', $session)
            ->with('success', 'បានបើកវត្តមាន។ សូមចុច “មកទាំងអស់” រួចកែស្ថានភាពនិស្សិតដែលអវត្តមាន។');
    }

    public function updateDailyLimit(Request $request)
    {
        abort_unless($this->hasRole('admin'), 403);

        $validated = $request->validate([
            'max_sessions_per_day' => ['required', 'integer', Rule::in([1, 2])],
        ]);
        $setting = DB::table('class_attendance_settings')
            ->where('settings_id', 1)
            ->exists();
        $values = [
            'max_sessions_per_day' => (int) $validated['max_sessions_per_day'],
            'updated_by' => Auth::id(),
            'updated_at' => now(),
        ];

        if ($setting) {
            DB::table('class_attendance_settings')
                ->where('settings_id', 1)
                ->update($values);
        } else {
            DB::table('class_attendance_settings')->insert($values + [
                'settings_id' => 1,
                'created_at' => now(),
            ]);
        }

        return redirect()
            ->route('attendance.index')
            ->with('success', 'បានកំណត់ចំនួនវគ្គវត្តមានអតិបរមាក្នុងមួយថ្ងៃ។');
    }

    public function show(int $session)
    {
        $attendanceSession = ClassAttendanceSession::query()
            ->with(['classRoom', 'course', 'semester'])
            ->findOrFail($session);
        $this->authorizeClassAccess($attendanceSession->classRoom);

        $records = $attendanceSession->records()
            ->with(['student', 'markedBy'])
            ->get()
            ->sortBy(fn (ClassAttendanceRecord $record) =>
                mb_strtolower((string) $record->student?->student_code))
            ->values();

        return view('layouts.attendance.session', [
            'session' => $attendanceSession,
            'records' => $records,
            'statuses' => self::STATUSES,
        ]);
    }

    public function issueQr(int $session)
    {
        $attendanceSession = ClassAttendanceSession::query()->findOrFail($session);
        $this->authorizeClassAccess($attendanceSession->classRoom);
        abort_if($attendanceSession->status !== 'open', 409, 'វគ្គវត្តមាននេះបានបិទហើយ។');

        $expiresAt = now()->addSeconds(30);

        return response()->json([
            'url' => URL::temporarySignedRoute(
                'attendance.scan.validate',
                $expiresAt,
                ['session' => $attendanceSession->attendance_session_id]
            ),
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
    }

    public function live(int $session)
    {
        $attendanceSession = ClassAttendanceSession::query()->findOrFail($session);
        $this->authorizeClassAccess($attendanceSession->classRoom);

        $records = $attendanceSession->records()
            ->with('student')
            ->whereNotNull('scanned_at')
            ->orderBy('scanned_at')
            ->get();

        return response()->json([
            'scanned_count' => $records->count(),
            'total_count' => $attendanceSession->records()->count(),
            'students' => $records->map(fn (ClassAttendanceRecord $record) => [
                'student_code' => $record->student?->student_code,
                'name' => $record->student?->s_name_kh ?: $record->student?->s_name_en,
                'status' => $record->status,
                'status_label' => $this->statusLabel($record->status),
                'scanned_at' => $record->scanned_at?->format('H:i:s'),
            ])->values(),
        ]);
    }

    public function validateQr(int $session)
    {
        $attendanceSession = ClassAttendanceSession::query()->findOrFail($session);
        abort_if($attendanceSession->status !== 'open', 410, 'វគ្គវត្តមាននេះបានបិទហើយ។');

        return response()->json(['valid' => true]);
    }

    public function scanPage()
    {
        abort_unless($this->hasRole('student'), 403);
        $student = $this->studentForCurrentUser();
        $records = ClassAttendanceRecord::query()
            ->with(['session.classRoom', 'session.course', 'session.semester'])
            ->where('student_id', $student->student_id)
            ->whereNotNull('scanned_at')
            ->orderByDesc('scanned_at')
            ->limit(20)
            ->get();

        return view('layouts.attendance.scan', compact('student', 'records'));
    }

    public function scan(Request $request, int $session)
    {
        abort_unless($this->hasRole('student'), 403);
        $validated = $request->validate([
            'qr_url' => ['required', 'string', 'max:2048'],
            'device_key' => ['required', 'string', 'size:64'],
        ]);
        abort_unless(
            preg_match('/\A[a-f0-9]{64}\z/', $validated['device_key']) === 1,
            422,
            'លេខសម្គាល់ឧបករណ៍មិនត្រឹមត្រូវទេ។'
        );

        $qrPath = parse_url($validated['qr_url'], PHP_URL_PATH);
        $expectedPath = route('attendance.scan.validate', ['session' => $session], false);
        abort_unless(
            is_string($qrPath) && rtrim($qrPath, '/') === rtrim($expectedPath, '/'),
            403,
            'QR មិនត្រឹមត្រូវសម្រាប់វគ្គនេះទេ។'
        );

        $signedRequest = Request::create($validated['qr_url'], 'GET');
        abort_unless(URL::hasValidSignature($signedRequest), 403, 'QR បានផុតកំណត់ ឬមិនត្រឹមត្រូវ។');

        $student = $this->studentForCurrentUser();
        $deviceHash = hash('sha256', $validated['device_key']);

        $result = DB::transaction(function () use ($session, $student, $deviceHash) {
            $attendanceSession = ClassAttendanceSession::query()
                ->whereKey($session)
                ->lockForUpdate()
                ->firstOrFail();
            abort_if($attendanceSession->status !== 'open', 410, 'វគ្គវត្តមាននេះបានបិទហើយ។');

            $record = ClassAttendanceRecord::query()
                ->where('attendance_session_id', $attendanceSession->attendance_session_id)
                ->where('student_id', $student->student_id)
                ->lockForUpdate()
                ->first();
            abort_unless($record, 403, 'អ្នកមិនបានចុះឈ្មោះក្នុងមុខវិជ្ជានេះទេ។');
            abort_if($record->scanned_at, 409, 'គណនីនេះបានស្កេនវត្តមានរួចហើយ។');

            $existingDevice = DB::table('class_attendance_device_claims')
                ->where('attendance_session_id', $attendanceSession->attendance_session_id)
                ->where('device_key_hash', $deviceHash)
                ->first();
            abort_if(
                $existingDevice && (int) $existingDevice->student_id !== (int) $student->student_id,
                409,
                'ឧបករណ៍នេះបានប្រើចុះវត្តមានឱ្យនិស្សិតផ្សេងរួចហើយ។'
            );

            $scannedAt = now();
            $lateAt = $attendanceSession->session_at
                ->copy()
                ->addMinutes((int) $attendanceSession->late_after_minutes);
            $status = $scannedAt->greaterThan($lateAt) ? 'Late' : 'Present';

            if (! $existingDevice) {
                DB::table('class_attendance_device_claims')->insert([
                    'attendance_session_id' => $attendanceSession->attendance_session_id,
                    'student_id' => $student->student_id,
                    'device_key_hash' => $deviceHash,
                    'first_seen_at' => $scannedAt,
                ]);
            }

            DB::table('class_attendance_audits')->insert([
                'attendance_record_id' => $record->attendance_record_id,
                'old_status' => $record->status,
                'new_status' => $status,
                'old_remarks' => $record->remarks,
                'new_remarks' => $record->remarks,
                'changed_by' => Auth::id(),
                'changed_at' => $scannedAt,
            ]);

            $record->update([
                'status' => $status,
                'scanned_at' => $scannedAt,
                'marked_by' => Auth::id(),
                'marked_at' => $scannedAt,
            ]);
            $this->attendanceScoreService->syncForSession(
                $attendanceSession,
                [(int) $student->student_id]
            );

            return [
                'status' => $status,
                'status_label' => $this->statusLabel($status),
                'scanned_at' => $scannedAt->format('d/m/Y H:i:s'),
            ];
        });

        return response()->json([
            'message' => 'បានចុះវត្តមានដោយជោគជ័យ។',
            'student_name' => $student->s_name_kh ?: $student->s_name_en,
            ...$result,
        ]);
    }

    public function updateRecords(Request $request, int $session)
    {
        $attendanceSession = ClassAttendanceSession::query()->findOrFail($session);
        $this->authorizeClassAccess($attendanceSession->classRoom);

        $validated = $request->validate([
            'attendance' => ['required', 'array', 'min:1'],
            'attendance.*.status' => ['required', 'string', Rule::in(self::STATUSES)],
            'attendance.*.remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $eligibleIds = $attendanceSession->records()
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $submittedIds = array_map('intval', array_keys($validated['attendance']));

        abort_if(array_diff($submittedIds, $eligibleIds), 403);
        if (array_diff($eligibleIds, $submittedIds)) {
            throw ValidationException::withMessages([
                'attendance' => 'សូមរក្សាទុកស្ថានភាពនិស្សិតគ្រប់រូបក្នុងថ្នាក់។',
            ]);
        }

        DB::transaction(function () use ($attendanceSession, $validated) {
            $records = $attendanceSession->records()
                ->lockForUpdate()
                ->get()
                ->keyBy('student_id');

            foreach ($validated['attendance'] as $studentId => $input) {
                $record = $records->get((int) $studentId);
                abort_unless($record, 403);

                $remarks = $input['remarks'] ?? null;
                if ($record->status === $input['status'] && $record->remarks === $remarks) {
                    continue;
                }

                DB::table('class_attendance_audits')->insert([
                    'attendance_record_id' => $record->attendance_record_id,
                    'old_status' => $record->status,
                    'new_status' => $input['status'],
                    'old_remarks' => $record->remarks,
                    'new_remarks' => $remarks,
                    'changed_by' => Auth::id(),
                    'changed_at' => now(),
                ]);

                $record->update([
                    'status' => $input['status'],
                    'remarks' => $remarks,
                    'marked_by' => Auth::id(),
                    'marked_at' => now(),
                ]);
            }

            $this->attendanceScoreService->syncForSession(
                $attendanceSession,
                array_map('intval', array_keys($validated['attendance']))
            );
        });

        return redirect()
            ->route('attendance.sessions.show', $attendanceSession)
            ->with('success', 'បានរក្សាទុកវត្តមាន។');
    }

    public function close(int $session)
    {
        $attendanceSession = ClassAttendanceSession::query()->findOrFail($session);
        $this->authorizeClassAccess($attendanceSession->classRoom);
        abort_if($attendanceSession->status === 'closed', 409, 'វត្តមាននេះបានបិទរួចហើយ។');

        DB::transaction(function () use ($attendanceSession) {
            $lockedSession = ClassAttendanceSession::query()
                ->whereKey($attendanceSession->attendance_session_id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_if($lockedSession->status === 'closed', 409, 'វត្តមាននេះបានបិទរួចហើយ។');

            $lockedSession->update([
                'status' => 'closed',
                'closed_by' => Auth::id(),
                'closed_at' => now(),
            ]);
        });

        return redirect()
            ->route('attendance.sessions.show', $attendanceSession)
            ->with('success', 'បានបិទវត្តមាន។');
    }

    public function destroy(int $session)
    {
        abort_unless($this->hasRole('admin'), 403);

        DB::transaction(function () use ($session) {
            $attendanceSession = ClassAttendanceSession::query()
                ->whereKey($session)
                ->lockForUpdate()
                ->firstOrFail();
            $studentIds = $attendanceSession->records()->pluck('student_id')->map(fn ($id) => (int) $id)->all();

            $attendanceSession->delete();
            $this->attendanceScoreService->syncForOffering(
                (int) $attendanceSession->class_id,
                (int) $attendanceSession->course_id,
                (int) $attendanceSession->semester_id,
                $studentIds
            );
        });

        return redirect()
            ->route('attendance.index')
            ->with('success', 'បានលុបវគ្គវត្តមាន និងកំណត់ត្រាពាក់ព័ន្ធជាអចិន្ត្រៃយ៍។');
    }

    private function assignedClasses()
    {
        $query = Classes::query()
            ->with(['semester', 'studentCourses.course', 'studentCourses.semester'])
            ->orderBy('class_name');

        if ($this->hasRole('teacher') && ! $this->hasRole('admin')) {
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

        return $query->get()->map(function (Classes $class) {
            $class->setAttribute(
                'attendance_offerings',
                $class->studentCourses
                    ->filter(fn (StudentCourse $enrollment) =>
                        $enrollment->status !== 'Dropped'
                        && $enrollment->course
                        && ($enrollment->semester || $class->semester))
                    ->map(fn (StudentCourse $enrollment) => (object) [
                        'course_id' => $enrollment->course_id,
                        'semester_id' => $enrollment->semester_id ?: $class->semester_id,
                        'course' => $enrollment->course,
                        'semester' => $enrollment->semester ?: $class->semester,
                    ])
                    ->unique(fn (object $offering) =>
                        $offering->course_id . ':' . $offering->semester_id)
                    ->values()
            );

            return $class;
        });
    }

    private function enrolledStudents(Classes $class, int $courseId, int $semesterId)
    {
        return DB::table('student_courses as enrollments')
            ->join('university_students as students', 'students.student_id', '=', 'enrollments.student_id')
            ->where('enrollments.class_id', $class->class_id)
            ->where('enrollments.course_id', $courseId)
            ->where('enrollments.status', '!=', 'Dropped')
            ->where(function ($query) use ($class, $semesterId) {
                $query->where('enrollments.semester_id', $semesterId);
                if ((int) $class->semester_id === $semesterId) {
                    $query->orWhereNull('enrollments.semester_id');
                }
            })
            ->select([
                'students.student_id',
                'students.student_code',
                'students.s_name_kh',
                'students.s_name_en',
            ])
            ->distinct()
            ->orderBy('students.student_code')
            ->get();
    }

    private function authorizeAttendanceManagement(): void
    {
        abort_unless($this->hasRole('admin') || $this->hasRole('teacher'), 403);
    }

    private function dailySessionLimit(): int
    {
        return (int) (DB::table('class_attendance_settings')
            ->where('settings_id', 1)
            ->value('max_sessions_per_day') ?? 1);
    }

    private function studentForCurrentUser(): UniversityStudent
    {
        $email = mb_strtolower(trim((string) Auth::user()?->email));
        $student = UniversityStudent::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->first();

        abort_unless($email !== '' && $student, 403, 'គណនីនេះមិនទាន់ភ្ជាប់ទៅកំណត់ត្រានិស្សិតទេ។');

        return $student;
    }

    private function statusLabel(string $status): string
    {
        return [
            'Present' => 'មក',
            'Late' => 'យឺត',
            'Excused' => 'ច្បាប់',
            'Absent' => 'អវត្តមាន',
        ][$status] ?? $status;
    }

    private function authorizeClassAccess(Classes $class): void
    {
        $this->authorizeAttendanceManagement();
        if ($this->hasRole('teacher') && ! $this->hasRole('admin')) {
            $assignments = $this->teacherAssignments();
            $isAssigned = in_array((int) $class->instructor_id, $assignments['instructor_ids'], true)
                || in_array((int) $class->staff_id, $assignments['staff_ids'], true);

            abort_unless($isAssigned, 403, 'អ្នកមិនទទួលខុសត្រូវថ្នាក់នេះទេ។');
        }
    }

    private function teacherAssignments(): array
    {
        $email = mb_strtolower(trim((string) Auth::user()?->email));
        abort_unless($email !== '', 403, 'គណនីនេះមិនទាន់ភ្ជាប់ទៅកំណត់ត្រាគ្រូ ឬបុគ្គលិកទេ។');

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
            'គណនីនេះមិនទាន់ភ្ជាប់ទៅកំណត់ត្រាគ្រូ ឬបុគ្គលិកទេ။'
        );

        return $assignments;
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