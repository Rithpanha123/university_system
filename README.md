<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Google sign-in and password recovery

Google sign-in requires a verified Google email. Existing active users can sign in directly; new users complete the account request form with their name, phone number, and student/staff account type. The account stays unavailable until an administrator approves it from **Account → Registration Requests**. Approval requires an active matching Student or Staff role.

1. Create a Google OAuth web client and add `http://127.0.0.1:8000/auth/google/callback` as an authorized redirect URI.
2. Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI` in `.env`. The redirect URI must exactly match the URI configured in Google Cloud.
3. Configure an SMTP mailer in `.env` (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, and `MAIL_FROM_ADDRESS`) for password reset codes to reach inboxes. The default `MAIL_MAILER=log` writes email content to the application log instead of delivering it.
4. On an existing database imported from the SQL schema, apply the registration request and OTP table migrations with:

   ```bash
   php artisan migrate --path=database/migrations/2026_12_21_000002_create_account_registration_requests_table.php
   php artisan migrate --path=database/migrations/2026_12_21_000001_create_password_reset_otps_table.php
   ```

Reset codes expire after 10 minutes and can only be used once.

## Class-based student scores

The class-based score workflow uses class/course/semester enrollments from `student_courses`. Before deploying, back up the database, then apply only the additive workflow migration to an existing installation:

```bash
php artisan migrate --path=database/migrations/2026_12_24_000001_add_class_grade_workflow_fields.php
php artisan migrate --path=database/migrations/2026_12_24_000002_update_default_class_score_weights.php
```

The migration keeps existing score rows and adds optional class/submission data, a class study shift, and per-class/course/semester weight settings. Assign the instructor to the class using `instructor_id`; the teacher account email must match `instructors.email`. Student accounts are matched to `university_students.email`, and students without a matching record cannot view scores. New offerings use default weights of 15/20/20/45 unless an administrator changes them; weights must total 100%. Existing offering weights and submitted grades are preserved when defaults change. Submitted grades remain locked until an administrator reopens them.

## Tuition payments — Bakong KHQR, ABA PayWay KHQR, Cash, Telegram

Cashier flow: search student → system lists unpaid fees → cashier selects items, discount, USD/KHR,
payment method → server creates a pending invoice + dynamic QR (exact amount, invoice number,
countdown) → QR shown on screen or sent to Telegram → the backend polls the gateway and flips the
invoice to **PAID** on its own → receipt (80mm / A5 / PDF) is generated and sent to Telegram.

### Database schema (additive migrations, `2026_12_27_*`)

| Table | Purpose |
| --- | --- |
| `invoices` (+ columns) | `currency_code`, `exchange_rate`, `payment_method`, `net_amount_usd`, `expires_at`, `paid_at`, `notes`, `cancel_reason`, `updated_at`, `updated_by` |
| `invoice_items` (new) | line items of a consolidated invoice: `invoice_id`, `fee_type_id`, `source_invoice_id` (legacy fee invoice that gets settled), `description`, `quantity`, `unit_amount`, `amount`, `amount_usd` |
| `payment_transactions` (new) | one row per QR attempt: `gateway` (bakong/payway/cash), `tran_id`, `md5`, `qr_payload`, `qr_image_path`, `deep_link`, `amount`, `currency_code`, `status` (pending/paid/expired/failed/cancelled), `expires_at`, `paid_at`, `verified_at`, `gateway_ref`, `gateway_response` |
| `payments` (+ columns) | `transaction_id` → `payment_transactions`, `receipt_pdf_path`, `receipt_sent_at` |
| `bakong_tokens` (new) | encrypted Bakong Open API JWT + `expires_at` for automatic renewal |
| `telegram_link_codes` (new) | one-time `/start` deep-link codes per student |
| `telegram_chat_links` (new) | `chat_id` ↔ `student_id` links created by the bot |
| `telegram_messages` (new) | log of QR photos / receipts sent (status, Telegram message id, error) |
| `audit_logs` (+ column) | `details` JSON for invoice/transaction/payment/report events |
| `payment_methods` (+ rows) | `Bakong KHQR`, `ABA PayWay` (resolved by name in `config/tuition.php`, no hard-coded ids) |

Apply only the new migrations on an existing database (back it up first):

```bash
php artisan migrate --path=database/migrations/2026_12_27_000001_create_invoice_items_table.php
php artisan migrate --path=database/migrations/2026_12_27_000002_create_payment_transactions_table.php
php artisan migrate --path=database/migrations/2026_12_27_000003_add_tuition_columns_to_invoices_and_payments.php
php artisan migrate --path=database/migrations/2026_12_27_000004_create_bakong_tokens_table.php
php artisan migrate --path=database/migrations/2026_12_27_000005_create_telegram_tables.php
php artisan migrate --path=database/migrations/2026_12_27_000006_add_tuition_payment_methods.php
```

### Packages

`chillerlan/php-qrcode` (server-side QR PNG), `dompdf/dompdf` (receipt PDF), `openspout/openspout` (Excel export).
All three are required in `composer.json`; run `composer install` after pulling.

### Environment

Copy the `Tuition payments` block from `.env.example` into `.env` and fill in the secrets:

- **Tuition**: `TUITION_KHR_RATE` (riel per USD), `TUITION_QR_EXPIRY_MINUTES`, `TUITION_QR_POLL_MS`,
  `TUITION_METHOD_CASH|BAKONG|PAYWAY` (names in `payment_methods`).
- **Bakong**: `BAKONG_ENV` (`sit` or `production`), `BAKONG_TOKEN` (initial JWT),
  `BAKONG_EMAIL` (registered on https://api-bakong.nbc.gov.kh/register — used to renew the token),
  `BAKONG_ACCOUNT_ID` (e.g. `school@abaa`), `BAKONG_MERCHANT_NAME`, `BAKONG_MERCHANT_CITY`,
  `BAKONG_MERCHANT_CATEGORY_CODE` (`8211` schools / `8220` universities).
  Tokens are renewed automatically (before expiry, and once on an `Unauthorized` reply) and stored encrypted in `bakong_tokens`.
  Manual renewal: `php artisan bakong:renew-token`.
- **ABA PayWay**: `PAYWAY_ENV` (`sandbox` → `https://checkout-sandbox.payway.com.kh`, `production` → `https://checkout.payway.com.kh`),
  `PAYWAY_MERCHANT_ID`, `PAYWAY_API_KEY` (the “public key” used for HMAC-SHA512),
  `PAYWAY_QR_TEMPLATE` (`template1`), `PAYWAY_LIFETIME_MINUTES`.
