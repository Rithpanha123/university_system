<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\UniversityStudent;
use App\Services\Bakong\BakongClient;
use App\Services\Payway\PaywayClient;
use App\Services\Telegram\TelegramClient;
use App\Services\Tuition\InvoiceService;
use App\Services\Tuition\PaymentGatewayService;
use App\Services\Tuition\QrImageRenderer;
use App\Services\Tuition\TelegramLinkService;
use App\Services\Tuition\TuitionPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class TuitionPosController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentGatewayService $gateways,
        private readonly TelegramLinkService $telegramLinks,
        private readonly TelegramClient $telegram,
        private readonly QrImageRenderer $qrRenderer,
        private readonly BakongClient $bakong,
        private readonly PaywayClient $payway,
        private readonly TuitionPlanService $plans,
    ) {}

    public function index()
    {
        return view('layouts.tuition.pos', [
            'khrRate' => (float) config('tuition.currency.khr_per_usd', 4100),
            'expiryMinutes' => (int) config('tuition.qr.expiry_minutes', 15),
            'pollIntervalMs' => (int) config('tuition.qr.poll_interval_ms', 4000),
            'gateways' => $this->gatewayAvailability(),
        ]);
    }

    public function searchStudents(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        $query = UniversityStudent::query()
            ->with(['classes' => fn ($q) => $q->select('classes.class_id', 'classes.class_code', 'classes.class_name')]);

        if ($term !== '') {
            $like = '%'.mb_strtolower($term).'%';

            $query->where(function ($studentQuery) use ($like, $term) {
                $studentQuery->whereRaw('LOWER(student_code) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(COALESCE(s_name_kh, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(s_name_en, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(phone_number, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(dad_phone, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(mom_phone, '')) LIKE ?", [$like])
                    ->orWhereHas('classes', function ($classQuery) use ($like) {
                        $classQuery->whereRaw("LOWER(COALESCE(classes.class_name, '')) LIKE ?", [$like])
                            ->orWhereRaw("LOWER(COALESCE(classes.class_code, '')) LIKE ?", [$like]);
                    });

                if (ctype_digit($term)) {
                    $studentQuery->orWhere('student_id', (int) $term);
                }
            });
        }

        $students = $query->orderBy('student_code')->limit(20)->get();

        return response()->json([
            'students' => $students->map(fn (UniversityStudent $student) => $this->studentPayload($student))->values(),
        ]);
    }

    public function studentFees(UniversityStudent $student): JsonResponse
    {
        $student->load(['classes' => fn ($q) => $q->select('classes.class_id', 'classes.class_code', 'classes.class_name')]);

        $unpaid = $this->invoices->unpaidInvoices($student);
        // Only the semester tuition plans (ឆមាសទី១ / ឆមាសទី២ / ១ ឆ្នាំ) are sold
        // at the cashier — the same three plans the student portal offers.
        $feeTypes = $this->invoices->activeFeeTypes()
            ->filter(fn ($feeType) => $this->plans->periodForFeeType($feeType) !== null)
            ->values();
        $chats = $this->telegramLinks->linkedChats($student->student_id);

        return response()->json([
            'student' => $this->studentPayload($student),
            'unpaid_invoices' => $unpaid->map(fn (Invoice $invoice) => [
                'invoice_id' => $invoice->invoice_id,
                'invoice_number' => $invoice->invoice_number,
                'fee_type_id' => $invoice->fee_type_id,
                'fee_type' => $invoice->feeType?->fee_type_name,
                'net_amount' => (float) $invoice->net_amount,
                'paid_total' => (float) $invoice->paid_total,
                'balance' => (float) $invoice->balance,
                'currency' => strtoupper($invoice->currency_code ?: 'USD'),
                'due_date' => $invoice->due_date?->toDateString(),
            ])->values(),
            // Tuition plan fees (SEM1 / SEM2 / YEAR) carry the student's own term
            // price (class → program → default, set in /admin/terms → តម្លៃតាមជំនាញ /
            // ថ្នាក់) — exactly the same amount the student portal shows.
            'fee_types' => $feeTypes->map(function ($feeType) use ($student) {
                $period = $this->plans->periodForFeeType($feeType);

                return [
                    'id' => $feeType->fee_type_id,
                    'code' => $feeType->fee_type_code,
                    'name' => $feeType->fee_type_name,
                    'default_amount' => $this->plans->amountFor($student, $feeType),
                    'period' => $period,
                    'price_source' => $period !== null ? 'term' : 'fee_type',
                ];
            })->values(),
            'khr_rate' => (float) config('tuition.currency.khr_per_usd', 4100),
            'telegram' => [
                'linked' => $chats->isNotEmpty(),
                'chats' => $chats->count(),
                'configured' => $this->telegramLinks->isConfigured(),
            ],
            'gateways' => $this->gatewayAvailability(),
        ]);
    }

    /**
     * Step 2-4: create the pending invoice, then either record cash or create
     * the dynamic QR transaction for Bakong KHQR / ABA PayWay.
     */
    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:university_students,student_id'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.fee_type_id' => ['required', 'integer', 'exists:fee_types,fee_type_id'],
            'items.*.source_invoice_id' => ['nullable', 'integer', 'exists:invoices,invoice_id'],
            'items.*.amount' => ['nullable', 'numeric', 'min:0.01', 'max:99999999.99'],
            'items.*.description' => ['nullable', 'string', 'max:200'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'currency' => ['required', 'in:USD,KHR'],
            'method' => ['required', 'in:cash,bakong,payway'],
            'cash_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $userId = Auth::id() ? (int) Auth::id() : null;

        try {
            // Fail before an invoice is created when the selected gateway is
            // disabled or missing its .env credentials.
            $this->gateways->assertGatewayReady($validated['method'], $validated['currency']);

            $invoice = $this->invoices->createInvoice([
                'student_id' => $validated['student_id'],
                'items' => $validated['items'],
                'discount' => $validated['discount'] ?? 0,
                'currency' => $validated['currency'],
                'method' => $validated['method'],
                'notes' => $validated['notes'] ?? null,
            ], $userId);

            if ($validated['method'] === 'cash') {
                $payment = $this->gateways->recordCashPayment($invoice, $userId, $validated['cash_reference'] ?? null);
                $invoice->refresh();

                return response()->json([
                    'ok' => true,
                    'paid' => true,
                    'invoice' => $this->invoicePayload($invoice),
                    'payment' => $this->paymentPayload($payment),
                ]);
            }

            $transaction = $this->gateways->startOnlinePayment($invoice, $validated['method'], $userId);

            $payUrl = URL::temporarySignedRoute('tuition.pay', now()->addHours(24), ['invoice' => $invoice->invoice_id]);

            return response()->json([
                'ok' => true,
                'paid' => false,
                'invoice' => $this->invoicePayload($invoice->fresh(['items', 'student'])),
                'transaction' => $this->transactionPayload($transaction),
                'pay_url' => $payUrl,
                'share_url' => $this->telegram->shareUrl(
                    $payUrl,
                    'Tuition payment '.$invoice->invoice_number.' — '.number_format((float) $invoice->net_amount, 2).' '.strtoupper((string) $invoice->currency_code)
                ),
                'poll_interval_ms' => (int) config('tuition.qr.poll_interval_ms', 4000),
            ]);
        } catch (PaymentGatewayException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Polled by the cashier screen every 3-5 seconds. The status is always
     * confirmed with the gateway API on the server.
     */
    public function status(PaymentTransaction $transaction): JsonResponse
    {
        $result = $this->gateways->verifyTransaction($transaction);

        $payload = [
            'ok' => true,
            'status' => $result['status'],
            'paid' => $result['status'] === 'paid',
            'remaining_seconds' => (int) ($result['remaining_seconds'] ?? 0),
            'reason' => $result['reason'] ?? null,
        ];

        if ($result['status'] === 'paid' && ! empty($result['payment_id'])) {
            $payment = Payment::query()->find($result['payment_id']);

            if ($payment) {
                $payload['payment'] = $this->paymentPayload($payment);
            }
        }

        return response()->json($payload);
    }

    public function sendTelegramQr(PaymentTransaction $transaction): JsonResponse
    {
        $result = $this->telegramLinks->sendQr($transaction, Auth::id() ? (int) Auth::id() : null);

        return response()->json([
            'ok' => ($result['sent'] ?? 0) > 0,
            'result' => $result,
        ]);
    }

    public function telegramLink(UniversityStudent $student): JsonResponse
    {
        $link = $this->telegramLinks->deepLinkForStudent($student, Auth::id() ? (int) Auth::id() : null);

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
            'message' => empty($link['url'])
                ? 'TELEGRAM_BOT_USERNAME is not configured on the server.'
                : null,
        ]);
    }

    public function cancelInvoice(Request $request, Invoice $invoice): JsonResponse
    {
        $this->invoices->cancel(
            $invoice,
            (string) $request->input('reason', 'Cancelled by cashier'),
            Auth::id() ? (int) Auth::id() : null
        );

        return response()->json(['ok' => true]);
    }

    private function studentPayload(UniversityStudent $student): array
    {
        return [
            'id' => $student->student_id,
            'code' => $student->student_code,
            'name' => $student->s_name_kh ?: $student->s_name_en,
            'name_en' => $student->s_name_en,
            'phone' => $student->phone_number,
            'classes' => $student->classes
                ->map(fn ($class) => trim(($class->class_code ?? '').' '.($class->class_name ?? '')))
                ->filter()
                ->implode(', '),
        ];
    }

    private function invoicePayload(Invoice $invoice): array
    {
        $invoice->loadMissing(['student', 'items']);

        return [
            'id' => $invoice->invoice_id,
            'number' => $invoice->invoice_number,
            'total' => (float) $invoice->total_amount,
            'discount' => (float) $invoice->discount_amount,
            'net' => (float) $invoice->net_amount,
            'currency' => strtoupper($invoice->currency_code ?: 'USD'),
            'method' => $invoice->payment_method,
            'status' => $invoice->paid_at ? 'paid' : 'pending',
            'paid_at' => $invoice->paid_at?->toIso8601String(),
            'expires_at' => $invoice->expires_at?->toIso8601String(),
            'student' => $this->studentPayload($invoice->student),
            'items' => $invoice->items->map(fn ($item) => [
                'description' => $item->description,
                'amount' => (float) $item->amount,
            ])->values(),
        ];
    }

    private function transactionPayload(PaymentTransaction $transaction): array
    {
        $transaction->loadMissing(['invoice.student']);

        return [
            'id' => $transaction->transaction_id,
            'invoice_id' => $transaction->invoice_id,
            'gateway' => $transaction->gateway,
            'status' => $transaction->status,
            'amount' => (float) $transaction->amount,
            'currency' => strtoupper((string) $transaction->currency_code),
            'qr_text' => $transaction->qr_payload,
            'qr_image' => $this->qrDataUri($transaction),
            'deep_link' => $transaction->deep_link,
            'md5' => $transaction->md5,
            'tran_id' => $transaction->tran_id,
            'expires_at' => $transaction->expires_at?->toIso8601String(),
            'remaining_seconds' => $transaction->remainingSeconds(),
            'status_url' => route('tuition.transactions.status', ['transaction' => $transaction->transaction_id]),
            'send_telegram_url' => route('tuition.transactions.telegram', ['transaction' => $transaction->transaction_id]),
            'telegram_linked' => $transaction->invoice
                ? $this->telegramLinks->linkedChats((int) $transaction->invoice->student_id)->isNotEmpty()
                : false,
        ];
    }

    private function paymentPayload(Payment $payment): array
    {
        $payment->loadMissing(['student', 'invoice', 'paymentMethod', 'moneyType']);

        return [
            'id' => $payment->payment_id,
            'receipt_number' => $payment->receipt_number,
            'paid_amount' => (float) $payment->paid_amount,
            'currency' => $this->currencyOf($payment->moneyType?->money_type_name),
            'method' => $payment->paymentMethod?->payment_method_name,
            'paid_at' => $payment->payment_date?->toIso8601String(),
            'invoice_number' => $payment->invoice?->invoice_number,
            'print_url_a5' => route('tuition.receipt.print', ['payment' => $payment->payment_id, 'format' => 'a5', 'print' => 1]),
            'print_url_80mm' => route('tuition.receipt.print', ['payment' => $payment->payment_id, 'format' => '80mm', 'print' => 1]),
            'pdf_url' => route('tuition.receipt.pdf', ['payment' => $payment->payment_id]),
            'telegram_sent_at' => $payment->receipt_sent_at?->toIso8601String(),
            'telegram_send_url' => route('tuition.receipt.telegram', ['payment' => $payment->payment_id]),
            'telegram_group_url' => route('tuition.receipt.telegram', ['payment' => $payment->payment_id, 'staff' => 1]),
        ];
    }

    private function currencyOf(?string $moneyTypeName): string
    {
        $name = strtoupper((string) $moneyTypeName);

        if (str_starts_with($name, 'KHR')) {
            return 'KHR';
        }

        if (str_starts_with($name, 'USD')) {
            return 'USD';
        }

        return strtok($name, ' ') ?: 'USD';
    }

    private function qrDataUri(PaymentTransaction $transaction): ?string
    {
        $absolute = $this->qrRenderer->absolutePath($transaction->qr_image_path);

        if ($absolute && is_file($absolute)) {
            return 'data:image/png;base64,'.base64_encode((string) file_get_contents($absolute));
        }

        try {
            return $transaction->qr_payload ? $this->qrRenderer->dataUri((string) $transaction->qr_payload) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * A gateway stays selectable as long as it is enabled in .env; when its
     * credentials are still missing the UI shows which keys to fill in and the
     * server refuses to create an invoice until they are set.
     *
     * @return array<string, array{enabled: bool, configured: bool, missing: array<int, string>}>
     */
    private function gatewayAvailability(): array
    {
        $bakongEnabled = (bool) config('tuition.bakong.enabled', false);
        $paywayEnabled = (bool) config('tuition.payway.enabled', false);

        $bakongMissing = $bakongEnabled ? $this->bakong->missingConfiguration() : [];
        $paywayMissing = $paywayEnabled ? $this->payway->missingConfiguration() : [];

        return [
            'bakong' => [
                'enabled' => $bakongEnabled,
                'configured' => $bakongEnabled && $bakongMissing === [],
                'missing' => $bakongMissing,
            ],
            'payway' => [
                'enabled' => $paywayEnabled,
                'configured' => $paywayEnabled && $paywayMissing === [],
                'missing' => $paywayMissing,
            ],
            'cash' => [
                'enabled' => true,
                'configured' => true,
                'missing' => [],
            ],
        ];
    }
}
