@extends('layouts.app')
@section('title', 'ការកំណត់បង់ប្រាក់ · Payment Settings')

@section('content')
@php
    $groupMeta = [
        'bakong' => ['title' => 'Bakong KHQR', 'icon' => 'fa-qrcode', 'color' => '#c1121f', 'missing' => $status['bakong_missing'], 'hint' => 'ទាញយក Token ពី https://api-bakong.nbc.gov.kh/register ឬបំពេញ BAKONG_EMAIL រួចចុច «Renew token»។'],
        'payway' => ['title' => 'ABA PayWay', 'icon' => 'fa-university', 'color' => '#005d7e', 'missing' => $status['payway_missing'], 'hint' => 'KHQRPay (anajakpay.com): យក Profile ID ពី URL របស់ dashboard និង Secret Key ពី Settings។ បើប្រើ official ABA PayWay សូមប្តូរ Provider ទៅ Official រួចបំពេញ Merchant ID + API Key។ KHQRPay គាំទ្រតែ USD ប៉ុណ្ណោះ។'],
        'telegram' => ['title' => 'Telegram', 'icon' => 'fa-paper-plane', 'color' => '#2481cc', 'missing' => $status['telegram_missing'], 'hint' => 'បង្កើត bot តាម @BotFather។ ដើម្បីបាន Chat ID របស់ group៖ ដាក់ bot ចូល group, ផ្ញើសារមួយ រួចយកលេខ negative (ឧ. -1001234567890) ពី @userinfobot ឬ getUpdates។'],
    ];
    $grouped = [];
    foreach ($fields as $key => $meta) {
        $grouped[explode('.', $key, 2)[0]][$key] = $meta;
    }