- **Telegram**: `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME` (without `@`), `TELEGRAM_WEBHOOK_SECRET`,
  `TELEGRAM_LINK_TTL_HOURS`.
- **Receipt**: `RECEIPT_ORG_NAME`, `RECEIPT_ORG_NAME_KH`, `RECEIPT_ADDRESS`, `RECEIPT_PHONE`, `RECEIPT_EMAIL`, `RECEIPT_FOOTER`.

After editing `.env`: `php artisan config:clear`.

### Admin → Payment Settings (no need to edit `.env`)

Admins can fill every payment credential from the UI: **គ្រប់គ្រង → ប័ណ្ណទូទាត់ → ការកំណត់បង់ប្រាក់ (Bakong/PayWay/Telegram)** or `/tuition/settings`.

- Stored **encrypted** in `payment_settings` (migration `2026_12_27_000007_create_payment_settings_table`) and overlaid on `config/tuition.php` at boot
  (`App\Services\Tuition\PaymentSettings::applyToConfig()`), so DB values win over `.env`; `.env` stays the fallback.
- Fields: Bakong (environment, account id, email, token, merchant name/city/MCC), ABA PayWay (environment, merchant id, API key),
  Telegram (bot token, bot username, webhook secret, **cashier group chat id**, **admin group chat id**).
