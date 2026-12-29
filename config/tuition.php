<?php

/*
|--------------------------------------------------------------------------
| Tuition Payments (Bakong KHQR / ABA PayWay / Cash)
|--------------------------------------------------------------------------
|
| Every secret in this file is read from the server environment only. Nothing
| here is ever sent to the browser: the browser only receives the KHQR payload
| string, the QR image and the invoice amounts computed on the server.
|
*/

return [

    'currency' => [
        'default' => 'USD',
        // Number of riel per 1 USD, used when a fee is charged in KHR.
        'khr_per_usd' => (float) env('TUITION_KHR_RATE', 4100),
        // Fee types store their default amount in this currency.
        'base' => 'USD',
    ],

    'invoice' => [
        'prefix' => env('TUITION_INVOICE_PREFIX', 'INV'),
        'receipt_prefix' => env('TUITION_RECEIPT_PREFIX', 'RCPT'),
        'discount_max_percent' => (int) env('TUITION_MAX_DISCOUNT_PERCENT', 100),
    ],

    /*
    | Tuition fee plans selectable by the student in the self-service portal
    | (/student/tuition) and by the cashier in the POS (/tuition/pos):
    | semester 1, semester 2 or 1 full year ONLY.
    |
    | There are NO prices here: every amount is set in Admin → ឆ្នាំសិក្សា និងថ្លៃសិក្សា
    | (/admin/terms) → «តម្លៃតាមជំនាញ / ថ្នាក់ (USD)» and read per student
    | (class → program (major) → default). An unset price means "not set yet":
    | the option is disabled in the portal and the server rejects it.
    */
    'fee_plans' => [
        'SEM1' => ['group' => 'plan', 'label' => 'ថ្លៃសិក្សា ឆមាសទី១', 'default_amount' => 0],
        'SEM2' => ['group' => 'plan', 'label' => 'ថ្លៃសិក្សា ឆមាសទី២', 'default_amount' => 0],
        'YEAR' => ['group' => 'plan', 'label' => 'ថ្លៃសិក្សា ១ ឆ្នាំ', 'default_amount' => 0],
    ],

    /*
    | Due-date reminders sent to the student's linked Telegram chats.
    */
    'alerts' => [
        'enabled' => (bool) env('TUITION_ALERTS_ENABLED', true),
        // Remind this many days before the due date (overdue invoices are always included).
        'days_before' => (int) env('TUITION_ALERT_DAYS_BEFORE', 3),
        // Never remind the same invoice twice inside this window.
        'repeat_hours' => (int) env('TUITION_ALERT_REPEAT_HOURS', 20),
        'schedule_time' => env('TUITION_ALERT_TIME', '08:00'),
        // The signed pay link inside a reminder stays valid this many days.
        'link_days' => (int) env('TUITION_ALERT_LINK_DAYS', 7),
    ],

    /*
    | Student self-service payment portal (/student/tuition).
    */
    'self_service' => [
        'enabled' => (bool) env('TUITION_SELF_SERVICE', true),
        // A self-service invoice stays payable until the end of this many days.
        'invoice_expiry_days' => (int) env('TUITION_SELF_SERVICE_DAYS', 7),
        // Lifetime of each generated QR (the student can generate a new one).
        'qr_minutes' => (int) env('TUITION_SELF_SERVICE_QR_MINUTES', 15),
    ],

    /*
    | Student access control: a student may only use the system while a paid
    | period (semester 1 / semester 2 / full year) or an admin temporary grant
    | is active. Admin sets the grace days and gets Telegram reminders this
    | many days before a paid period ends.
    */
    'access' => [
        'enabled' => (bool) env('TUITION_ACCESS_ENABLED', true),
        // Days after a paid period ends during which the student keeps access.
        'grace_days' => (int) env('TUITION_GRACE_DAYS', 0),
        // Telegram reminder before a paid period expires (7 days by default).
        'reminder_days_before' => (int) env('TUITION_ACCESS_REMINDER_DAYS', 7),
        'alerts_enabled' => (bool) env('TUITION_ACCESS_ALERTS', true),
        // Never remind the same student twice inside this window.
        'repeat_hours' => (int) env('TUITION_ACCESS_REPEAT_HOURS', 20),
        'schedule_time' => env('TUITION_ACCESS_ALERT_TIME', '08:00'),
        // Page a student without active access is sent to.
        'pay_route' => 'student.access.required',
    ],

    'qr' => [
        // How long a dynamic QR / pending invoice stays valid.
        'expiry_minutes' => (int) env('TUITION_QR_EXPIRY_MINUTES', 15),
        // The cashier screen polls the backend at this interval.
        'poll_interval_ms' => (int) env('TUITION_QR_POLL_MS', 4000),
        // Image size (pixels) of the server rendered QR PNG.
        'image_size' => (int) env('TUITION_QR_IMAGE_SIZE', 640),
    ],

    /*
    | Payment method names as stored in `payment_methods`.
    | They are resolved to ids at runtime, so no id is hard-coded.
    */
    'methods' => [
        'cash' => env('TUITION_METHOD_CASH', 'Cash'),
        'bakong' => env('TUITION_METHOD_BAKONG', 'Bakong KHQR'),
        'payway' => env('TUITION_METHOD_PAYWAY', 'ABA PayWay'),
    ],

    'statuses' => [
        'pending' => 'Pending',
        'partial' => 'Partial',
        'paid' => 'Paid',
        'overdue' => 'Overdue',
        'cancelled' => 'Cancelled',
    ],

    'bakong' => [
        'enabled' => (bool) env('BAKONG_ENABLED', true),
        // production | sit
        'environment' => env('BAKONG_ENV', 'production'),
        // Optional explicit override (e.g. https://sit-api-bakong.nbc.gov.kh)
        'base_url' => env('BAKONG_BASE_URL'),
        // Bakong Open API JWT token (renewed automatically, see bakong:renew-token)
        'token' => env('BAKONG_TOKEN'),
        // Email registered on https://api-bakong.nbc.gov.kh/register (used to renew the token)
        'email' => env('BAKONG_EMAIL'),
        // Bakong account that receives tuition payments, e.g. school@abaa
        'account_id' => env('BAKONG_ACCOUNT_ID'),
        'merchant_name' => env('BAKONG_MERCHANT_NAME', env('APP_NAME', 'School')),
        'merchant_city' => env('BAKONG_MERCHANT_CITY', 'Phnom Penh'),
        // Merchant category code: 8211 = Schools, 8220 = Universities and colleges
        'merchant_category_code' => env('BAKONG_MERCHANT_CATEGORY_CODE', '8211'),
        // Renew the token when it expires within this many seconds.
        'renew_before_seconds' => (int) env('BAKONG_RENEW_BEFORE_SECONDS', 86400),
        'timeout' => (int) env('BAKONG_TIMEOUT', 20),
    ],

    'payway' => [
        'enabled' => (bool) env('PAYWAY_ENABLED', true),
        // khqrpay   = KHQRPay / ABA Pay KHQRcc (https://anajakpay.com/api) — default
        // abapayway = official ABA PayWay (https://developer.payway.com.kh)
        'provider' => env('PAYWAY_PROVIDER', 'khqrpay'),
        // KHQRPay (ABA Pay KHQRcc) credentials — fill from Admin → Payment Settings or .env
        'khqrpay' => [
            'base_url' => env('KHQRPAY_BASE_URL'),
            'profile_id' => env('KHQRPAY_PROFILE_ID'),
            'secret_key' => env('KHQRPAY_SECRET_KEY'),
        ],
        // sandbox | production (official ABA PayWay only)
        'environment' => env('PAYWAY_ENV', 'sandbox'),
        'base_url' => env('PAYWAY_BASE_URL'),
        'merchant_id' => env('PAYWAY_MERCHANT_ID'),
        // "public key" provided by ABA Bank. Secret: never expose to the browser.
        'api_key' => env('PAYWAY_API_KEY'),
        'payment_option' => env('PAYWAY_PAYMENT_OPTION', 'abapay_khqr'),
        'qr_image_template' => env('PAYWAY_QR_TEMPLATE', 'template1'),
        'lifetime_minutes' => (int) env('PAYWAY_LIFETIME_MINUTES', 15),
        // PayWay caps tran_id at 20 characters.
        'tran_id_prefix' => env('PAYWAY_TRAN_ID_PREFIX', 'TU'),
        'timeout' => (int) env('PAYWAY_TIMEOUT', 20),
    ],

    'telegram' => [
        'enabled' => (bool) env('TELEGRAM_ENABLED', true),
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'bot_username' => env('TELEGRAM_BOT_USERNAME'),
        // Echoed back by Telegram in X-Telegram-Bot-Api-Secret-Token
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        // Group chats that receive a copy of every paid receipt / admin alerts
        'cashier_chat_id' => env('TELEGRAM_CASHIER_CHAT_ID'),
        'admin_chat_id' => env('TELEGRAM_ADMIN_CHAT_ID'),
        'timeout' => (int) env('TELEGRAM_TIMEOUT', 20),
        // Deep link payload (student link code) lifetime in hours.
        'link_code_ttl_hours' => (int) env('TELEGRAM_LINK_TTL_HOURS', 72),
    ],

    'receipt' => [
        'organization' => env('RECEIPT_ORG_NAME', env('APP_NAME', 'School')),
        'organization_kh' => env('RECEIPT_ORG_NAME_KH'),
        'address' => env('RECEIPT_ADDRESS'),
        'phone' => env('RECEIPT_PHONE'),
        'email' => env('RECEIPT_EMAIL'),
        'footer' => env('RECEIPT_FOOTER', 'Thank you for your payment.'),
        // Where generated PDFs/QR PNGs are written (relative to storage/app/private).
        'disk_path' => 'receipts',
    ],

];
