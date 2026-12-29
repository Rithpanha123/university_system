<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Services\Tuition\PaymentGatewayService;
use App\Services\Tuition\QrImageRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Public "pay" page reachable through a signed URL (shared to a parent who has
 * not linked the Telegram bot). Signed URLs cannot be forged or altered.
 */
class TuitionPublicController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayService $gateways,
        private readonly QrImageRenderer $qrRenderer,
    ) {}

    public function show(Request $request, Invoice $invoice)
    {
        $invoice->load(['student', 'items']);

        $transaction = $invoice->transactions()
            ->where('status', PaymentTransaction::STATUS_PENDING)
            ->where('expires_at', '>', now())
            ->orderByDesc('transaction_id')
            ->first();

        $qrImage = null;

        if ($transaction) {
            $absolute = $this->qrRenderer->absolutePath($transaction->qr_image_path);

            if ($absolute && is_file($absolute)) {
                $qrImage = 'data:image/png;base64,'.base64_encode((string) file_get_contents($absolute));
            } else {
                try {
                    $qrImage = $this->qrRenderer->dataUri((string) $transaction->qr_payload);
                } catch (\Throwable) {
                    $qrImage = null;
                }
            }
        }

        return response()->view('layouts.tuition.pay', [
            'invoice' => $invoice,
            'transaction' => $transaction,
            'qrImage' => $qrImage,
            'paid' => $invoice->paid_at !== null,
            'receiptNumber' => $invoice->payments()->value('receipt_number'),
            'statusUrl' => URL::temporarySignedRoute('tuition.pay.status', now()->addHours(24), [
                'invoice' => $invoice->invoice_id,
            ]),
            'pollIntervalMs' => (int) config('tuition.qr.poll_interval_ms', 4000),
        ]);
    }

    public function status(Request $request, Invoice $invoice): JsonResponse
    {
        $transaction = $invoice->transactions()
            ->whereIn('status', [PaymentTransaction::STATUS_PENDING, PaymentTransaction::STATUS_PAID])
            ->orderByDesc('transaction_id')
            ->first();

        $status = $invoice->paid_at ? 'paid' : 'pending';

        if ($transaction) {
            $result = $this->gateways->verifyTransaction($transaction);
            $status = $result['status'];
        }

        $invoice->refresh();

        return response()->json([
            'ok' => true,
            'status' => $invoice->paid_at ? 'paid' : $status,
            'paid' => $invoice->paid_at !== null,
            'remaining_seconds' => $transaction && $transaction->isPending() ? $transaction->remainingSeconds() : 0,
            'receipt_number' => $invoice->payments()->value('receipt_number'),
        ]);
    }
}
