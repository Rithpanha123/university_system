<?php

namespace App\Services\Tuition;

use App\Models\PaymentSetting;
use Throwable;

/**
 * Admin-managed payment settings (Bakong, ABA PayWay, Telegram).
 *
 * Values are stored encrypted in `payment_settings` and overlaid on top of
 * config/tuition.php when the application boots, so the admin can fill in the
 * keys from the UI instead of editing .env. .env stays the fallback.
 */
class PaymentSettings
{
    /**
     * key => field meta. `secret` fields are never echoed back to the browser,
     * a blank input keeps the stored value, and a clear checkbox removes it.
     */
    public const FIELDS = [
        'bakong.environment' => ['env' => 'BAKONG_ENV', 'label' => 'Bakong Environment', 'type' => 'select', 'options' => ['sit' => 'SIT (sandbox)', 'production' => 'Production']],
        'bakong.account_id' => ['env' => 'BAKONG_ACCOUNT_ID', 'label' => 'Bakong Account ID (name@bank)', 'type' => 'text', 'rules' => ['max:64']],
        'bakong.email' => ['env' => 'BAKONG_EMAIL', 'label' => 'Bakong Email (used to renew the token)', 'type' => 'text', 'rules' => ['email', 'max:150']],
        'bakong.token' => ['env' => 'BAKONG_TOKEN', 'label' => 'Bakong Token (JWT)', 'type' => 'password', 'secret' => true],
        'bakong.merchant_name' => ['env' => 'BAKONG_MERCHANT_NAME', 'label' => 'Merchant Name (max 25 chars)', 'type' => 'text', 'rules' => ['max:25']],
        'bakong.merchant_city' => ['env' => 'BAKONG_MERCHANT_CITY', 'label' => 'Merchant City (max 15 chars)', 'type' => 'text', 'rules' => ['max:15']],
        'bakong.merchant_category_code' => ['env' => 'BAKONG_MERCHANT_CATEGORY_CODE', 'label' => 'Merchant Category Code (4 digits)', 'type' => 'text', 'rules' => ['regex:/^\d{4}$/']],

        'payway.provider' => ['env' => 'PAYWAY_PROVIDER', 'label' => 'ABA Pay Provider', 'type' => 'select', 'options' => ['khqrpay' => 'KHQRPay — ABA Pay KHQRcc (anajakpay.com)', 'abapayway' => 'Official ABA PayWay (developer.payway.com.kh)']],
        'payway.khqrpay.profile_id' => ['env' => 'KHQRPAY_PROFILE_ID', 'label' => 'KHQRPay Profile ID (from the dashboard URL)', 'type' => 'text', 'rules' => ['max:64']],
        'payway.khqrpay.secret_key' => ['env' => 'KHQRPAY_SECRET_KEY', 'label' => 'KHQRPay Secret Key', 'type' => 'password', 'secret' => true],

        'payway.environment' => ['env' => 'PAYWAY_ENV', 'label' => 'ABA PayWay Environment (official provider only)', 'type' => 'select', 'options' => ['sandbox' => 'Sandbox', 'production' => 'Production']],
        'payway.merchant_id' => ['env' => 'PAYWAY_MERCHANT_ID', 'label' => 'ABA PayWay Merchant ID', 'type' => 'text', 'rules' => ['max:30']],
        'payway.api_key' => ['env' => 'PAYWAY_API_KEY', 'label' => 'ABA PayWay API Key (public key)', 'type' => 'password', 'secret' => true],

        'telegram.bot_token' => ['env' => 'TELEGRAM_BOT_TOKEN', 'label' => 'Telegram Bot Token', 'type' => 'password', 'secret' => true],
        'telegram.bot_username' => ['env' => 'TELEGRAM_BOT_USERNAME', 'label' => 'Telegram Bot Username (without @)', 'type' => 'text', 'rules' => ['max:64']],
        'telegram.webhook_secret' => ['env' => 'TELEGRAM_WEBHOOK_SECRET', 'label' => 'Telegram Webhook Secret', 'type' => 'password', 'secret' => true],
        'telegram.cashier_chat_id' => ['env' => 'TELEGRAM_CASHIER_CHAT_ID', 'label' => 'Cashier Telegram Group Chat ID', 'type' => 'text', 'rules' => ['regex:/^-?\d+$/']],
        'telegram.admin_chat_id' => ['env' => 'TELEGRAM_ADMIN_CHAT_ID', 'label' => 'Admin Telegram Group Chat ID', 'type' => 'text', 'rules' => ['regex:/^-?\d+$/']],
    ];

    /**
     * Overlay stored settings on config('tuition.*'). Called at boot and right
     * after the admin saves the form. Safe when the table does not exist yet
     * (fresh install / php artisan migrate).
     */
    public static function applyToConfig(): void
    {
        foreach (self::stored() as $key => $value) {
            if ($value === null || trim((string) $value) === '') {
                continue;
            }

            config(['tuition.'.$key => $value]);
        }
    }

    /** @var array<string, string|null>|null */
    private static ?array $cache = null;

    /**
     * @return array<string, string|null>
     */
    public static function stored(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        try {
            self::$cache = PaymentSetting::query()
                ->get(['setting_key', 'setting_value'])
                ->mapWithKeys(fn (PaymentSetting $row) => [(string) $row->setting_key => $row->setting_value])
                ->all();
        } catch (Throwable) {
            return [];
        }

        return self::$cache;
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }

    public static function put(string $key, string $value, ?int $userId = null): void
    {
        PaymentSetting::query()->updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => $value, 'updated_by' => $userId]
        );

        self::flushCache();
    }

    public static function forget(string $key): void
    {
        PaymentSetting::query()->where('setting_key', $key)->delete();

        self::flushCache();
    }

    /**
     * Whether a value is currently effective (stored in DB or provided by .env).
     */
    public static function isConfigured(string $key): bool
    {
        return trim((string) config('tuition.'.$key)) !== '';
    }

    public static function isStored(string $key): bool
    {
        return array_key_exists($key, self::stored());
    }
}
