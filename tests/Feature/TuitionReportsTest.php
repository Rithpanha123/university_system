<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\RoleFeaturePermission;
use App\Services\Tuition\ReportService;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

class TuitionReportsTest extends TestCase
{
    use BuildsTuitionSchema;

    private $cashier;

    private $admin;

    private array $fees;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildTuitionSchema();
        $this->cashier = $this->createCashierUser();
        $this->admin = $this->createAdminUser();
        $this->fees = $this->createStudentWithFees();

        config([
            'tuition.currency.khr_per_usd' => 4000,
            'tuition.bakong.enabled' => true,
            'tuition.bakong.environment' => 'sit',
            'tuition.bakong.base_url' => null,
            'tuition.bakong.token' => null,
            'tuition.bakong.email' => null,
            'tuition.bakong.account_id' => null,
            'tuition.payway.enabled' => false,
            'tuition.telegram.enabled' => false,
            'tuition.receipt.disk_path' => 'testing/receipts',
        ]);
    }

    /**
     * Second student that still owes one 100 USD tuition invoice.
     */
    private function createSecondStudentWithUnpaidInvoice(): array
    {
        $studentId = DB::table('university_students')->insertGetId([
            'student_code' => 'STU-0002',
            's_name_kh' => 'ដារា',
            's_name_en' => 'Dara Lee',
            'phone_number' => '098765432',
            'created_at' => now(),
        ]);

        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-LEGACY-0002',
            'student_id' => $studentId,
            'fee_type_id' => $this->fees['tuition']->fee_type_id,
            'total_amount' => 100.00,
            'discount_amount' => 0,
            'net_amount' => 100.00,
            'due_date' => now()->toDateString(),
            'status_id' => 1,
            'created_at' => now(),
        ]);

        return ['student_id' => $studentId, 'invoice' => $invoice];
    }

    private function payCash(int $studentId, array $items): void
    {
        $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), [
            'student_id' => $studentId,
            'items' => $items,
            'discount' => 0,
            'currency' => 'USD',
            'method' => 'cash',
        ])->assertOk()->assertJsonPath('paid', true);
    }

    public function test_daily_monthly_and_yearly_income_reports(): void
    {
        $second = $this->createSecondStudentWithUnpaidInvoice();

        // Student 1 pays the full 510 (legacy 500 + library 10) in cash today.
        $this->payCash($this->fees['student']->student_id, [
            ['fee_type_id' => $this->fees['tuition']->fee_type_id, 'source_invoice_id' => $this->fees['legacy_invoice']->invoice_id],
            ['fee_type_id' => $this->fees['library']->fee_type_id, 'amount' => 10],
        ]);

        // Student 2 pays the library fee (10) in cash today.
        $this->payCash($second['student_id'], [
            ['fee_type_id' => $this->fees['library']->fee_type_id, 'amount' => 10],
        ]);

        // An older payment from last year (5 USD cash) for the yearly table only.
        $firstPayment = Payment::query()->firstOrFail();
        Payment::query()->create([
            'receipt_number' => 'RCPT-OLD-0001',
            'invoice_id' => $firstPayment->invoice_id,
            'student_id' => $firstPayment->student_id,
            'paid_amount' => 5.00,
            'payment_date' => now()->subYear()->startOfMonth()->addDays(2),
            'payment_method_id' => $firstPayment->payment_method_id,
            'money_type_id' => $firstPayment->money_type_id,
            'created_at' => now(),
        ]);

        $reports = app(ReportService::class);
        $today = $reports->incomeReport(now()->startOfDay(), now()->endOfDay());

        $this->assertEqualsWithDelta(520.0, $today['totals']['USD'], 0.001);
        $this->assertSame(2, $today['by_method']['Cash']['USD']['count']);
        $this->assertSame(2, $today['daily'][now()->format('Y-m-d')]['Cash']['USD']['count']);
        $this->assertEqualsWithDelta(520.0, $today['monthly'][now()->format('Y-m')]['Cash']['USD']['total'], 0.001);

        // Yearly table covers all time: this year 520 + last year 5.
        $yearly = $reports->yearlyIncome();
        $this->assertEqualsWithDelta(520.0, $yearly[now()->format('Y')]['Cash']['USD']['total'], 0.001);
        $this->assertEqualsWithDelta(5.0, $yearly[now()->subYear()->format('Y')]['Cash']['USD']['total'], 0.001);

        // Reports page renders all sections and both student lists.
        $this->actingAs($this->admin)
            ->get(route('tuition.reports', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('របាយការណ៍ប្រចាំថ្ងៃ')
            ->assertSee('របាយការណ៍ប្រចាំខែ')
            ->assertSee('របាយការណ៍ប្រចាំឆ្នាំ')
            ->assertSee('សិស្សដែលបានបង់ប្រាក់')
            ->assertSee('សិស្សមិនទាន់បង់ប្រាក់')
            ->assertSee('STU-0002');
    }

    public function test_paid_and_unpaid_student_lists(): void
    {
        $second = $this->createSecondStudentWithUnpaidInvoice();

        // Student 1 settles everything (500 + 10).
        $this->payCash($this->fees['student']->student_id, [
            ['fee_type_id' => $this->fees['tuition']->fee_type_id, 'source_invoice_id' => $this->fees['legacy_invoice']->invoice_id],
            ['fee_type_id' => $this->fees['library']->fee_type_id, 'amount' => 10],
        ]);

        $reports = app(ReportService::class);

        $paid = $reports->paidStudents(now()->startOfDay(), now()->endOfDay());
        $this->assertCount(1, $paid);
        $this->assertSame('STU-0001', $paid[0]['student']->student_code);
        $this->assertEqualsWithDelta(510.0, $paid[0]['usd_total'], 0.001);
        $this->assertEqualsWithDelta(0.0, $paid[0]['khr_total'], 0.001);
        $this->assertEqualsWithDelta(510.0, $paid[0]['usd_equivalent'], 0.001);
        $this->assertSame(1, $paid[0]['payments_count']);
        $this->assertSame(['Cash' => 1], $paid[0]['methods']);
        $this->assertNotNull($paid[0]['last_paid_at']);
        $this->assertStringContainsString('A1', $reports->classNames($paid[0]['student']));

        // Range filtering excludes other days.
        $this->assertCount(0, $reports->paidStudents(now()->addDay()->startOfDay(), now()->addDay()->endOfDay()));

        // Student 2 still owes the 100 USD tuition invoice.
        $unpaid = $reports->unpaidStudents();
        $this->assertCount(1, $unpaid);
        $this->assertSame('STU-0002', $unpaid[0]['student']->student_code);
        $this->assertSame($second['student_id'], (int) $unpaid[0]['student']->student_id);
        $this->assertEqualsWithDelta(100.0, $unpaid[0]['balance_usd'], 0.001);
        $this->assertSame(1, $unpaid[0]['invoices_count']);

        // Both lists show up on the report page for that day.
        $this->actingAs($this->admin)
            ->get(route('tuition.reports', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('STU-0002')
            ->assertSee('ដារា');
    }

    public function test_reports_export_income_paid_and_unpaid_excel(): void
    {
        $this->createSecondStudentWithUnpaidInvoice();

        $this->payCash($this->fees['student']->student_id, [
            ['fee_type_id' => $this->fees['tuition']->fee_type_id, 'source_invoice_id' => $this->fees['legacy_invoice']->invoice_id],
            ['fee_type_id' => $this->fees['library']->fee_type_id, 'amount' => 10],
        ]);

        $params = ['from' => now()->toDateString(), 'to' => now()->toDateString()];

        foreach (['income', 'paid', 'unpaid'] as $type) {
            $response = $this->actingAs($this->admin)->get(route('tuition.reports.export', ['type' => $type] + $params));
            $response->assertOk();
            $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        }

        $this->assertTrue(DB::table('audit_logs')->where('action', 'report.exported')->exists());
    }

    public function test_cashier_opens_the_report_once_the_permission_panel_grants_it(): void
    {
        $params = ['from' => now()->toDateString(), 'to' => now()->toDateString()];

        // No «Tuition reports» permission yet → the permission middleware refuses.
        $this->actingAs($this->cashier)
            ->get(route('tuition.reports', $params))
            ->assertForbidden();

        // Admin ticks «Tuition reports» for the Cashier role (permission panel).
        RoleFeaturePermission::query()->updateOrCreate(
            ['role_id' => (int) $this->cashier->role_id, 'feature_key' => 'tuition_reports'],
            ['can_view' => true, 'can_create' => true, 'can_edit' => true, 'can_delete' => false]
        );

        // The role gate must not block the Cashier any more (was: 403 Unauthorized action).
        $this->actingAs($this->cashier)
            ->get(route('tuition.reports', $params))
            ->assertOk()
            ->assertSee('របាយការណ៍ប្រចាំថ្ងៃ');

        // The legacy Excel exports use the same permission.
        $this->actingAs($this->cashier)
            ->get(route('tuition.reports.export', ['type' => 'income'] + $params))
            ->assertOk();

        // A role that is never allowed (Teacher) stays locked out.
        $teacherRoleId = DB::table('roles')->insertGetId(['role_name' => 'Teacher', 'role_code' => 'TEACHER']);
        $teacherId = DB::table('users')->insertGetId([
            'username' => 'teacher_reports',
            'password_hash' => 'secret',
            'email' => 'teacher_reports@example.test',
            'role_id' => $teacherRoleId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        RoleFeaturePermission::query()->updateOrCreate(
            ['role_id' => $teacherRoleId, 'feature_key' => 'tuition_reports'],
            ['can_view' => true, 'can_create' => false, 'can_edit' => false, 'can_delete' => false]
        );

        $teacher = \App\Models\User::with('role')->findOrFail($teacherId);

        $this->actingAs($teacher)
            ->get(route('tuition.reports', $params))
            ->assertForbidden();
    }
}


