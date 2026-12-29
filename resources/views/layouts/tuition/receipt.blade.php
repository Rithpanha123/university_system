@php
    $paper = $paper ?? 'a5';
    $isRoll = $paper === '80mm';
    $invoice = $payment->invoice;
    $student = $payment->student;
    $studentName = $student?->s_name_en ?: ($student?->s_name_kh ?: '—');
    $currencyName = strtoupper((string) ($payment->moneyType?->money_type_name ?? 'USD'));
    $currency = str_starts_with($currencyName, 'KHR') ? 'KHR' : (str_starts_with($currencyName, 'USD') ? 'USD' : (strtok($currencyName, ' ') ?: 'USD'));
    $fmt = fn ($n) => $currency === 'KHR' ? number_format((float) $n, 0) : number_format((float) $n, 2);
    $items = $invoice?->items ?? collect();
    $paymentDate = $payment->payment_date ?? $payment->created_at;

    // Dompdf resolves one font per element (no per-glyph fallback), so Khmer runs
    // are split into their own span to be drawn with the embedded Khmer font.
    $kh = static function ($text): string {
        $text = (string) $text;

        if ($text === '') {
            return '';
        }

        if (! preg_match('/[\x{1780}-\x{17FF}]/u', $text)) {
            return e($text);
        }

        $chunks = preg_split(
            '/(?<=[^\x{1780}-\x{17FF}])(?=[\x{1780}-\x{17FF}])|(?<=[\x{1780}-\x{17FF}])(?=[^\x{1780}-\x{17FF}])/u',
            $text
        ) ?: [$text];

        $html = '';
        foreach ($chunks as $chunk) {
            $html .= preg_match('/[\x{1780}-\x{17FF}]/u', $chunk)
                ? '<span class="kh">'.e($chunk).'</span>'
                : e($chunk);
        }

        return $html;
    };

    $orgMeta = collect([$org['address'] ?? null, $org['phone'] ?? null, $org['email'] ?? null])
        ->filter()
        ->implode(' · ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt {{ $payment->receipt_number }}</title>
<style>
    @if (! empty($fontUrl))
    @font-face { font-family: 'KhmerOS'; src: url('{{ $fontUrl }}') format('truetype'); }
    @endif
    @page { margin: {{ $isRoll ? '4mm 3mm' : '7mm 9mm' }}; }
    * { box-sizing: border-box; }
    body { margin: 0; color: #1f2937; font-family: 'DejaVu Sans', 'KhmerOS', sans-serif; font-size: {{ $isRoll ? '9px' : '10.5px' }}; line-height: 1.35; background: #fff; }
    .kh { font-family: 'KhmerOS', 'DejaVu Sans', sans-serif; }
    .sheet { width: {{ $isRoll ? '74mm' : '100%' }}; margin: 0 auto; }
    .center { text-align: center; }
    .muted { color: #6b7280; }
    .small { font-size: {{ $isRoll ? '8px' : '9px' }}; }
    .logo { width: {{ $isRoll ? '38px' : '50px' }}; }
    .org-name { font-weight: bold; font-size: {{ $isRoll ? '11.5px' : '14.5px' }}; letter-spacing: .8px; color: #5a0f1b; margin-top: 2px; text-transform: uppercase; }
    .org-kh { font-size: {{ $isRoll ? '9.5px' : '11px' }}; color: #7a1424; }
    .org-meta { margin-top: 1px; }
    .brand-rule { border-top: 3px solid #7a1424; border-bottom: 1px solid #d9a406; height: 4px; margin-top: 5px; }
    .title { text-align: center; font-weight: bold; letter-spacing: 1.5px; font-size: {{ $isRoll ? '10px' : '12px' }}; color: #ffffff; background-color: #7a1424; padding: {{ $isRoll ? '4px 0' : '5px 0' }}; margin-top: 6px; border-radius: 3px; }
    .badge-wrap { text-align: center; margin-top: 5px; }
    .badge { display: inline-block; padding: 1px 12px; border: 1px solid #047857; border-radius: 20px; background-color: #ecfdf5; color: #047857; font-weight: bold; font-size: {{ $isRoll ? '8px' : '9px' }}; letter-spacing: 1.2px; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; }
    .kv { margin-top: 6px; }
    .kv td { padding: {{ $isRoll ? '1.5px 0' : '2px 0' }}; border-bottom: 1px solid #f3f4f6; }
    .kv td:first-child { width: 40%; color: #6b7280; }
    .kv td:last-child { text-align: right; font-weight: bold; color: #111827; word-break: break-word; }
    .section-label { margin: 8px 0 3px; font-size: {{ $isRoll ? '8px' : '9px' }}; font-weight: bold; letter-spacing: 1px; color: #7a1424; text-transform: uppercase; }
    .items th { text-align: left; padding: {{ $isRoll ? '3px 5px' : '4px 6px' }}; background-color: #fbe9ec; color: #7a1424; font-size: {{ $isRoll ? '8px' : '9px' }}; text-transform: uppercase; letter-spacing: .8px; border-bottom: 1px solid #e7c3ca; }
    .items th.num, .items td.num { text-align: right; white-space: nowrap; }
    .items td { padding: {{ $isRoll ? '3px 5px' : '4px 6px' }}; border-bottom: 1px solid #f3f4f6; }
    .totals { margin-top: 6px; }
    .totals td { padding: 2px 6px; }
    .totals td:first-child { color: #6b7280; }
    .totals td:last-child { text-align: right; white-space: nowrap; font-weight: bold; color: #111827; }
    .grand td { background-color: #7a1424; color: #ffffff; font-weight: bold; font-size: {{ $isRoll ? '10.5px' : '12.5px' }}; letter-spacing: .5px; padding: {{ $isRoll ? '4px 6px' : '5px 6px' }}; }
    .grand td:first-child { color: #ffffff; }
    .grand td:last-child { color: #ffffff; }
    .note { margin-top: 5px; color: #6b7280; }
    .sign { margin-top: 12px; }
    .sign td { width: 48%; }
    .sign .space { width: 4%; }
    .sign .line { border-top: 1px dotted #9ca3af; margin-top: 18px; padding-top: 3px; text-align: center; color: #6b7280; }
    .footer { margin-top: 8px; text-align: center; color: #6b7280; font-size: {{ $isRoll ? '8px' : '9px' }}; }
    .footer .thanks { color: #5a0f1b; font-weight: bold; }
</style>
</head>
<body>
<div class="sheet">

    <div class="center">
        @if (! empty($logoUrl))
            <img class="logo" src="{{ $logoUrl }}" alt="">
        @endif
        <div class="org-name">{{ $org['name'] }}</div>
        @if (! empty($org['name_kh']))
            <div class="org-kh">{!! $kh($org['name_kh']) !!}</div>
        @endif
        @if ($orgMeta !== '')
            <div class="org-meta small muted">{!! $kh($orgMeta) !!}</div>
        @endif
    </div>

    <div class="brand-rule"></div>

    <div class="title">TUITION PAYMENT RECEIPT</div>
    <div class="badge-wrap"><span class="badge">PAID</span></div>

    <table class="kv">
        <tr><td>Receipt No.</td><td>{{ $payment->receipt_number }}</td></tr>
        <tr><td>Date</td><td>{{ $paymentDate?->format('d/m/Y H:i') }}</td></tr>
        <tr><td>Invoice No.</td><td>{{ $invoice?->invoice_number ?? '—' }}</td></tr>
        <tr><td>Student</td><td>{!! $kh($studentName) !!}</td></tr>
        <tr><td>Student Code</td><td>{{ $student?->student_code ?? '—' }}</td></tr>
        <tr><td>Payment Method</td><td>{!! $kh($payment->paymentMethod?->payment_method_name ?? '—') !!}</td></tr>
        @if (! empty($payment->bank_transaction_ref))
            <tr><td>Reference</td><td>{{ $payment->bank_transaction_ref }}</td></tr>
        @endif
        <tr><td>Cashier</td><td>{{ $payment->createdBy?->username ?? 'System' }}</td></tr>
    </table>

    <div class="section-label">Payment details</div>

    <table class="items">
        <thead>
            <tr>
                <th>Description</th>
                <th class="num">Amount ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
                <tr>
                    <td>{!! $kh($item->description) !!}</td>
                    <td class="num">{{ $fmt($item->amount) }}</td>
                </tr>
            @empty
                <tr>
                    <td>Tuition fee {{ $invoice?->invoice_number }}</td>
                    <td class="num">{{ $fmt($payment->paid_amount) }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        @if ($invoice)
            @php $discount = (float) $invoice->discount_amount; @endphp
            <tr><td>Subtotal</td><td>{{ $fmt($invoice->total_amount) }} {{ $currency }}</td></tr>
            <tr><td>Discount</td><td>{{ $discount > 0 ? '-' : '' }}{{ $fmt($discount) }} {{ $currency }}</td></tr>
        @endif
        <tr class="grand"><td>Total Paid</td><td>{{ $fmt($payment->paid_amount) }} {{ $currency }}</td></tr>
    </table>

    @if (! empty($payment->remarks))
        <div class="note small">Note: {!! $kh($payment->remarks) !!}</div>
    @endif

    @if (! $isRoll)
        <table class="sign">
            <tr>
                <td><div class="line">Cashier</div></td>
                <td class="space"></td>
                <td><div class="line">Parent / Student</div></td>
            </tr>
        </table>
    @endif

    <div class="footer">
        <span class="thanks">{!! $kh($org['footer']) !!}</span>
        <br>Printed {{ now()->format('d/m/Y H:i') }} · {{ $payment->receipt_number }}
    </div>

</div>
</body>
</html>
