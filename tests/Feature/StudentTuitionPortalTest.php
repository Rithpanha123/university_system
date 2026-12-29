<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\TelegramChatLink;
use App\Models\TelegramMessage;
use App\Models\UniversityStudent;
use App\Services\Tuition\DueAlertService;
use App\Services\Tuition\TuitionPlanService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

class StudentTuitionPortalTest extends TestCase
{
    use BuildsTuitionSchema;

    private $cashier;

    private $admin;

    private $studentUser;

    private array $fees;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildTuitionSchema();
        $this->cashier = $this->createCashierUser();
        $this->fees = $this->createStudentWithFees();
        $this->studentUser = $this->createStudentUser($this->fees['student']);

        config([
            'tuition.currency.khr_per_usd' => 4000,
            'tuition.bakong.enabled' => true,
            'tuition.bakong.environment' => 'sit',
            'tuition.bakong.base_url' => null,
            'tuition.bakong.token' => $this->fakeJwt(now()->addDays(30)->getTimestamp()),
            'tuition.bakong.email' => 'cashier@example.test',
            'tuition.bakong.account_id' => 'school@abaa',
            'tuition.bakong.merchant_name' => 'Bour Kry University',
            'tuition.bakong.merchant_city' => 'Phnom Penh',
            'tuition.bakong.merchant_category_code' => '8211',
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
            'tuition.alerts.enabled' => true,
            'tuition.alerts.days_before' => 3,
            'tuition.alerts.repeat_hours' => 20,
        ]);
    }

    private function fakePayway(float $amount): void
    {
        Http::fake([
            'https://checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/generate-qr' => Http::response([
                'qrString' => '00020101021230510016abaakhppxxx@abaa01151250212145328460208ABA Bank52048249530384054040.015802KH6304ABCD',
                'qrImage' => 'data:image/png;base64,iVBORw0KGgo=',
                'abapay_deeplink' => 'abamobilebank://ababank.com?type=payway&qrcode=000201',
                'amount' => $amount,
                'currency' => 'USD',
                'status' => ['code' => '00', 'message' => 'Success!', 'trace_id' => 'trace-1'],
            ], 200),
            'https://checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/check-transaction-2' => Http::response([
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
            ], 200),
        ]);
    }

    private function makeInvoice(string $number, float $amount, ?string $dueDate = null, bool $paid = false): Invoice
    {
        return Invoice::query()->create([
            'invoice_number' => $number,
            'student_id' => $this->fees['student']->student_id,
            'fee_type_id' => $this->fees['tuition']->fee_type_id,
            'total_amount' => $amount,
            'discount_amount' => 0,
            'net_amount' => $amount,
            'due_date' => $dueDate ?? now()->toDateString(),
            'status_id' => $paid ? 3 : 1,
            'paid_at' => $paid ? now() : null,
            'created_at' => now(),
        ]);
    }

    private function makeSecondStudent(): UniversityStudent
    {
        $studentId = DB::table('university_students')->insertGetId([
            'student_code' => 'STU-0002',
            's_name_kh' => 'ដារា',
            's_name_en' => 'Dara Lee',
            'phone_number' => '098765432',
            'email' => 'dara@example.test',
            'created_at' => now(),
        ]);

        return UniversityStudent::query()->findOrFail($studentId);
    }

    private function admin()
    {
        return $this->admin ??= $this->createAdminUser();
    }

    /**
     * Admin creates the academic year and its term prices through the real
     * /admin/terms routes («តម្លៃតាមជំនាញ / ថ្នាក់ (USD)»).
     */
    private function configureTermPrices(float $sem1, float $sem2, ?float $yearPrice = null, ?float $classSem1 = null): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.terms.years.store'), ['name' => '2026-2027', 'is_current' => '1'])
            ->assertRedirect();

        $year = AcademicYear::query()->where('name', '2026-2027')->firstOrFail();

        $prices = ['all' => ['sem1' => $sem1, 'sem2' => $sem2, 'year' => $yearPrice ?? $sem1 * 2]];

        if ($classSem1 !== null) {
            // Blank semester 2 / year = the class falls back to the default ("all") prices.
            $prices['class:'.$this->fees['class_id']] = ['sem1' => $classSem1];
        }

        $this->actingAs($admin)
            ->put(route('admin.terms.years.terms', ['year' => $year->year_id]), [
                'terms' => [
                    'sem1' => ['months' => 5, 'start_date' => now()->subDays(10)->toDateString(), 'end_date' => now()->addDays(120)->toDateString(), 'is_active' => '1'],
                    'sem2' => ['months' => 5, 'start_date' => now()->addDays(121)->toDateString(), 'end_date' => now()->addDays(250)->toDateString(), 'is_active' => '1'],
                    'year' => ['months' => 10, 'start_date' => now()->subDays(10)->toDateString(), 'end_date' => now()->addDays(250)->toDateString(), 'is_active' => '1'],
                ],
                'prices' => $prices,
            ])
            ->assertRedirect();
    }

    /**
     * Simulates the Admin setting the term prices in /admin/terms.
     */
    private function setPlanAmounts(): void
    {
        $this->configureTermPrices(300, 300, 600);
    }

    public function test_fee_plan_fee_types_are_seeded_without_prices_and_admin_sets_term_prices(): void
    {
        foreach (['SEM1', 'SEM2', 'YEAR'] as $code) {
            $this->assertTrue(FeeType::query()->where('fee_type_code', $code)->exists(), $code.' fee type missing');
            $this->assertTrue((bool) FeeType::query()->where('fee_type_code', $code)->value('is_active'), $code.' must be active');
        }

        // Only the three semester plans are tuition fee types — no add-ons.
        $this->assertFalse(FeeType::query()->whereIn('fee_type_code', ['IDCARD', 'OTHER'])->exists());

        // No term prices yet: every tuition plan starts unset.
        $plans = app(TuitionPlanService::class);
        $this->assertSame(['sem1', 'sem2', 'year'], array_column($plans->plans(), 'key'));
        foreach ($plans->plans() as $option) {
            $this->assertEqualsWithDelta(0.0, $option['amount'], 0.001, $option['code'].' must start at 0');
        }

        // fee_types.default_amount no longer prices a tuition plan.
        FeeType::query()->where('fee_type_code', 'SEM1')->update(['default_amount' => 999]);
        foreach ($plans->plansFor($this->fees['student']) as $plan) {
            $this->assertEqualsWithDelta(0.0, $plan['amount'], 0.001, $plan['code'].' must stay unset without term prices');
            $this->assertSame('unset', $plan['price_source']);
        }

        // Paying a plan without a term price is rejected server-side.
        try {
            $plans->itemsForStudent($this->fees['student'], 'sem1');
            $this->fail('itemsForStudent() should reject an unset amount');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertStringContainsString('មិនទាន់បានកំណត់', (string) collect($e->errors())->flatten()->first());
        }

        // Admin sets the prices in /admin/terms → the portal reads them per student.
        $this->configureTermPrices(335.50, 335.50);

        $plans = collect(app(TuitionPlanService::class)->plansFor($this->fees['student']))->keyBy('key');
        $this->assertEqualsWithDelta(335.50, $plans['sem1']['amount'], 0.001);
        $this->assertSame('term', $plans['sem1']['price_source']);

        $items = app(TuitionPlanService::class)->itemsForStudent($this->fees['student'], 'sem1');
        $this->assertCount(1, $items);
        $this->assertEqualsWithDelta(335.50, $items[0]['amount'], 0.001);
    }

    public function test_portal_disables_options_until_admin_sets_the_amounts(): void
    {
        // Nothing priced in /admin/terms yet → the portal renders but the plan cannot be paid.
        $this->actingAs($this->studentUser)
            ->get(route('student.tuition.index'))
            ->assertOk()
            ->assertSee('ថ្លៃសិក្សាមិនទាន់បានកំណត់នៅឡើយទេ')
            ->assertSee('មិនទាន់កំណត់តម្លៃ');

        $this->actingAs($this->studentUser)
            ->postJson(route('student.tuition.checkout'), ['mode' => 'plan', 'plan' => 'sem1', 'method' => 'payway'])
            ->assertStatus(422)
            ->assertJsonPath('errors.plan.0', fn ($message) => str_contains((string) $message, 'មិនទាន់បានកំណត់'));

        // Admin sets SEM1 in /admin/terms → the student now sees $320.00.
        $this->configureTermPrices(320, 300);

        $plans = collect(app(TuitionPlanService::class)->plansFor($this->fees['student']))->keyBy('key');
        $this->assertEqualsWithDelta(320.0, $plans['sem1']['amount'], 0.001);
        $this->actingAs($this->studentUser)
            ->get(route('student.tuition.index'))
            ->assertOk()
            ->assertSee('$320.00');
    }

    public function test_student_portal_renders_and_pays_a_plan_with_qr(): void
    {
        $this->setPlanAmounts();
        $this->fakePayway(300.0);

        $this->actingAs($this->studentUser)
            ->get(route('student.tuition.index'))
            ->assertOk()
            ->assertSee('ឆមាសទី១')
            ->assertSee('ឆមាសទី២')
            ->assertDontSee('ថ្លៃបន្ថែម (Add-ons)')
            ->assertSee('INV-LEGACY-0001')
            ->assertSee('STU-0001');

        $payload = ['mode' => 'plan', 'plan' => 'sem1', 'method' => 'payway'];

        $first = $this->actingAs($this->studentUser)->postJson(route('student.tuition.checkout'), $payload);
        $first->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('invoice.net', 300)
            ->assertJsonPath('transaction.gateway', 'payway');
        $this->assertStringStartsWith('data:image/png;base64,', (string) $first->json('transaction.qr_image'));

        $invoice = Invoice::query()->where('notes', 'self-service')->latest('invoice_id')->firstOrFail();
        $this->assertSame((int) $this->fees['student']->student_id, (int) $invoice->student_id);
        $this->assertEqualsWithDelta(300.0, (float) $invoice->net_amount, 0.001);
        $this->assertTrue($invoice->expires_at->gt(now()->addDays(6)));
        $this->assertSame($invoice->expires_at->toDateString(), $invoice->due_date->toDateString());
        $this->assertCount(1, $invoice->items);

        // Refreshing the QR reuses the same invoice and replaces the pending transaction.
        $second = $this->actingAs($this->studentUser)->postJson(route('student.tuition.checkout'), $payload);
        $second->assertOk();
        $this->assertSame((int) $invoice->invoice_id, (int) $second->json('invoice.id'));
        $this->assertSame(1, Invoice::query()->where('notes', 'self-service')->count());
        $this->assertSame(1, PaymentTransaction::query()->where('status', PaymentTransaction::STATUS_PENDING)->count());

        // Amounts always come from the database, never from the request.
        $tampered = $this->actingAs($this->studentUser)->postJson(route('student.tuition.checkout'), $payload + ['amount' => 1]);
        $tampered->assertOk()->assertJsonPath('ok', true)->assertJsonPath('invoice.net', 300);

        // Gateway confirmation flips the invoice to paid and returns the receipt link.
        $status = $this->actingAs($this->studentUser)->getJson((string) $tampered->json('transaction.status_url'));
        $status->assertOk()->assertJsonPath('paid', true)->assertJsonPath('status', 'paid');
        $this->assertStringContainsString('/student/tuition/receipts/', (string) $status->json('receipt_url'));

        $payment = Payment::query()->firstOrFail();
        $this->assertSame((int) $this->fees['student']->student_id, (int) $payment->student_id);

        $this->actingAs($this->studentUser)
            ->get((string) $status->json('receipt_url'))
            ->assertOk()
            ->assertSee((string) $payment->receipt_number);
    }

    public function test_student_pays_outstanding_invoice_and_cannot_touch_other_students(): void
    {
        $this->fakePayway(500.0);

        $checkout = $this->actingAs($this->studentUser)->postJson(route('student.tuition.checkout'), [
            'mode' => 'outstanding',
            'method' => 'payway',
        ]);
        $checkout->assertOk()->assertJsonPath('ok', true)->assertJsonPath('invoice.net', 500);

        $status = $this->actingAs($this->studentUser)->getJson((string) $checkout->json('transaction.status_url'));
        $status->assertOk()->assertJsonPath('paid', true);

        // The legacy invoice is settled through the source-invoice link.
        $legacy = Invoice::query()->findOrFail($this->fees['legacy_invoice']->invoice_id);
        $this->assertNotNull($legacy->paid_at);

        // Another student cannot read the transaction, the receipt, or pay nothing.
        $other = $this->makeSecondStudent();
        $otherUser = $this->createStudentUser($other, 'student2');
        $payment = Payment::query()->firstOrFail();

        $this->actingAs($otherUser)
            ->getJson(route('student.tuition.transactions.status', ['transaction' => $checkout->json('transaction.id')]))
            ->assertForbidden();
        $this->actingAs($otherUser)
            ->get(route('student.tuition.receipt', ['payment' => $payment->payment_id]))
            ->assertForbidden();
        $this->actingAs($otherUser)
            ->postJson(route('student.tuition.checkout'), ['mode' => 'outstanding', 'method' => 'payway'])
            ->assertStatus(422);

        // Only the Student role can open the portal; an unlinked Student account gets 403.
        $this->actingAs($this->cashier)->get(route('student.tuition.index'))->assertForbidden();

        $unlinked = $this->createStudentUser(new UniversityStudent(['email' => 'nobody@example.test']), 'student9');
        $this->actingAs($unlinked)->get(route('student.tuition.index'))->assertForbidden();
    }

    public function test_due_alerts_send_telegram_reminders_once_per_window(): void
    {
        // Telegram not configured → the command reports and sends nothing.
        config(['tuition.telegram.bot_token' => null]);
        $this->artisan('tuition:due-alerts')->expectsOutputToContain('telegram_not_configured')->assertSuccessful();

        config([
            'tuition.telegram.enabled' => true,
            'tuition.telegram.bot_token' => '123456:TEST-TOKEN',
            'tuition.telegram.bot_username' => 'school_bot',
        ]);

        Http::fake([
            'https://api.telegram.org/bot123456:TEST-TOKEN/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 11]], 200),
        ]);

        TelegramChatLink::query()->create([
            'chat_id' => 555001,
            'student_id' => $this->fees['student']->student_id,
            'linked_at' => now(),
        ]);

        $dueSoon = Invoice::query()->findOrFail($this->fees['legacy_invoice']->invoice_id);
        $dueSoon->update(['due_date' => now()->addDays(2)->toDateString()]);

        $overdue = $this->makeInvoice('INV-LEGACY-OVER', 250.00, now()->subDays(2)->toDateString());
        $later = $this->makeInvoice('INV-LEGACY-LATER', 80.00, now()->addDays(20)->toDateString());
        $paid = $this->makeInvoice('INV-LEGACY-PAID', 90.00, now()->addDay()->toDateString(), true);

        $this->artisan('tuition:due-alerts')->assertSuccessful();

        $messages = TelegramMessage::query()->where('type', TelegramMessage::TYPE_DUE_REMINDER)->get();
        $this->assertCount(2, $messages);
        $this->assertEqualsCanonicalizing(
            [$dueSoon->invoice_id, $overdue->invoice_id],
            $messages->pluck('invoice_id')->map(fn ($id) => (int) $id)->all()
        );
        $this->assertNotNull($dueSoon->fresh()->reminded_at);
        $this->assertNotNull($overdue->fresh()->reminded_at);
        $this->assertNull($later->fresh()->reminded_at);
        $this->assertNull($paid->fresh()->reminded_at);

        $alerts = app(DueAlertService::class);
        $text = $alerts->message($dueSoon->fresh());
        $this->assertStringContainsString('INV-LEGACY-0001', $text);
        $this->assertStringContainsString('សល់ 2 ថ្ងៃ', $text);
        $this->assertStringContainsString('signature=', $text);
        $this->assertStringContainsString('student/tuition', $text);
        $this->assertStringContainsString('ហួសកំណត់ 2 ថ្ងៃ', $alerts->message($overdue->fresh()));

        // Second run inside the repeat window sends nothing new.
        $this->artisan('tuition:due-alerts')->assertSuccessful();
        $this->assertSame(2, TelegramMessage::query()->where('type', TelegramMessage::TYPE_DUE_REMINDER)->count());

        // --force re-sends.
        $this->artisan('tuition:due-alerts --force')->assertSuccessful();
        $this->assertSame(4, TelegramMessage::query()->where('type', TelegramMessage::TYPE_DUE_REMINDER)->count());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'alert.due_reminder_sent')->exists());
    }

    public function test_payment_settings_no_longer_sets_fee_amounts_and_term_settings_drive_prices(): void
    {
        $admin = $this->admin();

        // The old «ទឹកប្រាក់ត្រូវបង់» panel and its endpoint are gone from /tuition/settings.
        $this->actingAs($admin)
            ->get(route('tuition.settings.index'))
            ->assertOk()
            ->assertDontSee('ទឹកប្រាក់ត្រូវបង់')
            ->assertDontSee('ថ្លៃបន្ថែម');

        $this->assertFalse(Route::has('tuition.settings.fee-plans'));

        // The amounts students pay are set in «តម្លៃតាមជំនាញ / ថ្នាក់ (USD)» on /admin/terms.
        $this->configureTermPrices(350, 300, 600, 250);

        $this->actingAs($admin)
            ->get(route('admin.terms.index'))
            ->assertOk()
            ->assertSee('តម្លៃតាមជំនាញ / ថ្នាក់ (USD)');

        $plans = collect(app(TuitionPlanService::class)->plansFor($this->fees['student']))->keyBy('key');

        // Class price wins over the default price and is shared with the student portal.
        $this->assertEqualsWithDelta(250.0, $plans['sem1']['amount'], 0.001);
        $this->assertSame('term', $plans['sem1']['price_source']);
        $this->assertEqualsWithDelta(600.0, $plans['year']['amount'], 0.001);

        $this->actingAs($this->studentUser)
            ->get(route('student.tuition.index'))
            ->assertOk()
            ->assertSee('$250.00');
    }
}