- Secret fields (`BAKONG_TOKEN`, `PAYWAY_API_KEY`, `TELEGRAM_BOT_TOKEN`, `TELEGRAM_WEBHOOK_SECRET`) are **never echoed back**:
  the page only shows `SAVED`/`EMPTY`. Leaving the input blank keeps the stored value; tick *លុបចោល* to delete it.
- Buttons on the same page: **Renew Bakong token** (uses the saved `BAKONG_EMAIL`), **Send test message** and **Register webhook** (Telegram).
- Only `Admin/Administrator/រដ្ឋបាល` can open or save the page; every change is written to `audit_logs` (`settings.updated`, `settings.bakong_renewed`, `settings.test_telegram`) — secret values are never logged.
- Telegram groups: once `TELEGRAM_CASHIER_CHAT_ID` / `TELEGRAM_ADMIN_CHAT_ID` are set, every PAID payment also sends the receipt PDF to those
  groups (`receipt.sent_staff_groups`), and amount/currency mismatches or duplicate payments send an alert to the **admin** group.
  To find a group's chat id: add the bot to the group, send a message, then read the negative id (e.g. `-1001234567890`) from `@userinfobot` or `getUpdates`.

> **Missing credentials are visible, not hidden:** while `BAKONG_ACCOUNT_ID` / `BAKONG_TOKEN|BAKONG_EMAIL` or
> `PAYWAY_MERCHANT_ID` / `PAYWAY_API_KEY` are empty, the cashier screen still lets you select Bakong KHQR / ABA PayWay,
> shows a **SETUP NEEDED** badge, and lists the exact keys to fill in. Clicking *Create invoice & show QR* then returns
> that message and **no invoice is created** (the check runs before the invoice insert).
>
> To get credentials:
> - **Bakong**: register the email at https://api-bakong.nbc.gov.kh/register, set `BAKONG_EMAIL` + `BAKONG_ACCOUNT_ID`
>   (your `name@bank` receiving account) and run `php artisan bakong:renew-token` (or paste a JWT into `BAKONG_TOKEN`).
> - **ABA PayWay (sandbox)**: sign up at https://sandbox.payway.com.kh/register-sandbox/, then set the emailed
>   `PAYWAY_MERCHANT_ID` and `PAYWAY_API_KEY` with `PAYWAY_ENV=sandbox`.

### Bakong KHQR

- `App\Services\Tuition\KhqrPayload` builds the dynamic KHQR string locally (TLV tags 00, 01, 29, 52, 53, 54, 58, 59, 60, 62, 99, 63 with CRC-16/CCITT-FALSE) and computes `md5($khqr)` — verified against the official `bakong-khqr` SDK test vector.
- `App\Services\Bakong\BakongClient` calls `POST {base}/v1/check_transaction_by_md5` with a Bearer token, renews the token
  through `POST {base}/v1/renew_token` (`{ "email": ... }`) when it is missing/expiring or when the API answers
  `errorCode 6` / `Unauthorized`, and retries the same request once. Base URLs: `https://api-bakong.nbc.gov.kh` (production)
  and `https://sit-api-bakong.nbc.gov.kh` (SIT).
- The cashier screen polls `GET /tuition/transactions/{transaction}/status` every `TUITION_QR_POLL_MS` (default 4 s);
  the server calls the gateway on every poll and expires the QR when the timer runs out.
- Scheduler (`php artisan schedule:work` or cron `schedule:run`) runs `tuition:reconcile` every minute, so a payment is
  still captured (and the Telegram receipt sent) if the cashier closed the browser. `bakong:renew-token` runs nightly.

### ABA PayWay

- `App\Services\Payway\PaywayClient::generateKhqr()` sends `POST /api/payment-gateway/v1/payments/generate-qr` with
  `payment_option=abapay_khqr`, a unique `tran_id` (≤ 20 characters) and the official HMAC-SHA512 hash over
  `req_time, merchant_id, tran_id, amount, items, first_name, last_name, email, phone, purchase_type, payment_option, callback_url, return_deeplink, currency, custom_fields, return_params, payout, lifetime, qr_image_template, credit_narration, debit_narration, extra_response_fields`.
  `items` and `callback_url` are Base64-encoded, exactly as documented at https://developer.payway.com.kh/aba-qr-api/qr-api.
