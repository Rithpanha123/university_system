<?php

namespace App\Http\Controllers;

use App\Models\BakongToken;
use App\Services\Bakong\BakongClient;
use App\Services\Payway\PaywayClient;
use App\Services\Telegram\TelegramClient;
use App\Services\Tuition\AuditLogger;
use App\Services\Tuition\PaymentSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Admin-only payment settings: Bakong, ABA PayWay, Telegram bot and the
 * cashier/admin Telegram group chat ids. Values are stored encrypted in
 * `payment_settings` and override .env (see PaymentSettings::applyToConfig()).
 */
class TuitionSettingsController extends Controller
{
    public function __construct(
        private readonly BakongClient $bakong,
        private readonly PaywayClient $payway,
        private readonly TelegramClient $telegram,
        private readonly AuditLogger $audit,
    ) {}

    public function index()
    {
        $token = BakongToken::latestValid();
        $secret = trim((string) config('tuition.telegram.webhook_secret'));

        return view('layouts.tuition.settings', [
            'fields' => PaymentSettings::FIELDS,
            'stored' => PaymentSettings::stored(),
            'status' => [
                'bakong_missing' => $this->bakong->missingConfiguration(),
                'payway_missing' => $this->payway->missingConfiguration(),
                'telegram_missing' => $this->telegramMissing(),
                'token_expires_at' => $token?->expires_at,
                'webhook_url' => $secret !== '' ? route('telegram.webhook', ['secret' => $secret]) : null,
                'cashier_chat_id' => trim((string) config('tuition.telegram.cashier_chat_id')),
                'admin_chat_id' => trim((string) config('tuition.telegram.admin_chat_id')),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [
            'settings' => ['nullable', 'array'],
            'clear' => ['nullable', 'array'],
        ];
        $attributes = [];

        foreach (PaymentSettings::FIELDS as $key => $meta) {
            $formKey = $this->formKey($key);
            $attributes['settings.'.$formKey] = $meta['label'];

            $rules['settings.'.$formKey] = $meta['type'] === 'select'
                ? ['nullable', 'string', Rule::in(array_keys($meta['options']))]
                : array_merge(['nullable', 'string'], $meta['rules'] ?? ['max:500']);
        }

        $validated = $request->validate($rules, [], $attributes);

        $values = $validated['settings'] ?? [];
        $clear = $validated['clear'] ?? [];
        $userId = Auth::id() ? (int) Auth::id() : null;

        $changed = [];
        $cleared = [];

        foreach (PaymentSettings::FIELDS as $key => $meta) {
            $formKey = $this->formKey($key);
            $input = trim((string) ($values[$formKey] ?? ''));
            $isClear = ! empty($clear[$formKey]);
            $isSecret = ! empty($meta['secret']);

            if ($isClear) {
                if (PaymentSettings::isStored($key)) {
                    PaymentSettings::forget($key);
                    $cleared[] = $key;
                }

                continue;
            }

            // A blank secret field keeps the stored secret.
            if ($isSecret && $input === '') {
                continue;
            }

            if ($input === '') {
                if (PaymentSettings::isStored($key)) {
                    PaymentSettings::forget($key);
                    $cleared[] = $key;
                }

                continue;
            }

            PaymentSettings::put($key, $input, $userId);
            $changed[] = $key;
        }

        PaymentSettings::applyToConfig();

        $this->audit->log('settings.updated', 'payment_settings', null, [
            'changed' => $changed,
            'cleared' => $cleared,
        ], $userId);

        return redirect()
            ->route('tuition.settings.index')
            ->with('success', 'បានរក្សាទុកការកំណត់ដោយជោគជ័យ។');
    }

    public function renewBakongToken(): JsonResponse
    {
        try {
            $this->bakong->renewToken();
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $token = BakongToken::latestValid();

        $this->audit->log('settings.bakong_renewed', 'bakong_tokens', $token?->id, [
            'expires_at' => $token?->expires_at?->toIso8601String(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Bakong token renewed.',
            'expires_at' => $token?->expires_at?->toIso8601String(),
        ]);
    }

    public function testTelegram(): JsonResponse
    {
        if (! $this->telegram->isConfigured()) {
            return response()->json(['ok' => false, 'message' => 'Telegram bot token is not configured.'], 422);
        }

        $targets = array_filter([
            'cashier' => trim((string) config('tuition.telegram.cashier_chat_id')),
            'admin' => trim((string) config('tuition.telegram.admin_chat_id')),
        ], fn ($chatId) => $chatId !== '');

        if ($targets === []) {
            return response()->json(['ok' => false, 'message' => 'Set the cashier or admin group chat id first.'], 422);
        }

        $results = [];

        foreach ($targets as $role => $chatId) {
            $result = $this->telegram->sendMessage(
                $chatId,
                '✅ <b>Test message</b> from '.e((string) config('app.name')).' tuition payments ('.strtoupper($role).' group).'
            );

            $results[$role] = [
                'chat_id' => $chatId,
                'ok' => $result['ok'],
                'error' => $result['description'],
            ];
        }

        $this->audit->log('settings.test_telegram', 'payment_settings', null, $results);

        return response()->json([
            'ok' => collect($results)->every(fn ($row) => $row['ok']),
            'results' => $results,
        ]);
    }

    private function formKey(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    /**
     * @return array<int, string>
     */
    private function telegramMissing(): array
    {
        $checks = [
            'TELEGRAM_BOT_TOKEN' => 'telegram.bot_token',
            'TELEGRAM_BOT_USERNAME' => 'telegram.bot_username',
            'TELEGRAM_WEBHOOK_SECRET' => 'telegram.webhook_secret',
            'TELEGRAM_CASHIER_CHAT_ID' => 'telegram.cashier_chat_id',
            'TELEGRAM_ADMIN_CHAT_ID' => 'telegram.admin_chat_id',
        ];

        $missing = [];

        foreach ($checks as $env => $key) {
            if (trim((string) config('tuition.'.$key)) === '') {
                $missing[] = $env;
            }
        }

        return $missing;
    }
}
