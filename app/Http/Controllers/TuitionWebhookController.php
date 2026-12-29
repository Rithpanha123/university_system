<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Services\Tuition\AuditLogger;
use App\Services\Tuition\PaymentGatewayService;
use App\Services\Tuition\TelegramLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Throwable;

class TuitionWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayService $gateways,
        private readonly TelegramLinkService $telegramLinks,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * ABA PayWay pushback (callback_url).
     *
     * The callback body is NOT trusted and never marks anything as paid: it is
     * only used to find the pending transaction, then the server confirms the
     * status with the Check Transaction API (check-transaction-2).
     */
    public function payway(Request $request): JsonResponse
    {
        $payload = $request->all();
        $tranId = trim((string) ($request->input('tran_id') ?? ''));

        if ($tranId === '') {
            Log::warning('PayWay callback without tran_id', ['payload' => Arr::except($payload, ['hash'])]);
            $this->audit->log('webhook.payway.invalid', 'payment_transactions', null, ['reason' => 'missing_tran_id']);

            return response()->json(['ok' => true, 'received' => false]);
        }

        $transaction = PaymentTransaction::query()
            ->where('tran_id', $tranId)
            ->where('gateway', PaymentTransaction::GATEWAY_PAYWAY)
            ->first();

        if (! $transaction) {
            Log::warning('PayWay callback for unknown tran_id', ['tran_id' => $tranId]);
            $this->audit->log('webhook.payway.unknown', 'payment_transactions', null, ['tran_id' => $tranId]);

            return response()->json(['ok' => true, 'received' => false]);
        }

        $this->audit->log('webhook.payway.received', 'payment_transactions', $transaction->transaction_id, [
            'tran_id' => $tranId,
            'payload' => Arr::except($payload, ['hash']),
        ]);

        try {
            $this->gateways->verifyTransaction($transaction);
        } catch (Throwable $e) {
            Log::error('PayWay callback verification failed', ['tran_id' => $tranId, 'error' => $e->getMessage()]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * KHQRPay (ABA Pay KHQRcc) success_url / webhook.
     *
     * The request body is never trusted: it only identifies the pending
     * transaction by `transaction_id`, then the server confirms the payment
     * with POST .../payments/check-transv2-khqrcc.
     */
    public function khqrpay(Request $request)
    {
        $payload = $request->all();
        $tranId = trim((string) ($request->input('transaction_id') ?? ''));
        $transaction = null;

        if ($tranId !== '') {
            $transaction = PaymentTransaction::query()
                ->where('tran_id', $tranId)
                ->where('gateway', PaymentTransaction::GATEWAY_PAYWAY)
                ->first();
        }

        if ($transaction) {
            $this->audit->log('webhook.khqrpay.received', 'payment_transactions', $transaction->transaction_id, [
                'tran_id' => $tranId,
                'payload' => Arr::except($payload, ['hash']),
            ]);

            try {
                $this->gateways->verifyTransaction($transaction);
            } catch (Throwable $e) {
                Log::error('KHQRPay callback verification failed', ['tran_id' => $tranId, 'error' => $e->getMessage()]);
            }
        } elseif ($tranId !== '') {
            Log::warning('KHQRPay callback for unknown transaction', ['tran_id' => $tranId]);
        }

        if ($request->isMethod('get')) {
            $paid = $transaction ? (bool) $transaction->fresh()?->isPaid() : false;

            return response()->view('layouts.tuition.khqrpay-done', [
                'paid' => $paid,
                'canRetry' => $request->filled('transaction_id'),
            ]);
        }

        return response()->json(['ok' => true, 'received' => $transaction !== null]);
    }

    /**
     * Telegram bot webhook. Telegram echoes the configured secret_token in the
     * X-Telegram-Bot-Api-Secret-Token header; we also accept it in the path.
     */
    public function telegram(Request $request, ?string $secret = null): JsonResponse
    {
        $expected = (string) config('tuition.telegram.webhook_secret');
        $headerSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        $valid = $expected !== '' && (
            hash_equals($expected, $headerSecret) || ($secret !== null && hash_equals($expected, $secret))
        );

        if (! $valid) {
            abort(403, 'Invalid Telegram webhook secret.');
        }

        $this->telegramLinks->handleUpdate($request->json()->all());

        return response()->json(['ok' => true]);
    }
}
