<?php

namespace App\Services\InvoiceDesigner;

use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Tuition\KhqrPayload;
use App\Services\Tuition\QrImageRenderer;
use Throwable;

/**
 * Builds the value of every whitelisted {{placeholder}} for the Invoice
 * Designer (live preview, print and PDF).
 *
 * Every value is already HTML-escaped: template HTML is never rendered as
 * Blade/PHP, the placeholders are replaced in a single pass so a value that
 * contains "{{...}}" can never be expanded twice.
 */
class DocumentContext
{
    public function __construct(
        private readonly QrImageRenderer $qr,
        private readonly AmountInWords $words,
    ) {}

    /**
     * Demo invoice used by the designer preview when no real invoice is picked.
     *
     * @return array<string, string>
     */
    public function sample(): array
    {
        return $this->sampleBundle()['placeholders'];
    }

    /**
     * Sample invoice for the live preview + the structured items used by the
     * items table block.
     *
     * @return array{placeholders: array<string, string>, items: array<int, array<string, mixed>>, currency: string}
     */
    public function sampleBundle(): array
    {
        $rate = (float) (config('tuition.currency.khr_per_usd') ?: 4100);
        $year = (int) now()->year;
        $number = 'INV-'.now()->format('Ymd').'-0001';

        return $this->buildBundle([
            'document_title' => 'INVOICE',
            'receipt_no' => 'RCPT-'.now()->format('Ymd').'-0001',
            'payment_method' => 'ABA KHQR',
            'payment_date' => now()->format('d/m/Y H:i'),
            'invoice' => [
                'number' => $number,
                'date' => now(),
                'due_date' => now()->addDays(7),
                'currency' => 'USD',
                'status' => 'Pending',
                'subtotal' => 275.0,
                'discount' => 25.0,
                'total' => 250.0,
                'paid' => 100.0,
                'exchange_rate' => $rate,
                'academic_year' => $year.'-'.($year + 1),
                'term' => (string) (config('tuition.fee_plans.SEM1.label') ?: 'Semester 1'),
                'notes' => 'សូមរក្សាវិក្កយបត្រនេះទុកជាភស្តុតាងនៃការបង់ប្រាក់។',
            ],
            'student' => [
                'code' => 'SBKU-2026-0012',
                'name_en' => 'Sok Samut',
                'name_kh' => 'សុខ សាមុត',
                'gender' => 'ប្រុស / Male',
                'dob' => '12/05/2005',
                'phone' => '012 345 678',
                'email' => 'sok.samut@example.com',
                'faculty' => 'គរុកោសល្យ / Education',
                'department' => 'វិទ្យាសាស្ត្រអប់រំ / Educational Sciences',
                'major' => 'គរុកោសល្យបឋមសិក្សា / Primary Education',
                'class_name' => 'B-Ed Y1-A',
            ],
            'items' => [
                ['description' => 'ថ្លៃសិក្សា ឆមាសទី១ (Semester 1 tuition)', 'quantity' => 1, 'unit' => 250.0, 'amount' => 250.0],
                ['description' => 'ថ្លៃធ្វើកាតនិស្សិត (Student ID card)', 'quantity' => 1, 'unit' => 5.0, 'amount' => 5.0],
                ['description' => 'ថ្លៃធានារ៉ាប់រង (Insurance)', 'quantity' => 1, 'unit' => 20.0, 'amount' => 20.0],
            ],
            'qr_payload' => 'SBKU-TUITION-'.$number,
            'logo_url' => $this->logoUrl(),
        ]);
    }

    /**
     * Real invoice (read-only: nothing is written to invoices/payments).
     *
     * @return array<string, string>
     */
    public function forInvoice(Invoice $invoice): array
    {
        return $this->forInvoiceBundle($invoice)['placeholders'];
    }

