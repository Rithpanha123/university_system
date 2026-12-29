<?php

namespace App\Console\Commands;

use App\Services\Tuition\DueAlertService;
use Illuminate\Console\Command;

class SendTuitionDueAlerts extends Command
{
    protected $signature = 'tuition:due-alerts {--force : Remind even when the invoice was already reminded inside the repeat window}';

    protected $description = 'Send Telegram due-date reminders for tuition invoices that are due soon or overdue';

    public function handle(DueAlertService $alerts): int
    {
        $summary = $alerts->send((bool) $this->option('force'));

        if ($summary['reason'] !== null) {
            $this->warn('Due alerts skipped: '.$summary['reason']);

            return self::SUCCESS;
        }

        $this->info(
            "Invoices considered: {$summary['invoices']}; reminded: {$summary['sent']}; "
            ."already reminded: {$summary['already_reminded']}; skipped: {$summary['skipped']}; failed: {$summary['failed']}."
        );

        return self::SUCCESS;
    }
}
