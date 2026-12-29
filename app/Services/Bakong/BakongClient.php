<?php

namespace App\Services\Bakong;

use App\Exceptions\PaymentGatewayException;
use App\Models\BakongToken;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Bakong Open API client (https://api-bakong.nbc.gov.kh/document).
 *
 * Responses are normalised to:
 *   ['status' => 'paid'|'pending'|'failed', 'amount' => float, 'currency' => 'USD'|'KHR',
 *    'ref' => ?string, 'data' => array, 'raw' => array]
 */
class BakongClient
{
    private const PRODUCTION_URL = 'https://api-bakong.nbc.gov.kh';

    private const SIT_URL = 'https://sit-api-bakong.nbc.gov.kh';

    public function isEnabled(): bool
    {
        return (bool) config('tuition.bakong.enabled', true);
    }

    /**
     * .env keys that still need a value before Bakong KHQR can be used.
     *
     * @return array<int, string>
     */
    public function missingConfiguration(): array
    {
        $missing = [];

        if (trim((string) config('tuition.bakong.account_id')) === '') {
            $missing[] = 'BAKONG_ACCOUNT_ID';
        }

        $hasToken = trim((string) config('tuition.bakong.token')) !== '';
        $hasEmail = trim((string) config('tuition.bakong.email')) !== '';

        if (! $hasToken && ! $hasEmail && BakongToken::latestValid() === null) {
            $missing[] = 'BAKONG_TOKEN or BAKONG_EMAIL';
        }

        return $missing;
    }

    public function baseUrl(): string
    {
        $configured = config('tuition.bakong.base_url');

        if (is_string($configured) && trim($configured) !== '') {
            return rtrim(trim($configured), '/');
        }

        return config('tuition.bakong.environment') === 'sit' ? self::SIT_URL : self::PRODUCTION_URL;
    }

    /**
     * Returns a valid token, renewing it automatically when it is missing or
     * about to expire. Renewed tokens are stored encrypted in `bakong_tokens`.
     */
    public function getToken(bool $forceRenew = false): string
    {
        if (! $forceRenew) {
            $stored = BakongToken::latestValid();

            if ($stored && $this->tokenUsable($stored->token, $stored->expires_at)) {
                return $stored->token;
            }

            $envToken = (string) config('tuition.bakong.token');
            if ($envToken !== '' && $this->tokenUsable($envToken)) {
                $this->storeToken($envToken);

                return $envToken;
            }
        }

        return $this->renewToken();
    }

    public function renewToken(): string
    {
        $email = (string) config('tuition.bakong.email');

        if ($email === '') {
            throw new PaymentGatewayException(
                'Bakong token expired and BAKONG_EMAIL is not configured for renewal.',
                'bakong'
            );
        }

        $response = $this->client()->post($this->baseUrl().'/v1/renew_token', ['email' => $email]);

        $json = $this->decodeJson($response);

        if (! $response->successful() || (int) ($json['responseCode'] ?? -1) !== 0 || empty($json['data']['token'])) {
            Log::error('Bakong renew_token failed', ['status' => $response->status(), 'body' => $response->body()]);

            throw new PaymentGatewayException(
                'Bakong token renewal failed: '.($json['responseMessage'] ?? 'unknown error'),
                'bakong',
                ['response' => $json]
            );
        }

        $token = (string) $json['data']['token'];
        $this->storeToken($token);

        return $token;
    }

    /**
     * POST /v1/check_transaction_by_md5
     */
    public function checkTransactionByMd5(string $md5): array
    {
        $md5 = trim($md5);

        if ($md5 === '') {
            throw new PaymentGatewayException('Bakong md5 is required.', 'bakong');
        }

        $response = $this->authorizedPost('/v1/check_transaction_by_md5', ['md5' => $md5]);

        return $this->normalise($this->decodeJson($response), $response->status(), $response->body());
    }

    /**
     * POST /v1/check_transaction_by_hash (full hash)
     */
    public function checkTransactionByHash(string $hash): array
    {
        $response = $this->authorizedPost('/v1/check_transaction_by_hash', ['hash' => $hash]);

        return $this->normalise($this->decodeJson($response), $response->status(), $response->body());
    }

    private function authorizedPost(string $path, array $payload): Response
    {
        $token = $this->getToken();
        $response = $this->client()->withToken($token)->post($this->baseUrl().$path, $payload);

        $json = $this->decodeJson($response);
        $errorCode = (int) ($json['errorCode'] ?? 0);
        $unauthorized = in_array($response->status(), [401, 403], true)
            || $errorCode === 6
            || str_contains(strtolower((string) ($json['responseMessage'] ?? '')), 'unauthorized');

        if (! $unauthorized) {
            return $response;
        }

        // Token expired or revoked: renew once and retry the same request.
        Log::warning('Bakong token rejected, renewing', ['status' => $response->status(), 'errorCode' => $errorCode]);

        $fresh = $this->renewToken();

        return $this->client()->withToken($fresh)->post($this->baseUrl().$path, $payload);
    }

    private function normalise(array $json, int $httpStatus, string $rawBody): array
    {
        $responseCode = isset($json['responseCode']) ? (int) $json['responseCode'] : null;
        $errorCode = isset($json['errorCode']) ? (int) $json['errorCode'] : null;
        $data = is_array($json['data'] ?? null) ? $json['data'] : [];

        if ($httpStatus >= 500) {
            throw new PaymentGatewayException('Bakong API server error ('.$httpStatus.').', 'bakong', ['raw' => $rawBody]);
        }

        if ($responseCode === 0 && $data !== []) {
            return [
                'status' => 'paid',
                'amount' => isset($data['amount']) ? (float) $data['amount'] : 0.0,
                'currency' => strtoupper((string) ($data['currency'] ?? '')),
                'ref' => isset($data['hash']) ? (string) $data['hash'] : null,
                'data' => $data,
                'raw' => $json,
            ];
        }

        // responseCode 1 + errorCode 3 => transaction failed / rejected.
        if ($responseCode === 1 && $errorCode === 3) {
            return [
                'status' => 'failed',
                'amount' => 0.0,
                'currency' => '',
                'ref' => null,
                'data' => $data,
                'raw' => $json,
            ];
        }

        return [
            'status' => 'pending',
            'amount' => 0.0,
            'currency' => '',
            'ref' => null,
            'data' => $data,
            'raw' => $json,
        ];
    }

    private function client(): PendingRequest
    {
        return Http::timeout((int) config('tuition.bakong.timeout', 20))
            ->acceptJson()
            ->asJson();
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(Response $response): array
    {
        try {
            $decoded = $response->json();

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    private function tokenUsable(string $token, ?Carbon $expiresAt = null): bool
    {
        if (trim($token) === '') {
            return false;
        }

        $expiresAt ??= $this->tokenExpiry($token);
        if (! $expiresAt) {
            return true;
        }

        $buffer = (int) config('tuition.bakong.renew_before_seconds', 86400);

        return $expiresAt->getTimestamp() > now()->getTimestamp() + $buffer;
    }

    private function tokenExpiry(string $jwt): ?Carbon
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }

        $payload = json_decode((string) base64_decode(strtr($parts[1], '-_', '+/')), true);
        if (! is_array($payload) || ! isset($payload['exp'])) {
            return null;
        }

        return Carbon::createFromTimestamp((int) $payload['exp']);
    }

    private function storeToken(string $token): void
    {
        BakongToken::query()->create([
            'token' => $token,
            'obtained_at' => now(),
            'expires_at' => $this->tokenExpiry($token),
        ]);

        // Keep only the newest five tokens to avoid unbounded growth.
        BakongToken::query()
            ->orderByDesc('id')
            ->skip(5)
            ->take(PHP_INT_MAX)
            ->get()
            ->each
            ->delete();
    }
}
