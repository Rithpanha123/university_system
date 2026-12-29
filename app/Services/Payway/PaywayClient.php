<?php

namespace App\Services\Payway;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ABA Pay client with two interchangeable providers (config: tuition.payway.provider).
 *
 *  - khqrpay (default): KHQRPay / ABA Pay KHQRcc (https://anajakpay.com/api)
 *      POST {base}/{profile_id}/payment-gateway/v1/payments/qr-api-khqrcc
 *      POST {base}/{profile_id}/payment-gateway/v1/payments/check-transv2-khqrcc
 *      hash = sha1(secret . transaction_id . amount . success_url . remark)
 *      hash = sha1(secret . transaction_id)                    (status check)
 *  - abapayway: official ABA PayWay (https://developer.payway.com.kh)
 *      POST /api/payment-gateway/v1/payments/generate-qr
 *      POST /api/payment-gateway/v1/payments/check-transaction-2
 *      hash = base64(hmac_sha512(concatenated fields, api_key))
 *
 * Everything runs on the server only: secrets and keys never reach the browser.
 */
class PaywayClient
{
    public const PROVIDER_KHQRPAY = 'khqrpay';

    public const PROVIDER_ABAPAYWAY = 'abapayway';

    private const SANDBOX_URL = 'https://checkout-sandbox.payway.com.kh';

    private const PRODUCTION_URL = 'https://checkout.payway.com.kh';

    private const KHQRPAY_DEFAULT_URL = 'https://anajakpay.com/api';

    public function isEnabled(): bool
    {
        return (bool) config('tuition.payway.enabled', true);
    }

    public function provider(): string
    {
        $provider = strtolower(trim((string) config('tuition.payway.provider', self::PROVIDER_KHQRPAY)));

        return $provider === self::PROVIDER_ABAPAYWAY ? self::PROVIDER_ABAPAYWAY : self::PROVIDER_KHQRPAY;
    }

    public function usesKhqrpay(): bool
    {
        return $this->provider() === self::PROVIDER_KHQRPAY;
    }

    public function isConfigured(): bool
    {
        return $this->missingConfiguration() === [];
    }

    /**
     * .env keys that still need a value before ABA Pay can be used
     * (depends on the selected provider).
     *
     * @return array<int, string>
     */
    public function missingConfiguration(): array
    {
        $missing = [];

        if ($this->usesKhqrpay()) {
            if (trim((string) config('tuition.payway.khqrpay.profile_id')) === '') {
                $missing[] = 'KHQRPAY_PROFILE_ID';
            }

            if (trim((string) config('tuition.payway.khqrpay.secret_key')) === '') {
                $missing[] = 'KHQRPAY_SECRET_KEY';
            }

            return $missing;
        }

        if (trim((string) config('tuition.payway.merchant_id')) === '') {
            $missing[] = 'PAYWAY_MERCHANT_ID';
        }

        if (trim((string) config('tuition.payway.api_key')) === '') {
            $missing[] = 'PAYWAY_API_KEY';
        }

        return $missing;
    }

    /**
     * Base URL of the official ABA PayWay gateway (kept for provider=abapayway).
     */
    public function baseUrl(): string
    {
        $configured = config('tuition.payway.base_url');

        if (is_string($configured) && trim($configured) !== '') {
            return rtrim(trim($configured), '/');
        }

        return config('tuition.payway.environment') === 'production'
            ? self::PRODUCTION_URL
            : self::SANDBOX_URL;
    }

    /**
     * Base URL of the KHQRPay gateway (e.g. https://anajakpay.com/api).
     */
    public function khqrpayBaseUrl(): string
    {
        $configured = config('tuition.payway.khqrpay.base_url');

        if (is_string($configured) && trim($configured) !== '') {
            return rtrim(trim($configured), '/');
        }

        return self::KHQRPAY_DEFAULT_URL;
    }

    /**
     * Official ABA PayWay HMAC-SHA512 signature (base64).
     */
    public static function hash(array $values, string $apiKey): string
    {
        return base64_encode(hash_hmac('sha512', implode('', $values), $apiKey, true));
    }

    /**
     * KHQRPay signature: sha1(secret . value1 . value2 ...).
     */
    public static function sha1Sign(string $secret, array $values): string
    {
        return sha1($secret.implode('', $values));
    }

    /**
     * Generate an ABA Pay KHQR (raw EMV Khmer QR string).
     *
     * @param  array<string, mixed>  $options
     * @return array{qr_string: string, qr_image: ?string, deep_link: ?string, amount: string, currency: string, raw: array}
     */
    public function generateKhqr(array $options): array
    {
        $this->assertConfigured();

        $tranId = trim((string) ($options['tran_id'] ?? ''));
        if ($tranId === '' || strlen($tranId) > 20) {
            throw new PaymentGatewayException('PayWay tran_id is required and limited to 20 characters.', 'payway');
        }

        return $this->usesKhqrpay()
            ? $this->generateKhqrViaKhqrpay($tranId, $options)
            : $this->generateKhqrViaAbapayway($tranId, $options);
    }

    /**
     * Ask the provider whether the transaction was paid.
     *
     * @return array{status: string, amount: float, currency: string, ref: ?string, data: array, raw: array}
     */
    public function checkTransaction(string $tranId): array
    {
        $this->assertConfigured();

        $tranId = trim($tranId);
        if ($tranId === '') {
            throw new PaymentGatewayException('PayWay tran_id is required.', 'payway');
        }

        return $this->usesKhqrpay()
            ? $this->checkViaKhqrpay($tranId)
            : $this->checkViaAbapayway($tranId);
    }

    /* ---------------------------------------------------------------------
     |  KHQRPay (ABA Pay KHQRcc) — https://anajakpay.com/api
     | ------------------------------------------------------------------- */

    /**
     * POST {base}/{profile_id}/payment-gateway/v1/payments/qr-api-khqrcc
     */
    private function generateKhqrViaKhqrpay(string $tranId, array $options): array
    {
        $currency = strtoupper(trim((string) ($options['currency'] ?? 'USD')));

        if ($currency !== 'USD') {
            throw new PaymentGatewayException(
                'ABA Pay (KHQRPay) supports USD only. Please charge in USD or use Bakong KHQR for KHR.',
                'payway'
            );
        }

        $amount = $this->formatAmount((float) ($options['amount'] ?? 0), 'USD');

        $successUrl = trim((string) ($options['callback_url'] ?? ''));
        if ($successUrl === '') {
            throw new PaymentGatewayException('KHQRPay requires a success_url.', 'payway');
        }

        $remark = $this->limit((string) ($options['remark'] ?? $options['return_params'] ?? $tranId), 120);
        if ($remark === '') {
            $remark = $tranId;
        }

        $items = $this->encodeItems($options['items'] ?? []);

        // hash = sha1(secret + transaction_id + amount + success_url + remark)
        $payload = [
            'transaction_id' => $tranId,
            'amount' => $amount,
            'success_url' => $successUrl,
            'remark' => $remark,
            'hash' => self::sha1Sign($this->khqrpaySecret(), [$tranId, $amount, $successUrl, $remark]),
        ];

        if ($items !== '') {
            $payload['items'] = $items;
        }

        $response = $this->formClient()->post($this->khqrpayUrl('qr-api-khqrcc'), $payload);
        $json = $this->decodeJson($response, 'KHQRPay qr-api-khqrcc');

        if ((int) ($json['responseCode'] ?? -1) !== 0) {
            Log::error('KHQRPay qr-api-khqrcc failed', ['status' => $response->status(), 'body' => $response->body()]);

            throw new PaymentGatewayException(
                'ABA Pay (KHQRPay) error: '.$this->messageOf($json, $response->body()),
                'payway',
                ['response' => $json]
            );
        }

        $data = is_array($json['data'] ?? null) ? $json['data'] : [];
        $qrString = (string) ($data['qr'] ?? '');

        if ($qrString === '') {
            throw new PaymentGatewayException('ABA Pay (KHQRPay) did not return a QR string.', 'payway', ['response' => $json]);
        }

        return [
            'qr_string' => $qrString,
            'qr_image' => isset($data['qr_url']) ? (string) $data['qr_url'] : null,
            'deep_link' => null,
            'amount' => $amount,
            'currency' => 'USD',
            'raw' => $json,
        ];
    }

    /**
     * POST {base}/{profile_id}/payment-gateway/v1/payments/check-transv2-khqrcc
     */
    private function checkViaKhqrpay(string $tranId): array
    {
        $response = $this->formClient()->post($this->khqrpayUrl('check-transv2-khqrcc'), [
            'transaction_id' => $tranId,
            'hash' => self::sha1Sign($this->khqrpaySecret(), [$tranId]),
        ]);

        $json = $this->decodeJson($response, 'KHQRPay check-transv2-khqrcc');

        if ((int) ($json['responseCode'] ?? -1) !== 0) {
            throw new PaymentGatewayException(
                'ABA Pay (KHQRPay) check failed: '.$this->messageOf($json, $response->body()),
                'payway',
                ['response' => $json]
            );
        }

        $data = is_array($json['data'] ?? null) ? $json['data'] : [];
        $status = strtolower(trim((string) ($data['status'] ?? '')));
        $paid = $status === 'success';
        $amount = isset($data['amount']) && is_numeric($data['amount']) ? (float) $data['amount'] : 0.0;

        return [
            'status' => $paid ? 'paid' : (in_array($status, ['failed', 'declined', 'cancelled', 'expired'], true) ? 'failed' : 'pending'),
            'amount' => $amount,
            'currency' => $paid ? 'USD' : '',
            'ref' => isset($data['hash']) ? (string) $data['hash'] : null,
            'data' => $data,
            'raw' => $json,
        ];
    }

    private function khqrpayUrl(string $endpoint): string
    {
        return $this->khqrpayBaseUrl().'/'.$this->khqrpayProfileId().'/payment-gateway/v1/payments/'.$endpoint;
    }

    private function khqrpayProfileId(): string
    {
        return trim((string) config('tuition.payway.khqrpay.profile_id'));
    }

    private function khqrpaySecret(): string
    {
        return trim((string) config('tuition.payway.khqrpay.secret_key'));
    }

    private function formClient(): PendingRequest
    {
        return Http::timeout((int) config('tuition.payway.timeout', 20))
            ->acceptJson()
            ->asForm();
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(Response $response, string $label): array
    {
        if ($response->status() === 429) {
            $retryAfter = trim((string) $response->header('Retry-After'));

            throw new PaymentGatewayException(
                $label.' is rate limited (429). Retry after '.($retryAfter !== '' ? $retryAfter : 'a few').' seconds.',
                'payway',
                ['status' => 429, 'retry_after' => $retryAfter]
            );
        }

        try {
            $decoded = $response->json();
        } catch (Throwable) {
            $decoded = null;
        }

        if (! is_array($decoded)) {
            throw new PaymentGatewayException(
                $label.' returned a non-JSON response (HTTP '.$response->status().').',
                'payway',
                ['body' => $response->body()]
            );
        }

        return $decoded;
    }

    private function messageOf(array $json, string $fallback): string
    {
        $message = trim((string) ($json['responseMessage'] ?? ''));

        return $message !== '' ? $message : $fallback;
    }

    /* ---------------------------------------------------------------------
     |  Official ABA PayWay — https://developer.payway.com.kh
     | ------------------------------------------------------------------- */

    private function generateKhqrViaAbapayway(string $tranId, array $options): array
    {
        $currency = strtoupper(trim((string) ($options['currency'] ?? 'USD')));
        $amount = $this->formatAmount((float) ($options['amount'] ?? 0), $currency);
        $reqTime = gmdate('YmdHis');
        $merchantId = (string) config('tuition.payway.merchant_id');

        $firstName = $this->limit((string) ($options['first_name'] ?? ''), 20);
        $lastName = $this->limit((string) ($options['last_name'] ?? ''), 20);
        $email = $this->limit((string) ($options['email'] ?? ''), 50);
        $phone = $this->limit((string) ($options['phone'] ?? ''), 20);

        $items = $this->encodeItems($options['items'] ?? []);
        $callbackUrl = ! empty($options['callback_url']) ? base64_encode((string) $options['callback_url']) : '';
        $returnParams = (string) ($options['return_params'] ?? '');
        $purchaseType = 'purchase';
        $paymentOption = (string) config('tuition.payway.payment_option', 'abapay_khqr');
        $lifetime = (int) ($options['lifetime_minutes'] ?? config('tuition.payway.lifetime_minutes', 15));
        $lifetime = max(3, min($lifetime, 172800)); // official limits: 3 minutes .. 120 days
        $qrImageTemplate = (string) config('tuition.payway.qr_image_template', 'template1');

        // Official hash field order (developer.payway.com.kh/aba-qr-api/qr-api).
        $hash = self::hash([
            $reqTime,
            $merchantId,
            $tranId,
            $amount,
            $items,
            $firstName,
            $lastName,
            $email,
            $phone,
            $purchaseType,
            $paymentOption,
            $callbackUrl,
            '',
            $currency,
            '',
            $returnParams,
            '',
            (string) $lifetime,
            $qrImageTemplate,
            '',
            '',
            '',
        ], (string) config('tuition.payway.api_key'));

        $payload = array_filter([
            'req_time' => $reqTime,
            'merchant_id' => $merchantId,
            'tran_id' => $tranId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'amount' => $amount,
            'currency' => $currency,
            'purchase_type' => $purchaseType,
            'payment_option' => $paymentOption,
            'items' => $items,
            'callback_url' => $callbackUrl,
            'return_params' => $returnParams,
            'lifetime' => $lifetime,
            'qr_image_template' => $qrImageTemplate,
            'hash' => $hash,
        ], static fn ($value) => $value !== '' && $value !== null);

        $response = $this->client()->post($this->baseUrl().'/api/payment-gateway/v1/payments/generate-qr', $payload);
        $json = $response->json();

        if (! $response->successful() || ! is_array($json) || ! $this->isSuccessStatus($json['status'] ?? null)) {
            Log::error('PayWay generate-qr failed', ['status' => $response->status(), 'body' => $response->body()]);

            throw new PaymentGatewayException(
                'ABA PayWay generate-qr failed: '.$this->statusMessage($json['status'] ?? null, $response->body()),
                'payway',
                ['response' => is_array($json) ? $json : []]
            );
        }

        $qrString = (string) ($json['qrString'] ?? '');
        if ($qrString === '') {
            throw new PaymentGatewayException('ABA PayWay did not return a QR string.', 'payway', ['response' => $json]);
        }

        return [
            'qr_string' => $qrString,
            'qr_image' => isset($json['qrImage']) ? (string) $json['qrImage'] : null,
            'deep_link' => isset($json['abapay_deeplink']) ? (string) $json['abapay_deeplink'] : null,
            'amount' => $amount,
            'currency' => $currency,
            'raw' => $json,
        ];
    }

    /**
     * POST /api/payment-gateway/v1/payments/check-transaction-2
     */
    private function checkViaAbapayway(string $tranId): array
    {
        $reqTime = gmdate('YmdHis');
        $merchantId = (string) config('tuition.payway.merchant_id');

        $payload = [
            'req_time' => $reqTime,
            'merchant_id' => $merchantId,
            'tran_id' => $tranId,
            'hash' => self::hash([$reqTime, $merchantId, $tranId], (string) config('tuition.payway.api_key')),
        ];

        $response = $this->client()->post($this->baseUrl().'/api/payment-gateway/v1/payments/check-transaction-2', $payload);
        $json = $response->json();

        if (! $response->successful() || ! is_array($json)) {
            throw new PaymentGatewayException(
                'ABA PayWay check-transaction failed (HTTP '.$response->status().').',
                'payway',
                ['raw' => $response->body()]
            );
        }

        $data = is_array($json['data'] ?? null) ? $json['data'] : [];
        $paymentStatus = strtoupper((string) ($data['payment_status'] ?? ''));

        if ($data === [] || $paymentStatus === '') {
            return [
                'status' => 'pending',
                'amount' => 0.0,
                'currency' => '',
                'ref' => null,
                'data' => $data,
                'raw' => $json,
            ];
        }

        $amount = $this->firstPositive([
            $data['payment_amount'] ?? null,
            $data['total_amount'] ?? null,
            $data['original_amount'] ?? null,
        ]);
        $currency = strtoupper((string) ($data['payment_currency'] ?? $data['original_currency'] ?? ''));

        $normalisedStatus = match ($paymentStatus) {
            'APPROVED' => 'paid',
            'DECLINED', 'CANCELLED', 'REFUNDED' => 'failed',
            default => 'pending',
        };

        return [
            'status' => $normalisedStatus,
            'amount' => $amount,
            'currency' => $currency,
            'ref' => isset($data['apv']) ? (string) $data['apv'] : null,
            'data' => $data,
            'raw' => $json,
        ];
    }

    private function assertConfigured(): void
    {
        $missing = $this->missingConfiguration();

        if ($missing !== []) {
            throw new PaymentGatewayException(
                'ABA Pay is not configured ('.$this->provider().'). Set '.implode(', ', $missing).' in .env or Admin → Payment Settings.',
                'payway',
                ['missing' => $missing]
            );
        }
    }

    private function client(): PendingRequest
    {
        return Http::timeout((int) config('tuition.payway.timeout', 20))
            ->acceptJson()
            ->asJson();
    }

    private function formatAmount(float $amount, string $currency): string
    {
        if ($amount <= 0) {
            throw new PaymentGatewayException('PayWay amount must be greater than zero.', 'payway');
        }

        if ($currency === 'KHR') {
            if ($amount < 100) {
                throw new PaymentGatewayException('PayWay KHR amount must be at least 100.', 'payway');
            }

            return (string) (int) round($amount);
        }

        return number_format($amount, 2, '.', '');
    }

    private function limit(string $value, int $max): string
    {
        return mb_substr(trim($value), 0, $max, 'UTF-8');
    }

    private function encodeItems(array $items): string
    {
        $normalised = [];

        foreach ($items as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $normalised[] = [
                'name' => $name,
                'quantity' => (int) ($item['quantity'] ?? 1),
                'price' => round((float) ($item['price'] ?? 0), 2),
            ];
        }

        return $normalised === [] ? '' : base64_encode(json_encode($normalised));
    }

    private function firstPositive(array $values): float
    {
        foreach ($values as $value) {
            if (is_numeric($value) && (float) $value > 0) {
                return (float) $value;
            }
        }

        return 0.0;
    }

    private function isSuccessStatus(mixed $status): bool
    {
        $code = is_array($status) ? ($status['code'] ?? null) : $status;

        return $code !== null && in_array((string) $code, ['0', '00'], true);
    }

    private function statusMessage(mixed $status, string $fallback): string
    {
        if (is_array($status)) {
            return (string) ($status['message'] ?? $fallback);
        }

        return (string) ($status ?? $fallback);
    }
}