    /**
     * Real invoice (read-only: nothing is written to invoices/payments).
     *
     * @return array{placeholders: array<string, string>, items: array<int, array<string, mixed>>, currency: string}
     */
    public function forInvoiceBundle(Invoice $invoice): array
    {
        $invoice->loadMissing([
            'student.faculty',
            'student.department',
            'student.major',
            'student.classes',
            'student.gender',
            'items',
            'payments.moneyType',
            'status',
            'semester',
        ]);

        $student = $invoice->student;
        $currency = strtoupper((string) ($invoice->currency_code ?: 'USD'));
        $rate = (float) ($invoice->exchange_rate ?: (config('tuition.currency.khr_per_usd') ?: 4100));

        $paid = 0.0;

        foreach ($invoice->payments ?? [] as $payment) {
            $name = strtoupper((string) ($payment->moneyType?->money_type_name ?? 'USD'));

            if (str_starts_with($name, $currency)) {
                $paid += (float) $payment->paid_amount;
            }
        }

        $items = [];

        foreach ($invoice->items ?? [] as $item) {
            $items[] = [
                'description' => (string) $item->description,
                'quantity' => (float) ($item->quantity ?? 1),
                'unit' => (float) $item->unit_amount,
                'amount' => (float) $item->amount,
            ];
        }

        $term = match (strtolower((string) ($invoice->period ?? ''))) {
            'sem1' => (string) (config('tuition.fee_plans.SEM1.label') ?: 'Semester 1'),
            'sem2' => (string) (config('tuition.fee_plans.SEM2.label') ?: 'Semester 2'),
            'year' => (string) (config('tuition.fee_plans.YEAR.label') ?: 'Full Year'),
            default => (string) ($invoice->semester?->semester_name ?? '—'),
        };

        $academicYear = '';

        if ($invoice->academic_year_id) {
            try {
                $academicYear = (string) (AcademicYear::query()->find($invoice->academic_year_id)?->name ?? '');
            } catch (Throwable) {
                $academicYear = '';
            }
        }

        return $this->buildBundle([
            'document_title' => 'INVOICE',
            'receipt_no' => '',
            'payment_method' => '',
            'payment_date' => '',
            'invoice' => [
                'number' => (string) $invoice->invoice_number,
                'date' => $invoice->created_at,
                'due_date' => $invoice->due_date,
                'currency' => $currency,
                'status' => (string) ($invoice->status?->status_name ?? ''),
                'subtotal' => (float) $invoice->total_amount,
                'discount' => (float) $invoice->discount_amount,
                'total' => (float) $invoice->net_amount,
                'paid' => round($paid, 2),
                'exchange_rate' => $rate,
                'academic_year' => $academicYear !== '' ? $academicYear : (string) ($student?->academic_year ?? ''),
                'term' => $term,
                'notes' => (string) ($invoice->notes ?? ''),
            ],
            'student' => [
                'code' => (string) ($student?->student_code ?? ''),
                'name_en' => (string) ($student?->s_name_en ?: ($student?->s_name_kh ?? '')),
                'name_kh' => (string) ($student?->s_name_kh ?? ''),
                'gender' => (string) ($student?->gender?->gender_name ?? ''),
                'dob' => $student?->date_of_birth?->format('d/m/Y') ?? '',
                'phone' => (string) ($student?->phone_number ?? ''),
                'email' => (string) ($student?->email ?? ''),
                'faculty' => $this->localizedName($student?->faculty?->faculty_name_kh, $student?->faculty?->faculty_name_en),
                'department' => $this->localizedName($student?->department?->department_name_kh, $student?->department?->department_name_en),
                'major' => $this->localizedName($student?->major?->major_name_kh, $student?->major?->major_name_en),
                'class_name' => (string) ($student?->classes?->first()?->class_name ?? ''),
            ],
            'items' => $items,
            'qr_payload' => $this->depositQrPayload($invoice, $currency, $paid),
            'logo_url' => $this->logoUrl(),
        ]);
    }

    /**
     * Receipt: the invoice document filled with the payment details
     * (receipt_no / payment_method / payment_date). Used by Print, PDF and the
     * Telegram delivery — the same template as every other printout.
     *
     * @return array{placeholders: array<string, string>, items: array<int, array<string, mixed>>, currency: string}
     */
    public function forPaymentBundle(Payment $payment): array
    {
        $payment = $payment->fresh(['student', 'invoice.student', 'invoice.items', 'paymentMethod', 'moneyType']) ?? $payment;

        $invoice = $payment->invoice;
        $student = $payment->student ?? $invoice?->student;

        $bundle = $invoice
            ? $this->forInvoiceBundle($invoice)
            : $this->paymentOnlyBundle($payment, $student);

        $bundle['placeholders']['receipt_no'] = e((string) $payment->receipt_number);
        $bundle['placeholders']['payment_method'] = e((string) ($payment->paymentMethod?->payment_method_name ?? ''));
        $bundle['placeholders']['payment_date'] = e(($payment->payment_date ?? $payment->created_at)?->format('d/m/Y H:i') ?? '');

        return $bundle;
    }

