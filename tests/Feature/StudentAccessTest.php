<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\RoleFeaturePermission;
use App\Models\StudentAccessGrant;
use App\Models\StudentAccessPeriod;
use App\Models\TelegramChatLink;
use App\Models\TelegramMessage;
use App\Models\TermPrice;
use App\Models\TermSetting;
use App\Models\UniversityStudent;
use App\Models\User;
use App\Models\UserPermissionOverride;
use App\Services\Access\StudentAccessService;
use App\Services\Access\TermService;
use App\Services\Tuition\TuitionPlanService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

/**
 * STUDENT ACCESS (payment required) + TERM SETTINGS + PERMISSION PANEL.
 */
class StudentAccessTest extends TestCase
{
    use BuildsTuitionSchema;

    private $admin;

    private $studentUser;

    private array $fees;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildTuitionSchema();
        $this->fees = $this->createStudentWithFees();
        $this->studentUser = $this->createStudentUser($this->fees['student']);
        $this->admin = $this->createAdminUser();

        config([
            'tuition.currency.khr_per_usd' => 4000,
            'tuition.bakong.enabled' => false,
            'tuition.payway.enabled' => true,
            'tuition.payway.provider' => 'abapayway',
            'tuition.payway.environment' => 'sandbox',
            'tuition.payway.base_url' => null,
            'tuition.payway.merchant_id' => 'ec000000',
            'tuition.payway.api_key' => 'test-secret-key',
            'tuition.telegram.enabled' => false,
            'tuition.receipt.disk_path' => 'testing/receipts',
            'tuition.self_service.enabled' => true,
            'tuition.self_service.invoice_expiry_days' => 7,
            'tuition.self_service.qr_minutes' => 15,
            'tuition.access.enabled' => true,
            'tuition.access.grace_days' => 0,
            'tuition.access.reminder_days_before' => 7,
            'tuition.access.alerts_enabled' => true,
            'tuition.access.repeat_hours' => 20,
        ]);

