<?php

namespace App\Services\Telegram;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Minimal Telegram Bot API client (https://core.telegram.org/bots/api).
 *
 * Every method returns ['ok' => bool, 'description' => ?string, 'result' => mixed]
 * instead of throwing, so a Telegram outage never blocks a payment.
 */
class TelegramClient
{
    public function isEnabled(): bool
    {
        return (bool) config('tuition.telegram.enabled', true);
    }

    public function isConfigured(): bool
    {
        return $this->isEnabled() && trim((string) config('tuition.telegram.bot_token')) !== '';
    }

    public function botUsername(): string
    {
        return ltrim((string) config('tuition.telegram.bot_username'), '@');
    }

    /**
     * Deep link used to link a parent/student chat: https://t.me/<bot>?start=<code>
     */
    public function deepLink(string $code): ?string
    {
        $username = $this->botUsername();

        if ($username === '' || $code === '') {
            return null;
        }

        return 'https://t.me/'.$username.'?start='.rawurlencode($code);
    }

    /**
     * t.me share link ("Share" button for people who have not linked the bot).
     */
    public function shareUrl(string $url, string $text = ''): string
    {
        $query = ['url' => $url];

        if ($text !== '') {
            $query['text'] = $text;
        }

        return 'https://t.me/share/url?'.http_build_query($query);
    }

    public function sendMessage(int|string $chatId, string $text, array $options = []): array
    {
        return $this->request('sendMessage', array_merge([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ], $options));
    }

    public function sendPhoto(int|string $chatId, string $photoPath, string $caption = ''): array
    {
        return $this->sendFile('sendPhoto', 'photo', $chatId, $photoPath, $caption);
    }

    public function sendDocument(int|string $chatId, string $documentPath, string $caption = ''): array
    {
        return $this->sendFile('sendDocument', 'document', $chatId, $documentPath, $caption);
    }

    public function setWebhook(string $url, ?string $secret = null): array
    {
        $payload = [
            'url' => $url,
            'allowed_updates' => ['message', 'callback_query'],
        ];

        if ($secret !== null && $secret !== '') {
            $payload['secret_token'] = $secret;
        }

        return $this->request('setWebhook', $payload);
    }

    public function deleteWebhook(): array
    {
        return $this->request('deleteWebhook', []);
    }

    public function getMe(): array
    {
        return $this->request('getMe', []);
    }

    private function sendFile(string $method, string $field, int|string $chatId, string $path, string $caption): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'description' => 'Telegram is not configured.', 'result' => null];
        }

        if (! is_file($path) || ! is_readable($path)) {
            return ['ok' => false, 'description' => 'File not found: '.$path, 'result' => null];
        }

        try {
            $handle = fopen($path, 'r');

            $payload = ['chat_id' => $chatId];
            if ($caption !== '') {
                $payload['caption'] = mb_substr($caption, 0, 1000);
                $payload['parse_mode'] = 'HTML';
            }

            $response = Http::timeout((int) config('tuition.telegram.timeout', 20) * 3)
                ->attach($field, $handle, basename($path))
                ->post($this->apiUrl($method), $payload);

            if (is_resource($handle)) {
                fclose($handle);
            }

            return $this->normalise($method, $response->json(), $response->body());
        } catch (Throwable $e) {
            Log::error('Telegram '.$method.' failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'description' => $e->getMessage(), 'result' => null];
        }
    }

    private function request(string $method, array $payload): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'description' => 'Telegram is not configured.', 'result' => null];
        }

        try {
            $response = Http::timeout((int) config('tuition.telegram.timeout', 20))
                ->asJson()
                ->post($this->apiUrl($method), $payload);

            return $this->normalise($method, $response->json(), $response->body());
        } catch (Throwable $e) {
            Log::error('Telegram '.$method.' failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'description' => $e->getMessage(), 'result' => null];
        }
    }

    private function normalise(string $method, mixed $json, string $rawBody): array
    {
        if (! is_array($json)) {
            Log::warning('Telegram '.$method.' returned a non JSON body', ['body' => $rawBody]);

            return ['ok' => false, 'description' => 'Unexpected response from Telegram.', 'result' => null];
        }

        if (($json['ok'] ?? false) !== true) {
            Log::warning('Telegram '.$method.' error', ['response' => $json]);

            return [
                'ok' => false,
                'description' => (string) ($json['description'] ?? 'Telegram request failed.'),
                'result' => null,
            ];
        }

        return [
            'ok' => true,
            'description' => null,
            'result' => $json['result'] ?? null,
        ];
    }

    private function apiUrl(string $method): string
    {
        return 'https://api.telegram.org/bot'.config('tuition.telegram.bot_token').'/'.$method;
    }
}
