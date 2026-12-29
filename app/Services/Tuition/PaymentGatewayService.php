<?php

namespace App\Services\Tuition;

use App\Exceptions\PaymentGatewayException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Services\Bakong\BakongClient;
use App\Services\Payway\PaywayClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Owns the QR payment lifecycle:
 *   pending invoice -> QR (Bakong KHQR / ABA PayWay) -> server-side verification
 *   -> exactly one payment + receipt.
 *
 * PAID is only ever set here, after the gateway API confirms the transaction
 * AND the amount + currency match the pending invoice.
 */
class PaymentGatewayService
{
    public function __construct(
        private readonly BakongClient $bakong,
        private readonly PaywayClient $payway,
        private readonly QrImageRenderer $qrRenderer,
        private readonly InvoiceService $invoices,
        private readonly TuitionCatalog $catalog,
        private readonly AuditLogger $audit,
        private readonly ReceiptService $receipts,
        private readonly \App\Services\Access\StudentAccessService $access,
    ) {}

    /**
     * @param  int|null  $qrMinutes  Override the QR lifetime (self-service invoices
     *                               stay payable for days but each QR is short-lived).
     */
    public function startOnlinePayment(Invoice $invoice, string $gateway, ?int $userId = null, ?int $qrMinutes = null): PaymentTransaction
    {
        return match ($gateway) {
            PaymentTransaction::GATEWAY_BAKONG => $this->startBakong($invoice, $userId, $qrMinutes),
            PaymentTransaction::GATEWAY_PAYWAY => $this->startPayway($invoice, $userId, $qrMinutes),
            default => throw new InvalidArgumentException('Unsupported QR payment gateway: '.$gateway),
        };
    }

    /**
     * Which gateways are enabled and fully configured (used by the POS and the
     * student self-service portal).
     *
     * @return array<string, array{enabled: bool, configured: bool, missing: array<int, string>}>
     */
    public function availability(): array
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

    /**
     * Fails fast (before an invoice is created) when a gateway is disabled or
     * missing its .env credentials, listing the exact keys to fill in.
     */
    public function assertGatewayReady(string $gateway, ?string $currency = null): void
    {
        if ($gateway === PaymentTransaction::GATEWAY_BAKONG) {
            if (! $this->bakong->isEnabled()) {
                throw new PaymentGatewayException('Bakong KHQR is disabled (BAKONG_ENABLED=false).', 'bakong');
            }

            $missing = $this->bakong->missingConfiguration();

            if ($missing !== []) {
                throw new PaymentGatewayException(
                    'Bakong KHQR is not configured. Set '.implode(', ', $missing).' in .env and run: php artisan config:clear',
                    'bakong',
                    ['missing' => $missing]
                );
            }

            return;
        }

        if ($gateway === PaymentTransaction::GATEWAY_PAYWAY) {
            if (! $this->payway->isEnabled()) {
                throw new PaymentGatewayException('ABA PayWay is disabled (PAYWAY_ENABLED=false).', 'payway');
            }

            $missing = $this->payway->missingConfiguration();

            if ($missing !== []) {
                throw new PaymentGatewayException(
                    'ABA PayWay is not configured. Set '.implode(', ', $missing).' in .env and run: php artisan config:clear',
                    'payway',
                    ['missing' => $missing]
                );
            }

            // KHQRPay (ABA Pay KHQRcc) only accepts USD amounts.
            if ($this->payway->usesKhqrpay() && $currency !== null && strtoupper($currency) !== 'USD') {
                throw new PaymentGatewayException(
                    'ABA Pay (KHQRPay) supports USD only. Please charge in USD or use Bakong KHQR for KHR.',
                    'payway'
                );
            }

            return;
        }

        if ($gateway === PaymentTransaction::GATEWAY_CASH) {
            return;
        }

        throw new InvalidArgumentException('Unsupported payment gateway: '.$gateway);
    }

