<?php

namespace App\Services\Tuition;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\TelegramChatLink;
use App\Models\TelegramLinkCode;
use App\Models\TelegramMessage;
use App\Models\UniversityStudent;
use App\Services\Telegram\TelegramClient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Telegram side of the flow:
 *  - /start deep-link codes that attach a parent/student chat to a student
 *  - "Send QR" (sendPhoto) with name, amount, invoice number and expiry
 *  - the webhook that consumes Telegram updates
 */
class TelegramLinkService
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly QrImageRenderer $qrRenderer,
        private readonly AuditLogger $audit,
    ) {}

    public function isConfigured(): bool
    {
        return $this->telegram->isConfigured();
    }

    public function botUsername(): string
    {
        return $this->telegram->botUsername();
    }

    /**
     * Reuses a still valid link code or creates a new one.
     */
    public function linkCodeForStudent(UniversityStudent $student, ?int $userId = null): TelegramLinkCode
    {
        $existing = TelegramLinkCode::query()
            ->where('student_id', $student->student_id)
            ->whereNull('used_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $linkCode = TelegramLinkCode::query()->create([
            'code' => $this->uniqueCode(),
            'student_id' => $student->student_id,
            'created_by' => $userId ?? (auth()->id() ? (int) auth()->id() : null),
            'expires_at' => now()->addHours(max(1, (int) config('tuition.telegram.link_code_ttl_hours', 72))),
        ]);

        $this->audit->log('telegram.link_code_created', 'telegram_link_codes', $linkCode->id, [
            'student_id' => $student->student_id,
        ], $userId);

        return $linkCode;
    }

    /**
     * @return array{code: string, url: ?string, expires_at: ?string}
     */
    public function deepLinkForStudent(UniversityStudent $student, ?int $userId = null): array
    {
        $linkCode = $this->linkCodeForStudent($student, $userId);

        return [
            'code' => $linkCode->code,
            'url' => $this->telegram->deepLink($linkCode->code),
            'expires_at' => $linkCode->expires_at?->toIso8601String(),
        ];
    }

    /**
     * @return Collection<int, TelegramChatLink>
     */
    public function linkedChats(int $studentId)
    {
        return TelegramChatLink::query()->where('student_id', $studentId)->get();
    }

    /**
     * "Send QR" button: sendPhoto with name, amount, invoice number, expiry.
     *
     * @return array{sent: int, total: int, skipped: bool, reason?: string}
     */
    public function sendQr(PaymentTransaction $transaction, ?int $userId = null): array
    {
        $transaction->loadMissing(['invoice.student']);
        $invoice = $transaction->invoice;

        if (! $invoice) {
            return ['sent' => 0, 'total' => 0, 'skipped' => true, 'reason' => 'invoice_missing'];
        }

        if (! $transaction->isPending()) {
            return ['sent' => 0, 'total' => 0, 'skipped' => true, 'reason' => 'transaction_not_pending'];
        }

        if (! $this->telegram->isConfigured()) {
            return ['sent' => 0, 'total' => 0, 'skipped' => true, 'reason' => 'telegram_not_configured'];
        }

        $links = $this->linkedChats((int) $invoice->student_id);

        if ($links->isEmpty()) {
            return ['sent' => 0, 'total' => 0, 'skipped' => true, 'reason' => 'no_linked_chat'];
        }

        try {
            $qrPath = $this->qrRenderer->absolutePath($transaction->qr_image_path);

            if (! $qrPath || ! is_file($qrPath)) {
                $relative = 'qr/'.$transaction->transaction_id.'-'.$transaction->gateway.'.png';
                $transaction->update(['qr_image_path' => $this->qrRenderer->store((string) $transaction->qr_payload, $relative)]);
                $qrPath = $this->qrRenderer->absolutePath($relative);
            }
        } catch (Throwable $e) {
            Log::error('QR image could not be rendered for Telegram', [
                'transaction_id' => $transaction->transaction_id,
                'error' => $e->getMessage(),
            ]);

            return ['sent' => 0, 'total' => $links->count(), 'skipped' => true, 'reason' => 'qr_render_failed'];
        }

        $caption = $this->qrCaption($invoice, $transaction);
        $sent = 0;

        foreach ($links as $link) {
            $result = $this->telegram->sendPhoto($link->chat_id, (string) $qrPath, $caption);

            TelegramMessage::query()->create([
                'invoice_id' => $invoice->invoice_id,
                'chat_id' => $link->chat_id,
                'type' => TelegramMessage::TYPE_QR_PHOTO,
                'telegram_message_id' => $result['result']['message_id'] ?? null,
                'status' => $result['ok'] ? 'sent' : 'failed',
                'error' => $result['ok'] ? null : mb_substr((string) $result['description'], 0, 500),
                'created_by' => $userId ?? (auth()->id() ? (int) auth()->id() : null),
            ]);

            if ($result['ok']) {
                $sent++;
            }
        }

        $this->audit->log('telegram.qr_sent', 'payment_transactions', $transaction->transaction_id, [
            'invoice_id' => $invoice->invoice_id,
            'sent' => $sent,
            'total' => $links->count(),
        ], $userId);

        return ['sent' => $sent, 'total' => $links->count(), 'skipped' => false];
    }

    public function qrCaption(Invoice $invoice, PaymentTransaction $transaction): string
    {
        $student = $invoice->student;
        $name = $student?->s_name_en ?: $student?->s_name_kh ?: ($student?->student_code ?? '—');
        $gateway = $transaction->gateway === PaymentTransaction::GATEWAY_PAYWAY ? 'ABA PayWay KHQR' : 'Bakong KHQR';

        return implode("\n", [
            '💳 <b>Tuition payment QR</b>',
            'Student: '.$this->escape($name).' ('.$this->escape((string) $student?->student_code).')',
            'Invoice: <code>'.$this->escape((string) $invoice->invoice_number).'</code>',
            'Amount: <b>'.number_format((float) $transaction->amount, 2).' '.$this->escape(strtoupper((string) $transaction->currency_code)).'</b>',
            'Expires: '.($transaction->expires_at?->format('d/m/Y H:i') ?? '—'),
            'Method: '.$gateway,
            '',
            'Open your banking app (Bakong / ABA Mobile), scan the QR and confirm the exact amount.',
        ]);
    }

    /**
     * Processes a Telegram update delivered to the webhook.
     */
    public function handleUpdate(array $update): void
    {
        $message = $update['message'] ?? $update['edited_message'] ?? null;

        if (! is_array($message)) {
            return;
        }

        $chatId = $message['chat']['id'] ?? null;
        if ($chatId === null) {
            return;
        }

        $text = trim((string) ($message['text'] ?? ''));
        $from = is_array($message['from'] ?? null) ? $message['from'] : [];
        $displayName = trim(($from['first_name'] ?? '').' '.($from['last_name'] ?? ''));

        if (! str_starts_with($text, '/start')) {
            if (str_starts_with($text, '/status') || str_starts_with($text, '/help')) {
                $this->replyStatus($chatId);
            }

            return;
        }

        $parts = preg_split('/\s+/', $text) ?: [];
        $code = trim((string) ($parts[1] ?? ''));

        if ($code === '') {
            $this->telegram->sendMessage(
                $chatId,
                '👋 Welcome! Ask the cashier for your tuition payment link, then open it to link this chat to your student record.'
            );

            return;
        }

        $linkCode = TelegramLinkCode::query()->with('student')->where('code', $code)->first();

        if (! $linkCode || ! $linkCode->isUsable()) {
            $this->telegram->sendMessage(
                $chatId,
                '⚠️ This link is invalid or has expired. Please ask the cashier for a new link.'
            );

            return;
        }

        TelegramChatLink::query()->updateOrCreate(
            ['chat_id' => $chatId],
            [
                'student_id' => $linkCode->student_id,
                'display_name' => $displayName !== '' ? mb_substr($displayName, 0, 200) : null,
                'username' => isset($from['username']) ? mb_substr((string) $from['username'], 0, 100) : null,
                'linked_at' => now(),
                'last_seen_at' => now(),
            ]
        );

        $linkCode->update(['used_at' => now()]);

        $student = $linkCode->student;
        $studentName = $student?->s_name_en ?: $student?->s_name_kh ?: 'student';

        $this->telegram->sendMessage(
            $chatId,
            '✅ This chat is now linked to <b>'.$this->escape((string) $studentName).'</b> ('
                .$this->escape((string) $student?->student_code).").\n"
                .'You will receive tuition QR codes here and the PDF receipt right after payment.'
        );

        $this->audit->log('telegram.linked', 'telegram_chat_links', null, [
            'chat_id' => $chatId,
            'student_id' => $linkCode->student_id,
        ]);
    }

    private function replyStatus(int|string $chatId): void
    {
        $link = TelegramChatLink::query()->with('student')->where('chat_id', $chatId)->first();

        if (! $link || ! $link->student) {
            $this->telegram->sendMessage($chatId, 'This chat is not linked yet. Ask the cashier for your tuition link.');

            return;
        }

        $student = $link->student;
        $name = $student->s_name_en ?: $student->s_name_kh ?: 'Student';

        $this->telegram->sendMessage(
            $chatId,
            '🔗 Linked to <b>'.$this->escape((string) $name).'</b> ('.$this->escape((string) $student->student_code).').'
        );
    }

    private function uniqueCode(): string
    {
        do {
            $code = strtoupper(Str::random(24));
        } while (TelegramLinkCode::query()->where('code', $code)->exists());

        return $code;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
