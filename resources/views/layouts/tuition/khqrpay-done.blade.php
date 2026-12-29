<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $paid ? 'បានបង់ប្រាក់រួចរាល់' : 'កំពុងផ្ទៀងផ្ទាត់ការបង់ប្រាក់' }}</title>
@if (! $paid && $canRetry)
<meta http-equiv="refresh" content="3">
@endif
<style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #faf6f6; color: #1f2937; font-family: system-ui, -apple-system, 'Segoe UI', 'Khmer OS Battambang', sans-serif; padding: 24px; }
    .card { max-width: 420px; background: #fff; border: 1px solid #efe3e5; border-radius: 20px; padding: 28px 24px; text-align: center; box-shadow: 0 10px 30px rgba(59,10,18,.08); }
    .icon { width: 64px; height: 64px; border-radius: 999px; margin: 0 auto 14px; display: flex; align-items: center; justify-content: center; font-size: 32px; }
    .icon.ok { background: #10b981; color: #fff; }
    .icon.wait { background: #fef3c7; color: #92400e; }
    h1 { font-size: 19px; margin: 0 0 8px; color: #3b0a12; }
    p { margin: 6px 0; font-size: 14px; color: #4b5563; line-height: 1.55; }
    .muted { color: #9ca3af; font-size: 12px; margin-top: 12px; }
</style>
</head>
<body>
<div class="card">
    @if ($paid)
        <div class="icon ok">✓</div>
        <h1>បានទទួលការបង់ប្រាក់រួចរាល់</h1>
        <p>Thank you! Your tuition payment has been confirmed.</p>
        <p>បង្កាន់ដៃ PDF នឹងត្រូវផ្ញើទៅ Telegram (បើបានភ្ជាប់) ហើយអ្នកគិតលុយអាចបោះពុម្ពជូនបាន។</p>
    @else
        <div class="icon wait">⏳</div>
        <h1>កំពុងផ្ទៀងផ្ទាត់ការបង់ប្រាក់…</h1>
        <p>ប្រសិនបើអ្នកបានបង់ប្រាក់រួច ប្រព័ន្ធនឹងបញ្ជាក់ដោយស្វ័យប្រវត្តិក្នុងពេលប៉ុន្មានវិនាទី។</p>
        <p>សូមរង់ចាំបន្តិច ឬជូនដំណឹងអ្នកគិតលុយ។</p>
        @if ($canRetry)
            <p class="muted">ទំព័រនឹងផ្ទុកឡើងវិញរៀងរាល់ 3 វិនាទី…</p>
        @endif
    @endif
    <p class="muted">អ្នកអាចបិទទំព័រនេះបាន — ការផ្ទៀងផ្ទាត់កើតឡើងនៅម៉ាស៊ីនមេ។</p>
</div>
</body>
</html>
