@extends('layouts.app')

@section('title', 'ពិន្ទុរបស់ខ្ញុំ')

@section('content')
@include('layouts.student._ui')

@php
    $activeFilters = ($semesterId ? 1 : 0) + ($academicYear !== '' ? 1 : 0) + ($yearLevel ? 1 : 0);

    $summaryCards = [
        ['label' => 'មុខវិជ្ជា', 'en' => 'Subjects', 'value' => number_format((int) ($summary['count'] ?? 0)), 'icon' => 'fa-book-open', 'accent' => '#7a1424', 'bg' => '#fbe9ec', 'meta' => 'នៃ ' . number_format((int) ($summary['total'] ?? 0)) . ' មុខវិជ្ជា'],
        ['label' => 'មធ្យមភាគ', 'en' => 'Average score', 'value' => number_format((float) ($summary['average'] ?? 0), 2), 'icon' => 'fa-chart-simple', 'accent' => '#d9a521', 'bg' => '#fdf6e0', 'meta' => 'ពិន្ទុសរុបមធ្យម'],
        ['label' => 'GPA មធ្យម', 'en' => 'Average GPA', 'value' => number_format((float) ($summary['gpa'] ?? 0), 2), 'icon' => 'fa-award', 'accent' => '#0f9d8f', 'bg' => '#e3f6f3', 'meta' => 'មាត្រដ្ឋាន ៤.០០'],
        ['label' => 'ជាប់ / ធ្លាក់', 'en' => 'Pass / Fail', 'value' => (int) ($summary['passed'] ?? 0) . ' / ' . (int) ($summary['failed'] ?? 0), 'icon' => 'fa-circle-check', 'accent' => '#6366f1', 'bg' => '#eef0ff', 'meta' => 'អត្រាជាប់ ' . (int) ($summary['pass_rate'] ?? 0) . '%'],
    ];
@endphp