    private function startBakong(Invoice $invoice, ?int $userId, ?int $qrMinutes = null): PaymentTransaction
    {
        $this->assertGatewayReady(PaymentTransaction::GATEWAY_BAKONG);

        $config = config('tuition.bakong');
        $accountId = trim((string) ($config['account_id'] ?? ''));

        // A token is required later to verify the payment, so fail early if we
        // cannot obtain or renew one.
        $this->bakong->getToken();

        $invoice->loadMissing(['items', 'student']);
        $expiresAt = $this->resolveExpiry($invoice, $qrMinutes);

        $builder = new KhqrPayload(
            $accountId,
            (string) ($config['merchant_name'] ?? 'School'),
            (string) ($config['merchant_city'] ?? 'Phnom Penh'),
            (string) ($config['merchant_category_code'] ?? '5999'),
        );

        $created = $builder->generate(
            (float) $invoice->net_amount,
            (string) $invoice->currency_code,
            (string) $invoice->invoice_number,
            (int) floor(now()->getTimestamp() * 1000),
            (int) ($expiresAt->getTimestamp() * 1000),
            'Tuition',
            'POS',
            $invoice->student?->phone_number ?: null,
        );

        return $this->persistTransaction($invoice, [
            'gateway' => PaymentTransaction::GATEWAY_BAKONG,
            'md5' => $created['md5'],
            'qr_payload' => $created['qr'],
            'amount' => (float) $invoice->net_amount,
            'currency' => (string) $invoice->currency_code,
            'expires_at' => $expiresAt,
            'created_by' => $userId,
        ]);
    }

    private function startPayway(Invoice $invoice, ?int $userId, ?int $qrMinutes = null): PaymentTransaction
    {
        $this->assertGatewayReady(PaymentTransaction::GATEWAY_PAYWAY, (string) $invoice->currency_code);

        $invoice->loadMissing(['items', 'student']);
        $expiresAt = $this->resolveExpiry($invoice, $qrMinutes);

        $tranId = $this->generateTranId($invoice);
        $name = $this->splitName((string) ($invoice->student?->s_name_en ?: $invoice->student?->s_name_kh ?: ''));

        $items = $invoice->items->map(fn ($item) => [
            'name' => (string) $item->description,
            'quantity' => (int) $item->quantity,
            'price' => (float) $item->unit_amount,
        ])->all();

        $lifetime = max(3, (int) ceil(now()->diffInMinutes($expiresAt, false)));

        // KHQRPay uses success_url + remark; the official PayWay uses callback_url + return_params.
        $callbackUrl = $this->payway->usesKhqrpay()
            ? route('tuition.webhooks.khqrpay')
            : route('tuition.webhooks.payway');

        $remarkParts = array_filter([
            (string) $invoice->invoice_number,
            (string) ($invoice->student?->student_code ?? ''),
        ]);

        $result = $this->payway->generateKhqr([
            'tran_id' => $tranId,
            'amount' => (float) $invoice->net_amount,
            'currency' => (string) $invoice->currency_code,
            'first_name' => $name['first'],
            'last_name' => $name['last'],
            'email' => $invoice->student?->email,
            'phone' => $invoice->student?->phone_number,
            'items' => $items,
            'callback_url' => $callbackUrl,
            'return_params' => (string) $invoice->invoice_number,
            'remark' => implode(' · ', $remarkParts),
            'lifetime_minutes' => $lifetime,
        ]);

        return $this->persistTransaction($invoice, [
            'gateway' => PaymentTransaction::GATEWAY_PAYWAY,
            'tran_id' => $tranId,
            'qr_payload' => $result['qr_string'],
            'deep_link' => $result['deep_link'] ? mb_substr($result['deep_link'], 0, 500) : null,
            'amount' => (float) $invoice->net_amount,
            'currency' => (string) $invoice->currency_code,
            'expires_at' => $expiresAt,
            'created_by' => $userId,
            'gateway_raw' => $result['raw'] ?? [],
        ]);
    }

