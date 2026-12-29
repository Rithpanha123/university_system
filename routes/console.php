<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tuition payments: verify pending QR transactions even when no cashier screen
// is open (marks PAID from the gateway API and sends the Telegram receipt).
Schedule::command('tuition:reconcile')->everyMinute()->withoutOverlapping();

// Bakong Open API tokens expire periodically; renew early every night.
Schedule::command('bakong:renew-token')->dailyAt('03:00')->withoutOverlapping();

// Due-date reminders (ថ្ងៃបង់លុយ) sent to the student's linked Telegram chats.
Schedule::command('tuition:due-alerts')
    ->dailyAt((string) config('tuition.alerts.schedule_time', '08:00'))
    ->withoutOverlapping();

// Access expiry reminders: Telegram message N days (default 7) before a paid
// period (semester 1 / semester 2 / full year) or a temporary grant ends.
Schedule::command('tuition:access-reminders')
    ->dailyAt((string) config('tuition.access.schedule_time', '08:00'))
    ->withoutOverlapping();
