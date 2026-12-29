@extends('layouts.app')

@section('title', 'ថ្នាក់រៀន')

@section('content')
<style>
    
    :root {
        --m-900:#3b0a12; --m-800:#5a0f1b; --m-700:#7a1424; --m-600:#9a1b2f;
        --m-100:#fbe9ec; --m-50:#fdf4f5;
        --gold:#d9a521; --gold-dark:#a97c0f; --gold-soft:#fdf6e0;
    }
    .page-bg { background:#faf6f6; }
    .font-display {     .font-display {
        font-family: 'Noto Serif Khmer', 'Khmer OS Battambang', serif;
    } }

    .banner { background:linear-gradient(120deg,var(--m-900),var(--m-800),var(--m-700)); position:relative; overflow:hidden; }
    .banner::before { content:""; position:absolute; inset:0; pointer-events:none;
        background:repeating-linear-gradient(135deg,rgba(255,255,255,.035) 0 2px,transparent 2px 14px); }
    .ring-deco { position:absolute; border:2px dashed rgba(217,165,33,.55); border-radius:9999px; pointer-events:none; }

    .btn-gold { background:linear-gradient(135deg,#f0c24a,#d9a521); color:var(--m-900);
        box-shadow:0 8px 18px -6px rgba(169,124,15,.55); transition:all .2s ease; }
    .btn-gold:hover { transform:translateY(-4px); }
    .btn-maroon { background:var(--m-700); color:#fff; transition:all .2s ease; }
    .btn-maroon:hover { background:var(--m-800); }
    .btn-ghost { border:1.5px solid var(--gold); color:var(--gold-dark); background:#fff; transition:all .2s ease; }
    .btn-ghost:hover { background:var(--gold-soft); }

    .stat-card { background:#fff; border:1px solid #efe3e5; border-top-width:4px; transition:all .2s ease; }
    .stat-card:hover { transform:translateY(-4px); box-shadow:0 14px 24px -12px rgba(90,15,27,.25); }

    .panel { background:#fff; border:1px solid #efe3e5; position:relative; overflow:hidden; }
    .panel::before { content:""; position:absolute; left:0; right:0; top:0; height:4px;
        background:linear-gradient(90deg,var(--m-800),var(--gold)); }
    .panel-head { background:#fdf4f5; border-bottom:1px solid #f3e8ea; }
    .icon-tile { background:linear-gradient(135deg,var(--m-700),var(--m-900)); color:#f3d27a; }

    .field { width:100%; border-radius:.75rem; border:1px solid #e2e8f0; background:#f8fafc;
        padding:.6rem .9rem; font-size:.875rem; color:#1e293b; transition:all .15s ease; }
    .field:focus { outline:none; border-color:var(--m-600); background:#fff; box-shadow:0 0 0 4px rgba(154,27,47,.12); }
    select.field, .entries-select { appearance:none; -webkit-appearance:none; padding-right:2.4rem;
        background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%237a1424' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat:no-repeat; background-position:right .8rem center; }
    .entries-select { border:1.5px solid #e3c4ca; border-radius:.75rem; color:var(--m-800); background-color:#fff;
        font-weight:600; font-size:.875rem; padding:.45rem 2.4rem .45rem .85rem; }
    .entries-select:focus { outline:none; border-color:var(--m-600); box-shadow:0 0 0 4px rgba(154,27,47,.12); }

    .data-table thead th { background:#fdf4f5; color:var(--m-800); border-bottom:2px solid var(--gold);
        font-size:.75rem; letter-spacing:.06em; text-transform:uppercase; padding:.85rem 1rem; text-align:left; white-space:nowrap; }
    .data-table tbody td { padding:.85rem 1rem; border-bottom:1px solid #f3e8ea; font-size:.875rem; color:#334155; }
    .data-table tbody tr:hover { background:#fdf4f5; }
    .code-badge { background:var(--m-100); color:var(--m-800); border-radius:.5rem; padding:.2rem .6rem; font-weight:700; font-size:.8rem; }
    .year-badge { background:var(--gold-soft); color:var(--gold-dark); border:1px solid var(--gold); border-radius:9999px; padding:.15rem .65rem; font-weight:600; font-size:.75rem; }
    .pill-ok { background:#d1fae5; color:#047857; border-radius:9999px; padding:.15rem .65rem; font-size:.75rem; font-weight:600; }
    .pill-no { background:#ffe4e6; color:#be123c; border-radius:9999px; padding:.15rem .65rem; font-size:.75rem; font-weight:600; }

    .icon-btn { display:inline-flex; height:2.1rem; width:2.1rem; align-items:center; justify-content:center; border-radius:.65rem; transition:all .15s ease; }
    .icon-view { background:var(--m-100); color:var(--m-700); }
    .icon-view:hover { background:var(--m-700); color:#fff; }
    .icon-edit { background:var(--gold-soft); color:var(--gold-dark); }
    .icon-edit:hover { background:var(--gold); color:var(--m-900); }
    .icon-del { background:#f1f5f9; color:#64748b; }
    .icon-del:hover { background:#e11d48; color:#fff; }
</style>

<div class="page-bg min-h-screen">
    <div class="mx-auto max-w-9xl px-4 py-6 sm:px-6 lg:px-8">

        {{-- Header banner --}}
        <div class="banner rounded-2xl px-6 py-8 shadow-lg sm:px-10 sm:py-10">
            <div class="ring-deco" style="width:260px;height:260px;right:-60px;top:-90px;"></div>
            <div class="ring-deco" style="width:150px;height:150px;right:70px;bottom:-70px;"></div>
            <span class="absolute right-24 top-10 h-3 w-3 rounded-full" style="background:var(--gold);"></span>

            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold"
                          style="border-color:var(--gold);color:#f3d27a;">សាកលវិទ្យាល័យ បូរីគ្រី · Bour Kry University</span>
                    <h1 class="font-display mt-4 text-3xl font-bold text-white sm:text-4xl">ថ្នាក់រៀន</h1>
                    <p class="mt-2 text-sm text-rose-100/90 sm:text-base">គ្រប់គ្រងថ្នាក់រៀន បុគ្គលិកទទួលបន្ទុក និងសិស្ស។</p>
                </div>
                @if (! $isTeacher && auth()->user()->canViewModule('staff'))
                    <a href="{{ route('classes.create') }}"
                       class="btn-gold inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3 text-sm font-bold">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
                        បន្ថែមថ្នាក់ថ្មី
                    </a>
                @endif
            </div>
        </div>

        @if (session('error'))
            <div role="alert" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        {{-- Stat cards --}}
        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="stat-card rounded-2xl p-5" style="border-top-color:var(--m-700);">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">ថ្នាក់ទាំងអស់</p>
                        <p class="font-display mt-1 text-3xl font-bold" style="color:var(--m-800);">{{ $stats['total'] }}</p>
                    </div>
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl" style="background:var(--m-100);color:var(--m-700);">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/></svg>
                    </span>
                </div>
            </div>
            <div class="stat-card rounded-2xl p-5" style="border-top-color:#1f8a70;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">មានបុគ្គលិកទទួលបន្ទុក</p>
                        <p class="font-display mt-1 text-3xl font-bold" style="color:#1f8a70;">{{ $stats['assigned'] }}</p>
                    </div>
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl" style="background:#e3f5ef;color:#1f8a70;">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                </div>
            </div>
            <div class="stat-card rounded-2xl p-5" style="border-top-color:var(--gold);">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">គ្មានបុគ្គលិកទទួលបន្ទុក</p>
                        <p class="font-display mt-1 text-3xl font-bold" style="color:var(--gold-dark);">{{ $stats['unassigned'] }}</p>
                    </div>
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl" style="background:var(--gold-soft);color:var(--gold-dark);">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
                    </span>
                </div>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('classes.index') }}" class="panel mt-6 rounded-2xl shadow-sm">
            <div class="panel-head flex items-center gap-3 px-6 py-4">
                <span class="icon-tile flex h-9 w-9 items-center justify-center rounded-xl">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18l-7 8v6l-4 2v-8L3 4z"/></svg>
                </span>
                <h2 class="font-display text-lg font-bold" style="color:var(--m-800);">ច្រោះថ្នាក់រៀន</h2>
            </div>
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2 lg:grid-cols-4">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="ស្វែងរកតាមកូដ ឬឈ្មោះថ្នាក់" class="field">

                <select name="major_id" class="field">
                    <option value="">ជំនាញទាំងអស់</option>
                    @foreach ($majors as $major)
                        <option value="{{ $major->major_id }}" {{ request('major_id') == $major->major_id ? 'selected' : '' }}>{{ $major->major_name_kh }}</option>
                    @endforeach
                </select>

                <select name="semester_id" class="field">
                    <option value="">ឆមាសទាំងអស់</option>
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->semester_id }}" {{ request('semester_id') == $semester->semester_id ? 'selected' : '' }}>{{ $semester->semester_name }}</option>
                    @endforeach
                </select>

                <select name="staff_id" class="field">
                    <option value="">បុគ្គលិកទាំងអស់</option>
                    @foreach ($staffMembers as $staff)
                        <option value="{{ $staff->staff_id }}" {{ request('staff_id') == $staff->staff_id ? 'selected' : '' }}>{{ $staff->staff_name_kh }}{{ $staff->is_active ? '' : ' (អសកម្ម)' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-3 border-t px-6 py-4 sm:flex-row sm:justify-end" style="border-color:#f3e8ea;">
                <a href="{{ route('classes.index') }}" class="btn-ghost inline-flex items-center justify-center rounded-xl px-5 py-2 text-sm font-semibold">កំណត់ឡើងវិញ</a>
                <button type="submit" class="btn-maroon inline-flex items-center justify-center rounded-xl px-6 py-2 text-sm font-semibold">ប្រើការច្រោះ</button>
            </div>
        </form>

        {{-- Table --}}
        <div class="panel mt-6 rounded-2xl shadow-sm">
            <div class="panel-head flex items-center gap-3 px-6 py-4">
                <span class="icon-tile flex h-9 w-9 items-center justify-center rounded-xl">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"/></svg>
                </span>
                <h2 class="font-display text-lg font-bold" style="color:var(--m-800);">បញ្ជីថ្នាក់រៀន</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table min-w-full">
                    <thead>
                        <tr>
                            <th>កូដ</th>
                            <th>ឈ្មោះថ្នាក់</th>
                            <th>ជំនាញ</th>
                            <th>ឆ្នាំ</th>
                            <th>ឆមាស</th>
                            <th>បុគ្គលិកទទួលបន្ទុក</th>
                            <th>សិស្ស</th>
                            <th class="text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($classes as $class)
                            <tr>
                                <td><span class="code-badge">{{ $class->class_code }}</span></td>
                                <td class="font-semibold" style="color:var(--m-900);">{{ $class->class_name }}</td>
                                <td>{{ $class->major->major_name_kh ?? '—' }}</td>
                                <td><span class="year-badge">ឆ្នាំទី {{ $class->year_level }}</span></td>
                                <td>{{ $class->semester->semester_name ?? '—' }}</td>
                                <td>
                                    @if ($class->staff)
                                        <span class="pill-ok">{{ $class->staff->staff_name_kh }}</span>
                                    @else
                                        <span class="pill-no">មិនទាន់កំណត់</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($class->students->isNotEmpty())
                                        <div class="flex max-w-sm flex-wrap gap-1">
                                            @foreach ($class->students as $student)
                                                <span class="rounded-full bg-emerald-50 px-2 py-1 text-xs text-emerald-800">
                                                    {{ $student->s_name_kh }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-sm text-slate-400">គ្មានសិស្ស</span>
                                    @endif
                                    <a href="{{ route('classes.show', $class->class_id) }}" class="mt-1 inline-block text-xs font-semibold text-rose-700">
                                        សិស្ស {{ $class->students->count() }} នាក់ · {{ $isTeacher ? 'មើលព័ត៌មាន' : 'គ្រប់គ្រងបញ្ជីសិស្ស' }}
                                    </a>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('classes.show', $class->class_id) }}" class="icon-btn icon-view" title="មើល">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5 12 5s9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z"/></svg>
                                        </a>
                                        @if (! $isTeacher && auth()->user()->canViewModule('staff'))
                                            <a href="{{ route('classes.edit', $class->class_id) }}" class="icon-btn icon-edit" title="កែប្រែ">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.5 2.5a2.1 2.1 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                            </a>
                                            <form action="{{ route('classes.destroy', $class->class_id) }}" method="POST" class="delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="icon-btn icon-del" title="លុប">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-1 12a2 2 0 01-2 2H8a2 2 0 01-2-2L5 7m5 4v6m4-6v6M9 7V4h6v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-500">
                                    រកមិនឃើញថ្នាក់ទេ។ សូមសាកល្បងតម្រងផ្សេង ឬបន្ថែមថ្នាក់ថ្មី។
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer: entries dropdown + pagination --}}
            <div class="flex flex-col gap-4 border-t px-6 py-4 sm:flex-row sm:items-center sm:justify-between" style="border-color:#f3e8ea;">
                <form method="GET" action="{{ route('classes.index') }}" class="flex items-center gap-2 text-sm" style="color:var(--m-800);">
                    @foreach (request()->except(['per_page', 'page']) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <span>បង្ហាញ</span>
                    <select name="per_page" class="entries-select" onchange="this.form.submit()">
                        @foreach ([10, 25, 50, 100] as $n)
                            <option value="{{ $n }}" {{ (int) request('per_page', 10) === $n ? 'selected' : '' }}>{{ $n }}</option>
                        @endforeach
                    </select>
                    <span>ជួរក្នុងមួយទំព័រ</span>
                </form>

                <div class="text-sm">{{ $classes->links() }}</div>
            </div>
        </div>
    </div>
</div>

{{-- search box (5 results) for the filter dropdowns --}}
<script src="{{ asset('vendor/cambodia-address/cambodia-address.js') }}?v=2"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (!window.CambodiaAddress) {
            console.error('cambodia-address.js not found in public/vendor/cambodia-address/');
            return;
        }

        document.querySelectorAll('select[name="major_id"], select[name="semester_id"], select[name="staff_id"]')
            .forEach(function (select) {
                CambodiaAddress.searchable(select, { lang: 'km', maxResults: 5 });
            });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.delete-form').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'លុបថ្នាក់នេះ?',
                    text: 'សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ។',
                    showCancelButton: true,
                    confirmButtonText: 'លុប',
                    cancelButtonText: 'បោះបង់',
                    confirmButtonColor: '#9a1b2f'
                }).then(function (result) {
                    if (result.isConfirmed) form.submit();
                });
            });
        });
    });
</script>

@if (session('success'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        Swal.fire({
            icon: 'success',
            title: 'ជោគជ័យ',
            text: @json(session('success')),
            confirmButtonColor: '#7a1424'
        });
    });
</script>
@endif
@endsection