@endphp
<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .ps { font-family:'Kantumruy Pro',sans-serif; background:#f6f3f4; color:#2b1419; min-height:100vh; padding:1.5rem 1rem; line-height:1.6; }
    .ps-wrap { max-width:110rem; margin:0 auto; display:grid; gap:1.25rem; }
    .ps-wrap > *, .ps form { min-width:0; }
    .ps [hidden] { display:none !important; }
    .ps-hero { position:relative; overflow:hidden; padding:2rem; border-radius:1.5rem; color:#fff; background:linear-gradient(115deg,#35080f,#6d1121 60%,#971d33); box-shadow:0 18px 36px -18px rgba(90,15,27,.6); }
    .ps-hero::after { content:''; position:absolute; right:-70px; top:-110px; width:300px; height:300px; border-radius:50%; border:36px solid rgba(217,165,33,.18); pointer-events:none; }
    .ps-tabs { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:.75rem; }
    .ps-tab { display:flex; align-items:center; gap:.8rem; text-align:left; padding:1rem; background:#fff; border:2px solid transparent; border-radius:1.1rem; box-shadow:0 8px 22px -18px rgba(90,15,27,.5); transition:transform .2s, border-color .2s; }
    .ps-tab:hover { transform:translateY(-2px); }
    .ps-tab[aria-selected="true"] { border-color:#7a1424; background:#fdf4f5; }
    .ps-icon { display:flex; flex-shrink:0; align-items:center; justify-content:center; width:2.8rem; height:2.8rem; border-radius:.85rem; color:#fff; font-size:1.1rem; }
    .ps-card { background:#fff; border:1px solid #efe7e9; border-radius:1.4rem; padding:1.5rem; box-shadow:0 10px 30px -22px rgba(90,15,27,.45); display:grid; gap:1rem; }
    .ps-hint, .ps-box { background:#f9f6f7; border-radius:.9rem; padding:.8rem 1rem; font-size:.8rem; color:#6f5a60; }
    .ps-grid { display:grid; gap:1rem; grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr)); }
    .ps-wide { grid-column:1 / -1; }
    .ps-input { width:100%; margin-top:.35rem; padding:.7rem .9rem; font-size:.875rem; border:1.5px solid #e6dcdf; border-radius:.8rem; background:#fcfbfb; }
    .ps-input:focus { outline:3px solid rgba(217,165,33,.35); border-color:#7a1424; background:#fff; }
    .ps-pill { display:inline-block; border-radius:99px; padding:.15rem .7rem; font-size:.72rem; font-weight:700; }
    .ok { background:#e7f8f0; color:#066a48; } .warn { background:#fdf1d3; color:#8a5200; }
    .ps-btn { border-radius:.8rem; padding:.7rem 1.3rem; font-size:.85rem; font-weight:700; color:#fff; background:#7a1424; text-align:center; }
    .ps-btn:hover { filter:brightness(1.12); }
    .ps-gold { background:linear-gradient(135deg,#f0c24a,#d9a521); color:#3b0a12; }
    .ps :is(button,a):focus-visible { outline:3px solid #d9a521; outline-offset:2px; }
</style>

<div class="ps">
<div class="ps-wrap">
    <header class="ps-hero">
        <p class="text-sm text-amber-200">រដ្ឋបាល · ហិរញ្ញវត្ថុ</p>
        <h1 class="text-2xl font-bold sm:text-3xl">ការកំណត់បង់ប្រាក់</h1>
        <p class="mt-1 text-sm text-rose-100">តម្លៃដែលរក្សាទុកត្រូវបានអ៊ិនគ្រីបក្នុង Database ហើយប្រើជំនួស .env។ សម្ងាត់មិនត្រូវបានបង្ហាញវិញទេ។</p>
        @if (auth()->user()?->canFeature('term_settings'))
            <p class="mt-2 text-xs text-amber-100">
                ថ្លៃសិក្សាដែលនិស្សិតត្រូវបង់ (ឆមាសទី១ / ឆមាសទី២ / ១ ឆ្នាំ) កំណត់នៅ
                <a class="font-bold underline" href="{{ route('admin.terms.index') }}">ឆ្នាំសិក្សា និងថ្លៃសិក្សា</a>
                → «តម្លៃតាមជំនាញ / ថ្នាក់ (USD)»។
            </p>
        @endif
    </header>

    @if (session('success'))
        <div role="status" class="ps-box ok">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="ps-box" style="background:#fdecee;color:#9f1239">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="ps-tabs" role="tablist">
        @foreach ($groupMeta as $prefix => $info)
            <button type="button" role="tab" class="ps-tab" data-tab="{{ $prefix }}">
                <span class="ps-icon" style="background:{{ $info['color'] }}"><i class="fas {{ $info['icon'] }}"></i></span>
                <span><b class="block text-sm">{{ $info['title'] }}</b><span class="ps-pill {{ empty($info['missing']) ? 'ok' : 'warn' }}">{{ empty($info['missing']) ? 'រួចរាល់' : 'ខ្វះការកំណត់' }}</span></span>
            </button>
        @endforeach
    </div>

    <form id="mainForm" method="POST" action="{{ route('tuition.settings.update') }}" autocomplete="off">
        @csrf
        @method('PUT')
        @foreach ($groupMeta as $prefix => $info)
            <section class="ps-card" data-panel="{{ $prefix }}">
                <h2 class="text-lg font-bold">{{ $info['title'] }}</h2>
                @if (!empty($info['missing']))<p class="ps-box warn">ខ្វះ៖ {{ implode(', ', $info['missing']) }}</p>@endif
                <p class="ps-hint">{{ $info['hint'] }}</p>

                @if ($prefix === 'bakong')
                    <div class="ps-box flex flex-wrap items-center gap-3">
                        <span>Token សុពលភាព៖ <b class="{{ $status['token_expires_at']?->isFuture() ? 'text-emerald-700' : 'text-rose-700' }}">{{ $status['token_expires_at']?->format('d/m/Y H:i') ?? 'មិនទាន់មាន' }}</b></span>
                        <button id="renewBakongBtn" type="button" class="ps-btn" style="background:#0f766e">↻ Renew Bakong token</button>
                        <span id="renewBakongResult"></span>
                    </div>
                @elseif ($prefix === 'telegram')
                    <div class="ps-box flex flex-wrap items-center gap-3">
                        <button id="testTelegramBtn" type="button" class="ps-btn" style="background:#0f766e">Send test message</button>
                        <button id="setWebhookBtn" type="button" class="ps-btn" style="background:#2b5278">Register webhook</button>
                        <span id="telegramActionResult" class="break-all"></span>
                        @if ($status['webhook_url'])<p class="w-full break-all">Webhook URL៖ <code>{{ $status['webhook_url'] }}</code></p>@endif
                    </div>
                @endif

                <div class="ps-grid">
                    @foreach ($grouped[$prefix] ?? [] as $key => $meta)
                        @php
                            $formKey = str_replace('.', '__', $key);
                            $isSecret = !empty($meta['secret']);
                            $inDb = array_key_exists($key, $stored);
                            $isSet = trim((string) config('tuition.'.$key)) !== '';
                            $current = $isSecret ? '' : (string) config('tuition.'.$key);
                        @endphp
                        <div class="{{ $meta['type'] === 'password' ? 'ps-wide' : '' }}">
                            <label class="text-sm font-semibold" for="field_{{ $formKey }}">{{ $meta['label'] }}</label>
                            @if ($inDb || $isSet)<span class="ps-pill bg-slate-100">{{ $inDb ? 'DB' : '.env' }}</span>@endif
                            <span class="font-mono text-[10px] text-slate-400">{{ $meta['env'] }}</span>

                            @if ($meta['type'] === 'select')
                                <select id="field_{{ $formKey }}" name="settings[{{ $formKey }}]" class="ps-input">
                                    <option value="">— ប្រើតម្លៃ .env —</option>
                                    @foreach ($meta['options'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('settings.'.$formKey, $current) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @elseif ($isSecret)
                                <input id="field_{{ $formKey }}" type="password" name="settings[{{ $formKey }}]" class="ps-input font-mono" autocomplete="new-password"
                                       placeholder="{{ $isSet ? '•••••••• បានកំណត់រួច (ទុកទំនេរ = រក្សាតម្លៃចាស់)' : 'មិនទាន់កំណត់' }}">
                                <div class="mt-1 flex items-center gap-3 text-xs">
                                    <span class="ps-pill {{ $isSet ? 'ok' : 'warn' }}">{{ $isSet ? 'SAVED' : 'EMPTY' }}</span>
                                    @if ($inDb)<label><input type="checkbox" name="clear[{{ $formKey }}]" value="1" class="accent-rose-600"> លុបចោល</label>@endif
                                </div>
                            @else
                                <input id="field_{{ $formKey }}" type="text" name="settings[{{ $formKey }}]" value="{{ old('settings.'.$formKey, $current) }}" maxlength="500" class="ps-input">
                            @endif
                            @error('settings.'.$formKey)<span class="ps-error block text-xs text-rose-700">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
                <div class="flex flex-wrap justify-end gap-3">
                    <a href="{{ route('tuition.pos') }}" class="ps-btn" style="background:#fff;color:#7a1424;border:1px solid #7a1424">ត្រឡប់ទៅ Cashier</a>
                    <button type="submit" class="ps-btn ps-gold">រក្សាទុកការកំណត់</button>
                </div>
            </section>
        @endforeach
    </form>
</div>
</div>

<script>
(function () {
    const CSRF = '{{ csrf_token() }}';
    const $ = id => document.getElementById(id);
    const tabs = document.querySelectorAll('.ps-tab');
    const panels = document.querySelectorAll('[data-panel]');

    /* បើកមួយ បិទមួយ */
    function show(name) {
        tabs.forEach(t => t.setAttribute('aria-selected', String(t.dataset.tab === name)));
        panels.forEach(p => p.hidden = p.dataset.panel !== name);
        try { sessionStorage.setItem('psTab', name); } catch (e) {}
    }
    tabs.forEach(t => t.addEventListener('click', () => show(t.dataset.tab)));

    let start = document.querySelector('.ps-error')?.closest('[data-panel]').dataset.panel;
    try { start = start || sessionStorage.getItem('psTab'); } catch (e) {}
    show(['bakong', 'payway', 'telegram'].includes(start) ? start : 'bakong');

    async function post(url) {
        const res = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF } });
        return res.json().catch(() => ({}));
    }

    function action(buttonId, outputId, url, message) {
        $(buttonId)?.addEventListener('click', async function () {
            const out = $(outputId);
            this.disabled = true;
            out.textContent = 'កំពុងដំណើរការ…';
            try {
                out.textContent = message(await post(url));
            } catch (err) {
                out.textContent = '✗ ' + err.message;
            }
            this.disabled = false;
        });
    }

    action('renewBakongBtn', 'renewBakongResult', "{{ route('tuition.settings.bakong-renew') }}",
        d => d.ok ? '✓ បានបន្ត token — ផុតកំណត់ ' + (d.expires_at || '—') : '✗ ' + (d.message || 'failed'));

    action('testTelegramBtn', 'telegramActionResult', "{{ route('tuition.settings.test-telegram') }}", d => {
        if (d.ok) return '✓ បានផ្ញើសារសាកល្បងហើយ។';
        const details = Object.entries(d.results || {}).map(([k, r]) => k + ': ' + (r.ok ? 'ok' : r.error || 'fail')).join(' · ');
        return '✗ ' + (d.message || details || 'failed');
    });

    action('setWebhookBtn', 'telegramActionResult', "{{ route('tuition.telegram.set-webhook') }}",
        d => d.ok ? '✓ Webhook: ' + d.url : '✗ ' + (d.message || 'failed'));
})();
</script>
@endsection