    /**
     * Fallback when a payment has no invoice row (legacy/manual payments).
     *
     * @return array{placeholders: array<string, string>, items: array<int, array<string, mixed>>, currency: string}
     */
    private function paymentOnlyBundle(Payment $payment, mixed $student): array
    {
        $moneyName = strtoupper((string) ($payment->moneyType?->money_type_name ?? 'USD'));
        $currency = str_starts_with($moneyName, 'KHR') ? 'KHR' : 'USD';
        $paid = round((float) $payment->paid_amount, 2);
        $date = $payment->payment_date ?? $payment->created_at;

        return $this->buildBundle([
            'document_title' => 'INVOICE',
            'receipt_no' => '',
            'payment_method' => '',
            'payment_date' => '',
            'invoice' => [
                'number' => '',
                'date' => $date,
                'due_date' => $date,
                'currency' => $currency,
                'status' => 'Paid',
                'subtotal' => $paid,
                'discount' => 0.0,
                'total' => $paid,
                'paid' => $paid,
                'exchange_rate' => (float) (config('tuition.currency.khr_per_usd') ?: 4100),
                'academic_year' => (string) ($student?->academic_year ?? ''),
                'term' => '',
                'notes' => (string) ($payment->remarks ?? ''),
            ],
            'student' => [
                'code' => (string) ($student?->student_code ?? ''),
                'name_en' => (string) ($student?->s_name_en ?: ($student?->s_name_kh ?? '')),
                'name_kh' => (string) ($student?->s_name_kh ?? ''),
                'gender' => (string) ($student?->gender?->gender_name ?? ''),
                'dob' => $student?->date_of_birth?->format('d/m/Y') ?? '',
                'phone' => (string) ($student?->phone_number ?? ''),
                'email' => (string) ($student?->email ?? ''),
                'faculty' => $this->localizedName($student?->faculty?->faculty_name_kh, $student?->faculty?->faculty_name_en),
                'department' => $this->localizedName($student?->department?->department_name_kh, $student?->department?->department_name_en),
                'major' => $this->localizedName($student?->major?->major_name_kh, $student?->major?->major_name_en),
                'class_name' => (string) ($student?->classes?->first()?->class_name ?? ''),
            ],
            'items' => [[
                'description' => (string) ($payment->remarks ?: 'Tuition payment'),
                'quantity' => 1,
                'unit' => $paid,
                'amount' => $paid,
            ]],
            'qr_payload' => '',
            'logo_url' => $this->logoUrl(),
        ]);
    }