        // A protected page that touches no extra tables, used to prove the
        // student.access middleware lets staff through and gates students.
        Route::middleware(['web', 'auth', 'student.access'])->get('/__probe/area', fn () => 'ok');
    }

    /**
     * The gateway echo-back always confirms the amount of the pending
     * transaction, so several payments can be simulated inside one test.
     */
    private function fakePayway(float $amount): void
    {
        Http::fake([
            'https://checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/generate-qr' => function ($request) use ($amount) {
                return Http::response([
                    'qrString' => '00020101021230510016abaakhppxxx@abaa0115125021214532846',
                    'qrImage' => 'data:image/png;base64,iVBORw0KGgo=',
                    'abapay_deeplink' => 'abamobilebank://ababank.com?type=payway&qrcode=000201',
                    'amount' => $amount,
                    'currency' => 'USD',
                    'status' => ['code' => '00', 'message' => 'Success!', 'trace_id' => 'trace-1'],
                ], 200);
            },
            'https://checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/check-transaction-2' => function ($request) {
                $tranId = (string) ($request->data()['tran_id'] ?? '');
                $amount = (float) (\App\Models\PaymentTransaction::query()->where('tran_id', $tranId)->value('amount') ?? 0);

                return Http::response([
                    'status' => ['code' => '00', 'message' => 'Success!'],
                    'data' => [
                        'payment_status' => 'APPROVED',
                        'payment_amount' => $amount,
                        'payment_currency' => 'USD',
                        'original_amount' => $amount,
                        'original_currency' => 'USD',
                        'total_amount' => $amount,
                        'apv' => 'APV900',
                    ],
                ], 200);
            },
        ]);
    }

    /**
     * Admin creates the academic year + the three periods through the real
     * Term Settings routes.
     */
    private function configureTerms(float $defaultPrice = 300, ?float $classPrice = null): AcademicYear
    {
        $this->actingAs($this->admin)
            ->post(route('admin.terms.years.store'), ['name' => '2026-2027', 'is_current' => '1'])
            ->assertRedirect();

        $year = AcademicYear::query()->where('name', '2026-2027')->firstOrFail();

        $prices = ['all' => ['sem1' => $defaultPrice, 'sem2' => $defaultPrice, 'year' => $defaultPrice * 2]];

        if ($classPrice !== null) {
            $prices['class:'.$this->fees['class_id']] = ['sem1' => $classPrice, 'sem2' => $classPrice, 'year' => $classPrice * 2];
        }

        $this->actingAs($this->admin)
            ->put(route('admin.terms.years.terms', ['year' => $year->year_id]), [
                'terms' => [
                    'sem1' => ['months' => 5, 'start_date' => now()->subDays(10)->toDateString(), 'end_date' => now()->addDays(120)->toDateString(), 'is_active' => '1'],
                    'sem2' => ['months' => 5, 'start_date' => now()->addDays(121)->toDateString(), 'end_date' => now()->addDays(250)->toDateString(), 'is_active' => '1'],
                    'year' => ['months' => 10, 'start_date' => now()->subDays(10)->toDateString(), 'end_date' => now()->addDays(250)->toDateString(), 'is_active' => '1'],
                ],
                'prices' => $prices,
            ])
            ->assertRedirect();

        return $year->fresh(['terms.prices']);
    }

    /** Pays a plan through the student portal and confirms it with the gateway. */
    private function payPlan(string $plan, float $amount): Invoice
    {
        $this->fakePayway($amount);

        $checkout = $this->actingAs($this->studentUser)->postJson(route('student.tuition.checkout'), [
            'mode' => 'plan',
            'plan' => $plan,
            'method' => 'payway',
        ]);

        $checkout->assertOk()->assertJsonPath('ok', true);
        $this->assertEqualsWithDelta($amount, (float) $checkout->json('invoice.net'), 0.001);

        $this->actingAs($this->studentUser)
            ->getJson((string) $checkout->json('transaction.status_url'))
            ->assertOk()
            ->assertJsonPath('paid', true);

        return Invoice::query()->where('notes', 'self-service')->latest('invoice_id')->firstOrFail();
    }

    private function makeSecondStudent(): UniversityStudent
    {
        $id = DB::table('university_students')->insertGetId([
            'student_code' => 'STU-0002',
            's_name_kh' => 'ដារា',
            's_name_en' => 'Dara Lee',
            'phone_number' => '098765432',
            'email' => 'dara@example.test',
            'created_at' => now(),
        ]);

        return UniversityStudent::query()->findOrFail($id);
    }

    public function test_admin_term_settings_drive_the_price_by_class_and_program(): void
    {
        $year = $this->configureTerms(300, 250);

        $this->assertDatabaseHas('term_settings', [
            'academic_year_id' => $year->year_id,
            'period' => 'sem1',
            'months' => 5,
        ]);
        $this->assertTrue(DB::table('audit_logs')->where('action', 'terms.updated')->exists());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'terms.year_created')->exists());
        $this->assertSame(3, TermSetting::query()->where('academic_year_id', $year->year_id)->count());

        $plans = collect(app(TuitionPlanService::class)->plansFor($this->fees['student']))->keyBy('key');

        // Class price wins over the default ("all") price.
        $this->assertEqualsWithDelta(250.0, $plans['sem1']['amount'], 0.001);
        $this->assertSame('term', $plans['sem1']['price_source']);
        $this->assertSame(5, $plans['sem1']['months']);
        $this->assertFalse($plans['sem1']['covered']);
        $this->assertEqualsWithDelta(500.0, $plans['year']['amount'], 0.001);

        // The Admin page shows the academic year that was just created.
        $this->actingAs($this->admin)->get(route('admin.terms.index'))
            ->assertOk()
            ->assertSee('2026-2027');
    }

    public function test_unpaid_student_is_locked_to_profile_payment_and_receipts(): void
    {
        $this->configureTerms();

        $pleasePay = route('student.access.required');

        $this->actingAs($this->studentUser)->get('/__probe/area')->assertRedirect($pleasePay);
        $this->actingAs($this->studentUser)->get(route('student-scores.index'))->assertRedirect($pleasePay);
        $this->actingAs($this->studentUser)->get(route('attendance.scan.page'))->assertRedirect($pleasePay);
        $this->actingAs($this->studentUser)->getJson(route('student-scores.index'))->assertForbidden();

        // Always allowed: profile, fees, payment/QR.
        $this->actingAs($this->studentUser)->get($pleasePay)->assertOk()->assertSee('សូមបង់ប្រាក់');
        $this->actingAs($this->studentUser)->get(route('student.profile'))->assertOk()->assertSee('STU-0001');
        $this->actingAs($this->studentUser)->get(route('student.tuition.index'))->assertOk();

        // Staff are never blocked by the student payment gate.
        $this->actingAs($this->admin)->get('/__probe/area')->assertOk();
    }

    public function test_access_unlocks_when_the_payment_is_paid_and_locks_when_the_period_ends(): void
    {
        $year = $this->configureTerms(300, 250);

        $invoice = $this->payPlan('sem1', 250.0);

        $this->assertEqualsWithDelta(250.0, (float) $invoice->net_amount, 0.001);
        $this->assertSame('sem1', $invoice->period);
        $this->assertSame((int) $year->year_id, (int) $invoice->academic_year_id);

        $access = StudentAccessPeriod::query()->where('student_id', $this->fees['student']->student_id)->firstOrFail();
        $this->assertSame('sem1', $access->period);
        $this->assertTrue($access->ends_on->equalTo($year->terms->firstWhere('period', 'sem1')->end_date));
        $this->assertTrue(DB::table('audit_logs')->where('action', 'access.activated')->exists());

        // Unlocked automatically once PAID.
        $this->actingAs($this->studentUser)->get('/__probe/area')->assertOk();
        $this->actingAs($this->studentUser)->get(route('student.access.required'))
            ->assertRedirect(route('student.tuition.index'));

        // ទំព័រ Profile និង ទំព័របង់ប្រាក់ បង្ហាញ countdown ពេលសល់រហូតដល់ផុតកំណត់
        $this->actingAs($this->studentUser)->get(route('student.profile'))
            ->assertOk()
            ->assertSee('data-countdown', false)
            ->assertSee('សិទ្ធិចូលប្រើនឹងផុតកំណត់ក្នុង');
        $this->actingAs($this->studentUser)->get(route('student.tuition.index'))
            ->assertOk()
            ->assertSee('data-countdown', false);

        // Grace days keep the student in for a few days after the paid period ends.
        config(['tuition.access.grace_days' => 3]);
        $access->update(['ends_on' => now()->subDays(2)->toDateString()]);
        $this->actingAs($this->studentUser)->get('/__probe/area')->assertOk();

        // Grace days over → locked again.
        config(['tuition.access.grace_days' => 0]);
        $this->actingAs($this->studentUser)->get('/__probe/area')->assertRedirect(route('student.access.required'));
        $this->assertSame('expired', $access->fresh()->status);
        $this->assertTrue(DB::table('audit_logs')->where('action', 'access.expired')->exists());
    }

    public function test_paid_period_unlocks_immediately_even_before_the_term_starts(): void
    {
        // Semester 1 already ended yesterday; Semester 2 starts tomorrow.
        $this->actingAs($this->admin)
            ->post(route('admin.terms.years.store'), ['name' => '2026-2027', 'is_current' => '1'])
            ->assertRedirect();

        $year = AcademicYear::query()->where('name', '2026-2027')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.terms.years.terms', ['year' => $year->year_id]), [
                'terms' => [
                    'sem1' => ['months' => 1, 'start_date' => now()->subDays(2)->toDateString(), 'end_date' => now()->subDay()->toDateString(), 'is_active' => '1'],
                    'sem2' => ['months' => 1, 'start_date' => now()->addDay()->toDateString(), 'end_date' => now()->addDays(30)->toDateString(), 'is_active' => '1'],
                    'year' => ['months' => 2, 'start_date' => now()->subDays(2)->toDateString(), 'end_date' => now()->addDays(30)->toDateString(), 'is_active' => '1'],
                ],
                'prices' => ['all' => ['sem1' => 300, 'sem2' => 300, 'year' => 600]],
            ])
            ->assertRedirect();

        // A previously paid semester 1 that has already expired.
        StudentAccessPeriod::query()->create([
            'student_id' => $this->fees['student']->student_id,
            'academic_year_id' => $year->year_id,
            'period' => 'sem1',
            'starts_on' => now()->subDays(2)->toDateString(),
            'ends_on' => now()->subDay()->toDateString(),
            'status' => StudentAccessPeriod::STATUS_EXPIRED,
        ]);

        // Student pays semester 2 early (starts tomorrow).
        $this->payPlan('sem2', 300.0);

        $access = StudentAccessPeriod::query()
            ->where('student_id', $this->fees['student']->student_id)
            ->where('period', 'sem2')
            ->firstOrFail();

        $this->assertSame('active', $access->status);
        $this->assertTrue($access->starts_on->lessThanOrEqualTo(now()->startOfDay()));
        $this->assertTrue($access->ends_on->equalTo($year->fresh()->terms->firstWhere('period', 'sem2')->end_date));

        // Unlocked right now — no waiting for the term start date.
        $this->actingAs($this->studentUser)->get('/__probe/area')->assertOk();
        $this->actingAs($this->studentUser)->get(route('student.access.required'))
            ->assertRedirect(route('student.tuition.index'));

        // Still unlocked after the term starts, locked again after it ends.
        $this->travel(10)->days();
        $this->actingAs($this->studentUser)->get('/__probe/area')->assertOk();

        $this->travel(25)->days();
        $this->actingAs($this->studentUser)->get('/__probe/area')->assertRedirect(route('student.access.required'));
        $this->assertSame('expired', $access->fresh()->status);
    }

    public function test_student_navbar_shows_the_student_name_and_photo_not_the_login_account(): void
    {
        $this->configureTerms();

        $student = $this->fees['student'];
        $student->update([
            's_name_kh' => 'សៀក តាង',
            's_name_en' => 'Seak Teang',
            'photo' => 'students/seak-teang.jpg',
        ]);
        $this->studentUser->update(['profile_picture' => 'profile_pictures/someone-else.jpg']);

        $this->actingAs($this->studentUser)->get(route('student.profile'))
            ->assertOk()
            ->assertSee('<span class="user-name">សៀក តាង</span>', false)
            ->assertSee('storage/students/seak-teang.jpg', false)
            ->assertSee('លេខសម្គាល់ ' . $student->student_code)
            ->assertDontSee('storage/profile_pictures/someone-else.jpg', false)
            ->assertDontSee('<span class="user-name">student1</span>', false);

        // No student photo → initials of the student name (never the account picture).
        $student->update(['photo' => null]);

        $this->actingAs($this->studentUser)->get(route('student.profile'))
            ->assertOk()
            ->assertSee('<span class="user-name">សៀក តាង</span>', false)
            ->assertDontSee('storage/profile_pictures/someone-else.jpg', false);

        // Staff accounts keep showing their own username and picture.
        $this->actingAs($this->admin)->get(route('student.profile'))
            ->assertOk()
            ->assertSee('<span class="user-name">admin1</span>', false);
    }

    public function test_the_same_period_cannot_be_paid_twice_and_a_full_year_covers_both_semesters(): void
    {
        $this->configureTerms(300, 250);

        $this->payPlan('sem1', 250.0);

        // Same period again → refused on the server.
        $this->actingAs($this->studentUser)
            ->postJson(route('student.tuition.checkout'), ['mode' => 'plan', 'plan' => 'sem1', 'method' => 'payway'])
            ->assertStatus(422)
            ->assertJsonPath('errors.plan.0', fn ($message) => str_contains((string) $message, 'បានបង់រួច'));

        // A second student pays the full year → both semesters are covered.
        $other = $this->makeSecondStudent();
        $otherUser = $this->createStudentUser($other, 'student2');
        $this->studentUser = $otherUser;

        $yearInvoice = $this->payPlan('year', 600.0);
        $this->assertSame('year', $yearInvoice->period);
        $this->assertEqualsCanonicalizing(['sem1', 'sem2', 'year'], app(StudentAccessService::class)->coveredPeriods($other));

        foreach (['sem1', 'sem2', 'year'] as $period) {
            $this->actingAs($otherUser)
                ->postJson(route('student.tuition.checkout'), ['mode' => 'plan', 'plan' => $period, 'method' => 'payway'])
                ->assertStatus(422);
        }

        $this->actingAs($otherUser)->get('/__probe/area')->assertOk();
    }

    public function test_changing_a_term_or_a_price_never_changes_an_old_invoice(): void
    {
        $year = $this->configureTerms(300, 250);
        $invoice = $this->payPlan('sem1', 250.0);
        $access = StudentAccessPeriod::query()->firstOrFail();
        $endsBefore = $access->ends_on->toDateString();

        // Admin edits the term dates and the prices afterwards (and even touches
        // the legacy fee_types amount, which no longer prices tuition plans).
        $term = $year->terms->firstWhere('period', 'sem1');
        $term->update(['end_date' => now()->addDays(300)->toDateString()]);
        TermPrice::query()->whereIn('term_id', $year->terms->pluck('term_id'))->update(['amount' => 999]);
        FeeType::query()->where('fee_type_code', 'SEM1')->update(['default_amount' => 1234]);

        $invoice->refresh()->load('items');
        $this->assertEqualsWithDelta(250.0, (float) $invoice->net_amount, 0.001);
        $this->assertEqualsWithDelta(250.0, (float) $invoice->items->first()->amount, 0.001);
        $this->assertSame($endsBefore, $access->fresh()->ends_on->toDateString());

        // Only new payments use the new price (the term price, never fee_types).
        $plans = collect(app(TuitionPlanService::class)->plansFor($this->fees['student']))->keyBy('key');
        $this->assertEqualsWithDelta(999.0, $plans['sem2']['amount'], 0.001);
        $this->assertSame('term', $plans['sem2']['price_source']);
    }

    public function test_admin_can_give_temporary_access_to_an_unpaid_student_and_it_is_audited(): void
    {
        $this->configureTerms();
        $student = $this->fees['student'];

        $this->actingAs($this->studentUser)->get('/__probe/area')->assertRedirect(route('student.access.required'));

        $this->actingAs($this->admin)
            ->post(route('admin.access.grants.store'), [
                'student_id' => $student->student_id,
                'ends_on' => now()->addDays(5)->toDateString(),
                'reason' => 'Final exam week',
            ])
            ->assertRedirect();

        $grant = StudentAccessGrant::query()->firstOrFail();
        $this->assertSame('Final exam week', $grant->reason);
        $this->assertSame((int) $this->admin->user_id, (int) $grant->granted_by);

        $log = DB::table('audit_logs')->where('action', 'access.granted')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('Final exam week', (string) $log->details);

        // The unpaid student can now use the system.
        $this->actingAs($this->studentUser)->get('/__probe/area')->assertOk();
        $this->actingAs($this->admin)->get(route('admin.access.index'))->assertOk()->assertSee('Final exam week');

        // Revoking locks the student again and is audited too.
        $this->actingAs($this->admin)
            ->delete(route('admin.access.grants.revoke', ['grant' => $grant->grant_id]))
            ->assertRedirect();

        $this->assertNotNull($grant->fresh()->revoked_at);
        $this->assertTrue(DB::table('audit_logs')->where('action', 'access.grant_revoked')->exists());
        $this->actingAs($this->studentUser)->get('/__probe/area')->assertRedirect(route('student.access.required'));
    }

    public function test_permission_matrix_and_user_override_are_enforced_on_the_server(): void
    {
        Route::middleware(['web', 'auth', 'permission:students'])->get('/__probe/students', fn () => 'ok');
        Route::middleware(['web', 'auth', 'permission:students'])->post('/__probe/students', fn () => 'created');

        $cashier = $this->createCashierUser();
        $roleId = (int) $cashier->role_id;

        // Legacy fallback: a cashier has no student module → denied.
        $this->actingAs($cashier)->get('/__probe/students')->assertForbidden();

        // Admin ticks View for the Cashier role → allowed.
        $this->actingAs($this->admin)->put(route('admin.permissions.matrix'), [
            'matrix' => [$roleId => ['students' => ['_present' => '1', 'view' => '1']]],
        ])->assertRedirect();

        $this->assertTrue((bool) RoleFeaturePermission::query()
            ->where('role_id', $roleId)
            ->where('feature_key', 'students')
            ->value('can_view'));

        $this->actingAs($cashier)->get('/__probe/students')->assertOk();

        // Create is still off → the action is derived from the HTTP method.
        $this->actingAs($cashier)->post('/__probe/students')->assertForbidden();

        // Individual override wins over the role matrix.
        $this->actingAs($this->admin)->put(route('admin.permissions.user.save', ['user' => $cashier->user_id]), [
            'overrides' => ['students' => ['enabled' => '1', 'view' => '1', 'create' => '1']],
        ])->assertRedirect();

        $this->assertTrue((bool) UserPermissionOverride::query()
            ->where('user_id', $cashier->user_id)
            ->where('feature_key', 'students')
            ->value('can_create'));

        $this->actingAs($cashier)->post('/__probe/students')->assertOk();

        // Removing the override falls back to the role matrix.
        $this->actingAs($this->admin)->put(route('admin.permissions.user.save', ['user' => $cashier->user_id]), [
            'overrides' => [],
        ])->assertRedirect();

        $this->actingAs($cashier)->post('/__probe/students')->assertForbidden();

        // Admin can add more roles; a new role starts without permissions.
        $this->actingAs($this->admin)
            ->post(route('admin.permissions.roles.store'), ['role_name' => 'Librarian', 'role_code' => 'lib'])
            ->assertRedirect();

        $this->assertDatabaseHas('roles', ['role_name' => 'Librarian', 'role_code' => 'LIB']);
        $this->assertTrue(DB::table('audit_logs')->where('action', 'permissions.role_created')->exists());

        // The panel pages render.
        $this->actingAs($this->admin)->get(route('admin.permissions.index'))->assertOk()->assertSee('student_tuition');
        $this->actingAs($this->admin)->get(route('admin.permissions.user', ['user' => $cashier->user_id]))->assertOk();
    }

    public function test_a_student_feature_needs_both_permission_and_an_active_payment(): void
    {
        Route::middleware(['web', 'auth', 'permission:attendance'])->get('/__probe/attendance', fn () => 'ok');

        $this->configureTerms(300, 250);
        $roleId = (int) $this->studentUser->role_id;

        RoleFeaturePermission::query()->updateOrCreate(
            ['role_id' => $roleId, 'feature_key' => 'attendance'],
            ['can_view' => true, 'can_create' => true, 'can_edit' => true, 'can_delete' => false]
        );

        // Permission yes, payment no → "Please pay".
        $this->actingAs($this->studentUser)->get('/__probe/attendance')->assertRedirect(route('student.access.required'));

        // Paid → allowed.
        $this->payPlan('sem1', 250.0);
        $this->actingAs($this->studentUser)->get('/__probe/attendance')->assertOk();

        // Permission no, payment yes → 403.
        RoleFeaturePermission::query()
            ->where('role_id', $roleId)
            ->where('feature_key', 'attendance')
            ->update(['can_view' => false]);

        $this->actingAs($this->studentUser)->get('/__probe/attendance')->assertForbidden();
    }

    public function test_telegram_reminder_is_sent_before_the_paid_period_expires(): void
    {
        $student = $this->fees['student'];

        StudentAccessPeriod::query()->create([
            'student_id' => $student->student_id,
            'period' => 'sem1',
            'starts_on' => now()->subDays(30)->toDateString(),
            'ends_on' => now()->addDays(3)->toDateString(),
            'status' => 'active',
        ]);

        StudentAccessPeriod::query()->create([
            'student_id' => $student->student_id,
            'period' => 'sem2',
            'starts_on' => now()->subDays(30)->toDateString(),
            'ends_on' => now()->addDays(40)->toDateString(),
            'status' => 'active',
        ]);

        config([
            'tuition.telegram.enabled' => true,
            'tuition.telegram.bot_token' => '123456:TEST-TOKEN',
            'tuition.telegram.bot_username' => 'school_bot',
        ]);

        Http::fake([
            'https://api.telegram.org/bot123456:TEST-TOKEN/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 21]], 200),
        ]);

        TelegramChatLink::query()->create([
            'chat_id' => 777001,
            'student_id' => $student->student_id,
            'linked_at' => now(),
        ]);

        $this->artisan('tuition:access-reminders')->assertSuccessful();

        $messages = TelegramMessage::query()->where('type', TelegramMessage::TYPE_ACCESS_REMINDER)->get();
        $this->assertCount(1, $messages);

        $expiring = StudentAccessPeriod::query()->where('period', 'sem1')->firstOrFail();
        $this->assertNotNull($expiring->reminded_at);
        $this->assertNull(StudentAccessPeriod::query()->where('period', 'sem2')->firstOrFail()->reminded_at);

        $text = app(\App\Services\Access\AccessReminderService::class)
            ->message($student, $expiring->ends_on, 'Semester 1');
        $this->assertStringContainsString('សល់ 3 ថ្ងៃ', $text);
        $this->assertStringContainsString('student/tuition', $text);

        // Second run inside the repeat window sends nothing new.
        $this->artisan('tuition:access-reminders')->assertSuccessful();
        $this->assertCount(1, TelegramMessage::query()->where('type', TelegramMessage::TYPE_ACCESS_REMINDER)->get());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'alert.access_expiry_sent')->exists());
    }
}
