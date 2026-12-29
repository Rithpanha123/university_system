@extends('layouts.app')

@section('title', 'របាយការណ៍ហិរញ្ញវត្ថុ · Tuition Reports')

@section('content')
@php
    $paymentsCount = $report['payments']->count();
    $fmt = fn ($n, $currency) => number_format((float) $n, $currency === 'KHR' ? 0 : 2);
    $className = fn ($c) => trim(($c->class_code ?? '') . ' ' . ($c->class_name ?? ''));

    // ទិន្នន័យក្រាប (បំបែកតាមរូបិយប័ណ្ណ មិនបូកចូលគ្នាទេ)
    $series = function ($groups) {
        $out = [];
        foreach ($groups as $period => $methods) {
            foreach ($methods as $currencies) {
                foreach ($currencies as $currency => $data) {
                    $out[$currency][$period] = ($out[$currency][$period] ?? 0) + (float) $data['total'];
                }
            }
        }
        foreach ($out as &$values) {
            ksort($values);
        }
        unset($values);
        ksort($out);

        return $out;
    };

    $charts = [
        ['title' => 'ចំណូលប្រចាំថ្ងៃ', 'sub' => 'Daily income', 'icon' => 'fa-calendar-day', 'accent' => '#7a1424', 'bg' => '#fbe9ec', 'data' => $series($report['daily'])],
        ['title' => 'ចំណូលប្រចាំខែ', 'sub' => 'Monthly income', 'icon' => 'fa-calendar-week', 'accent' => '#d9a521', 'bg' => '#fdf6e0', 'data' => $series($report['monthly'])],
        ['title' => 'ចំណូលប្រចាំឆ្នាំ', 'sub' => 'Yearly income (all time)', 'icon' => 'fa-calendar', 'accent' => '#0f9d8f', 'bg' => '#e3f6f3', 'data' => $series($yearly)],
    ];

    $methodShare = [];
    foreach ($report['by_method'] as $method => $currencies) {
        foreach ($currencies as $currency => $data) {
            $methodShare[$currency][$method] = (float) $data['total'];
        }
    }
    ksort($methodShare);

    $studentTotal = $paid->count() + $unpaid->count();
    $paidPercent = $studentTotal ? round($paid->count() / $studentTotal * 100) : 0;

    $periodTables = [
        ['id' => 'daily', 'title' => '១. របាយការណ៍ប្រចាំថ្ងៃ', 'sub' => 'Daily report', 'head' => 'កាលបរិច្ឆេទ', 'data' => $report['daily']],
        ['id' => 'monthly', 'title' => '២. របាយការណ៍ប្រចាំខែ', 'sub' => 'Monthly report', 'head' => 'ខែ', 'data' => $report['monthly']],
        ['id' => 'yearly', 'title' => '៣. របាយការណ៍ប្រចាំឆ្នាំ (គ្រប់ឆ្នាំ)', 'sub' => 'Yearly report', 'head' => 'ឆ្នាំ', 'data' => $yearly],
    ];

    $dateInput = 'bk-input';
    $card = 'd-card reveal';

    /* ---------- KPI ---------- */
    $kpis = [];
    foreach ($report['totals'] as $currency => $total) {
        $kpis[] = [
            'label' => 'ប្រាក់ចំណូល ' . $currency,
            'en' => 'Income ' . $currency,
            'value' => $fmt($total, $currency),
            'count' => null,
            'icon' => $currency === 'KHR' ? 'fa-coins' : 'fa-dollar-sign',
            'accent' => $currency === 'KHR' ? '#0f9d8f' : '#7a1424',
            'bg' => $currency === 'KHR' ? '#e3f6f3' : '#fbe9ec',
            'meta' => $from->format('d/m/Y') . ' – ' . $to->format('d/m/Y'),
        ];
    }
    $kpis[] = ['label' => 'ប្រតិបត្តិការបង់ប្រាក់', 'en' => 'Payments', 'value' => number_format($paymentsCount), 'count' => $paymentsCount, 'icon' => 'fa-receipt', 'accent' => '#6366f1', 'bg' => '#eef0ff', 'meta' => 'ក្នុងរយៈពេលដែលបានជ្រើសរើស'];
    $kpis[] = ['label' => 'សិស្សបានបង់ប្រាក់', 'en' => 'Paid students', 'value' => number_format($paid->count()), 'count' => $paid->count(), 'icon' => 'fa-circle-check', 'accent' => '#0f9d8f', 'bg' => '#e3f6f3', 'meta' => 'បានបង់ក្នុងរយៈពេលនេះ'];
    $kpis[] = ['label' => 'សិស្សមិនទាន់បង់ប្រាក់', 'en' => 'Unpaid students', 'value' => number_format($unpaid->count()), 'count' => $unpaid->count(), 'icon' => 'fa-circle-exclamation', 'accent' => '#f43f5e', 'bg' => '#fdecef', 'meta' => 'សមតុល្យបច្ចុប្បន្ន'];
    $kpis[] = ['label' => 'អត្រាសិស្សបានបង់', 'en' => 'Payment rate', 'value' => $paidPercent . '%', 'count' => null, 'icon' => 'fa-chart-pie', 'accent' => '#d9a521', 'bg' => '#fdf6e0', 'meta' => $paid->count() . ' / ' . $studentTotal . ' នាក់'];

    /* ---------- ក្រាប: គណនាតម្លៃអ័ក្សឱ្យស្អាត ---------- */
    $niceMax = function (float $value): float {
        if ($value <= 0) {
            return 1.0;
        }
        $magnitude = 10 ** floor(log10($value));
        $normalized = $value / $magnitude;
        $step = $normalized <= 1 ? 1 : ($normalized <= 2 ? 2 : ($normalized <= 5 ? 5 : 10));

        return (float) ($step * $magnitude);
    };

    $tickLabel = function ($label): string {
        $label = (string) $label;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $label)) {
            return substr($label, 8, 2) . '/' . substr($label, 5, 2);
        }
        if (preg_match('/^\d{4}-\d{2}$/', $label)) {
            return substr($label, 5, 2) . '/' . substr($label, 2, 2);
        }

        return $label;
    };

    $khDays = ['អាទិត្យ', 'ច័ន្ទ', 'អង្គារ', 'ពុធ', 'ព្រហស្បតិ៍', 'សុក្រ', 'សៅរ៍'];
    $khMonths = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ'];
    $palette = ['#7a1424', '#d9a521', '#0f9d8f', '#6366f1', '#0ea5e9', '#f43f5e'];
