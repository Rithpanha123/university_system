<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

class TuitionPaymentFlowTest extends TestCase
{
    use BuildsTuitionSchema;

    private $cashier;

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
            'tuition.payway.enabled' => true,
            'tuition.payway.provider' => 'abapayway',
            'tuition.payway.environment' => 'sandbox',
            'tuition.payway.base_url' => null,
            'tuition.payway.merchant_id' => 'ec000000',
            'tuition.payway.api_key' => 'test-secret-key',
            'tuition.telegram.enabled' => false,
            'tuition.receipt.disk_path' => 'testing/receipts',
        ]);
    }

    private function checkoutPayload(string $method, array $overrides = []): array
    {
        return array_merge([
            'student_id' => $this->fees['student']->student_id,
            'items' => [
                ['fee_type_id' => $this->fees['tuition']->fee_type_id, 'source_invoice_id' => $this->fees['legacy_invoice']->invoice_id],
                ['fee_type_id' => $this->fees['library']->fee_type_id, 'amount' => 10],
            ],
            'discount' => 0,
            'currency' => 'USD',
            'method' => $method,
        ], $overrides);
    }

    private function bakongPaidResponse(float $amount, string $currency): array
    {
        return [
            'responseCode' => 0,
            'responseMessage' => 'Success',
            'errorCode' => null,
            'data' => [
                'hash' => str_repeat('a', 64),
                'fromAccountId' => 'payer@abaa',
                'toAccountId' => 'school@abaa',
                'currency' => $currency,
                'amount' => $amount,
                'description' => 'Tuition payment',
                'apv' => 'APV-1',
                'time' => now()->toIso8601String(),
            ],
        ];
    }

    private function bakongPendingResponse(): array
    {
        return ['responseCode' => 1, 'responseMessage' => 'Transaction not found', 'errorCode' => 5, 'data' => null];
    }

    private function fakeBakongCheck(array ...$responses): void
    {
        $sequence = Http::sequence();
        foreach ($responses as $response) {
            $sequence->push($response, 200);
        }
        $sequence->whenEmpty(Http::response(end($responses), 200));

        Http::fake([
            'https://sit-api-bakong.nbc.gov.kh/v1/check_transaction_by_md5' => $sequence,
        ]);
    }

    public function test_bakong_khqr_is_marked_paid_only_after_gateway_confirmation(): void
    {
        $this->fakeBakongCheck($this->bakongPendingResponse(), $this->bakongPaidResponse(510.0, 'USD'));

        $response = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload('bakong'));

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('paid', false)
            ->assertJsonPath('transaction.gateway', 'bakong')
            ->assertJsonPath('invoice.net', 510)
            ->assertJsonPath('invoice.currency', 'USD');

        $data = $response->json();
        $this->assertStringStartsWith('000201', $data['transaction']['qr_text']);
        $this->assertStringStartsWith('data:image/png;base64,', $data['transaction']['qr_image']);
        $this->assertNotNull($data['transaction']['md5']);
        $this->assertStringContainsString('t.me/share/url', $data['share_url']);
        $this->assertStringContainsString('signature=', $data['pay_url']);

        $statusUrl = $data['transaction']['status_url'];
        $transactionId = $data['transaction']['id'];

        // First poll: the gateway has not seen a payment yet.
        $this->actingAs($this->cashier)->getJson($statusUrl)
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('paid', false);

        $this->assertSame(0, Payment::query()->count());

        // Second poll: gateway confirms 510.00 USD.
        $paid = $this->actingAs($this->cashier)->getJson($statusUrl)->assertOk();
        $paid->assertJsonPath('status', 'paid')->assertJsonPath('paid', true);

        $receiptNumber = $paid->json('payment.receipt_number');
        $this->assertMatchesRegularExpression('/^RCPT-\d{8}-\d{4}$/', $receiptNumber);

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('510.00', $payment->paid_amount);
        $this->assertSame($transactionId, $payment->transaction_id);
        $this->assertSame(2, (int) $payment->payment_method_id); // Bakong KHQR
        $this->assertSame(str_repeat('a', 64), $payment->bank_transaction_ref);
        $this->assertSame(3, (int) $payment->invoice->status_id);
        $this->assertSame(3, (int) $this->fees['legacy_invoice']->fresh()->status_id);
        $this->assertSame('paid', PaymentTransaction::query()->findOrFail($transactionId)->status);
        $this->assertTrue(DB::table('audit_logs')->where('action', 'payment.paid')->exists());

        // Third poll: idempotent — still exactly one payment.
        $this->actingAs($this->cashier)->getJson($statusUrl)->assertOk()->assertJsonPath('paid', true);
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_amount_mismatch_from_gateway_is_never_marked_paid(): void
    {
        $this->fakeBakongCheck($this->bakongPaidResponse(1.00, 'USD'));

        $checkout = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload('bakong'));
        $checkout->assertOk();

        $status = $this->actingAs($this->cashier)->getJson($checkout->json('transaction.status_url'))->assertOk();

        $status->assertJsonPath('status', 'failed')
            ->assertJsonPath('paid', false)
            ->assertJsonPath('reason', 'amount_currency_mismatch');

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame('failed', PaymentTransaction::query()->firstOrFail()->status);
        $this->assertTrue(DB::table('audit_logs')->where('action', 'transaction.mismatch')->exists());
        $this->assertSame(1, (int) $this->fees['legacy_invoice']->fresh()->status_id);
    }

    public function test_currency_mismatch_from_gateway_is_rejected(): void
    {
        $this->fakeBakongCheck($this->bakongPaidResponse(510.0, 'KHR'));

        $checkout = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload('bakong'));
        $checkout->assertOk();

        $this->actingAs($this->cashier)->getJson($checkout->json('transaction.status_url'))
            ->assertOk()
            ->assertJsonPath('status', 'failed')
            ->assertJsonPath('reason', 'amount_currency_mismatch');

        $this->assertSame(0, Payment::query()->count());
    }

    public function test_payway_generate_qr_signs_official_hash_and_confirms_with_check_transaction(): void
    {
        Http::fake([
            'https://checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/generate-qr' => Http::response([
                'qrString' => '00020101021230510016abaakhppxxx@abaa01151250212145328460208ABA Bank52048249530384054040.015802KH6304ABCD',
                'qrImage' => 'data:image/png;base64,iVBORw0KGgo=',
                'abapay_deeplink' => 'abamobilebank://ababank.com?type=payway&qrcode=000201',
                'amount' => 510.0,
                'currency' => 'USD',
                'status' => ['code' => '00', 'message' => 'Success!', 'trace_id' => 'trace-1'],
            ], 200),
            'https://checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/check-transaction-2' => Http::response([
                'status' => ['code' => '00', 'message' => 'Success!'],
                'data' => [
                    'payment_status' => 'APPROVED',
                    'payment_amount' => 510.0,
                    'payment_currency' => 'USD',
                    'original_amount' => 510.0,
                    'original_currency' => 'USD',
                    'total_amount' => 510.0,
                    'apv' => 'APV777',
                ],
            ], 200),
        ]);

        $checkout = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload('payway'));
        $checkout->assertOk()->assertJsonPath('ok', true)->assertJsonPath('paid', false);

        $tx = $checkout->json('transaction');
        $this->assertSame('payway', $tx['gateway']);
        $this->assertLessThanOrEqual(20, strlen($tx['tran_id']));
        $this->assertStringStartsWith('TU', $tx['tran_id']);
        $this->assertNotNull($tx['deep_link']);

        Http::assertSent(function ($request) {
            if (! str_ends_with($request->url(), '/payments/generate-qr')) {
                return false;
            }

            $d = $request->data();

            if (($d['payment_option'] ?? null) !== 'abapay_khqr' || ($d['merchant_id'] ?? null) !== 'ec000000') {
                return false;
            }

            $fields = $d['req_time'].$d['merchant_id'].$d['tran_id'].$d['amount']
                .($d['items'] ?? '').($d['first_name'] ?? '').($d['last_name'] ?? '').($d['email'] ?? '').($d['phone'] ?? '')
                .($d['purchase_type'] ?? '').$d['payment_option'].($d['callback_url'] ?? '')
                .($d['return_deeplink'] ?? '').$d['currency'].($d['custom_fields'] ?? '').($d['return_params'] ?? '')
                .($d['payout'] ?? '').(string) $d['lifetime'].$d['qr_image_template'];

            $expected = base64_encode(hash_hmac('sha512', $fields, 'test-secret-key', true));

            return hash_equals($expected, (string) ($d['hash'] ?? ''));
        });

        $status = $this->actingAs($this->cashier)->getJson($tx['status_url'])->assertOk();
        $status->assertJsonPath('status', 'paid')->assertJsonPath('paid', true);

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(3, (int) $payment->payment_method_id); // ABA PayWay
        $this->assertSame('APV777', $payment->bank_transaction_ref);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/payments/check-transaction-2')
            && ($request->data()['tran_id'] ?? null) === $tx['tran_id']);
    }

    public function test_cash_payment_is_recorded_immediately_and_blocks_double_charging(): void
    {
        $response = $this->actingAs($this->cashier)->postJson(
            route('tuition.checkout'),
            $this->checkoutPayload('cash', ['cash_reference' => 'CASH-REF-1'])
        );

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('paid', true)
            ->assertJsonPath('payment.paid_amount', 510)
            ->assertJsonPath('payment.currency', 'USD');

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(1, (int) $payment->payment_method_id); // Cash
        $this->assertSame('CASH-REF-1', $payment->bank_transaction_ref);
        $this->assertNotNull($payment->receipt_pdf_path);
        $this->assertFileExists(storage_path('app/private/'.$payment->receipt_pdf_path));
        $this->assertSame(3, (int) $this->fees['legacy_invoice']->fresh()->status_id);
        $this->assertSame(3, (int) $payment->invoice->status_id);

        // The settled legacy invoice can no longer be charged again.
        $second = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload('cash'));
        $second->assertStatus(422);
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_khr_invoice_converts_usd_fees_and_keeps_whole_riel(): void
    {
        $this->fakeBakongCheck($this->bakongPaidResponse(2040000.0, 'KHR'));

        $checkout = $this->actingAs($this->cashier)->postJson(
            route('tuition.checkout'),
            $this->checkoutPayload('bakong', ['currency' => 'KHR'])
        );

        $checkout->assertOk()
            ->assertJsonPath('invoice.currency', 'KHR')
            ->assertJsonPath('invoice.net', 2040000);

        $qr = $checkout->json('transaction.qr_text');
        $this->assertStringContainsString('5303116', $qr);       // KHR
        $this->assertStringContainsString('54072040000', $qr);   // 2040000 riel

        $this->actingAs($this->cashier)->getJson($checkout->json('transaction.status_url'))
            ->assertOk()
            ->assertJsonPath('paid', true);

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(2, (int) $payment->money_type_id); // KHR
        $this->assertSame('2040000.00', $payment->paid_amount);
    }

    public function test_unconfigured_qr_gateways_stay_selectable_and_fail_before_creating_an_invoice(): void
    {
        config([
            'tuition.bakong.account_id' => null,
            'tuition.bakong.token' => null,
            'tuition.bakong.email' => null,
            'tuition.payway.merchant_id' => null,
            'tuition.payway.api_key' => null,
        ]);

        $page = $this->actingAs($this->cashier)->get(route('tuition.pos'));
        $page->assertOk()
            ->assertSee('SETUP NEEDED')
            ->assertSee('data-configured="0"', false)
            ->assertSee('BAKONG_ACCOUNT_ID');

        $bakong = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload('bakong'));
        $bakong->assertStatus(422)->assertJsonPath('ok', false);
        $this->assertStringContainsString('BAKONG_ACCOUNT_ID', (string) $bakong->json('message'));

        $payway = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload('payway'));
        $payway->assertStatus(422)->assertJsonPath('ok', false);
        $this->assertStringContainsString('PAYWAY_MERCHANT_ID', (string) $payway->json('message'));

        // Failed attempts must not leave an orphan pending invoice or transaction.
        $this->assertSame(1, Invoice::query()->count());
        $this->assertSame(0, PaymentTransaction::query()->count());
    }
}
