@extends('layouts.app')

@section('title', 'វិក្កយបត្រ · Tuition Invoices')

@section('content')
@php
    $hasFilter = filled(request('search')) || filled($status);
    $statusLabels = ['pending' => 'មិនទាន់បង់', 'paid' => 'បានបង់', 'cancelled' => 'បោះបង់'];
@endphp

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
</style>

<div class="bk-page min-h-screen py-4 sm:py-8">
    <div class="mx-auto max-w-[120rem] space-y-6 px-4 sm:px-6 lg:px-8">

        <header class="bk-hero rounded-2xl p-5 text-white shadow-lg sm:p-8">
            <div class="bk-stripes" aria-hidden="true"></div>
            <div class="bk-circle -right-12 -top-16 h-52 w-52" aria-hidden="true"></div>
            <div class="relative flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <span class="bk-hero-badge">ហិរញ្ញវត្ថុ</span>
                    <h1 class="font-display mt-3 text-2xl font-bold sm:text-4xl">វិក្កយបត្រថ្លៃសិក្សា</h1>
                    <p class="mt-1 text-sm text-white/70">Tuition Invoices</p>
                </div>
                <a href="{{ route('tuition.pos') }}" class="bk-btn bk-btn-gold">+ គិតប្រាក់ថ្មី (Cashier)</a>
            </div>
        </header>

        <section class="bk-card">
            <div class="bk-card-head flex-wrap p-4 sm:px-5">
                    <span class="bk-tile"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8L3 5z"/></svg></span>
                    <h2 class="font-display min-w-0 flex-1 text-lg font-bold text-[#3b0a12]">ស្វែងរក និងច្រោះ</h2>
                </div>
            <form id="invoice-filter" method="GET" action="{{ route('tuition.invoices.index') }}" class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-3 sm:p-5">
                <label class="bk-label min-w-0 sm:col-span-2">ស្វែងរក
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="ស្វែងរកលេខវិក្កយបត្រ ឬនិស្សិត" class="bk-input">
                </label>
                <label class="bk-label min-w-0">ស្ថានភាព
                    <select name="status" class="bk-input">
                        <option value="">ទាំងអស់</option>
                        <option value="pending" @selected($status === 'pending')>មិនទាន់បង់ / Pending</option>
                        <option value="paid" @selected($status === 'paid')>បានបង់ / Paid</option>
                        <option value="cancelled" @selected($status === 'cancelled')>បោះបង់ / Cancelled</option>
                    </select>
                </label>
                <div class="flex gap-3 border-t border-[#f3e8ea] pt-4 sm:col-span-3 sm:justify-end">
                    <a href="{{ route('tuition.invoices.index') }}" class="bk-btn bk-btn-outline flex-1 sm:flex-none">សម្អាត</a>
                    <button type="submit" class="bk-btn bk-btn-gold flex-1 sm:flex-none">ច្រោះ</button>
                </div>
            </form>
        </section>

        <section class="bk-card">
            <div class="overflow-x-auto">
                <table class="bk-table">
                    <thead>
                        <tr>
                            <th>លេខវិក្កយបត្រ</th>
                            <th>និស្សិត</th>
                            <th>មុខទំនិញ</th>
                            <th class="!text-right">សរុប</th>
                            <th class="!text-right">បញ្ចុះតម្លៃ</th>
                            <th class="!text-right">ត្រូវបង់</th>
                            <th>វិធី</th>
                            <th>ស្ថានភាព</th>
                            <th>កាលបរិច្ឆេទ</th>
                            <th class="!text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f3e8ea]">
                        @forelse ($invoices as $invoice)
                            @php
                                $currency = strtoupper($invoice->currency_code ?: 'USD');
                                $payment = $invoice->payments->first();
                                $statusName = $invoice->status?->status_name ?? '—';
                                $isPaid = $invoice->paid_at !== null || strtolower($statusName) === 'paid';
                                $isCancelled = strtolower($statusName) === 'cancelled';
                                $decimals = $currency === 'KHR' ? 0 : 2;
                                $badge = $isPaid ? 'bk-pill-Passed' : ($isCancelled ? 'bk-pill-Failed' : 'bk-pill-Enrolled');
                            @endphp
                            <tr>
                                <td><span class="bk-code">{{ $invoice->invoice_number }}</span></td>
                                <td>
                                    <div>
                                        <div class="font-semibold text-[#3b0a12]">{{ $invoice->student?->s_name_kh ?: $invoice->student?->s_name_en ?: '—' }}</div>
                                        <div class="text-xs text-[#3b0a12]/60">{{ $invoice->student?->student_code }}</div>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        @forelse ($invoice->items as $item)
                                            <div class="text-xs text-[#3b0a12]/70">{{ $item->description }}</div>
                                        @empty
                                            <span class="text-xs text-[#3b0a12]/40">—</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="whitespace-nowrap text-right tabular-nums">{{ number_format((float) $invoice->total_amount, $decimals) }} {{ $currency }}</td>
                                <td class="whitespace-nowrap text-right tabular-nums">{{ number_format((float) $invoice->discount_amount, $decimals) }}</td>
                                <td class="whitespace-nowrap text-right font-bold tabular-nums text-[#5a0f1b]">{{ number_format((float) $invoice->net_amount, $decimals) }} {{ $currency }}</td>
                                <td class="text-xs">{{ strtoupper((string) $invoice->payment_method) ?: '—' }}</td>
                                <td>
                                    <span class="bk-pill {{ $badge }}">{{ $statusLabels[strtolower($statusName)] ?? $statusName }}</span>
                                </td>
                                <td class="whitespace-nowrap text-xs tabular-nums">{{ $invoice->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('tuition.invoices.print', ['invoice' => $invoice->invoice_id]) }}" target="_blank" rel="noopener" class="bk-icon bk-icon-edit" title="បោះពុម្ពវិក្កយបត្រ" aria-label="បោះពុម្ពវិក្កយបត្រ"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"/></svg></a>
                                        <a href="{{ route('tuition.invoices.pdf', ['invoice' => $invoice->invoice_id]) }}" class="bk-icon bg-[#fbe9ec] text-[#7a1424] hover:bg-[#7a1424] hover:text-white" title="PDF វិក្កយបត្រ" aria-label="PDF វិក្កយបត្រ"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-5-5m5 5l5-5M4 21h16"/></svg></a>
                                        @if ($payment)
                                            <a href="{{ route('tuition.receipt.print', ['payment' => $payment->payment_id, 'format' => 'a5']) }}" target="_blank" rel="noopener" class="bk-icon bk-icon-edit" title="បង្កាន់ដៃ" aria-label="បង្កាន់ដៃ"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"/></svg></a>
                                            <a href="{{ route('tuition.receipt.pdf', ['payment' => $payment->payment_id]) }}" class="bk-icon bg-[#fbe9ec] text-[#7a1424] hover:bg-[#7a1424] hover:text-white" title="PDF" aria-label="PDF"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-5-5m5 5l5-5M4 21h16"/></svg></a>
                                        @elseif (! $isCancelled)
                                            <button type="button" class="cancel-invoice-btn bk-icon bk-icon-delete disabled:opacity-50" title="បោះបង់" aria-label="បោះបង់"
                                                    data-url="{{ route('tuition.invoices.cancel', ['invoice' => $invoice->invoice_id]) }}"
                                                    data-number="{{ $invoice->invoice_number }}"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg></button>
                                        @else
                                            <span class="text-xs text-[#3b0a12]/40">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-12 text-center text-[#3b0a12]/60">
                                    {{ $hasFilter ? 'រកមិនឃើញវិក្កយបត្រតាមលក្ខខណ្ឌនេះទេ។' : 'មិនទាន់មានវិក្កយបត្រទេ។' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @php
                // Keep the filters in every page link
                $invoices->appends(request()->except('page'));
                $current = $invoices->currentPage();
                $last = $invoices->lastPage();
                $pages = collect([1, $current - 1, $current, $current + 1, $last])
                    ->filter(fn ($page) => $page >= 1 && $page <= $last)
                    ->unique()->sort()->values();
                $sizes = collect([10, 20, 50, 100, $invoices->perPage()])->unique()->sort()->values();
                $previousShown = 0;
            @endphp
            <div class="bk-pager">
                <label class="bk-size">បង្ហាញ
                    <select name="per_page" form="invoice-filter" class="bk-input" onchange="this.form.requestSubmit()">
                        @foreach ($sizes as $size)
                            <option value="{{ $size }}" @selected($invoices->perPage() == $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </label>

                <p>បង្ហាញ {{ $invoices->firstItem() ?? 0 }}–{{ $invoices->lastItem() ?? 0 }} នៃ {{ $invoices->total() }}</p>

                <nav class="bk-pages" aria-label="ទំព័រ">
                    @if ($invoices->onFirstPage())
                        <span class="bk-page-btn" aria-disabled="true">‹</span>
                    @else
                        <a class="bk-page-btn" href="{{ $invoices->previousPageUrl() }}" aria-label="ទំព័រមុន">‹</a>
                    @endif

                    @foreach ($pages as $page)
                        @if ($page - $previousShown > 1)
                            <span>…</span>
                        @endif
                        @if ($page === $current)
                            <span class="bk-page-btn" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="bk-page-btn" href="{{ $invoices->url($page) }}">{{ $page }}</a>
                        @endif
                        @php
                            $previousShown = $page;
                        @endphp
                    @endforeach

                    @if ($invoices->hasMorePages())
                        <a class="bk-page-btn" href="{{ $invoices->nextPageUrl() }}" aria-label="ទំព័របន្ទាប់">›</a>
                    @else
                        <span class="bk-page-btn" aria-disabled="true">›</span>
                    @endif
                </nav>
            </div>
        </section>
    </div>
</div>

<script>
(function () {
    const csrfToken = @json(csrf_token());
    const flashSuccess = @json(session('success'));
    const flashError = @json(session('error') ?: $errors->first());

    function withSwal(callback) {
        if (window.Swal) return callback();
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js';
        script.onload = callback;
        script.onerror = callback;
        document.head.appendChild(script);
    }

    function notify(icon, title, text) {
        if (!window.Swal) {
            alert(title + (text ? '\n' + text : ''));
            return;
        }
        Swal.fire({ icon: icon, title: title, text: text, confirmButtonText: 'យល់ព្រម', confirmButtonColor: '#7a1424' });
    }

    async function confirmCancel(number) {
        const title = 'បោះបង់វិក្កយបត្រ?';
        if (!window.Swal) return confirm(title + '\n' + number);
        const result = await Swal.fire({
            icon: 'warning',
            title: title,
            text: number,
            showCancelButton: true,
            confirmButtonText: 'បាទ/ចាស បោះបង់',
            cancelButtonText: 'ទេ',
            confirmButtonColor: '#9a1b2f',
            reverseButtons: true
        });
        return result.isConfirmed;
    }

    document.querySelectorAll('.cancel-invoice-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            withSwal(async function () {
                if (btn.disabled || !(await confirmCancel(btn.dataset.number))) return;
                btn.disabled = true;
                try {
                    const res = await fetch(btn.dataset.url, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: JSON.stringify({ reason: 'Cancelled from invoice list' })
                    });
                    if (!res.ok) {
                        const data = await res.json().catch(function () { return {}; });
                        throw new Error(data.message || 'HTTP ' + res.status);
                    }
                    window.location.reload();
                } catch (err) {
                    btn.disabled = false;
                    notify('error', 'មិនអាចបោះបង់បានទេ', err.message);
                }
            });
        });
    });

    if (flashSuccess || flashError) {
        withSwal(function () {
            if (flashError) notify('error', 'មានបញ្ហា', flashError);
            else notify('success', 'ជោគជ័យ', flashSuccess);
        });
    }
})();
</script>
@endsection