    private function resolveExpiry(Invoice $invoice, ?int $ttlMinutes = null): Carbon
    {
        $limit = $invoice->expires_at ?? now()->addMinutes(max(1, (int) config('tuition.qr.expiry_minutes', 15)));

        if ($limit->isPast()) {
            throw ValidationException::withMessages([
                'invoice' => 'This invoice has expired. Please create a new invoice for the student.',
            ]);
        }

        if (! $invoice->expires_at) {
            $invoice->update(['expires_at' => $limit, 'updated_at' => now()]);
        }

        if ($ttlMinutes !== null && $ttlMinutes > 0) {
            $ttlExpiry = now()->addMinutes($ttlMinutes);

            return $ttlExpiry->lt($limit) ? $ttlExpiry : $limit;
        }

        return $limit;
    }

    private function persistTransaction(Invoice $invoice, array $attributes): PaymentTransaction
    {
        return DB::transaction(function () use ($invoice, $attributes) {
            // Serialise QR attempts for the same invoice.
            Invoice::query()->whereKey($invoice->invoice_id)->lockForUpdate()->first();

            // Only one live QR per invoice.
            PaymentTransaction::query()
                ->where('invoice_id', $invoice->invoice_id)
                ->where('status', PaymentTransaction::STATUS_PENDING)
                ->update(['status' => PaymentTransaction::STATUS_CANCELLED, 'updated_at' => now()]);

            $userId = $attributes['created_by'] ?? (auth()->id() ? (int) auth()->id() : null);

            $transaction = PaymentTransaction::query()->create([
                'invoice_id' => $invoice->invoice_id,
                'gateway' => $attributes['gateway'],
                'tran_id' => $attributes['tran_id'] ?? null,
                'md5' => $attributes['md5'] ?? null,
                'qr_payload' => $attributes['qr_payload'],
                'deep_link' => $attributes['deep_link'] ?? null,
                'amount' => $attributes['amount'],
                'currency_code' => $attributes['currency'],
                'status' => PaymentTransaction::STATUS_PENDING,
                'expires_at' => $attributes['expires_at'],
                'gateway_response' => isset($attributes['gateway_raw']) ? json_encode($attributes['gateway_raw']) : null,
                'created_by' => $userId,
            ]);

            $path = $this->qrRenderer->store(
                (string) $attributes['qr_payload'],
                'qr/'.$transaction->transaction_id.'-'.$transaction->gateway.'.png'
            );

            $transaction->update(['qr_image_path' => $path]);

            $invoice->update([
                'payment_method' => $transaction->gateway,
                'updated_at' => now(),
                'updated_by' => $userId,
            ]);

            $this->audit->log('transaction.created', 'payment_transactions', $transaction->transaction_id, [
                'invoice_id' => $invoice->invoice_id,
                'gateway' => $transaction->gateway,
                'amount' => (float) $transaction->amount,
                'currency' => $transaction->currency_code,
                'md5' => $transaction->md5,
                'tran_id' => $transaction->tran_id,
            ], $userId);

            return $transaction->fresh();
        });
    }

