<?php

namespace App\Services\Tuition;

use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\UniversityStudent;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates the consolidated tuition invoice (header + items) and keeps the
 * legacy fee invoices in sync once everything is paid.
 */
class InvoiceService
{
    public function __construct(
        private readonly TuitionCatalog $catalog,
        private readonly AuditLogger $audit,
        private readonly TuitionPlanService $plans,
    ) {}

    /**
     * Outstanding legacy fee invoices for a student (those without any
     * tuition POS transaction). Each invoice gets `paid_total` and `balance`.
     */
    public function unpaidInvoices(UniversityStudent $student): Collection
    {
        $invoices = Invoice::query()
            ->with(['feeType', 'semester', 'payments.moneyType'])
            ->where('student_id', $student->student_id)
            ->whereIn('status_id', $this->catalog->openStatusIds())
            ->whereDoesntHave('transactions')
            ->orderBy('due_date')
            ->orderBy('invoice_id')
            ->get();

        return $invoices
            ->map(function (Invoice $invoice) {
                $currency = strtoupper($invoice->currency_code ?: 'USD');
                $paid = $invoice->payments
                    ->filter(fn (Payment $payment) => str_starts_with(strtoupper((string) ($payment->moneyType?->money_type_name ?? '')), $currency))
                    ->sum(fn (Payment $payment) => (float) $payment->paid_amount);

                $invoice->setAttribute('paid_total', round((float) $paid, 2));
                $invoice->setAttribute('balance', max(0.0, round((float) $invoice->net_amount - (float) $paid, 2)));

                return $invoice;
            })
            ->filter(fn (Invoice $invoice) => $invoice->balance > 0)
            ->values();
    }

    /**
     * @return Collection<int, FeeType>
     */
    public function activeFeeTypes(): Collection
    {
        return FeeType::query()
            ->where('is_active', true)
            ->orderBy('fee_type_name')
            ->get();
    }

