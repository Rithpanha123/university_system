<?php

namespace App\Services\Tuition;

use InvalidArgumentException;

/**
 * Builds a dynamic Bakong KHQR payload string and its MD5 hash.
 *
 * The TLV layout follows the official bakong-khqr SDK
 * (https://api-bakong.nbc.gov.kh/document):
 *
 *   00 payload format indicator ("01")
 *   01 point of initiation ("12" = dynamic)
 *   29 merchant account information (00 bakong account id, 01 account info)
 *   52 merchant category code
 *   53 transaction currency (840 = USD, 116 = KHR)
 *   54 transaction amount
 *   58 country code ("KH")
 *   59 merchant name
 *   60 merchant city
 *   62 additional data (01 bill number, 02 mobile, 03 store label, 07 terminal)
 *   99 timestamp (00 creation ms, 01 expiration ms)
 *   63 CRC16 (tag 6304 + 4 hex chars)
 */
class KhqrPayload
{
    public const CURRENCY_USD = 840;

    public const CURRENCY_KHR = 116;

    private const MAX_MERCHANT_NAME = 25;

    private const MAX_MERCHANT_CITY = 15;

    private const MAX_BILL_NUMBER = 25;

    private const MAX_ACCOUNT_ID = 32;

    private const MAX_AMOUNT_LENGTH = 13;

    public function __construct(
        private readonly string $bakongAccountId,
        private readonly string $merchantName,
        private readonly string $merchantCity = 'Phnom Penh',
        private readonly string $merchantCategoryCode = '5999',
    ) {
        if (trim($bakongAccountId) === '' || ! str_contains($bakongAccountId, '@')) {
            throw new InvalidArgumentException('Bakong account id must look like name@bank.');
        }

        if (mb_strlen($bakongAccountId, 'UTF-8') > self::MAX_ACCOUNT_ID) {
            throw new InvalidArgumentException('Bakong account id must not exceed 32 characters.');
        }

        if (trim($merchantName) === '') {
            throw new InvalidArgumentException('Merchant name is required.');
        }

        if (! preg_match('/^\d{4}$/', $merchantCategoryCode)) {
            throw new InvalidArgumentException('Merchant category code must be 4 digits.');
        }
    }

    /**
     * @return array{qr: string, md5: string}
     */
    public function generate(
        float $amount,
        string $currency,
        string $billNumber,
        ?int $createdAtMs = null,
        ?int $expiresAtMs = null,
        ?string $storeLabel = null,
        ?string $terminalLabel = null,
        ?string $mobileNumber = null,
        ?string $accountInformation = null,
    ): array {
        $currencyCode = $this->currencyCode($currency);
        $amountString = $this->formatAmount($amount, $currencyCode);

        if ($amountString === '' || strlen($amountString) > self::MAX_AMOUNT_LENGTH) {
            throw new InvalidArgumentException('Transaction amount is invalid.');
        }

        $createdAtMs ??= (int) floor(microtime(true) * 1000);
        $expiresAtMs ??= $createdAtMs + 15 * 60 * 1000;

        if ($expiresAtMs < $createdAtMs) {
            throw new InvalidArgumentException('KHQR expiration must be after its creation time.');
        }

        $billNumber = trim($billNumber);
        if ($billNumber === '' || mb_strlen($billNumber, 'UTF-8') > self::MAX_BILL_NUMBER) {
            throw new InvalidArgumentException('Bill number is required and limited to 25 characters.');
        }

        // Tag 29: individual merchant account information.
        $account = self::tlv('00', $this->bakongAccountId);
        if ($accountInformation !== null && trim($accountInformation) !== '') {
            $account .= self::tlv('01', mb_substr(trim($accountInformation), 0, 32, 'UTF-8'));
        }

        // Tag 62: additional data field.
        $additional = self::tlv('01', $billNumber);
        if ($mobileNumber !== null && trim($mobileNumber) !== '') {
            $additional .= self::tlv('02', mb_substr(trim($mobileNumber), 0, 25, 'UTF-8'));
        }
        if ($storeLabel !== null && trim($storeLabel) !== '') {
            $additional .= self::tlv('03', mb_substr(trim($storeLabel), 0, 25, 'UTF-8'));
        }
        if ($terminalLabel !== null && trim($terminalLabel) !== '') {
            $additional .= self::tlv('07', mb_substr(trim($terminalLabel), 0, 25, 'UTF-8'));
        }

        // Tag 99: KHQR timestamp (creation + expiration in milliseconds).
        $timestamp = self::tlv('00', (string) $createdAtMs).self::tlv('01', (string) $expiresAtMs);

        $payload = self::tlv('00', '01')
            .self::tlv('01', '12')
            .self::tlv('29', $account)
            .self::tlv('52', $this->merchantCategoryCode)
            .self::tlv('53', (string) $currencyCode)
            .self::tlv('54', $amountString)
            .self::tlv('58', 'KH')
            .self::tlv('59', mb_substr(trim($this->merchantName), 0, self::MAX_MERCHANT_NAME, 'UTF-8'))
            .self::tlv('60', mb_substr(trim($this->merchantCity), 0, self::MAX_MERCHANT_CITY, 'UTF-8'))
            .self::tlv('62', $additional)
            .self::tlv('99', $timestamp);

        $payload .= '6304';
        $payload .= self::crc16($payload);

        return [
            'qr' => $payload,
            'md5' => md5($payload),
        ];
    }

    public static function tlv(string $tag, string $value): string
    {
        $length = mb_strlen($value, 'UTF-8');

        if ($length > 99) {
            throw new InvalidArgumentException("TLV value for tag {$tag} is too long ({$length}).");
        }

        return $tag.str_pad((string) $length, 2, '0', STR_PAD_LEFT).$value;
    }

    /**
     * CRC-16/CCITT-FALSE (poly 0x1021, init 0xFFFF) — identical to the
     * crc16() implementation shipped in the official bakong-khqr SDK.
     */
    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;
        $length = strlen($data);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= ord($data[$i]) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    public static function verify(string $khqr): bool
    {
        if (! preg_match('/6304[A-Fa-f0-9]{4}$/', $khqr)) {
            return false;
        }

        $expected = strtoupper(substr($khqr, -4));
        $body = substr($khqr, 0, -4);

        return hash_equals($expected, self::crc16($body));
    }

    private function currencyCode(string $currency): int
    {
        return match (strtoupper(trim($currency))) {
            'USD' => self::CURRENCY_USD,
            'KHR' => self::CURRENCY_KHR,
            default => throw new InvalidArgumentException("Unsupported KHQR currency: {$currency}"),
        };
    }

    private function formatAmount(float $amount, int $currencyCode): string
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Transaction amount must be greater than zero.');
        }

        if ($currencyCode === self::CURRENCY_KHR) {
            if (floor($amount) !== $amount) {
                throw new InvalidArgumentException('KHR amount must be a whole number of riel.');
            }

            return (string) (int) round($amount);
        }

        $rounded = round($amount, 2);

        if (abs($rounded - round($rounded)) < 0.000000000000001) {
            return (string) (int) round($rounded);
        }

        return number_format($rounded, 2, '.', '');
    }
}
