<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UniversityStudentEmailValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('majors', function (Blueprint $table) {
            $table->bigIncrements('major_id');
            $table->unsignedBigInteger('faculty_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
        });

        Schema::create('university_students', function (Blueprint $table) {
            $table->bigIncrements('student_id');
            $table->string('student_code')->unique();
            $table->string('s_name_kh');
            $table->string('s_name_en');
            $table->string('email')->nullable()->unique();
            $table->unsignedBigInteger('major_id');
            $table->unsignedBigInteger('faculty_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
        });

        DB::table('majors')->insert([
            'major_id' => 1,
            'faculty_id' => 1,
            'department_id' => 1,
        ]);
        DB::table('university_students')->insert([
            [
                'student_id' => 4,
                'student_code' => 'S004',
                's_name_kh' => 'និស្សិតទី៤',
                's_name_en' => 'Student Four',
                'email' => 'student4@example.com',
                'major_id' => 1,
            ],
            [
                'student_id' => 5,
                'student_code' => 'S005',
                's_name_kh' => 'និស្សិតទី៥',
                's_name_en' => 'Student Five',
                'email' => 'student5@example.com',
                'major_id' => 1,
            ],
        ]);
    }

    /**
     * Student management is now behind the permission panel, so the request has
     * to come from an account that is allowed to edit students.
     */
    private function adminUser(): User
    {
        $user = new User();
        $user->setRelation('role', new Role(['role_name' => 'Admin', 'role_code' => 'ADMIN']));

        return $user;
    }

    public function test_update_rejects_an_email_already_used_by_another_student(): void
    {
        $this->actingAs($this->adminUser())
            ->from('/students/4/edit')
            ->put(route('students.update', 4), [
                'student_code' => 'S004',
                's_name_kh' => 'និស្សិតទី៤',
                's_name_en' => 'Student Four',
                'major_id' => 1,
                'email' => 'student5@example.com',
            ])
            ->assertRedirect('/students/4/edit')
            ->assertSessionHasErrors([
                'email' => 'អ៊ីមែលនេះត្រូវបានប្រើប្រាស់រួចហើយ សូមប្រើអ៊ីមែលផ្សេង។',
            ]);

        $this->assertDatabaseHas('university_students', [
            'student_id' => 4,
            'email' => 'student4@example.com',
        ]);
    }

    public function test_update_allows_a_student_to_keep_their_existing_email(): void
    {
        $this->actingAs($this->adminUser())
            ->put(route('students.update', 4), [
                'student_code' => 'S004',
                's_name_kh' => 'និស្សិតទី៤',
                's_name_en' => 'Student Four',
                'major_id' => 1,
                'email' => 'student4@example.com',
            ])
            ->assertRedirect(route('students.index'));

        $this->assertDatabaseHas('university_students', [
            'student_id' => 4,
            'email' => 'student4@example.com',
        ]);
    }
}
