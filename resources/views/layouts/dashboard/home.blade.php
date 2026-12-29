@extends('layouts.dashboard.index')

@section('title', 'dashboard')

@section('content')
<style>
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

    /* ---------- cards ---------- */
    .d-card{
        position:relative; background:#fff; border:1px solid var(--line);
        border-radius:var(--radius); box-shadow:var(--shadow-sm), var(--shadow-md);
        transition:transform .35s cubic-bezier(.22,.8,.3,1), box-shadow .35s, border-color .35s;
    }
    .d-card:hover{ transform:translateY(-3px); box-shadow:var(--shadow-sm), var(--shadow-lg); border-color:rgba(122,20,36,.16); }
    .d-head{ display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:16px 20px; border-bottom:1px solid var(--line); }
    .d-title{ font-size:.92rem; font-weight:700; color:var(--ink); }
    .d-sub{ margin-top:3px; font-size:.72rem; color:var(--muted); }
    .d-body{ padding:18px 20px; }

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
    .hero-date{
        display:flex; flex-direction:column; align-items:center; justify-content:center;
        min-width:126px; padding:14px 18px; border-radius:20px;
        background:rgba(255,255,255,.10); border:1px solid rgba(255,255,255,.18); backdrop-filter:blur(12px);
    }
    .hero-date b{ font-size:2.1rem; line-height:1; font-weight:800; letter-spacing:-.03em; }
    .btn-gold{ background:linear-gradient(135deg,#f7d582,#d9a521); color:#3b0a12; font-weight:700; transition:transform .25s ease, box-shadow .25s ease; }
    .btn-gold:hover{ transform:translateY(-2px); box-shadow:0 16px 28px -14px rgba(217,165,33,.95); }
    .btn-ghost{ background:rgba(255,255,255,.10); color:#fff; border:1px solid rgba(255,255,255,.22); font-weight:600; transition:all .25s ease; }
    .btn-ghost:hover{ background:rgba(255,255,255,.2); transform:translateY(-2px); }
    /* ---------- module cards ---------- */
    .module-card{
        position:relative; overflow:hidden; display:flex; align-items:center; gap:14px;
        padding:16px 18px; border-radius:20px; background:#fff; border:1px solid var(--line);
        box-shadow:var(--shadow-sm), var(--shadow-md);
        transition:transform .35s cubic-bezier(.22,.8,.3,1), box-shadow .35s, border-color .35s;
    }
    .module-card::after{
        content:''; position:absolute; right:-42px; top:-42px; width:124px; height:124px;
        border-radius:50%; background:var(--accent); opacity:.08;
        transition:transform .5s ease, opacity .3s ease;
    }
    .module-card:hover{ transform:translateY(-4px); box-shadow:var(--shadow-sm), var(--shadow-lg); border-color:rgba(122,20,36,.16); }
    .module-card:hover::after{ transform:scale(1.35); opacity:.13; }
    .module-icon{
        width:46px; height:46px; flex:none; border-radius:14px;
        display:flex; align-items:center; justify-content:center; font-size:1rem;
    }
    .module-value{ font-size:1.6rem; font-weight:800; line-height:1.1; }
    .module-arrow{ font-size:.7rem; color:#cbd5e1; transition:transform .3s ease, color .3s ease; }
    .module-card:hover .module-arrow{ transform:translateX(4px); color:var(--accent); }

    /* ---------- KPI cards ---------- */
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

    /* ---------- charts ---------- */
    .chart-wrap{ position:relative; }
    .grid-line{ stroke:#eef1f6; stroke-width:1; }
    .grid-line.dashed{ stroke-dasharray:3 6; }
    .axis-label{ font-size:12px; fill:#94a3b8; font-family:'Inter',system-ui,sans-serif; }
    .chart-line{
        fill:none; stroke-width:2.6; stroke-linecap:round; stroke-linejoin:round;
        stroke-dasharray:var(--len,1200); stroke-dashoffset:var(--len,1200);
        transition:stroke-dashoffset 1.5s cubic-bezier(.22,.8,.3,1) .12s;
    }
    .is-ready .chart-line{ stroke-dashoffset:0; }
    .area-fill{ opacity:0; transition:opacity .9s ease .35s; }
    .is-ready .area-fill{ opacity:1; }
    .chart-dot{ opacity:0; stroke:#fff; stroke-width:2; cursor:pointer; transition:opacity .35s ease .85s, r .2s ease; }
    .is-ready .chart-dot{ opacity:1; }
    .chart-dot:hover{ r:6.5; }
    .series-group{ transition:opacity .25s ease; }
    .series-group.is-off{ opacity:0; pointer-events:none; }

    .legend-chip{
        display:inline-flex; align-items:center; gap:7px; padding:5px 11px; border-radius:999px;
        font-size:.7rem; font-weight:600; color:var(--ink-soft); background:#f8fafc;
        border:1px solid var(--line); cursor:pointer; transition:all .22s ease;
    }
    .legend-chip:hover{ border-color:rgba(122,20,36,.25); color:var(--brand); }
    .legend-chip.is-off{ opacity:.4; }

    .bar-rect{
        transform-box:fill-box; transform-origin:bottom center; transform:scaleY(0);
        transition:transform .95s cubic-bezier(.22,.8,.3,1); cursor:pointer;
    }
    .is-ready .bar-rect{ transform:scaleY(1); }
    .bar-rect:hover{ filter:drop-shadow(0 6px 12px rgba(15,23,42,.22)); }

    .donut-seg{ transition:stroke-dasharray 1.2s cubic-bezier(.22,.8,.3,1) .15s; cursor:pointer; }
    .donut-seg:hover{ filter:drop-shadow(0 4px 10px rgba(15,23,42,.25)); }
    /* ---------- meters / grade bars ---------- */
    .meter{ height:8px; border-radius:999px; background:#f1f5f9; overflow:hidden; }
    .meter-fill{ display:block; height:100%; width:0; border-radius:999px; transition:width 1s cubic-bezier(.22,.8,.3,1); }
    .grade-col{ display:flex; flex-direction:column; align-items:center; gap:6px; }
    .grade-track{ display:flex; width:100%; height:112px; align-items:flex-end; justify-content:center; }
    .grade-bar{ display:block; width:100%; max-width:32px; border-radius:8px 8px 4px 4px; height:0; transition:height .9s cubic-bezier(.22,.8,.3,1); }

    /* ---------- lists ---------- */
    .recent-row{ display:flex; align-items:center; gap:12px; padding:11px 20px; transition:background .25s ease; }
    .recent-row:hover{ background:#fbfcfe; }
    .recent-row + .recent-row{ border-top:1px solid var(--line); }
    .dash-scroll{ scrollbar-width:thin; }
    .dash-scroll::-webkit-scrollbar{ width:6px; }
    .dash-scroll::-webkit-scrollbar-thumb{ background:#e2e8f0; border-radius:999px; }

    .quick-tile{
        display:flex; align-items:center; gap:12px; padding:12px 14px; border-radius:16px;
        background:#fff; border:1px solid var(--line);
        transition:all .28s cubic-bezier(.22,.8,.3,1);
    }
    .quick-tile:hover{ transform:translateY(-3px); border-color:rgba(217,165,33,.55); box-shadow:0 16px 26px -18px rgba(122,20,36,.6); }
    .quick-icon{
        width:38px; height:38px; flex:none; border-radius:12px; display:flex; align-items:center; justify-content:center;
        background:#fdf6e0; color:#a97c0f; transition:all .28s ease;
    }
    .quick-tile:hover .quick-icon{ background:linear-gradient(135deg,#7a1424,#3b0a12); color:#f6d98a; transform:scale(1.06); }

    /* ---------- tooltip ---------- */
    .dash-tip{
        position:absolute; z-index:40; pointer-events:none; padding:7px 11px; border-radius:10px;
        font-size:11px; font-weight:600; color:#fff; background:rgba(15,23,42,.94);
        box-shadow:0 14px 28px -12px rgba(15,23,42,.65); white-space:nowrap;
        transform:translate(-50%,-115%); opacity:0; transition:opacity .16s ease, transform .16s ease;
    }
    .dash-tip.show{ opacity:1; transform:translate(-50%,-130%); }

    /* ---------- motion ---------- */
    .reveal{ opacity:0; transform:translateY(var(--reveal-y,14px)); transition:opacity .6s ease, transform .65s cubic-bezier(.22,.8,.3,1); }
    .reveal.in{ opacity:1; --reveal-y:0px; }

    @media (prefers-reduced-motion: reduce){
        .reveal{ opacity:1; transform:none; }
        .chart-line{ stroke-dashoffset:0 !important; transition:none !important; }
        .area-fill, .chart-dot{ opacity:1 !important; }
        .bar-rect{ transform:scaleY(1) !important; }
        .donut-seg, .meter-fill, .grade-bar{ transition:none !important; }
        .hero-ring, .hero-dot{ animation:none !important; }
    }
</style>
@php
    /* ============================================================
       SAFE DEFAULTS — ធានាថា variable ទាំងអស់មានតម្លៃត្រឹមត្រូវ
       ============================================================ */
    $totalUsers    = $totalUsers    ?? 0;
    $activeUsers   = $activeUsers   ?? 0;
    $inactiveUsers = $inactiveUsers ?? 0;
    $newThisMonth  = $newThisMonth  ?? 0;
    $totalStudents = $totalStudents ?? 0;
    $newStudentsThisMonth = $newStudentsThisMonth ?? 0;

    $overviewStats = (isset($overviewStats) && is_array($overviewStats)) ? $overviewStats : [];
    $chartSeries   = (isset($chartSeries)   && is_array($chartSeries))   ? $chartSeries   : [];
    $chartMonths   = isset($chartMonths) ? collect($chartMonths)->values() : collect();
    $usersByRole   = (isset($usersByRole) && $usersByRole instanceof \Illuminate\Support\Collection) ? $usersByRole : collect();
    $recentUsers   = (isset($recentUsers) && $recentUsers instanceof \Illuminate\Support\Collection) ? $recentUsers : collect();
    $studentsByGender = (isset($studentsByGender) && is_array($studentsByGender)) ? $studentsByGender : [];
    $classBars     = (isset($classBars) && is_array($classBars)) ? $classBars : [];
    $scoreSummary  = (isset($scoreSummary) && is_array($scoreSummary)) ? $scoreSummary : [
        'count' => 0, 'average' => 0, 'passed' => 0, 'pass_rate' => 0, 'grades' => [], 'url' => null,
    ];

    $viewer = auth()->user();
    $canUsers    = $viewer->canViewModule('users');
    $canStudents = $viewer->canViewModule('students');
    $canClasses  = $viewer->canViewModule('classes');
    $canScores   = $viewer->canViewModule('scores');

    $khDays = ['អាទិត្យ', 'ច័ន្ទ', 'អង្គារ', 'ពុធ', 'ព្រហស្បតិ៍', 'សុក្រ', 'សៅរ៍'];
    $khMonths = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ'];
    $today = now();
    $hour = (int) $today->format('G');
    $greeting = $hour < 12 ? 'អរុណសួស្តី' : ($hour < 17 ? 'ទិវាសួស្តី' : ($hour < 20 ? 'សាយណ្ហសួស្តី' : 'រាត្រីសួស្តី'));
    $activePercent = $totalUsers > 0 ? (int) round(($activeUsers / $totalUsers) * 100) : 0;
    $palette = ['#7a1424', '#d9a521', '#0f9d8f', '#6366f1', '#0ea5e9', '#f43f5e'];

    /* ---------- KPI សម្រាប់អ្នកប្រើប្រាស់ ---------- */
    $userStats = [
        ['label' => 'អ្នកប្រើប្រាស់ទាំងអស់', 'en' => 'Total users', 'value' => $totalUsers, 'icon' => 'fa-users', 'accent' => '#7a1424', 'bg' => '#fbe9ec', 'meta' => 'គណនីទាំងអស់ក្នុងប្រព័ន្ធ'],
        ['label' => 'គណនីសកម្ម', 'en' => 'Active accounts', 'value' => $activeUsers, 'icon' => 'fa-circle-check', 'accent' => '#0f9d8f', 'bg' => '#e3f6f3', 'meta' => $activePercent . '% នៃអ្នកប្រើសរុប'],
        ['label' => 'គណនីអសកម្ម', 'en' => 'Inactive accounts', 'value' => $inactiveUsers, 'icon' => 'fa-circle-xmark', 'accent' => '#f43f5e', 'bg' => '#fdecef', 'meta' => (100 - $activePercent) . '% នៃអ្នកប្រើសរុប'],
        ['label' => 'ថ្មីក្នុងខែនេះ', 'en' => 'New this month', 'value' => $newThisMonth, 'icon' => 'fa-user-plus', 'accent' => '#d9a521', 'bg' => '#fdf6e0', 'meta' => 'ខែ' . $khMonths[(int) $today->format('n') - 1] . ' ' . $today->format('Y')],
    ];

    /* ---------- ផ្លូវកាត់ ---------- */
    $quickLinks = array_values(array_filter([
        ['module' => 'students', 'label' => 'សិស្ស', 'en' => 'Students', 'icon' => 'fa-user-graduate', 'url' => route('students.index')],
        ['module' => 'classes', 'label' => 'ថ្នាក់រៀន', 'en' => 'Classes', 'icon' => 'fa-chalkboard', 'url' => route('classes.index')],
        ['module' => 'scores', 'label' => 'ពិន្ទុនិស្សិត', 'en' => 'Scores', 'icon' => 'fa-chart-simple', 'url' => route('student-scores.index')],
        ['module' => 'staff', 'label' => 'បុគ្គលិក', 'en' => 'Staff', 'icon' => 'fa-user-tie', 'url' => route('staff.index')],
        ['module' => 'users', 'label' => 'បន្ថែមអ្នកប្រើ', 'en' => 'Add user', 'icon' => 'fa-user-plus', 'url' => route('admin.users.create')],
    ], fn ($link) => $viewer->canViewModule($link['module'])));
@endphp
@php
    /* ============================================================
       CHART GEOMETRY — គណនាទិន្នន័យសម្រាប់ក្រាប
       ============================================================ */
    /* ១. ក្រាបបន្ទាត់រលូន (១២ ខែ) */
    $trendSeries = array_values($chartSeries);
    $monthCount = max(1, $chartMonths->count());
    $trendRawMax = 1;
    foreach ($trendSeries as $series) {
        foreach (($series['values'] ?? []) as $value) {
            if (is_numeric($value)) {
                $trendRawMax = max($trendRawMax, (int) $value);
            }
        }
    }
    /* ជ្រើសរើសតម្លៃកំពូល និងចំនួនបន្ទាត់ក្រឡា ឱ្យចែកគ្នាស្អាត (លេខគត់) */
    $trendSteps = $trendRawMax <= 2 ? 2 : 5;
    $trendRawStep = max(1, (int) ceil($trendRawMax / $trendSteps));
    $trendMagnitude = 10 ** max(0, (int) floor(log10($trendRawStep)));
    $trendStep = (int) ceil($trendRawStep / $trendMagnitude) * $trendMagnitude;
    $trendMax = $trendStep * $trendSteps;

    /* បំប្លែងចំណុចទៅជា path រលូន (Catmull-Rom → cubic Bezier) */
    $smoothPath = function (array $points): string {
        $count = count($points);
        if ($count === 0) {
            return '';
        }
        if ($count === 1) {
            return 'M ' . $points[0][0] . ' ' . $points[0][1];
        }
        $d = 'M ' . $points[0][0] . ' ' . $points[0][1];
        $ys = array_column($points, 1);
        $minY = min($ys);
        $maxY = max($ys);
        for ($i = 0; $i < $count - 1; $i++) {
            $p0 = $points[max($i - 1, 0)];
            $p1 = $points[$i];
            $p2 = $points[$i + 1];
            $p3 = $points[min($i + 2, $count - 1)];
            $c1x = $p1[0] + ($p2[0] - $p0[0]) * 0.18;
            $c1y = $p1[1] + ($p2[1] - $p0[1]) * 0.18;
            $c2x = $p2[0] - ($p3[0] - $p1[0]) * 0.18;
            $c2y = $p2[1] - ($p3[1] - $p1[1]) * 0.18;
            /* ការពារខ្សែកោងលើសពីដែនទិន្នន័យ (ហូរក្រោមបន្ទាត់មូលដ្ឋាន) */
            $c1y = max($minY, min($maxY, $c1y));
            $c2y = max($minY, min($maxY, $c2y));
            $d .= ' C ' . round($c1x, 2) . ' ' . round($c1y, 2) . ', '
                . round($c2x, 2) . ' ' . round($c2y, 2) . ', '
                . $p2[0] . ' ' . $p2[1];
        }

        return $d;
    };

    $trendUrl = $canStudents ? route('students.index')
        : ($canUsers ? route('admin.users.index') : ($canClasses ? route('classes.index') : null));

    /* ២. ក្រាបចិញ្ចៀន — និស្សិតតាមភេទ */
    $genderTotal = (int) collect($studentsByGender)->sum('value');
    $donutR = 54;
    $donutC = 2 * M_PI * $donutR;
    $donutSegments = [];
    $offsetPx = 0;
    foreach ($studentsByGender as $i => $item) {
        $fraction = $genderTotal > 0 ? $item['value'] / $genderTotal : 0;
        $length = $donutC * $fraction;
        $dashLen = max(0, round($length - 2, 2));
        $donutSegments[] = [
            'label' => $item['label'],
            'value' => (int) $item['value'],
            'pct' => (int) round($fraction * 100),
            'color' => $palette[$i % count($palette)],
            'dash' => $dashLen,
            'gap' => round($donutC - $dashLen, 2),
            'offset' => round(-$offsetPx, 2),
        ];
        $offsetPx += $length;
    }

    /* ៣. ក្រាបជួរឈរ — និស្សិតតាមថ្នាក់/ជំនាញ */
    $barMax = max(1, (int) collect($classBars)->max('value'));
    $barMax = (int) ceil($barMax / 4) * 4;
    if ($barMax < 4) {
        $barMax = 4;
    }

    /* ៤. ក្រាបនិទ្ទេស */
    $gradeMax = max(1, (int) collect($scoreSummary['grades'] ?? [])->max('value'));
@endphp
<div class="dash-shell">
    <div class="dash-grid">

        {{-- ============ HERO ============ --}}
        <section class="hero reveal">
            <div class="hero-ring" aria-hidden="true"></div>
            <div class="relative z-10 grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                <div class="min-w-0">
                    <span class="hero-chip">
                        <span class="hero-dot"></span>
                        ថ្ងៃ{{ $khDays[(int) $today->format('w')] }} · {{ $today->format('d') }} {{ $khMonths[(int) $today->format('n') - 1] }} {{ $today->format('Y') }}
                    </span>
                    <h1 class="mt-4 text-[1.7rem] font-extrabold leading-tight tracking-tight sm:text-[2.05rem]">
                        {{ $greeting }}<span class="text-[#f6d98a]">{{ auth()->user()->username ? ' ' . auth()->user()->username : '' }}</span>
                    </h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-rose-100/85">
                        ទិដ្ឋភាពរួមនៃសកម្មភាពសាកលវិទ្យាល័យ — ស្ថិតិ ក្រាប និងទិន្នន័យថ្មីៗ នៅកន្លែងតែមួយ។
                    </p>
                    <div class="mt-5 flex flex-wrap items-center gap-2.5">
                        @if ($canUsers)
                            <a href="{{ route('admin.users.create') }}" class="btn-gold inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm">
                                <i class="fas fa-plus text-[11px]"></i> បន្ថែមអ្នកប្រើប្រាស់
                            </a>
                        @endif
                        @if ($canStudents)
                            <a href="{{ route('students.create') }}" class="btn-ghost inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm">
                                <i class="fas fa-user-graduate text-[12px]"></i> បន្ថែមនិស្សិត
                            </a>
                        @endif
                        @if ($canClasses)
                            <a href="{{ route('classes.create') }}" class="btn-ghost inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm">
                                <i class="fas fa-chalkboard text-[12px]"></i> បង្កើតថ្នាក់
                            </a>
                        @endif
                    </div>
                </div>

                <div class="hero-date">
                    <span class="text-[10px] font-semibold uppercase tracking-[.2em] text-rose-100/70">{{ $today->format('M Y') }}</span>
                    <b class="num">{{ $today->format('d') }}</b>
                    <span class="mt-1 text-xs font-bold text-[#f6d98a]">{{ $khDays[(int) $today->format('w')] }}</span>
                </div>
            </div>
        </section>

        {{-- ============ MODULE OVERVIEW ============ --}}
        @if (!empty($overviewStats))
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($overviewStats as $stat)
                    <a href="{{ $stat['url'] ?? '#' }}" class="module-card reveal"
                       style="--accent: {{ $stat['accent'] ?? '#7a1424' }}; transition-delay: {{ $loop->index * 60 }}ms">
                        <span class="module-icon"
                              style="background: {{ $stat['bg'] ?? '#fbe9ec' }}; color: {{ $stat['accent'] ?? '#7a1424' }}">
                            <i class="fas {{ $stat['icon'] ?? 'fa-circle' }}"></i>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[13px] font-semibold text-slate-600">{{ $stat['label'] ?? '' }}</span>
                            <span class="module-value num block text-slate-900">{{ number_format($stat['value'] ?? 0) }}</span>
                            <span class="mt-0.5 block truncate text-[11px] uppercase tracking-wide text-slate-400">{{ $stat['en'] ?? '' }}</span>
                        </span>
                        <i class="fas fa-arrow-right module-arrow"></i>
                    </a>
                @endforeach
            </section>
        @endif

        {{-- ============ USERS KPI ============ --}}
        @if ($canUsers)
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($userStats as $stat)
                    <div class="kpi-card reveal" style="--accent: {{ $stat['accent'] }}; transition-delay: {{ $loop->index * 60 }}ms">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-semibold text-slate-600">{{ $stat['label'] }}</p>
                                <p class="truncate text-[10.5px] uppercase tracking-[.14em] text-slate-400">{{ $stat['en'] }}</p>
                            </div>
                            <span class="kpi-icon" style="background: {{ $stat['bg'] }}; color: {{ $stat['accent'] }}">
                                <i class="fas {{ $stat['icon'] }}"></i>
                            </span>
                        </div>
                        <p class="num mt-4 text-[2rem] font-extrabold leading-none text-slate-900"
                           data-count="{{ $stat['value'] }}">0</p>
                        <div class="mt-3 flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full" style="background: {{ $stat['accent'] }}"></span>
                            <span class="truncate text-[11.5px] text-slate-500">{{ $stat['meta'] }}</span>
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- ============ STUDENTS KPI ============ --}}
        @if ($canStudents && $totalStudents > 0)
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="kpi-card reveal" style="--accent: #7a1424">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-semibold text-slate-600">និស្សិតសរុប</p>
                            <p class="truncate text-[10.5px] uppercase tracking-[.14em] text-slate-400">Total students</p>
                        </div>
                        <span class="kpi-icon" style="background: #fbe9ec; color: #7a1424"><i class="fas fa-user-graduate"></i></span>
                    </div>
                    <p class="num mt-4 text-[2rem] font-extrabold leading-none text-slate-900" data-count="{{ $totalStudents }}">0</p>
                </div>
                <div class="kpi-card reveal" style="--accent: #d9a521; transition-delay: 60ms">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-semibold text-slate-600">ចុះឈ្មោះខែនេះ</p>
                            <p class="truncate text-[10.5px] uppercase tracking-[.14em] text-slate-400">New this month</p>
                        </div>
                        <span class="kpi-icon" style="background: #fdf6e0; color: #a97c0f"><i class="fas fa-user-plus"></i></span>
                    </div>
                    <p class="num mt-4 text-[2rem] font-extrabold leading-none text-slate-900" data-count="{{ $newStudentsThisMonth }}">0</p>
                </div>
                <div class="kpi-card reveal" style="--accent: #0f9d8f; transition-delay: 120ms">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-semibold text-slate-600">សមាមាត្រស្រី</p>
                            <p class="truncate text-[10.5px] uppercase tracking-[.14em] text-slate-400">Female ratio</p>
                        </div>
                        <span class="kpi-icon" style="background: #e3f6f3; color: #0f9d8f"><i class="fas fa-venus"></i></span>
                    </div>
                    @php
                        $femaleCount = collect($studentsByGender)->firstWhere('label', 'ស្រី')['value'] ?? 0;
                        $femalePct = $totalStudents > 0 ? (int) round(($femaleCount / $totalStudents) * 100) : 0;
                    @endphp
                    <p class="num mt-4 text-[2rem] font-extrabold leading-none text-slate-900">{{ $femalePct }}%</p>
                    <div class="mt-3 flex items-center gap-2">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#0f9d8f]"></span>
                        <span class="text-[11.5px] text-slate-500">{{ $femaleCount }} នាក់ ក្នុងចំណោម {{ $totalStudents }}</span>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ MONTHLY TREND (AREA / LINE) ============ --}}
        @if (!empty($trendSeries) && $chartMonths->isNotEmpty())
            @php
                /* viewBox ធំទូលាយ (ratio ~4.5:1) → កាតទាបល្មមមិនខ្ពស់ពេក */
                $trendW = 1180; $trendH = 262;
                $padL = 54; $padR = 34; $padT = 18; $padB = 34;
                $plotW = $trendW - $padL - $padR;
                $plotH = $trendH - $padT - $padB;
                $gridSteps = $trendSteps;
            @endphp
            <section class="d-card reveal" data-chart>
                <div class="d-head flex-wrap">
                    <div>
                        <h2 class="d-title">និន្នាការប្រចាំខែ</h2>
                        <p class="d-sub">ស្ថិតិ ១២ ខែចុងក្រោយ · ចុចលើឈ្មោះដើម្បីបង្ហាញ ឬលាក់ខ្សែ</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($trendSeries as $i => $series)
                            <button type="button" class="legend-chip" data-series-toggle="{{ $i }}" aria-pressed="true">
                                <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $series['color'] ?? '#7a1424' }}"></span>
                                {{ $series['name'] ?? '' }}
                            </button>
                        @endforeach
                        @if ($trendUrl)
                            <a href="{{ $trendUrl }}" class="view-all">មើលទាំងអស់ <i class="fas fa-arrow-right"></i></a>
                        @endif
                    </div>
                </div>
                <div class="d-body">
                    <div class="chart-wrap overflow-x-auto">
                        <div class="relative min-w-[720px]">
                            <svg class="h-auto w-full" viewBox="0 0 {{ $trendW }} {{ $trendH }}"
                                 preserveAspectRatio="xMidYMid meet" role="img"
                                 aria-label="ក្រាបបង្ហាញនិន្នាការស្ថិតិរយៈពេល ១២ ខែ">
                                <title>និន្នាការប្រចាំខែ</title>
                                <defs>
                                    @foreach ($trendSeries as $i => $series)
                                        <linearGradient id="trendFill{{ $i }}" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="{{ $series['color'] ?? '#7a1424' }}" stop-opacity=".26"/>
                                            <stop offset="100%" stop-color="{{ $series['color'] ?? '#7a1424' }}" stop-opacity="0"/>
                                        </linearGradient>
                                    @endforeach
                                </defs>

                                {{-- បន្ទាត់ក្រឡា + តម្លៃអ័ក្ស Y --}}
                                @for ($g = 0; $g <= $gridSteps; $g++)
                                    @php
                                        $gy = $padT + ($plotH / $gridSteps) * $g;
                                        $gValue = $trendMax * ($gridSteps - $g) / $gridSteps;
                                    @endphp
                                    <line class="grid-line {{ $g < $gridSteps ? 'dashed' : '' }}"
                                          x1="{{ $padL }}" y1="{{ round($gy, 1) }}"
                                          x2="{{ $padL + $plotW }}" y2="{{ round($gy, 1) }}"/>
                                    <text class="axis-label" x="{{ $padL - 10 }}" y="{{ round($gy, 1) + 3.5 }}"
                                          text-anchor="end">{{ number_format($gValue) }}</text>
                                @endfor

                                {{-- អ័ក្ស X --}}
                                @foreach ($chartMonths as $idx => $month)
                                    @php $labelX = $padL + ($plotW / max(1, $monthCount - 1)) * $idx; @endphp
                                    <text class="axis-label" x="{{ round($labelX, 1) }}" y="{{ $trendH - 14 }}"
                                          text-anchor="middle">{{ $khMonths[(int) $month->format('n') - 1] }}</text>
                                @endforeach
                                {{-- ខ្សែទិន្នន័យ --}}
                                @foreach ($trendSeries as $i => $series)
                                    @php
                                        $values = array_values($series['values'] ?? []);
                                        $color = $series['color'] ?? '#7a1424';
                                        $points = [];
                                        foreach ($values as $idx => $val) {
                                            $px = $padL + ($plotW / max(1, $monthCount - 1)) * $idx;
                                            $py = $padT + $plotH - ((float) $val / $trendMax) * $plotH;
                                            $points[] = [round($px, 2), round($py, 2)];
                                        }
                                        $linePath = $smoothPath($points);
                                        $areaPath = $linePath;
                                        if (count($points) > 0) {
                                            $firstPt = $points[0];
                                            $lastPt = $points[count($points) - 1];
                                            $baseY = $padT + $plotH;
                                            $areaPath .= ' L ' . $lastPt[0] . ' ' . $baseY . ' L ' . $firstPt[0] . ' ' . $baseY . ' Z';
                                        }
                                    @endphp
                                    <g class="series-group" data-series-group="{{ $i }}">
                                        <path class="area-fill" d="{{ $areaPath }}" fill="url(#trendFill{{ $i }})"/>
                                        <path class="chart-line" d="{{ $linePath }}" stroke="{{ $color }}"/>
                                        @foreach ($values as $idx => $val)
                                            @php
                                                $pt = $points[$idx] ?? [0, 0];
                                                $monthLabel = isset($chartMonths[$idx])
                                                    ? $khMonths[(int) $chartMonths[$idx]->format('n') - 1] . ' ' . $chartMonths[$idx]->format('Y')
                                                    : '';
                                            @endphp
                                            <circle class="chart-dot" cx="{{ $pt[0] }}" cy="{{ $pt[1] }}" r="4"
                                                    fill="{{ $color }}"
                                                    data-tip="{{ $series['name'] ?? '' }} · {{ number_format((float) $val) }} · {{ $monthLabel }}">
                                                <title>{{ $series['name'] ?? '' }}: {{ number_format((float) $val) }} ({{ $monthLabel }})</title>
                                            </circle>
                                        @endforeach
                                    </g>
                                @endforeach
                            </svg>
                            <div class="dash-tip" data-tip-box></div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ STUDENTS BY GENDER (DONUT) + STUDENTS BY CLASS (BARS) ============ --}}
        @if ($canStudents || !empty($classBars))
            <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">

                @if ($canStudents)
                    <section class="d-card reveal" data-chart>
                        <div class="d-head">
                            <div>
                                <h2 class="d-title">និស្សិតតាមភេទ</h2>
                                <p class="d-sub">ការបែងចែកនិស្សិតតាមភេទ · {{ number_format($totalStudents) }} នាក់</p>
                            </div>
                            <a href="{{ route('students.index') }}" class="view-all">មើលទាំងអស់ <i class="fas fa-arrow-right"></i></a>
                        </div>
                        <div class="d-body">
                            @if ($genderTotal > 0)
                                <div class="flex flex-col items-center gap-6 sm:flex-row">
                                    <div class="relative h-40 w-40 shrink-0">
                                        <svg viewBox="0 0 140 140" class="h-full w-full" role="img"
                                             aria-label="ក្រាបចិញ្ចៀននិស្សិតតាមភេទ">
                                            <circle cx="70" cy="70" r="{{ $donutR }}" fill="none" stroke="#f1f5f9" stroke-width="16"/>
                                            <g transform="rotate(-90 70 70)">
                                                @foreach ($donutSegments as $seg)
                                                    <circle class="donut-seg" cx="70" cy="70" r="{{ $donutR }}" fill="none"
                                                            stroke="{{ $seg['color'] }}" stroke-width="16"
                                                            stroke-dasharray="0 {{ round($donutC, 2) }}"
                                                            stroke-dashoffset="{{ $seg['offset'] }}"
                                                            data-dash="{{ $seg['dash'] }} {{ $seg['gap'] }}"
                                                            data-tip="{{ $seg['label'] }} · {{ $seg['value'] }} ({{ $seg['pct'] }}%)">
                                                        <title>{{ $seg['label'] }}: {{ $seg['value'] }}</title>
                                                    </circle>
                                                @endforeach
                                            </g>
                                        </svg>
                                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                                            <span class="num text-3xl font-extrabold text-slate-900" data-count="{{ $totalStudents }}">0</span>
                                            <span class="text-[10px] font-semibold uppercase tracking-[.18em] text-slate-400">Students</span>
                                        </div>
                                        <div class="dash-tip" data-tip-box></div>
                                    </div>

                                    <div class="w-full space-y-3">
                                        @foreach ($donutSegments as $seg)
                                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3">
                                                <span class="flex min-w-0 items-center gap-2.5 text-sm font-semibold text-slate-700">
                                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $seg['color'] }}"></span>
                                                    <span class="truncate">{{ $seg['label'] }}</span>
                                                </span>
                                                <span class="num shrink-0 text-sm font-bold text-slate-900">
                                                    {{ number_format($seg['value']) }}
                                                    <span class="text-xs font-semibold text-slate-400">· {{ $seg['pct'] }}%</span>
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <p class="py-8 text-center text-sm text-slate-400">មិនទាន់មានទិន្នន័យនិស្សិតទេ។</p>
                            @endif
                        </div>
                    </section>
                @endif

                @if (!empty($classBars))
                    @php
                        $barW = 700; $barH = 280;
                        $bPadL = 46; $bPadR = 18; $bPadT = 26; $bPadB = 54;
                        $bPlotW = $barW - $bPadL - $bPadR;
                        $bPlotH = $barH - $bPadT - $bPadB;
                        $barCount = max(1, count($classBars));
                        $groupW = $bPlotW / $barCount;
                        $rectW = min(52, $groupW * 0.5);
                        $gridSteps = 4;
                    @endphp
                    <section class="d-card reveal" data-chart style="transition-delay: 80ms">
                        <div class="d-head">
                            <div>
                                <h2 class="d-title">{{ $classBarsTitle }}</h2>
                                <p class="d-sub">{{ $classBarsEn }} · {{ count($classBars) }} ក្រុមធំៗ</p>
                            </div>
                            @if ($classBarsUrl)
                                <a href="{{ $classBarsUrl }}" class="view-all">មើលទាំងអស់ <i class="fas fa-arrow-right"></i></a>
                            @endif
                        </div>
                        <div class="d-body">
                            <div class="chart-wrap overflow-x-auto">
                                <div class="relative min-w-[500px]">
                                    <svg class="h-auto w-full" viewBox="0 0 {{ $barW }} {{ $barH }}"
                                         preserveAspectRatio="xMidYMid meet" role="img"
                                         aria-label="ក្រាបជួរឈរ {{ $classBarsEn }}">
                                        <title>{{ $classBarsTitle }}</title>

                                        @for ($g = 0; $g <= $gridSteps; $g++)
                                            @php
                                                $gy = $bPadT + ($bPlotH / $gridSteps) * $g;
                                                $gValue = $barMax * ($gridSteps - $g) / $gridSteps;
                                            @endphp
                                            <line class="grid-line {{ $g < $gridSteps ? 'dashed' : '' }}"
                                                  x1="{{ $bPadL }}" y1="{{ round($gy, 1) }}"
                                                  x2="{{ $bPadL + $bPlotW }}" y2="{{ round($gy, 1) }}"/>
                                            <text class="axis-label" x="{{ $bPadL - 8 }}" y="{{ round($gy, 1) + 3.5 }}"
                                                  text-anchor="end">{{ number_format($gValue) }}</text>
                                        @endfor

                                        @foreach ($classBars as $i => $bar)
                                            @php
                                                $barHeight = $barMax > 0 ? ($bar['value'] / $barMax) * $bPlotH : 0;
                                                $barX = $bPadL + $groupW * $i + (($groupW - $rectW) / 2);
                                                $barY = $bPadT + $bPlotH - $barHeight;
                                                $color = $palette[$i % count($palette)];
                                                $share = $totalStudents > 0 ? (int) round(($bar['value'] / $totalStudents) * 100) : 0;
                                            @endphp
                                            <rect class="bar-rect" x="{{ round($barX, 1) }}" y="{{ round($barY, 1) }}"
                                                  width="{{ round($rectW, 1) }}" height="{{ round(max(2, $barHeight), 1) }}" rx="7"
                                                  fill="{{ $color }}"
                                                  style="transition-delay: {{ $i * 70 }}ms"
                                                  data-tip="{{ $bar['label'] }} · {{ number_format($bar['value']) }} ({{ $share }}%)">
                                                <title>{{ $bar['label'] }}: {{ $bar['value'] }}</title>
                                            </rect>
                                            <text class="axis-label" x="{{ round($barX + $rectW / 2, 1) }}"
                                                  y="{{ round($barY - 9, 1) }}" text-anchor="middle"
                                                  font-weight="700" fill="#0f172a">{{ number_format($bar['value']) }}</text>
                                            <text class="axis-label" x="{{ round($barX + $rectW / 2, 1) }}"
                                                  y="{{ $barH - 18 }}" text-anchor="middle">
                                                {{ \Illuminate\Support\Str::limit($bar['label'], 14) }}
                                            </text>
                                        @endforeach

                                        <line x1="{{ $bPadL }}" y1="{{ $bPadT + $bPlotH }}"
                                              x2="{{ $bPadL + $bPlotW }}" y2="{{ $bPadT + $bPlotH }}"
                                              stroke="#e2e8f0" stroke-width="1"/>
                                    </svg>
                                    <div class="dash-tip" data-tip-box></div>
                                </div>
                            </div>
                        </div>
                    </section>
                @endif
            </div>
        @endif

        {{-- ============ USERS BY ROLE + SCORE STATS ============ --}}
        @if ($canUsers || $canScores)
            <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">

                @if ($canUsers)
                    <section class="d-card reveal" data-chart>
                        <div class="d-head">
                            <div>
                                <h2 class="d-title">អ្នកប្រើប្រាស់តាមតួនាទី</h2>
                                <p class="d-sub">ការបែងចែកគណនីតាមតួនាទី · {{ number_format($totalUsers) }} គណនី</p>
                            </div>
                            <a href="{{ route('admin.users.index') }}" class="view-all">មើលទាំងអស់ <i class="fas fa-arrow-right"></i></a>
                        </div>
                        <div class="d-body space-y-4">
                            @forelse ($usersByRole as $roleName => $count)
                                @php
                                    $rolePct = $totalUsers > 0 ? (int) round(($count / $totalUsers) * 100) : 0;
                                    $roleColor = $palette[$loop->index % count($palette)];
                                @endphp
                                <div>
                                    <div class="mb-1.5 flex items-center justify-between gap-3">
                                        <span class="flex min-w-0 items-center gap-2 text-[13px] font-semibold text-slate-700">
                                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $roleColor }}"></span>
                                            <span class="truncate">{{ $roleName }}</span>
                                        </span>
                                        <span class="num shrink-0 text-xs font-bold text-slate-500">
                                            {{ number_format($count) }} <span class="text-slate-400">· {{ $rolePct }}%</span>
                                        </span>
                                    </div>
                                    <div class="meter">
                                        <span class="meter-fill" data-width="{{ $rolePct }}"
                                              style="background: linear-gradient(90deg, {{ $roleColor }}, {{ $roleColor }}99)"></span>
                                    </div>
                                </div>
                            @empty
                                <p class="py-8 text-center text-sm text-slate-400">មិនទាន់មានទិន្នន័យទេ។</p>
                            @endforelse
                        </div>
                    </section>
                @endif

                @if ($canScores)
                    <section class="d-card reveal" data-chart style="transition-delay: 80ms">
                        <div class="d-head">
                            <div>
                                <h2 class="d-title">ស្ថិតិពិន្ទុនិស្សិត</h2>
                                <p class="d-sub">មធ្យមភាគ អត្រាជាប់ និងការបែងចែកនិទ្ទេស</p>
                            </div>
                            @if (!empty($scoreSummary['url']))
                                <a href="{{ $scoreSummary['url'] }}" class="view-all">មើលទាំងអស់ <i class="fas fa-arrow-right"></i></a>
                            @endif
                        </div>
                        <div class="d-body space-y-5">
                            <div class="grid grid-cols-3 gap-3">
                                <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">មធ្យមភាគ</p>
                                    <p class="num mt-1 text-xl font-extrabold text-slate-900">{{ number_format((float) $scoreSummary['average'], 1) }}</p>
                                </div>
                                <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">អត្រាជាប់</p>
                                    <p class="num mt-1 text-xl font-extrabold text-emerald-600">{{ (int) $scoreSummary['pass_rate'] }}%</p>
                                </div>
                                <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">កំណត់ត្រា</p>
                                    <p class="num mt-1 text-xl font-extrabold text-slate-900">{{ number_format((int) $scoreSummary['count']) }}</p>
                                </div>
                            </div>

                            @if (!empty($scoreSummary['grades']))
                                <div>
                                    <p class="mb-3 text-xs font-semibold text-slate-500">ការបែងចែកនិទ្ទេស</p>
                                    <div class="flex items-end gap-2 sm:gap-3">
                                        @foreach ($scoreSummary['grades'] as $i => $grade)
                                            @php
                                                $gradeBarPx = $gradeMax > 0 ? max(6, (int) round(($grade['value'] / $gradeMax) * 112)) : 6;
                                                $gradeColor = $palette[$i % count($palette)];
                                            @endphp
                                            <div class="grade-col flex-1">
                                                <span class="num text-[11px] font-bold text-slate-700">{{ $grade['value'] }}</span>
                                                <span class="grade-track">
                                                    <span class="grade-bar" data-height="{{ $gradeBarPx }}px"
                                                          style="background: linear-gradient(180deg, {{ $gradeColor }}, {{ $gradeColor }}aa); transition-delay: {{ $i * 60 }}ms"></span>
                                                </span>
                                                <span class="text-[11px] font-semibold text-slate-500">{{ $grade['label'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <p class="py-4 text-center text-sm text-slate-400">មិនទាន់មានពិន្ទុទេ។</p>
                            @endif
                        </div>
                    </section>
                @endif
            </div>
        @endif

        {{-- ============ RECENT USERS + QUICK LINKS ============ --}}
        @if ($canUsers || !empty($quickLinks))
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

                @if ($canUsers)
                    <section class="d-card reveal lg:col-span-2">
                        <div class="d-head">
                            <div>
                                <h2 class="d-title">អ្នកប្រើប្រាស់ថ្មីៗ</h2>
                                <p class="d-sub">គណនីចុងក្រោយៗដែលបានបង្កើតក្នុងប្រព័ន្ធ</p>
                            </div>
                            <a href="{{ route('admin.users.index') }}" class="view-all">មើលទាំងអស់ <i class="fas fa-arrow-right"></i></a>
                        </div>
                        @if ($recentUsers->isNotEmpty())
                            <div class="dash-scroll max-h-[24rem] overflow-y-auto py-1">
                                @foreach ($recentUsers as $user)
                                    <div class="recent-row">
                                        <div class="relative shrink-0">
                                            @if ($user->profile_picture)
                                                <img src="{{ asset('storage/' . $user->profile_picture) }}" alt="{{ $user->username }}"
                                                     class="h-10 w-10 rounded-full object-cover ring-2 ring-[#d9a521]/50">
                                            @else
                                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-[#f7d582] to-[#d9a521] text-xs font-extrabold text-[#3b0a12]">
                                                    {{ strtoupper(mb_substr($user->username ?? 'U', 0, 2)) }}
                                                </div>
                                            @endif
                                            <span class="absolute -bottom-0.5 -right-0.5 h-3.5 w-3.5 rounded-full border-2 border-white {{ $user->is_active ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-bold text-slate-900">{{ $user->username }}</p>
                                            <p class="truncate text-xs text-slate-400">{{ $user->email }}</p>
                                        </div>
                                        <span class="hidden shrink-0 rounded-full bg-rose-50 px-3 py-1 text-[11px] font-bold text-[#7a1424] ring-1 ring-inset ring-rose-100 sm:inline-flex">
                                            {{ $user->role->role_name ?? 'N/A' }}
                                        </span>
                                        <span class="num hidden w-20 shrink-0 text-right text-xs text-slate-400 md:block">
                                            {{ $user->created_at ? $user->created_at->format('d/m/Y') : '—' }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                                <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[#fdf6e0] text-[#a97c0f]">
                                    <i class="fas fa-users"></i>
                                </div>
                                <p class="text-sm text-slate-500">មិនទាន់មានអ្នកប្រើប្រាស់ទេ។</p>
                            </div>
                        @endif
                    </section>
                @endif

                @if (!empty($quickLinks))
                    <section class="d-card reveal" style="transition-delay: 120ms">
                        <div class="d-head">
                            <div>
                                <h2 class="d-title">ផ្លូវកាត់</h2>
                                <p class="d-sub">ចូលរហ័សទៅកាន់ទំព័រសំខាន់ៗ</p>
                            </div>
                        </div>
                        <div class="d-body space-y-2.5">
                            @foreach ($quickLinks as $link)
                                <a href="{{ $link['url'] }}" class="quick-tile">
                                    <span class="quick-icon"><i class="fas {{ $link['icon'] }}"></i></span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-bold text-slate-900">{{ $link['label'] }}</span>
                                        <span class="block truncate text-[11px] uppercase tracking-wide text-slate-400">{{ $link['en'] }}</span>
                                    </span>
                                    <i class="fas fa-chevron-right ml-auto text-[10px] text-slate-300"></i>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        @endif

        {{-- ============ FOOTER NOTE ============ --}}
        <p class="px-1 pb-1 text-center text-[11px] text-slate-400">
            ធ្វើបច្ចុប្បន្នភាព៖ {{ $today->format('d/m/Y · H:i') }}
        </p>

    </div>
</div>

<script>
(function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- reveal ពេលរំកិលចុះ ---------- */
    function markVisible(el) {
        el.classList.add('in');
        if (el.hasAttribute('data-chart')) {
            el.classList.add('is-ready');
        }
        /* ដក delay ចេញ ក្រោយបង្ហាញរួច ដើម្បីកុំឱ្យ hover យឺត */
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
    }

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

    /* ---------- ក្រាប៖ កំណត់ប្រវែងខ្សែ / ចិញ្ចៀន / progress / ជួរឈរនិទ្ទេស ---------- */
    function prepareCharts() {
        document.querySelectorAll('.chart-line').forEach(function (path) {
            if (typeof path.getTotalLength !== 'function') return;
            path.style.setProperty('--len', Math.ceil(path.getTotalLength()));
        });
        document.querySelectorAll('.donut-seg').forEach(function (seg, index) {
            var dash = seg.getAttribute('data-dash');
            if (!dash) return;
            setTimeout(function () { seg.style.strokeDasharray = dash; }, 200 + index * 90);
        });
        document.querySelectorAll('.meter-fill').forEach(function (bar) {
            bar.style.width = (bar.getAttribute('data-width') || 0) + '%';
        });
        document.querySelectorAll('.grade-bar').forEach(function (bar) {
            bar.style.height = (bar.getAttribute('data-height') || 0);
        });
    }
    requestAnimationFrame(prepareCharts);

    /* ---------- បង្ហាញ / លាក់ខ្សែក្នុងក្រាប ---------- */
    document.querySelectorAll('[data-series-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-series-toggle');
            var group = document.querySelector('[data-series-group="' + id + '"]');
            if (!group) return;
            var isOff = group.classList.toggle('is-off');
            btn.classList.toggle('is-off', isOff);
            btn.setAttribute('aria-pressed', isOff ? 'false' : 'true');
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
@endsection
