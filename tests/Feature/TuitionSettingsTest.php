<?php

namespace Tests\Feature;

use App\Models\BakongToken;
use App\Models\PaymentSetting;
use App\Models\TelegramMessage;
use App\Services\Bakong\BakongClient;
use App\Services\Payway\PaywayClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

class TuitionSettingsTest extends TestCase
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
            'tuition.payway.enabled' => true,
            'tuition.payway.provider' => 'khqrpay',
            'tuition.payway.khqrpay.base_url' => null,
            'tuition.payway.khqrpay.profile_id' => null,
            'tuition.payway.khqrpay.secret_key' => null,
            'tuition.payway.environment' => 'sandbox',
            'tuition.payway.base_url' => null,
            'tuition.payway.merchant_id' => null,
            'tuition.payway.api_key' => null,
            'tuition.telegram.enabled' => true,
            'tuition.telegram.bot_token' => null,
            'tuition.telegram.bot_username' => null,
            'tuition.telegram.webhook_secret' => null,
            'tuition.telegram.cashier_chat_id' => null,
            'tuition.telegram.admin_chat_id' => null,
            'tuition.receipt.disk_path' => 'testing/receipts',
        ]);
    }

    private function settingsPayload(array $overrides = []): array
    {
        return [
            'settings' => array_merge([
                'bakong__environment' => 'sit',
                'bakong__account_id' => 'school@abaa',
                'bakong__email' => 'admin@example.test',
                'bakong__merchant_name' => 'Bour Kry University',
                'bakong__merchant_city' => 'Phnom Penh',
                'bakong__merchant_category_code' => '8211',
                'payway__provider' => 'khqrpay',
                'payway__khqrpay__profile_id' => 'PROFILE123',
                'payway__khqrpay__secret_key' => 'super-secret-khqrpay-key',
                'payway__environment' => 'sandbox',
                'payway__merchant_id' => 'ec000000',
                'payway__api_key' => 'official-payway-key',
                'telegram__bot_token' => '123:TEST-TOKEN',
                'telegram__bot_username' => 'school_bot',
                'telegram__webhook_secret' => 'hook-secret-xyz',
                'telegram__cashier_chat_id' => '-100111',
                'telegram__admin_chat_id' => '-100222',
            ], $overrides),
        ];
    }

    public function test_cashier_cannot_open_or_update_payment_settings(): void
    {
        $this->actingAs($this->cashier)->get(route('tuition.settings.index'))->assertStatus(403);
        $this->actingAs($this->cashier)->put(route('tuition.settings.update'), $this->settingsPayload())->assertStatus(403);

        $this->assertSame(0, PaymentSetting::query()->count());
    }

    public function test_admin_can_save_settings_secrets_are_encrypted_and_never_echoed(): void
    {
        $this->actingAs($this->admin)
            ->put(route('tuition.settings.update'), $this->settingsPayload())
            ->assertRedirect(route('tuition.settings.index'))
            ->assertSessionHas('success');

        // Stored encrypted at rest…
        $raw = DB::table('payment_settings')->where('setting_key', 'payway.khqrpay.secret_key')->value('setting_value');
        $this->assertNotSame('super-secret-khqrpay-key', $raw);

        // …decrypted through the model and applied on top of config()
        $this->assertSame('super-secret-khqrpay-key', PaymentSetting::query()->where('setting_key', 'payway.khqrpay.secret_key')->firstOrFail()->setting_value);
        $this->assertSame('super-secret-khqrpay-key', config('tuition.payway.khqrpay.secret_key'));
        $this->assertSame('PROFILE123', config('tuition.payway.khqrpay.profile_id'));
        $this->assertSame('khqrpay', config('tuition.payway.provider'));
        $this->assertSame('school@abaa', config('tuition.bakong.account_id'));
        $this->assertSame('-100222', (string) config('tuition.telegram.admin_chat_id'));

        // Gateways are now considered configured without touching .env
        $this->assertSame([], app(PaywayClient::class)->missingConfiguration());
        $this->assertSame([], app(BakongClient::class)->missingConfiguration());

        // Secrets are masked in the UI
        $page = $this->actingAs($this->admin)->get(route('tuition.settings.index'));
        $page->assertOk()
            ->assertSee('SAVED')
            ->assertSee('-100222')
            ->assertDontSee('super-secret-khqrpay-key')
            ->assertDontSee('123:TEST-TOKEN');

        // Blank secret input keeps the stored secret
        $this->actingAs($this->admin)
            ->put(route('tuition.settings.update'), $this->settingsPayload(['payway__khqrpay__secret_key' => '']))
            ->assertRedirect();
        $this->assertSame('super-secret-khqrpay-key', config('tuition.payway.khqrpay.secret_key'));

        // "Clear" checkbox removes the stored secret
        $payload = $this->settingsPayload(['payway__khqrpay__secret_key' => '']);
        $payload['clear'] = ['payway__khqrpay__secret_key' => '1'];
        $this->actingAs($this->admin)->put(route('tuition.settings.update'), $payload)->assertRedirect();
        $this->assertSame(0, PaymentSetting::query()->where('setting_key', 'payway.khqrpay.secret_key')->count());
    }

    public function test_saved_khqrpay_settings_enable_qr_checkout_without_env_credentials(): void
    {
        Http::fake([
            'https://anajakpay.com/api/PROFILE123/payment-gateway/v1/payments/qr-api-khqrcc' => Http::response([
                'responseCode' => 0,
                'responseMessage' => 'Success',
                'data' => [
                    'transaction_id' => 'TU261227-000001-11',
                    'amount' => '10.00',
                    'qr' => '00020101021230620014abaakhppxxx@abaa5303840540510.005802KH6304ABCD',
                    'qr_url' => 'https://anajakpay.com/api/khqrcc/qr/TU261227-000001-11',
                    'md5' => 'a1b2c3d4e5f6',
                ],
            ], 200),
            'https://anajakpay.com/api/PROFILE123/payment-gateway/v1/payments/check-transv2-khqrcc' => Http::response([
                'responseCode' => 0,
                'data' => ['status' => 'success', 'amount' => '10.00'],
            ], 200),
            'https://api.telegram.org/bot123:TEST-TOKEN/sendDocument' => Http::response(['ok' => true, 'result' => ['message_id' => 88]], 200),
        ]);

        $this->actingAs($this->admin)->put(route('tuition.settings.update'), $this->settingsPayload())->assertRedirect();

        $checkout = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), [
            'student_id' => $this->fees['student']->student_id,
            'items' => [['fee_type_id' => $this->fees['library']->fee_type_id, 'amount' => 10]],
            'discount' => 0,
            'currency' => 'USD',
            'method' => 'payway',
        ]);

        $checkout->assertOk()->assertJsonPath('ok', true)->assertJsonPath('transaction.gateway', 'payway');

        Http::assertSent(function ($request) {
            if (! str_ends_with($request->url(), '/payment-gateway/v1/payments/qr-api-khqrcc')) {
                return false;
            }

            $d = $request->data();
            $expected = sha1('super-secret-khqrpay-key'.$d['transaction_id'].$d['amount'].$d['success_url'].$d['remark']);

            return str_starts_with((string) $d['success_url'], 'http')
                && str_ends_with((string) $d['success_url'], '/tuition/webhooks/khqrpay')
                && hash_equals($expected, (string) $d['hash']);
        });

        $this->actingAs($this->cashier)->getJson($checkout->json('transaction.status_url'))
            ->assertOk()
            ->assertJsonPath('paid', true);
    }

    public function test_staff_telegram_groups_receive_paid_receipts_and_admin_alerts(): void
    {
        $this->actingAs($this->admin)->put(route('tuition.settings.update'), $this->settingsPayload())->assertRedirect();

        Http::fake([
            'https://api.telegram.org/bot123:TEST-TOKEN/sendDocument' => Http::response(['ok' => true, 'result' => ['message_id' => 501]], 200),
            'https://api.telegram.org/bot123:TEST-TOKEN/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 502]], 200),
            'https://sit-api-bakong.nbc.gov.kh/v1/check_transaction_by_md5' => Http::response([
                'responseCode' => 0,
                'responseMessage' => 'Success',
                'errorCode' => null,
                'data' => ['hash' => str_repeat('f', 64), 'currency' => 'USD', 'amount' => 1.00],
            ], 200),
        ]);

        // Cash payment → both staff groups receive the receipt PDF
        $cash = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), [
            'student_id' => $this->fees['student']->student_id,
            'items' => [['fee_type_id' => $this->fees['library']->fee_type_id, 'amount' => 10]],
            'discount' => 0,
            'currency' => 'USD',
            'method' => 'cash',
        ]);
        $cash->assertOk()->assertJsonPath('paid', true);

        $staffMessages = TelegramMessage::query()->where('type', TelegramMessage::TYPE_STAFF_RECEIPT)->get();
        $this->assertCount(2, $staffMessages);
        $this->assertEqualsCanonicalizing(
            ['-100111', '-100222'],
            $staffMessages->pluck('chat_id')->map(fn ($id) => (string) $id)->all()
        );
        $this->assertSame(2, $staffMessages->where('status', 'sent')->count());

        // Amount mismatch on a Bakong payment → admin group alert, no payment
        config(['tuition.bakong.token' => $this->fakeJwt(now()->addDays(30)->getTimestamp())]);

        $bakong = $this->actingAs($this->cashier)->postJson(route('tuition.checkout'), [
            'student_id' => $this->fees['student']->student_id,
            'items' => [['fee_type_id' => $this->fees['tuition']->fee_type_id, 'source_invoice_id' => $this->fees['legacy_invoice']->invoice_id]],
            'discount' => 0,
            'currency' => 'USD',
            'method' => 'bakong',
        ]);
        $bakong->assertOk();

        $this->actingAs($this->cashier)->getJson($bakong->json('transaction.status_url'))
            ->assertOk()
            ->assertJsonPath('status', 'failed');

        $alert = TelegramMessage::query()->where('type', TelegramMessage::TYPE_ADMIN_ALERT)->first();
        $this->assertNotNull($alert);
        $this->assertSame('-100222', (string) $alert->chat_id);
        $this->assertSame('sent', $alert->status);
    }

    public function test_admin_can_renew_bakong_token_and_send_telegram_test_message(): void
    {
        $this->actingAs($this->admin)->put(route('tuition.settings.update'), $this->settingsPayload())->assertRedirect();

        $fresh = $this->fakeJwt(now()->addDays(90)->getTimestamp());

        Http::fake([
            'https://sit-api-bakong.nbc.gov.kh/v1/renew_token' => Http::response([
                'responseCode' => 0,
                'responseMessage' => 'Token has been issued',
                'errorCode' => null,
                'data' => ['token' => $fresh],
            ], 200),
            'https://api.telegram.org/bot123:TEST-TOKEN/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 9]], 200),
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('tuition.settings.bakong-renew'))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame($fresh, BakongToken::latestValid()->token);

        $this->actingAs($this->admin)
            ->postJson(route('tuition.settings.test-telegram'))
            ->assertOk()
            ->assertJsonPath('ok', true);

        // renew_token + one test message per staff group
        Http::assertSentCount(3);
    }
}