    /**
     * Build the pending invoice from the selected fees.
     *
     * @param  array{
     *     student_id: int,
     *     items: array<int, array{fee_type_id: int, source_invoice_id?: ?int, amount?: float|string|null, description?: ?string}>,
     *     discount?: float|string|null,
     *     currency?: string,
     *     method?: string,
     *     notes?: ?string,
     *     expires_at?: \DateTimeInterface|string|null
     * }  $data
     */
    public function createInvoice(array $data, ?int $userId = null): Invoice
    {
        $userId ??= auth()->id() ? (int) auth()->id() : null;

        return DB::transaction(function () use ($data, $userId) {
            $student = UniversityStudent::query()->findOrFail($data['student_id']);

            $currency = strtoupper((string) ($data['currency'] ?? config('tuition.currency.default', 'USD')));
            if (! in_array($currency, ['USD', 'KHR'], true)) {
                throw ValidationException::withMessages(['currency' => 'Currency must be USD or KHR.']);
            }

            $rate = $currency === 'KHR' ? (float) config('tuition.currency.khr_per_usd', 4100) : 1.0;
            if ($rate <= 0) {
                throw ValidationException::withMessages(['currency' => 'Exchange rate is not configured.']);
            }

            $method = (string) ($data['method'] ?? 'cash');

            $rawItems = $data['items'] ?? [];
            if (! is_array($rawItems) || $rawItems === []) {
                throw ValidationException::withMessages(['items' => 'Please select at least one fee to pay.']);
            }

            $feeTypeIds = collect($rawItems)->pluck('fee_type_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
            $feeTypes = FeeType::query()->whereIn('fee_type_id', $feeTypeIds)->get()->keyBy('fee_type_id');

            $sourceInvoiceIds = collect($rawItems)->pluck('source_invoice_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
            $sourceInvoices = $sourceInvoiceIds->isEmpty()
                ? collect()
                : Invoice::query()
                    ->whereIn('invoice_id', $sourceInvoiceIds)
                    ->where('student_id', $student->student_id)
                    ->whereIn('status_id', $this->catalog->openStatusIds())
                    ->whereDoesntHave('transactions')
                    ->with(['payments.moneyType'])
                    ->get()
                    ->keyBy('invoice_id');

            $prepared = [];
            $seenSources = [];
            $semesterId = null;

            foreach ($rawItems as $raw) {
                $feeTypeId = (int) ($raw['fee_type_id'] ?? 0);
                $feeType = $feeTypes->get($feeTypeId);

                if (! $feeType || ! $feeType->is_active) {
                    throw ValidationException::withMessages(['items' => 'One of the selected fees is no longer available.']);
                }

                $sourceId = isset($raw['source_invoice_id']) && $raw['source_invoice_id'] !== null
                    ? (int) $raw['source_invoice_id']
                    : null;
                $description = trim((string) ($raw['description'] ?? '')) ?: $feeType->fee_type_name;

                if ($sourceId !== null) {
                    $source = $sourceInvoices->get($sourceId);

                    if (! $source || isset($seenSources[$sourceId])) {
                        throw ValidationException::withMessages(['items' => 'An outstanding invoice is no longer payable. Refresh the student fees.']);
                    }

                    $seenSources[$sourceId] = true;
                    $baseUsd = $this->legacyBalanceUsd($source);
                    $description .= ' ('.$source->invoice_number.')';
                    $semesterId ??= $source->semester_id;
                } else {
                    // No amount typed by the cashier → use the same price the
                    // student portal shows (term price by class / program for
                    // SEM1 / SEM2 / YEAR, otherwise fee_types.default_amount).
                    $baseUsd = array_key_exists('amount', $raw) && $raw['amount'] !== null && $raw['amount'] !== ''
                        ? (float) $raw['amount']
                        : $this->plans->amountFor($student, $feeType);
                }

                if ($baseUsd <= 0) {
                    throw ValidationException::withMessages(['items' => 'Fee amount must be greater than zero.']);
                }

                $baseUsd = round($baseUsd, 2);
                $amount = $currency === 'KHR' ? round($baseUsd * $rate) : $baseUsd;

                $prepared[] = [
                    'fee_type_id' => $feeTypeId,
                    'source_invoice_id' => $sourceId,
                    'description' => mb_substr($description, 0, 200),
                    'quantity' => 1,
                    'unit_amount' => $amount,
                    'amount' => $amount,
                    'amount_usd' => $baseUsd,
                ];
            }

            $total = round((float) array_sum(array_column($prepared, 'amount')), 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);

            if ($discount < 0) {
                throw ValidationException::withMessages(['discount' => 'Discount cannot be negative.']);
            }

            if ($discount > $total) {
                throw ValidationException::withMessages(['discount' => 'Discount cannot exceed the total amount.']);
            }

            if ($currency === 'KHR' && floor($discount) !== $discount) {
                throw ValidationException::withMessages(['discount' => 'KHR discount must be a whole number of riel.']);
            }

            $net = round($total - $discount, 2);
            if ($net <= 0) {
                throw ValidationException::withMessages(['discount' => 'The net amount to pay must be greater than zero.']);
            }

            $totalUsd = round((float) array_sum(array_column($prepared, 'amount_usd')), 2);
            $discountUsd = $currency === 'KHR' ? round($discount / $rate, 2) : $discount;
            $netUsd = max(0.0, round($totalUsd - $discountUsd, 2));

            $expiresAt = now()->addMinutes(max(1, (int) config('tuition.qr.expiry_minutes', 15)));

            // Self-service invoices stay payable for days (due date), POS
            // invoices keep the short QR lifetime.
            if (! empty($data['expires_at'])) {
                $expiresAt = $data['expires_at'] instanceof \DateTimeInterface
                    ? Carbon::instance($data['expires_at'])
                    : Carbon::parse((string) $data['expires_at']);

                if ($expiresAt->isPast()) {
                    throw ValidationException::withMessages(['expires_at' => 'The payment deadline must be in the future.']);
                }
            }

            $invoice = Invoice::query()->create([
                'invoice_number' => $this->nextInvoiceNumber(),
                'student_id' => $student->student_id,
                'fee_type_id' => $prepared[0]['fee_type_id'],
                'semester_id' => $semesterId,
                'total_amount' => $total,
                'discount_amount' => $discount,
                'net_amount' => $net,
                'net_amount_usd' => $netUsd,
                'currency_code' => $currency,
                'exchange_rate' => $rate,
                'payment_method' => $method,
                'due_date' => $expiresAt->toDateString(),
                'status_id' => $this->catalog->statusId('pending'),
                'expires_at' => $expiresAt,
                'notes' => $data['notes'] ?? null,
                // Term the invoice was issued for (sem1 / sem2 / year). The
                // amounts live on invoice_items, so changing a term or a price
                // later never rewrites an invoice that already exists.
                'academic_year_id' => $data['academic_year_id'] ?? null,
                'term_id' => $data['term_id'] ?? null,
                'period' => $data['period'] ?? null,
                'created_at' => now(),
                'created_by' => $userId,
                'updated_at' => now(),
                'updated_by' => $userId,
            ]);

            foreach ($prepared as $item) {
                InvoiceItem::query()->create($item + [
                    'invoice_id' => $invoice->invoice_id,
                    'created_at' => now(),
                ]);
            }

            $this->audit->log('invoice.created', 'invoices', $invoice->invoice_id, [
                'invoice_number' => $invoice->invoice_number,
                'student_id' => $student->student_id,
                'total' => $total,
                'discount' => $discount,
                'net' => $net,
                'currency' => $currency,
                'method' => $method,
            ], $userId);

            return $invoice->load(['items', 'student', 'feeType', 'semester']);
        });
    }

    public function nextInvoiceNumber(): string
    {
        return $this->nextSequenceNumber(
            (string) config('tuition.invoice.prefix', 'INV'),
            'invoices',
            'invoice_number'
        );
    }

    public function nextReceiptNumber(): string
    {
        return $this->nextSequenceNumber(
            (string) config('tuition.invoice.receipt_prefix', 'RCPT'),
            'payments',
            'receipt_number'
        );
    }

    public function markPaid(Invoice $invoice, ?int $userId = null): void
    {
        $userId ??= auth()->id() ? (int) auth()->id() : null;
        $paidStatusId = $this->catalog->statusId('paid');
        $now = now();

        $invoice->update([
            'status_id' => $paidStatusId,
            'paid_at' => $now,
            'updated_at' => $now,
            'updated_by' => $userId,
        ]);

        // Source fee invoices that were settled by this consolidated invoice.
        $sourceIds = InvoiceItem::query()
            ->where('invoice_id', $invoice->invoice_id)
            ->whereNotNull('source_invoice_id')
            ->pluck('source_invoice_id')
            ->all();

        if ($sourceIds !== []) {
            Invoice::query()
                ->whereIn('invoice_id', $sourceIds)
                ->whereIn('status_id', $this->catalog->openStatusIds())
                ->update([
                    'status_id' => $paidStatusId,
                    'paid_at' => $now,
                    'updated_at' => $now,
                    'updated_by' => $userId,
                ]);
        }
    }

    public function cancel(Invoice $invoice, string $reason, ?int $userId = null): void
    {
        if ($invoice->paid_at !== null || (int) $invoice->status_id === $this->catalog->statusId('paid')) {
            throw ValidationException::withMessages(['invoice' => 'A paid invoice cannot be cancelled.']);
        }

        $userId ??= auth()->id() ? (int) auth()->id() : null;

        DB::transaction(function () use ($invoice, $reason, $userId) {
            PaymentTransaction::query()
                ->where('invoice_id', $invoice->invoice_id)
                ->where('status', PaymentTransaction::STATUS_PENDING)
                ->update(['status' => PaymentTransaction::STATUS_CANCELLED, 'updated_at' => now()]);

            $invoice->update([
                'status_id' => $this->catalog->statusId('cancelled'),
                'cancel_reason' => mb_substr($reason, 0, 255),
                'updated_at' => now(),
                'updated_by' => $userId,
            ]);

            $this->audit->log('invoice.cancelled', 'invoices', $invoice->invoice_id, ['reason' => $reason], $userId);
        });
    }

    private function legacyBalanceUsd(Invoice $invoice): float
    {
        $currency = strtoupper($invoice->currency_code ?: 'USD');
        $paid = $invoice->payments
            ->filter(fn (Payment $payment) => str_starts_with(strtoupper((string) ($payment->moneyType?->money_type_name ?? '')), $currency))
            ->sum(fn (Payment $payment) => (float) $payment->paid_amount);

        $balance = max(0.0, round((float) $invoice->net_amount - (float) $paid, 2));

        if ($currency === 'USD') {
            return $balance;
        }

        $rate = (float) config('tuition.currency.khr_per_usd', 4100);

        return $rate > 0 ? round($balance / $rate, 2) : 0.0;
    }

    private function nextSequenceNumber(string $prefix, string $table, string $column): string
    {
        $base = $prefix.'-'.now()->format('Ymd').'-';

        $last = DB::table($table)
            ->where($column, 'like', $base.'%')
            ->orderByDesc($column)
            ->value($column);

        $next = $last ? ((int) substr((string) $last, strlen($base))) + 1 : 1;

        do {
            $candidate = $base.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
            $exists = DB::table($table)->where($column, $candidate)->exists();
        } while ($exists);

        return $candidate;
    }
}