    /**
     * Cash is entered by the cashier (an authenticated server-side action) and
     * is recorded immediately with an audit trail.
     */
    public function recordCashPayment(Invoice $invoice, ?int $userId = null, ?string $reference = null): Payment
    {
        $userId ??= auth()->id() ? (int) auth()->id() : null;

        $payment = DB::transaction(function () use ($invoice, $userId, $reference) {
            $lockedInvoice = Invoice::query()->whereKey($invoice->invoice_id)->lockForUpdate()->firstOrFail();

            if ($lockedInvoice->paid_at !== null || (int) $lockedInvoice->status_id === $this->catalog->statusId('paid')) {
                throw ValidationException::withMessages(['invoice' => 'This invoice has already been paid.']);
            }

            if (Payment::query()->where('invoice_id', $lockedInvoice->invoice_id)->exists()) {
                throw ValidationException::withMessages(['invoice' => 'A payment already exists for this invoice.']);
            }

            PaymentTransaction::query()
                ->where('invoice_id', $lockedInvoice->invoice_id)
                ->where('status', PaymentTransaction::STATUS_PENDING)
                ->update(['status' => PaymentTransaction::STATUS_CANCELLED, 'updated_at' => now()]);

            $transaction = PaymentTransaction::query()->create([
                'invoice_id' => $lockedInvoice->invoice_id,
                'gateway' => PaymentTransaction::GATEWAY_CASH,
                'tran_id' => 'CASH-'.$lockedInvoice->invoice_id.'-'.now()->format('ymdHis').'-'.random_int(10, 99),
                'amount' => $lockedInvoice->net_amount,
                'currency_code' => $lockedInvoice->currency_code,
                'status' => PaymentTransaction::STATUS_PAID,
                'expires_at' => $lockedInvoice->expires_at,
                'paid_at' => now(),
                'verified_at' => now(),
                'gateway_ref' => $reference ? mb_substr($reference, 0, 120) : null,
                'created_by' => $userId,
            ]);

            $payment = $this->createPaymentRow($lockedInvoice, $transaction, $reference ?: 'CASH-'.$transaction->transaction_id, $userId);
            $this->invoices->markPaid($lockedInvoice, $userId);

            $this->audit->log('payment.cash_recorded', 'payments', $payment->payment_id, [
                'invoice_id' => $lockedInvoice->invoice_id,
                'amount' => (float) $payment->paid_amount,
                'currency' => $lockedInvoice->currency_code,
                'reference' => $reference,
            ], $userId);

            return $payment;
        });

        $this->afterPaid($payment);

        return $payment;
    }

    private function createPaymentRow(Invoice $invoice, PaymentTransaction $transaction, string $reference, ?int $userId): Payment
    {
        $payment = Payment::query()->create([
            'receipt_number' => $this->invoices->nextReceiptNumber(),
            'invoice_id' => $invoice->invoice_id,
            'student_id' => $invoice->student_id,
            'paid_amount' => $transaction->amount,
            'payment_date' => now(),
            'payment_method_id' => $this->catalog->paymentMethodId($transaction->gateway),
            'money_type_id' => $this->catalog->moneyTypeId($transaction->currency_code),
            'bank_transaction_ref' => mb_substr($reference, 0, 100),
            'remarks' => $this->paymentRemarks($transaction, $reference),
            'transaction_id' => $transaction->transaction_id,
            'created_at' => now(),
            'created_by' => $userId ?? $transaction->created_by,
        ]);

        return $payment->load(['student', 'invoice.items', 'paymentMethod', 'moneyType', 'createdBy', 'transaction']);
    }

    private function paymentRemarks(PaymentTransaction $transaction, string $reference): string
    {
        $label = match ($transaction->gateway) {
            PaymentTransaction::GATEWAY_BAKONG => 'Bakong KHQR',
            PaymentTransaction::GATEWAY_PAYWAY => 'ABA PayWay KHQR',
            default => 'Cash',
        };

        return mb_substr(trim('Tuition '.$label.' '.$reference), 0, 5000);
    }

    /**
     * Ask the gateway for the real status of a pending transaction.
     * Never trusts the browser: this is the only path to PAID for QR payments.
     *
     * @return array<string, mixed>
     */
    public function verifyTransaction(PaymentTransaction $transaction): array
    {
        $transaction->refresh();

        if ($transaction->status === PaymentTransaction::STATUS_PAID) {
            return $this->result($transaction, 'paid', [
                'payment_id' => $transaction->payment?->payment_id,
                'receipt_number' => $transaction->payment?->receipt_number,
            ]);
        }

        if ($transaction->status !== PaymentTransaction::STATUS_PENDING) {
            return $this->result($transaction, $transaction->status);
        }

        try {
            $gatewayResult = match ($transaction->gateway) {
                PaymentTransaction::GATEWAY_BAKONG => $this->bakong->checkTransactionByMd5((string) $transaction->md5),
                PaymentTransaction::GATEWAY_PAYWAY => $this->payway->checkTransaction((string) $transaction->tran_id),
                default => ['status' => 'pending', 'amount' => 0.0, 'currency' => '', 'ref' => null, 'raw' => []],
            };
        } catch (Throwable $e) {
            Log::warning('Payment verification failed', [
                'transaction_id' => $transaction->transaction_id,
                'gateway' => $transaction->gateway,
                'error' => $e->getMessage(),
            ]);

            return $this->result($transaction, 'pending', ['gateway_error' => true]);
        }

        if ($gatewayResult['status'] === 'paid') {
            // A payment confirmed by the gateway always wins over the local timer.
            return $this->finalizePaid($transaction, $gatewayResult);
        }

        if ($gatewayResult['status'] === 'failed') {
            return $this->markFailed($transaction, $gatewayResult);
        }

        if ($transaction->isExpired()) {
            $this->markExpired($transaction);

            return $this->result($transaction->fresh(), 'expired');
        }

        return $this->result($transaction, 'pending');
    }

