<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Tuition\AuditLogger;
use App\Services\Tuition\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class TuitionReceiptController extends Controller
{
    public function __construct(
        private readonly ReceiptService $receipts,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Printable receipt HTML (A5 or 80mm thermal). Add ?print=1 to open the
     * browser print dialog automatically.
     */
    public function print(Request $request, Payment $payment): Response
    {
        $paper = $request->query('format') === '80mm' ? '80mm' : 'a5';
        $payment = $this->receipts->loadPayment($payment);

        $html = $this->receipts->html($payment, $paper, false);

        if ($request->boolean('print')) {
            $html = str_replace('</body>', '<script>window.addEventListener("load", function () { window.print(); });</script></body>', $html);
        }

        $this->audit->log('receipt.printed', 'payments', $payment->payment_id, ['paper' => $paper]);

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * PDF receipt (download by default, inline with ?inline=1).
     */
    public function pdf(Request $request, Payment $payment)
    {
        $paper = $request->query('paper') === '80mm' ? '80mm' : 'a5';
        $payment = $this->receipts->loadPayment($payment);

        $path = $this->receipts->pdfAbsolutePath($payment) ?? $this->receipts->generatePdf($payment, $paper);
        $filename = $payment->receipt_number.'.pdf';

        $this->audit->log('receipt.pdf_downloaded', 'payments', $payment->payment_id, ['paper' => $paper]);

        if ($request->boolean('inline')) {
            return response()->file($path, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
            ]);
        }

        return response()->download($path, $filename, ['Content-Type' => 'application/pdf']);
    }

    public function telegram(Request $request, Payment $payment): JsonResponse
    {
        $payment = $this->receipts->loadPayment($payment);
        $result = $this->receipts->sendToTelegram($payment);

        // ?staff=1 also re-sends the receipt PDF to the cashier/admin Telegram
        // groups (the POS "resend to group" button uses this).
        if ($request->boolean('staff')) {
            $result['staff'] = $this->receipts->notifyStaffPayment($payment);
        }

        $this->audit->log('receipt.telegram_requested', 'payments', $payment->payment_id, [
            'sent' => $result['sent'] ?? 0,
            'staff' => $result['staff']['sent'] ?? 0,
            'user_id' => Auth::id(),
        ]);

        return response()->json([
            'ok' => ($result['sent'] ?? 0) > 0 || ($result['staff']['sent'] ?? 0) > 0,
            'result' => $result,
        ]);
    }
}