    /**
     * Turns the raw data into the placeholder map (all values escaped HTML).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function buildBundle(array $data): array
    {
        $org = (array) config('invoice_designer.organization', []);
        $bank = (array) config('invoice_designer.bank', []);
        $invoice = (array) ($data['invoice'] ?? []);
        $student = (array) ($data['student'] ?? []);
        $items = (array) ($data['items'] ?? []);

        $currency = strtoupper((string) ($invoice['currency'] ?? 'USD'));
        $rate = (float) ($invoice['exchange_rate'] ?? 0);
        if ($rate <= 0) {
            $rate = (float) (config('tuition.currency.khr_per_usd') ?: 4100);
        }

        $fmt = fn (float $value): string => $currency === 'KHR'
            ? number_format($value, 0)
            : number_format($value, 2);

        $subtotal = (float) ($invoice['subtotal'] ?? 0);
        $discount = (float) ($invoice['discount'] ?? 0);
        $total = (float) ($invoice['total'] ?? 0);
        $paid = (float) ($invoice['paid'] ?? 0);
        $balance = max(0.0, round($total - $paid, 2));

        $balanceUsd = $currency === 'USD' ? $balance : round($balance / $rate, 2);
        $balanceKhr = $currency === 'KHR' ? $balance : round($balance * $rate);

        if ($currency === 'KHR') {
            $wordsEn = ucfirst($this->words->englishInteger((int) round($total))).' riels only';
            $wordsKh = $this->words->khr($total);
        } else {
            $wordsEn = $this->words->usd($total);
            $wordsKh = $this->words->usdKhmer($total);
        }

        $logo = '';

        if (! empty($data['logo_url'])) {
            $logo = '<img src="'.e((string) $data['logo_url']).'" alt="logo" style="max-height:48px;width:auto">';
        }

        $placeholders = [
            'logo' => $logo,
            'school_name' => e((string) ($org['name'] ?? '')),
            'school_name_kh' => e((string) ($org['name_kh'] ?? '')),
            'school_address' => e((string) ($org['address'] ?? '')),
            'school_phone' => e((string) ($org['phone'] ?? '')),
            'school_email' => e((string) ($org['email'] ?? '')),
            'document_title' => e((string) ($data['document_title'] ?? 'INVOICE')),
            'invoice_no' => e((string) ($invoice['number'] ?? '')),
            'invoice_date' => e($this->formatDate($invoice['date'] ?? null)),
            'due_date' => e($this->formatDate($invoice['due_date'] ?? null)),
            'receipt_no' => e((string) ($data['receipt_no'] ?? '')),
            'payment_method' => e((string) ($data['payment_method'] ?? '')),
            'payment_date' => e((string) ($data['payment_date'] ?? '')),
            'status' => e((string) ($invoice['status'] ?? '')),
            'currency' => e($currency),
            'exchange_rate' => e(number_format($rate, 0)),
            'printed_at' => e('បោះពុម្ព '.now()->format('d/m/Y H:i')),
            'page_number' => e('ទំព័រ 1'),
            'student_name' => e((string) ($student['name_en'] ?? '')),
            'student_name_kh' => e((string) ($student['name_kh'] ?? '')),
            'student_code' => e((string) ($student['code'] ?? '')),
            'student_gender' => e((string) ($student['gender'] ?? '')),
            'student_dob' => e((string) ($student['dob'] ?? '')),
            'student_phone' => e((string) ($student['phone'] ?? '')),
            'student_email' => e((string) ($student['email'] ?? '')),
            'faculty' => e((string) ($student['faculty'] ?? '')),
            'department' => e((string) ($student['department'] ?? '')),
            'major' => e((string) ($student['major'] ?? '')),
            'class_name' => e((string) ($student['class_name'] ?? '')),
            'academic_year' => e((string) ($invoice['academic_year'] ?? '')),
            'term' => e((string) ($invoice['term'] ?? '')),
            'items_table' => $this->itemsTable($items, $currency),
            'subtotal' => e($fmt($subtotal)),
            'discount' => e(($discount > 0 ? '-' : '').$fmt($discount)),
            'total' => e($fmt($total)),
            'paid' => e($fmt($paid)),
            'balance' => e($fmt($balance)),
            'balance_usd' => e(number_format($balanceUsd, 2)),
            'balance_khr' => e(number_format($balanceKhr, 0)),
            'amount_in_words' => e($wordsEn),
            'amount_in_words_kh' => e($wordsKh),
            'notes' => e((string) ($invoice['notes'] ?? '')),
            'footer_note' => e('សូមអរគុណ! Thank you for your payment.'),
            'bank_name' => e((string) ($bank['name'] ?? '')),
            'bank_account_name' => e((string) ($bank['account_name'] ?? '')),
            'bank_account_number' => e((string) ($bank['account_number'] ?? '')),
            'qr' => $this->qrHtml((string) ($data['qr_payload'] ?? '')),
            'signature_cashier' => '',
            'signature_student' => '',
            'stamp' => '',
        ];

        // Structured rows for the visual items-table block (rendered by
        // InvoiceDocumentRenderer with the enabled column toggles).
        $rows = [];

        foreach (array_values($items) as $index => $item) {
            $quantity = (float) ($item['quantity'] ?? 1);

            $rows[] = [
                'idx' => $index + 1,
                'description' => (string) ($item['description'] ?? ''),
                'quantity' => fmod($quantity, 1.0) === 0.0 ? (string) (int) $quantity : number_format($quantity, 2),
                'unit' => $fmt((float) ($item['unit'] ?? 0)),
                'amount' => $fmt((float) ($item['amount'] ?? 0)),
            ];
        }

        return [
            'placeholders' => $placeholders,
            'items' => $rows,
            'currency' => $currency,
        ];
    }

    /**
     * Items table. <thead> is kept as a real table header so the browser/PDF
     * repeats it on every page when a long invoice breaks (CSS:
     * thead { display: table-header-group }).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function itemsTable(array $items, string $currency): string
    {
        $fmt = fn (float $value): string => $currency === 'KHR'
            ? number_format($value, 0)
            : number_format($value, 2);

        $rows = '';

        foreach (array_values($items) as $index => $item) {
            $quantity = (float) ($item['quantity'] ?? 1);
            $quantityText = fmod($quantity, 1.0) === 0.0
                ? (string) (int) $quantity
                : number_format($quantity, 2);

            $rows .= '<tr>'
                .'<td class="num">'.($index + 1).'</td>'
                .'<td>'.e((string) ($item['description'] ?? '')).'</td>'
                .'<td class="num">'.e($quantityText).'</td>'
                .'<td class="num">'.e($fmt((float) ($item['unit'] ?? 0))).'</td>'
                .'<td class="num">'.e($fmt((float) ($item['amount'] ?? 0))).'</td>'
                .'</tr>';
        }

        if ($rows === '') {
            $rows = '<tr><td colspan="5" class="muted">—</td></tr>';
        }

        return '<table class="inv-items tpl-items">'
            .'<thead><tr>'
            .'<th style="width:6%">#</th>'
            .'<th>បរិយាយ / Description</th>'
            .'<th class="num" style="width:9%">ចំនួន</th>'
            .'<th class="num" style="width:18%">តម្លៃរាយ</th>'
            .'<th class="num" style="width:18%">ទឹកប្រាក់ ('.e($currency).')</th>'
            .'</tr></thead>'
            .'<tbody>'.$rows.'</tbody></table>';
    }

    private function qrHtml(string $payload): string
    {
        $payload = trim($payload);

        if ($payload === '') {
            return '';
        }

        try {
            return '<img src="'.$this->qr->dataUri($payload, 320).'" alt="QR" style="width:92px;height:92px">';
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Bakong KHQR payload for the amount that is still due (empty when Bakong
     * is not configured or the invoice is fully paid).
     */
    private function depositQrPayload(Invoice $invoice, string $currency, float $paid): string
    {
        $balance = round(max(0.0, (float) $invoice->net_amount - $paid), 2);

        if ($balance <= 0) {
            return '';
        }

        $config = (array) config('tuition.bakong', []);
        $accountId = trim((string) ($config['account_id'] ?? ''));

        if (! str_contains($accountId, '@')) {
            return '';
        }

        try {
            $builder = new KhqrPayload(
                $accountId,
                (string) ($config['merchant_name'] ?? 'School'),
                (string) ($config['merchant_city'] ?? 'Phnom Penh'),
                (string) ($config['merchant_category_code'] ?? '5999'),
            );

            $amount = $currency === 'KHR' ? round($balance) : $balance;

            return $builder->generate($amount, $currency, (string) $invoice->invoice_number)['qr'];
        } catch (Throwable) {
            return '';
        }
    }

    private function localizedName(?string $khmer, ?string $english): string
    {
        $khmer = trim((string) $khmer);
        $english = trim((string) $english);

        if ($khmer !== '' && $english !== '') {
            return $khmer.' / '.$english;
        }

        return $khmer !== '' ? $khmer : $english;
    }

    private function formatDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('d/m/Y');
        }

        try {
            return \Carbon\Carbon::parse((string) $value)->format('d/m/Y');
        } catch (Throwable) {
            return (string) $value;
        }
    }

    private function logoUrl(): ?string
    {
        $logo = public_path('assets/logo.png');

        return is_file($logo) ? asset('assets/logo.png') : null;
    }
}