    /**
     * @param  array<string, mixed>  $gatewayResult
     * @return array<string, mixed>
     */
    public function finalizePaid(PaymentTransaction $transaction, array $gatewayResult): array
    {
        $outcome = DB::transaction(function () use ($transaction, $gatewayResult) {
            $locked = PaymentTransaction::query()->whereKey($transaction->transaction_id)->lockForUpdate()->firstOrFail();

            // Another poll / callback already finalised this transaction.
            if ($locked->status === PaymentTransaction::STATUS_PAID) {
                return [
                    'status' => 'paid',
                    'transaction' => $locked,
                    'payment' => $locked->payment,
                    'newly_paid' => false,
                ];
            }

            $expectedCurrency = strtoupper((string) $locked->currency_code);
            $paidCurrency = strtoupper((string) ($gatewayResult['currency'] ?? ''));
            $expectedAmount = round((float) $locked->amount, 2);
            $paidAmount = round((float) ($gatewayResult['amount'] ?? 0), 2);

            $amountMatches = abs($expectedAmount - $paidAmount) < 0.01;
            $currencyMatches = $paidCurrency !== '' && $paidCurrency === $expectedCurrency;

            if (! $amountMatches || ! $currencyMatches) {
                $locked->update([
                    'status' => PaymentTransaction::STATUS_FAILED,
                    'verified_at' => now(),
                    'gateway_response' => json_encode([
                        'mismatch' => true,
                        'expected' => ['amount' => $expectedAmount, 'currency' => $expectedCurrency],
                        'received' => ['amount' => $paidAmount, 'currency' => $paidCurrency],
                        'raw' => $gatewayResult['raw'] ?? [],
                    ]),
                ]);

                $this->audit->log('transaction.mismatch', 'payment_transactions', $locked->transaction_id, [
                    'expected_amount' => $expectedAmount,
                    'expected_currency' => $expectedCurrency,
                    'paid_amount' => $paidAmount,
                    'paid_currency' => $paidCurrency,
                ]);

                $invoiceNumber = (string) Invoice::query()->whereKey($locked->invoice_id)->value('invoice_number');

                return [
                    'status' => 'failed',
                    'transaction' => $locked->fresh(),
                    'payment' => null,
                    'newly_paid' => false,
                    'reason' => 'amount_currency_mismatch',
                    'alert' => implode("\n", [
                        '⚠️ <b>Payment mismatch — invoice NOT marked as paid</b>',
                        'Invoice: <code>'.$invoiceNumber.'</code>',
                        'Expected: '.number_format($expectedAmount, 2).' '.$expectedCurrency,
                        'Received: '.number_format($paidAmount, 2).' '.($paidCurrency !== '' ? $paidCurrency : '—'),
                        'Gateway: '.$locked->gateway.' · transaction #'.$locked->transaction_id,
                        'Please check with the payer and refund manually if needed.',
                    ]),
                ];
            }

            $invoice = Invoice::query()->whereKey($locked->invoice_id)->lockForUpdate()->firstOrFail();

            // Double payment guard: one payment per invoice, ever.
            $existing = Payment::query()->where('invoice_id', $invoice->invoice_id)->lockForUpdate()->first();

            if ($existing) {
                $locked->update([
                    'status' => PaymentTransaction::STATUS_FAILED,
                    'verified_at' => now(),
                    'gateway_response' => json_encode([
                        'duplicate_payment' => true,
                        'existing_payment_id' => $existing->payment_id,
                        'raw' => $gatewayResult['raw'] ?? [],
                    ]),
                ]);

                $this->audit->log('transaction.duplicate_payment', 'payment_transactions', $locked->transaction_id, [
                    'invoice_id' => $invoice->invoice_id,
                    'existing_payment_id' => $existing->payment_id,
                    'amount' => $paidAmount,
                    'currency' => $paidCurrency,
                ]);

                return [
                    'status' => 'paid',
                    'transaction' => $locked->fresh(),
                    'payment' => $existing,
                    'newly_paid' => false,
                    'duplicate' => true,
                    'alert' => implode("\n", [
                        '⚠️ <b>Duplicate payment detected</b>',
                        'Invoice: <code>'.$invoice->invoice_number.'</code>',
                        'Already paid with receipt <code>'.$existing->receipt_number.'</code>',
                        'Second payment: '.number_format($paidAmount, 2).' '.$paidCurrency.' via '.$locked->gateway.' (transaction #'.$locked->transaction_id.')',
                        'No second receipt was created — please arrange a refund.',
                    ]),
                ];
            }

            $locked->update([
                'status' => PaymentTransaction::STATUS_PAID,
                'paid_at' => now(),
                'verified_at' => now(),
                'gateway_ref' => isset($gatewayResult['ref']) ? mb_substr((string) $gatewayResult['ref'], 0, 120) : null,
                'gateway_response' => json_encode($gatewayResult['raw'] ?? []),
            ]);

            $reference = (string) ($gatewayResult['ref'] ?? $locked->md5 ?? $locked->tran_id ?? '');
            $payment = $this->createPaymentRow($invoice, $locked->fresh(), $reference, $locked->created_by);

            $this->invoices->markPaid($invoice, $locked->created_by);

            $this->audit->log('payment.paid', 'payments', $payment->payment_id, [
                'invoice_id' => $invoice->invoice_id,
                'gateway' => $locked->gateway,
                'amount' => $expectedAmount,
                'currency' => $expectedCurrency,
                'ref' => $gatewayResult['ref'] ?? null,
            ]);

            return [
                'status' => 'paid',
                'transaction' => $locked->fresh(),
                'payment' => $payment,
                'newly_paid' => true,
            ];
        });

        if (! empty($outcome['alert'])) {
            try {
                $this->receipts->alertAdmin((string) $outcome['alert']);
            } catch (Throwable $e) {
                Log::warning('Admin Telegram alert failed', ['error' => $e->getMessage()]);
            }
        }

        if ($outcome['newly_paid'] && $outcome['payment']) {
            $this->afterPaid($outcome['payment']);
        }

        return $this->result($outcome['transaction'], $outcome['status'], array_filter([
            'payment_id' => $outcome['payment']?->payment_id,
            'receipt_number' => $outcome['payment']?->receipt_number,
            'reason' => $outcome['reason'] ?? null,
            'duplicate' => $outcome['duplicate'] ?? null,
        ], fn ($value) => $value !== null));
    }

