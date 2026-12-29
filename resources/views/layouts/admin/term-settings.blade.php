@extends('layouts.app')
@section('title', 'ឆ្នាំសិក្សា និងថ្លៃសិក្សា · Term Settings')

@section('content')
@php
    $termByPeriod = ($selected?->terms ?? collect())->keyBy('period');
    $priceMap = [];
    foreach (($selected?->terms ?? collect()) as $termRow) {
        foreach ($termRow->prices as $price) {
            $key = $price->target_type === 'all' ? 'all' : $price->target_type.':'.$price->target_id;
            $priceMap[$key][$termRow->period] = (float) $price->amount;
        }
    }
    $startTab = old('grace_days') !== null ? 'access'
        : (old('name') !== null ? 'years'
        : (old('terms') !== null || request()->has('year') ? 'terms' : null));
@endphp
<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .ts { font-family:'Kantumruy Pro',sans-serif; background:#f6f3f4; color:#2b1419; min-height:100vh; padding:1.5rem 1rem; line-height:1.6; }
    .ts-wrap { max-width:95rem; margin:0 auto; display:grid; gap:1.25rem; }
    .ts-wrap > * { min-width:0; }
    .ts [hidden] { display:none !important; }
    .ts-hero { padding:2rem; border-radius:1.5rem; color:#fff; background:linear-gradient(115deg,#35080f,#6d1121 60%,#971d33); box-shadow:0 18px 36px -18px rgba(90,15,27,.6); }
    .ts-bar { display:flex; gap:.5rem; overflow-x:auto; padding:.4rem; background:#fff; border:1px solid #efe7e9; border-radius:1.1rem; }
    .ts-bar button { flex:1 0 auto; padding:.65rem 1.1rem; border-radius:.8rem; font-size:.875rem; font-weight:600; color:#806a70; white-space:nowrap; }
    .ts-bar button[aria-pressed="true"] { background:linear-gradient(115deg,#5a0f1b,#8a182c); color:#fff; }
    .ts-card { background:#fff; border:1px solid #efe7e9; border-radius:1.4rem; padding:1.5rem; box-shadow:0 10px 30px -22px rgba(90,15,27,.45); display:grid; gap:1rem; align-content:start; min-width:0; }
    .ts-grid { display:grid; gap:1rem; grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr)); }
    .ts-box { background:#faf7f8; border:1px solid #efe7e9; border-radius:1rem; padding:1rem; display:grid; gap:.7rem; align-content:start; }
    .ts-input { width:100%; margin-top:.3rem; padding:.6rem .8rem; font-size:.875rem; font-weight:400; border:1.5px solid #e6dcdf; border-radius:.75rem; background:#fff; }
    .ts-scroll { overflow:auto; max-height:28rem; border:1px solid #efe7e9; border-radius:1rem; }
    .ts th { position:sticky; top:0; background:#faf3f4; padding:.75rem; color:#5a0f1b; text-align:left; }
    .ts td { padding:.55rem .75rem; border-top:1px solid #f1eaec; }
    .ts-btn { justify-self:end; padding:.75rem 1.4rem; border-radius:.8rem; font-size:.875rem; font-weight:700; color:#fff; background:#7a1424; }
    .ts-gold { background:linear-gradient(135deg,#f0c24a,#d9a521); color:#3b0a12; }
    .ts input[type=checkbox] { width:1.15rem; height:1.15rem; accent-color:#7a1424; }
    .ts :is(button,a,input):focus-visible { outline:3px solid #d9a521; outline-offset:2px; }
</style>

<div class="ts">
<div class="ts-wrap">
    <header class="ts-hero">
        <p class="text-sm text-amber-200">រដ្ឋបាល · ការកំណត់ឆមាស</p>
        <h1 class="text-2xl font-bold sm:text-3xl">ឆ្នាំសិក្សា និងថ្លៃសិក្សា</h1>
        <p class="mt-1 text-sm text-rose-100">ការកែឆមាស ឬតម្លៃនៅទីនេះ មិនប៉ះពាល់វិក្កយបត្រចាស់ទេ។</p>
    </header>

    @if (session('success'))
        <div role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <nav class="ts-bar">
        <button type="button" data-tab="years">ឆ្នាំសិក្សា</button>
        @if ($selected)<button type="button" data-tab="terms">ឆមាស និងថ្លៃ · {{ $selected->name }}</button>@endif
        <button type="button" data-tab="access">ថ្ងៃអនុគ្រោះ និងរំលឹក</button>
    </nav>

    <section class="ts-card" data-panel="years">
        <div class="ts-grid">
            @forelse ($years as $year)
                <div class="ts-box" style="{{ $selected && $selected->year_id === $year->year_id ? 'border:2px solid #7a1424' : '' }}">
                    <div class="flex items-center justify-between gap-2">
                        <b class="text-lg">{{ $year->name }}</b>
                        <span class="text-xs text-slate-500">{{ $year->terms->count() }} ឆមាស</span>
                    </div>
                    <a class="text-sm font-bold text-[#7a1424] underline" href="{{ route('admin.terms.index', ['year' => $year->year_id]) }}">កំណត់ឆមាស និងថ្លៃ</a>
                    @if ($year->is_current)
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-center text-xs font-bold text-emerald-800">ឆ្នាំបច្ចុប្បន្ន</span>
                    @else
                        <form method="POST" action="{{ route('admin.terms.years.current', ['year' => $year->year_id]) }}">
                            @csrf @method('PUT')
                            <button type="submit" class="w-full rounded-full border border-slate-300 bg-white px-3 py-1 text-xs font-bold">កំណត់ជាបច្ចុប្បន្ន</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">មិនទាន់មានឆ្នាំសិក្សាទេ។ សូមបង្កើតឆ្នាំដំបូង។</p>
            @endforelse

            <form method="POST" action="{{ route('admin.terms.years.store') }}" class="ts-box" style="border:2px dashed #d9a521">
                @csrf
                <label class="text-sm font-bold">ឆ្នាំសិក្សាថ្មី
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="ឧ. 2026-2027" required maxlength="50" class="ts-input">
                </label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_current" value="1"> កំណត់ជាឆ្នាំបច្ចុប្បន្ន</label>
                <button type="submit" class="ts-btn ts-gold">បង្កើត</button>
            </form>
        </div>
    </section>

    @if ($selected)
        @php
            $gridRows = ['all' => 'លំនាំដើម (គ្រប់ជំនាញ)'];
            foreach ($majors as $major) {
                $gridRows['major:'.$major->major_id] = 'ជំនាញ · '.($major->major_name_kh ?: $major->major_name_en);
            }
            foreach ($classes as $class) {
                $gridRows['class:'.$class->class_id] = 'ថ្នាក់ · '.trim(($class->class_code ?? '').' '.($class->class_name ?? ''));
            }
        @endphp
        <form class="ts-card" data-panel="terms" method="POST" action="{{ route('admin.terms.years.terms', ['year' => $selected->year_id]) }}">
            @csrf
            @method('PUT')
            <div class="ts-grid">
                @foreach ($periods as $periodKey => $periodLabel)
                    @php $termRow = $termByPeriod[$periodKey] ?? null; @endphp
                    <div class="ts-box">
                        <b class="text-[#7a1424]">{{ $periodLabel }}</b>
                        <label class="text-sm">ចំនួនខែ
                            <input type="number" name="terms[{{ $periodKey }}][months]" min="1" max="24" required class="ts-input"
                                   value="{{ old('terms.'.$periodKey.'.months', $termRow?->months ?? ($periodKey === 'year' ? 12 : 6)) }}">
                        </label>
                        <label class="text-sm">ថ្ងៃចាប់ផ្តើម
                            <input type="date" name="terms[{{ $periodKey }}][start_date]" required class="ts-input"
                                   value="{{ old('terms.'.$periodKey.'.start_date', $termRow?->start_date?->toDateString()) }}">
                        </label>
                        <label class="text-sm">ថ្ងៃបញ្ចប់
                            <input type="date" name="terms[{{ $periodKey }}][end_date]" required class="ts-input"
                                   value="{{ old('terms.'.$periodKey.'.end_date', $termRow?->end_date?->toDateString()) }}">
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="terms[{{ $periodKey }}][is_active]" value="1"
                                   @checked(old('terms.'.$periodKey.'.is_active', $termRow?->is_active ?? true))> សកម្ម
                        </label>
                    </div>
                @endforeach
            </div>

            <h2 class="text-lg font-bold">តម្លៃតាមជំនាញ / ថ្នាក់ (USD)</h2>
            <p class="text-xs text-slate-500">ទុកទំនេរ = ប្រើតម្លៃលំនាំដើម ឬតម្លៃតាមជំនាញ។</p>
            <input id="priceSearch" type="search" class="ts-input" placeholder="ស្វែងរកជំនាញ ឬថ្នាក់" aria-label="ស្វែងរកជំនាញ ឬថ្នាក់">
            <div class="ts-scroll">
                <table class="w-full min-w-[40rem] text-sm">
                    <thead>
                        <tr><th>ជំនាញ / ថ្នាក់</th>@foreach ($periods as $periodLabel)<th>{{ $periodLabel }}</th>@endforeach</tr>
                    </thead>
                    <tbody id="priceRows">
                        @foreach ($gridRows as $rowKey => $rowLabel)
                            <tr>
                                <td class="font-semibold">{{ $rowLabel }}</td>
                                @foreach ($periods as $periodKey => $periodLabel)
                                    <td>
                                        <input type="number" step="0.01" min="0" max="999999.99" placeholder="—" class="ts-input tabular-nums"
                                               name="prices[{{ $rowKey }}][{{ $periodKey }}]"
                                               value="{{ old('prices.'.$rowKey.'.'.$periodKey, $priceMap[$rowKey][$periodKey] ?? '') }}"
                                               aria-label="{{ $rowLabel }} · {{ $periodLabel }}">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="submit" class="ts-btn ts-gold">រក្សាទុកឆមាស និងថ្លៃ</button>
        </form>
    @endif

    <form class="ts-card" data-panel="access" method="POST" action="{{ route('admin.terms.access-settings') }}">
        @csrf
        @method('PUT')
        <div class="ts-grid">
            <label class="text-sm font-semibold">ថ្ងៃអនុគ្រោះ (ក្រោយផុតរយៈពេលបានបង់)
                <input type="number" name="grace_days" min="0" max="60" required value="{{ old('grace_days', $graceDays) }}" class="ts-input">
            </label>
            <label class="text-sm font-semibold">រំលឹកតាម Telegram មុនផុតកំណត់ (ថ្ងៃ)
                <input type="number" name="reminder_days_before" min="0" max="60" required value="{{ old('reminder_days_before', $reminderDays) }}" class="ts-input">
            </label>
        </div>
        <p class="text-xs text-slate-500">លំនាំដើម 7 ថ្ងៃ។ ដំណើរការរាល់ថ្ងៃដោយ <code>php artisan tuition:access-reminders</code></p>
        <button type="submit" class="ts-btn">រក្សាទុក</button>
    </form>
</div>
</div>

<script>
(function () {
    const root = document.querySelector('.ts');
    const tabs = Array.from(root.querySelectorAll('[data-tab]'));
    const names = tabs.map(t => t.dataset.tab);

    /* បើកមួយ បិទមួយ */
    function show(name) {
        tabs.forEach(t => t.setAttribute('aria-pressed', String(t.dataset.tab === name)));
        root.querySelectorAll('[data-panel]').forEach(p => p.hidden = p.dataset.panel !== name);
        try { sessionStorage.setItem('tsTab', name); } catch (e) {}
    }
    tabs.forEach(t => t.addEventListener('click', () => show(t.dataset.tab)));

    let start = @json($startTab);
    try { start = start || sessionStorage.getItem('tsTab'); } catch (e) {}
    show(names.includes(start) ? start : (names.includes('terms') ? 'terms' : 'years'));

    document.getElementById('priceSearch')?.addEventListener('input', e => {
        const q = e.target.value.trim().toLowerCase();
        root.querySelectorAll('#priceRows tr').forEach(row => {
            row.hidden = !row.cells[0].textContent.toLowerCase().includes(q);
        });
    });
})();
</script>
@endsection