- `callback_url` = `/tuition/webhooks/payway`. The pushback body is **never trusted**: it only identifies the pending
  transaction by `tran_id`; the server then confirms with `POST /api/payment-gateway/v1/payments/check-transaction-2`
  (`payment_status = APPROVED`, amount and currency must match).
- Sandbox first (`PAYWAY_ENV=sandbox`), then set `PAYWAY_ENV=production` and the production keys in `.env` only.

### ABA Pay — KHQRPay (ABA Pay KHQRcc) + official ABA PayWay

The `payway` gateway (cashier button **🏦 ABA PayWay**) has two providers selected by `PAYWAY_PROVIDER` (also in Admin → Payment Settings):

**`khqrpay` (default) — KHQRPay / ABA Pay KHQRcc, https://anajakpay.com/api**

- Credentials: `KHQRPAY_PROFILE_ID` (the profile id in the dashboard URL) + `KHQRPAY_SECRET_KEY` (Dashboard → Settings).
  Your profile id is pre-filled in `.env`; paste the **Secret Key** in `.env` or in **Admin → Payment Settings**, then save.
- QR creation (server-to-server, form-encoded):
  `POST https://anajakpay.com/api/{profile_id}/payment-gateway/v1/payments/qr-api-khqrcc`
  with `transaction_id`, `amount` (USD, 2 decimals), `success_url` (= `/tuition/webhooks/khqrpay`),
  `remark` (`INV-… · STU-…`), `items` (base64) and
  `hash = sha1(secret + transaction_id + amount + success_url + remark)`.
  Response `data.qr` is the raw EMV KHQR string; the server renders the PNG itself (same QR shown on screen / sent to Telegram).
- Verification: `POST …/payments/check-transv2-khqrcc` with `transaction_id` and `hash = sha1(secret + transaction_id)`;
  `data.status = success` + `data.amount` → PAID (amount must match the invoice; USD only — KHR is rejected before any invoice is created).
  `429` responses respect `Retry-After` and keep the transaction pending.
- `success_url` / webhook: `GET|POST /tuition/webhooks/khqrpay`. The body is never trusted — it only identifies the pending
  transaction by `transaction_id`, then the server confirms with `check-transv2-khqrcc`. The customer sees a small
  “payment received / verifying” page (`layouts/tuition/khqrpay-done.blade.php`).
- Rate limits: the docs recommend polling every 3 s (we poll every `TUITION_QR_POLL_MS`, default 4 s) within the 50 req/min bucket.

