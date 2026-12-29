<?php

namespace App\Services\Reports;

use App\Models\FeeType;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Payment report data for the Report Designer / Excel export.
 *
 * Nothing here writes to the database: existing payments, invoices and the
 * legacy ReportService are only read. Amounts always stay separated per
 * currency (USD and KHR are never added together) and payments that were
 * cancelled / voided are left out of every total.
 *
 *   day    → the individual transactions of that day
 *   month  → totals per day × payment method × currency
 *   year   → totals per month × payment method × currency
 *   range  → single-day range = transactions, otherwise totals per day/month
 */
class PaymentReportService
{
    public const PERIODS = ['day', 'month', 'year', 'range'];

    /** Ranges longer than this are summarised per month instead of per day. */
    private const MAX_DAILY_BUCKETS = 62;

    /**
     * Turns the request parameters into a safe date range.
     *
     * @return array{period: string, from: Carbon, to: Carbon, bucket: string, mode: string}
     */
    public function resolve(string $period, ?string $date = null, ?string $from = null, ?string $to = null): array
    {
        $period = in_array($period, self::PERIODS, true) ? $period : 'month';
        $date = $this->parseDate($date) ?? now();
        $start = $this->parseDate($from) ?? $date;
        $end = $this->parseDate($to) ?? $date;

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy(), $start->copy()];
        }

        switch ($period) {
            case 'day':
                $fromDate = $start->copy()->startOfDay();
                $toDate = $start->copy()->endOfDay();
                $bucket = 'day';
                $mode = 'transactions';
                break;

            case 'month':
                $fromDate = ($from ? $start : $date)->copy()->startOfMonth();
                $toDate = ($from ? $end : $date)->copy()->endOfMonth();
                $bucket = 'day';
                $mode = 'summary';
                break;

            case 'year':
                $fromDate = ($from ? $start : $date)->copy()->startOfYear();
                $toDate = ($from ? $end : $date)->copy()->endOfYear();
                $bucket = 'month';
                $mode = 'summary';
                break;

            default: // range
                $fromDate = $start->copy()->startOfDay();
                $toDate = $end->copy()->endOfDay();
                $sameDay = $fromDate->isSameDay($toDate);
                $bucket = $fromDate->diffInDays($toDate) > self::MAX_DAILY_BUCKETS ? 'month' : 'day';
                $mode = $sameDay ? 'transactions' : 'summary';
                break;
        }

        return [
            'period' => $period,
            'from' => $fromDate,
            'to' => $toDate,
            'bucket' => $bucket,
            'mode' => $mode,
        ];
    }

    /**
     * Full report bundle used by the preview renderer and the Excel export.
     *
     * @return array<string, mixed>
     */
    public function build(string $period, ?string $date = null, ?string $from = null, ?string $to = null): array
    {
        $range = $this->resolve($period, $date, $from, $to);
        $payments = $this->payments($range['from'], $range['to']);

        $transactions = [];
        $byMethod = [];
        $byBucket = [];
        $totals = [];
        $students = [];

        foreach ($payments as $payment) {
            $student = $payment->student;
            $method = (string) ($payment->paymentMethod?->payment_method_name ?: 'Unknown');
            $currency = $this->currencyCode($payment->moneyType?->money_type_name);
            $amount = (float) $payment->paid_amount;
            $at = $payment->payment_date ?? $payment->created_at;
            $bucket = $at ? $at->format($range['bucket'] === 'month' ? 'Y-m' : 'Y-m-d') : '';

            $transactions[] = [
                'date' => $at,
                'receipt_no' => (string) $payment->receipt_number,
                'student_code' => (string) ($student?->student_code ?? ''),
                'student_name' => (string) (($student?->s_name_en ?: $student?->s_name_kh) ?? ''),
                'student_name_kh' => (string) ($student?->s_name_kh ?? ''),
                'class_name' => $this->classNames($student),
                'invoice_no' => (string) ($payment->invoice?->invoice_number ?? ''),
                'fee_type' => (string) ($payment->invoice?->feeType?->fee_type_name ?? ''),
                'method' => $method,
                'currency' => $currency,
                'amount' => round($amount, 2),
                'remarks' => (string) ($payment->remarks ?? ''),
                'created_by' => (string) ($payment->createdBy?->username ?? ''),
            ];

            $byMethod[$method][$currency] ??= ['total' => 0.0, 'count' => 0];
            $byMethod[$method][$currency]['total'] += $amount;
            $byMethod[$method][$currency]['count']++;

            $byBucket[$bucket][$method][$currency] ??= ['total' => 0.0, 'count' => 0];
            $byBucket[$bucket][$method][$currency]['total'] += $amount;
            $byBucket[$bucket][$method][$currency]['count']++;

            $totals[$currency] = ($totals[$currency] ?? 0.0) + $amount;
            $students[(int) $payment->student_id] = true;
        }

        ksort($byMethod);
        ksort($byBucket);
        ksort($totals);

        $summaryRows = [];

        foreach ($byBucket as $bucket => $methods) {
            ksort($methods);

            foreach ($methods as $method => $currencies) {
                ksort($currencies);

                foreach ($currencies as $currency => $data) {
                    $summaryRows[] = [
                        'period' => (string) $bucket,
                        'method' => (string) $method,
                        'currency' => (string) $currency,
                        'count' => (int) $data['count'],
                        'total' => round($data['total'], 2),
                    ];
                }
            }
        }

        foreach ($byMethod as $method => $currencies) {
            ksort($currencies);

            foreach ($currencies as $currency => $data) {
                $byMethod[$method][$currency] = [
                    'total' => round($data['total'], 2),
                    'count' => (int) $data['count'],
                ];
            }
        }

        foreach ($totals as $currency => $total) {
            $totals[$currency] = round($total, 2);
        }

        return [
            'period' => $range['period'],
            'bucket' => $range['bucket'],
            'mode' => $range['mode'],
            'from' => $range['from'],
            'to' => $range['to'],
            'label' => $this->label($range),
            'range_label' => $range['from']->format('d/m/Y').' – '.$range['to']->format('d/m/Y'),
            'rows' => $transactions,
            'summary_rows' => $summaryRows,
            'by_method' => $byMethod,
            'totals' => $totals,
            'counts' => [
                'payments' => count($transactions),
                'students' => count($students),
            ],
        ];
    }

    /**
     * Students who already paid the student-card fee (ថ្លៃធ្វើកាត).
     *
     * One row per student and currency (USD / KHR never mixed). The date range
     * is optional: null or empty means every payment ever recorded. Cancelled
     * invoices and cancelled / failed transactions are left out, exactly like
     * the payment report.
     *
     * @return array<string, mixed>
     */
    public function cardFeeReport(?string $from = null, ?string $to = null): array
    {
        $feeTypes = $this->cardFeeTypes();

        $fromDate = $this->parseDate($from)?->startOfDay();
        $toDate = $this->parseDate($to)?->endOfDay();

        if ($fromDate !== null && $toDate !== null && $fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
        }

        $byKey = [];

        if ($feeTypes !== []) {
            $ids = array_keys($feeTypes);

            $query = $this->paymentsQuery()
                ->with(['student.gender', 'student.major'])
                ->when($fromDate !== null, fn (Builder $q) => $q->where('payment_date', '>=', $fromDate))
                ->when($toDate !== null, fn (Builder $q) => $q->where('payment_date', '<=', $toDate))
                ->whereHas('invoice', function (Builder $invoice) use ($ids) {
                    $invoice->whereIn('fee_type_id', $ids)
                        ->orWhereHas('items', fn (Builder $item) => $item->whereIn('fee_type_id', $ids));
                });

            foreach ($query->orderBy('payment_date')->orderBy('payment_id')->get() as $payment) {
                $student = $payment->student;
                $method = (string) ($payment->paymentMethod?->payment_method_name ?: 'Unknown');
                $currency = $this->currencyCode($payment->moneyType?->money_type_name);
                $amount = (float) $payment->paid_amount;
                $at = $payment->payment_date ?? $payment->created_at;
                $key = (int) $payment->student_id.'|'.$currency;

                $byKey[$key] ??= [
                    'student_code' => (string) ($student?->student_code ?? ''),
                    'student_name_kh' => (string) ($student?->s_name_kh ?? ''),
                    'student_name' => (string) (($student?->s_name_en ?: $student?->s_name_kh) ?? ''),
                    'gender' => (string) ($student?->gender?->gender_name ?? ''),
                    'class_name' => $this->classNames($student),
                    'major' => (string) (($student?->major?->major_name_kh ?: $student?->major?->major_name_en) ?? ''),
                    'phone' => (string) ($student?->phone_number ?? ''),
                    'invoice_no' => (string) ($payment->invoice?->invoice_number ?? ''),
                    'receipt_no' => (string) $payment->receipt_number,
                    'method' => $method,
                    'currency' => $currency,
                    'amount' => 0.0,
                    'paid_at' => $at,
                    'payments_count' => 0,
                    'student_id' => (int) $payment->student_id,
                ];

                $byKey[$key]['amount'] += $amount;
                $byKey[$key]['payments_count']++;

                // The newest payment defines the invoice / receipt / date shown.
                if ($at !== null && ($byKey[$key]['paid_at'] === null || $at->gt($byKey[$key]['paid_at']))) {
                    $byKey[$key]['paid_at'] = $at;
                    $byKey[$key]['invoice_no'] = (string) ($payment->invoice?->invoice_number ?? '');
                    $byKey[$key]['receipt_no'] = (string) $payment->receipt_number;
                    $byKey[$key]['method'] = $method;
                }
            }
        }

        $rows = array_values($byKey);
        usort($rows, fn (array $a, array $b) => strcmp($a['student_code'], $b['student_code']));

        $totals = [];
        $byMethod = [];
        $students = [];
        $paymentsCount = 0;

        foreach ($rows as $index => $row) {
            $currency = (string) $row['currency'];
            $method = (string) $row['method'];
            $amount = round((float) $row['amount'], 2);

            $totals[$currency] = round(($totals[$currency] ?? 0.0) + $amount, 2);

            $byMethod[$method][$currency] ??= ['total' => 0.0, 'count' => 0];
            $byMethod[$method][$currency]['total'] = round($byMethod[$method][$currency]['total'] + $amount, 2);
            $byMethod[$method][$currency]['count'] += (int) $row['payments_count'];

            $students[(int) $row['student_id']] = true;
            $paymentsCount += (int) $row['payments_count'];

            $rows[$index]['amount'] = $amount;
            unset($rows[$index]['student_id']);
        }

        ksort($totals);
        ksort($byMethod);

        $rangeLabel = ($fromDate !== null || $toDate !== null)
            ? ($fromDate?->format('d/m/Y') ?? '…').' – '.($toDate?->format('d/m/Y') ?? '…')
            : 'ទាំងអស់ (All time)';

        return [
            'period' => 'card_fee',
            'bucket' => 'day',
            'mode' => 'card_fee',
            'from' => $fromDate,
            'to' => $toDate,
            'label' => 'សិស្សបានបង់ថ្លៃកាត · '.$rangeLabel,
            'range_label' => $rangeLabel,
            'rows' => $rows,
            'summary_rows' => [],
            'by_method' => $byMethod,
            'totals' => $totals,
            'counts' => [
                'payments' => $paymentsCount,
                'students' => count($students),
            ],
            'card_fee_types' => array_values($feeTypes),
            'has_fee_type' => $feeTypes !== [],
        ];
    }

    /**
     * Fee types that count as the student-card fee (ថ្លៃធ្វើកាត): the codes in
     * config.report_designer.card_fee.codes plus any name that contains one of
     * the keywords.
     *
     * @return array<int, string> [fee_type_id => fee_type_name]
     */
    public function cardFeeTypes(): array
    {
        $codes = array_map(
            static fn ($code) => strtoupper(trim((string) $code)),
            (array) config('report_designer.card_fee.codes', ['IDCARD'])
        );

        $keywords = array_values(array_filter(array_map(
            static fn ($keyword) => mb_strtolower(trim((string) $keyword)),
            (array) config('report_designer.card_fee.keywords', ['កាត', 'card'])
        ), static fn (string $keyword) => $keyword !== ''));

        $matched = [];

        foreach (FeeType::query()->orderBy('fee_type_id')->get() as $feeType) {
            $code = strtoupper((string) $feeType->fee_type_code);
            $name = mb_strtolower((string) $feeType->fee_type_name);
            $isCardFee = in_array($code, $codes, true);

            if (! $isCardFee) {
                foreach ($keywords as $keyword) {
                    if (mb_strpos($name, $keyword) !== false) {
                        $isCardFee = true;

                        break;
                    }
                }
            }

            if ($isCardFee) {
                $matched[(int) $feeType->fee_type_id] = (string) $feeType->fee_type_name;
            }
        }

        return $matched;
    }

    /**
     * Payments of the range, without the cancelled / voided ones.
     *
     * @return Collection<int, Payment>
     */
    private function payments(Carbon $from, Carbon $to): Collection
    {
        return $this->paymentsQuery()
            ->whereBetween('payment_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('payment_date')
            ->orderBy('payment_id')
            ->get();
    }

    /**
     * Base payment query: eager loads + the cancelled / voided exclusions.
     *
     * A payment is skipped when its invoice was cancelled, or when the gateway
     * transaction it came from ended as cancelled / failed / expired. Payments
     * without an invoice or without a transaction (plain cash) are kept.
     */
    private function paymentsQuery(): Builder
    {
        $invoiceStatuses = array_values(array_map(
            static fn ($status) => mb_strtolower(trim((string) $status)),
            (array) config('report_designer.exports.exclude_invoice_statuses', ['cancelled'])
        ));

        $transactionStatuses = array_values(array_map(
            static fn ($status) => mb_strtolower(trim((string) $status)),
            (array) config('report_designer.exports.exclude_transaction_statuses', ['cancelled', 'failed', 'expired'])
        ));

        return Payment::query()
            ->with(['student.classes', 'paymentMethod', 'moneyType', 'createdBy', 'invoice.feeType', 'invoice.status', 'transaction'])
            ->where(function (Builder $query) use ($invoiceStatuses) {
                $query->whereNull('invoice_id');

                if ($invoiceStatuses !== []) {
                    $query->orWhereDoesntHave('invoice.status', function (Builder $status) use ($invoiceStatuses) {
                        $status->whereRaw(
                            'LOWER(status_name) IN ('.implode(',', array_fill(0, count($invoiceStatuses), '?')).')',
                            $invoiceStatuses
                        );
                    });
                } else {
                    $query->orWhereNotNull('invoice_id');
                }
            })
            ->where(function (Builder $query) use ($transactionStatuses) {
                $query->whereNull('transaction_id');

                if ($transactionStatuses !== []) {
                    $query->orWhereHas('transaction', function (Builder $transaction) use ($transactionStatuses) {
                        $transaction->whereNotIn('status', $transactionStatuses);
                    });
                } else {
                    $query->orWhereNotNull('transaction_id');
                }
            });
    }

    /**
     * @param  array{period: string, from: Carbon, to: Carbon, bucket: string, mode: string}  $range
     */
    private function label(array $range): string
    {
        return match ($range['period']) {
            'day' => 'ប្រចាំថ្ងៃ '.$range['from']->format('d/m/Y'),
            'month' => 'ប្រចាំខែ '.$range['from']->format('m/Y'),
            'year' => 'ប្រចាំឆ្នាំ '.$range['from']->format('Y'),
            default => 'ចាប់ពី '.$range['from']->format('d/m/Y').' ដល់ '.$range['to']->format('d/m/Y'),
        };
    }

    private function parseDate(?string $value): ?Carbon
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * USD / KHR code of a money type name ("KHR - Cambodian Riel" → KHR).
     */
    public function currencyCode(?string $moneyTypeName): string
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

    /**
     * "A1 Batch A1, B2 Batch B2" style list of a student's classes.
     */
    public function classNames($student): string
    {
        return collect($student?->classes ?? [])
            ->map(fn ($class) => trim(($class->class_code ?? '').' '.($class->class_name ?? '')))
            ->filter()
            ->implode(', ');
    }
}