@endphp
<style>
    /* ===== រចនាប័ទ្មដូច Dashboard ===== */
    :root{
        --ink:#0f172a; --ink-soft:#334155; --muted:#64748b;
        --line:rgba(15,23,42,.07);
        --brand:#7a1424; --brand-2:#a32238; --gold:#d9a521;
        --radius:22px;
        --shadow-sm:0 1px 2px rgba(15,23,42,.05);
        --shadow-md:0 16px 32px -24px rgba(15,23,42,.45);
        --shadow-lg:0 26px 46px -26px rgba(15,23,42,.45);
    }
    .dash-shell{
        position:relative; padding:20px; border-radius:26px; color:var(--ink);
        background:
            radial-gradient(900px 420px at 6% -10%, rgba(122,20,36,.08), transparent 60%),
            radial-gradient(760px 420px at 100% 0%, rgba(217,165,33,.12), transparent 58%),
            #f6f7fb;
    }
    .dash-grid{ display:flex; flex-direction:column; gap:18px; }
    .num{ font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .rp-page [hidden]{ display:none !important; }

    /* ---------- cards ---------- */
    .d-card{
        position:relative; background:#fff; border:1px solid var(--line);
        border-radius:var(--radius); box-shadow:var(--shadow-sm), var(--shadow-md);
        transition:transform .35s cubic-bezier(.22,.8,.3,1), box-shadow .35s, border-color .35s;
    }
    .d-card:hover{ transform:translateY(-3px); box-shadow:var(--shadow-sm), var(--shadow-lg); border-color:rgba(122,20,36,.16); }
    .d-head{ display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:16px 20px; border-bottom:1px solid var(--line); }
    .d-title{ font-size:.95rem; font-weight:800; color:var(--ink); }
    .d-sub{ margin-top:3px; font-size:.72rem; color:var(--muted); }
    .d-body{ padding:18px 20px; }
    .rp-tile{
        display:flex; align-items:center; justify-content:center; width:38px; height:38px; flex:none;
        border-radius:12px; font-size:.9rem;
    }
    .view-all{
        display:inline-flex; align-items:center; gap:6px; white-space:nowrap;
        padding:6px 12px; border-radius:999px; font-size:.7rem; font-weight:700;
        color:var(--brand); background:rgba(122,20,36,.06); border:1px solid rgba(122,20,36,.12);
        transition:all .25s ease;
    }
    .view-all i{ font-size:.55rem; transition:transform .25s ease; }
    .view-all:hover{ background:var(--brand); color:#fff; border-color:var(--brand); box-shadow:0 12px 22px -14px rgba(122,20,36,.95); }
    .view-all:hover i{ transform:translateX(3px); }

    /* ---------- hero ---------- */
    .hero{
        position:relative; overflow:hidden; border-radius:26px; color:#fff; padding:24px 26px;
        background:linear-gradient(118deg,#19060e 0%,#43091d 46%,#7a1424 100%);
        box-shadow:0 28px 52px -32px rgba(67,9,29,.95);
    }
    .hero::before{
        content:''; position:absolute; inset:0; pointer-events:none;
        background:
            radial-gradient(420px 220px at 88% 8%, rgba(217,165,33,.30), transparent 62%),
            radial-gradient(360px 220px at 10% 112%, rgba(217,165,33,.16), transparent 60%),
            repeating-linear-gradient(135deg, rgba(255,255,255,.03) 0 2px, transparent 2px 16px);
    }
    .hero-ring{
        position:absolute; right:-72px; top:-96px; width:320px; height:320px;
        border-radius:50%; border:1px dashed rgba(217,165,33,.34);
        animation:dash-spin 46s linear infinite;
    }
    .hero-ring::after{ content:''; position:absolute; inset:42px; border-radius:50%; border:1px solid rgba(217,165,33,.2); }
    @keyframes dash-spin{ to{ transform:rotate(360deg); } }
    .hero-chip{
        display:inline-flex; align-items:center; gap:8px; padding:6px 12px; border-radius:999px;
        font-size:.7rem; font-weight:700; letter-spacing:.03em; color:#f6d98a;
        background:rgba(255,255,255,.09); border:1px solid rgba(217,165,33,.36); backdrop-filter:blur(8px);
    }
    .hero-dot{ width:7px; height:7px; border-radius:50%; background:var(--gold); animation:dot-pulse 1.9s ease-out infinite; }
    @keyframes dot-pulse{ 70%{ box-shadow:0 0 0 9px rgba(217,165,33,0); } 100%{ box-shadow:0 0 0 0 rgba(217,165,33,0); } }
    .hero-range{
        display:flex; align-items:center; gap:18px; padding:14px 18px; border-radius:20px;
        background:rgba(255,255,255,.10); border:1px solid rgba(255,255,255,.18); backdrop-filter:blur(12px);
    }
    .hero-range .rp-cap{ display:block; font-size:9.5px; font-weight:700; text-transform:uppercase; letter-spacing:.2em; color:rgba(255,255,255,.65); }
    .hero-range b{ display:block; margin-top:2px; font-size:1.1rem; font-weight:800; letter-spacing:-.02em; white-space:nowrap; }
    .hero-range .rp-arrow{ color:#f6d98a; font-size:.75rem; }
    .btn-gold{ background:linear-gradient(135deg,#f7d582,#d9a521); color:#3b0a12; font-weight:700; transition:transform .25s ease, box-shadow .25s ease; }
    .btn-gold:hover{ transform:translateY(-2px); box-shadow:0 16px 28px -14px rgba(217,165,33,.95); }
    .btn-ghost{ background:rgba(255,255,255,.10); color:#fff; border:1px solid rgba(255,255,255,.22); font-weight:600; transition:all .25s ease; }
    .btn-ghost:hover{ background:rgba(255,255,255,.2); transform:translateY(-2px); }

    /* ---------- KPI ---------- */
    .kpi-card{
        position:relative; overflow:hidden; padding:18px; border-radius:20px; background:#fff;
        border:1px solid var(--line); box-shadow:var(--shadow-sm), var(--shadow-md);
        transition:transform .35s cubic-bezier(.22,.8,.3,1), box-shadow .35s;
    }
    .kpi-card::before{
        content:''; position:absolute; left:0; right:0; top:0; height:3px;
        background:linear-gradient(90deg, var(--accent), transparent);
    }
    .kpi-card:hover{ transform:translateY(-4px); box-shadow:var(--shadow-sm), var(--shadow-lg); }
    .kpi-icon{ width:42px; height:42px; flex:none; border-radius:13px; display:flex; align-items:center; justify-content:center; font-size:.95rem; }
    .kpi-value{ font-size:1.7rem; font-weight:800; line-height:1.15; overflow-wrap:anywhere; }

    /* ---------- charts ---------- */
    .chart-wrap{ position:relative; }
    .grid-line{ stroke:#eef1f6; stroke-width:1; }
    .grid-line.dashed{ stroke-dasharray:3 6; }
    .axis-label{ font-size:11.5px; fill:#94a3b8; font-family:'Inter',system-ui,sans-serif; }
    .bar-rect{ transform-box:fill-box; transform-origin:bottom center; cursor:pointer; }
    .rp-anim .bar-rect{ transform:scaleY(0); transition:transform .95s cubic-bezier(.22,.8,.3,1); }
    .rp-anim .is-ready .bar-rect{ transform:scaleY(1); }
    .bar-rect:hover{ filter:drop-shadow(0 6px 12px rgba(15,23,42,.22)); }
    .donut-seg{ cursor:pointer; }
    .rp-anim .donut-seg{ transition:stroke-dasharray 1.2s cubic-bezier(.22,.8,.3,1) .15s; }
    .donut-seg:hover{ filter:drop-shadow(0 4px 10px rgba(15,23,42,.25)); }
    .meter{ height:9px; border-radius:999px; background:#f1f5f9; overflow:hidden; }
    .meter-fill{ display:block; height:100%; width:0; border-radius:999px; }
    .rp-anim .meter-fill{ transition:width 1s cubic-bezier(.22,.8,.3,1); }
    .dash-tip{
        position:absolute; z-index:40; pointer-events:none; padding:7px 11px; border-radius:10px;
        font-size:11px; font-weight:600; color:#fff; background:rgba(15,23,42,.94);
        box-shadow:0 14px 28px -12px rgba(15,23,42,.65); white-space:nowrap;
        transform:translate(-50%,-115%); opacity:0; transition:opacity .16s ease, transform .16s ease;
    }
    .dash-tip.show{ opacity:1; transform:translate(-50%,-130%); }

    /* ---------- reveal ---------- */
    .rp-anim .reveal{ opacity:0; transform:translateY(var(--reveal-y,14px)); transition:opacity .6s ease, transform .65s cubic-bezier(.22,.8,.3,1); }
    .rp-anim .reveal.in{ opacity:1; --reveal-y:0px; }

    /* ---------- tables ---------- */
    .bk-table{ width:100%; min-width:56rem; border-collapse:collapse; text-align:left; font-size:.85rem; }
    .bk-table thead th{
        border-bottom:2px solid var(--gold); background:#fbf7f8; color:#5a0f1b;
        padding:.75rem 1rem; white-space:nowrap; font-size:.72rem;
        text-transform:uppercase; letter-spacing:.05em; font-weight:800;
    }
    .bk-table tbody td{ border-bottom:1px solid #f1f5f9; padding:.7rem 1rem; color:#334155; }
    .bk-table tbody tr{ transition:background .2s ease; }
    .bk-table tbody tr:hover{ background:#fbfcfe; }
    .bk-code{
        display:inline-block; border-radius:.45rem; background:#fbe9ec; color:#7a1424;
        padding:.12rem .5rem; font-family:ui-monospace,monospace; font-size:.72rem;
        font-weight:800; white-space:nowrap;
    }
    .bk-pill{
        display:inline-block; border:1px solid; border-radius:9999px;
        padding:.2rem .6rem; font-size:.68rem; font-weight:700; white-space:nowrap;
    }
    .bk-pill-Enrolled{ border-color:var(--gold); background:#fdf6e0; color:#7c5a0a; }

    /* ---------- controls (ប្រើដោយ JS តារាង) ---------- */
    .bk-input{
        display:block; width:100%; min-height:2.6rem; margin-top:.35rem;
        border:1px solid #e2e8f0; border-radius:.85rem; background:#f8fafc;
        padding:.45rem .85rem; font-size:.82rem; font-weight:400; color:#1e293b; outline:none;
    }
    .bk-input:focus{ border-color:var(--brand); background:#fff; box-shadow:0 0 0 4px rgba(154,27,47,.12); }
    select.bk-input{
        -webkit-appearance:none; appearance:none; border:1px solid #e3c4ca; color:#7a1424;
        font-weight:700; padding-right:2.5rem;
        background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%237a1424' stroke-width='2'%3E%3Cpath d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
        background-repeat:no-repeat; background-position:right .8rem center; background-size:1.1rem;
    }
    .bk-label{ display:block; font-size:.78rem; font-weight:700; color:#3b0a12; }
    .bk-btn{
        display:inline-flex; align-items:center; justify-content:center; gap:.4rem;
        min-height:2.6rem; border:1px solid transparent; border-radius:.85rem;
        padding:.5rem 1.15rem; font-size:.82rem; font-weight:700; cursor:pointer;
        transition:transform .2s ease, box-shadow .2s ease, background .2s ease;
    }
    .bk-btn-gold{
        background:linear-gradient(135deg,#f7d582,#d9a521); color:#3b0a12;
        box-shadow:0 10px 20px -14px rgba(217,165,33,.95);
    }
    .bk-btn-gold:not(:disabled):hover{ transform:translateY(-2px); }
    .bk-btn-outline{ border-color:#e3c4ca; background:#fff; color:#7a1424; }
    .bk-btn-outline:hover{ background:#fbe9ec; }
    .bk-btn:focus-visible,.bk-dd-toggle:focus-visible,.bk-dd-go:focus-visible,.bk-dd-option:focus-visible,.bk-page-btn:focus-visible{
        outline:3px solid rgba(154,27,47,.45); outline-offset:2px;
    }
    .bk-dd{ position:relative; }
    .bk-dd-toggle{
        display:flex; align-items:center; justify-content:space-between; gap:.5rem; width:100%;
        min-height:2.6rem; border:1px solid #e3c4ca; border-radius:.85rem; background:#fff;
        color:#7a1424; padding:.45rem .85rem; font-size:.82rem; font-weight:700; text-align:left; cursor:pointer;
    }
    .bk-dd-toggle span:first-child{ min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .bk-dd-menu{
        position:absolute; top:calc(100% + .35rem); left:0; right:0; z-index:30;
        border:1px solid var(--line); border-top:4px solid var(--gold); border-radius:.9rem;
        background:#fff; box-shadow:0 12px 28px rgba(59,10,18,.18); padding:.6rem;
    }
    .bk-dd-search{ display:flex; gap:.35rem; }
    .bk-dd-go{ flex:none; border:0; border-radius:.75rem; background:var(--brand); color:#fff; padding:0 .8rem; font-size:.78rem; font-weight:700; cursor:pointer; }
    .bk-dd-go:hover{ background:#5a0f1b; }
    .bk-dd-option{
        display:block; width:100%; min-height:2.35rem; border:0; border-radius:.6rem; background:transparent;
        color:#1e293b; padding:.45rem .7rem; font-size:.82rem; text-align:left; cursor:pointer;
    }
    .bk-dd-option:hover{ background:#fdf4f5; }
    .bk-dd-note{ padding:.3rem .7rem 0; font-size:.72rem; color:#64748b; }
    .bk-pager{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem; padding:.9rem .2rem .1rem; font-size:.8rem; color:#475569; }
    .bk-size{ display:inline-flex; align-items:center; gap:.5rem; font-weight:600; color:#3b0a12; }
    .bk-size select.bk-input{ width:auto; min-height:2.35rem; margin-top:0; font-weight:700; }
    .bk-pages{ display:flex; flex-wrap:wrap; align-items:center; gap:.25rem; }
    .bk-page-btn{
        display:inline-flex; align-items:center; justify-content:center; min-width:2.35rem; height:2.35rem;
        border:1px solid var(--line); border-radius:.75rem; background:#fff; color:#7a1424;
        padding:0 .55rem; font-weight:700; font-size:.8rem;
    }
    a.bk-page-btn:hover,.bk-page-btn:hover{ background:#fbe9ec; }
    .bk-page-btn[aria-current="page"]{ border-color:var(--gold); background:linear-gradient(135deg,#f7d582,#d9a521); color:#3b0a12; }
    .bk-page-btn:disabled{ opacity:.4; cursor:default; }
    .rp-toolbar{ align-items:flex-end; }

    /* ---------- print / motion ---------- */
    @media print{
        .rp-noprint{ display:none !important; }
        .dash-shell{ padding:0; background:#fff; }
        .d-card,.kpi-card{ box-shadow:none; }
        .rp-anim .reveal{ opacity:1 !important; transform:none !important; }
    }
    @media (prefers-reduced-motion: reduce){
        .rp-anim .reveal{ opacity:1; transform:none; }
        .rp-anim .bar-rect{ transform:scaleY(1) !important; transition:none !important; }
        .rp-anim .donut-seg,.rp-anim .meter-fill{ transition:none !important; }
        .hero-ring,.hero-dot{ animation:none !important; }
    }
</style>

<div class="rp-page dash-shell">
    <div class="dash-grid">

        {{-- ============ HERO ============ --}}
        <section class="hero reveal">
            <div class="hero-ring" aria-hidden="true"></div>
            <div class="relative z-10 grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                <div class="min-w-0">
                    <span class="hero-chip">
                        <span class="hero-dot"></span>
                        របាយការណ៍ហិរញ្ញវត្ថុ · Tuition Reports
                    </span>
                    <h1 class="mt-4 text-[1.6rem] font-extrabold leading-tight tracking-tight sm:text-[2.05rem]">
                        របាយការណ៍ថ្លៃសិក្សា
                    </h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-rose-100/85">
                        ចំណូល · ប្រតិបត្តិការ · បញ្ជីសិស្សបង់ប្រាក់ — ក្រាប និងតារាងនៅកន្លែងតែមួយ។
                        <span class="block text-[11px] uppercase tracking-[.14em] text-rose-100/60">Tuition income · daily / monthly / yearly · paid &amp; unpaid students</span>
                    </p>

                    <div class="rp-noprint mt-5 flex flex-wrap items-center gap-2.5">
                        <a href="{{ route('tuition.reports.export', ['type' => 'income', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                           class="rp-export btn-gold inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm">
                            <i class="fas fa-file-excel text-[12px]"></i> Excel — ប្រាក់ចំណូល
                        </a>
                        <a href="{{ route('tuition.reports.export', ['type' => 'paid', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                           class="rp-export btn-ghost inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm">
                            <i class="fas fa-file-excel text-[12px]"></i> Excel — សិស្សបង់លុយ
                        </a>
                        <a href="{{ route('tuition.reports.export', ['type' => 'unpaid']) }}"
                           class="rp-export btn-ghost inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm">
                            <i class="fas fa-file-excel text-[12px]"></i> Excel — មិនទាន់បង់
                        </a>
                        <a href="{{ route('tuition.report-excel.index', ['period' => 'range', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                           class="rp-export btn-gold inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm"
                           title="Excel តាម Design (Admin កែ design) — ថ្ងៃ / ខែ / ឆ្នាំ / ចន្លោះថ្ងៃ">
                            <i class="fas fa-file-excel text-[12px]"></i> Excel តាម Design
                        </a>
                        <button type="button" onclick="window.print()"
                                class="btn-ghost inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm">
                            <i class="fas fa-print text-[12px]"></i> បោះពុម្ព
                        </button>
                    </div>
                </div>

                <div class="hero-range">
                    <div>
                        <span class="rp-cap">ចាប់ពី · From</span>
                        <b class="num">{{ $from->format('d/m/Y') }}</b>
                    </div>
                    <i class="fas fa-arrow-right rp-arrow" aria-hidden="true"></i>
                    <div>
                        <span class="rp-cap">ដល់ · To</span>
                        <b class="num">{{ $to->format('d/m/Y') }}</b>
                    </div>
                </div>
            </div>
        </section>

        {{-- ============ KPI ============ --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($kpis as $kpi)
                <div class="kpi-card reveal" style="--accent: {{ $kpi['accent'] }}; transition-delay: {{ $loop->index * 60 }}ms">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-semibold text-slate-600">{{ $kpi['label'] }}</p>
                            <p class="truncate text-[10.5px] uppercase tracking-[.14em] text-slate-400">{{ $kpi['en'] }}</p>
                        </div>
                        <span class="kpi-icon" style="background: {{ $kpi['bg'] }}; color: {{ $kpi['accent'] }}">
                            <i class="fas {{ $kpi['icon'] }}"></i>
                        </span>
                    </div>

                    @if ($kpi['count'] !== null)
                        <p class="num kpi-value mt-4 text-slate-900" data-count="{{ $kpi['count'] }}">0</p>
                    @else
                        <p class="num kpi-value mt-4 text-slate-900">{{ $kpi['value'] }}</p>
                    @endif

                    <div class="mt-3 flex items-center gap-2">
                        <span class="h-1.5 w-1.5 rounded-full" style="background: {{ $kpi['accent'] }}"></span>
                        <span class="truncate text-[11.5px] text-slate-500">{{ $kpi['meta'] }}</span>
                    </div>
                </div>
            @endforeach
        </section>

        {{-- ============ PERIOD FILTER ============ --}}
        <section class="d-card rp-noprint reveal">
            <div class="d-head flex-wrap items-center">
                <div class="flex items-center gap-3">
                    <span class="rp-tile" style="background:#fdf6e0; color:#a97c0f"><i class="fas fa-calendar-days"></i></span>
                    <div>
                        <h2 class="d-title">ជ្រើសរើសរយៈពេល</h2>
                        <p class="d-sub">Date range · ចុចផ្លូវកាត់ ឬជ្រើសថ្ងៃផ្ទាល់</p>
                    </div>
                </div>
            </div>

            <div class="d-body space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($shortcuts as $key => $shortcut)
                        @php
                            $isActive = $from->toDateString() === $shortcut[0]->toDateString()
                                && $to->toDateString() === $shortcut[1]->toDateString();
                        @endphp
                        <a href="{{ route('tuition.reports', ['from' => $shortcut[0]->toDateString(), 'to' => $shortcut[1]->toDateString()]) }}"
                           class="inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-[13px] font-bold transition {{ $isActive ? 'text-white shadow-md' : 'bg-[#fdf4f5] text-[#7a1424] hover:bg-[#fbe9ec]' }}"
                           @if ($isActive) style="background:linear-gradient(135deg,#7a1424,#3b0a12)" @endif>
                            <i class="fas fa-clock text-[10px]"></i> {{ $shortcut[2] }}
                        </a>
                    @endforeach
                </div>

                <form id="rp-period" method="GET" action="{{ route('tuition.reports') }}" class="grid gap-3 sm:flex sm:items-end">
                    <label class="bk-label">
                        ពីថ្ងៃ
                        <input type="date" name="from" value="{{ $from->toDateString() }}" class="{{ $dateInput }}">
                    </label>
                    <label class="bk-label">
                        ដល់ថ្ងៃ
                        <input type="date" name="to" value="{{ $to->toDateString() }}" class="{{ $dateInput }}">
                    </label>
                    <button type="submit" class="bk-btn bk-btn-gold">
                        <i class="fas fa-magnifying-glass text-[12px]"></i> បង្ហាញ
                    </button>
                </form>
            </div>
        </section>

        {{-- ============ INCOME CHARTS ============ --}}
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            @foreach ($charts as $chart)
                <section class="d-card reveal" data-chart style="transition-delay: {{ $loop->index * 70 }}ms">
                    <div class="d-head">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="rp-tile" style="background: {{ $chart['bg'] }}; color: {{ $chart['accent'] }}">
                                <i class="fas {{ $chart['icon'] }}"></i>
                            </span>
                            <div class="min-w-0">
                                <h2 class="d-title truncate">{{ $chart['title'] }}</h2>
                                <p class="d-sub truncate">{{ $chart['sub'] }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="d-body">
                        @forelse ($chart['data'] as $currency => $values)
                            @php
                                $chartW = 640; $chartH = 250;
                                $padL = 56; $padR = 14; $padT = 22; $padB = 44;
                                $plotW = $chartW - $padL - $padR;
                                $plotH = $chartH - $padT - $padB;
                                // keys are dates (2026-12-27) / months (2026-12) / years
                                $labelList = array_keys($values);
                                $valueList = array_values($values);
                                $count = max(1, count($valueList));
                                $groupW = $plotW / $count;
                                $rectW = min(40, $groupW * 0.66);
                                $axisMax = $niceMax((float) max($valueList));
                                $gridSteps = 4;
                                $labelStep = (int) max(1, ceil($count / 9));
                            @endphp

                            <p class="mt-1 flex items-center gap-2 text-[11px] font-bold uppercase tracking-wide text-[#a97c0f]">
                                <span class="h-2 w-2 rounded-full" style="background: {{ $chart['accent'] }}"></span>
                                {{ $currency }}
                            </p>

                            <div class="chart-wrap mt-2 overflow-x-auto pb-1">
                                <div class="relative min-w-[440px]">
                                    <svg class="h-auto w-full" viewBox="0 0 {{ $chartW }} {{ $chartH }}"
                                         preserveAspectRatio="xMidYMid meet" role="img"
                                         aria-label="{{ $chart['title'] }} {{ $currency }}">
                                        <title>{{ $chart['title'] }} ({{ $currency }})</title>
                                        @for ($g = 0; $g <= $gridSteps; $g++)
                                            @php
                                                $gy = $padT + ($plotH / $gridSteps) * $g;
                                                $gValue = $axisMax * ($gridSteps - $g) / $gridSteps;
                                            @endphp
                                            <line class="grid-line {{ $g < $gridSteps ? 'dashed' : '' }}"
                                                  x1="{{ $padL }}" y1="{{ round($gy, 1) }}"
                                                  x2="{{ $padL + $plotW }}" y2="{{ round($gy, 1) }}"/>
                                            <text class="axis-label" x="{{ $padL - 8 }}" y="{{ round($gy, 1) + 3.5 }}"
                                                  text-anchor="end">{{ $fmt($gValue, $currency) }}</text>
                                        @endfor

                                        @foreach ($valueList as $i => $value)
                                            @php
                                                $barH = $axisMax > 0 ? ((float) $value / $axisMax) * $plotH : 0;
                                                $barX = $padL + $groupW * $i + (($groupW - $rectW) / 2);
                                                $barY = $padT + $plotH - $barH;
                                                $color = $palette[$i % count($palette)];
                                                $tick = $tickLabel($labelList[$i] ?? $i);
                                            @endphp
                                            <rect class="bar-rect" x="{{ round($barX, 1) }}" y="{{ round($barY, 1) }}"
                                                  width="{{ round($rectW, 1) }}" height="{{ round(max(2, $barH), 1) }}" rx="6"
                                                  fill="{{ $color }}" style="transition-delay: {{ $i * 60 }}ms"
                                                  data-tip="{{ $tick }} · {{ $fmt($value, $currency) }} {{ $currency }}">
                                                <title>{{ $tick }}: {{ $fmt($value, $currency) }} {{ $currency }}</title>
                                            </rect>

                                            @if ($i % $labelStep === 0)
                                                <text class="axis-label" x="{{ round($barX + $rectW / 2, 1) }}"
                                                      y="{{ $chartH - 16 }}" text-anchor="middle">{{ $tick }}</text>
                                            @endif
                                        @endforeach

                                        <line x1="{{ $padL }}" y1="{{ $padT + $plotH }}"
                                              x2="{{ $padL + $plotW }}" y2="{{ $padT + $plotH }}"
                                              stroke="#e2e8f0" stroke-width="1"/>
                                    </svg>
                                    <div class="dash-tip" data-tip-box></div>
                                </div>
                            </div>
                        @empty
                            <p class="py-10 text-center text-sm text-slate-400">គ្មានទិន្នន័យទេ។</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>

        {{-- ============ METHOD SHARE + PAID / UNPAID ============ --}}
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">

            <section class="d-card reveal xl:col-span-2" data-chart>
                <div class="d-head">
                    <div class="flex items-center gap-3">
                        <span class="rp-tile" style="background:#eef0ff; color:#6366f1"><i class="fas fa-credit-card"></i></span>
                        <div>
                            <h2 class="d-title">ចំណែកតាមវិធីបង់ប្រាក់</h2>
                            <p class="d-sub">Income share by payment method</p>
                        </div>
                    </div>
                </div>

                <div class="d-body space-y-4">
                    @forelse ($methodShare as $currency => $methods)
                        @php $sum = array_sum($methods) ?: 1; @endphp
                        <p class="text-[11px] font-bold uppercase tracking-wide text-[#a97c0f]">{{ $currency }}</p>

                        @foreach ($methods as $method => $value)
                            @php
                                $pct = round($value / $sum * 100, 2);
                                $color = $palette[$loop->index % count($palette)];
                            @endphp
                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-3">
                                    <span class="flex min-w-0 items-center gap-2 text-[13px] font-semibold text-slate-700">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $color }}"></span>
                                        <span class="truncate">{{ $method }}</span>
                                    </span>
                                    <span class="num shrink-0 text-xs font-bold text-slate-500">
                                        {{ $fmt($value, $currency) }}
                                        <span class="text-slate-400">· {{ round($pct) }}%</span>
                                    </span>
                                </div>
                                <div class="meter">
                                    <span class="meter-fill" data-width="{{ $pct }}"
                                          style="background: linear-gradient(90deg, {{ $color }}, {{ $color }}99)"></span>
                                </div>
                            </div>
                        @endforeach
                    @empty
                        <p class="py-10 text-center text-sm text-slate-400">គ្មានទិន្នន័យទេ។</p>
                    @endforelse
                </div>
            </section>
            <section class="d-card reveal" data-chart style="transition-delay: 80ms">
                <div class="d-head">
                    <div class="flex items-center gap-3">
                        <span class="rp-tile" style="background:#e3f6f3; color:#0f9d8f"><i class="fas fa-chart-pie"></i></span>
                        <div>
                            <h2 class="d-title">បានបង់ / មិនទាន់បង់</h2>
                            <p class="d-sub">Paid vs unpaid students</p>
                        </div>
                    </div>
                </div>

                @php
                    $donutR = 54;
                    $donutC = round(2 * M_PI * $donutR, 2);
                    $paidLen = $studentTotal > 0 ? $donutC * ($paid->count() / $studentTotal) : 0;
                    $unpaidLen = $studentTotal > 0 ? $donutC * ($unpaid->count() / $studentTotal) : 0;
                    $paidDash = max(0, round($paidLen - 2, 2));
                    $unpaidDash = max(0, round($unpaidLen - 2, 2));
                @endphp

                <div class="d-body">
                    <div class="relative mx-auto h-40 w-40">
                        <svg viewBox="0 0 140 140" class="h-full w-full" role="img" aria-label="បានបង់ និងមិនទាន់បង់">
                            <circle cx="70" cy="70" r="{{ $donutR }}" fill="none" stroke="#f1f5f9" stroke-width="16"/>
                            @if ($studentTotal > 0)
                                <g transform="rotate(-90 70 70)">
                                    @if ($paid->count() > 0)
                                        <circle class="donut-seg" cx="70" cy="70" r="{{ $donutR }}" fill="none"
                                                stroke="#0f9d8f" stroke-width="16"
                                                stroke-dasharray="0 {{ $donutC }}" stroke-dashoffset="0"
                                                data-dash="{{ $paidDash }} {{ round($donutC - $paidDash, 2) }}"
                                                data-tip="បានបង់ · {{ $paid->count() }} ({{ $paidPercent }}%)">
                                            <title>បានបង់: {{ $paid->count() }}</title>
                                        </circle>
                                    @endif
                                    @if ($unpaid->count() > 0)
                                        <circle class="donut-seg" cx="70" cy="70" r="{{ $donutR }}" fill="none"
                                                stroke="#f43f5e" stroke-width="16"
                                                stroke-dasharray="0 {{ $donutC }}" stroke-dashoffset="{{ round(-$paidLen, 2) }}"
                                                data-dash="{{ $unpaidDash }} {{ round($donutC - $unpaidDash, 2) }}"
                                                data-tip="មិនទាន់បង់ · {{ $unpaid->count() }} ({{ 100 - $paidPercent }}%)">
                                            <title>មិនទាន់បង់: {{ $unpaid->count() }}</title>
                                        </circle>
                                    @endif
                                </g>
                            @endif
                        </svg>
                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                            <span class="num text-2xl font-extrabold text-slate-900">{{ $paidPercent }}%</span>
                            <span class="text-[10px] font-semibold uppercase tracking-[.18em] text-slate-400">បានបង់</span>
                        </div>
                        <div class="dash-tip" data-tip-box></div>
                    </div>

                    <div class="mt-5 space-y-2.5">
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-2.5">
                            <span class="flex items-center gap-2.5 text-sm font-semibold text-slate-700">
                                <span class="h-2.5 w-2.5 rounded-full" style="background:#0f9d8f"></span>
                                <span class="truncate">បានបង់ប្រាក់</span>
                            </span>
                            <span class="num text-sm font-bold text-slate-900">{{ number_format($paid->count()) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-2.5">
                            <span class="flex items-center gap-2.5 text-sm font-semibold text-slate-700">
                                <span class="h-2.5 w-2.5 rounded-full" style="background:#f43f5e"></span>
                                <span class="truncate">មិនទាន់បង់ប្រាក់</span>
                            </span>
                            <span class="num text-sm font-bold text-slate-900">{{ number_format($unpaid->count()) }}</span>
                        </div>
                        <p class="px-1 text-center text-[10.5px] leading-relaxed text-slate-400">
                            បានបង់ = ក្នុងរយៈពេលដែលជ្រើសរើស · មិនទាន់បង់ = សមតុល្យបច្ចុប្បន្ន
                        </p>
                    </div>
                </div>
            </section>
        </div>

        {{-- ============ INCOME BY METHOD ============ --}}
        <section class="d-card reveal" data-table data-filters="method:វិធីបង់ប្រាក់,currency:រូបិយប័ណ្ណ">
            <div class="d-head flex-wrap items-center">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="rp-tile" style="background:#fdf6e0; color:#a97c0f"><i class="fas fa-list-ul"></i></span>
                    <div class="min-w-0">
                        <h2 class="d-title truncate">ប្រាក់ចំណូលតាមវិធីបង់ប្រាក់</h2>
                        <p class="d-sub">Income by payment method · {{ count($report['by_method']) }} វិធី</p>
                    </div>
                </div>
            </div>

            <div class="d-body">
                <div class="rp-toolbar rp-noprint flex flex-col gap-2 sm:flex-row sm:flex-wrap"></div>

                <div class="mt-3 overflow-x-auto">
                    <table class="bk-table">
                        <thead>
                            <tr>
                                <th>វិធីបង់ប្រាក់</th>
                                <th>រូបិយប័ណ្ណ</th>
                                <th class="!text-right">ចំនួនប្រតិបត្តិការ</th>
                                <th class="!text-right">សរុប</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['by_method'] as $method => $currencies)
                                @foreach ($currencies as $currency => $data)
                                    <tr data-row data-method="{{ $method }}" data-currency="{{ $currency }}">
                                        <td class="font-semibold text-slate-900">{{ $method }}</td>
                                        <td><span class="bk-pill bk-pill-Enrolled">{{ $currency }}</span></td>
                                        <td class="text-right tabular-nums">{{ number_format($data['count']) }}</td>
                                        <td class="text-right font-bold tabular-nums text-slate-900">{{ $fmt($data['total'], $currency) }}</td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-slate-400">គ្មានទិន្នន័យទេ។</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="rp-footer rp-noprint bk-pager"></div>
            </div>
        </section>

        {{-- ============ DAILY / MONTHLY / YEARLY TABLES ============ --}}
        @foreach ($periodTables as $table)
            <section class="d-card reveal" data-table data-filters="method:វិធីបង់ប្រាក់,currency:រូបិយប័ណ្ណ">
                <div class="d-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="rp-tile" style="background:#fbe9ec; color:#7a1424"><i class="fas fa-table"></i></span>
                        <div class="min-w-0">
                            <h2 class="d-title truncate">{{ $table['title'] }}</h2>
                            <p class="d-sub truncate">{{ $table['sub'] }} · {{ count($table['data']) }} កំណត់ត្រា</p>
                        </div>
                    </div>
                </div>

                <div class="d-body">
                    <div class="rp-toolbar rp-noprint flex flex-col gap-2 sm:flex-row sm:flex-wrap"></div>

                    <div class="mt-3 overflow-x-auto">
                        <table class="bk-table">
                            <thead>
                                <tr>
                                    <th>{{ $table['head'] }}</th>
                                    <th>វិធីបង់ប្រាក់</th>
                                    <th>រូបិយប័ណ្ណ</th>
                                    <th class="!text-right">សរុប</th>
                                    <th class="!text-right">ប្រតិបត្តិការ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($table['data'] as $period => $methods)
                                    @foreach ($methods as $method => $currencies)
                                        @foreach ($currencies as $currency => $data)
                                            <tr data-row data-method="{{ $method }}" data-currency="{{ $currency }}">
                                                <td class="font-semibold tabular-nums text-slate-900">{{ $period }}</td>
                                                <td>{{ $method }}</td>
                                                <td><span class="bk-pill bk-pill-Enrolled">{{ $currency }}</span></td>
                                                <td class="text-right font-bold tabular-nums text-slate-900">{{ $fmt($data['total'], $currency) }}</td>
                                                <td class="text-right tabular-nums">{{ number_format($data['count']) }}</td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-slate-400">គ្មានទិន្នន័យទេ។</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="rp-footer rp-noprint bk-pager"></div>
                </div>
            </section>
        @endforeach

        {{-- ============ PAID STUDENTS ============ --}}
        <section class="d-card reveal" data-table data-filters="class:ថ្នាក់,method:វិធីបង់ប្រាក់">
            <div class="d-head flex-wrap items-center">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="rp-tile" style="background:#e3f6f3; color:#0f9d8f"><i class="fas fa-user-check"></i></span>
                    <div class="min-w-0">
                        <h2 class="d-title truncate">៤. សិស្សដែលបានបង់ប្រាក់ ({{ $paid->count() }})</h2>
                        <p class="d-sub truncate">{{ $from->format('d/m/Y') }} — {{ $to->format('d/m/Y') }}</p>
                    </div>
                </div>
                <a href="{{ route('tuition.reports.export', ['type' => 'paid', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                   class="rp-export rp-noprint view-all">
                    <i class="fas fa-file-excel"></i> Excel
                </a>
            </div>

            <div class="d-body">
                <div class="rp-toolbar rp-noprint flex flex-col gap-2 sm:flex-row sm:flex-wrap"></div>

                <div class="mt-3 overflow-x-auto">
                    <table class="bk-table">
                        <thead>
                            <tr>
                                <th>លេខកូដ</th>
                                <th>ឈ្មោះ</th>
                                <th>ថ្នាក់</th>
                                <th>ទូរស័ព្ទ</th>
                                <th class="!text-right">ប្រតិបត្តិការ</th>
                                <th class="!text-right">USD</th>
                                <th class="!text-right">KHR</th>
                                <th class="!text-right">សមមូល USD</th>
                                <th>បង់ចុងក្រោយ</th>
                                <th>វិធី</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($paid as $row)
                                @php
                                    $student = $row['student'];
                                    $classes = collect($student?->classes ?? [])->map($className)->filter();
                                @endphp
                                <tr data-row
                                    data-class="{{ $classes->implode('|') }}"
                                    data-method="{{ collect($row['methods'])->keys()->implode('|') }}">
                                    <td><span class="bk-code">{{ $student?->student_code }}</span></td>
                                    <td class="font-semibold text-slate-900">
                                        {{ $student?->s_name_kh ?: $student?->s_name_en ?: '—' }}
                                    </td>
                                    <td class="text-xs">{{ $classes->implode(', ') ?: '—' }}</td>
                                    <td class="text-xs">{{ $student?->phone_number ?: '—' }}</td>
                                    <td class="text-right tabular-nums">{{ $row['payments_count'] }}</td>
                                    <td class="text-right tabular-nums">{{ number_format($row['usd_total'], 2) }}</td>
                                    <td class="text-right tabular-nums">{{ number_format($row['khr_total'], 0) }}</td>
                                    <td class="text-right font-bold tabular-nums text-emerald-700">
                                        ${{ number_format($row['usd_equivalent'], 2) }}
                                    </td>
                                    <td class="text-xs tabular-nums">{{ $row['last_paid_at']?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="text-xs">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($row['methods'] as $method => $count)
                                                <span class="bk-pill bk-pill-Enrolled">{{ $method }} ×{{ $count }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-4 py-6 text-center text-slate-400">
                                        គ្មានសិស្សបានបង់ប្រាក់ក្នុងរយៈពេលនេះទេ។
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="rp-footer rp-noprint bk-pager"></div>
            </div>
        </section>



        {{-- ============ UNPAID STUDENTS ============ --}}
        <section class="d-card reveal" data-table data-filters="class:ថ្នាក់">
            <div class="d-head flex-wrap items-center">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="rp-tile" style="background:#fdecef; color:#f43f5e"><i class="fas fa-user-clock"></i></span>
                    <div class="min-w-0">
                        <h2 class="d-title truncate">៥. សិស្សមិនទាន់បង់ប្រាក់ ({{ $unpaid->count() }})</h2>
                        <p class="d-sub truncate">សមតុល្យបច្ចុប្បន្ន · Current outstanding balance</p>
                    </div>
                </div>
                <a href="{{ route('tuition.reports.export', ['type' => 'unpaid']) }}"
                   class="rp-export rp-noprint view-all">
                    <i class="fas fa-file-excel"></i> Excel
                </a>
            </div>

            <div class="d-body">
                <div class="rp-toolbar rp-noprint flex flex-col gap-2 sm:flex-row sm:flex-wrap"></div>

                <div class="mt-3 overflow-x-auto">
                    <table class="bk-table">
                        <thead>
                            <tr>
                                <th>លេខកូដ</th>
                                <th>ឈ្មោះ</th>
                                <th>ថ្នាក់</th>
                                <th>ទូរស័ព្ទ</th>
                                <th class="!text-right">វិក្កយបត្រ</th>
                                <th class="!text-right">សមតុល្យ (USD equiv.)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($unpaid as $row)
                                @php
                                    $student = $row['student'];
                                    $classes = collect($student?->classes ?? [])->map($className)->filter();
                                @endphp
                                <tr data-row data-class="{{ $classes->implode('|') }}">
                                    <td><span class="bk-code">{{ $student?->student_code }}</span></td>
                                    <td class="font-semibold text-slate-900">
                                        {{ $student?->s_name_kh ?: $student?->s_name_en ?: '—' }}
                                    </td>
                                    <td class="text-xs">{{ $classes->implode(', ') ?: '—' }}</td>
                                    <td class="text-xs">{{ $student?->phone_number ?: '—' }}</td>
                                    <td class="text-right tabular-nums">{{ $row['invoices_count'] }}</td>
                                    <td class="text-right font-bold tabular-nums text-[#7a1424]">
                                        ${{ number_format($row['balance_usd'], 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-slate-400">
                                        គ្មាននិស្សិតជំពាក់ប្រាក់ទេ។
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="rp-footer rp-noprint bk-pager"></div>
            </div>
        </section>

        {{-- ============ FOOTER NOTE ============ --}}
        <p class="px-1 pb-1 text-center text-[11px] text-slate-400 rp-noprint">
            ធ្វើបច្ចុប្បន្នភាព៖ {{ now()->format('d/m/Y · H:i') }} · រយៈពេល {{ $from->format('d/m/Y') }} — {{ $to->format('d/m/Y') }}
        </p>
    </div>
</div>


{{-- ============ ចលនាបង្ហាញ (reveal · count-up · bars · donut · meters · tooltips) ============ --}}
<script>
(function () {
    'use strict';

    var root = document.documentElement;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* បើ JS ដំណើរការ ទើបបិទ/បើកចលនា — បើ JS error ទំព័រនៅតែបង្ហាញធម្មតា */
    root.classList.add('rp-anim');

    function markVisible(el) {
        el.classList.add('in');
        if (el.hasAttribute('data-chart')) el.classList.add('is-ready');
        setTimeout(function () { el.style.transitionDelay = ''; }, 1200);
    }

    var revealItems = document.querySelectorAll('.reveal');
    if (reduceMotion || !('IntersectionObserver' in window)) {
        revealItems.forEach(markVisible);
    } else {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    markVisible(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
        revealItems.forEach(function (el) { observer.observe(el); });

        /* ការពារ: កុំឱ្យកាតណាមួយនៅលាក់ជារៀងរហូត */
        setTimeout(function () {
            revealItems.forEach(function (el) {
                if (!el.classList.contains('in')) markVisible(el);
            });
        }, 4000);
    }
    window.addEventListener('beforeprint', function () { revealItems.forEach(markVisible); });

    /* ---------- count-up ---------- */
    document.querySelectorAll('[data-count]').forEach(function (el) {
        var target = parseInt(el.getAttribute('data-count'), 10) || 0;
        if (reduceMotion || target === 0) {
            el.textContent = target.toLocaleString();
            return;
        }
        var duration = 1100;
        var startTime = null;
        function step(timestamp) {
            if (!startTime) startTime = timestamp;
            var progress = Math.min((timestamp - startTime) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.round(eased * target).toLocaleString();
            if (progress < 1) requestAnimationFrame(step);
            else el.textContent = target.toLocaleString();
        }
        requestAnimationFrame(step);
    });

    /* ---------- donut + meter ---------- */
    requestAnimationFrame(function () {
        document.querySelectorAll('.donut-seg').forEach(function (seg, index) {
            var dash = seg.getAttribute('data-dash');
            if (!dash) return;
            setTimeout(function () { seg.style.strokeDasharray = dash; }, 200 + index * 90);
        });
        document.querySelectorAll('.meter-fill').forEach(function (bar) {
            bar.style.width = (bar.getAttribute('data-width') || 0) + '%';
        });
    });

    /* ---------- tooltip តែមួយសម្រាប់គ្រប់ក្រាប ---------- */
    function showTip(el, event) {
        var text = el.getAttribute('data-tip');
        if (!text) return;
        var card = el.closest('[data-chart]');
        if (!card) return;
        var box = card.querySelector('[data-tip-box]');
        if (!box) return;
        var parentRect = box.parentElement.getBoundingClientRect();
        var left, top;
        if (event && typeof event.clientX === 'number' && (event.clientX || event.clientY)) {
            left = event.clientX - parentRect.left;
            top = event.clientY - parentRect.top;
        } else {
            var rect = el.getBoundingClientRect();
            left = rect.left - parentRect.left + rect.width / 2;
            top = rect.top - parentRect.top;
        }
        box.textContent = text;
        box.style.left = left + 'px';
        box.style.top = top + 'px';
        box.classList.add('show');
    }
    function hideTip(el) {
        var card = el.closest('[data-chart]');
        if (!card) return;
        var box = card.querySelector('[data-tip-box]');
        if (box) box.classList.remove('show');
    }
    document.querySelectorAll('[data-tip]').forEach(function (el) {
        el.addEventListener('mouseenter', function (event) { showTip(el, event); });
        el.addEventListener('mouseleave', function () { hideTip(el); });
        el.addEventListener('focus', function (event) { showTip(el, event); });
        el.addEventListener('blur', function () { hideTip(el); });
    });
})();
</script>
<script>
(function () {
    const flashSuccess = @json(session('success'));
    const flashError = @json(session('error') ?: $errors->first());
    const PAGE_SIZES = [10, 20, 50, 100];

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function button(className, text) {
        const node = el('button', className, text);
        node.type = 'button';
        return node;
    }

    function values(row, key) {
        return (row.getAttribute('data-' + key) || '').split('|').filter(Boolean);
    }

    /* Dropdown ដែលមានប្រអប់ស្វែងរក + ប៊ូតុង ហើយបង្ហាញ 5 លទ្ធផល */
    function dropdown(label, options, onChange) {
        const wrap = el('div', 'bk-dd sm:w-60');
        const toggle = button('bk-dd-toggle !mt-0');
        const current = el('span', '', label + '៖ ទាំងអស់');
        toggle.append(current, el('span', '', '▾'));
        toggle.setAttribute('aria-expanded', 'false');

        const panel = el('div', 'bk-dd-menu');
        panel.hidden = true;
        const searchRow = el('div', 'bk-dd-search');
        const input = el('input', 'bk-input !mt-0 min-w-0 flex-1');
        input.type = 'text';
        input.placeholder = 'ស្វែងរក...';
        const go = button('bk-dd-go', 'ស្វែងរក');
        searchRow.append(input, go);
        const list = el('div', 'mt-2');
        const note = el('p', 'bk-dd-note');
        panel.append(searchRow, list, note);
        wrap.append(toggle, panel);

        function open(state) {
            panel.hidden = !state;
            toggle.setAttribute('aria-expanded', String(state));
        }

        function choose(value) {
            current.textContent = label + '៖ ' + (value || 'ទាំងអស់');
            open(false);
            onChange(value);
        }

        function render() {
            const term = input.value.trim().toLowerCase();
            const found = options.filter(function (o) { return o.toLowerCase().includes(term); });
            list.textContent = '';
            [''].concat(found.slice(0, 5)).forEach(function (value) {
                const item = button('bk-dd-option', value || 'ទាំងអស់');
                item.addEventListener('click', function () { choose(value); });
                list.appendChild(item);
            });
            note.textContent = found.length
                ? 'បង្ហាញ ' + Math.min(5, found.length) + ' ក្នុង ' + found.length
                : 'រកមិនឃើញ';
        }

        toggle.addEventListener('click', function () {
            open(panel.hidden);
            if (!panel.hidden) {
                input.value = '';
                render();
                input.focus();
            }
        });
        input.addEventListener('input', render);
        go.addEventListener('click', render);
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                render();
            }
        });
        wrap.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                open(false);
                toggle.focus();
            }
        });
        document.addEventListener('pointerdown', function (e) {
            if (!wrap.contains(e.target)) open(false);
        });

        return wrap;
    }

    function setupTable(section) {
        const rows = Array.from(section.querySelectorAll('tr[data-row]'));
        const toolbar = section.querySelector('.rp-toolbar');
        const footer = section.querySelector('.rp-footer');
        const columns = section.querySelectorAll('thead th').length;

        if (!rows.length) {
            toolbar.remove();
            footer.remove();
            return;
        }

        const state = { term: '', page: 1, size: 10, filters: {} };

        const search = el('input', 'bk-input !mt-0 min-w-0 flex-1');
        search.type = 'search';
        search.placeholder = 'ស្វែងរកក្នុងតារាង...';
        search.setAttribute('aria-label', 'ស្វែងរក');
        const searchButton = button('bk-btn bk-btn-gold', 'ស្វែងរក');
        toolbar.append(search, searchButton);

        section.dataset.filters.split(',').forEach(function (part) {
            const pair = part.split(':');
            const key = pair[0];
            const options = Array.from(
                new Set(rows.flatMap(function (row) { return values(row, key); }))
            ).sort();
            if (!options.length) return;

            toolbar.appendChild(dropdown(pair[1], options, function (value) {
                state.filters[key] = value;
                state.page = 1;
                draw();
            }));
        });

        const sizeLabel = el('label', 'bk-size', 'បង្ហាញ');
        const sizeSelect = el('select', 'bk-input');
        PAGE_SIZES.forEach(function (size) { sizeSelect.add(new Option(size, size)); });
        sizeLabel.appendChild(sizeSelect);
        const info = el('p');
        const pager = el('nav', 'bk-pages');
        const prev = button('bk-page-btn disabled:opacity-40', '‹');
        const next = button('bk-page-btn disabled:opacity-40', '›');
        prev.setAttribute('aria-label', 'ទំព័រមុន');
        next.setAttribute('aria-label', 'ទំព័របន្ទាប់');
        footer.append(sizeLabel, info, pager);

        const emptyRow = el('tr');
        const emptyCell = el('td', 'px-4 py-6 text-center text-[#3b0a12]/50', 'រកមិនឃើញទិន្នន័យទេ។');
        emptyCell.colSpan = columns;
        emptyRow.appendChild(emptyCell);
        emptyRow.hidden = true;
        section.querySelector('tbody').appendChild(emptyRow);

        function matches() {
            return rows.filter(function (row) {
                if (state.term && !row.textContent.toLowerCase().includes(state.term)) return false;
                return Object.keys(state.filters).every(function (key) {
                    return !state.filters[key] || values(row, key).includes(state.filters[key]);
                });
            });
        }

        function draw() {
            const found = matches();
            const pages = Math.max(1, Math.ceil(found.length / state.size));
            state.page = Math.min(state.page, pages);
            const start = (state.page - 1) * state.size;
            const visible = new Set(found.slice(start, start + state.size));
            rows.forEach(function (row) { row.hidden = !visible.has(row); });
            emptyRow.hidden = found.length > 0;
            info.textContent = found.length
                ? (start + 1) + '–' + Math.min(start + state.size, found.length) + ' នៃ ' + found.length
                : '0 លទ្ធផល';

            const numbers = Array.from(
                new Set([1, state.page - 1, state.page, state.page + 1, pages])
            )
                .filter(function (n) { return n >= 1 && n <= pages; })
                .sort(function (a, b) { return a - b; });

            let shown = 0;
            pager.textContent = '';
            pager.appendChild(prev);
            numbers.forEach(function (n) {
                if (n - shown > 1) pager.appendChild(el('span', '', '…'));
                const item = button('bk-page-btn', n);
                if (n === state.page) item.setAttribute('aria-current', 'page');
                item.addEventListener('click', function () {
                    state.page = n;
                    draw();
                });
                pager.appendChild(item);
                shown = n;
            });
            pager.appendChild(next);
            prev.disabled = state.page <= 1;
            next.disabled = state.page >= pages;
        }

        function applySearch() {
            state.term = search.value.trim().toLowerCase();
            state.page = 1;
            draw();
        }

        search.addEventListener('input', applySearch);
        searchButton.addEventListener('click', applySearch);
        sizeSelect.addEventListener('change', function () {
            state.size = Number(sizeSelect.value);
            state.page = 1;
            draw();
        });
        prev.addEventListener('click', function () {
            state.page--;
            draw();
        });
        next.addEventListener('click', function () {
            state.page++;
            draw();
        });

        window.addEventListener('beforeprint', function () {
            const found = new Set(matches());
            rows.forEach(function (row) { row.hidden = !found.has(row); });
        });
        window.addEventListener('afterprint', draw);

        draw();
    }

    function withSwal(callback) {
        if (window.Swal) return callback();
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js';
        script.onload = callback;
        script.onerror = callback;
        document.head.appendChild(script);
    }

    function notify(icon, title, text) {
        withSwal(function () {
            if (!window.Swal) return alert(title + (text ? '\n' + text : ''));
            Swal.fire({
                icon: icon,
                title: title,
                text: text,
                confirmButtonText: 'យល់ព្រម',
                confirmButtonColor: '#7a1424'
            });
        });
    }

    document.querySelectorAll('[data-table]').forEach(setupTable);

    document.getElementById('rp-period').addEventListener('submit', function (e) {
        const from = this.elements.from.value;
        const to = this.elements.to.value;
        if (from && to && from > to) {
            e.preventDefault();
            notify('warning', 'កាលបរិច្ឆេទមិនត្រឹមត្រូវ', '"ពីថ្ងៃ" ត្រូវតែមុន ឬស្មើ "ដល់ថ្ងៃ"');
        }
    });

    document.querySelectorAll('.rp-export').forEach(function (link) {
        link.addEventListener('click', function () {
            withSwal(function () {
                if (!window.Swal) return;
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: 'កំពុងរៀបចំ Excel...',
                    showConfirmButton: false,
                    timer: 2500
                });
            });
        });
    });

    if (flashError) notify('error', 'មានបញ្ហា', flashError);
    else if (flashSuccess) notify('success', 'ជោគជ័យ', flashSuccess);
})();
</script>
@endsection
