<?php

namespace Tests\Concerns;

use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\UniversityStudent;
use App\Models\User;
use App\Services\Tuition\PaymentSettings;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rebuilds the tables the tuition payment module touches (SQLite in-memory),
 * then runs the real 2026_12_27 migrations so the test schema matches
 * production column-for-column.
 */
trait BuildsTuitionSchema
{
    protected function buildTuitionSchema(): void
    {
        // Static cache inside PaymentSettings must not leak between tests.
        PaymentSettings::flushCache();

        Schema::create('roles', function (Blueprint $table) {
            $table->increments('role_id');
            $table->string('role_name');
            $table->string('role_code')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('majors', function (Blueprint $table) {
            $table->increments('major_id');
            $table->string('major_code')->nullable();
            $table->string('major_name_kh')->nullable();
            $table->string('major_name_en')->nullable();
            $table->unsignedBigInteger('faculty_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('user_id');
            $table->string('username')->unique();
            $table->string('password_hash')->nullable();
            $table->string('email')->nullable();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('profile_picture')->nullable();
            $table->timestamps();
        });

        Schema::create('university_students', function (Blueprint $table) {
            $table->increments('student_id');
            $table->string('student_code')->nullable();
            $table->string('s_name_kh')->nullable();
            $table->string('s_name_en')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('email')->nullable();
            $table->string('dad_phone')->nullable();
            $table->string('mom_phone')->nullable();
            $table->unsignedInteger('status_id')->nullable();
            $table->string('photo')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('classes', function (Blueprint $table) {
            $table->increments('class_id');
            $table->string('class_code')->nullable();
            $table->string('class_name');
            $table->unsignedInteger('semester_id')->nullable();
            $table->timestamps();
        });

        Schema::create('class_students', function (Blueprint $table) {
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('student_id');
            $table->timestamps();
        });

        Schema::create('fee_types', function (Blueprint $table) {
            $table->increments('fee_type_id');
            $table->string('fee_type_code');
            $table->string('fee_type_name');
            $table->decimal('default_amount', 10, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('invoice_statuses', function (Blueprint $table) {
            $table->increments('status_id');
            $table->string('status_name')->nullable();
        });

        Schema::create('money_types', function (Blueprint $table) {
            $table->increments('money_type_id');
            $table->string('money_type_name')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->increments('payment_method_id');
            $table->string('payment_method_name')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->increments('invoice_id');
            $table->string('invoice_number')->unique();
            $table->integer('student_id');
            $table->integer('fee_type_id');
            $table->integer('semester_id')->nullable();
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->nullable()->default(0);
            $table->decimal('net_amount', 10, 2)->default(0);
            $table->date('due_date')->nullable();
            $table->integer('status_id')->nullable()->default(1);
            $table->timestamp('created_at')->nullable();
            $table->integer('created_by')->nullable();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->increments('payment_id');
            $table->string('receipt_number')->unique();
            $table->integer('invoice_id');
            $table->integer('student_id');
            $table->decimal('paid_amount', 10, 2);
            $table->timestamp('payment_date')->nullable();
            $table->integer('payment_method_id');
            $table->integer('money_type_id');
            $table->string('bank_transaction_ref')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->integer('created_by')->nullable();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->increments('log_id');
            $table->integer('user_id')->default(0);
            $table->string('action');
            $table->string('table_name');
            $table->integer('record_id')->default(0);
            $table->string('ip_address')->nullable();
            $table->timestamp('timestamp')->nullable();
        });

        // The admin navbar/sidebar count pending registration requests; the real
        // table comes from a migration outside this module.
        Schema::create('account_registration_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->string('phone_number', 20);
            $table->string('account_type', 20);
            $table->string('status', 20)->default('pending');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        DB::table('invoice_statuses')->insert([
            ['status_id' => 1, 'status_name' => 'Pending'],
            ['status_id' => 2, 'status_name' => 'Partial'],
            ['status_id' => 3, 'status_name' => 'Paid'],
            ['status_id' => 4, 'status_name' => 'Overdue'],
            ['status_id' => 5, 'status_name' => 'Cancelled'],
        ]);

        DB::table('money_types')->insert([
            ['money_type_id' => 1, 'money_type_name' => 'USD - US Dollar', 'is_active' => true],
            ['money_type_id' => 2, 'money_type_name' => 'KHR - Cambodian Riel', 'is_active' => true],
        ]);

        DB::table('payment_methods')->insert([
            ['payment_method_id' => 1, 'payment_method_name' => 'Cash', 'is_active' => true],
            ['payment_method_id' => 2, 'payment_method_name' => 'Bakong KHQR', 'is_active' => true],
        ]);

        // Real module migrations (adds invoice_items, payment_transactions, the
        // new invoice/payment columns, bakong_tokens, telegram tables and the
        // ABA PayWay payment method → id 3).
        foreach ([
            '2026_12_27_000001_create_invoice_items_table',
            '2026_12_27_000002_create_payment_transactions_table',
            '2026_12_27_000003_add_tuition_columns_to_invoices_and_payments',
            '2026_12_27_000004_create_bakong_tokens_table',
            '2026_12_27_000005_create_telegram_tables',
            '2026_12_27_000006_add_tuition_payment_methods',
            '2026_12_27_000007_create_payment_settings_table',
            '2026_12_27_000008_add_tuition_fee_plans_and_reminders',
            '2026_12_27_000009_clear_tuition_fee_plan_default_amounts',
            // Student access (payment required), term settings and the
            // permission panel (roles x features + user overrides).
            '2026_12_28_000001_create_term_settings_tables',
            '2026_12_28_000002_create_student_access_tables',
            '2026_12_28_000003_create_permission_matrix_tables',
            '2026_12_28_000004_keep_only_semester_tuition_fee_types',
        ] as $migration) {
            (require base_path('database/migrations/'.$migration.'.php'))->up();
        }
    }

    protected function createCashierUser(): User
    {
        $roleId = DB::table('roles')->insertGetId(['role_name' => 'Cashier', 'role_code' => 'CASHIER']);

        $userId = DB::table('users')->insertGetId([
            'username' => 'cashier1',
            'password_hash' => 'secret',
            'email' => 'cashier@example.test',
            'role_id' => $roleId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::with('role')->findOrFail($userId);
    }

    /**
     * A Student login linked to the student record by email (same convention as
     * the attendance scan page and student scores).
     */
    protected function createStudentUser(UniversityStudent $student, string $username = 'student1'): User
    {
        $roleId = DB::table('roles')->where('role_name', 'Student')->value('role_id');

        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId(['role_name' => 'Student', 'role_code' => 'STUDENT']);
        }

        $userId = DB::table('users')->insertGetId([
            'username' => $username,
            'password_hash' => 'secret',
            'email' => $student->email,
            'role_id' => $roleId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::with('role')->findOrFail($userId);
    }

    protected function createAdminUser(): User
    {
        $roleId = DB::table('roles')->insertGetId(['role_name' => 'Admin', 'role_code' => 'ADMIN']);

        $userId = DB::table('users')->insertGetId([
            'username' => 'admin1',
            'password_hash' => 'secret',
            'email' => 'admin@example.test',
            'role_id' => $roleId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::with('role')->findOrFail($userId);
    }

    /**
     * @return array{student: UniversityStudent, tuition: FeeType, library: FeeType, legacy_invoice: Invoice, class_id: int}
     */
    protected function createStudentWithFees(): array
    {
        $studentId = DB::table('university_students')->insertGetId([
            'student_code' => 'STU-0001',
            's_name_kh' => 'សុខា',
            's_name_en' => 'Sokha Chan',
            'phone_number' => '012345678',
            'email' => 'sokha@example.test',
            'created_at' => now(),
        ]);

        $classId = DB::table('classes')->insertGetId([
            'class_code' => 'A1',
            'class_name' => 'Batch A1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('class_students')->insert([
            'class_id' => $classId,
            'student_id' => $studentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tuitionId = DB::table('fee_types')->insertGetId([
            'fee_type_code' => 'TUITION',
            'fee_type_name' => 'Tuition Fee',
            'default_amount' => 500.00,
            'is_active' => true,
        ]);

        $libraryId = DB::table('fee_types')->insertGetId([
            'fee_type_code' => 'LIBRARY',
            'fee_type_name' => 'Library Fee',
            'default_amount' => 10.00,
            'is_active' => true,
        ]);

        $student = UniversityStudent::query()->findOrFail($studentId);

        $legacyInvoice = Invoice::query()->create([
            'invoice_number' => 'INV-LEGACY-0001',
            'student_id' => $studentId,
            'fee_type_id' => $tuitionId,
            'total_amount' => 500.00,
            'discount_amount' => 0,
            'net_amount' => 500.00,
            'due_date' => now()->toDateString(),
            'status_id' => 1,
            'created_at' => now(),
        ]);

        return [
            'student' => $student,
            'tuition' => FeeType::query()->findOrFail($tuitionId),
            'library' => FeeType::query()->findOrFail($libraryId),
            'legacy_invoice' => $legacyInvoice,
            'class_id' => $classId,
        ];
    }

    protected function fakeJwt(int $expiresAt): string
    {
        $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode(json_encode(['email' => 'cashier@example.test', 'exp' => $expiresAt])), '+/', '-_'), '=');

        return $header.'.'.$payload.'.signature';
    }
}
