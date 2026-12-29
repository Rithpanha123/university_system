<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClassAttendanceTest extends TestCase
{
    public function test_application_uses_cambodia_timezone(): void
    {
        $this->assertSame('Asia/Phnom_Penh', config('app.timezone'));
        $this->assertSame('Asia/Phnom_Penh', date_default_timezone_get());
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('roles', function (Blueprint $table) {
            $table->increments('role_id');
            $table->string('role_name');
            $table->string('role_code')->nullable();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('user_id');
            $table->string('username')->unique();
            $table->string('password_hash');
            $table->string('email')->nullable();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('instructors', function (Blueprint $table) {
            $table->increments('instructor_id');
            $table->string('email')->nullable();
        });
        Schema::create('staff', function (Blueprint $table) {
            $table->increments('staff_id');
            $table->string('email')->nullable();
        });
        Schema::create('classes', function (Blueprint $table) {
            $table->increments('class_id');
            $table->string('class_code')->nullable();
            $table->string('class_name');
            $table->unsignedInteger('semester_id')->nullable();
            $table->unsignedInteger('instructor_id')->nullable();
            $table->unsignedInteger('staff_id')->nullable();
        });
        Schema::create('courses', function (Blueprint $table) {
            $table->increments('course_id');
            $table->string('course_code')->nullable();
            $table->string('course_name');
            $table->integer('credits')->default(3);
        });
        Schema::create('semesters', function (Blueprint $table) {
            $table->increments('semester_id');
            $table->string('semester_name')->nullable();
            $table->integer('semester_number')->nullable();
        });
        Schema::create('student_courses', function (Blueprint $table) {
            $table->bigIncrements('enrollment_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('course_id');
            $table->unsignedInteger('class_id')->nullable();
            $table->unsignedInteger('semester_id')->nullable();
            $table->string('status')->default('Enrolled');
        });
        Schema::create('university_students', function (Blueprint $table) {
            $table->increments('student_id');
            $table->string('student_code')->nullable();
            $table->string('s_name_kh')->nullable();
            $table->string('s_name_en')->nullable();
            $table->string('email')->nullable();
        });
        Schema::create('student_scores', function (Blueprint $table) {
            $table->increments('score_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('course_id');
            $table->unsignedInteger('semester_id');
            $table->unsignedInteger('class_id')->nullable();
            $table->decimal('attendance_score', 5, 2)->nullable();
            $table->decimal('assignment_score', 5, 2)->nullable();
            $table->decimal('midterm_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->decimal('total_score', 5, 2)->default(0);
            $table->string('grade')->nullable();
            $table->decimal('gpa_point', 3, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
        });
        Schema::create('class_course_score_settings', function (Blueprint $table) {
            $table->bigIncrements('setting_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('course_id');
            $table->unsignedInteger('semester_id');
            $table->decimal('attendance_weight', 5, 2)->default(15);
            $table->decimal('assignment_weight', 5, 2)->default(20);
            $table->decimal('midterm_weight', 5, 2)->default(20);
            $table->decimal('final_weight', 5, 2)->default(45);
            $table->timestamps();
        });

        $migration = require base_path('database/migrations/2026_12_26_000001_create_class_attendance_tables.php');
        $migration->up();
        $deviceMigration = require base_path('database/migrations/2026_12_26_000002_create_class_attendance_device_claims.php');
        $deviceMigration->up();
        $settingsMigration = require base_path('database/migrations/2026_12_26_000003_create_class_attendance_settings_table.php');
        $settingsMigration->up();
    }

    public function test_assigned_teacher_can_open_mark_and_close_manual_attendance(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('A-101', $instructorId);
        [$courseId, $semesterId, $presentStudentId, $excusedStudentId, $submittedStudentId] = $this->createOffering($class, [
            ['STU-001', 'Student One'],
            ['STU-002', 'Student Two'],
            ['STU-003', 'Student Three'],
        ]);
        $this->createScoreRow($presentStudentId, $class, $courseId, $semesterId, [
            'attendance_score' => 5,
            'assignment_score' => 10,
            'midterm_score' => 10,
            'final_score' => 20,
            'total_score' => 45,
        ]);
        $this->createScoreRow($excusedStudentId, $class, $courseId, $semesterId, [
            'attendance_score' => 5,
            'assignment_score' => 10,
            'midterm_score' => 10,
            'final_score' => 20,
            'total_score' => 45,
        ]);
        $this->createScoreRow($submittedStudentId, $class, $courseId, $semesterId, [
            'attendance_score' => 7,
            'assignment_score' => 10,
            'midterm_score' => 10,
            'final_score' => 20,
            'total_score' => 47,
            'submitted_at' => now(),
        ]);

        $this->actingAs($teacher)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('ថ្នាក់ A-101')
            ->assertSee('Course 101');

        $this->actingAs($teacher)
            ->post(route('attendance.sessions.store'), [
                'class_id' => $class->class_id,
                'course_id' => $courseId,
                'semester_id' => $semesterId,
                'session_at' => '2026-12-26T09:00',
                'late_after_minutes' => 15,
            ])
            ->assertRedirect();

        $sessionId = DB::table('class_attendance_sessions')->value('attendance_session_id');
        $students = DB::table('student_courses')
            ->where('class_id', $class->class_id)
            ->orderBy('student_id')
            ->pluck('student_id');
        $this->assertSame(3, DB::table('class_attendance_records')
            ->where('attendance_session_id', $sessionId)
            ->count());
        $this->assertSame(3, DB::table('class_attendance_records')
            ->where('attendance_session_id', $sessionId)
            ->where('status', 'Absent')
            ->count());
        $this->assertDatabaseHas('student_scores', [
            'student_id' => $presentStudentId,
            'attendance_score' => 0,
            'total_score' => 40,
        ]);

        $this->actingAs($teacher)
            ->get(route('attendance.sessions.show', $sessionId))
            ->assertOk()
            ->assertSee('មកទាំងអស់')
            ->assertSee('STU-001')
            ->assertSee('STU-002')
            ->assertSee('STU-003');

        $this->actingAs($teacher)
            ->put(route('attendance.sessions.records.update', $sessionId), [
                'attendance' => [
                    $students[0] => ['status' => 'Present', 'remarks' => ''],
                    $students[1] => ['status' => 'Excused', 'remarks' => 'មានច្បាប់'],
                    $students[2] => ['status' => 'Present', 'remarks' => ''],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('class_attendance_records', [
            'attendance_session_id' => $sessionId,
            'student_id' => $students[0],
            'status' => 'Present',
            'marked_by' => $teacher->user_id,
        ]);
        $this->assertDatabaseHas('class_attendance_records', [
            'attendance_session_id' => $sessionId,
            'student_id' => $students[1],
            'status' => 'Excused',
            'remarks' => 'មានច្បាប់',
        ]);
        $this->assertDatabaseHas('student_scores', [
            'student_id' => $presentStudentId,
            'attendance_score' => 1,
            'total_score' => 41,
        ]);
        $this->assertDatabaseHas('student_scores', [
            'student_id' => $excusedStudentId,
            'attendance_score' => 0.5,
            'total_score' => 40.5,
        ]);
        $this->assertDatabaseHas('student_scores', [
            'student_id' => $submittedStudentId,
            'attendance_score' => 7,
            'total_score' => 47,
        ]);
        $this->assertSame(3, DB::table('class_attendance_audits')->count());

        $this->actingAs($teacher)
            ->post(route('attendance.sessions.close', $sessionId))
            ->assertRedirect();

        $this->assertDatabaseHas('class_attendance_sessions', [
            'attendance_session_id' => $sessionId,
            'status' => 'closed',
            'closed_by' => $teacher->user_id,
        ]);
    }

    public function test_teacher_cannot_open_attendance_for_an_unassigned_class(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $ownInstructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $otherInstructorId = DB::table('instructors')->insertGetId(['email' => 'other@example.test']);
        $this->createClass('OWN', $ownInstructorId);
        $otherClass = $this->createClass('OTHER', $otherInstructorId);
        [$courseId, $semesterId] = $this->createOffering($otherClass, [['OTHER-001', 'Other Student']]);

        $this->actingAs($teacher)
            ->post(route('attendance.sessions.store'), [
                'class_id' => $otherClass->class_id,
                'course_id' => $courseId,
                'semester_id' => $semesterId,
                'session_at' => '2026-12-26T09:00',
                'late_after_minutes' => 15,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('class_attendance_sessions', 0);
    }

    public function test_student_cannot_open_teacher_attendance_management(): void
    {
        $student = $this->createUser('Student', 'student@example.test');

        $this->actingAs($student)
            ->get(route('attendance.index'))
            ->assertForbidden();
    }

    public function test_admin_configures_teacher_daily_limit_and_can_override_it(): void
    {
        $admin = $this->createUser('Admin', 'admin@example.test');
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('LIMIT-101', $instructorId);
        [$courseId, $semesterId] = $this->createOffering($class, [['LIMIT-001', 'Limit Student']]);
        [$otherCourseId, $otherSemesterId] = $this->createOffering($class, [['LIMIT-002', 'Other Course Student']]);

        $this->actingAs($teacher)
            ->put(route('attendance.settings.daily-limit.update'), ['max_sessions_per_day' => 2])
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('attendance.settings.daily-limit.update'), ['max_sessions_per_day' => 1])
            ->assertRedirect(route('attendance.index'));

        $this->actingAs($admin)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('កំណត់ចំនួនបើកវត្តមានប្រចាំថ្ងៃ')
            ->assertSee('រក្សាទុកការកំណត់');

        $sessionData = [
            'class_id' => $class->class_id,
            'course_id' => $courseId,
            'semester_id' => $semesterId,
            'session_at' => '2026-12-26T09:00',
            'late_after_minutes' => 15,
        ];

        $this->actingAs($teacher)
            ->post(route('attendance.sessions.store'), $sessionData)
            ->assertRedirect();
        $this->actingAs($teacher)
            ->post(route('attendance.sessions.store'), $sessionData)
            ->assertSessionHasErrors('session_at');

        $this->actingAs($teacher)
            ->post(route('attendance.sessions.store'), array_merge($sessionData, [
                'course_id' => $otherCourseId,
                'semester_id' => $otherSemesterId,
            ]))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('attendance.sessions.store'), $sessionData)
            ->assertRedirect();

        $this->assertSame(2, DB::table('class_attendance_sessions')
            ->where('class_id', $class->class_id)
            ->where('course_id', $courseId)
            ->whereDate('session_at', '2026-12-26')
            ->count());
        $this->assertSame(3, DB::table('class_attendance_sessions')
            ->where('class_id', $class->class_id)
            ->count());
    }

    public function test_teacher_may_open_two_sessions_when_admin_sets_daily_limit_to_two(): void
    {
        $admin = $this->createUser('Admin', 'admin-two@example.test');
        $teacher = $this->createUser('Teacher', 'teacher-two@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher-two@example.test']);
        $class = $this->createClass('LIMIT-201', $instructorId);
        [$courseId, $semesterId] = $this->createOffering($class, [['LIMIT-201-001', 'Limit Student']]);

        $this->actingAs($admin)
            ->put(route('attendance.settings.daily-limit.update'), ['max_sessions_per_day' => 2])
            ->assertRedirect();

        $sessionData = [
            'class_id' => $class->class_id,
            'course_id' => $courseId,
            'semester_id' => $semesterId,
            'session_at' => '2026-12-27T09:00',
            'late_after_minutes' => 15,
        ];

        $this->actingAs($teacher)
            ->post(route('attendance.sessions.store'), $sessionData)
            ->assertRedirect();
        $this->actingAs($teacher)
            ->post(route('attendance.sessions.store'), $sessionData)
            ->assertRedirect();
        $this->actingAs($teacher)
            ->post(route('attendance.sessions.store'), $sessionData)
            ->assertSessionHasErrors('session_at');

        $this->assertSame(2, DB::table('class_attendance_sessions')
            ->where('class_id', $class->class_id)
            ->where('course_id', $courseId)
            ->whereDate('session_at', '2026-12-27')
            ->count());
    }

    public function test_only_admin_can_permanently_delete_a_session_and_its_related_records(): void
    {
        $admin = $this->createUser('Admin', 'delete-admin@example.test');
        $teacher = $this->createUser('Teacher', 'delete-teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'delete-teacher@example.test']);
        $class = $this->createClass('DELETE-101', $instructorId);
        [$courseId, $semesterId, $studentId] = $this->createOffering($class, [
            ['DELETE-001', 'Delete Student'],
        ]);
        $this->createScoreRow($studentId, $class, $courseId, $semesterId);
        $sessionId = $this->openSession($teacher, $class, $courseId, $semesterId);
        $recordId = (int) DB::table('class_attendance_records')
            ->where('attendance_session_id', $sessionId)
            ->value('attendance_record_id');

        DB::table('class_attendance_audits')->insert([
            'attendance_record_id' => $recordId,
            'old_status' => 'Absent',
            'new_status' => 'Present',
            'changed_by' => $teacher->user_id,
            'changed_at' => now(),
        ]);
        DB::table('class_attendance_device_claims')->insert([
            'attendance_session_id' => $sessionId,
            'student_id' => $studentId,
            'device_key_hash' => hash('sha256', 'delete-test-device'),
            'first_seen_at' => now(),
        ]);
        $this->actingAs($teacher)
            ->put(route('attendance.sessions.records.update', $sessionId), [
                'attendance' => [$studentId => ['status' => 'Present', 'remarks' => '']],
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('student_scores', [
            'student_id' => $studentId,
            'attendance_score' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('លុប');

        $this->actingAs($teacher)
            ->delete(route('attendance.sessions.destroy', $sessionId))
            ->assertForbidden();
        $this->assertDatabaseHas('class_attendance_sessions', [
            'attendance_session_id' => $sessionId,
        ]);

        $this->actingAs($admin)
            ->delete(route('attendance.sessions.destroy', $sessionId))
            ->assertRedirect(route('attendance.index'));

        $this->assertDatabaseMissing('class_attendance_sessions', [
            'attendance_session_id' => $sessionId,
        ]);
        $this->assertDatabaseMissing('class_attendance_records', [
            'attendance_session_id' => $sessionId,
        ]);
        $this->assertDatabaseMissing('class_attendance_audits', [
            'attendance_record_id' => $recordId,
        ]);
        $this->assertDatabaseMissing('class_attendance_device_claims', [
            'attendance_session_id' => $sessionId,
        ]);
        $this->assertDatabaseHas('student_scores', [
            'student_id' => $studentId,
            'attendance_score' => 0,
        ]);
    }

    public function test_student_can_scan_a_current_signed_qr_once_from_one_device(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('QR-101', $instructorId);
        [$courseId, $semesterId, $studentId, $otherStudentId] = $this->createOffering($class, [
            ['QR-001', 'QR Student One'],
            ['QR-002', 'QR Student Two'],
        ]);
        $sessionId = $this->openSession($teacher, $class, $courseId, $semesterId);
        $qrUrl = $this->actingAs($teacher)
            ->getJson(route('attendance.sessions.qr', $sessionId))
            ->assertOk()
            ->json('url');
        $student = $this->createUser('Student', 'qr-001@example.test');
        $deviceKey = str_repeat('a', 64);

        $this->actingAs($student)
            ->get(route('attendance.scan.page'))
            ->assertOk()
            ->assertSee('បើកកាមេរ៉ា');

        $this->actingAs($student)
            ->get($qrUrl)
            ->assertOk()
            ->assertJsonPath('valid', true);

        $this->actingAs($student)
            ->postJson(route('attendance.sessions.scan', $sessionId), [
                'qr_url' => $qrUrl,
                'device_key' => $deviceKey,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'Present')
            ->assertJsonPath('status_label', 'មក');

        $this->assertDatabaseHas('class_attendance_records', [
            'attendance_session_id' => $sessionId,
            'student_id' => $studentId,
            'status' => 'Present',
        ]);
        $this->assertTrue(DB::table('class_attendance_records')
            ->where('attendance_session_id', $sessionId)
            ->where('student_id', $studentId)
            ->whereNotNull('scanned_at')
            ->exists());

        $this->actingAs($student)
            ->postJson(route('attendance.sessions.scan', $sessionId), [
                'qr_url' => $qrUrl,
                'device_key' => $deviceKey,
            ])
            ->assertStatus(409);

        $otherStudent = $this->createUser('Student', 'qr-002@example.test');
        $this->actingAs($otherStudent)
            ->postJson(route('attendance.sessions.scan', $sessionId), [
                'qr_url' => $qrUrl,
                'device_key' => $deviceKey,
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('class_attendance_device_claims', [
            'attendance_session_id' => $sessionId,
            'student_id' => $studentId,
            'device_key_hash' => hash('sha256', $deviceKey),
        ]);
        $this->assertDatabaseMissing('class_attendance_device_claims', [
            'attendance_session_id' => $sessionId,
            'student_id' => $otherStudentId,
        ]);
    }

    public function test_expired_signed_qr_cannot_be_used_to_mark_attendance(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('QR-EXPIRED', $instructorId);
        [$courseId, $semesterId, $studentId] = $this->createOffering($class, [
            ['QR-EXPIRED-001', 'QR Expired Student'],
        ]);
        $sessionId = $this->openSession($teacher, $class, $courseId, $semesterId);
        $qrUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'attendance.scan.validate',
            now()->subSecond(),
            ['session' => $sessionId]
        );
        $student = $this->createUser('Student', 'qr-expired-001@example.test');

        $this->actingAs($student)
            ->get($qrUrl)
            ->assertForbidden();

        $this->actingAs($student)
            ->postJson(route('attendance.sessions.scan', $sessionId), [
                'qr_url' => $qrUrl,
                'device_key' => str_repeat('b', 64),
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('class_attendance_records', [
            'attendance_session_id' => $sessionId,
            'student_id' => $studentId,
            'status' => 'Absent',
            'scanned_at' => null,
        ]);
    }

    public function test_scan_after_the_late_threshold_is_marked_late(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('QR-LATE', $instructorId);
        [$courseId, $semesterId, $studentId] = $this->createOffering($class, [
            ['QR-LATE-001', 'Late QR Student'],
        ]);
        $this->createScoreRow($studentId, $class, $courseId, $semesterId);
        $sessionId = $this->openSession($teacher, $class, $courseId, $semesterId);
        DB::table('class_attendance_sessions')
            ->where('attendance_session_id', $sessionId)
            ->update(['session_at' => now()->subMinutes(20)]);
        $qrUrl = $this->actingAs($teacher)
            ->getJson(route('attendance.sessions.qr', $sessionId))
            ->assertOk()
            ->json('url');
        $student = $this->createUser('Student', 'qr-late-001@example.test');

        $this->actingAs($student)
            ->postJson(route('attendance.sessions.scan', $sessionId), [
                'qr_url' => $qrUrl,
                'device_key' => str_repeat('d', 64),
            ])
            ->assertOk()
            ->assertJsonPath('status', 'Late')
            ->assertJsonPath('status_label', 'យឺត');

        $this->assertDatabaseHas('class_attendance_records', [
            'attendance_session_id' => $sessionId,
            'student_id' => $studentId,
            'status' => 'Late',
        ]);
        $this->assertDatabaseHas('student_scores', [
            'student_id' => $studentId,
            'attendance_score' => 0.5,
        ]);
    }

    public function test_student_cannot_scan_when_not_enrolled_in_the_session(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('QR-NOT-ENROLLED', $instructorId);
        [$courseId, $semesterId] = $this->createOffering($class, [['ENROLLED-001', 'Enrolled Student']]);
        $sessionId = $this->openSession($teacher, $class, $courseId, $semesterId);
        $qrUrl = $this->actingAs($teacher)
            ->getJson(route('attendance.sessions.qr', $sessionId))
            ->assertOk()
            ->json('url');
        $outsider = $this->createUser('Student', 'outsider@example.test');
        DB::table('university_students')->insert([
            'student_code' => 'OUTSIDER',
            's_name_kh' => 'Outsider',
            's_name_en' => 'Outsider',
            'email' => 'outsider@example.test',
        ]);

        $this->actingAs($outsider)
            ->postJson(route('attendance.sessions.scan', $sessionId), [
                'qr_url' => $qrUrl,
                'device_key' => str_repeat('c', 64),
            ])
            ->assertForbidden();
    }

    public function test_score_components_are_added_as_points_and_maxima_are_enforced(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('SCORE-101', $instructorId);
        [$courseId, $semesterId, $studentId] = $this->createOffering(
            $class,
            [['SCORE-001', 'Scoring Student']]
        );
        for ($i = 0; $i < 16; $i++) {
            $this->createAttendanceRecord($teacher, $class, $courseId, $semesterId, $studentId, 'Present');
        }

        $this->actingAs($teacher)
            ->post(route('student-scores.classes.scores.save', $class), [
                'course_id' => $courseId,
                'semester_id' => $semesterId,
                'action' => 'save',
                'scores' => [
                    $studentId => [
                        'attendance_score' => 99,
                        'assignment_score' => 20,
                        'midterm_score' => 20,
                        'final_score' => 45,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('student_scores', [
            'student_id' => $studentId,
            'attendance_score' => 15,
            'total_score' => 100,
            'grade' => 'A',
        ]);

        $this->actingAs($teacher)
            ->post(route('student-scores.classes.scores.save', $class), [
                'course_id' => $courseId,
                'semester_id' => $semesterId,
                'action' => 'save',
                'scores' => [
                    $studentId => [
                        'attendance_score' => 0,
                        'assignment_score' => 21,
                        'midterm_score' => 20,
                        'final_score' => 45,
                    ],
                ],
            ])
            ->assertSessionHasErrors("scores.{$studentId}.assignment_score");
    }

    private function createUser(string $roleName, string $email): User
    {
        $roleId = DB::table('roles')->insertGetId([
            'role_name' => $roleName,
            'role_code' => strtoupper($roleName),
        ]);

        return User::query()->create([
            'username' => strtolower($roleName) . '-' . $email,
            'email' => $email,
            'password_hash' => bcrypt('Password123!'),
            'role_id' => $roleId,
            'is_active' => true,
        ]);
    }

    private function createClass(string $code, int $instructorId): Classes
    {
        $semesterId = DB::table('semesters')->insertGetId([
            'semester_name' => 'Semester 1',
            'semester_number' => 1,
        ]);

        return Classes::query()->create([
            'class_code' => $code,
            'class_name' => 'ថ្នាក់ ' . $code,
            'semester_id' => $semesterId,
            'instructor_id' => $instructorId,
        ]);
    }

    private function createOffering(Classes $class, array $students): array
    {
        $semesterId = (int) $class->semester_id;
        $courseId = DB::table('courses')->insertGetId([
            'course_code' => 'C-' . $class->class_code,
            'course_name' => 'Course 101',
            'credits' => 3,
        ]);
        $studentIds = [];

        foreach ($students as [$code, $name]) {
            $studentId = DB::table('university_students')->insertGetId([
                'student_code' => $code,
                's_name_kh' => $name,
                's_name_en' => $name,
                'email' => strtolower($code) . '@example.test',
            ]);
            $studentIds[] = $studentId;

            DB::table('student_courses')->insert([
                'student_id' => $studentId,
                'course_id' => $courseId,
                'class_id' => $class->class_id,
                'semester_id' => $semesterId,
                'status' => 'Enrolled',
            ]);
        }

        return [$courseId, $semesterId, ...$studentIds];
    }

    private function createScoreRow(
        int $studentId,
        Classes $class,
        int $courseId,
        int $semesterId,
        array $overrides = []
    ): int {
        return (int) DB::table('student_scores')->insertGetId(array_merge([
            'student_id' => $studentId,
            'course_id' => $courseId,
            'semester_id' => $semesterId,
            'class_id' => $class->class_id,
            'attendance_score' => 0,
            'assignment_score' => 10,
            'midterm_score' => 10,
            'final_score' => 20,
            'total_score' => 40,
            'grade' => null,
            'gpa_point' => null,
            'remarks' => null,
            'submitted_at' => null,
            'updated_at' => now(),
            'updated_by' => null,
        ], $overrides));
    }

    private function createAttendanceRecord(
        User $teacher,
        Classes $class,
        int $courseId,
        int $semesterId,
        int $studentId,
        string $status
    ): void {
        $sessionId = DB::table('class_attendance_sessions')->insertGetId([
            'class_id' => $class->class_id,
            'course_id' => $courseId,
            'semester_id' => $semesterId,
            'session_at' => now(),
            'late_after_minutes' => 15,
            'status' => 'closed',
            'opened_by' => $teacher->user_id,
            'opened_at' => now(),
            'closed_by' => $teacher->user_id,
            'closed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('class_attendance_records')->insert([
            'attendance_session_id' => $sessionId,
            'student_id' => $studentId,
            'status' => $status,
            'marked_by' => $teacher->user_id,
            'marked_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function openSession(User $teacher, Classes $class, int $courseId, int $semesterId): int
    {
        $this->actingAs($teacher)
            ->post(route('attendance.sessions.store'), [
                'class_id' => $class->class_id,
                'course_id' => $courseId,
                'semester_id' => $semesterId,
                'session_at' => now()->format('Y-m-d\TH:i'),
                'late_after_minutes' => 15,
            ])
            ->assertRedirect();

        return (int) DB::table('class_attendance_sessions')
            ->where('class_id', $class->class_id)
            ->value('attendance_session_id');
    }
}
