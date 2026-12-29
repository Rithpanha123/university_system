<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\UniversityStudent;
use App\Services\Access\StudentAccessService;
use App\Services\Access\TermService;
use App\Services\Tuition\DueAlertService;
use App\Services\Tuition\InvoiceService;
use App\Services\Tuition\PaymentGatewayService;
use App\Services\Tuition\QrImageRenderer;
use App\Services\Tuition\ReceiptService;
use App\Services\Tuition\TuitionCatalog;
use App\Services\Tuition\TuitionPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Student self-service tuition payment (/student/tuition): the student logs in
 * with their own Student account (linked to university_students by email),
 * picks a plan (semester 1, semester 2 or 1 year — the only tuition plans) or
 * an outstanding invoice, and pays with ABA PayWay / Bakong KHQR.
 *
 * Every amount comes from the database — the current academic year's term
 * settings (Admin → ឆ្នាំសិក្សា និងថ្លៃសិក្សា → តម្លៃតាមជំនាញ / ថ្នាក់ (USD)):
 * class price → program (major) price → default price. The browser only sends
 * the plan keys, and the same period can never be paid twice.
 */
class StudentTuitionController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentGatewayService $gateways,
        private readonly TuitionPlanService $plans,
        private readonly DueAlertService $alerts,
        private readonly QrImageRenderer $qrRenderer,
        private readonly ReceiptService $receipts,
        private readonly TuitionCatalog $catalog,
        private readonly TermService $terms,
        private readonly StudentAccessService $access,
    ) {}

    public function index()
    {
        abort_unless((bool) config('tuition.self_service.enabled', true), 404);

        $student = $this->studentForCurrentUser();
        $student->load(['classes' => fn ($q) => $q->select('classes.class_id', 'classes.class_code', 'classes.class_name')]);

        $outstanding = $this->invoices->unpaidInvoices($student);

        $payments = Payment::query()
            ->with(['paymentMethod', 'moneyType', 'invoice'])
            ->where('student_id', $student->student_id)
            ->orderByDesc('payment_date')
            ->orderByDesc('payment_id')
            ->limit(20)
            ->get();

        $nextDue = $outstanding
            ->sortBy(fn (Invoice $invoice) => $invoice->due_date?->timestamp ?? PHP_INT_MAX)
            ->first();

        return response()->view('layouts.tuition.student-pay', [
            'student' => $student,
            'outstanding' => $outstanding,
            'payments' => $payments,
            'plans' => $this->plans->plansFor($student),
            'gateways' => $this->gateways->availability(),
            'nextDue' => $nextDue,
            'daysLeft' => $nextDue ? $this->alerts->daysLeft($nextDue) : null,
            'alertWindow' => $this->alerts->windowDays(),
            'expiryDays' => max(1, (int) config('tuition.self_service.invoice_expiry_days', 7)),
            'pollIntervalMs' => (int) config('tuition.qr.poll_interval_ms', 4000),
            'access' => $this->access->status($student),
            'academicYear' => $this->terms->currentYear()?->name,
        ]);
    }

    /**
     * Creates (or reuses) the pending invoice and returns the QR to pay.
     */
    public function checkout(Request $request): JsonResponse
    {
        abort_unless((bool) config('tuition.self_service.enabled', true), 404);

        $student = $this->studentForCurrentUser();

        $validated = $request->validate([
            'mode' => ['required', 'in:plan,outstanding,invoice'],
            'plan' => ['required_if:mode,plan', 'nullable', 'string', 'max:30'],
            'invoice_id' => ['required_if:mode,invoice', 'nullable', 'integer'],
            'method' => ['required', 'in:payway,bakong'],
        ]);

        $method = (string) $validated['method'];
        $userId = Auth::id() ? (int) Auth::id() : null;

        try {
            $this->gateways->assertGatewayReady($method, 'USD');

            $selection = $this->itemsFor($student, $validated);
            $items = $selection['items'];

            if ($items === []) {
                throw ValidationException::withMessages(['plan' => 'Please choose what you want to pay.']);
            }

            $invoice = $this->reusableInvoice($student, $method, $items);

            if (! $invoice) {
                $invoice = $this->invoices->createInvoice([
                    'student_id' => $student->student_id,
                    'items' => $items,
                    'discount' => 0,
                    'currency' => 'USD',
                    'method' => $method,
                    'notes' => 'self-service',
                    'expires_at' => now()->addDays(max(1, (int) config('tuition.self_service.invoice_expiry_days', 7)))->endOfDay(),
                ] + $selection['term'], $userId);
            }

            $transaction = $this->gateways->startOnlinePayment(
                $invoice,
                $method,
                $userId,
                max(1, (int) config('tuition.self_service.qr_minutes', 15))
            );

            return response()->json([
                'ok' => true,
                'invoice' => $this->invoicePayload($invoice->fresh(['items'])),
                'transaction' => $this->transactionPayload($transaction),
                'poll_interval_ms' => (int) config('tuition.qr.poll_interval_ms', 4000),
            ]);
        } catch (PaymentGatewayException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function status(PaymentTransaction $transaction): JsonResponse
    {
        $student = $this->studentForCurrentUser();
        $transaction->loadMissing('invoice');

        abort_unless(
            $transaction->invoice && (int) $transaction->invoice->student_id === (int) $student->student_id,
            403
        );

        $result = $this->gateways->verifyTransaction($transaction);

        $payload = [
            'ok' => true,
            'status' => $result['status'],
            'paid' => $result['status'] === 'paid',
            'remaining_seconds' => (int) ($result['remaining_seconds'] ?? 0),
        ];

        if ($result['status'] === 'paid' && ! empty($result['payment_id'])) {
            $payload['receipt_url'] = route('student.tuition.receipt', ['payment' => $result['payment_id']]);
        }

        return response()->json($payload);
    }

    public function receipt(Request $request, Payment $payment): Response
    {
        $student = $this->studentForCurrentUser();

        abort_unless((int) $payment->student_id === (int) $student->student_id, 403);

        $paper = $request->query('format') === '80mm' ? '80mm' : 'a5';
        $payment = $this->receipts->loadPayment($payment);

        $html = $this->receipts->html($payment, $paper, false);

        if ($request->boolean('print')) {
            $html = str_replace('</body>', '<script>window.addEventListener("load", function () { window.print(); });</script></body>', $html);
        }

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Builds the invoice items for the requested mode with server-side amounts,
     * plus the term the invoice is issued for (sem1 / sem2 / year).
     *
     * @param  array<string, mixed>  $validated
     * @return array{items: array<int, array<string, mixed>>, term: array<string, mixed>}
     */
    private function itemsFor(UniversityStudent $student, array $validated): array
    {
        $mode = (string) $validated['mode'];

        if ($mode === 'plan') {
            $planKey = mb_strtolower(trim((string) ($validated['plan'] ?? '')));
            $plan = $this->plans->planFor($student, $planKey);

            if (! $plan || ($plan['group'] ?? '') !== 'plan') {
                throw ValidationException::withMessages(['plan' => 'Choose a tuition plan (semester 1, semester 2 or 1 year).']);
            }

            $year = $this->terms->currentYear();

            return [
                // Amount from the term price (class / program / default);
                // paying a period twice is refused inside itemsForStudent().
                'items' => $this->plans->itemsForStudent($student, $planKey),
                'term' => [
                    'academic_year_id' => $year?->year_id,
                    'term_id' => $plan['term_id'] ?? null,
                    'period' => (string) $plan['key'],
                ],
            ];
        }

        $outstanding = $this->invoices->unpaidInvoices($student);

        if ($mode === 'invoice') {
            $invoiceId = (int) ($validated['invoice_id'] ?? 0);
            $outstanding = $outstanding
                ->filter(fn (Invoice $invoice) => (int) $invoice->invoice_id === $invoiceId)
                ->values();
        }

        if ($outstanding->isEmpty()) {
            throw ValidationException::withMessages(['invoice_id' => 'There is no outstanding invoice to pay.']);
        }

        return [
            'items' => $outstanding
                ->map(fn (Invoice $invoice) => [
                    'fee_type_id' => (int) $invoice->fee_type_id,
                    'source_invoice_id' => (int) $invoice->invoice_id,
                ])
                ->values()
                ->all(),
            'term' => [],
        ];
    }

    /**
     * Reuses the student's pending self-service invoice when the selection is
     * the same, so "refresh QR" never piles up duplicate invoices.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function reusableInvoice(UniversityStudent $student, string $method, array $items): ?Invoice
    {
        $candidate = Invoice::query()
            ->with('items')
            ->where('student_id', $student->student_id)
            ->where('notes', 'self-service')
            ->where('payment_method', $method)
            ->whereNull('paid_at')
            ->whereIn('status_id', $this->catalog->openStatusIds())
            ->where('expires_at', '>', now())
            ->whereDoesntHave('payments')
            ->orderByDesc('invoice_id')
            ->first();

        if (! $candidate) {
            return null;
        }

        $existing = $candidate->items
            ->map(fn ($item) => [
                'fee_type_id' => (int) $item->fee_type_id,
                'source_invoice_id' => $item->source_invoice_id !== null ? (int) $item->source_invoice_id : null,
            ])
            ->all();

        return $this->itemsSignature($existing) === $this->itemsSignature($items) ? $candidate : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function itemsSignature(array $items): string
    {
        $normalized = collect($items)
            ->map(fn ($item) => [
                'fee' => (int) ($item['fee_type_id'] ?? 0),
                'source' => isset($item['source_invoice_id']) ? (int) $item['source_invoice_id'] : 0,
            ])
            ->sortBy(fn ($item) => $item['fee'].'-'.$item['source'])
            ->values()
            ->all();

        return md5((string) json_encode($normalized));
    }

    /**
     * @return array<string, mixed>
     */
    private function invoicePayload(Invoice $invoice): array
    {
        $invoice->loadMissing(['items']);

        return [
            'id' => $invoice->invoice_id,
            'number' => $invoice->invoice_number,
            'net' => (float) $invoice->net_amount,
            'currency' => strtoupper($invoice->currency_code ?: 'USD'),
            'due_date' => $invoice->due_date?->toDateString(),
            'items' => $invoice->items->map(fn ($item) => [
                'description' => $item->description,
                'amount' => (float) $item->amount,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transactionPayload(PaymentTransaction $transaction): array
    {
        $qrImage = null;
        $absolute = $this->qrRenderer->absolutePath($transaction->qr_image_path);

        if ($absolute && is_file($absolute)) {
            $qrImage = 'data:image/png;base64,'.base64_encode((string) file_get_contents($absolute));
        } elseif ($transaction->qr_payload) {
            try {
                $qrImage = $this->qrRenderer->dataUri((string) $transaction->qr_payload);
            } catch (\Throwable) {
                $qrImage = null;
            }
        }

        return [
            'id' => $transaction->transaction_id,
            'gateway' => $transaction->gateway,
            'gateway_label' => $transaction->gateway === PaymentTransaction::GATEWAY_PAYWAY ? 'ABA PayWay KHQR' : 'Bakong KHQR',
            'amount' => (float) $transaction->amount,
            'currency' => strtoupper((string) $transaction->currency_code),
            'qr_text' => $transaction->qr_payload,
            'qr_image' => $qrImage,
            'deep_link' => $transaction->deep_link,
            'expires_at' => $transaction->expires_at?->toIso8601String(),
            'remaining_seconds' => $transaction->remainingSeconds(),
            'status_url' => route('student.tuition.transactions.status', ['transaction' => $transaction->transaction_id]),
        ];
    }

    /**
     * Student accounts are linked to university_students by email (same
     * convention as the attendance scan page and student scores).
     */
    private function studentForCurrentUser(): UniversityStudent
    {
        $email = mb_strtolower(trim((string) Auth::user()?->email));

        $student = $email === '' ? null : UniversityStudent::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->first();

        abort_unless($student !== null, 403, 'គណនីនេះមិនទាន់ភ្ជាប់ទៅកំណត់ត្រានិស្សិតទេ។ (No student record is linked to this account.)');

        return $student;
    }
}