    /**
     * Re-checks every live QR transaction. Called by the scheduler so a payment
     * is still captured when the cashier closed the browser tab.
     *
     * @return array{checked: int, paid: int}
     */
    public function reconcilePending(int $limit = 50): array
    {
        $transactions = PaymentTransaction::query()
            ->where('status', PaymentTransaction::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now()->subDay())
            ->orderBy('transaction_id')
            ->limit($limit)
            ->get();

        $paid = 0;

        foreach ($transactions as $transaction) {
            $result = $this->verifyTransaction($transaction);

            if (($result['status'] ?? null) === 'paid') {
                $paid++;
            }
        }

        return ['checked' => $transactions->count(), 'paid' => $paid];
    }

    private function markFailed(PaymentTransaction $transaction, array $gatewayResult): array
    {
        DB::transaction(function () use ($transaction, $gatewayResult) {
            $locked = PaymentTransaction::query()->whereKey($transaction->transaction_id)->lockForUpdate()->first();

            if ($locked && $locked->status === PaymentTransaction::STATUS_PENDING) {
                $locked->update([
                    'status' => PaymentTransaction::STATUS_FAILED,
                    'verified_at' => now(),
                    'gateway_response' => json_encode($gatewayResult['raw'] ?? []),
                ]);

                $this->audit->log('transaction.failed', 'payment_transactions', $locked->transaction_id, [
                    'gateway' => $locked->gateway,
                ]);
            }
        });

        return $this->result($transaction->fresh(), 'failed');
    }

