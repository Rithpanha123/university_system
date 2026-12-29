@extends('layouts.app')

@section('title', 'គិតប្រាក់សិក្សា · Tuition Cashier')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Serif+Khmer:wght@600;700&family=Playfair+Display:wght@600;700&display=swap');

    :root {
        --m-900:#3b0a12; --m-800:#5a0f1b; --m-700:#7a1424; --m-600:#9a1b2f; --m-100:#fbe9ec; --m-50:#fdf4f5;
        --gold:#d9a521; --gold-dark:#a97c0f; --gold-soft:#fdf6e0;
    }
    .bk-page { background:#faf6f6; }
    .bk-page [hidden] { display:none !important; }
    .font-display { font-family:'Playfair Display', Georgia, 'Noto Serif Khmer', serif; line-height:1.6; }

    /* Header */
    .bk-hero { position:relative; overflow:hidden; background:linear-gradient(120deg,var(--m-900),var(--m-800) 55%,var(--m-700)); }
    .bk-stripes { position:absolute; inset:0; pointer-events:none; background-image:repeating-linear-gradient(45deg,rgba(255,255,255,.045) 0 2px,transparent 2px 14px); }
    .bk-circle { position:absolute; border:2px dashed rgba(217,165,33,.4); border-radius:9999px; pointer-events:none; }
    .bk-dot { position:absolute; width:.75rem; height:.75rem; border-radius:9999px; background:var(--gold); pointer-events:none; }
    .bk-hero-badge { display:inline-block; border:1px solid var(--gold); border-radius:9999px; color:#f3d27a; padding:.25rem .875rem; font-size:.75rem; font-weight:700; }

    /* Card (not clipped, so dropdown menus stay visible) */
    .bk-card { border:1px solid #efe3e5; border-radius:1rem; background:#fff; box-shadow:0 4px 16px rgba(59,10,18,.06); }
    .bk-card::before { content:""; display:block; height:4px; border-radius:1rem 1rem 0 0; background:linear-gradient(90deg,var(--m-800),var(--gold)); }
    .bk-card-head { display:flex; align-items:center; gap:.875rem; background:var(--m-50); border-bottom:1px solid #f3e8ea; }
    .bk-tile { display:flex; flex:none; align-items:center; justify-content:center; width:2.75rem; height:2.75rem; border-radius:.75rem; background:var(--gold-soft); color:var(--gold-dark); }

    /* Buttons */
    .bk-btn { display:inline-flex; align-items:center; justify-content:center; min-height:2.75rem; border:1px solid transparent; border-radius:.75rem; padding:.625rem 1.5rem; font-size:.875rem; font-weight:700; cursor:pointer; }
    .bk-btn-gold { background:linear-gradient(135deg,#f0c24a,var(--gold)); color:var(--m-900); box-shadow:0 4px 10px rgba(169,124,15,.25); transition:transform .2s; }
    .bk-btn-gold:not(:disabled):hover { transform:translateY(-.25rem); }
    .bk-btn-gold:disabled { cursor:default; opacity:.65; }
    .bk-btn-outline { border-color:var(--m-700); background:#fff; color:var(--m-700); }
    .bk-btn-outline:hover { background:var(--m-100); }
    .bk-btn:focus-visible, .bk-dd-toggle:focus-visible, .bk-dd-go:focus-visible, .bk-dd-option:focus-visible { outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }

    /* Inputs */
    .bk-label { display:block; font-size:.875rem; font-weight:600; color:var(--m-900); }
    .bk-input { display:block; width:100%; min-height:2.75rem; margin-top:.375rem; border:1px solid #e2e8f0; border-radius:.75rem; background-color:#f8fafc; padding:.5rem .875rem; font-size:.875rem; font-weight:400; color:#1e293b; outline:none; }
    .bk-input:focus { border-color:var(--m-600); background-color:#fff; box-shadow:0 0 0 4px rgba(154,27,47,.12); }
    select.bk-input { -webkit-appearance:none; appearance:none; border:1.5px solid #e3c4ca; color:var(--m-700); padding-right:2.75rem; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%237a1424' stroke-width='2'%3E%3Cpath d='M6 8l4 4 4-4'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right .85rem center; background-size:1.1rem; }

    /* Button dropdown with search */
    .bk-dd { position:relative; }
    .bk-dd-toggle { display:flex; align-items:center; justify-content:space-between; gap:.5rem; width:100%; min-height:2.75rem; margin-top:.375rem; border:1.5px solid #e3c4ca; border-radius:.75rem; background:#fff; color:var(--m-700); padding:.5rem .875rem; font-size:.875rem; font-weight:700; text-align:left; cursor:pointer; }
    .bk-dd-toggle span:first-child { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .bk-dd-toggle[aria-invalid="true"] { border-color:#e11d48; background:#fff1f2; }
    .bk-dd-menu { position:absolute; top:calc(100% + .375rem); left:0; right:0; z-index:30; border:1px solid #efe3e5; border-top:4px solid var(--gold); border-radius:.75rem; background:#fff; box-shadow:0 12px 28px rgba(59,10,18,.18); padding:.625rem; }
    .bk-dd-search { display:flex; gap:.375rem; }
    .bk-dd-search input { margin-top:0; min-width:0; }
    .bk-dd-go { flex:none; border:0; border-radius:.75rem; background:var(--m-700); color:#fff; padding:0 .875rem; font-size:.875rem; font-weight:700; cursor:pointer; }
    .bk-dd-go:hover { background:var(--m-800); }
    .bk-dd-option { display:block; width:100%; min-height:2.5rem; border:0; border-radius:.5rem; background:transparent; color:#1e293b; padding:.5rem .75rem; font-size:.875rem; font-weight:400; text-align:left; cursor:pointer; }
    .bk-dd-option:hover { background:var(--m-50); }
    .bk-dd-option[aria-pressed="true"] { background:var(--m-100); color:var(--m-800); font-weight:700; }
    .bk-dd-note { padding:.375rem .75rem 0; font-size:.75rem; font-weight:400; color:#64748b; }
    .bk-dd-error { margin-top:.25rem; font-size:.75rem; color:#be123c; }

    /* Table */
    .bk-table { width:100%; min-width:56rem; border-collapse:collapse; text-align:left; font-size:.875rem; }
    .bk-table thead th { border-bottom:2px solid var(--gold); background:var(--m-50); color:var(--m-800); padding:.875rem 1rem; white-space:nowrap; }
    .bk-table tbody td { border-bottom:1px solid #f3e8ea; padding:.75rem 1rem; }
    .bk-table tbody tr:hover { background:var(--m-50); }
    .bk-code { display:inline-block; border-radius:.375rem; background:var(--m-100); color:var(--m-800); padding:.125rem .5rem; font-family:ui-monospace,monospace; font-size:.75rem; font-weight:700; white-space:nowrap; }

    /* Status pills */
    .bk-pill { display:inline-block; border:1px solid; border-radius:9999px; padding:.25rem .875rem; font-size:.75rem; font-weight:700; white-space:nowrap; }
    .bk-pill-Enrolled { border-color:var(--gold); background:var(--gold-soft); color:#7c5a0a; }
    .bk-pill-Passed { border-color:#a7f3d0; background:#ecfdf5; color:#047857; }
    .bk-pill-Failed { border-color:#fecdd3; background:#fff1f2; color:#be123c; }
    .bk-pill-Dropped { border-color:#e3c4ca; background:var(--m-100); color:var(--m-800); }

    /* Icon buttons */
    .bk-icon { display:inline-flex; align-items:center; justify-content:center; width:2.75rem; height:2.75rem; border:0; border-radius:.75rem; cursor:pointer; }
    .bk-icon-edit { background:var(--gold-soft); color:var(--gold-dark); }
    .bk-icon-edit:hover { background:var(--gold); color:var(--m-900); }
    .bk-icon-delete { background:#f1f5f9; color:#475569; }
    .bk-icon-delete:hover { background:#e11d48; color:#fff; }
    .bk-icon:focus-visible { outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }

    /* Pagination */
    .bk-pager { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem; padding:1rem; font-size:.875rem; color:#475569; }
    .bk-size { display:inline-flex; align-items:center; gap:.5rem; font-weight:600; color:var(--m-900); }
    .bk-size select.bk-input { width:auto; min-height:2.5rem; margin-top:0; font-weight:700; }
    .bk-pages { display:flex; flex-wrap:wrap; align-items:center; gap:.25rem; }
    .bk-page-btn { display:inline-flex; align-items:center; justify-content:center; min-width:2.5rem; height:2.5rem; border:1px solid #efe3e5; border-radius:.75rem; background:#fff; color:var(--m-700); padding:0 .625rem; font-weight:700; }
    a.bk-page-btn:hover { background:var(--m-100); }
    .bk-page-btn[aria-current="page"] { border-color:var(--gold); background:linear-gradient(135deg,#f0c24a,var(--gold)); color:var(--m-900); }
    .bk-page-btn[aria-disabled="true"] { opacity:.4; }
    .bk-page-btn:focus-visible { outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }

    /* Cashier */
    .bk-page .hidden { display:none !important; }
    .tp-step { flex:none; width:2.75rem; height:2.75rem; border-radius:.75rem; display:inline-flex; align-items:center; justify-content:center; font-weight:700; background:var(--gold-soft); color:var(--gold-dark); }
    .tp-btn-sm { min-height:2.5rem; padding:.375rem .875rem; font-size:.75rem; }
    .bk-btn:disabled { cursor:not-allowed; opacity:.45; }
    .bk-btn:disabled:hover { transform:none; }
    .tp-qr { image-rendering: pixelated; }
    .tp-spin { animation: tp-spin 1s linear infinite; display: inline-block; }
    @keyframes tp-spin { to { transform: rotate(360deg); } }
    .tp-pulse { animation: tp-pulse 1.4s ease-in-out infinite; }
    @keyframes tp-pulse { 0%, 100% { opacity: 1; } 50% { opacity: .45; } }
    @media (prefers-reduced-motion: reduce) { .tp-spin, .tp-pulse { animation: none !important; } }
</style>

<div class="bk-page min-h-screen py-4 sm:py-8" id="posRoot"
     data-csrf="{{ csrf_token() }}"
     data-khr-rate="{{ $khrRate }}"
     data-poll-ms="{{ $pollIntervalMs }}">
    <div class="mx-auto max-w-[125rem] space-y-6 px-4 sm:px-6 lg:px-8">

        <header class="bk-hero rounded-2xl p-5 text-white shadow-lg sm:p-8">
            <div class="bk-stripes" aria-hidden="true"></div>
            <div class="bk-circle -right-12 -top-16 h-52 w-52" aria-hidden="true"></div>
            <div class="relative flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <span class="bk-hero-badge">ហិរញ្ញវត្ថុ</span>
                    <h1 class="font-display mt-3 text-2xl font-bold sm:text-4xl">គិតប្រាក់សិក្សា</h1>
                    <p class="mt-1 text-sm text-white/70">Tuition Cashier · Bakong KHQR · ABA PayWay KHQR · Cash</p>
                </div>
                <div class="flex flex-col gap-3 lg:items-end">
                    <a href="{{ route('tuition.invoices.index') }}" class="bk-btn bk-btn-gold">បញ្ជីវិក្កយបត្រ</a>
                    <div class="flex flex-wrap gap-2 text-xs font-bold">
                <span class="rounded-full px-3 py-1 {{ $gateways['bakong']['configured'] ? 'bg-emerald-500/90 text-white' : ($gateways['bakong']['enabled'] ? 'bg-[#f0c24a] text-[#3b0a12]' : 'bg-white/10 text-amber-100/70') }}">Bakong KHQR {{ $gateways['bakong']['configured'] ? 'ON' : ($gateways['bakong']['enabled'] ? 'SETUP NEEDED' : 'OFF') }}</span>
                <span class="rounded-full px-3 py-1 {{ $gateways['payway']['configured'] ? 'bg-emerald-500/90 text-white' : ($gateways['payway']['enabled'] ? 'bg-[#f0c24a] text-[#3b0a12]' : 'bg-white/10 text-amber-100/70') }}">ABA PayWay {{ $gateways['payway']['configured'] ? 'ON' : ($gateways['payway']['enabled'] ? 'SETUP NEEDED' : 'OFF') }}</span>
                <span class="rounded-full bg-[#f0c24a] px-3 py-1 text-[#3b0a12]">Cash ON</span>
            </div>
                </div>
            </div>
        </header>

        <div class="grid gap-6 lg:grid-cols-12">

            {{-- Step 1: search + student --}}
            <section class="bk-card space-y-4 p-4 sm:p-5 lg:col-span-5 lg:self-start">
                <div class="flex items-center gap-2">
                    <span class="tp-step">1</span>
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">ស្វែងរកនិស្សិត</h2>
                </div>
                <p class="text-xs text-slate-500">ស្វែងរកតាម លេខកូដ · ឈ្មោះ · លេខទូរស័ព្ទ · ថ្នាក់រៀន</p>

                <form id="searchForm" class="flex gap-2" autocomplete="off">
                    <input id="studentSearch" type="search" placeholder="ឧ. STU-001 / សុខា / 012345678 / ថ្នាក់ A"
                           class="bk-input !mt-0 min-w-0 flex-1">
                    <button type="submit" class="bk-btn bk-btn-gold">ស្វែងរក</button>
                </form>

                <div id="studentResults" class="space-y-2"></div>
                <div id="studentPager" class="hidden items-center justify-between gap-2 text-xs text-slate-500"></div>

                <div id="selectedStudent" class="hidden rounded-2xl border border-[#efe3e5] bg-[#fdf4f5] p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div id="studentName" class="text-base font-bold text-[#3b0a12]"></div>
                            <div id="studentMeta" class="mt-1 text-xs text-slate-600"></div>
                        </div>
                        <button id="refreshStudentBtn" type="button" class="bk-btn bk-btn-outline tp-btn-sm">↻ ផ្ទុកឡើងវិញ</button>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span id="tgBadge" class="rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-700">Telegram: មិនទាន់ភ្ជាប់</span>
                        <button id="linkTelegramBtn" type="button" class="bk-btn bk-btn-outline tp-btn-sm">ភ្ជាប់ Telegram</button>
                    </div>
                </div>
            </section>

            {{-- Step 2 + 3: fees, currency, method --}}
            <section class="bk-card space-y-4 p-4 sm:p-5 lg:col-span-7">
                <div class="flex items-center gap-2">
                    <span class="tp-step">2</span>
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">ជ្រើសរើសកម្រៃត្រូវបង់</h2>
                </div>

                <div id="feesEmpty" class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                    សូមជ្រើសរើសនិស្សិតជាមុនសិន ដើម្បីបង្ហាញកម្រៃមិនទាន់បង់។
                </div>

                <div id="feesWrap" class="hidden space-y-4">
                    <div>
                        <div class="mb-2 text-xs font-bold uppercase tracking-wide text-[#7a1424]">វិក្កយបត្រមិនទាន់បង់ (Outstanding invoices)</div>
                        <div id="unpaidList" class="space-y-2"></div>
                    </div>
                    <div>
                        <div class="mb-1 text-xs font-bold uppercase tracking-wide text-[#7a1424]">ថ្លៃសិក្សាតាមឆមាស (Semester tuition — USD)</div>
                        <p class="mb-2 text-[11px] leading-relaxed text-slate-500">
                            ជ្រើសរើស <b>ឆមាសទី១ / ឆមាសទី២ / ១ ឆ្នាំ</b> — តម្លៃគិតតាម <b>«តម្លៃតាមជំនាញ / ថ្នាក់ (USD)»</b>
                            របស់និស្សិតនេះដោយស្វ័យប្រវត្តិ (ថ្នាក់ → ជំនាញ → លំនាំដើម) ដូចគ្នានឹងទំព័របង់ប្រាក់របស់និស្សិត។
                        </p>
                        <input id="feeSearch" type="search" placeholder="ស្វែងរកឆមាស..." aria-label="ស្វែងរកឆមាស" class="bk-input !mt-0 mb-2 hidden">
                        <div id="feeTypeList" class="grid gap-2 sm:grid-cols-2"></div>
                    </div>

                    <div class="grid gap-4 rounded-2xl bg-slate-50 p-4 sm:grid-cols-2">
                        <label class="bk-label">
                            រូបិយប័ណ្ណ
                            <select id="currencySelect" class="bk-input">
                                <option value="USD">USD — ដុល្លារ</option>
                                <option value="KHR">KHR — រៀល (1$ = {{ number_format($khrRate, 0) }}៛)</option>
                            </select>
                        </label>
                        <label class="bk-label">
                            បញ្ចុះតម្លៃ <span id="discountCurrency" class="font-normal text-slate-500">(USD)</span>
                            <input id="discountInput" type="number" min="0" step="0.01" value="0"
                                   class="bk-input">
                        </label>
                        <label class="bk-label sm:col-span-2">
                            កំណត់សម្គាល់ <span class="font-normal text-slate-500">(មិនចាំបាច់)</span>
                            <input id="notesInput" type="text" maxlength="500" class="bk-input">
                        </label>
                    </div>

                    <div class="grid gap-2 rounded-2xl border border-[#efe3e5] p-3 text-sm sm:grid-cols-3">
                        <div class="flex items-center justify-between rounded-xl bg-[#fdf4f5] px-3 py-2">
                            <span class="text-slate-600">សរុប</span>
                            <span id="totalOut" class="font-bold tabular-nums text-[#3b0a12]">0.00</span>
                        </div>
                        <div class="flex items-center justify-between rounded-xl bg-[#fdf4f5] px-3 py-2">
                            <span class="text-slate-600">បញ្ចុះតម្លៃ</span>
                            <span id="discountOut" class="font-bold tabular-nums text-[#3b0a12]">0.00</span>
                        </div>
                        <div class="flex items-center justify-between rounded-xl bg-[#3b0a12] px-3 py-2 text-white">
                            <span>ត្រូវបង់</span>
                            <span id="netOut" class="text-lg font-bold tabular-nums">0.00</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="tp-step">3</span>
                        <h2 class="font-display text-lg font-bold text-[#3b0a12]">វិធីបង់ប្រាក់</h2>
                    </div>
                    <div class="grid gap-2 sm:grid-cols-3" id="methodWrap">
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border-2 border-[#efe3e5] p-4 text-sm font-semibold hover:border-[#d9a521] has-[:checked]:border-[#9a1b2f] has-[:checked]:bg-[#fdf4f5]">
                            <input type="radio" name="method" value="cash" class="accent-[#7a1424]" data-configured="1" data-missing="">
                            <span>💵 Cash</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border-2 border-[#efe3e5] p-4 text-sm font-semibold hover:border-[#d9a521] has-[:checked]:border-[#9a1b2f] has-[:checked]:bg-[#fdf4f5] {{ $gateways['bakong']['enabled'] ? '' : 'opacity-40' }}">
                            <input type="radio" name="method" value="bakong" class="accent-[#7a1424]" @disabled(! $gateways['bakong']['enabled'])
                                   data-configured="{{ $gateways['bakong']['configured'] ? '1' : '0' }}"
                                   data-missing="{{ implode(', ', $gateways['bakong']['missing']) }}">
                            <span>🇰🇭 Bakong KHQR</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border-2 border-[#efe3e5] p-4 text-sm font-semibold hover:border-[#d9a521] has-[:checked]:border-[#9a1b2f] has-[:checked]:bg-[#fdf4f5] {{ $gateways['payway']['enabled'] ? '' : 'opacity-40' }}">
                            <input type="radio" name="method" value="payway" class="accent-[#7a1424]" @disabled(! $gateways['payway']['enabled'])
                                   data-configured="{{ $gateways['payway']['configured'] ? '1' : '0' }}"
                                   data-missing="{{ implode(', ', $gateways['payway']['missing']) }}">
                            <span>🏦 ABA PayWay</span>
                        </label>
                    </div>
                    <div id="methodHint" class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900"></div>

                    <label id="cashRefWrap" class="bk-label hidden">
                        លេខយោងសាច់ប្រាក់ <span class="font-normal text-slate-500">(មិនចាំបាច់)</span>
                        <input id="cashRef" type="text" maxlength="100" class="bk-input">
                    </label>

                    <p id="pendingNote" class="hidden rounded-xl bg-[#fdf6e0] p-3 text-xs font-bold text-[#7c5a0a]">មាន QR កំពុងរង់ចាំការបង់ប្រាក់។ សូមរង់ចាំ ឬបោះបង់វា មុនបង្កើតថ្មី។</p>

                    <div class="sticky bottom-0 z-20 -mx-4 flex gap-3 border-t-2 border-[#d9a521] bg-white/95 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:justify-end sm:border-t sm:border-[#efe3e5] sm:px-0 sm:pb-0 sm:pt-4 [&>button]:flex-1 sm:[&>button]:flex-none">
                        <button id="resetBtn" type="button" class="bk-btn bk-btn-outline">សម្អាត</button>
                        <button id="checkoutBtn" type="button" disabled
                                class="bk-btn bk-btn-gold">
                            បង្កើតវិក្កយបត្រ និងបង្ហាញ QR
                        </button>
                    </div>
                </div>
            </section>
        </div>

        {{-- Step 4-7: QR panel / paid panel --}}
        <section id="qrPanel" class="bk-card hidden">
            <div class="grid gap-6 p-5 sm:p-7 lg:grid-cols-12">
                <div class="space-y-3 lg:col-span-5">
                    <div class="text-xs font-bold uppercase tracking-wide text-[#7a1424]">បង់ប្រាក់តាម QR</div>
                    <div id="qrInvoiceNo" class="font-mono text-lg font-bold text-[#3b0a12]"></div>
                    <div id="qrAmount" class="text-3xl font-bold text-[#7a1424]"></div>
                    <div id="qrMethod" class="text-sm text-slate-600"></div>
                    <div id="qrStatusBadge" class="inline-flex items-center gap-2 rounded-full bg-[#fdf6e0] px-3 py-1 text-xs font-bold text-[#7c5a0a]">
                        <span class="tp-pulse h-2 w-2 rounded-full bg-[#d9a521]"></span>
                        <span id="qrStatusText">កំពុងរង់ចាំការបង់ប្រាក់…</span>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <div class="text-xs text-slate-500">ពេលវេលានៅសល់</div>
                        <div id="qrTimer" class="font-mono text-2xl font-bold tabular-nums text-[#3b0a12]">--:--</div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button id="sendTgBtn" type="button" class="bk-btn bk-btn-gold tp-btn-sm">📨 ផ្ញើ QR ទៅ Telegram</button>
                        <a id="shareBtn" href="#" target="_blank" rel="noopener" class="bk-btn bk-btn-outline tp-btn-sm">🔗 Share</a>
                        <a id="openPayBtn" href="#" target="_blank" rel="noopener" class="bk-btn bk-btn-outline tp-btn-sm hidden">បើកទំព័របង់ប្រាក់</a>
                        <button id="cancelQrBtn" type="button" class="bk-btn tp-btn-sm border-rose-200 bg-rose-50 text-rose-700">បោះបង់វិក្កយបត្រ</button>
                    </div>
                    <div id="tgHint" class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900"></div>
                </div>

                <div class="lg:col-span-4">
                    <div class="mx-auto max-w-xs rounded-2xl border border-[#efe3e5] p-4 text-center">
                        <img id="qrImage" class="tp-qr mx-auto w-full" alt="KHQR" src="">
                        <div class="mt-2 text-[11px] text-slate-500">ស្កេនដោយកម្មវិធីធនាគារ (Bakong / ABA Mobile)</div>
                    </div>
                </div>
                <div class="space-y-2 lg:col-span-3">
                    <div class="text-xs font-bold text-[#7a1424]">KHQR String</div>
                    <textarea id="qrText" readonly rows="6" class="w-full break-all rounded-xl border border-slate-300 bg-slate-50 p-2 font-mono text-[10px] text-slate-600"></textarea>
                    <button id="copyQrBtn" type="button" class="bk-btn bk-btn-outline tp-btn-sm w-full">Copy KHQR string</button>
                    <a id="deepLinkBtn" href="#" target="_blank" rel="noopener" class="bk-btn tp-btn-sm hidden w-full border-emerald-300 bg-emerald-50 text-emerald-800">បើក ABA Mobile</a>
                </div>
            </div>
        </section>

        <section id="paidPanel" class="hidden overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-sm">
            <div class="bg-emerald-600 px-6 py-4 text-white">
                <div class="text-xs uppercase tracking-wide text-emerald-100">ដោយជោគជ័យ · PAID</div>
                <div class="mt-1 text-2xl font-bold" id="paidHeadline">បានបង់ប្រាក់រួចរាល់</div>
            </div>
            <div class="grid gap-4 p-5 sm:p-7 lg:grid-cols-12">
                <div class="space-y-1 lg:col-span-6">
                    <div class="text-sm text-slate-600">បង្កាន់ដៃលេខ</div>
                    <div id="paidReceipt" class="font-mono text-xl font-bold text-[#3b0a12]"></div>
                    <div id="paidDetail" class="text-sm text-slate-600"></div>
                    <div id="paidTg" class="text-xs text-slate-500"></div>
                </div>
                <div class="flex flex-wrap items-start gap-2 lg:col-span-6 lg:justify-end">
                    <a id="print80Btn" href="#" target="_blank" rel="noopener" class="bk-btn bk-btn-gold tp-btn-sm">🖨 Print 80mm</a>
                    <a id="printA5Btn" href="#" target="_blank" rel="noopener" class="bk-btn bk-btn-gold tp-btn-sm">🖨 Print A5</a>
                    <a id="pdfBtn" href="#" class="bk-btn bk-btn-outline tp-btn-sm">⬇ PDF</a>
                    <button id="resendTgBtn" type="button" class="bk-btn bk-btn-outline tp-btn-sm">📨 ផ្ញើបង្កាន់ដៃទៅ Telegram</button>
                    <button id="resendGroupBtn" type="button" class="bk-btn bk-btn-outline tp-btn-sm">📨 ផ្ញើបង្កាន់ដៃទៅក្រុម</button>
                    <button id="newSaleBtn" type="button" class="bk-btn bk-btn-outline tp-btn-sm">បង្កើតប្រតិបត្តិការថ្មី</button>
                </div>
            </div>
        </section>

    </div>
</div>

<script>
(function () {
    'use strict';

    const root = document.getElementById('posRoot');
    const CSRF = root.dataset.csrf;
    const KHR_RATE = Number(root.dataset.khrRate) || 4100;
    const POLL_MS = Number(root.dataset.pollMs) || 4000;

    const URLS = {
        search: "{{ route('tuition.students.search') }}",
        students: "{{ url('/tuition/students') }}",
        checkout: "{{ route('tuition.checkout') }}",
        invoices: "{{ url('/tuition/invoices') }}"
    };

    let student = null;
    let feesData = null;
    let active = null;
    let pollTimer = null;
    let tickTimer = null;
    let deadline = 0;
    let busy = false;
    let qrPending = false;
    let pollRun = 0;
    let searchRun = 0;
    let feesRun = 0;

    const $ = (id) => document.getElementById(id);

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function money(amount, currency) {
        const n = Number(amount || 0);
        return currency === 'KHR'
            ? Math.round(n).toLocaleString('en-US') + ' KHR'
            : n.toFixed(2) + ' USD';
    }

    const SWAL_SRC = 'https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js';
    const swalReady = new Promise(function (resolve) {
        if (window.Swal) return resolve(window.Swal);
        const script = document.createElement('script');
        script.src = SWAL_SRC;
        const done = function () { resolve(window.Swal || null); };
        script.onload = done;
        script.onerror = done;
        setTimeout(done, 5000);
        document.head.appendChild(script);
    });

    async function popup(options) {
        const Swal = await swalReady;
        if (Swal) {
            return Swal.fire(Object.assign({ confirmButtonText: 'យល់ព្រម', cancelButtonText: 'បោះបង់', confirmButtonColor: '#7a1424' }, options));
        }
        const message = [options.title, options.text || options.fallback].filter(Boolean).join('\n');
        if (options.showCancelButton) return { isConfirmed: window.confirm(message) };
        window.alert(message);
        return { isConfirmed: true };
    }

    function debounce(fn, wait) {
        let t = null;
        return function () {
            const args = arguments;
            clearTimeout(t);
            t = setTimeout(function () { fn.apply(null, args); }, wait);
        };
    }

    async function api(url, options) {
        options = options || {};
        const opts = { method: options.method || 'GET', headers: {} };
        opts.headers['Accept'] = 'application/json';
        opts.headers['X-CSRF-TOKEN'] = CSRF;
        opts.headers['X-Requested-With'] = 'XMLHttpRequest';
        if (options.body !== undefined && options.body !== null) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(options.body);
        }
        const res = await fetch(url, opts);
        let data = null;
        try { data = await res.json(); } catch (e) { data = null; }
        if (!res.ok) {
            let message = 'HTTP ' + res.status;
            if (data) {
                if (data.errors) {
                    message = Object.keys(data.errors).map(function (k) { return data.errors[k].join(' '); }).join(' ');
                } else if (data.message) {
                    message = data.message;
                }
            }
            throw new Error(message);
        }
        return data || {};
    }

    /* ---------- Step 1: student search ---------- */

    $('searchForm').addEventListener('submit', function (e) { e.preventDefault(); doSearch(); });
    $('studentSearch').addEventListener('input', debounce(doSearch, 350));

    async function doSearch() {
        const run = ++searchRun;
        const wrap = $('studentResults');
        $('studentPager').classList.add('hidden');
        wrap.innerHTML = '<div class="p-2 text-xs text-slate-500">កំពុងស្វែងរក…</div>';
        try {
            const data = await api(URLS.search + '?q=' + encodeURIComponent($('studentSearch').value.trim()));
            if (run === searchRun) renderStudents(data.students || [], 1);
        } catch (err) {
            if (run === searchRun) wrap.innerHTML = '<div class="p-2 text-xs text-rose-600">' + escapeHtml(err.message) + '</div>';
        }
    }

    function renderStudents(list, page) {
        const wrap = $('studentResults');
        const pager = $('studentPager');
        const size = 5;
        const pages = Math.ceil(list.length / size);
        wrap.innerHTML = '';
        pager.innerHTML = '';
        pager.classList.add('hidden');
        pager.classList.remove('flex');
        if (!list.length) {
            wrap.innerHTML = '<div class="p-2 text-xs text-slate-500">រកមិនឃើញនិស្សិតទេ។</div>';
            return;
        }
        list.slice((page - 1) * size, page * size).forEach(function (s) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'w-full rounded-xl border border-[#efe3e5] p-3 text-left hover:border-[#9a1b2f] hover:bg-[#fdf4f5]';
            btn.innerHTML = '<div class="text-sm font-bold text-[#3b0a12]">' + escapeHtml(s.name || '—')
                + ' <span class="bk-code">' + escapeHtml(s.code || '') + '</span></div>'
                + '<div class="text-xs text-slate-500">' + escapeHtml([s.phone, s.classes].filter(Boolean).join(' · ')) + '</div>';
            btn.addEventListener('click', function () { selectStudent(s); });
            wrap.appendChild(btn);
        });
        if (pages < 2) return;
        pager.classList.remove('hidden');
        pager.classList.add('flex');
        const make = function (text, target, label) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'bk-page-btn disabled:opacity-40';
            btn.textContent = text;
            btn.setAttribute('aria-label', label);
            btn.disabled = target < 1 || target > pages;
            btn.addEventListener('click', function () { renderStudents(list, target); });
            return btn;
        };
        const info = document.createElement('span');
        info.textContent = 'ទំព័រ ' + page + ' / ' + pages + ' · សរុប ' + list.length;
        pager.append(make('‹', page - 1, 'ទំព័រមុន'), info, make('›', page + 1, 'ទំព័របន្ទាប់'));
    }

    async function selectStudent(s) {
        if (busy) return;
        if (qrPending && (!student || student.id !== s.id)) {
            const leave = await popup({ icon: 'warning', title: 'ប្តូរនិស្សិត?', text: 'QR បច្ចុប្បន្នកំពុងរង់ចាំការបង់ប្រាក់។ ប្រព័ន្ធនឹងឈប់តាមដានវានៅលើទំព័រនេះ។', showCancelButton: true, confirmButtonText: 'ប្តូរ' });
            if (!leave.isConfirmed) return;
        }
        stopTimers();
        active = null;
        student = s;
        feesData = null;
        clearInputs();
        $('unpaidList').innerHTML = '';
        $('feeTypeList').innerHTML = '';
        $('feesWrap').classList.add('hidden');
        $('feesEmpty').classList.remove('hidden');
        recalc();
        $('selectedStudent').classList.remove('hidden');
        $('studentName').textContent = (s.name || '—') + ' · ' + (s.code || '');
        $('studentMeta').textContent = [s.phone, s.classes].filter(Boolean).join(' · ') || '—';
        hidePanels();
        await loadFees();
    }

    async function loadFees() {
        if (!student) return;
        const run = ++feesRun;
        try {
            const data = await api(URLS.students + '/' + student.id + '/fees');
            if (run !== feesRun || !student) return;
            feesData = data;
            if (feesData.student) student = Object.assign({}, student, feesData.student);
            updateTelegramBadge(feesData.telegram || {});
            renderFees();
        } catch (err) {
            if (run === feesRun) popup({ icon: 'error', title: 'មានបញ្ហា', text: err.message });
        }
    }

    function updateTelegramBadge(tg) {
        const badge = $('tgBadge');
        if (tg.linked) {
            badge.textContent = 'Telegram: ភ្ជាប់រួច (' + tg.chats + ')';
            badge.className = 'rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800';
        } else {
            badge.textContent = tg.configured === false ? 'Telegram: មិនទាន់កំណត់' : 'Telegram: មិនទាន់ភ្ជាប់';
            badge.className = 'rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-700';
        }
    }

    /* ---------- Step 2: fees ---------- */

    function renderFees() {
        const unpaid = feesData.unpaid_invoices || [];
        const types = feesData.fee_types || [];

        $('feesEmpty').classList.add('hidden');
        $('feesWrap').classList.remove('hidden');

        const unpaidWrap = $('unpaidList');
        unpaidWrap.innerHTML = '';
        if (!unpaid.length) {
            unpaidWrap.innerHTML = '<div class="rounded-xl border border-dashed border-slate-300 p-3 text-xs text-slate-500">គ្មានវិក្កយបត្រមិនទាន់បង់ទេ។</div>';
        }
        unpaid.forEach(function (inv) {
            const row = document.createElement('label');
            row.className = 'flex cursor-pointer items-start gap-3 rounded-xl border border-[#efe3e5] p-3 hover:border-[#9a1b2f] has-[:checked]:border-[#9a1b2f] has-[:checked]:bg-[#fdf4f5]';
            row.innerHTML = '<input type="checkbox" class="fee-check mt-1 accent-[#7a1424]" data-kind="invoice" data-invoice="' + inv.invoice_id + '" data-fee="' + inv.fee_type_id + '" data-usd="' + Number(inv.balance) + '">'
                + '<span class="flex-1"><span class="block text-sm font-bold text-[#3b0a12]">' + escapeHtml(inv.fee_type || 'Fee')
                + ' <span class="font-mono text-xs font-normal text-slate-500">' + escapeHtml(inv.invoice_number) + '</span></span>'
                + '<span class="block text-xs text-slate-500">នៅសល់: $' + Number(inv.balance).toFixed(2) + '</span></span>';
            unpaidWrap.appendChild(row);
        });

        const feeWrap = $('feeTypeList');
        feeWrap.innerHTML = '';
        types.forEach(function (ft) {
            const row = document.createElement('label');
            row.className = 'flex cursor-pointer items-center gap-2 rounded-xl border border-[#efe3e5] p-3 hover:border-[#9a1b2f] has-[:checked]:border-[#9a1b2f] has-[:checked]:bg-[#fdf4f5]';
            const planBadge = ft.price_source === 'term'
                ? ' <span class="rounded-full bg-[#fdf6e0] px-2 py-0.5 text-[10px] font-bold text-[#7a1424]" title="តម្លៃតាមជំនាញ / ថ្នាក់ (USD)">តាមជំនាញ/ថ្នាក់</span>'
                : '';
            row.innerHTML = '<input type="checkbox" class="fee-check accent-[#7a1424]" data-kind="fee" data-fee="' + ft.id + '" data-usd="' + Number(ft.default_amount) + '">'
                + '<span class="flex-1 text-sm font-semibold text-[#3b0a12]">' + escapeHtml(ft.name) + planBadge + '</span>'
                + '<input type="number" min="0.01" step="0.01" value="' + Number(ft.default_amount).toFixed(2) + '" class="fee-amount w-24 rounded-lg border border-slate-300 px-2 py-1 text-right text-xs tabular-nums">';
            feeWrap.appendChild(row);
        });

        document.querySelectorAll('.fee-check').forEach(function (cb) {
            cb.addEventListener('change', recalc);
        });
        document.querySelectorAll('.fee-amount').forEach(function (inp) {
            inp.addEventListener('input', function () {
                const cb = inp.closest('label').querySelector('.fee-check');
                cb.dataset.usd = inp.value || '0';
                cb.checked = true;
                recalc();
            });
        });

        $('feeSearch').value = '';
        $('feeSearch').classList.toggle('hidden', types.length <= 5);
        recalc();
    }

    $('feeSearch').addEventListener('input', function () {
        const term = this.value.trim().toLowerCase();
        $('feeTypeList').querySelectorAll('label').forEach(function (row) {
            row.classList.toggle('hidden', !row.textContent.toLowerCase().includes(term));
        });
    });

    document.querySelectorAll('input[name="method"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            $('cashRefWrap').classList.toggle('hidden', !(radio.checked && radio.value === 'cash'));
            updateMethodHint();
            recalc();
        });
    });
    $('currencySelect').addEventListener('change', recalc);
    $('discountInput').addEventListener('input', recalc);

    function updateMethodHint() {
        const hint = $('methodHint');
        const radio = document.querySelector('input[name="method"]:checked');

        if (!radio || radio.dataset.configured !== '0') {
            hint.classList.add('hidden');
            hint.textContent = '';
            return;
        }

        const label = radio.value === 'bakong' ? 'Bakong KHQR' : 'ABA PayWay';
        hint.textContent = label + ' មិនទាន់កំណត់នៅម៉ាស៊ីនមេទេ។ សូមបំពេញ '
            + (radio.dataset.missing || '') + ' ក្នុង .env រួចរត់ php artisan config:clear';

        hint.classList.remove('hidden');
    }
    updateMethodHint();

    function selectedItems() {
        return Array.from(document.querySelectorAll('.fee-check:checked')).map(function (cb) {
            return {
                kind: cb.dataset.kind,
                fee_type_id: Number(cb.dataset.fee),
                source_invoice_id: cb.dataset.kind === 'invoice' ? Number(cb.dataset.invoice) : null,
                amount_usd: Number(cb.dataset.usd) || 0
            };
        });
    }

    function recalc() {
        const currency = $('currencySelect').value;
        const items = selectedItems();
        const totalUsd = items.reduce(function (sum, i) { return sum + i.amount_usd; }, 0);
        const total = currency === 'KHR' ? Math.round(totalUsd * KHR_RATE) : Math.round(totalUsd * 100) / 100;
        let discount = Number($('discountInput').value || 0);
        if (currency === 'KHR') discount = Math.round(discount);
        const net = Math.max(0, currency === 'KHR' ? Math.round(total - discount) : Math.round((total - discount) * 100) / 100);
        const fmt = function (n) {
            return currency === 'KHR' ? Math.round(n).toLocaleString('en-US') : Number(n).toFixed(2);
        };

        $('totalOut').textContent = fmt(total) + ' ' + currency;
        $('discountOut').textContent = fmt(discount) + ' ' + currency;
        $('netOut').textContent = fmt(net) + ' ' + currency;
        $('discountCurrency').textContent = '(' + currency + ')';
        $('discountInput').step = currency === 'KHR' ? '1' : '0.01';

        const method = document.querySelector('input[name="method"]:checked');
        $('checkoutBtn').disabled = busy || qrPending || !student || items.length === 0 || !method || discount < 0 || net <= 0;
        $('pendingNote').classList.toggle('hidden', !qrPending);
    }

    /* ---------- Step 3 + 4: checkout ---------- */

    $('checkoutBtn').addEventListener('click', async function () {
        if (!student || busy || qrPending) return;
        const method = document.querySelector('input[name="method"]:checked');
        if (!method) return;

        const items = selectedItems().map(function (i) {
            return {
                fee_type_id: i.fee_type_id,
                source_invoice_id: i.source_invoice_id,
                amount: i.kind === 'fee' ? i.amount_usd : null
            };
        });

        const btn = $('checkoutBtn');
        const original = btn.innerHTML;
        busy = true;
        btn.disabled = true;

        const answer = await popup({
            icon: 'question',
            title: method.value === 'cash' ? 'បញ្ជាក់ការទទួលសាច់ប្រាក់?' : 'បង្កើតវិក្កយបត្រ?',
            text: $('studentName').textContent + ' — ត្រូវបង់ ' + $('netOut').textContent,
            showCancelButton: true,
            confirmButtonText: 'បញ្ជាក់',
            reverseButtons: true
        });
        if (!answer.isConfirmed) {
            busy = false;
            recalc();
            return;
        }
        btn.innerHTML = '<span class="tp-spin">⏳</span> កំពុងបង្កើត…';

        try {
            const data = await api(URLS.checkout, {
                method: 'POST',
                body: {
                    student_id: student.id,
                    items: items,
                    discount: Number($('discountInput').value || 0),
                    currency: $('currencySelect').value,
                    method: method.value,
                    cash_reference: $('cashRef').value || null,
                    notes: $('notesInput').value || null
                }
            });

            if (data.paid) {
                showPaid(data.invoice, data.payment);
            } else {
                showQr(data);
            }
        } catch (err) {
            popup({ icon: 'error', title: 'មិនអាចបង្កើតបាន', text: err.message });
        } finally {
            busy = false;
            btn.innerHTML = original;
            recalc();
        }
    });

    /* ---------- Step 4-6: QR, countdown, polling ---------- */

    function hidePanels() {
        $('qrPanel').classList.add('hidden');
        $('paidPanel').classList.add('hidden');
    }

    function stopTimers() {
        pollRun++;
        qrPending = false;
        if (pollTimer) { clearTimeout(pollTimer); pollTimer = null; }
        if (tickTimer) { clearInterval(tickTimer); tickTimer = null; }
    }

    function setQrStatus(status, text) {
        const badge = $('qrStatusBadge');
        const label = $('qrStatusText');
        const base = 'inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold ';
        if (status === 'paid') {
            badge.className = base + 'bg-emerald-100 text-emerald-800';
            label.textContent = text || 'បានបង់ប្រាក់រួចរាល់';
        } else if (status === 'expired') {
            badge.className = base + 'bg-rose-100 text-rose-700';
            label.textContent = text || 'QR បានផុតកំណត់ — សូមបង្កើតវិក្កយបត្រថ្មី';
        } else if (status === 'failed') {
            badge.className = base + 'bg-rose-100 text-rose-700';
            label.textContent = text || 'ការបង់ប្រាក់បរាជ័យ ឬចំនួនមិនត្រូវគ្នា';
        } else {
            badge.className = base + 'bg-[#fdf6e0] text-[#7c5a0a]';
            label.textContent = text || 'កំពុងរង់ចាំការបង់ប្រាក់…';
        }
    }

    function showQr(data) {
        active = data;
        stopTimers();
        hidePanels();

        const tx = data.transaction;
        const inv = data.invoice;

        $('qrPanel').classList.remove('hidden');
        $('qrInvoiceNo').textContent = inv.number;
        $('qrAmount').textContent = money(tx.amount, tx.currency);
        $('qrMethod').textContent = tx.gateway === 'payway' ? 'ABA PayWay KHQR' : 'Bakong KHQR';
        $('qrImage').src = tx.qr_image || '';
        $('qrText').value = tx.qr_text || '';

        const payUrl = data.pay_url || '';
        $('shareBtn').href = data.share_url || '#';
        const openPay = $('openPayBtn');
        if (payUrl) {
            openPay.href = payUrl;
            openPay.classList.remove('hidden');
        } else {
            openPay.classList.add('hidden');
        }

        const deep = $('deepLinkBtn');
        if (tx.deep_link) {
            deep.href = tx.deep_link;
            deep.classList.remove('hidden');
        } else {
            deep.classList.add('hidden');
        }

        qrPending = true;
        deadline = Date.now() + (Number(tx.remaining_seconds) || 0) * 1000;
        setQrStatus('pending');
        updateCountdown();
        tickTimer = setInterval(updateCountdown, 500);
        schedulePoll(tx.status_url, data.poll_interval_ms || POLL_MS);

        $('qrPanel').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function updateCountdown() {
        const left = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
        const mm = String(Math.floor(left / 60)).padStart(2, '0');
        const ss = String(left % 60).padStart(2, '0');
        $('qrTimer').textContent = mm + ':' + ss;
    }

    function schedulePoll(url, interval) {
        const run = pollRun;
        pollTimer = setTimeout(async function () {
            if (!active || !active.transaction) return;
            try {
                const res = await api(url);
                if (run !== pollRun) return;
                if (res.paid) {
                    stopTimers();
                    setQrStatus('paid');
                    showPaid(active.invoice, res.payment);
                    return;
                }
                if (res.status === 'expired' || res.status === 'failed') {
                    stopTimers();
                    setQrStatus(res.status);
                    if (res.reason === 'amount_currency_mismatch') {
                        setQrStatus('failed', 'ចំនួនទឹកប្រាក់ ឬរូបិយប័ណ្ណមិនត្រូវគ្នា — សូមពិនិត្យដោយផ្ទាល់');
                    }
                    recalc();
                    return;
                }
                if (typeof res.remaining_seconds === 'number' && res.remaining_seconds > 0) {
                    deadline = Date.now() + res.remaining_seconds * 1000;
                }
            } catch (err) {
                // Network hiccup: keep polling, the server is the source of truth.
            }
            if (run === pollRun) schedulePoll(url, interval);
        }, interval);
    }

    /* ---------- Step 7: paid + receipt ---------- */

    function showPaid(invoice, payment) {
        stopTimers();
        hidePanels();
        clearInputs();
        document.querySelectorAll('.fee-check').forEach(function (cb) { cb.checked = false; });
        recalc();
        loadFees();
        if (!payment) return;

        $('paidPanel').classList.remove('hidden');
        $('paidHeadline').textContent = 'បានបង់ប្រាក់រួចរាល់' + (invoice ? ' · ' + invoice.number : '');
        $('paidReceipt').textContent = payment.receipt_number || '';
        $('paidDetail').textContent = money(payment.paid_amount, payment.currency)
            + ' · ' + (payment.method || '') + (payment.paid_at ? ' · ' + new Date(payment.paid_at).toLocaleString() : '');
        $('paidTg').textContent = payment.telegram_sent_at
            ? 'បង្កាន់ដៃ PDF ត្រូវបានផ្ញើទៅ Telegram រួចហើយ។'
            : 'បង្កាន់ដៃ PDF មិនទាន់បានផ្ញើទេ (គ្មាន Telegram ភ្ជាប់ ឬត្រូវចុចផ្ញើឡើងវិញ)។';

        $('print80Btn').href = payment.print_url_80mm;
        $('printA5Btn').href = payment.print_url_a5;
        $('pdfBtn').href = payment.pdf_url;
        $('resendTgBtn').dataset.url = payment.telegram_send_url;
        $('resendGroupBtn').dataset.url = payment.telegram_group_url;

        $('paidPanel').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    /* ---------- Telegram + share + cancel ---------- */

    $('sendTgBtn').addEventListener('click', async function () {
        if (!active || !active.transaction) return;
        const btn = $('sendTgBtn');
        btn.disabled = true;
        try {
            const res = await api(active.transaction.send_telegram_url, { method: 'POST' });
            if (res.ok) {
                popup({ icon: 'success', title: 'បានផ្ញើ', text: 'QR ត្រូវបានផ្ញើទៅ Telegram។', timer: 1600, showConfirmButton: false });
            } else if (res.result && res.result.reason === 'no_linked_chat') {
                await showTelegramLink();
            } else {
                popup({ icon: 'warning', title: 'មិនបានផ្ញើ', text: (res.result && res.result.reason) || 'Telegram មិនទាន់កំណត់' });
            }
        } catch (err) {
            popup({ icon: 'error', title: 'មានបញ្ហា', text: err.message });
        } finally {
            btn.disabled = false;
        }
    });

    $('linkTelegramBtn').addEventListener('click', showTelegramLink);

    async function showTelegramLink() {
        if (!student) return;
        try {
            const link = await api(URLS.students + '/' + student.id + '/telegram-link', { method: 'POST' });
            if (!link.ok) {
                popup({ icon: 'warning', title: 'Telegram', text: link.message || 'TELEGRAM_BOT_USERNAME is not configured.' });
                return;
            }
            let html = '<div class="space-y-2 text-left">'
                + '<p class="text-sm">សូមឱ្យមាតាបិតា ឬនិស្សិត ស្កេន QR ឬចុចតំណនេះ ដើម្បីភ្ជាប់ Telegram។</p>';
            if (link.qr_image) {
                html += '<img src="' + escapeHtml(link.qr_image) + '" class="mx-auto w-56 rounded-xl border" alt="Telegram link QR">';
            }
            html += '<a class="block break-all rounded-lg bg-[#fdf4f5] p-2 text-xs text-[#7a1424]" target="_blank" rel="noopener" href="' + escapeHtml(link.url) + '">' + escapeHtml(link.url) + '</a>'
                + '</div>';
            popup({ title: 'ភ្ជាប់ Telegram', html: html, fallback: link.url, confirmButtonText: 'រួចរាល់', width: 420 });
        } catch (err) {
            popup({ icon: 'error', title: 'មានបញ្ហា', text: err.message });
        }
    }

    $('cancelQrBtn').addEventListener('click', async function () {
        if (!active || !active.invoice) return;
        const confirmBox = await popup({
            icon: 'warning',
            title: 'បោះបង់វិក្កយបត្រ?',
            text: 'QR នឹងលែងមានសុពលភាពទៀត។',
            showCancelButton: true,
            confirmButtonText: 'បាទ/ចាស',
            cancelButtonText: 'ទេ',
            confirmButtonColor: '#9a1b2f'
        });
        if (!confirmBox.isConfirmed) return;
        try {
            await api(URLS.invoices + '/' + active.invoice.id + '/cancel', {
                method: 'POST',
                body: { reason: 'Cancelled by cashier' }
            });
            resetSale();
        } catch (err) {
            popup({ icon: 'error', title: 'មានបញ្ហា', text: err.message });
        }
    });

    $('copyQrBtn').addEventListener('click', async function () {
        try {
            await navigator.clipboard.writeText($('qrText').value);
            $('copyQrBtn').textContent = 'បានចម្លង ✓';
            setTimeout(function () { $('copyQrBtn').textContent = 'Copy KHQR string'; }, 1500);
        } catch (err) {
            $('qrText').select();
            document.execCommand('copy');
        }
    });

    $('resendTgBtn').addEventListener('click', async function (e) {
        const url = e.currentTarget.dataset.url;
        if (!url) return;
        try {
            const res = await api(url, { method: 'POST' });
            if (res.ok) {
                popup({ icon: 'success', title: 'បានផ្ញើ', timer: 1400, showConfirmButton: false });
                $('paidTg').textContent = 'បង្កាន់ដៃ PDF ត្រូវបានផ្ញើទៅ Telegram រួចហើយ។';
            } else {
                popup({ icon: 'warning', title: 'មិនបានផ្ញើ', text: (res.result && res.result.reason) || 'Telegram មិនទាន់កំណត់ ឬមិនទាន់ភ្ជាប់' });
            }
        } catch (err) {
            popup({ icon: 'error', title: 'មានបញ្ហា', text: err.message });
        }
    });

    $('resendGroupBtn').addEventListener('click', async function (e) {
        const url = e.currentTarget.dataset.url;
        if (!url) return;
        try {
            const res = await api(url, { method: 'POST' });
            const staff = res.result && res.result.staff ? res.result.staff : null;
            if (res.ok) {
                popup({
                    icon: 'success',
                    title: 'បានផ្ញើទៅក្រុម',
                    text: staff ? 'បានផ្ញើ ' + staff.sent + '/' + staff.total + ' ក្រុម' : undefined,
                    timer: 1600,
                    showConfirmButton: false
                });
            } else {
                popup({ icon: 'warning', title: 'មិនបានផ្ញើ', text: (staff && staff.reason) || (res.result && res.result.reason) || 'Telegram មិនទាន់កំណត់ ឬមិនទាន់ភ្ជាប់' });
            }
        } catch (err) {
            popup({ icon: 'error', title: 'មានបញ្ហា', text: err.message });
        }
    });

    /* ---------- Reset ---------- */

    function clearInputs() {
        $('discountInput').value = '0';
        $('notesInput').value = '';
        $('cashRef').value = '';
        document.querySelectorAll('input[name="method"]').forEach(function (r) { r.checked = false; });
        $('cashRefWrap').classList.add('hidden');
        updateMethodHint();
    }

    function resetSale() {
        stopTimers();
        hidePanels();
        active = null;
        clearInputs();
        if (student) {
            loadFees();
        }
        recalc();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    $('resetBtn').addEventListener('click', function () {
        document.querySelectorAll('.fee-check').forEach(function (cb) { cb.checked = false; });
        $('discountInput').value = '0';
        recalc();
    });

    $('refreshStudentBtn').addEventListener('click', loadFees);

    $('newSaleBtn').addEventListener('click', function () {
        searchRun++;
        feesRun++;
        student = null;
        feesData = null;
        active = null;
        $('studentPager').classList.add('hidden');
        $('studentPager').classList.remove('flex');
        $('selectedStudent').classList.add('hidden');
        $('studentResults').innerHTML = '';
        $('studentSearch').value = '';
        $('feesWrap').classList.add('hidden');
        $('feesEmpty').classList.remove('hidden');
        resetSale();
        $('studentSearch').focus();
    });

    const flashSuccess = @json(session('success'));
    const flashError = @json(session('error') ?: $errors->first());
    if (flashError) popup({ icon: 'error', title: 'មានបញ្ហា', text: flashError });
    else if (flashSuccess) popup({ icon: 'success', title: 'ជោគជ័យ', text: flashSuccess });

})();
</script>
@endsection