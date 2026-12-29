<?php

namespace App\Http\Controllers;

use App\Models\TelegramChatLink;
use App\Models\TelegramLinkCode;
use App\Models\TelegramMessage;
use App\Models\UniversityStudent;
use App\Services\Telegram\TelegramClient;
use App\Services\Tuition\AuditLogger;
use App\Services\Tuition\QrImageRenderer;
use App\Services\Tuition\TelegramLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TuitionTelegramController extends Controller
{
    public function __construct(
        private readonly TelegramLinkService $links,
        private readonly TelegramClient $telegram,
        private readonly QrImageRenderer $qrRenderer,
        private readonly AuditLogger $audit,
    ) {}

    public function index()
    {
        $secret = trim((string) config('tuition.telegram.webhook_secret'));

        return view('layouts.tuition.telegram', [
            'configured' => $this->telegram->isConfigured(),
            'botUsername' => $this->telegram->botUsername(),
            'secretConfigured' => $secret !== '',
            'webhookUrl' => $secret !== '' ? route('telegram.webhook', ['secret' => $secret]) : null,
            'chats' => TelegramChatLink::query()->with('student')->orderByDesc('linked_at')->limit(200)->get(),
            'codes' => TelegramLinkCode::query()->with('student')->orderByDesc('id')->limit(50)->get(),
            'messages' => TelegramMessage::query()->orderByDesc('id')->limit(25)->get(),
            'students' => UniversityStudent::query()->orderBy('student_code')->limit(200)->get(['student_id', 'student_code', 's_name_kh', 's_name_en']),
        ]);
    }

    public function link(Request $request, UniversityStudent $student): JsonResponse
    {
        $link = $this->links->deepLinkForStudent($student, Auth::id() ? (int) Auth::id() : null);

        $qrImage = null;
        if (! empty($link['url'])) {
            try {
                $qrImage = $this->qrRenderer->dataUri($link['url'], 480);
            } catch (\Throwable) {
                $qrImage = null;
            }
        }

        return response()->json([
            'ok' => ! empty($link['url']),
            'url' => $link['url'],
            'code' => $link['code'],
            'expires_at' => $link['expires_at'],
            'qr_image' => $qrImage,
            'message' => empty($link['url']) ? 'TELEGRAM_BOT_USERNAME is not configured.' : null,
        ]);
    }

    public function setWebhook(): JsonResponse
    {
        $secret = trim((string) config('tuition.telegram.webhook_secret'));

        if ($secret === '') {
            return response()->json(['ok' => false, 'message' => 'Set TELEGRAM_WEBHOOK_SECRET in .env first.'], 422);
        }

        $url = route('telegram.webhook', ['secret' => $secret]);
        $result = $this->telegram->setWebhook($url, $secret);

        $this->audit->log('telegram.webhook_set', 'telegram', null, [
            'ok' => $result['ok'],
            'url' => $url,
            'description' => $result['description'],
        ]);

        return response()->json([
            'ok' => $result['ok'],
            'url' => $url,
            'message' => $result['ok'] ? 'Webhook registered.' : (string) ($result['description'] ?? 'Telegram error.'),
        ]);
    }

    public function destroyLink(TelegramChatLink $chatLink): JsonResponse
    {
        $chatId = $chatLink->chat_id;
        $chatLink->delete();

        $this->audit->log('telegram.unlinked', 'telegram_chat_links', null, ['chat_id' => $chatId]);

        return response()->json(['ok' => true]);
    }
}