**`abapayway` — official ABA PayWay** (https://developer.payway.com.kh): `PAYWAY_MERCHANT_ID` + `PAYWAY_API_KEY`,
`generate-qr` + `check-transaction-2`, `callback_url = /tuition/webhooks/payway` (unchanged, still available).

### Telegram

1. Create a bot with **@BotFather**, set `TELEGRAM_BOT_TOKEN` and `TELEGRAM_BOT_USERNAME`.
2. Set a random `TELEGRAM_WEBHOOK_SECRET`, expose the app over HTTPS and run `php artisan telegram:set-webhook`
   (or use **Admin → Tuition → Telegram → Register webhook**).
3. Cashier clicks **ភ្ជាប់ Telegram** (or **Send QR** for an unlinked student): the parent scans the
   `https://t.me/<bot>?start=<code>` QR/deep link. The webhook verifies the secret + one-time code and stores
   `chat_id ↔ student_id` in `telegram_chat_links`.
4. **Send QR** → `sendPhoto` with student name, amount, invoice number and expiry. **Share** → `https://t.me/share/url?...`
   with a temporary signed pay page (`/pay/{invoice}`) for people who have not linked the bot.
5. After payment → the PDF receipt is sent with `sendDocument` and `payments.receipt_sent_at` is stamped
   (retry from the paid panel or `POST /tuition/receipts/{payment}/telegram`).

### Roles, safety rules, audit

- Roles: **admin** (everything incl. reports + Telegram admin) and **cashier** (POS, invoices, receipts);
  `config/permissions.php` grants the cashier the `invoices`, `bills` and `tuition` modules.
- All API keys/tokens live in `.env` and are only used by server-side services; the browser receives only the QR
  string/PNG, amounts and signed URLs.
- **PAID is never set from a screenshot or the browser**: only `PaymentGatewayService::finalizePaid()` (after a gateway
  API confirmation) or the cashier’s explicit cash form can create a payment.
- Amount **and** currency must match the pending transaction (tolerance 0.01); mismatches mark the transaction `failed`
  and write `transaction.mismatch` to the audit log.
- Double payment guard: row locks (`lockForUpdate`) + “one payment per invoice”; a second confirmed transaction is
  logged as `transaction.duplicate_payment` and never creates a second receipt. Starting a new QR cancels the previous
  pending attempt for the same invoice.
- Audit log (`audit_logs` via `AuditLogger`): invoice created/cancelled, transaction created/failed/expired/mismatch/paid,
  payment cash/paid, receipt printed/sent, telegram linked/QR sent, webhook received, report exported.
- Webhooks (`/tuition/webhooks/payway`, `/telegram/webhook/{secret?}`) are CSRF-exempt in `bootstrap/app.php`;
  PayWay is confirmed by API call, Telegram requires `TELEGRAM_WEBHOOK_SECRET` (path and/or `X-Telegram-Bot-Api-Secret-Token`).

### Screens

- `/student/tuition` — **student self-service payment** (Student role, account linked to `university_students` by email):
  due-date alert banner, the three tuition plans **ឆមាសទី១ / ឆមាសទី២ / ១ ឆ្នាំ** (no add-ons),
  outstanding invoices (pay one / pay all), QR via ABA PayWay or Bakong KHQR, live countdown + polling, receipt print,
  payment history. Tuition plan amounts are always read from the current academic year's term prices
  (`term_prices` — class / program / default, set in `/admin/terms`), never from the browser.
- `/tuition/pos` — cashier POS: search by ID/code/name/phone/class, unpaid fees + **only the three tuition plans**
  (`SEM1` / `SEM2` / `YEAR`, carrying the student's own term price by class / program — the same amount as
  `/student/tuition`, and the server falls back to that price when no amount is typed), discount, USD/KHR,
  method, QR + countdown, Telegram/Share buttons, paid panel with 80mm/A5 print and PDF.
- `/tuition/invoices` — invoice list with receipt links, status filter and cancel.
- `/tuition/reports` — income by method/currency with daily, monthly and yearly (all-time) breakdowns, the list of
  students who paid in the selected range and the list of students who still owe (legacy invoices). Quick range buttons
  (today / this month / this year) + date pickers; Excel export (`type=income|paid|unpaid`).
- `/tuition/telegram` — bot status, webhook registration, deep-link generator, linked chats, recent messages (admin).
- `/tuition/settings` — gateways/Telegram (encrypted in `payment_settings`), set by the Admin only.
  The amounts students must pay are **not** set here any more — they come from `/admin/terms` (see below).
- `/pay/{invoice}` — signed public pay page (QR + countdown + auto refresh when paid) used by the Share link.

### Fee plans, due-date alerts, self-service

- Fee types are seeded by `2026_12_27_000008_add_tuition_fee_plans_and_reminders`: only the three semester
  plans `SEM1` (ឆមាសទី១), `SEM2` (ឆមាសទី២) and `YEAR` (១ ឆ្នាំ). The legacy fee types (Examination, Laboratory,
  Library, Other, Registration, Tuition Fee) and the old add-ons (`IDCARD`, `OTHER`) are removed by
  `2026_12_28_000004_keep_only_semester_tuition_fee_types`: unused rows are deleted, rows still referenced by
  an old invoice / invoice item / tuition rate are only deactivated (`is_active = 0`) so invoice history stays intact.
- The student portal and the POS sell **only** those three semester plans — there are no add-ons.
- The amounts students must pay for **ឆមាសទី១ / ឆមាសទី២ / ១ ឆ្នាំ** are set in
  **`/admin/terms` → «តម្លៃតាមជំនាញ / ថ្នាក់ (USD)»** (`term_prices`: default "all" → program (major) → class;
  a class price wins over the program price, which wins over the default). They are read per student, so
  students in different classes/majors can pay different amounts.
  An unset price (`0` / blank) means "not set": the plan is disabled in the student portal and the server rejects it.
  There is **no** amount setting on `/tuition/settings` any more (the old «ទឹកប្រាក់ត្រូវបង់» panel was removed).
- `php artisan tuition:due-alerts` (scheduled daily at `TUITION_ALERT_TIME`, default 08:00) reminds every linked
  Telegram chat (student/parent) about invoices **due within `TUITION_ALERT_DAYS_BEFORE` days or overdue**, with a signed
  `/pay/{invoice}` link and a link to `/student/tuition`. Each invoice is reminded once per `TUITION_ALERT_REPEAT_HOURS`
  (`invoices.reminded_at`; use `--force` to re-send). Messages are logged in `telegram_messages.type = due_reminder`.
- A student login is the `Student` role account whose `users.email` equals `university_students.email`
  (same convention as the attendance scan page). Self-service invoices get `notes = 'self-service'`, stay payable for
  `TUITION_SELF_SERVICE_DAYS` days (`expires_at` = due date) and each QR lives `TUITION_SELF_SERVICE_QR_MINUTES`;
  "បង្កើត QR ថ្មី" reuses the same pending invoice.

### Useful commands

```bash
php artisan migrate --path=database/migrations/2026_12_27_000001_create_invoice_items_table.php   # …000002…000008
php artisan bakong:renew-token          # renew the Bakong Open API token manually
php artisan telegram:set-webhook        # register the bot webhook (uses TELEGRAM_WEBHOOK_SECRET)
php artisan tuition:reconcile           # verify pending QR transactions once (scheduled every minute)
php artisan tuition:due-alerts          # send due-date reminders now (scheduled daily; add --force to re-send)
php artisan schedule:work               # run the scheduler locally (or cron: * * * * * php artisan schedule:run)
```

### Tests

```bash
php artisan test tests/Unit/KhqrPayloadTest.php
php artisan test tests/Feature/TuitionPaymentFlowTest.php
php artisan test tests/Feature/TuitionNotificationAndReportTest.php
php artisan test tests/Feature/TuitionReportsTest.php
php artisan test tests/Feature/StudentTuitionPortalTest.php
php artisan test tests/Feature/BakongTokenRenewalTest.php
```

The suite covers the official KHQR CRC vector, Bakong md5 polling → PAID, amount/currency mismatch rejection, PayWay hash
ordering + confirmation, cash settlement, double-charge prevention, KHR conversion, token renewal/retry, Telegram deep-link
linking, QR photo + PDF receipt delivery, daily/monthly/yearly income reports, the paid/unpaid student lists, the fee plan
fee types + term prices by class/program, the student self-service portal (semester plan QR, outstanding invoices,
ownership checks) and the due-date Telegram reminders.

### Official references

- Bakong Open API: https://api-bakong.nbc.gov.kh/document (token, `check_transaction_by_md5`, `renew_token`)
- KHQR payload format: official `bakong-khqr` SDK (TLV/CRC rules used by `KhqrPayload`)
- ABA PayWay: https://developer.payway.com.kh/aba-qr-api/qr-api and https://developer.payway.com.kh/ecommerce-checkout/check-transaction
- Telegram Bot API: https://core.telegram.org/bots/api (sendPhoto, sendDocument, deep linking)