    private function markExpired(PaymentTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $locked = PaymentTransaction::query()->whereKey($transaction->transaction_id)->lockForUpdate()->first();

            if ($locked && $locked->status === PaymentTransaction::STATUS_PENDING && $locked->isExpired()) {
                $locked->update(['status' => PaymentTransaction::STATUS_EXPIRED, 'updated_at' => now()]);

                $this->audit->log('transaction.expired', 'payment_transactions', $locked->transaction_id, [
                    'gateway' => $locked->gateway,
                ]);
            }
        });
    }

    private function afterPaid(Payment $payment): void
    {
        try {
            $this->receipts->generatePdf($payment);
        } catch (Throwable $e) {
            Log::error('Receipt PDF generation failed', [
                'payment_id' => $payment->payment_id,
                'error' => $e->getMessage(),
            ]);
        }

        try {
            $this->receipts->sendToTelegram($payment->fresh());
        } catch (Throwable $e) {
            Log::error('Receipt Telegram delivery failed', [
                'payment_id' => $payment->payment_id,
                'error' => $e->getMessage(),
            ]);
        }

        try {
            // Copy of the receipt to the cashier / admin Telegram groups.
            $this->receipts->notifyStaffPayment($payment->fresh());
        } catch (Throwable $e) {
            Log::error('Staff group Telegram delivery failed', [
                'payment_id' => $payment->payment_id,
                'error' => $e->getMessage(),
            ]);
        }

        try {
            // Payment verified as PAID → unlock the paid period (semester 1 /
            // semester 2 / full year) for the student's login.
            $this->access->activateForPayment($payment->fresh());
        } catch (Throwable $e) {
            Log::error('Student access activation failed', [
                'payment_id' => $payment->payment_id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function result(PaymentTransaction $transaction, string $status, array $extra = []): array
    {
        return array_merge([
            'status' => $status,
            'transaction_id' => $transaction->transaction_id,
            'invoice_id' => $transaction->invoice_id,
            'gateway' => $transaction->gateway,
            'remaining_seconds' => $status === PaymentTransaction::STATUS_PENDING ? $transaction->remainingSeconds() : 0,
            'paid_at' => $transaction->paid_at?->toIso8601String(),
        ], $extra);
    }

    private function generateTranId(Invoice $invoice): string
    {
        $prefix = mb_substr((string) config('tuition.payway.tran_id_prefix', 'TU'), 0, 4);
        $base = $prefix.now()->format('ymd').'-'.str_pad((string) $invoice->invoice_id, 6, '0', STR_PAD_LEFT);

        do {
            $candidate = mb_substr($base.random_int(10, 99), 0, 20);
            $exists = PaymentTransaction::query()->where('tran_id', $candidate)->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * @return array{first: string, last: string}
     */
    private function splitName(string $name): array
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($parts === []) {
            return ['first' => 'Student', 'last' => ''];
        }

        if (count($parts) === 1) {
            return ['first' => $parts[0], 'last' => ''];
        }

        $last = array_pop($parts);

        return ['first' => implode(' ', $parts), 'last' => $last];
    }
}
