<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('roles', function (Blueprint $table) {
            $table->increments('role_id');
            $table->string('role_name');
            $table->string('role_code')->nullable();
        });
        Schema::create('genders', function (Blueprint $table) {
            $table->increments('gender_id');
            $table->string('gender_name');
            $table->string('gender_code')->nullable();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('user_id');
            $table->string('username')->unique();
            $table->string('password_hash')->nullable();
            $table->string('email')->nullable();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->unsignedInteger('gender_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('profile_picture')->nullable();
            $table->timestamp('last_login')->nullable();
            $table->timestamps();
        });
        Schema::create('majors', function (Blueprint $table) {
            $table->increments('major_id');
            $table->string('major_name_kh')->nullable();
            $table->string('major_name_en')->nullable();
        });
        Schema::create('university_students', function (Blueprint $table) {
            $table->increments('student_id');
            $table->string('student_code')->nullable();
            $table->string('s_name_kh')->nullable();
            $table->string('s_name_en')->nullable();
            $table->unsignedInteger('gender_id')->nullable();
            $table->unsignedInteger('major_id')->nullable();
            $table->unsignedInteger('status_id')->nullable();
            $table->date('enrollment_date')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('classes', function (Blueprint $table) {
            $table->increments('class_id');
            $table->string('class_code')->nullable();
            $table->string('class_name');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('class_students', function (Blueprint $table) {
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('student_id');
            $table->timestamps();
        });
        Schema::create('courses', function (Blueprint $table) {
            $table->increments('course_id');
            $table->string('course_code')->nullable();
            $table->string('course_name');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('staff', function (Blueprint $table) {
            $table->increments('staff_id');
            $table->string('staff_name_kh')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::create('student_scores', function (Blueprint $table) {
            $table->increments('score_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('course_id');
            $table->unsignedInteger('semester_id')->nullable();
            $table->unsignedInteger('class_id')->nullable();
            $table->decimal('total_score', 5, 2)->default(0);
            $table->string('grade')->nullable();
            $table->decimal('gpa_point', 3, 2)->nullable();
        });
    }

    public function test_admin_sees_every_dashboard_section_with_view_all_links(): void
    {
        $this->seedSchoolData();
        $admin = $this->createUser('Administrator', 'admin');

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('និន្នាការប្រចាំខែ')
            ->assertSee('និស្សិតតាមភេទ')
            ->assertSee('និស្សិតតាមថ្នាក់រៀន')
            ->assertSee('អ្នកប្រើប្រាស់តាមតួនាទី')
            ->assertSee('ស្ថិតិពិន្ទុនិស្សិត')
            ->assertSee('អ្នកប្រើប្រាស់ថ្មីៗ')
            ->assertSee('មើលទាំងអស់')
            ->assertSee(route('admin.users.index'), false)
            ->assertSee('data-count', false)
            ->assertSee('class="chart-line"', false);
    }

    public function test_staff_role_does_not_see_user_panels(): void
    {
        $this->seedSchoolData();
        $staff = $this->createUser('បុគ្គលិក', 'staff');

        $response = $this->actingAs($staff)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('និស្សិតតាមភេទ')
            ->assertSee('និស្សិតតាមថ្នាក់រៀន')
            ->assertSee('មើលទាំងអស់')
            ->assertDontSee('អ្នកប្រើប្រាស់តាមតួនាទី')
            ->assertDontSee('អ្នកប្រើប្រាស់ថ្មីៗ')
            ->assertDontSee(route('admin.users.index'), false);
    }

    public function test_student_role_only_sees_score_panel(): void
    {
        $this->seedSchoolData();
        $student = $this->createUser('សិស្ស', 'student');

        $response = $this->actingAs($student)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('ស្ថិតិពិន្ទុនិស្សិត')
            ->assertSee('មើលទាំងអស់')
            ->assertDontSee('និស្សិតតាមភេទ')
            ->assertDontSee(route('admin.users.index'), false);
    }


    private function createUser(string $roleName, string $username): User
    {
        $roleId = DB::table('roles')->insertGetId([
            'role_name' => $roleName,
            'role_code' => strtoupper($roleName),
        ]);

        $userId = DB::table('users')->insertGetId([
            'username' => $username,
            'password_hash' => 'secret',
            'email' => $username . '@example.test',
            'role_id' => $roleId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::with('role')->findOrFail($userId);
    }

    private function seedSchoolData(): void
    {
        $maleId = DB::table('genders')->insertGetId(['gender_name' => 'Male', 'gender_code' => 'M']);
        $femaleId = DB::table('genders')->insertGetId(['gender_name' => 'Female', 'gender_code' => 'F']);
        $majorId = DB::table('majors')->insertGetId([
            'major_name_kh' => 'វិទ្យាសាស្ត្រកុំព្យូទ័រ',
            'major_name_en' => 'Computer Science',
        ]);

        $studentIds = [
            DB::table('university_students')->insertGetId([
                'student_code' => 'STU-001',
                's_name_kh' => 'សុខា',
                'gender_id' => $femaleId,
                'major_id' => $majorId,
                'status_id' => 1,
                'enrollment_date' => now()->toDateString(),
                'created_at' => now(),
            ]),
            DB::table('university_students')->insertGetId([
                'student_code' => 'STU-002',
                's_name_kh' => 'ដារា',
                'gender_id' => $maleId,
                'major_id' => $majorId,
                'status_id' => 1,
                'enrollment_date' => null,
                'created_at' => now(),
            ]),
        ];

        $classId = DB::table('classes')->insertGetId([
            'class_code' => '01',
            'class_name' => '១ ក',
            'created_at' => now(),
        ]);

        foreach ($studentIds as $studentId) {
            DB::table('class_students')->insert([
                'class_id' => $classId,
                'student_id' => $studentId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $courseId = DB::table('courses')->insertGetId([
            'course_code' => 'CS101',
            'course_name' => 'មូលដ្ឋានគ្រឹះកុំព្យូទ័រ',
            'created_at' => now(),
        ]);

        DB::table('staff')->insert(['staff_name_kh' => 'លោកគ្រូ សុភា', 'is_active' => true]);

        DB::table('student_scores')->insert([
            ['student_id' => $studentIds[0], 'course_id' => $courseId, 'semester_id' => 1, 'class_id' => $classId, 'total_score' => 85, 'grade' => 'B+', 'gpa_point' => 3.5],
            ['student_id' => $studentIds[1], 'course_id' => $courseId, 'semester_id' => 1, 'class_id' => $classId, 'total_score' => 30, 'grade' => 'F', 'gpa_point' => 0],
        ]);
    }

}
