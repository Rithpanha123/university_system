<?php

namespace Tests\Feature;

use App\Models\BakongToken;
use App\Services\Bakong\BakongClient;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

class BakongTokenRenewalTest extends TestCase
{
    use BuildsTuitionSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildTuitionSchema();

        config([
            'tuition.bakong.enabled' => true,
            'tuition.bakong.environment' => 'sit',
            'tuition.bakong.base_url' => null,
            'tuition.bakong.email' => 'cashier@example.test',
            'tuition.bakong.token' => null,
        ]);
    }

    public function test_expired_token_is_renewed_before_the_first_call(): void
    {
        $fresh = $this->fakeJwt(now()->addDays(60)->getTimestamp());

        config(['tuition.bakong.token' => $this->fakeJwt(now()->subDay()->getTimestamp())]);

        Http::fake([
            'https://sit-api-bakong.nbc.gov.kh/v1/renew_token' => Http::response([
                'responseCode' => 0,
                'responseMessage' => 'Token has been issued',
                'errorCode' => null,
                'data' => ['token' => $fresh],
            ], 200),
            'https://sit-api-bakong.nbc.gov.kh/v1/check_transaction_by_md5' => Http::response([
                'responseCode' => 1,
                'responseMessage' => 'Transaction not found',
                'errorCode' => 5,
                'data' => null,
            ], 200),
        ]);

        $result = app(BakongClient::class)->checkTransactionByMd5(str_repeat('c', 32));

        $this->assertSame('pending', $result['status']);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/renew_token')
            && ($request->data()['email'] ?? null) === 'cashier@example.test');
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/check_transaction_by_md5')
            && $request->hasHeader('Authorization', 'Bearer '.$fresh));

        $stored = BakongToken::latestValid();
        $this->assertNotNull($stored);
        $this->assertSame($fresh, $stored->token);
        $this->assertTrue($stored->expires_at->isFuture());

        // The stored token is reused — no second renewal.
        app(BakongClient::class)->checkTransactionByMd5(str_repeat('c', 32));
        $this->assertSame(1, BakongToken::query()->count());
    }

    public function test_unauthorized_response_triggers_renewal_and_a_single_retry(): void
    {
        $initial = $this->fakeJwt(now()->addDays(30)->getTimestamp());
        $renewed = $this->fakeJwt(now()->addDays(90)->getTimestamp());

        config(['tuition.bakong.token' => $initial]);

        Http::fake([
            'https://sit-api-bakong.nbc.gov.kh/v1/renew_token' => Http::response([
                'responseCode' => 0,
                'responseMessage' => 'Token has been issued',
                'errorCode' => null,
                'data' => ['token' => $renewed],
            ], 200),
            'https://sit-api-bakong.nbc.gov.kh/v1/check_transaction_by_md5' => Http::sequence()
                ->push(['responseCode' => 1, 'responseMessage' => 'Unauthorized', 'errorCode' => 6, 'data' => null], 200)
                ->push([
                    'responseCode' => 0,
                    'responseMessage' => 'Success',
                    'errorCode' => null,
                    'data' => [
                        'hash' => str_repeat('d', 64),
                        'fromAccountId' => 'payer@abaa',
                        'toAccountId' => 'school@abaa',
                        'currency' => 'USD',
                        'amount' => 5.0,
                    ],
                ], 200),
        ]);

        $result = app(BakongClient::class)->checkTransactionByMd5(str_repeat('e', 32));

        $this->assertSame('paid', $result['status']);
        $this->assertSame(5.0, $result['amount']);
        $this->assertSame('USD', $result['currency']);
        $this->assertSame(str_repeat('d', 64), $result['ref']);

        // initial check (401/errorCode 6) + renew_token + retried check
        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/renew_token'));
        $this->assertSame($renewed, BakongToken::latestValid()->token);
    }
}
