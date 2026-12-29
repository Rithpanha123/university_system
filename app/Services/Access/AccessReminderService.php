<?php

namespace App\Services\Access;

use App\Models\StudentAccessGrant;
use App\Models\StudentAccessPeriod;
use App\Models\TelegramChatLink;
use App\Models\TelegramMessage;
use App\Models\UniversityStudent;
use App\Services\Telegram\TelegramClient;
use App\Services\Tuition\AuditLogger;
use Illuminate\Support\Carbon;

/**
 * Telegram reminders sent N days before a paid period (or an admin temporary
 * grant) expires. Default is 7 days — config('tuition.access.reminder_days_before'),
 * editable by the Admin in Payment Settings.
 */
class AccessReminderService
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly StudentAccessService $access,
        private readonly AuditLogger $audit,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) config('tuition.access.alerts_enabled', true);
    }

    public function windowDays(): int
    {
        return $this->access->reminderDaysBefore();
    }

    public function message(UniversityStudent $student, Carbon $endsOn, string $label): string
    {
        $name = $student->s_name_kh ?: $student->s_name_en ?: (string) $student->student_code;
        $days = (int) round(now()->startOfDay()->diffInDays($endsOn->copy()->startOfDay(), false));

        return implode("\n", [
            '⏰ <b>រំលឹកថ្ងៃផុតកំណត់សិទ្ធិចូលប្រើ / Access expiry reminder</b>',
            'និស្សិត: '.$this->escape($name).' ('.$this->escape((string) $student->student_code).')',
            'កំណត់ត្រា: '.$this->escape($label),
            'ផុតកំណត់ថ្ងៃ: '.$endsOn->format('d/m/Y').' (សល់ '.max(0, $days).' ថ្ងៃ)',
            '',
            '👉 សូមបង់ប្រាក់បន្តដើម្បីរក្សាសិទ្ធិចូលប្រើ: '.route('student.tuition.index'),
        ]);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @return array{items: int, sent: int, failed: int, skipped: int, already_reminded: int, reason: ?string}
     */
    public function send(bool $force = false): array
    {
        $summary = ['items' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'already_reminded' => 0, 'reason' => null];

        if (! $this->isEnabled()) {
            $summary['reason'] = 'alerts_disabled';

            return $summary;
        }

        if (! $this->telegram->isConfigured()) {
            $summary['reason'] = 'telegram_not_configured';

            return $summary;
        }

        $days = $this->windowDays();

        if ($days <= 0) {
            $summary['reason'] = 'reminder_window_disabled';

            return $summary;
        }

        $today = now()->startOfDay();
        $deadline = $today->copy()->addDays($days)->toDateString();
        $repeatHours = max(1, (int) config('tuition.access.repeat_hours', 20));

        try {
            $periods = StudentAccessPeriod::query()
                ->with('student')
                ->where('status', StudentAccessPeriod::STATUS_ACTIVE)
                ->whereDate('ends_on', '>=', $today->toDateString())
                ->whereDate('ends_on', '<=', $deadline)
                ->get();

            $grants = StudentAccessGrant::query()
                ->with('student')
                ->whereNull('revoked_at')
                ->whereDate('ends_on', '>=', $today->toDateString())
                ->whereDate('ends_on', '<=', $deadline)
                ->get();
        } catch (\Throwable) {
            $summary['reason'] = 'access_tables_missing';

            return $summary;
        }

        $summary['items'] = $periods->count() + $grants->count();

        foreach ($periods as $period) {
            $this->remind(
                $period->student,
                $period->ends_on,
                $period->period === 'year' ? 'Full year' : ucfirst(str_replace('sem', 'Semester ', $period->period)),
                $period->reminded_at,
                $force,
                $repeatHours,
                fn () => $period->update(['reminded_at' => now(), 'updated_at' => now()]),
                $summary
            );
        }

        foreach ($grants as $grant) {
            $this->remind(
                $grant->student,
                $grant->ends_on,
                'Temporary access',
                $grant->reminded_at,
                $force,
                $repeatHours,
                fn () => $grant->update(['reminded_at' => now(), 'updated_at' => now()]),
                $summary
            );
        }

        return $summary;
    }

    /**
     * @param  array<string, int|string|null>  $summary
     */
    private function remind(
        ?UniversityStudent $student,
        Carbon $endsOn,
        string $label,
        ?Carbon $remindedAt,
        bool $force,
        int $repeatHours,
        callable $markReminded,
        array &$summary
    ): void {
        if (! $student) {
            $summary['skipped']++;

            return;
        }

        if (! $force && $remindedAt && $remindedAt->gt(now()->subHours($repeatHours))) {
            $summary['already_reminded']++;

            return;
        }

        $links = TelegramChatLink::query()->where('student_id', $student->student_id)->get();

        if ($links->isEmpty()) {
            $summary['skipped']++;

            return;
        }

        $text = $this->message($student, $endsOn, $label);
        $sent = 0;

        foreach ($links as $link) {
            $result = $this->telegram->sendMessage($link->chat_id, $text);

            TelegramMessage::query()->create([
                'chat_id' => $link->chat_id,
                'type' => TelegramMessage::TYPE_ACCESS_REMINDER,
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

            return;
        }

        $markReminded();
        $summary['sent']++;

        $this->audit->log('alert.access_expiry_sent', 'student_access_periods', $student->student_id, [
            'student_id' => $student->student_id,
            'period' => $label,
            'ends_on' => $endsOn->toDateString(),
            'days_left' => (int) round(now()->startOfDay()->diffInDays($endsOn->copy()->startOfDay(), false)),
            'chats' => $links->count(),
        ]);
    }
}
