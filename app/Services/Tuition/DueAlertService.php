<?php

namespace App\Services\Tuition;

use App\Models\Invoice;
use App\Models\TelegramChatLink;
use App\Models\TelegramMessage;
use App\Services\Telegram\TelegramClient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\URL;

/**
 * "ថ្ងៃបង់លុយ" reminders: finds open invoices that are due soon (or overdue)
 * and sends a Telegram message with a signed pay link to every chat linked to
 * the student (parent or student). Each invoice is reminded at most once per
 * `tuition.alerts.repeat_hours` window (invoices.reminded_at).
 */
class DueAlertService
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly TuitionCatalog $catalog,
        private readonly AuditLogger $audit,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) config('tuition.alerts.enabled', true);
    }

    public function windowDays(): int
    {
        return max(0, (int) config('tuition.alerts.days_before', 3));
    }

    /**
     * Open, payable invoices due within the alert window or already overdue.
     *
     * @return Collection<int, Invoice>
     */
    public function dueInvoices(): Collection
    {
        $deadline = now()->startOfDay()->addDays($this->windowDays())->toDateString();

        return Invoice::query()
            ->with(['student', 'feeType'])
            ->whereIn('status_id', $this->catalog->openStatusIds())
            ->whereNull('paid_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $deadline)
            ->where(function ($query) {
                // Legacy invoices never expire; POS session invoices expire after
                // 15 minutes (abandoned sessions are ignored); self-service
                // invoices stay payable for days.
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderBy('due_date')
            ->orderBy('invoice_id')
            ->get();
    }

    /**
     * @return array{invoices: int, sent: int, failed: int, skipped: int, already_reminded: int, reason: ?string}
     */
    public function send(bool $force = false): array
    {
        $summary = ['invoices' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'already_reminded' => 0, 'reason' => null];

        if (! $this->isEnabled()) {
            $summary['reason'] = 'alerts_disabled';

            return $summary;
        }

        if (! $this->telegram->isConfigured()) {
            $summary['reason'] = 'telegram_not_configured';

            return $summary;
        }

        $repeatHours = max(1, (int) config('tuition.alerts.repeat_hours', 20));
        $invoices = $this->dueInvoices();
        $summary['invoices'] = $invoices->count();

        foreach ($invoices as $invoice) {
            if (! $force && $invoice->reminded_at && $invoice->reminded_at->gt(now()->subHours($repeatHours))) {
                $summary['already_reminded']++;

                continue;
            }

            $links = TelegramChatLink::query()->where('student_id', $invoice->student_id)->get();

            if ($links->isEmpty()) {
                $summary['skipped']++;

                continue;
            }

            $text = $this->message($invoice);
            $sent = 0;

            foreach ($links as $link) {
                $result = $this->telegram->sendMessage($link->chat_id, $text);

                TelegramMessage::query()->create([
                    'invoice_id' => $invoice->invoice_id,
                    'chat_id' => $link->chat_id,
                    'type' => TelegramMessage::TYPE_DUE_REMINDER,
                    'telegram_message_id' => $result['result']['message_id'] ?? null,
                    'status' => $result['ok'] ? 'sent' : 'failed',
                    'error' => $result['ok'] ? null : mb_substr((string) $result['description'], 0, 500),
                ]);

                if ($result['ok']) {
                    $sent++;
                } else {
                    $summary['failed']++;
                }
            }

            if ($sent === 0) {
                $summary['skipped']++;

                continue;
            }

            $invoice->update(['reminded_at' => now(), 'updated_at' => now()]);
            $summary['sent']++;

            $this->audit->log('alert.due_reminder_sent', 'invoices', $invoice->invoice_id, [
                'chats' => $links->count(),
                'due_date' => $invoice->due_date?->toDateString(),
                'days_left' => $this->daysLeft($invoice),
            ]);
        }

        return $summary;
    }

    /**
     * Negative = overdue, 0 = due today.
     */
    public function daysLeft(Invoice $invoice): int
    {
        if (! $invoice->due_date) {
            return 0;
        }

        return (int) round(now()->startOfDay()->diffInDays($invoice->due_date->copy()->startOfDay(), false));
    }

    public function message(Invoice $invoice): string
    {
        $student = $invoice->student;
        $name = $student?->s_name_kh ?: $student?->s_name_en ?: (string) $student?->student_code;
        $days = $this->daysLeft($invoice);

        $status = $days < 0
            ? '⚠️ ហួសកំណត់ '.abs($days).' ថ្ងៃ'
            : ($days === 0 ? '📅 កំណត់បង់ថ្ងៃនេះ' : '📅 សល់ '.$days.' ថ្ងៃ');

        $payUrl = URL::temporarySignedRoute(
            'tuition.pay',
            now()->addDays(max(1, (int) config('tuition.alerts.link_days', 7))),
            ['invoice' => $invoice->invoice_id]
        );

        return implode("\n", [
            '⏰ <b>រំលឹកការបង់ប្រាក់សិក្សា / Tuition payment reminder</b>',
            'និស្សិត: '.$this->escape($name).' ('.$this->escape((string) $student?->student_code).')',
            'វិក្កយបត្រ: <code>'.$this->escape((string) $invoice->invoice_number).'</code>',
            'ប្រភេទថ្លៃ: '.$this->escape((string) ($invoice->feeType?->fee_type_name ?? '—')),
            'ចំនួនទឹកប្រាក់: <b>'.number_format((float) $invoice->net_amount, 2).' '.$this->escape(strtoupper((string) ($invoice->currency_code ?: 'USD'))).'</b>',
            'ថ្ងៃកំណត់បង់: '.($invoice->due_date?->format('d/m/Y') ?? '—').' ('.$status.')',
            '',
            '👉 បង់ប្រាក់តាម QR: '.$payUrl,
            '👉 ឬចូលគណនីរបស់អ្នក: '.route('student.tuition.index'),
        ]);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
