<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\TelegramChatLink;
use App\Models\TelegramMessage;
use App\Services\Tuition\ReportService;
use App\Services\Tuition\TelegramLinkService;
use App\Services\Tuition\TuitionPlanService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

class TuitionNotificationAndReportTest extends TestCase
{
    use BuildsTuitionSchema;

    private const TELEGRAM_TOKEN = '123456:TEST-TOKEN';

    private const WEBHOOK_SECRET = 'hook-secret-123';

    private $cashier;

    private $admin;

    private array $fees;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildTuitionSchema();
        $this->cashier = $this->createCashierUser();
        $this->fees = $this->createStudentWithFees();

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
            'tuition.telegram.enabled' => true,
            'tuition.telegram.bot_token' => self::TELEGRAM_TOKEN,
            'tuition.telegram.bot_username' => 'school_bot',
            'tuition.telegram.webhook_secret' => self::WEBHOOK_SECRET,
            'tuition.receipt.disk_path' => 'testing/receipts',
        ]);
    }

    private function fakeTelegram(): void
    {
        $base = 'https://api.telegram.org/bot'.self::TELEGRAM_TOKEN;

        Http::fake([
            $base.'/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 11]], 200),
            $base.'/sendPhoto' => Http::response(['ok' => true, 'result' => ['message_id' => 12]], 200),
            $base.'/sendDocument' => Http::response(['ok' => true, 'result' => ['message_id' => 13]], 200),
            'https://sit-api-bakong.nbc.gov.kh/v1/check_transaction_by_md5' => Http::response([
                'responseCode' => 1,
                'responseMessage' => 'Transaction not found',
                'errorCode' => 5,
                'data' => null,
            ], 200),
        ]);
    }

    private function checkoutPayload(string $method): array
    {
        return [
            'student_id' => $this->fees['student']->student_id,
            'items' => [
                ['fee_type_id' => $this->fees['tuition']->fee_type_id, 'source_invoice_id' => $this->fees['legacy_invoice']->invoice_id],
                ['fee_type_id' => $this->fees['library']->fee_type_id, 'amount' => 10],
            ],
            'discount' => 0,
            'currency' => 'USD',
            'method' => $method,
        ];
    }

    private function admin()
    {
        return $this->admin ??= $this->createAdminUser();
    }

    /**
     * Admin sets «តម្លៃតាមជំនាញ / ថ្នាក់ (USD)» in /admin/terms for the current year.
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
            // Only Semester 1 is overridden by the class; Semester 2 and the
            // full year fall back to the default ("all") prices.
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

    public function test_pos_screen_renders_for_cashier(): void
    {
        $this->actingAs($this->cashier)
            ->get(route('tuition.pos'))
            ->assertOk()
            ->assertSee('Tuition Cashier')
            ->assertSee('ស្វែងរកនិស្សិត');
    }

    public function test_student_search_and_fee_endpoints(): void
    {
        $search = $this->actingAs($this->cashier)->getJson(route('tuition.students.search', ['q' => 'Sokha']));
        $search->assertOk()->assertJsonPath('students.0.code', 'STU-0001');
        $this->assertStringContainsString('A1', $search->json('students.0.classes'));

        $fees = $this->actingAs($this->cashier)->getJson(route('tuition.students.fees', ['student' => $this->fees['student']->student_id]));
        $fees->assertOk()
            ->assertJsonPath('unpaid_invoices.0.invoice_number', 'INV-LEGACY-0001')
            ->assertJsonPath('unpaid_invoices.0.balance', 500)
            ->assertJsonPath('telegram.linked', false);

        // The POS sells ONLY the three semester tuition plans — legacy fee
        // types (Tuition / Library / Examination / …) are not listed.
        $codes = array_column($fees->json('fee_types'), 'code');
        $this->assertEqualsCanonicalizing(['SEM1', 'SEM2', 'YEAR'], $codes);
    }

    public function test_pos_fee_endpoint_uses_the_same_term_prices_as_the_student_portal(): void
    {
        $this->configureTermPrices(350, 300, 600, 250);

        $fees = $this->actingAs($this->cashier)
            ->getJson(route('tuition.students.fees', ['student' => $this->fees['student']->student_id]))
            ->assertOk();

        $byCode = collect($fees->json('fee_types'))->keyBy('code');

        $this->assertEqualsCanonicalizing(['SEM1', 'SEM2', 'YEAR'], $byCode->keys()->all());

        // Class price (250) wins — the cashier sees exactly what the student sees.
        $this->assertEqualsWithDelta(250.0, (float) $byCode['SEM1']['default_amount'], 0.001);
        $this->assertEqualsWithDelta(300.0, (float) $byCode['SEM2']['default_amount'], 0.001);
        $this->assertEqualsWithDelta(600.0, (float) $byCode['YEAR']['default_amount'], 0.001);
        $this->assertSame('term', $byCode['SEM1']['price_source']);
        $this->assertSame('sem1', $byCode['SEM1']['period']);

        $plans = collect(app(TuitionPlanService::class)->plansFor($this->fees['student']))->keyBy('key');
        foreach (['sem1' => 'SEM1', 'sem2' => 'SEM2', 'year' => 'YEAR'] as $key => $code) {
            $this->assertEqualsWithDelta(
                (float) $plans[$key]['amount'],
                (float) $byCode[$code]['default_amount'],
                0.001,
                $code.' must match the student portal price'
            );
        }
    }

    public function test_pos_checkout_without_an_explicit_amount_uses_the_term_price(): void
    {
        config(['tuition.telegram.enabled' => false]);
        $this->configureTermPrices(350, 300, 600, 250);

        $sem1 = FeeType::query()->where('fee_type_code', 'SEM1')->firstOrFail();

        $checkout = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), [
            'student_id' => $this->fees['student']->student_id,
            'items' => [['fee_type_id' => $sem1->fee_type_id]],
            'discount' => 0,
            'currency' => 'USD',
            'method' => 'cash',
        ]);

        $checkout->assertOk()->assertJsonPath('ok', true)->assertJsonPath('paid', true);
        $this->assertEqualsWithDelta(250.0, (float) $checkout->json('invoice.net'), 0.001);

        $invoice = Invoice::query()->latest('invoice_id')->firstOrFail();
        $this->assertEqualsWithDelta(250.0, (float) $invoice->items()->first()->amount, 0.001);
    }

    public function test_telegram_deep_link_webhook_and_qr_send(): void
    {
        $this->fakeTelegram();

        $link = app(TelegramLinkService::class)->deepLinkForStudent($this->fees['student'], $this->cashier->user_id);
        $this->assertStringStartsWith('https://t.me/school_bot?start=', (string) $link['url']);

        // Wrong secret → forbidden
        $this->postJson(route('telegram.webhook', ['secret' => 'wrong-secret']), [])->assertStatus(403);

        // Correct secret + /start <code>
        $update = [
            'update_id' => 1001,
            'message' => [
                'message_id' => 5,
                'chat' => ['id' => 555001, 'type' => 'private'],
                'from' => ['id' => 555001, 'first_name' => 'Parent', 'username' => 'parent_kh'],
                'text' => '/start '.$link['code'],
            ],
        ];

        $this->postJson(route('telegram.webhook', ['secret' => self::WEBHOOK_SECRET]), $update)->assertOk();

        $chat = TelegramChatLink::query()->where('chat_id', 555001)->firstOrFail();
        $this->assertSame($this->fees['student']->student_id, (int) $chat->student_id);
        $this->assertSame('Parent', $chat->display_name);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/sendMessage'));

        // Same code cannot be used twice
        $this->postJson(route('telegram.webhook', ['secret' => self::WEBHOOK_SECRET]), $update)->assertOk();
        $this->assertSame(1, TelegramChatLink::query()->count());

        // Cashier creates a Bakong QR and sends it to the linked chat
        $checkout = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload('bakong'));
        $checkout->assertOk()->assertJsonPath('transaction.telegram_linked', true);

        $send = $this->actingAs($this->cashier)->postJson($checkout->json('transaction.send_telegram_url'));
        $send->assertOk()->assertJsonPath('ok', true)->assertJsonPath('result.sent', 1);

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/sendPhoto'));
        $message = TelegramMessage::query()->where('type', TelegramMessage::TYPE_QR_PHOTO)->firstOrFail();
        $this->assertSame('sent', $message->status);
        $this->assertSame(555001, (int) $message->chat_id);
        $this->assertTrue(DB::table('audit_logs')->where('action', 'telegram.qr_sent')->exists());
    }

    public function test_pdf_receipt_is_sent_to_telegram_after_gateway_confirms_payment(): void
    {
        $base = 'https://api.telegram.org/bot'.self::TELEGRAM_TOKEN;

        Http::fake([
            $base.'/sendDocument' => Http::response(['ok' => true, 'result' => ['message_id' => 77]], 200),
            'https://sit-api-bakong.nbc.gov.kh/v1/check_transaction_by_md5' => Http::response([
                'responseCode' => 0,
                'responseMessage' => 'Success',
                'errorCode' => null,
                'data' => [
                    'hash' => str_repeat('b', 64),
                    'fromAccountId' => 'payer@abaa',
                    'toAccountId' => 'school@abaa',
                    'currency' => 'USD',
                    'amount' => 510.0,
                    'apv' => 'APV-9',
                ],
            ], 200),
        ]);

        TelegramChatLink::query()->create([
            'chat_id' => 777001,
            'student_id' => $this->fees['student']->student_id,
            'display_name' => 'Parent One',
            'linked_at' => now(),
        ]);

        $checkout = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload('bakong'));
        $checkout->assertOk();

        $paid = $this->actingAs($this->cashier)->getJson($checkout->json('transaction.status_url'))->assertOk();
        $paid->assertJsonPath('paid', true);
        $this->assertNotNull($paid->json('payment.telegram_sent_at'));

        $payment = Payment::query()->firstOrFail();
        $this->assertNotNull($payment->receipt_sent_at);
        $this->assertFileExists(storage_path('app/private/'.$payment->receipt_pdf_path));

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/sendDocument'));
        $message = TelegramMessage::query()->where('type', TelegramMessage::TYPE_RECEIPT_PDF)->firstOrFail();
        $this->assertSame('sent', $message->status);
        $this->assertSame(77, (int) $message->telegram_message_id);

        // A second poll must not resend the receipt.
        $this->actingAs($this->cashier)->getJson($checkout->json('transaction.status_url'))->assertOk()->assertJsonPath('paid', true);
        $this->assertSame(1, TelegramMessage::query()->where('type', TelegramMessage::TYPE_RECEIPT_PDF)->count());
    }

    public function test_reports_show_income_by_method_and_export_excel(): void
    {
        $this->actingAs($this->cashier)
            ->postJson(route('tuition.checkout'), $this->checkoutPayload('cash'))
            ->assertOk()
            ->assertJsonPath('paid', true);

        $admin = $this->createAdminUser();

        $this->actingAs($admin)->get(route('tuition.reports'))
            ->assertOk()
            ->assertSee('Tuition Reports')
            ->assertSee('Cash');

        $export = $this->actingAs($admin)->get(route('tuition.reports.export', [
            'type' => 'income',
            'from' => now()->toDateString(),
            'to' => now()->toDateString(),
        ]));
        $export->assertOk();
        $this->assertStringContainsString('attachment', (string) $export->headers->get('content-disposition'));

        $this->actingAs($admin)->get(route('tuition.reports.export', ['type' => 'unpaid']))->assertOk();
        $this->assertTrue(DB::table('audit_logs')->where('action', 'report.exported')->exists());

        $reports = app(ReportService::class);
        $report = $reports->incomeReport(now()->startOfDay(), now());

        $this->assertEqualsWithDelta(510.0, $report['totals']['USD'], 0.001);
        $this->assertSame(1, $report['by_method']['Cash']['USD']['count']);
        $this->assertCount(0, $reports->unpaidStudents());
    }

    public function test_invoice_list_and_telegram_admin_pages_render(): void
    {
        $this->actingAs($this->cashier)
            ->postJson(route('tuition.checkout'), $this->checkoutPayload('cash'))
            ->assertOk();

        $this->actingAs($this->cashier)->get(route('tuition.invoices.index'))
            ->assertOk()
            ->assertSee('Tuition Invoices')
            ->assertSee('INV-LEGACY-0001');

        $admin = $this->createAdminUser();
        $this->actingAs($admin)->get(route('tuition.telegram.index'))
            ->assertOk()
            ->assertSee('Telegram Bot')
            ->assertSee('@school_bot');
    }

    public function test_public_pay_page_requires_a_signed_url_and_shows_the_qr(): void
    {
        $this->fakeTelegram();

        $checkout = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload('bakong'));
        $checkout->assertOk();
        $invoiceId = $checkout->json('invoice.id');

        // Unsigned URL is rejected
        $this->get(route('tuition.pay', ['invoice' => $invoiceId]))->assertStatus(403);

        // Signed URL renders the QR + countdown and a signed status endpoint
        $payUrl = $checkout->json('pay_url');
        $this->get($payUrl)
            ->assertOk()
            ->assertSee('Tuition Payment')
            ->assertSee($checkout->json('invoice.number'))
            ->assertSee('data:image/png;base64,', false);

        $statusUrl = URL::temporarySignedRoute('tuition.pay.status', now()->addHour(), ['invoice' => $invoiceId]);
        $this->getJson($statusUrl)->assertOk()->assertJsonPath('status', 'pending')->assertJsonPath('paid', false);

        // The signed status URL without a signature is rejected too
        $this->getJson(route('tuition.pay.status', ['invoice' => $invoiceId]))->assertStatus(403);
    }
}
