<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DepartmentManagementTest extends TestCase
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
            $table->string('faculty_code')->unique();
            $table->string('faculty_name_kh');
            $table->string('faculty_name_en');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->increments('department_id');
            $table->string('department_code')->unique();
            $table->string('department_name_kh');
            $table->string('department_name_en');
            $table->unsignedInteger('faculty_id');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
        });

        foreach ([
            'majors' => 'department_id',
            'instructors' => 'department_id',
            'courses' => 'department_id',
            'university_students' => 'department_id',
            'applications' => 'applied_department_id',
        ] as $tableName => $departmentColumn) {
            Schema::create($tableName, function (Blueprint $table) use ($departmentColumn) {
                $table->increments('id');
                $table->unsignedInteger($departmentColumn)->nullable();
            });
        }
    }

    public function test_admin_can_create_update_and_delete_a_department(): void
    {
        $admin = $this->createUser('Admin', 'admin@example.test');
        $facultyId = $this->createFaculty();

        $this->actingAs($admin)
            ->get(route('departments.create'))
            ->assertOk()
            ->assertSee('បញ្ចូលដេប៉ាតឺម៉ង់');

        $this->actingAs($admin)
            ->post(route('departments.store'), [
                'department_code' => 'DPT-001',
                'department_name_kh' => 'ដេប៉ាតឺម៉ង់ព័ត៌មានវិទ្យា',
                'department_name_en' => 'Information Technology',
                'faculty_id' => $facultyId,
                'description' => 'Department description',
                'is_active' => 1,
            ])
            ->assertRedirect(route('departments.index'));

        $departmentId = (int) DB::table('departments')->value('department_id');
        $this->assertDatabaseHas('departments', [
            'department_id' => $departmentId,
            'department_code' => 'DPT-001',
            'created_by' => $admin->user_id,
        ]);

        $this->actingAs($admin)
            ->get(route('departments.index'))
            ->assertOk()
            ->assertSee('DPT-001')
            ->assertSee('Information Technology');

        $this->actingAs($admin)
            ->put(route('departments.update', $departmentId), [
                'department_code' => 'DPT-002',
                'department_name_kh' => 'ដេប៉ាតឺម៉ង់ថ្មី',
                'department_name_en' => 'Updated Department',
                'faculty_id' => $facultyId,
                'description' => 'Updated description',
                'is_active' => 0,
            ])
            ->assertRedirect(route('departments.index'));

        $this->assertDatabaseHas('departments', [
            'department_id' => $departmentId,
            'department_code' => 'DPT-002',
            'department_name_en' => 'Updated Department',
            'is_active' => false,
            'updated_by' => $admin->user_id,
        ]);

        $this->actingAs($admin)
            ->delete(route('departments.destroy', $departmentId))
            ->assertRedirect(route('departments.index'));
        $this->assertDatabaseMissing('departments', ['department_id' => $departmentId]);
    }

    public function test_department_delete_is_admin_only_and_blocked_when_records_are_linked(): void
    {
        $admin = $this->createUser('Administrator', 'admin-linked@example.test');
        $teacher = $this->createUser('Teacher', 'teacher@example.test');
        $facultyId = $this->createFaculty();
        $departmentId = (int) DB::table('departments')->insertGetId([
            'department_code' => 'DPT-LINKED',
            'department_name_kh' => 'ដេប៉ាតឺម៉ង់ភ្ជាប់ទិន្នន័យ',
            'department_name_en' => 'Linked Department',
            'faculty_id' => $facultyId,
            'is_active' => true,
        ]);
        DB::table('majors')->insert(['department_id' => $departmentId]);

        $this->actingAs($teacher)
            ->get(route('departments.index'))
            ->assertForbidden();
        $this->actingAs($teacher)
            ->delete(route('departments.destroy', $departmentId))
            ->assertForbidden();

        $this->actingAs($admin)
            ->from(route('departments.index'))
            ->delete(route('departments.destroy', $departmentId))
            ->assertRedirect(route('departments.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('departments', ['department_id' => $departmentId]);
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

    private function createFaculty(): int
    {
        return (int) DB::table('faculties')->insertGetId([
            'faculty_code' => 'FAC-001',
            'faculty_name_kh' => 'មហាវិទ្យាល័យវិទ្យាសាស្ត្រ',
            'faculty_name_en' => 'Faculty of Science',
            'is_active' => true,
        ]);
    }
}
