<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

/**
 * KHQRPay (ABA Pay KHQRcc) provider — https://anajakpay.com/api
 */
class TuitionKhqrpayTest extends TestCase
{
    use BuildsTuitionSchema;

    private const PROFILE_ID = 'PROFILE123';

    private const SECRET = 'khqr-secret-key';

    private const QR_URL = 'https://anajakpay.com/api/'.self::PROFILE_ID.'/payment-gateway/v1/payments/qr-api-khqrcc';

    private const CHECK_URL = 'https://anajakpay.com/api/'.self::PROFILE_ID.'/payment-gateway/v1/payments/check-transv2-khqrcc';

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
            'tuition.bakong.token' => null,
            'tuition.bakong.email' => null,
            'tuition.bakong.account_id' => null,
            'tuition.payway.enabled' => true,
            'tuition.payway.provider' => 'khqrpay',
            'tuition.payway.khqrpay.base_url' => null,
            'tuition.payway.khqrpay.profile_id' => self::PROFILE_ID,
            'tuition.payway.khqrpay.secret_key' => self::SECRET,
            'tuition.payway.timeout' => 20,
            'tuition.telegram.enabled' => false,
            'tuition.receipt.disk_path' => 'testing/receipts',
        ]);
    }

    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'student_id' => $this->fees['student']->student_id,
            'items' => [['fee_type_id' => $this->fees['library']->fee_type_id, 'amount' => 10]],
            'discount' => 0,
            'currency' => 'USD',
            'method' => 'payway',
        ], $overrides);
    }

    private function qrResponse(array $data = []): array
    {
        return [
            'responseCode' => 0,
            'responseMessage' => 'Success',
            'data' => array_merge([
                'transaction_id' => 'TU-ANY',
                'amount' => '10.00',
                'qr' => '00020101021230620014abaakhppxxx@abaa5303840540510.005802KH6304ABCD',
                'qr_url' => 'https://anajakpay.com/api/khqrcc/qr/TU-ANY',
                'md5' => 'a1b2c3d4e5f6',
            ], $data),
        ];
    }

    private function fakeKhqrpay(array ...$checkResponses): void
    {
        $sequence = Http::sequence();
        foreach ($checkResponses as $response) {
            $sequence->push($response, 200);
        }
        $sequence->whenEmpty(Http::response(end($checkResponses), 200));

        Http::fake([
            self::QR_URL => Http::response($this->qrResponse(), 200),
            self::CHECK_URL => $sequence,
        ]);
    }

    public function test_khqrpay_qr_api_is_signed_and_pending_then_success_marks_invoice_paid(): void
    {
        $this->fakeKhqrpay(
            ['responseCode' => 0, 'data' => ['status' => 'pending']],
            ['responseCode' => 0, 'data' => ['status' => 'success', 'amount' => '10.00']]
        );

        $checkout = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload());

        $checkout->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('paid', false)
            ->assertJsonPath('transaction.gateway', 'payway');

        $tx = $checkout->json('transaction');
        $tranId = $tx['tran_id'];
        $this->assertLessThanOrEqual(20, strlen($tranId));
        $this->assertStringStartsWith('000201', $tx['qr_text']);
        $this->assertNull($tx['deep_link']);

        // QR API call: hash = sha1(secret + id + amount + success_url + remark)
        Http::assertSent(function ($request) use ($tranId) {
            if (! str_ends_with($request->url(), '/payments/qr-api-khqrcc')) {
                return false;
            }

            $d = $request->data();
            $expected = sha1(self::SECRET.$tranId.'10.00'.$d['success_url'].$d['remark']);

            return ($d['transaction_id'] ?? null) === $tranId
                && ($d['amount'] ?? null) === '10.00'
                && str_ends_with((string) $d['success_url'], '/tuition/webhooks/khqrpay')
                && trim((string) ($d['remark'] ?? '')) !== ''
                && hash_equals($expected, (string) $d['hash']);
        });

        // 1st poll: pending
        $this->actingAs($this->cashier)->getJson($tx['status_url'])
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('paid', false);

        $this->assertSame(0, Payment::query()->count());

        // 2nd poll: success → PAID
        $paid = $this->actingAs($this->cashier)->getJson($tx['status_url'])->assertOk();
        $paid->assertJsonPath('status', 'paid')->assertJsonPath('paid', true);

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('10.00', $payment->paid_amount);
        $this->assertSame(3, (int) $payment->payment_method_id); // ABA PayWay
        $this->assertSame(1, (int) $payment->money_type_id);     // USD
        $this->assertSame(3, (int) $payment->invoice->status_id);

        // check-transv2-khqrcc: hash = sha1(secret + transaction_id)
        Http::assertSent(function ($request) use ($tranId) {
            if (! str_ends_with($request->url(), '/payments/check-transv2-khqrcc')) {
                return false;
            }

            $d = $request->data();

            return ($d['transaction_id'] ?? null) === $tranId
                && hash_equals(sha1(self::SECRET.$tranId), (string) ($d['hash'] ?? ''));
        });
    }

    public function test_khqrpay_rejects_khr_before_an_invoice_is_created(): void
    {
        $this->fakeKhqrpay(['responseCode' => 0, 'data' => ['status' => 'pending']]);

        $response = $this->actingAs($this->cashier)->postJson(
            route('tuition.checkout'),
            $this->checkoutPayload(['currency' => 'KHR'])
        );

        $response->assertStatus(422)->assertJsonPath('ok', false);
        $this->assertStringContainsString('USD only', (string) $response->json('message'));

        $this->assertSame(1, Invoice::query()->count()); // only the legacy fee invoice
        $this->assertSame(0, PaymentTransaction::query()->count());
        Http::assertNothingSent();
    }

    public function test_khqrpay_success_url_and_pushback_confirm_the_payment(): void
    {
        $this->fakeKhqrpay(['responseCode' => 0, 'data' => ['status' => 'success', 'amount' => '10.00']]);

        $checkout = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload());
        $checkout->assertOk();

        $tranId = $checkout->json('transaction.tran_id');

        // Customer is redirected back to success_url with transaction_id → verified & paid.
        $this->get(route('tuition.webhooks.khqrpay', ['transaction_id' => $tranId]))
            ->assertOk()
            ->assertSee('បានទទួលការបង់ប្រាក់រួចរាល់');

        $this->assertSame(1, Payment::query()->count());
        $this->assertSame('paid', PaymentTransaction::query()->firstOrFail()->status);

        // Server-to-server pushback for the same transaction is idempotent.
        $this->postJson(route('tuition.webhooks.khqrpay'), ['transaction_id' => $tranId, 'status' => 'success'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('received', true);
        $this->assertSame(1, Payment::query()->count());

        // A redirect without transaction_id still renders the generic status page.
        $this->get(route('tuition.webhooks.khqrpay', ['success_time' => '2026-12-27 12:00:00', 'success_amount' => '10.00']))
            ->assertOk()
            ->assertSee('កំពុងផ្ទៀងផ្ទាត់ការបង់ប្រាក់');
    }

    public function test_khqrpay_amount_mismatch_is_not_marked_paid(): void
    {
        $this->fakeKhqrpay(['responseCode' => 0, 'data' => ['status' => 'success', 'amount' => '9.00']]);

        $checkout = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), $this->checkoutPayload());
        $checkout->assertOk();

        $this->actingAs($this->cashier)->getJson($checkout->json('transaction.status_url'))
            ->assertOk()
            ->assertJsonPath('status', 'failed')
            ->assertJsonPath('paid', false)
            ->assertJsonPath('reason', 'amount_currency_mismatch');

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame('failed', PaymentTransaction::query()->firstOrFail()->status);
    }
}
