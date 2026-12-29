<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramClient;
use Illuminate\Console\Command;

class SetTelegramWebhook extends Command
{
    protected $signature = 'telegram:set-webhook {--url= : Override the webhook URL}';

    protected $description = 'Register the Telegram bot webhook (uses TELEGRAM_WEBHOOK_SECRET)';

    public function handle(TelegramClient $telegram): int
    {
        $secret = trim((string) config('tuition.telegram.webhook_secret'));

        if ($secret === '') {
            $this->error('Set TELEGRAM_WEBHOOK_SECRET in .env first.');

            return self::FAILURE;
        }

        if (! $telegram->isConfigured()) {
            $this->error('Set TELEGRAM_BOT_TOKEN in .env first.');

            return self::FAILURE;
        }

        $url = (string) ($this->option('url') ?: route('telegram.webhook', ['secret' => $secret]));
        $result = $telegram->setWebhook($url, $secret);

        if (! $result['ok']) {
            $this->error((string) ($result['description'] ?? 'Telegram rejected the webhook.'));

            return self::FAILURE;
        }

        $this->info('Telegram webhook registered: '.$url);

        return self::SUCCESS;
    }
}
