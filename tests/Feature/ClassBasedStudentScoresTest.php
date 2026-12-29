<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\Role;
use App\Models\StudentScore;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClassBasedStudentScoresTest extends TestCase
{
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
        Schema::create('faculties', function (Blueprint $table) {
            $table->increments('faculty_id');
            $table->string('faculty_name_kh')->nullable();
            $table->string('faculty_name_en')->nullable();
        });
        Schema::create('majors', function (Blueprint $table) {
            $table->increments('major_id');
            $table->string('major_name_kh')->nullable();
            $table->string('major_name_en')->nullable();
            $table->unsignedInteger('faculty_id')->nullable();
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->increments('department_id');
            $table->string('department_name_kh')->nullable();
            $table->string('department_name_en')->nullable();
        });
        Schema::create('study_shifts', function (Blueprint $table) {
            $table->increments('shift_id');
            $table->string('shift_name');
        });
        Schema::create('semesters', function (Blueprint $table) {
            $table->increments('semester_id');
            $table->string('semester_name')->nullable();
            $table->integer('semester_number')->nullable();
            $table->string('academic_year')->nullable();
        });
        Schema::create('instructors', function (Blueprint $table) {
            $table->increments('instructor_id');
            $table->string('email')->nullable();
            $table->string('s_name_kh')->nullable();
            $table->string('s_name_en')->nullable();
        });
        Schema::create('classes', function (Blueprint $table) {
            $table->increments('class_id');
            $table->string('class_code')->nullable();
            $table->string('class_name');
            $table->unsignedInteger('major_id')->nullable();
            $table->unsignedInteger('year_level')->nullable();
            $table->unsignedInteger('semester_id')->nullable();
            $table->unsignedInteger('study_shift_id')->nullable();
            $table->unsignedInteger('instructor_id')->nullable();
            $table->unsignedInteger('staff_id')->nullable();
        });
        Schema::create('staff', function (Blueprint $table) {
            $table->increments('staff_id');
            $table->string('staff_name_kh')->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::create('courses', function (Blueprint $table) {
            $table->increments('course_id');
            $table->string('course_code')->nullable();
            $table->string('course_name');
            $table->integer('credits')->default(3);
            $table->unsignedInteger('major_id')->nullable();
            $table->unsignedInteger('department_id')->nullable();
            $table->text('description')->nullable();
        });
        Schema::create('university_students', function (Blueprint $table) {
            $table->increments('student_id');
            $table->string('student_code')->nullable();
            $table->string('s_name_kh')->nullable();
            $table->string('s_name_en')->nullable();
            $table->unsignedInteger('gender_id')->nullable();
            $table->string('email')->nullable();
        });
        Schema::create('genders', function (Blueprint $table) {
            $table->increments('gender_id');
            $table->string('gender_name');
        });
        Schema::create('student_courses', function (Blueprint $table) {
            $table->bigIncrements('enrollment_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('course_id');
            $table->unsignedInteger('class_id')->nullable();
            $table->unsignedInteger('semester_id')->nullable();
            $table->string('status')->default('Enrolled');
        });
        Schema::create('class_students', function (Blueprint $table) {
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('student_id');
            $table->timestamps();
            $table->primary(['class_id', 'student_id']);
        });
        Schema::create('student_scores', function (Blueprint $table) {
            $table->increments('score_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('course_id');
            $table->unsignedInteger('semester_id');
            $table->unsignedInteger('class_id')->nullable();
            $table->decimal('attendance_score', 5, 2)->nullable()->default(0);
            $table->decimal('assignment_score', 5, 2)->nullable()->default(0);
            $table->decimal('midterm_score', 5, 2)->nullable()->default(0);
            $table->decimal('final_score', 5, 2)->nullable()->default(0);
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
            $table->unique(['class_id', 'course_id', 'semester_id']);
        });

        $attendanceMigration = require base_path('database/migrations/2026_12_26_000001_create_class_attendance_tables.php');
        $attendanceMigration->up();
    }

    public function test_teacher_can_access_scores_only_for_assigned_classes(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $otherInstructorId = DB::table('instructors')->insertGetId(['email' => 'other@example.test']);
        $ownedClass = $this->createClass('OWN', $instructorId);
        $otherClass = $this->createClass('OTHER', $otherInstructorId);
        $courseId = $this->addCourseAndSemester();
        $studentId = $this->createStudent('STU-001', 'student@example.test');
        $otherStudentId = $this->createStudent('STU-002', 'other-student@example.test');
        DB::table('class_students')->insert([
            ['class_id' => $ownedClass->class_id, 'student_id' => $studentId],
            ['class_id' => $otherClass->class_id, 'student_id' => $otherStudentId],
        ]);
        DB::table('student_courses')->insert([
            [
                'student_id' => $studentId,
                'course_id' => $courseId,
                'class_id' => $ownedClass->class_id,
                'semester_id' => 1,
                'status' => 'Enrolled',
            ],
            [
                'student_id' => $otherStudentId,
                'course_id' => $courseId,
                'class_id' => $otherClass->class_id,
                'semester_id' => 1,
                'status' => 'Enrolled',
            ],
        ]);

        $this->actingAs($teacher)
            ->get(route('student-scores.index'))
            ->assertOk()
            ->assertSee('OWN')
            ->assertDontSee('OTHER');

        $this->actingAs($teacher)
            ->get(route('student-scores.classes.show', ['class' => $ownedClass->class_id, 'semester_id' => 1]))
            ->assertOk()
            ->assertSee('វឌ្ឍនភាពបញ្ជូនពិន្ទុ')
            ->assertSee('CS101');

        $this->actingAs($teacher)
            ->get(route('student-scores.classes.courses.show', [
                'class' => $ownedClass->class_id,
                'course' => $courseId,
                'semester_id' => 1,
            ]))
            ->assertOk()
            ->assertSee('STU-001');

        $this->actingAs($teacher)
            ->get(route('student-scores.classes.courses.show', [
                'class' => $otherClass->class_id,
                'course' => $courseId,
                'semester_id' => 1,
            ]))
            ->assertForbidden();
    }

    public function test_teacher_can_be_linked_through_staff_and_class_staff_assignment(): void
    {
        $teacher = $this->createUser('Teacher', 'staff-teacher@example.test');
        $staffId = DB::table('staff')->insertGetId([
            'staff_name_kh' => 'គ្រូបុគ្គលិក',
            'email' => 'staff-teacher@example.test',
        ]);
        $class = $this->createClass('STAFF-OWNED', 999);
        $class->update(['staff_id' => $staffId]);
        $courseId = $this->addCourseAndSemester();
        $studentId = $this->createStudent('STAFF-STU', 'staff-student@example.test');
        DB::table('student_courses')->insert([
            'student_id' => $studentId,
            'course_id' => $courseId,
            'class_id' => $class->class_id,
            'semester_id' => 1,
            'status' => 'Enrolled',
        ]);

        $this->actingAs($teacher)
            ->get(route('student-scores.index'))
            ->assertOk()
            ->assertSee('STAFF-OWNED');
    }

    public function test_draft_scores_may_be_blank_but_submission_requires_every_component(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('DRAFT', $instructorId);
        $courseId = $this->addCourseAndSemester();
        $studentId = $this->createStudent('DRAFT-001', 'draft@example.test');
        DB::table('student_courses')->insert([
            'student_id' => $studentId,
            'course_id' => $courseId,
            'class_id' => $class->class_id,
            'semester_id' => 1,
            'status' => 'Enrolled',
        ]);
        $this->createAttendanceRecord($teacher, $class, $courseId, 1, $studentId, 'Late');

        $this->actingAs($teacher)
            ->get(route('student-scores.classes.courses.show', [
                'class' => $class->class_id,
                'course' => $courseId,
                'semester_id' => 1,
            ]))
            ->assertOk()
            ->assertSee('value="0.50"', false)
            ->assertSee('readonly', false);

        $this->actingAs($teacher)
            ->post(route('student-scores.classes.scores.save', $class), [
                'course_id' => $courseId,
                'semester_id' => 1,
                'action' => 'save',
                'scores' => [
                    $studentId => [
                        'attendance_score' => 99,
                        'assignment_score' => 12,
                        'midterm_score' => null,
                        'final_score' => null,
                    ],
                ],
            ])
            ->assertRedirect();

        $score = StudentScore::query()->firstOrFail();
        $this->assertSame('0.50', $score->attendance_score);
        $this->assertSame('12.50', $score->total_score);
        $this->assertNull($score->grade);

        $this->actingAs($teacher)
            ->post(route('student-scores.classes.scores.save', $class), [
                'course_id' => $courseId,
                'semester_id' => 1,
                'action' => 'submit',
                'scores' => [
                    $studentId => [
                        'attendance_score' => 0,
                        'assignment_score' => 12,
                        'midterm_score' => null,
                        'final_score' => null,
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                "scores.{$studentId}.midterm_score",
                "scores.{$studentId}.final_score",
            ]);
    }

    public function test_teacher_can_view_all_courses_and_classes_but_cannot_manage_them(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $firstClass = $this->createClass('T-101', 1);
        $secondClass = $this->createClass('T-102', 2);
        $courseId = DB::table('courses')->insertGetId([
            'course_code' => 'CS-101',
            'course_name' => 'Computer Science',
            'credits' => 3,
        ]);

        $this->actingAs($teacher)
            ->get('/courses/index')
            ->assertOk()
            ->assertSee('CS-101')
            ->assertSee('Computer Science')
            ->assertDontSee('បន្ថែមមុខវិជ្ជា');

        $this->actingAs($teacher)
            ->get(route('classes.index'))
            ->assertOk()
            ->assertSee('T-101')
            ->assertSee('T-102')
            ->assertDontSee('បន្ថែមថ្នាក់ថ្មី');

        $this->actingAs($teacher)
            ->get(route('classes.show', $secondClass))
            ->assertOk()
            ->assertSee('ថ្នាក់ T-102');

        $this->actingAs($teacher)->get(route('courses.create'))->assertForbidden();
        $this->actingAs($teacher)->get(route('courses.edit', $courseId))->assertForbidden();
        $this->actingAs($teacher)->get(route('classes.create'))->assertForbidden();
        $this->actingAs($teacher)->get(route('classes.edit', $firstClass))->assertForbidden();
    }

    public function test_student_sees_only_their_own_published_and_legacy_scores(): void
    {
        $studentUser = $this->createUser('Student', 'student@example.test');
        $this->addCourseAndSemester();
        $draftCourseId = DB::table('courses')->insertGetId([
            'course_code' => 'CS-DRAFT',
            'course_name' => 'Draft course',
            'credits' => 3,
        ]);
        $ownStudentId = $this->createStudent('OWN-001', 'student@example.test');
        $otherStudentId = $this->createStudent('OTHER-001', 'other@example.test');
        $this->createScore($ownStudentId, null, 90, null);
        $this->createScore($otherStudentId, null, 100, null);
        DB::table('student_scores')->insert([
            'student_id' => $ownStudentId,
            'course_id' => $draftCourseId,
            'semester_id' => 1,
            'class_id' => 101,
            'attendance_score' => 10,
            'assignment_score' => 10,
            'midterm_score' => 10,
            'final_score' => 10,
            'total_score' => 40,
            'submitted_at' => null,
        ]);

        $this->actingAs($studentUser)
            ->get(route('student-scores.index'))
            ->assertOk()
            ->assertSee('OWN-001')
            ->assertDontSee('OTHER-001')
            ->assertSee('មុខវិជ្ជា 101')
            ->assertDontSee('Draft course');
    }

    public function test_score_saves_calculates_and_requires_admin_reopen_after_submission(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('C-101', $instructorId);
        $courseId = $this->addCourseAndSemester();
        $studentId = $this->createStudent('STU-101', 'student@example.test');
        DB::table('class_students')->insert(['class_id' => $class->class_id, 'student_id' => $studentId]);
        DB::table('student_courses')->insert([
            'student_id' => $studentId,
            'course_id' => $courseId,
            'class_id' => $class->class_id,
            'semester_id' => 1,
            'status' => 'Enrolled',
        ]);
        for ($i = 0; $i < 15; $i++) {
            $this->createAttendanceRecord($teacher, $class, $courseId, 1, $studentId, 'Present');
        }

        $postData = [
            'course_id' => $courseId,
            'semester_id' => 1,
            'action' => 'submit',
            'scores' => [
                $studentId => [
                    'attendance_score' => 15,
                    'assignment_score' => 20,
                    'midterm_score' => 20,
                    'final_score' => 0,
                ],
            ],
        ];

        $this->actingAs($teacher)
            ->post(route('student-scores.classes.scores.save', $class), $postData)
            ->assertRedirect();

        $score = StudentScore::query()->firstOrFail();
        $this->assertSame('55.00', $score->total_score);
        $this->assertSame('F', $score->grade);
        $this->assertSame('0.00', $score->gpa_point);
        $this->assertNotNull($score->submitted_at);

        $this->actingAs($teacher)
            ->post(route('student-scores.classes.scores.save', $class), array_merge($postData, ['action' => 'save']))
            ->assertForbidden();

        $admin = $this->createUser('Administrator', 'admin@example.test');
        $this->actingAs($admin)
            ->from(route('student-scores.classes.courses.show', [
                'class' => $class->class_id,
                'course' => $courseId,
                'semester_id' => 1,
            ]))
            ->put(route('student-scores.classes.weights.update', $class), [
                'course_id' => $courseId,
                'semester_id' => 1,
                'attendance_weight' => 15,
                'assignment_weight' => 20,
                'midterm_weight' => 20,
                'final_weight' => 45,
            ])
            ->assertSessionHasErrors('attendance_weight');

        $this->actingAs($admin)
            ->post(route('student-scores.reopen', $score))
            ->assertRedirect();
        $this->assertDatabaseHas('student_scores', ['score_id' => $score->score_id, 'submitted_at' => null]);
    }

    public function test_score_validation_enforces_component_maxima_and_zero_minimum(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('C-102', $instructorId);
        $courseId = $this->addCourseAndSemester();
        $studentId = $this->createStudent('STU-102', 'student@example.test');
        DB::table('student_courses')->insert([
            'student_id' => $studentId,
            'course_id' => $courseId,
            'class_id' => $class->class_id,
            'semester_id' => 1,
            'status' => 'Enrolled',
        ]);

        $this->actingAs($teacher)
            ->from(route('student-scores.classes.show', ['class' => $class->class_id, 'course_id' => $courseId, 'semester_id' => 1]))
            ->post(route('student-scores.classes.scores.save', $class), [
                'course_id' => $courseId,
                'semester_id' => 1,
                'action' => 'save',
                'scores' => [
                    $studentId => [
                        'attendance_score' => 0,
                        'assignment_score' => 0,
                        'midterm_score' => 21,
                        'final_score' => 0,
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                "scores.{$studentId}.midterm_score",
            ]);

        $this->actingAs($teacher)
            ->post(route('student-scores.classes.scores.save', $class), [
                'course_id' => $courseId,
                'semester_id' => 1,
                'action' => 'save',
                'scores' => [
                    $studentId => [
                        'attendance_score' => -1,
                        'assignment_score' => 0,
                        'midterm_score' => 0,
                        'final_score' => 0,
                    ],
                ],
            ])
            ->assertSessionHasErrors("scores.{$studentId}.attendance_score");

        $this->assertDatabaseCount('student_scores', 0);
    }

    public function test_only_admin_can_save_weights_and_weights_must_total_one_hundred(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('C-103', $instructorId);
        $courseId = $this->addCourseAndSemester();
        $studentId = $this->createStudent('STU-103', 'student@example.test');
        DB::table('student_courses')->insert([
            'student_id' => $studentId,
            'course_id' => $courseId,
            'class_id' => $class->class_id,
            'semester_id' => 1,
            'status' => 'Enrolled',
        ]);
        $weights = [
            'course_id' => $courseId,
            'semester_id' => 1,
            'attendance_weight' => 10,
            'assignment_weight' => 20,
            'midterm_weight' => 20,
            'final_weight' => 50,
        ];

        $this->actingAs($teacher)
            ->put(route('student-scores.classes.weights.update', $class), $weights)
            ->assertForbidden();

        $admin = $this->createUser('Administrator', 'admin@example.test');
        $this->actingAs($admin)
            ->get(route('student-scores.classes.courses.show', [
                'class' => $class->class_id,
                'course' => $courseId,
                'semester_id' => 1,
            ]))
            ->assertOk()
            ->assertSee('ពិន្ទុអតិបរមាតាមផ្នែក');

        $this->actingAs($admin)
            ->from(route('student-scores.classes.show', ['class' => $class->class_id, 'course_id' => $courseId, 'semester_id' => 1]))
            ->put(route('student-scores.classes.weights.update', $class), array_merge($weights, ['final_weight' => 49]))
            ->assertSessionHasErrors('attendance_weight');

        DB::table('student_scores')->insert([
            'student_id' => $studentId,
            'course_id' => $courseId,
            'semester_id' => 1,
            'class_id' => $class->class_id,
            'attendance_score' => 6,
            'assignment_score' => 10,
            'midterm_score' => 10,
            'final_score' => 20,
            'total_score' => 46,
        ]);
        $this->actingAs($admin)
            ->put(route('student-scores.classes.weights.update', $class), array_merge(
                $weights,
                ['attendance_weight' => 5, 'midterm_weight' => 25]
            ))
            ->assertSessionHasErrors('attendance_weight');

        DB::table('student_scores')->update(['attendance_score' => 5]);
        $this->actingAs($admin)
            ->put(route('student-scores.classes.weights.update', $class), array_merge($weights, ['attendance_weight' => 5, 'midterm_weight' => 25]))
            ->assertRedirect();
        $this->assertDatabaseHas('class_course_score_settings', [
            'class_id' => $class->class_id,
            'course_id' => $courseId,
            'semester_id' => 1,
            'attendance_weight' => 5,
            'final_weight' => 50,
        ]);
    }

    public function test_class_summary_ranks_only_students_with_all_submitted_courses(): void
    {
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('SUMMARY', $instructorId);
        $firstCourseId = $this->addCourseAndSemester();
        $secondCourseId = DB::table('courses')->insertGetId([
            'course_code' => 'CS-102',
            'course_name' => 'Second course',
            'credits' => 3,
        ]);
        $completeStudentId = $this->createStudent('SUM-001', 'complete@example.test');
        $incompleteStudentId = $this->createStudent('SUM-002', 'incomplete@example.test');
        foreach ([$completeStudentId, $incompleteStudentId] as $studentId) {
            foreach ([$firstCourseId, $secondCourseId] as $courseId) {
                DB::table('student_courses')->insert([
                    'student_id' => $studentId,
                    'course_id' => $courseId,
                    'class_id' => $class->class_id,
                    'semester_id' => 1,
                    'status' => 'Enrolled',
                ]);
            }
        }
        foreach ([
            [$completeStudentId, $firstCourseId, 90],
            [$completeStudentId, $secondCourseId, 80],
            [$incompleteStudentId, $firstCourseId, 100],
        ] as [$studentId, $courseId, $total]) {
            DB::table('student_scores')->insert([
                'student_id' => $studentId,
                'course_id' => $courseId,
                'semester_id' => 1,
                'class_id' => $class->class_id,
                'attendance_score' => $total,
                'assignment_score' => 0,
                'midterm_score' => 0,
                'final_score' => 0,
                'total_score' => $total,
                'grade' => 'A',
                'gpa_point' => 4,
                'submitted_at' => now(),
            ]);
        }

        $response = $this->actingAs($teacher)
            ->get(route('student-scores.classes.summary', $class))
            ->assertOk()
            ->assertSee('170.00')
            ->assertSee('85.00')
            ->assertSee('មិនទាន់គ្រប់');

        $results = $response->viewData('results');
        $complete = $results->first(fn ($result) => (int) $result->student->student_id === $completeStudentId);
        $incomplete = $results->first(fn ($result) => (int) $result->student->student_id === $incompleteStudentId);
        $this->assertSame(1, $complete->rank);
        $this->assertNull($incomplete->rank);
        $this->assertNull($incomplete->average);
    }

    public function test_legacy_score_conversion_backs_up_and_scales_components(): void
    {
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'migration@example.test']);
        $class = $this->createClass('MIGRATE', $instructorId);
        $courseId = $this->addCourseAndSemester();
        $mappedStudentId = $this->createStudent('MIGRATED-001', 'migrated@example.test');
        $legacyStudentId = $this->createStudent('LEGACY-001', 'legacy@example.test');
        DB::table('class_course_score_settings')->insert([
            'class_id' => $class->class_id,
            'course_id' => $courseId,
            'semester_id' => 1,
            'attendance_weight' => 15,
            'assignment_weight' => 20,
            'midterm_weight' => 20,
            'final_weight' => 45,
        ]);
        $mappedScoreId = DB::table('student_scores')->insertGetId([
            'student_id' => $mappedStudentId,
            'course_id' => $courseId,
            'semester_id' => 1,
            'class_id' => $class->class_id,
            'attendance_score' => 100,
            'assignment_score' => 50,
            'midterm_score' => 25,
            'final_score' => 100,
            'total_score' => 75,
            'grade' => 'C',
            'gpa_point' => 2,
        ]);
        $legacyScoreId = DB::table('student_scores')->insertGetId([
            'student_id' => $legacyStudentId,
            'course_id' => $courseId,
            'semester_id' => 1,
            'class_id' => null,
            'attendance_score' => 80,
            'assignment_score' => 80,
            'midterm_score' => 80,
            'final_score' => 80,
            'total_score' => 80,
            'grade' => 'B',
            'gpa_point' => 3,
        ]);

        $migration = require base_path('database/migrations/2026_12_25_000001_convert_student_scores_to_component_points.php');
        $migration->up();

        $this->assertDatabaseHas('student_score_scale_backups', ['score_id' => $mappedScoreId]);
        $this->assertDatabaseHas('student_scores', [
            'score_id' => $mappedScoreId,
            'attendance_score' => 15,
            'assignment_score' => 10,
            'midterm_score' => 5,
            'final_score' => 45,
            'total_score' => 75,
        ]);
        $this->assertDatabaseHas('student_scores', [
            'score_id' => $legacyScoreId,
            'attendance_score' => 12,
            'assignment_score' => 16,
            'midterm_score' => 16,
            'final_score' => 36,
            'total_score' => 80,
        ]);

        $migration->down();

        $this->assertFalse(Schema::hasTable('student_score_scale_backups'));
        $this->assertDatabaseHas('student_scores', [
            'score_id' => $mappedScoreId,
            'attendance_score' => 100,
            'assignment_score' => 50,
            'midterm_score' => 25,
            'final_score' => 100,
            'total_score' => 75,
            'grade' => 'C',
        ]);
    }

    public function test_class_delete_is_blocked_when_student_course_enrollment_exists(): void
    {
        $admin = $this->createUser('Administrator', 'admin@example.test');
        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $class = $this->createClass('C-DELETE', $instructorId);
        $courseId = $this->addCourseAndSemester();
        $studentId = $this->createStudent('STU-DELETE', 'student@example.test');
        $enrollmentId = DB::table('student_courses')->insertGetId([
            'student_id' => $studentId,
            'course_id' => $courseId,
            'class_id' => $class->class_id,
            'semester_id' => 1,
            'status' => 'Enrolled',
        ]);

        $this->actingAs($admin)
            ->delete(route('classes.destroy', $class))
            ->assertRedirect(route('classes.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('classes', ['class_id' => $class->class_id]);
        $this->assertDatabaseHas('student_courses', [
            'enrollment_id' => $enrollmentId,
            'class_id' => $class->class_id,
        ]);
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
        return Classes::query()->create([
            'class_code' => $code,
            'class_name' => 'ថ្នាក់ ' . $code,
            'year_level' => 1,
            'semester_id' => 1,
            'instructor_id' => $instructorId,
        ]);
    }

    private function addCourseAndSemester(): int
    {
        DB::table('semesters')->insert([
            'semester_id' => 1,
            'semester_name' => 'ឆមាសទី១',
            'semester_number' => 1,
            'academic_year' => '2026',
        ]);

        return DB::table('courses')->insertGetId([
            'course_code' => 'CS101',
            'course_name' => 'មុខវិជ្ជា 101',
            'credits' => 3,
        ]);
    }

    private function createStudent(string $code, string $email): int
    {
        return DB::table('university_students')->insertGetId([
            'student_code' => $code,
            's_name_kh' => $code,
            's_name_en' => $code,
            'email' => $email,
        ]);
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

    private function createScore(int $studentId, ?int $classId, float $total, ?string $submittedAt): void
    {
        $courseId = DB::table('courses')->value('course_id');
        DB::table('student_scores')->insert([
            'student_id' => $studentId,
            'course_id' => $courseId,
            'semester_id' => 1,
            'class_id' => $classId,
            'attendance_score' => $total,
            'total_score' => $total,
            'grade' => 'A',
            'gpa_point' => 4,
            'submitted_at' => $submittedAt,
        ]);
    }

    /**
     * ទំព័រពិន្ទុរបស់និស្សិត (/student-scores) មាន filter តាម
     * ឆ្នាំសិក្សា · ឆមាស · កម្រិតឆ្នាំ។
     */
    public function test_student_can_filter_own_scores_by_academic_year_semester_and_year_level(): void
    {
        $studentUser = $this->createUser('Student', 'student@example.test');
        $studentId = $this->createStudent('FILTER-001', 'student@example.test');

        DB::table('semesters')->insert([
            ['semester_id' => 1, 'semester_name' => 'ឆមាសទី១', 'semester_number' => 1, 'academic_year' => '2025-2026'],
            ['semester_id' => 2, 'semester_name' => 'ឆមាសទី២', 'semester_number' => 2, 'academic_year' => '2025-2026'],
            ['semester_id' => 3, 'semester_name' => 'ឆមាសទី១', 'semester_number' => 1, 'academic_year' => '2026-2027'],
        ]);

        $instructorId = DB::table('instructors')->insertGetId(['email' => 'teacher@example.test']);
        $classYear1 = $this->createClass('Y1', $instructorId);
        $classYear2 = $this->createClass('Y2', $instructorId);
        DB::table('classes')->where('class_id', $classYear2->class_id)->update(['year_level' => 2]);

        $courseA = DB::table('courses')->insertGetId(['course_code' => 'A-101', 'course_name' => 'Course A', 'credits' => 3]);
        $courseB = DB::table('courses')->insertGetId(['course_code' => 'B-202', 'course_name' => 'Course B', 'credits' => 3]);
        $courseC = DB::table('courses')->insertGetId(['course_code' => 'C-303', 'course_name' => 'Course C', 'credits' => 3]);

        foreach ([
            ['course_id' => $courseA, 'semester_id' => 1, 'class_id' => $classYear1->class_id, 'total_score' => 80],
            ['course_id' => $courseB, 'semester_id' => 2, 'class_id' => $classYear2->class_id, 'total_score' => 50],
            ['course_id' => $courseC, 'semester_id' => 3, 'class_id' => $classYear1->class_id, 'total_score' => 70],
        ] as $row) {
            DB::table('student_scores')->insert($row + [
                'student_id' => $studentId,
                'attendance_score' => 10,
                'assignment_score' => 10,
                'midterm_score' => 10,
                'final_score' => 10,
                'grade' => 'B',
                'gpa_point' => 3,
                'submitted_at' => now(),
            ]);
        }

        // គ្មាន filter → បង្ហាញទាំងអស់ + មានជម្រើស filter ក្នុងទំព័រ
        $this->actingAs($studentUser)->get(route('student-scores.index'))
            ->assertOk()
            ->assertSee('Course A')->assertSee('Course B')->assertSee('Course C')
            ->assertSee('2025-2026')->assertSee('2026-2027')
            ->assertSee('ឆ្នាំទី 1')->assertSee('ឆ្នាំទី 2');

        // ឆ្នាំសិក្សា 2026-2027 → ឆមាសទី១ 2026-2027 → Course C ប៉ុណ្ណោះ
        $this->actingAs($studentUser)->get(route('student-scores.index', ['academic_year' => '2026-2027']))
            ->assertOk()->assertSee('Course C')->assertDontSee('Course A')->assertDontSee('Course B');

        // ឆមាស ២ → Course B ប៉ុណ្ណោះ
        $this->actingAs($studentUser)->get(route('student-scores.index', ['semester_id' => '2']))
            ->assertOk()->assertSee('Course B')->assertDontSee('Course A')->assertDontSee('Course C');

        // កម្រិតឆ្នាំ ២ → Course B ប៉ុណ្ណោះ
        $this->actingAs($studentUser)->get(route('student-scores.index', ['year_level' => '2']))
            ->assertOk()->assertSee('Course B')->assertDontSee('Course A')->assertDontSee('Course C');

        // បញ្ចូលគ្នា៖ ឆ្នាំសិក្សា 2025-2026 + ឆ្នាំទី 1 → Course A ប៉ុណ្ណោះ
        $this->actingAs($studentUser)->get(route('student-scores.index', ['academic_year' => '2025-2026', 'year_level' => '1']))
            ->assertOk()->assertSee('Course A')->assertDontSee('Course B')->assertDontSee('Course C');

        // តម្លៃ filter មិនត្រឹមត្រូវ → មិនរាប់ (whitelist) → បង្ហាញទាំងអស់វិញ
        $this->actingAs($studentUser)->get(route('student-scores.index', ['semester_id' => '999', 'year_level' => '9', 'academic_year' => 'nope']))
            ->assertOk()->assertSee('Course A')->assertSee('Course B')->assertSee('Course C');
    }
}
