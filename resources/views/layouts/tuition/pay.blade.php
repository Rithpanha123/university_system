@php
    $currency = strtoupper((string) ($invoice->currency_code ?? 'USD'));
    $fmt = fn ($n) => $currency === 'KHR' ? number_format((float) $n, 0) : number_format((float) $n, 2);
    $student = $invoice->student;
    $studentName = $student?->s_name_en ?: ($student?->s_name_kh ?: '—');
    $active = $transaction && $transaction->isPending() && $transaction->expires_at?->isFuture();
    $remaining = $active ? max(0, (int) now()->diffInSeconds($transaction->expires_at, false)) : 0;
    $gateway = $transaction?->gateway === 'payway' ? 'ABA PayWay KHQR' : 'Bakong KHQR';
@endphp
<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>បង់ប្រាក់សិក្សា · {{ $invoice->invoice_number }}</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; background: #faf6f6; color: #1f2937; font-family: system-ui, -apple-system, 'Segoe UI', 'Khmer OS Battambang', sans-serif; }
    .wrap { max-width: 460px; margin: 0 auto; padding: 24px 16px 40px; }
    .hero { background: linear-gradient(120deg, #3b0a12, #5a0f1b 55%, #7a1424); color: #fff; border-radius: 20px; padding: 20px 22px; box-shadow: 0 10px 25px rgba(59,10,18,.25); }
    .hero .kicker { color: #f3d27a; font-size: 12px; letter-spacing: .5px; text-transform: uppercase; }
    .hero h1 { margin: 6px 0 0; font-size: 20px; }
    .card { margin-top: 16px; background: #fff; border: 1px solid #efe3e5; border-radius: 20px; padding: 20px; box-shadow: 0 4px 14px rgba(59,10,18,.06); }
    .amount { font-size: 30px; font-weight: 800; color: #7a1424; margin: 4px 0 2px; }
    .muted { color: #6b7280; font-size: 13px; }
    .row { display: flex; justify-content: space-between; gap: 12px; padding: 4px 0; font-size: 14px; }
    .row span:first-child { color: #6b7280; }
    .row span:last-child { font-weight: 700; text-align: right; }
    .qr-box { margin: 16px auto 8px; max-width: 300px; border: 1px solid #efe3e5; border-radius: 18px; padding: 12px; text-align: center; background: #fff; }
    .qr-box img { width: 100%; image-rendering: pixelated; display: block; }
    .badge { display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; }
    .badge.pending { background: #fef3c7; color: #92400e; }
    .badge.expired { background: #fee2e2; color: #991b1b; }
    .dot { width: 8px; height: 8px; border-radius: 999px; background: currentColor; animation: pulse 1.4s ease-in-out infinite; }
    @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .35; } }
    .timer { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 26px; font-weight: 800; color: #3b0a12; }
    .paid-box { text-align: center; padding: 10px 0 4px; }
    .paid-box .tick { width: 68px; height: 68px; border-radius: 999px; background: #10b981; color: #fff; font-size: 36px; line-height: 68px; margin: 0 auto 10px; }
    .footer { margin-top: 14px; text-align: center; font-size: 12px; color: #6b7280; }
    @media (prefers-reduced-motion: reduce) { .dot { animation: none; } }
</style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <div class="kicker">Tuition Payment · បង់ប្រាក់សិក្សា</div>
        <h1>{{ config('tuition.receipt.organization', config('app.name')) }}</h1>
    </div>

    <div class="card">
        <div class="row"><span>និស្សិត / Student</span><span>{{ $studentName }} ({{ $student?->student_code }})</span></div>
        <div class="row"><span>វិក្កយបត្រ / Invoice</span><span>{{ $invoice->invoice_number }}</span></div>
        <div class="muted">ចំនួនទឹកប្រាក់ / Amount</div>
        <div class="amount">{{ $fmt($invoice->net_amount) }} {{ $currency }}</div>
        @if ($invoice->discount_amount > 0)
            <div class="muted">បញ្ចុះតម្លៃ / Discount: -{{ $fmt($invoice->discount_amount) }} {{ $currency }}</div>
        @endif

        @if ($paid)
            <div class="paid-box">
                <div class="tick">✓</div>
                <div style="font-size: 18px; font-weight: 800; color: #065f46;">បានបង់ប្រាក់រួចរាល់</div>
                <div class="muted" style="margin-top: 4px;">Receipt: {{ $receiptNumber ?: '—' }}</div>
                <div class="muted" style="margin-top: 8px;">សូមរក្សាទុកបង្កាន់ដៃដែលបានផ្ញើតាម Telegram។</div>
            </div>
        @elseif ($active)
            <div class="row" style="margin-top: 6px;"><span>វិធីបង់ប្រាក់</span><span>{{ $gateway }}</span></div>
            <div class="qr-box">
                <img id="qrImage" src="{{ $qrImage }}" alt="KHQR">
                <div class="muted" style="margin-top: 6px;">ស្កេនដោយកម្មវិធីធនាគារ (Bakong / ABA Mobile)</div>
            </div>
            <div style="text-align: center; margin-top: 8px;">
                <div class="badge pending" id="statusBadge"><span class="dot"></span><span id="statusText">កំពុងរង់ចាំការបង់ប្រាក់…</span></div>
                <div class="muted" style="margin-top: 10px;">ពេលវេលានៅសល់</div>
                <div class="timer" id="timer">{{ sprintf('%02d:%02d', intdiv($remaining, 60), $remaining % 60) }}</div>
            </div>
        @else
            <div class="paid-box">
                <div style="font-size: 16px; font-weight: 800; color: #991b1b;">QR នេះបានផុតកំណត់ ឬមិនមាន QR សកម្មទេ</div>
                <div class="muted" style="margin-top: 6px;">សូមទាក់ទងបញ្ជរបង់ប្រាក់ ដើម្បីបង្កើត QR ថ្មី។</div>
            </div>
        @endif
    </div>

    <div class="footer">
        ទំព័រនេះមានសុពលភាពតែមួយគ្រា — ការបង់ប្រាក់ត្រូវបានផ្ទៀងផ្ទាត់ដោយប្រព័ន្ធម៉ាស៊ីនមេ។
    </div>
</div>

@if ($active)
<script>
(function () {
    let deadline = Date.now() + {{ $remaining }} * 1000;
    const statusUrl = @json($statusUrl);
    const pollMs = {{ (int) $pollIntervalMs }};

    function tick() {
        const left = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
        const mm = String(Math.floor(left / 60)).padStart(2, '0');
        const ss = String(left % 60).padStart(2, '0');
        document.getElementById('timer').textContent = mm + ':' + ss;
    }
    tick();
    setInterval(tick, 500);

    function setStatus(kind, text) {
        const badge = document.getElementById('statusBadge');
        badge.className = 'badge ' + kind;
        document.getElementById('statusText').textContent = text;
    }

    async function poll() {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (data.paid) {
                window.location.reload();
                return;
            }
            if (data.status === 'expired' || data.status === 'failed') {
                setStatus('expired', data.status === 'expired' ? 'QR បានផុតកំណត់' : 'ការបង់ប្រាក់មិនបានជោគជ័យ');
                return;
            }
            if (typeof data.remaining_seconds === 'number' && data.remaining_seconds > 0) {
                deadline = Date.now() + data.remaining_seconds * 1000;
            }
        } catch (e) {
            // keep polling; the server is the source of truth
        }
        setTimeout(poll, pollMs);
    }
    setTimeout(poll, pollMs);
})();
</script>
@endif
</body>
</html>
