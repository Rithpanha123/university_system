@extends('layouts.app')

@section('title', 'Telegram · Tuition Notifications')

@section('content')
<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .tg { font-family:'Kantumruy Pro',sans-serif; background:#f7f4f5; color:#2b1419; line-height:1.6; }
    .tg-hero { position:relative; overflow:hidden; background:linear-gradient(115deg,#35080f,#6d1121 60%,#971d33); }
    .tg-hero::after { content:''; position:absolute; right:-70px; top:-110px; width:300px; height:300px; border-radius:50%; border:36px solid rgba(217,165,33,.16); pointer-events:none; }
    .tg-card { background:#fff; border:1px solid #efe7e9; border-radius:1.25rem; padding:1.4rem; min-width:0; box-shadow:0 8px 24px -18px rgba(90,15,27,.3); }
    .tg-icon { display:flex; flex-shrink:0; align-items:center; justify-content:center; width:3rem; height:3rem; border-radius:.9rem; font-size:1.2rem; }
    .tg-input { border:1px solid #e3d8db; border-radius:.8rem; padding:.65rem .8rem; background:#fbf9f9; width:100%; font-weight:400; }
    .tg-btn { border-radius:.8rem; padding:.65rem 1.2rem; font-size:.875rem; font-weight:700; color:#fff; background:#7a1424; }
    .tg-btn:hover { filter:brightness(1.15); }
    .tg-btn:disabled { opacity:.6; cursor:wait; }
    .tg th { background:#faf5f6; padding:.75rem; font-weight:600; color:#806a70; position:sticky; top:0; }
    .tg td { padding:.75rem; border-top:1px solid #f1eaec; }
    .tg tbody tr:hover { background:#fdf8f9; }
    .tg :focus-visible { outline:3px solid #d9a521; outline-offset:2px; }
</style>

<div class="tg min-h-screen px-4 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-9xl space-y-5">
        <header class="tg-hero flex items-center gap-4 rounded-3xl p-6 text-white shadow-lg sm:p-8">
            <span class="tg-icon bg-white/10"><i class="fab fa-telegram-plane"></i></span>
            <div>
                <h1 class="text-2xl font-bold">Telegram Bot — QR &amp; Receipts</h1>
                <p class="text-sm text-rose-100">ភ្ជាប់ chat របស់មាតាបិតា/និស្សិត រួចផ្ញើ QR និងបង្កាន់ដៃ PDF ដោយស្វ័យប្រវត្តិ</p>
            </div>
        </header>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="tg-card flex items-center gap-4">
                <span class="tg-icon {{ $configured ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}"><i class="fas fa-robot"></i></span>
                <div class="min-w-0">
                    <p class="text-sm text-[#806a70]">Bot</p>
                    <p class="truncate text-lg font-bold">{{ $configured ? '@'.($botUsername ?: 'configured') : 'Not configured' }}</p>
                    @unless ($configured)<p class="text-xs text-rose-700">កំណត់ TELEGRAM_BOT_TOKEN និង TELEGRAM_BOT_USERNAME ក្នុង .env</p>@endunless
                </div>
            </div>
            <div class="tg-card flex items-center gap-4">
                <span class="tg-icon {{ $secretConfigured ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}"><i class="fas fa-shield-alt"></i></span>
                <div class="min-w-0">
                    <p class="text-sm text-[#806a70]">Webhook secret</p>
                    <p class="text-lg font-bold">{{ $secretConfigured ? 'Configured' : 'Missing' }}</p>
                    <p class="break-all text-xs text-[#806a70]">{{ $webhookUrl ?: 'កំណត់ TELEGRAM_WEBHOOK_SECRET ក្នុង .env' }}</p>
                </div>
            </div>
            <div class="tg-card">
                <p class="mb-2 text-sm text-[#806a70]">Webhook</p>
                <button id="setWebhookBtn" type="button" class="tg-btn w-full" style="background:#0f766e"><i class="fas fa-plug"></i> Register webhook</button>
                <p id="webhookResult" class="mt-2 break-all text-xs text-[#806a70]" aria-live="polite"></p>
            </div>
        </div>

        <section class="tg-card">
            <h2 class="text-lg font-bold">បង្កើតតំណភ្ជាប់ /start សម្រាប់និស្សិត</h2>
            <div class="mt-3 grid items-end gap-3 md:grid-cols-[1fr_2fr_auto]">
                <label class="text-sm font-semibold">ស្វែងរក
                    <input id="studentSearch" type="search" class="tg-input mt-1" placeholder="អត្តលេខ ឬឈ្មោះ">
                </label>
                <label class="text-sm font-semibold">និស្សិត
                    <select id="linkStudent" class="tg-input mt-1">
                        @foreach ($students as $student)
                            <option value="{{ $student->student_id }}">{{ $student->student_code }} · {{ $student->s_name_kh ?: $student->s_name_en }}</option>
                        @endforeach
                    </select>
                </label>
                <button id="genLinkBtn" type="button" class="tg-btn"><i class="fas fa-qrcode"></i> បង្កើត Deep Link</button>
            </div>
            <div id="linkResult" class="mt-4 hidden rounded-2xl bg-[#fdf4f5] p-4" aria-live="polite"></div>
        </section>

        <section class="tg-card">
            <h2 class="mb-3 text-lg font-bold">Chats ដែលបានភ្ជាប់ ({{ $chats->count() }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[52rem] text-left text-sm">
                    <thead><tr><th>និស្សិត</th><th>Chat ID</th><th>ឈ្មោះ Telegram</th><th>Username</th><th>ភ្ជាប់នៅ</th><th class="text-right">សកម្មភាព</th></tr></thead>
                    <tbody>
                        @forelse ($chats as $chat)
                            <tr>
                                <td>
                                    <div class="font-semibold">{{ $chat->student?->s_name_kh ?: $chat->student?->s_name_en ?: '—' }}</div>
                                    <div class="text-xs text-[#806a70]">{{ $chat->student?->student_code }}</div>
                                </td>
                                <td class="font-mono text-xs">{{ $chat->chat_id }}</td>
                                <td>{{ $chat->display_name ?: '—' }}</td>
                                <td>{{ $chat->username ? '@'.$chat->username : '—' }}</td>
                                <td class="tabular-nums">{{ $chat->linked_at?->format('d/m/Y H:i') }}</td>
                                <td class="text-right">
                                    <button type="button" class="unlink-btn rounded-lg bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100" data-url="{{ route('tuition.telegram.chats.destroy', ['chatLink' => $chat->id]) }}"><i class="fas fa-unlink"></i> ផ្តាច់</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-[#806a70]">មិនទាន់មាន chat ភ្ជាប់ទេ។</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="tg-card">
            <h2 class="mb-3 text-lg font-bold">សារថ្មីៗ</h2>
            <div class="max-h-80 overflow-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr><th>ពេលវេលា</th><th>ប្រភេទ</th><th>Chat</th><th>ស្ថានភាព</th><th>កំហុស</th></tr></thead>
                    <tbody>
                        @forelse ($messages as $message)
                            <tr>
                                <td class="tabular-nums">{{ $message->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $message->type }}</td>
                                <td class="font-mono text-xs">{{ $message->chat_id }}</td>
                                <td><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $message->status === 'sent' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $message->status }}</span></td>
                                <td class="text-xs text-rose-700">{{ $message->error }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-[#806a70]">មិនទាន់មានសារទេ។</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<script>
(function () {
    const CSRF = '{{ csrf_token() }}';
    const $ = id => document.getElementById(id);
    // ការពារ XSS ពេលបញ្ចូលអត្ថបទទៅក្នុង innerHTML
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c]));

    async function send(url, method = 'POST') {
        const res = await fetch(url, {
            method,
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || 'HTTP ' + res.status);
        return data;
    }

    const select = $('linkStudent');
    const students = Array.from(select.options);
    $('studentSearch').addEventListener('input', e => {
        const q = e.target.value.trim().toLowerCase();
        select.replaceChildren(...students.filter(o => o.text.toLowerCase().includes(q)));
        $('genLinkBtn').disabled = !select.options.length;
    });

    $('setWebhookBtn').addEventListener('click', async function () {
        const out = $('webhookResult');
        this.disabled = true;
        out.textContent = 'កំពុងភ្ជាប់…';
        try {
            const data = await send(@json(route('tuition.telegram.set-webhook')));
            out.textContent = data.ok ? 'បានជោគជ័យ: ' + data.url : 'បរាជ័យ: ' + data.message;
        } catch (err) {
            out.textContent = 'បរាជ័យ: ' + err.message;
        }
        this.disabled = false;
    });

    $('genLinkBtn').addEventListener('click', async function () {
        const box = $('linkResult');
        box.classList.remove('hidden');
        box.textContent = 'កំពុងបង្កើត…';
        this.disabled = true;
        try {
            const data = await send(@json(url('/tuition/telegram/students')) + '/' + select.value + '/link');
            if (!data.ok) throw new Error(data.message || 'Telegram is not configured.');

            box.innerHTML = '<div class="flex flex-col gap-4 sm:flex-row sm:items-center">'
                + (data.qr_image ? '<img src="' + esc(data.qr_image) + '" class="w-44 rounded-xl bg-white p-2" alt="Telegram QR">' : '')
                + '<div class="min-w-0 space-y-2">'
                + '<p class="text-sm font-semibold">សូមឱ្យមាតាបិតា/និស្សិត ស្កេន QR ឬចុចតំណនេះ៖</p>'
                + '<a class="block break-all rounded-lg bg-white p-2 text-xs text-[#0f766e]" href="' + esc(data.url) + '" target="_blank" rel="noopener">' + esc(data.url) + '</a>'
                + '<button type="button" id="copyLink" class="tg-btn">ចម្លងតំណ</button>'
                + '<p class="text-xs text-[#806a70]">ផុតកំណត់៖ ' + esc(data.expires_at || '—') + '</p></div></div>';

            $('copyLink').addEventListener('click', async e => {
                try {
                    await navigator.clipboard.writeText(data.url);
                    e.target.textContent = 'បានចម្លង ✓';
                } catch (err) {
                    e.target.textContent = 'ចម្លងមិនបាន';
                }
            });
        } catch (err) {
            box.innerHTML = '<span class="text-sm text-rose-700">' + esc(err.message) + '</span>';
        }
        this.disabled = false;
    });

    document.querySelectorAll('.unlink-btn').forEach(btn => btn.addEventListener('click', async () => {
        const ok = await Swal.fire({ icon: 'warning', title: 'ផ្តាច់ chat នេះ?', showCancelButton: true, confirmButtonText: 'បាទ/ចាស', cancelButtonText: 'ទេ' });
        if (!ok.isConfirmed) return;
        try {
            await send(btn.dataset.url, 'DELETE');
            window.location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message });
        }
    }));
})();
</script>
@endsection