<div class="min-h-screen px-4 py-6 sm:px-6 lg:px-8">
    <div class="st-shell">
        <div class="st-grid">

            {{-- ============ HERO ============ --}}
            <section class="st-hero st-reveal">
                <div class="st-ring" aria-hidden="true"></div>
                <div class="relative z-10 grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                    <div class="min-w-0">
                        <span class="st-chip">
                            <span class="st-dot"></span>
                            លទ្ធផលសិក្សា · My scores
                        </span>
                        <h1 class="mt-4 text-[1.6rem] font-extrabold leading-tight tracking-tight sm:text-[2.05rem]">
                            ពិន្ទុរបស់ខ្ញុំ
                        </h1>
                        <p class="mt-2 text-sm leading-relaxed text-rose-100/85">
                            {{ $student->s_name_kh ?: $student->s_name_en }} · {{ $student->student_code }}
                            @if ($activeFilters)
                                <span class="ml-2 rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-bold text-[#f6d98a]">{{ $activeFilters }} តម្រង</span>
                            @endif
                        </p>
                    </div>

                    <div class="st-glass text-center">
                        <span class="st-cap">មធ្យមភាគ · Average</span>
                        <b class="st-num mt-1 block text-3xl font-extrabold">{{ number_format((float) ($summary['average'] ?? 0), 2) }}</b>
                    </div>
                </div>
            </section>

            {{-- ============ FILTER: ឆ្នាំសិក្សា · ឆមាស · កម្រិតឆ្នាំ ============ --}}
            <section class="st-card st-noprint st-reveal">
                <div class="st-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="st-tile" style="background:#fdf6e0; color:#a97c0f"><i class="fas fa-filter"></i></span>
                        <div class="min-w-0">
                            <h2 class="st-title">តម្រង (Filter)</h2>
                            <p class="st-sub">
                                តាមឆ្នាំសិក្សា · តាមឆមាស · តាមកម្រិតឆ្នាំ —
                                បង្ហាញ {{ number_format((int) ($summary['count'] ?? 0)) }} នៃ {{ number_format((int) ($summary['total'] ?? 0)) }} មុខវិជ្ជា
                            </p>
                        </div>
                    </div>
                </div>

                <form method="GET" action="{{ route('student-scores.index') }}" class="st-body grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                    <label class="block">
                        <span class="block text-[12px] font-bold text-[#3b0a12]">ឆ្នាំសិក្សា <span class="font-normal text-slate-400">· Academic year</span></span>
                        <select name="academic_year" onchange="this.form.submit()"
                                class="mt-1.5 w-full rounded-xl border border-[#e3c4ca] bg-white px-3 py-2.5 text-sm font-semibold text-[#7a1424]">
                            <option value="">ទាំងអស់ (All)</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year }}" @selected($academicYear === $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block">
                        <span class="block text-[12px] font-bold text-[#3b0a12]">ឆមាស <span class="font-normal text-slate-400">· Semester</span></span>
                        <select name="semester_id" onchange="this.form.submit()"
                                class="mt-1.5 w-full rounded-xl border border-[#e3c4ca] bg-white px-3 py-2.5 text-sm font-semibold text-[#7a1424]">
                            <option value="">ទាំងអស់ (All)</option>
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->semester_id }}" @selected((int) $semesterId === (int) $semester->semester_id)>
                                    {{ $semester->semester_name ?: ('ឆមាសទី ' . ($semester->semester_number ?? '')) }}@if ($semester->academic_year) · {{ $semester->academic_year }}@endif
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block">
                        <span class="block text-[12px] font-bold text-[#3b0a12]">កម្រិតឆ្នាំ <span class="font-normal text-slate-400">· Year level</span></span>
                        <select name="year_level" onchange="this.form.submit()"
                                class="mt-1.5 w-full rounded-xl border border-[#e3c4ca] bg-white px-3 py-2.5 text-sm font-semibold text-[#7a1424]">
                            <option value="">ទាំងអស់ (All)</option>
                            @foreach ($yearLevels as $level)
                                <option value="{{ $level }}" @selected((int) $yearLevel === (int) $level)>ឆ្នាំទី {{ $level }}</option>
                            @endforeach
                        </select>
                    </label>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" class="st-btn st-btn-gold">
                            <i class="fas fa-magnifying-glass text-[12px]"></i> បង្ហាញ
                        </button>
                        @if ($activeFilters)
                            <a href="{{ route('student-scores.index') }}" class="st-btn st-btn-outline">
                                <i class="fas fa-rotate-left text-[12px]"></i> សម្អាត
                            </a>
                        @endif
                    </div>
                </form>
            </section>

            {{-- ============ KPI ============ --}}
            <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ($summaryCards as $card)
                    <div class="st-kpi st-reveal" style="--accent: {{ $card['accent'] }}; transition-delay: {{ $loop->index * 60 }}ms">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-semibold text-slate-600">{{ $card['label'] }}</p>
                                <p class="truncate text-[10.5px] uppercase tracking-[.14em] text-slate-400">{{ $card['en'] }}</p>
                            </div>
                            <span class="st-kpi-icon" style="background: {{ $card['bg'] }}; color: {{ $card['accent'] }}">
                                <i class="fas {{ $card['icon'] }}"></i>
                            </span>
                        </div>
                        <p class="st-num st-kpi-value mt-4 text-slate-900">{{ $card['value'] }}</p>
                        <div class="mt-3 flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full" style="background: {{ $card['accent'] }}"></span>
                            <span class="truncate text-[11.5px] text-slate-500">{{ $card['meta'] }}</span>
                        </div>
                    </div>
                @endforeach
            </section>

            {{-- ============ SCORES TABLE ============ --}}
            <section class="st-card st-reveal">
                <div class="st-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="st-tile" style="background:#fbe9ec; color:#7a1424"><i class="fas fa-table-list"></i></span>
                        <div class="min-w-0">
                            <h2 class="st-title">បញ្ជីពិន្ទុ (Score list)</h2>
                            <p class="st-sub">
                                @if ($academicYear !== '') ឆ្នាំសិក្សា {{ $academicYear }} · @endif
                                @if ($semesterId) ឆមាសដែលបានជ្រើស · @endif
                                @if ($yearLevel) ឆ្នាំទី {{ $yearLevel }} · @endif
                                សរុប {{ number_format($scores->total()) }} កំណត់ត្រា
                            </p>
                        </div>
                    </div>
                </div>

                <div class="st-body">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[66rem] text-left text-sm">
                            <thead class="border-b-2 border-[#d9a521] bg-rose-50 text-[#5a0f1b]">
                                <tr>
                                    <th class="px-4 py-3 text-[12px] uppercase tracking-wide">ថ្នាក់</th>
                                    <th class="px-4 py-3 text-[12px] uppercase tracking-wide">មុខវិជ្ជា</th>
                                    <th class="px-4 py-3 text-[12px] uppercase tracking-wide">ឆមាស</th>
                                    <th class="px-4 py-3 text-[12px] uppercase tracking-wide">ឆ្នាំទី</th>
                                    <th class="px-4 py-3 text-[12px] uppercase tracking-wide">វត្តមាន</th>
                                    <th class="px-4 py-3 text-[12px] uppercase tracking-wide">កិច្ចការ</th>
                                    <th class="px-4 py-3 text-[12px] uppercase tracking-wide">ពាក់កណ្ដាលឆមាស</th>
                                    <th class="px-4 py-3 text-[12px] uppercase tracking-wide">បញ្ចប់ឆមាស</th>
                                    <th class="px-4 py-3 text-[12px] uppercase tracking-wide">សរុប</th>
                                    <th class="px-4 py-3 text-[12px] uppercase tracking-wide">និទ្ទេស / GPA</th>
                                    <th class="px-4 py-3 text-[12px] uppercase tracking-wide">លទ្ធផល</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-rose-100">
                                @forelse ($scores as $score)
                                    @php $passed = (float) $score->total_score >= 60; @endphp
                                    <tr class="transition hover:bg-[#fbfcfe]">
                                        <td class="px-4 py-3">{{ $score->classes?->class_name ?: '—' }}</td>
                                        <td class="px-4 py-3 font-semibold text-[#3b0a12]">{{ $score->course?->course_name ?: '—' }}</td>
                                        <td class="px-4 py-3">
                                            <span class="font-semibold text-[#5a0f1b]">{{ $score->semester?->semester_name ?: '—' }}</span>
                                            @if ($score->semester?->academic_year)
                                                <span class="block text-[11px] text-slate-400">{{ $score->semester->academic_year }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-xs">
                                            @if ($score->classes?->year_level)
                                                <span class="st-pill st-pill-warn">ឆ្នាំទី {{ $score->classes->year_level }}</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 tabular-nums">{{ number_format((float) $score->attendance_score, 2) }}</td>
                                        <td class="px-4 py-3 tabular-nums">{{ number_format((float) $score->assignment_score, 2) }}</td>
                                        <td class="px-4 py-3 tabular-nums">{{ number_format((float) $score->midterm_score, 2) }}</td>
                                        <td class="px-4 py-3 tabular-nums">{{ number_format((float) $score->final_score, 2) }}</td>
                                        <td class="px-4 py-3 font-bold tabular-nums text-[#3b0a12]">{{ number_format((float) $score->total_score, 2) }}</td>
                                        <td class="px-4 py-3">
                                            <span class="rounded-md bg-[#fbe9ec] px-2 py-0.5 font-mono text-xs font-bold text-[#7a1424]">{{ $score->grade ?: '—' }}</span>
                                            <span class="text-xs text-slate-500">/ {{ number_format((float) $score->gpa_point, 2) }}</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="st-pill {{ $passed ? 'st-pill-ok' : 'st-pill-bad' }}">
                                                {{ $passed ? 'ជាប់' : 'ធ្លាក់' }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="px-4 py-12 text-center text-slate-500">
                                            @if ($activeFilters)
                                                រកមិនឃើញពិន្ទុតាមតម្រងនេះទេ។
                                                <a href="{{ route('student-scores.index') }}" class="font-bold text-[#7a1424] underline">សម្អាតតម្រង</a>
                                            @else
                                                មិនទាន់មានពិន្ទុដែលបានបញ្ជូនទេ។
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $scores->links() }}</div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection