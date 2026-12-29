<?php

namespace App\Services\Tuition;

use App\Models\Invoice;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Income + outstanding fees reports, with XLSX export (openspout).
 * Amounts are grouped by payment method and currency; KHR is never mixed with USD.
 */
class ReportService
{
    public function __construct(private readonly TuitionCatalog $catalog) {}

    /**
     * @return array{
     *     from: Carbon, to: Carbon, payments: Collection, by_method: array, daily: array, monthly: array,
     *     totals: array
     * }
     */
    public function incomeReport(Carbon $from, Carbon $to): array
    {
        $payments = Payment::query()
            ->with(['student', 'paymentMethod', 'moneyType', 'invoice'])
            ->whereBetween('payment_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('payment_date')
            ->orderBy('payment_id')
            ->get();

        $byMethod = [];
        $daily = [];
        $monthly = [];
        $totals = [];

        foreach ($payments as $payment) {
            $method = $payment->paymentMethod?->payment_method_name ?? 'Unknown';
            $currency = $this->currencyCode($payment->moneyType?->money_type_name);
            $amount = (float) $payment->paid_amount;
            $date = $payment->payment_date?->format('Y-m-d') ?? 'unknown';
            $month = $payment->payment_date?->format('Y-m') ?? 'unknown';

            $byMethod[$method][$currency] ??= ['total' => 0.0, 'count' => 0];
            $byMethod[$method][$currency]['total'] += $amount;
            $byMethod[$method][$currency]['count']++;

            $daily[$date][$method][$currency] ??= ['total' => 0.0, 'count' => 0];
            $daily[$date][$method][$currency]['total'] += $amount;
            $daily[$date][$method][$currency]['count']++;

            $monthly[$month][$method][$currency] ??= ['total' => 0.0, 'count' => 0];
            $monthly[$month][$method][$currency]['total'] += $amount;
            $monthly[$month][$method][$currency]['count']++;

            $totals[$currency] ??= 0.0;
            $totals[$currency] += $amount;
        }

        ksort($byMethod);
        ksort($daily);
        ksort($monthly);
        ksort($totals);

        return [
            'from' => $from,
            'to' => $to,
            'payments' => $payments,
            'by_method' => $byMethod,
            'daily' => $daily,
            'monthly' => $monthly,
            'totals' => $totals,
        ];
    }

    /**
     * All-time income grouped by year (independent of the selected range), so
     * the yearly table always shows the full history.
     *
     * @return array<string, array<string, array<string, array{total: float, count: int}>>>
     */
    public function yearlyIncome(): array
    {
        $payments = Payment::query()
            ->with(['paymentMethod:payment_method_id,payment_method_name', 'moneyType:money_type_id,money_type_name'])
            ->orderBy('payment_date')
            ->get(['payment_id', 'payment_method_id', 'money_type_id', 'paid_amount', 'payment_date']);

        $yearly = [];

        foreach ($payments as $payment) {
            $method = $payment->paymentMethod?->payment_method_name ?? 'Unknown';
            $currency = $this->currencyCode($payment->moneyType?->money_type_name);
            $year = $payment->payment_date?->format('Y') ?? 'unknown';

            $yearly[$year][$method][$currency] ??= ['total' => 0.0, 'count' => 0];
            $yearly[$year][$method][$currency]['total'] += (float) $payment->paid_amount;
            $yearly[$year][$method][$currency]['count']++;
        }

        ksort($yearly);

        return $yearly;
    }

    /**
     * Students who paid within the range (one row per student with totals).
     *
     * @return Collection<int, array{
     *     student: mixed, payments_count: int, last_paid_at: ?Carbon, usd_total: float, khr_total: float,
     *     usd_equivalent: float, methods: array<string, int>
     * }>
     */
    public function paidStudents(Carbon $from, Carbon $to): Collection
    {
        $payments = Payment::query()
            ->with(['student.classes', 'moneyType', 'paymentMethod'])
            ->whereBetween('payment_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('payment_date')
            ->get();

        $rate = max(1.0, (float) config('tuition.currency.khr_per_usd', 4100));

        return $payments
            ->groupBy('student_id')
            ->map(function (Collection $rows) use ($rate) {
                $student = $rows->first()->student;
                $usd = 0.0;
                $khr = 0.0;
                $methods = [];
                $last = null;

                foreach ($rows as $payment) {
                    $currency = $this->currencyCode($payment->moneyType?->money_type_name);
                    $amount = (float) $payment->paid_amount;

                    if ($currency === 'KHR') {
                        $khr += $amount;
                    } else {
                        $usd += $amount;
                    }

                    $method = $payment->paymentMethod?->payment_method_name ?? 'Unknown';
                    $methods[$method] = ($methods[$method] ?? 0) + 1;

                    $date = $payment->payment_date;
                    if ($date && (! $last || $date->gt($last))) {
                        $last = $date;
                    }
                }

                return [
                    'student' => $student,
                    'payments_count' => $rows->count(),
                    'last_paid_at' => $last,
                    'usd_total' => round($usd, 2),
                    'khr_total' => round($khr, 2),
                    'usd_equivalent' => round($usd + $khr / $rate, 2),
                    'methods' => $methods,
                ];
            })
            ->sortByDesc('usd_equivalent')
            ->values();
    }

    /**
     * Students who still owe money on legacy fee invoices.
     *
     * @return Collection<int, array{student: mixed, balance_usd: float, invoices: Collection, invoices_count: int}>
     */
    public function unpaidStudents(): Collection
    {
        $invoices = Invoice::query()
            ->with(['student.classes', 'feeType', 'payments.moneyType'])
            ->whereIn('status_id', $this->catalog->openStatusIds())
            ->whereDoesntHave('transactions')
            ->orderBy('student_id')
            ->orderBy('invoice_id')
            ->get();

        $rate = max(1.0, (float) config('tuition.currency.khr_per_usd', 4100));

        return $invoices
            ->groupBy('student_id')
            ->map(function (Collection $rows) use ($rate) {
                $student = $rows->first()->student;
                $balanceUsd = 0.0;
                $count = 0;
                $open = [];

                foreach ($rows as $invoice) {
                    $currency = strtoupper($invoice->currency_code ?: 'USD');
                    $paid = $invoice->payments
                        ->filter(fn (Payment $payment) => str_starts_with(strtoupper((string) ($payment->moneyType?->money_type_name ?? '')), $currency))
                        ->sum(fn (Payment $payment) => (float) $payment->paid_amount);

                    $balance = max(0.0, round((float) $invoice->net_amount - (float) $paid, 2));

                    if ($balance <= 0) {
                        continue;
                    }

                    $invoice->setAttribute('balance', $balance);
                    $invoice->setAttribute('paid_total', round((float) $paid, 2));
                    $open[] = $invoice;
                    $count++;
                    $balanceUsd += $currency === 'USD' ? $balance : $balance / $rate;
                }

                return [
                    'student' => $student,
                    'balance_usd' => round($balanceUsd, 2),
                    'invoices' => collect($open),
                    'invoices_count' => $count,
                ];
            })
            ->filter(fn (array $row) => $row['invoices_count'] > 0)
            ->sortByDesc('balance_usd')
            ->values();
    }

    public function exportIncome(Carbon $from, Carbon $to): string
    {
        $report = $this->incomeReport($from, $to);

        $rows = [
            ['Tuition income report'],
            ['From', $from->toDateString()],
            ['To', $to->toDateString()],
            ['Generated at', now()->toDateTimeString()],
            [],
            ['Totals by currency'],
            ['Currency', 'Total'],
        ];

        foreach ($report['totals'] as $currency => $total) {
            $rows[] = [$currency, round($total, 2)];
        }

        $rows[] = [];
        $rows[] = ['Totals by method'];
        $rows[] = ['Payment method', 'Currency', 'Total', 'Payments'];

        foreach ($report['by_method'] as $method => $currencies) {
            foreach ($currencies as $currency => $data) {
                $rows[] = [$method, $currency, round($data['total'], 2), $data['count']];
            }
        }

        $rows[] = [];
        $rows[] = ['Daily income by method'];
        $rows[] = ['Date', 'Payment method', 'Currency', 'Total', 'Payments'];

        foreach ($report['daily'] as $date => $methods) {
            foreach ($methods as $method => $currencies) {
                foreach ($currencies as $currency => $data) {
                    $rows[] = [$date, $method, $currency, round($data['total'], 2), $data['count']];
                }
            }
        }

        $rows[] = [];
        $rows[] = ['Monthly income by method'];
        $rows[] = ['Month', 'Payment method', 'Currency', 'Total', 'Payments'];

        foreach ($report['monthly'] as $month => $methods) {
            foreach ($methods as $method => $currencies) {
                foreach ($currencies as $currency => $data) {
                    $rows[] = [$month, $method, $currency, round($data['total'], 2), $data['count']];
                }
            }
        }

        $rows[] = [];
        $rows[] = ['Yearly income by method (all time)'];
        $rows[] = ['Year', 'Payment method', 'Currency', 'Total', 'Payments'];

        foreach ($this->yearlyIncome() as $year => $methods) {
            foreach ($methods as $method => $currencies) {
                foreach ($currencies as $currency => $data) {
                    $rows[] = [$year, $method, $currency, round($data['total'], 2), $data['count']];
                }
            }
        }

        $rows[] = [];
        $rows[] = ['Payments'];
        $rows[] = ['Receipt', 'Date', 'Student code', 'Student', 'Invoice', 'Method', 'Currency', 'Amount'];

        foreach ($report['payments'] as $payment) {
            $student = $payment->student;
            $rows[] = [
                $payment->receipt_number,
                $payment->payment_date?->format('Y-m-d H:i'),
                (string) $student?->student_code,
                (string) ($student?->s_name_en ?: $student?->s_name_kh),
                (string) ($payment->invoice?->invoice_number ?? ''),
                (string) ($payment->paymentMethod?->payment_method_name ?? ''),
                $this->currencyCode($payment->moneyType?->money_type_name),
                round((float) $payment->paid_amount, 2),
            ];
        }

        return $this->writeXlsx('income-'.$from->format('Ymd').'-'.$to->format('Ymd'), $rows);
    }

    public function exportPaidStudents(Carbon $from, Carbon $to): string
    {
        $rows = [
            ['Students who paid'],
            ['From', $from->toDateString()],
            ['To', $to->toDateString()],
            ['Generated at', now()->toDateTimeString()],
            [],
            ['Student code', 'Student', 'Phone', 'Class', 'Payments', 'USD', 'KHR', 'USD equivalent', 'Last payment', 'Methods'],
        ];

        foreach ($this->paidStudents($from, $to) as $row) {
            $student = $row['student'];
            $rows[] = [
                (string) $student?->student_code,
                (string) ($student?->s_name_en ?: $student?->s_name_kh),
                (string) $student?->phone_number,
                $this->classNames($student),
                $row['payments_count'],
                $row['usd_total'],
                $row['khr_total'],
                $row['usd_equivalent'],
                $row['last_paid_at']?->format('Y-m-d H:i'),
                $this->methodSummary($row['methods']),
            ];
        }

        $rows[] = [];
        $rows[] = ['Payments detail'];
        $rows[] = ['Receipt', 'Date', 'Student code', 'Student', 'Invoice', 'Method', 'Currency', 'Amount'];

        $payments = Payment::query()
            ->with(['student', 'paymentMethod', 'moneyType', 'invoice'])
            ->whereBetween('payment_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('payment_date')
            ->orderBy('payment_id')
            ->get();

        foreach ($payments as $payment) {
            $student = $payment->student;
            $rows[] = [
                $payment->receipt_number,
                $payment->payment_date?->format('Y-m-d H:i'),
                (string) $student?->student_code,
                (string) ($student?->s_name_en ?: $student?->s_name_kh),
                (string) ($payment->invoice?->invoice_number ?? ''),
                (string) ($payment->paymentMethod?->payment_method_name ?? ''),
                $this->currencyCode($payment->moneyType?->money_type_name),
                round((float) $payment->paid_amount, 2),
            ];
        }

        return $this->writeXlsx('paid-students-'.$from->format('Ymd').'-'.$to->format('Ymd'), $rows);
    }

    public function exportUnpaid(): string
    {
        $rows = [
            ['Unpaid students'],
            ['Generated at', now()->toDateTimeString()],
            [],
            ['Student code', 'Student', 'Phone', 'Class', 'Outstanding invoices', 'Balance (USD equivalent)'],
        ];

        foreach ($this->unpaidStudents() as $row) {
            $student = $row['student'];
            $rows[] = [
                (string) $student?->student_code,
                (string) ($student?->s_name_en ?: $student?->s_name_kh),
                (string) $student?->phone_number,
                $this->classNames($student),
                $row['invoices_count'],
                $row['balance_usd'],
            ];
        }

        $rows[] = [];
        $rows[] = ['Invoice detail'];
        $rows[] = ['Student code', 'Student', 'Invoice', 'Fee', 'Net amount', 'Paid', 'Balance'];

        foreach ($this->unpaidStudents() as $row) {
            $student = $row['student'];
            foreach ($row['invoices'] as $invoice) {
                $rows[] = [
                    (string) $student?->student_code,
                    (string) ($student?->s_name_en ?: $student?->s_name_kh),
                    (string) $invoice->invoice_number,
                    (string) ($invoice->feeType?->fee_type_name ?? ''),
                    (float) $invoice->net_amount,
                    (float) $invoice->paid_total,
                    (float) $invoice->balance,
                ];
            }
        }

        return $this->writeXlsx('unpaid-students-'.now()->format('Ymd-His'), $rows);
    }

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
     * "A1 Batch A1, B2 Batch B2" style list for a student's classes.
     */
    public function classNames($student): string
    {
        return collect($student?->classes ?? [])
            ->map(fn ($class) => trim(($class->class_code ?? '').' '.($class->class_name ?? '')))
            ->filter()
            ->implode(', ');
    }

    /**
     * @param  array<string, int>  $methods
     */
    private function methodSummary(array $methods): string
    {
        $parts = [];

        foreach ($methods as $method => $count) {
            $parts[] = $method.' ×'.$count;
        }

        return implode(', ', $parts);
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function writeXlsx(string $baseName, array $rows): string
    {
        $directory = storage_path('app/private/exports');
        File::ensureDirectoryExists($directory);

        $path = $directory.'/'.$baseName.'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return $path;
    }
}
