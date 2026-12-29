@extends('layouts.app')

@section('title', 'វត្តមាននិស្សិត')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Serif+Khmer:wght@600;700&family=Playfair+Display:wght@600;700&display=swap');

    :root {
        --m-900:#3b0a12; --m-800:#5a0f1b; --m-700:#7a1424; --m-600:#9a1b2f; --m-100:#fbe9ec; --m-50:#fdf4f5;
        --gold:#d9a521; --gold-dark:#a97c0f; --gold-soft:#fdf6e0;
    }
    .bk-page { background:#faf6f6; }
    .font-display { font-family:'Playfair Display', Georgia, 'Noto Serif Khmer', serif; line-height:1.6; }

    /* Header */
    .bk-hero { position:relative; overflow:hidden; background:linear-gradient(120deg,var(--m-900),var(--m-800) 55%,var(--m-700)); }
    .bk-stripes { position:absolute; inset:0; pointer-events:none; background-image:repeating-linear-gradient(45deg,rgba(255,255,255,.045) 0 2px,transparent 2px 14px); }
    .bk-circle { position:absolute; border:2px dashed rgba(217,165,33,.4); border-radius:9999px; pointer-events:none; }
    .bk-dot { position:absolute; width:.75rem; height:.75rem; border-radius:9999px; background:var(--gold); pointer-events:none; }
    .bk-hero-badge { display:inline-block; border:1px solid var(--gold); border-radius:9999px; color:#f3d27a; padding:.25rem .875rem; font-size:.75rem; font-weight:700; }

    /* Cards */
    .bk-card { overflow:hidden; border:1px solid #efe3e5; border-radius:1rem; background:#fff; box-shadow:0 4px 16px rgba(59,10,18,.06); }
    .bk-card::before { content:""; display:block; height:4px; background:linear-gradient(90deg,var(--m-800),var(--gold)); }
    .bk-card-head { display:flex; align-items:center; gap:.875rem; background:var(--m-50); border-bottom:1px solid #f3e8ea; }
    .bk-tile { display:flex; flex:none; align-items:center; justify-content:center; width:2.75rem; height:2.75rem; border-radius:.75rem; background:var(--m-100); color:var(--m-700); }
    .bk-tile-gold { background:var(--gold-soft); color:var(--gold-dark); }
    .bk-code { display:inline-block; border-radius:.375rem; background:var(--m-100); color:var(--m-800); padding:.125rem .5rem; font-family:ui-monospace,monospace; font-size:.75rem; font-weight:700; }

    /* Buttons */
    .bk-btn { display:inline-flex; align-items:center; justify-content:center; min-height:2.75rem; border:0; border-radius:.75rem; padding:.625rem 1.25rem; font-size:.875rem; font-weight:700; cursor:pointer; }
    .bk-btn-gold { background:linear-gradient(135deg,#f0c24a,var(--gold)); color:var(--m-900); box-shadow:0 4px 10px rgba(169,124,15,.25); transition:transform .2s; }
    .bk-btn-gold:hover { transform:translateY(-.25rem); }
    .bk-icon { display:inline-flex; align-items:center; justify-content:center; width:2.75rem; height:2.75rem; border:0; border-radius:.75rem; cursor:pointer; transition:background-color .15s,color .15s; }
    .bk-icon-view { background:var(--m-700); color:#fff; }
    .bk-icon-view:hover { background:var(--m-800); color:#fff; }
    .bk-icon-delete { background:#f1f5f9; color:#475569; }
    .bk-icon-delete:hover { background:#e11d48; color:#fff; }
    .bk-btn:focus-visible, .bk-icon:focus-visible { outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }

    /* Inputs */
    .bk-input { display:block; width:100%; min-height:2.75rem; margin-top:.375rem; border:1px solid #e2e8f0; border-radius:.75rem; background-color:#f8fafc; padding:.5rem .875rem; font-size:.875rem; font-weight:400; color:#1e293b; outline:none; }
    .bk-input:focus { border-color:var(--m-600); background-color:#fff; box-shadow:0 0 0 4px rgba(154,27,47,.12); }
    select.bk-input { -webkit-appearance:none; appearance:none; border:1.5px solid #e3c4ca; color:var(--m-700); padding-right:2.75rem; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%237a1424' stroke-width='2'%3E%3Cpath d='M6 8l4 4 4-4'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right .85rem center; background-size:1.1rem; }

    /* Table */
    .bk-table { width:100%; min-width:42rem; border-collapse:collapse; text-align:left; font-size:.875rem; }
    .bk-table thead th { border-bottom:2px solid var(--gold); background:var(--m-50); color:var(--m-800); padding:.875rem 1rem; white-space:nowrap; }
    .bk-table tbody td { border-bottom:1px solid #f3e8ea; padding:.75rem 1rem; }
    .bk-table tbody tr:hover { background:var(--m-50); }

    /* Status pills */
    .bk-pill { display:inline-block; border:1px solid; border-radius:9999px; padding:.25rem .875rem; font-size:.75rem; font-weight:700; white-space:nowrap; }
    .bk-pill-active { border-color:#a7f3d0; background:#ecfdf5; color:#047857; }
    .bk-pill-inactive { border-color:#fecdd3; background:#fff1f2; color:#be123c; }

    /* Pagination */
    .bk-pager { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem; padding:1rem; font-size:.875rem; color:#475569; }
    .bk-pager[hidden] { display:none; }
    .bk-size { display:inline-flex; align-items:center; gap:.5rem; font-weight:600; color:var(--m-900); }
    select.bk-size-select { -webkit-appearance:none; appearance:none; min-height:2.5rem; border:1.5px solid #e3c4ca; border-radius:.75rem; background-color:#fff; color:var(--m-700); font-weight:700; padding:.375rem 2.25rem .375rem .875rem; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%237a1424' stroke-width='2'%3E%3Cpath d='M6 8l4 4 4-4'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right .65rem center; background-size:1.1rem; }
    select.bk-size-select:focus { border-color:var(--m-600); outline:none; box-shadow:0 0 0 4px rgba(154,27,47,.12); }
    .bk-pages { display:flex; flex-wrap:wrap; align-items:center; gap:.25rem; }
    .bk-page-btn { min-width:2.5rem; height:2.5rem; border:1px solid #efe3e5; border-radius:.75rem; background:#fff; color:var(--m-700); padding:0 .625rem; font-weight:700; cursor:pointer; }
    .bk-page-btn:hover:not(:disabled) { background:var(--m-100); }
    .bk-page-btn[aria-current="page"] { border-color:var(--gold); background:linear-gradient(135deg,#f0c24a,var(--gold)); color:var(--m-900); }
    .bk-page-btn:disabled { cursor:default; opacity:.4; }
    .bk-page-btn:focus-visible { outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }

    /* Filter and search */
    .bk-page [hidden] { display:none !important; }
    .bk-filter { display:grid; gap:.75rem; margin-bottom:1rem; padding:1rem; border:1px solid #efe3e5; border-radius:1rem; background:#fff; box-shadow:0 4px 16px rgba(59,10,18,.06); }
    @media (min-width:640px) { .bk-filter { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (min-width:1024px) { .bk-filter { grid-template-columns:2fr 1fr 1fr 1fr auto; align-items:end; } }
    .bk-filter label { min-width:0; font-size:.875rem; font-weight:600; color:var(--m-900); }
    .bk-btn-clear { border:1px solid var(--m-700); background:#fff; color:var(--m-700); }
    .bk-btn-clear:hover { background:var(--m-100); }

    /* Button dropdown with search */
    .bk-dd { position:relative; }
    .bk-dd-toggle { display:flex; align-items:center; justify-content:space-between; gap:.5rem; width:100%; min-height:2.75rem; margin-top:.375rem; border:1.5px solid #e3c4ca; border-radius:.75rem; background:#fff; color:var(--m-700); padding:.5rem .875rem; font-weight:700; text-align:left; cursor:pointer; }
    .bk-dd-toggle span:first-child { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .bk-dd-menu { position:absolute; top:calc(100% + .375rem); left:0; right:0; z-index:30; min-width:15rem; border:1px solid #efe3e5; border-top:4px solid var(--gold); border-radius:.75rem; background:#fff; box-shadow:0 12px 28px rgba(59,10,18,.18); padding:.625rem; }
    @media (min-width:1024px) { .bk-filter > div:nth-of-type(n+3) .bk-dd-menu { left:auto; } }
    .bk-dd-search { display:flex; gap:.375rem; }
    .bk-dd-search input { margin-top:0; min-width:0; }
    .bk-dd-go { flex:none; border:0; border-radius:.75rem; background:var(--m-700); color:#fff; padding:0 .875rem; font-weight:700; cursor:pointer; }
    .bk-dd-go:hover { background:var(--m-800); }
    .bk-dd-option { display:block; width:100%; min-height:2.5rem; border:0; border-radius:.5rem; background:transparent; color:#1e293b; padding:.5rem .75rem; font-weight:400; text-align:left; cursor:pointer; }
    .bk-dd-option:hover { background:var(--m-50); }
    .bk-dd-option[aria-pressed="true"] { background:var(--m-100); color:var(--m-800); font-weight:700; }
    .bk-dd-note { padding:.375rem .75rem 0; font-size:.75rem; font-weight:400; color:#64748b; }
    .bk-dd-toggle:focus-visible, .bk-dd-go:focus-visible, .bk-dd-option:focus-visible { outline:3px solid rgba(154,27,47,.45); outline-offset:1px; }
</style>

<div class="bk-page min-h-screen py-4 sm:py-8">
    <div class="mx-auto max-w-8xl space-y-6 px-4 sm:px-6 lg:px-8">
        <header class="bk-hero rounded-2xl p-5 text-white shadow-lg sm:p-8">
            <div class="bk-stripes" aria-hidden="true"></div>
            <div class="bk-dot right-10 top-8" aria-hidden="true"></div>
            <div class="bk-circle -right-12 -top-16 h-52 w-52" aria-hidden="true"></div>
            <div class="bk-circle -bottom-20 right-24 h-36 w-36" aria-hidden="true"></div>
            <div class="relative">
                <span class="bk-hero-badge">ការគ្រប់គ្រងថ្នាក់រៀន</span>
                <h1 class="font-display mt-3 text-3xl font-bold sm:text-4xl">វត្តមាននិស្សិត</h1>
                <p class="mt-2 text-sm text-rose-100/90">ជ្រើសមុខវិជ្ជា និងបើកវគ្គវត្តមានថ្មី។</p>
            </div>
        </header>

        @if ($isAdmin)
            <section class="bk-card">
                <div class="bk-card-head px-4 py-4 sm:px-5">
                    <span class="bk-tile bk-tile-gold"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h8M16 18h4M14 4v4M6 10v4M12 16v4"/></svg></span>
                    <div>
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">កំណត់ចំនួនបើកវត្តមានប្រចាំថ្ងៃ</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        កំណត់សកលសម្រាប់គ្រូ តាមថ្នាក់ + មុខវិជ្ជា + ថ្ងៃ។ Admin អាចបើកលើសកម្រិតនេះបាន។
                    </p>
                    </div>
                </div>
                <form method="POST" action="{{ route('attendance.settings.daily-limit.update') }}"
                      class="flex flex-col gap-3 p-4 sm:flex-row sm:items-end sm:p-5"
                      data-swal-confirm
                      data-title="រក្សាទុកការកំណត់?"
                      data-text="ការកំណត់នេះនឹងអនុវត្តចំពោះគ្រូទាំងអស់។">
                    @csrf
                    @method('PUT')
                    <label class="text-sm font-semibold text-[#3b0a12]">
                        ចំនួនអតិបរមាក្នុងមួយថ្ងៃ
                        <select name="max_sessions_per_day" required class="bk-input sm:w-56">
                            <option value="1" @selected($sessionLimit === 1)>១ វគ្គ</option>
                            <option value="2" @selected($sessionLimit === 2)>២ វគ្គ</option>
                        </select>
                    </label>
                    <button type="submit" class="bk-btn bk-btn-gold">រក្សាទុកការកំណត់</button>
                </form>
            </section>
        @else
            <p class="rounded-xl border border-[#d9a521]/50 bg-[#fdf6e0] px-4 py-3 text-sm text-[#5a0f1b]">
                គ្រូអាចបើកវត្តមានបានអតិបរមា {{ $sessionLimit }} វគ្គក្នុងមួយថ្ងៃ សម្រាប់ថ្នាក់ និងមុខវិជ្ជានីមួយៗ។
            </p>
        @endif

        <section>
            <h2 class="font-display mb-4 text-xl font-bold text-[#3b0a12]">ថ្នាក់ និងមុខវិជ្ជាដែលទទួលខុសត្រូវ</h2>
            <div class="bk-filter" id="class-filter" role="search" hidden>
                <label>ស្វែងរក
                    <input type="search" class="bk-input" data-filter="search" autocomplete="off"
                           placeholder="ឈ្មោះ ឬកូដ ថ្នាក់ / មុខវិជ្ជា">
                </label>
                <div class="text-sm font-semibold text-[#3b0a12]">ថ្នាក់
                    <select class="bk-input" data-filter="class" autocomplete="off">
                        <option value="">ទាំងអស់</option>
                    </select>
                </div>
                <div class="text-sm font-semibold text-[#3b0a12]">មុខវិជ្ជា
                    <select class="bk-input" data-filter="course" autocomplete="off">
                        <option value="">ទាំងអស់</option>
                    </select>
                </div>
                <div class="text-sm font-semibold text-[#3b0a12]">ឆមាស
                    <select class="bk-input" data-filter="semester" autocomplete="off">
                        <option value="">ទាំងអស់</option>
                    </select>
                </div>
                <button type="button" class="bk-btn bk-btn-clear" data-filter="clear">សម្អាត</button>
            </div>
            <p id="class-filter-empty" role="status" class="mb-4 rounded-2xl border border-dashed border-[#e3c4ca] bg-white p-6 text-center text-sm text-slate-500" hidden>
                រកមិនឃើញថ្នាក់ ឬមុខវិជ្ជាដែលត្រូវនឹងការស្វែងរកទេ។
            </p>
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @forelse ($classes as $class)
                    <article class="bk-card" data-page-item="classes"
                             data-class="{{ $class->class_name }}" data-class-code="{{ $class->class_code }}">
                        <div class="bk-card-head px-4 py-4 sm:px-5">
                            <span class="bk-tile"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5-10-5zM6 11v5c3 3 9 3 12 0v-5"/></svg></span>
                            <div class="min-w-0">
                                <span class="bk-code">{{ $class->class_code }}</span>
                                <h3 class="font-display mt-2 text-xl font-bold text-[#3b0a12]">{{ $class->class_name }}</h3>
                            </div>
                        </div>
                        <div class="space-y-4 p-4 sm:p-5">
                            @forelse ($class->attendance_offerings as $offering)
                                <form method="POST" action="{{ route('attendance.sessions.store') }}"
                                      class="grid grid-cols-1 gap-3 rounded-xl border border-[#efe3e5] p-4 sm:grid-cols-2"
                                      data-swal-confirm
                                      data-title="បើកវត្តមាន?"
                                      data-offering
                                      data-course="{{ $offering->course->course_name }}"
                                      data-course-code="{{ $offering->course->course_code }}"
                                      data-semester="{{ $offering->semester->semester_name ?: 'ឆមាស ' . $offering->semester->semester_number }}"
                                      data-text="{{ $class->class_name }} · {{ $offering->course->course_name }}">
                                    @csrf
                                    <input type="hidden" name="class_id" value="{{ $class->class_id }}">
                                    <input type="hidden" name="course_id" value="{{ $offering->course_id }}">
                                    <input type="hidden" name="semester_id" value="{{ $offering->semester_id }}">
                                    <div class="sm:col-span-2">
                                        <h4 class="font-bold text-slate-800">{{ $offering->course->course_name }}</h4>
                                        <p class="text-xs text-slate-500">
                                            {{ $offering->course->course_code }} ·
                                            {{ $offering->semester->semester_name ?: 'ឆមាស ' . $offering->semester->semester_number }}
                                        </p>
                                        <p class="mt-1 text-xs text-[#8a650c]">
                                            គ្រូអាចបើកបាន {{ $sessionLimit }} វគ្គក្នុងមួយថ្ងៃ; Admin អាចបើកលើសកម្រិត។
                                        </p>
                                    </div>
                                    <label class="min-w-0 text-sm font-semibold text-[#3b0a12]">កាលបរិច្ឆេទ និងម៉ោង
                                        <input type="datetime-local" name="session_at" required
                                               value="{{ old('session_at', now()->format('Y-m-d\TH:i')) }}"
                                               class="bk-input">
                                    </label>
                                    <label class="min-w-0 text-sm font-semibold text-[#3b0a12]">នាទីកំណត់ថាយឺត
                                        <input type="number" name="late_after_minutes" min="0" max="180" required
                                               value="{{ old('late_after_minutes', 15) }}"
                                               class="bk-input">
                                    </label>
                                    <button type="submit" class="bk-btn bk-btn-gold sm:col-span-2">
                                        បើកវត្តមាន និងចុះដោយផ្ទាល់
                                    </button>
                                </form>
                            @empty
                                <p class="text-sm text-slate-500">មិនទាន់មានមុខវិជ្ជាចុះឈ្មោះក្នុងថ្នាក់នេះទេ។</p>
                            @endforelse
                        </div>
                    </article>
                @empty
                    <p class="rounded-2xl border border-dashed border-[#e3c4ca] bg-white p-8 text-center text-sm text-slate-500 lg:col-span-2">
                        មិនមានថ្នាក់ដែលគណនីនេះទទួលខុសត្រូវទេ។
                    </p>
                @endforelse
            </div>
            <div class="bk-pager mt-4 rounded-2xl border border-[#efe3e5] bg-white" data-pager="classes" hidden>
                <label class="bk-size">បង្ហាញ
                    <select class="bk-size-select" data-page-size autocomplete="off">
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </label>
                <p data-page-info aria-live="polite"></p>
                <nav class="bk-pages" data-page-buttons aria-label="ទំព័រ"></nav>
            </div>
        </section>

        <section class="bk-card">
            <div class="bk-card-head px-4 py-4 sm:px-5">
                <span class="bk-tile"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 012 2v13a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/></svg></span>
                <h2 class="font-display text-xl font-bold text-[#3b0a12]">វគ្គវត្តមានថ្មីៗ</h2>
            </div>
            @if ($sessions->isEmpty())
                <p class="p-5 text-sm text-slate-500">មិនទាន់មានវគ្គវត្តមានទេ។</p>
            @else
                <div class="overflow-x-auto">
                    <table class="bk-table">
                        <thead>
                            <tr>
                                <th>ថ្នាក់</th>
                                <th>មុខវិជ្ជា</th>
                                <th>ថ្ងៃ និងម៉ោង</th>
                                <th>ស្ថានភាព</th>
                                <th>សកម្មភាព</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sessions as $session)
                                <tr data-page-item="sessions">
                                    <td class="font-bold text-[#3b0a12]">{{ $session->classRoom?->class_name }}</td>
                                    <td>{{ $session->course?->course_name }}</td>
                                    <td class="whitespace-nowrap tabular-nums">{{ $session->session_at?->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <span class="bk-pill {{ $session->status === 'closed' ? 'bk-pill-inactive' : 'bk-pill-active' }}">
                                            {{ $session->status === 'closed' ? 'បានបិទ' : 'កំពុងបើក' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <a class="bk-icon bk-icon-view" href="{{ route('attendance.sessions.show', $session) }}" title="បើកបញ្ជី" aria-label="បើកបញ្ជី"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 9a3 3 0 100 6 3 3 0 000-6z"/></svg></a>
                                            @if ($isAdmin)
                                                <form method="POST"
                                                      action="{{ route('attendance.sessions.destroy', $session) }}"
                                                      data-swal-confirm
                                                      data-delete
                                                      data-title="លុបវគ្គនេះជាអចិន្ត្រៃយ៍?"
                                                      data-text="កំណត់ត្រាវត្តមាននិស្សិត និងកំណត់ត្រាពាក់ព័ន្ធទាំងអស់នឹងត្រូវលុប។">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="bk-icon bk-icon-delete" title="លុប" aria-label="លុប"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"/></svg></button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="bk-pager border-t border-[#f3e8ea]" data-pager="sessions" hidden>
                    <label class="bk-size">បង្ហាញ
                        <select class="bk-size-select" data-page-size autocomplete="off">
                            <option value="10">10</option>
                            <option value="20">20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </label>
                    <p data-page-info aria-live="polite"></p>
                    <nav class="bk-pages" data-page-buttons aria-label="ទំព័រ"></nav>
                </div>
            @endif
        </section>
    </div>
</div>

<script>
(() => {
    // Pagination for the class cards and the recent sessions table
    document.querySelectorAll('[data-pager]').forEach((pager) => {
        const allItems = Array.from(document.querySelectorAll(`[data-page-item="${pager.dataset.pager}"]`));
        if (!allItems.length) return;

        const size = pager.querySelector('[data-page-size]');
        const info = pager.querySelector('[data-page-info]');
        const buttons = pager.querySelector('[data-page-buttons]');
        let page = 1;

        const addButton = (label, target, { disabled = false, current = false, name = '' } = {}) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'bk-page-btn';
            button.textContent = label;
            button.disabled = disabled;
            if (current) button.setAttribute('aria-current', 'page');
            if (name) button.setAttribute('aria-label', name);
            button.addEventListener('click', () => {
                page = target;
                render();
                buttons.querySelector('[aria-current="page"]')?.focus({ preventScroll: true });
            });
            buttons.append(button);
        };

        const render = () => {
            const items = allItems.filter((item) => !item.dataset.filteredOut);
            allItems.forEach((item) => { item.hidden = true; });
            pager.hidden = !items.length;
            if (!items.length) return;

            const perPage = Number(size.value);
            const pages = Math.ceil(items.length / perPage);
            page = Math.min(Math.max(page, 1), pages);
            const start = (page - 1) * perPage;
            const end = Math.min(start + perPage, items.length);

            items.forEach((item, index) => { item.hidden = index < start || index >= end; });
            info.textContent = `បង្ហាញ ${start + 1}–${end} នៃ ${items.length}`;

            buttons.replaceChildren();
            addButton('‹', page - 1, { disabled: page === 1, name: 'ទំព័រមុន' });
            let last = 0;
            for (let number = 1; number <= pages; number++) {
                // Show the first, the last and the pages next to the current one
                if (number !== 1 && number !== pages && Math.abs(number - page) > 1) continue;
                if (number - last > 1) buttons.append('…');
                addButton(number, number, { current: number === page });
                last = number;
            }
            addButton('›', page + 1, { disabled: page === pages, name: 'ទំព័របន្ទាប់' });
        };

        size.addEventListener('change', () => { page = 1; render(); });
        pager.addEventListener('refilter', () => { page = 1; render(); });
        render();
    });
})();
</script>

<script>
(() => {
    // Search and filter for the class and course cards
    const panel = document.getElementById('class-filter');
    const cards = Array.from(document.querySelectorAll('[data-page-item="classes"]'));
    if (!panel || !cards.length) return;

    const field = (name) => panel.querySelector(`[data-filter="${name}"]`);
    const search = field('search');
    const selects = { class: field('class'), course: field('course'), semester: field('semester') };
    const empty = document.getElementById('class-filter-empty');
    const pager = document.querySelector('[data-pager="classes"]');
    const clean = (text) => text.normalize('NFC').toLowerCase().trim();
    const offerings = Array.from(document.querySelectorAll('[data-offering]'));

    const fill = (select, values) => {
        [...new Set(values)].sort((a, b) => a.localeCompare(b, 'km')).forEach((value) => {
            select.add(new Option(value, value));
        });
    };
    fill(selects.class, cards.map((card) => card.dataset.class));
    fill(selects.course, offerings.map((form) => form.dataset.course));
    fill(selects.semester, offerings.map((form) => form.dataset.semester));

    const LIMIT = 5;
    const dropdowns = [];
    const make = (tag, className, text = '') => {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = text;
        if (tag === 'button') element.type = 'button';
        return element;
    };

    // Turns a select into a button dropdown with a search box that shows 5 results
    const enhance = (select) => {
        const name = select.parentElement.firstChild.textContent.trim();
        const box = make('div', 'bk-dd');
        const toggle = make('button', 'bk-dd-toggle');
        const current = make('span', '');
        const menu = make('div', 'bk-dd-menu');
        const bar = make('div', 'bk-dd-search');
        const input = make('input', 'bk-input');
        const go = make('button', 'bk-dd-go', 'ស្វែងរក');
        const list = make('div', 'mt-2');
        const note = make('p', 'bk-dd-note');

        input.type = 'search';
        input.autocomplete = 'off';
        input.placeholder = 'ស្វែងរក' + name;
        input.setAttribute('aria-label', 'ស្វែងរក' + name);
        note.setAttribute('aria-live', 'polite');
        toggle.append(current, make('span', '', '▾'));
        toggle.setAttribute('aria-expanded', 'false');
        bar.append(input, go);
        menu.append(bar, list, note);
        menu.hidden = true;
        box.append(toggle, menu);
        select.hidden = true;
        select.after(box);

        const sync = () => {
            current.textContent = select.options[select.selectedIndex].text;
            toggle.setAttribute('aria-label', `${name}: ${current.textContent}`);
        };
        const close = () => {
            menu.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        };
        const option = (item) => {
            const button = make('button', 'bk-dd-option', item.text);
            button.setAttribute('aria-pressed', String(item.value === select.value));
            button.addEventListener('click', () => {
                select.value = item.value;
                sync();
                close();
                toggle.focus();
                select.dispatchEvent(new Event('change'));
            });
            return button;
        };
        const show = () => {
            const [all, ...rest] = Array.from(select.options);
            const found = rest.filter((item) => clean(item.text).includes(clean(input.value)));
            list.replaceChildren(option(all), ...found.slice(0, LIMIT).map(option));
            note.textContent = !found.length
                ? 'រកមិនឃើញ'
                : `បង្ហាញ ${Math.min(found.length, LIMIT)} នៃ ${found.length}`
                    + (found.length > LIMIT ? ' · វាយដើម្បីស្វែងរកបន្ថែម' : '');
        };

        toggle.addEventListener('click', () => {
            const opening = menu.hidden;
            dropdowns.forEach((dropdown) => dropdown.close());
            if (!opening) return;
            input.value = '';
            show();
            menu.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
            input.focus();
        });
        go.addEventListener('click', show);
        input.addEventListener('input', show);
        input.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            show();
        });
        box.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            close();
            toggle.focus();
        });
        // Close when the click or the keyboard focus moves outside
        document.addEventListener('click', (event) => {
            if (!event.composedPath().includes(box)) close();
        });
        box.addEventListener('focusout', (event) => {
            if (event.relatedTarget && !box.contains(event.relatedTarget)) close();
        });

        sync();
        dropdowns.push({ sync, close });
    };
    Object.values(selects).forEach(enhance);

    const apply = () => {
        const words = clean(search.value).split(/\s+/).filter(Boolean);
        let found = 0;

        cards.forEach((card) => {
            const forms = Array.from(card.querySelectorAll('[data-offering]'));
            const classText = `${card.dataset.class} ${card.dataset.classCode}`;
            const classOk = !selects.class.value || card.dataset.class === selects.class.value;
            const matches = (text) => words.every((word) => clean(text).includes(word));

            // Show only the courses inside the card that match
            let shown = 0;
            forms.forEach((form) => {
                const ok = (!selects.course.value || form.dataset.course === selects.course.value)
                    && (!selects.semester.value || form.dataset.semester === selects.semester.value)
                    && matches(`${classText} ${form.dataset.course} ${form.dataset.courseCode}`);
                form.hidden = !ok;
                if (ok) shown++;
            });

            const emptyClassOk = !forms.length && !selects.course.value && !selects.semester.value && matches(classText);
            const visible = classOk && (shown > 0 || emptyClassOk);
            card.dataset.filteredOut = visible ? '' : '1';
            if (visible) found++;
        });

        empty.hidden = found > 0;
        pager?.dispatchEvent(new Event('refilter'));
    };

    search.addEventListener('input', apply);
    Object.values(selects).forEach((select) => select.addEventListener('change', apply));
    field('clear').addEventListener('click', () => {
        search.value = '';
        Object.values(selects).forEach((select) => { select.value = ''; });
        dropdowns.forEach((dropdown) => dropdown.sync());
        apply();
        search.focus();
    });

    panel.hidden = false;
    apply();
})();
</script>

<script>
(() => {
    const SWAL_SRC = 'https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js';

    // Resolves with window.Swal, or null if the library cannot load.
    const swalReady = new Promise((resolve) => {
        if (window.Swal) return resolve(window.Swal);

        let script = document.querySelector(`script[src="${SWAL_SRC}"]`);
        if (!script) {
            script = document.createElement('script');
            script.src = SWAL_SRC;
            document.head.append(script);
        }
        const done = () => resolve(window.Swal || null);
        script.addEventListener('load', done);
        script.addEventListener('error', done);
        window.setTimeout(done, 5000);
    });

    const notify = async (icon, title, text) => {
        const Swal = await swalReady;
        if (!Swal) {
            window.alert(`${title}\n${text}`);
            return;
        }
        await Swal.fire({ icon, title, text, confirmButtonText: 'យល់ព្រម', confirmButtonColor: '#7a1424' });
    };

    const ask = async (title, text, isDelete) => {
        const Swal = await swalReady;
        if (!Swal) return window.confirm(`${title}\n${text}`);

        const result = await Swal.fire({
            icon: 'warning',
            title,
            text,
            showCancelButton: true,
            confirmButtonText: isDelete ? 'លុប' : 'យល់ព្រម',
            cancelButtonText: 'បោះបង់',
            confirmButtonColor: isDelete ? '#9a1b2f' : '#7a1424',
            cancelButtonColor: '#64748b',
            reverseButtons: true,
            focusCancel: isDelete,
        });
        return result.isConfirmed;
    };

    let asking = false;

    document.querySelectorAll('form[data-swal-confirm]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (asking) return;
            asking = true;

            if (await ask(form.dataset.title, form.dataset.text, 'delete' in form.dataset)) {
                // Stays locked so the form cannot be sent twice.
                form.submit();
                return;
            }
            asking = false;
        });
    });

    // Unlock again if the browser restores this page with the Back button.
    window.addEventListener('pageshow', () => { asking = false; });

    const success = @json(session('success'));
    const failure = @json(session('error'));
    const invalid = @json($errors->first());

    (async () => {
        if (success) await notify('success', 'ជោគជ័យ', success);
        if (failure) await notify('error', 'មានបញ្ហា', failure);
        if (invalid) await notify('error', 'ទិន្នន័យមិនត្រឹមត្រូវ', invalid);
    })();
})();
</script>
@endsection