<?php

namespace App\Console\Commands;

use App\Services\Access\AccessReminderService;
use Illuminate\Console\Command;

class SendAccessExpiryReminders extends Command
{
    protected $signature = 'tuition:access-reminders {--force : Remind even when the student was already reminded inside the repeat window}';

    protected $description = 'Send Telegram reminders N days (default 7) before a paid period or temporary access expires';

    public function handle(AccessReminderService $alerts): int
    {
        $summary = $alerts->send((bool) $this->option('force'));

        if ($summary['reason'] !== null) {
            $this->warn('Access expiry reminders skipped: '.$summary['reason']);

            return self::SUCCESS;
        }

        $this->info(
            "Expiring access records: {$summary['items']}; reminded: {$summary['sent']}; "
            ."already reminded: {$summary['already_reminded']}; skipped: {$summary['skipped']}; failed: {$summary['failed']}."
        );

        return self::SUCCESS;
    }
}
