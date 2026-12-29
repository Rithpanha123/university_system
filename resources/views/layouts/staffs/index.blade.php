@extends('layouts.app')

@section('content')

<style>
    :root {
        --m-900: #3b0a12;
        --m-800: #5a0f1b;
        --m-700: #7a1424;
        --m-600: #9a1b2f;
        --m-100: #fbe9ec;
        --m-50:  #fdf4f5;
        --gold:  #d9a521;
        --gold-dark: #a97c0f;
        --gold-soft: #fdf6e0;
        --ink: #2a1a1d;
    }

    .font-display {
        font-family: 'Noto Serif Khmer', 'Khmer OS Battambang', serif;
    }

    .brand-hero {
        background: linear-gradient(120deg, var(--m-900) 0%, var(--m-800) 55%, var(--m-700) 100%);
    }

    .brand-hero::after {
        content: '';
        position: absolute;
        inset: 0;
        pointer-events: none;
        background:
            radial-gradient(circle at 88% 30%, rgba(217,165,33,.18) 0, transparent 38%),
            repeating-linear-gradient(135deg, rgba(255,255,255,.025) 0 2px, transparent 2px 14px);
    }

    .btn-gold {
        background: linear-gradient(135deg, #f0c24a, var(--gold));
        color: var(--m-900);
    }

    .btn-gold:hover {
        background: linear-gradient(135deg, #f6cf62, #e0ac28);
    }

    .btn-maroon {
        background: var(--m-700);
        color: #fff;
    }

    .btn-maroon:hover {
        background: var(--m-800);
    }

    .stat-card {
        position: relative;
        background: #fff;
        border: 1px solid #efe3e5;
        border-radius: 1rem;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        height: 4px;
        background: var(--bar);
    }

    .field:focus {
        border-color: var(--m-600);
        box-shadow: 0 0 0 4px rgba(154,27,47,.12);
        background: #fff;
    }

    .th-brand {
        background: var(--m-50);
        color: var(--m-800);
        border-bottom: 2px solid var(--gold);
    }

    .row-hover:hover {
        background: var(--m-50);
    }

    .page-bg {
        background: #faf6f6;
    }

    .perpage-select {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        min-width: 4.5rem;
        cursor: pointer;
        padding: .5rem 2rem .5rem .85rem;
        font-size: .85rem;
        font-weight: 700;
        color: var(--m-800);
        background: #fff;
        border: 1.5px solid #e3c4ca;
        border-radius: .6rem;
        box-shadow: 0 1px 2px rgba(90,15,27,.06);
        outline: none;
        transition: all .15s;
    }

    .perpage-select:hover {
        border-color: var(--m-600);
    }

    .perpage-select:focus {
        border-color: var(--m-600);
        box-shadow: 0 0 0 4px rgba(154,27,47,.12);
    }

    nav[role="navigation"] span[aria-current="page"] > span {
        background: var(--m-700) !important;
        color: #fff !important;
        border-color: var(--m-700) !important;
    }

    nav[role="navigation"] a:hover {
        color: var(--m-700) !important;
    }
</style>

<div class="min-h-screen page-bg py-8">
    <div class="mx-auto max-w-9xl space-y-6 px-4 sm:px-6 lg:px-8">

        {{-- ក្បាលទំព័រ --}}
        <div class="brand-hero relative overflow-hidden rounded-2xl p-6 shadow-lg sm:p-8">

            <div class="absolute -right-10 -top-16 h-64 w-64 rounded-full border border-dashed border-[#d9a521]/40"></div>
            <div class="absolute -right-2 -top-8 h-44 w-44 rounded-full border border-[#d9a521]/30"></div>
            <div class="absolute bottom-6 right-24 h-5 w-5 rounded-full bg-[#d9a521]/70"></div>

            <div class="relative z-10 flex flex-col justify-between gap-5 sm:flex-row sm:items-center">

                <div>
                    <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-[#d9a521]/40 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wider text-[#f3d27a]">
                        <span class="h-2 w-2 rounded-full bg-[#d9a521]"></span>
                        ប្រព័ន្ធគ្រប់គ្រងធនធានមនុស្ស
                    </div>

                    <h1 class="font-display text-3xl font-bold text-white sm:text-4xl">
                        បញ្ជីឈ្មោះបុគ្គលិក
                    </h1>

                    <p class="mt-2 text-sm text-rose-100/90">
                        គ្រប់គ្រងប្រវត្តិរូប មុខតំណែង និងព័ត៌មានទំនាក់ទំនងរបស់បុគ្គលិក។
                    </p>
                </div>

                @if (\Illuminate\Support\Facades\Route::has('staff.create'))
                    <a href="{{ route('staff.create') }}"
                       class="btn-gold inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-bold shadow-lg transition hover:-translate-y-1">

                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 4v16m8-8H4"/>
                        </svg>

                        បន្ថែមបុគ្គលិកថ្មី
                    </a>
                @endif

            </div>
        </div>


        {{-- កាតស្ថិតិ --}}
        @php
            $totalStaff = $staffList->total();

            $activeStaff = \App\Models\Staff::where('is_active', true)->count();

            $inactiveStaff = \App\Models\Staff::where('is_active', false)->count();
        @endphp

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

            {{-- បុគ្គលិកសរុប --}}
            <div class="stat-card group p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md" style="--bar: var(--m-800);">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-slate-500">បុគ្គលិកសរុប</p>
                        <h3 class="font-display mt-2 text-4xl font-bold" style="color: var(--m-900);">
                            {{ $totalStaff }}
                        </h3>
                        <p class="mt-1 text-xs text-slate-400">ចំនួនតាមលក្ខខណ្ឌស្វែងរកបច្ចុប្បន្ន</p>
                    </div>

                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl transition group-hover:scale-110"
                         style="background: var(--m-100); color: var(--m-700);">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17 20h5v-2a3 3 0 00-5.196-2.004M17 20H7m10 0v-2c0-.656-.126-1.283-.354-1.854M7 20H2v-2a3 3 0 015.196-2.004M7 20v-2c0-.656.126-1.283.354-1.854m0 0a5.002 5.002 0 019.292 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- បុគ្គលិកកំពុងបម្រើការងារ --}}
            <div class="stat-card group p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md" style="--bar: #1f8a70;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-slate-500">បុគ្គលិកកំពុងបម្រើការងារ</p>
                        <h3 class="font-display mt-2 text-4xl font-bold text-emerald-700">
                            {{ $activeStaff }}
                        </h3>
                        <p class="mt-1 text-xs text-slate-400">កំពុងបំពេញការងារបច្ចុប្បន្ន</p>
                    </div>

                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 transition group-hover:scale-110">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 3.01a11.955 11.955 0 01-8.618 2.976A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622C17.176 19.29 21 14.591 21 9c0-1.418-.246-2.778-.699-4.016z"/>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- បុគ្គលិកឈប់បម្រើការងារ --}}
            <div class="stat-card group p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md" style="--bar: var(--gold);">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-slate-500">បុគ្គលិកឈប់បម្រើការងារ</p>
                        <h3 class="font-display mt-2 text-4xl font-bold" style="color: var(--gold-dark);">
                            {{ $inactiveStaff }}
                        </h3>
                        <p class="mt-1 text-xs text-slate-400">មិនកំពុងបំពេញការងារ</p>
                    </div>

                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl transition group-hover:scale-110"
                         style="background: var(--gold-soft); color: var(--gold-dark);">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>
                        </svg>
                    </div>
                </div>
            </div>

        </div>


        {{-- ស្វែងរក និងត្រងទិន្នន័យ --}}
        <div class="rounded-2xl border border-[#efe3e5] bg-white p-5 shadow-sm">

            <div class="mb-4 flex items-center gap-2">
                <svg class="h-5 w-5" style="color: var(--m-700);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 21l-5.2-5.2M10 18a8 8 0 110-16 8 8 0 010 16z"/>
                </svg>

                <h2 class="font-bold" style="color: var(--m-900);">ស្វែងរក និងត្រងទិន្នន័យ</h2>
            </div>

            <form method="GET" action="{{ route('staff.index') }}"
                  class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">

                {{-- ស្វែងរក --}}
                <div class="relative lg:col-span-7">
                    <svg class="absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-5.2-5.2M10 18a8 8 0 110-16 8 8 0 010 16z"/>
                    </svg>

                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="ស្វែងរកតាមលេខកូដ ឈ្មោះ អ៊ីមែល ឬលេខទូរស័ព្ទ..."
                           class="field w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-11 pr-4 text-sm outline-none transition">
                </div>

                {{-- ស្ថានភាព --}}
                <div class="lg:col-span-3">
                    <select name="is_active"
                            class="field w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition">

                        <option value="">ស្ថានភាពទាំងអស់</option>

                        <option value="1" @selected(request('is_active') === '1')>
                            កំពុងបម្រើការងារ
                        </option>

                        <option value="0" @selected(request('is_active') === '0')>
                            ឈប់បម្រើការងារ
                        </option>
                    </select>
                </div>

                {{-- រក្សាចំនួនទិន្នន័យក្នុងមួយទំព័រ --}}
                <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">

                {{-- ប៊ូតុងត្រងទិន្នន័យ --}}
                <div class="flex gap-2 lg:col-span-2">
                    <button type="submit"
                            class="btn-maroon flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-semibold shadow-sm transition">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 4h18M6 10h12m-9 6h6"/>
                        </svg>

                        ស្វែងរក
                    </button>
                </div>

                {{-- សម្អាតតម្រង --}}
                @if (request()->hasAny(['search', 'is_active']))
                    <div class="lg:col-span-12">
                        <a href="{{ route('staff.index') }}"
                           class="inline-flex items-center gap-2 text-sm font-medium transition hover:underline"
                           style="color: var(--m-600);">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M6 18L18 6M6 6l12 12"/>
                            </svg>

                            សម្អាតលក្ខខណ្ឌស្វែងរកទាំងអស់
                        </a>
                    </div>
                @endif

            </form>
        </div>


        {{-- តារាងបុគ្គលិក --}}
        <div class="overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

            {{-- ក្បាលតារាង --}}
            <div class="flex flex-col justify-between gap-3 border-b border-[#f3e8ea] px-5 py-5 sm:flex-row sm:items-center">

                <div>
                    <h2 class="font-display text-xl font-bold" style="color: var(--m-900);">
                        បញ្ជីបុគ្គលិក
                    </h2>

                    <p class="mt-1 text-xs text-slate-500">
                        បង្ហាញពី {{ $staffList->firstItem() ?? 0 }}
                        ដល់ {{ $staffList->lastItem() ?? 0 }}
                        នៃទិន្នន័យសរុប {{ $staffList->total() }} នាក់
                    </p>
                </div>

                <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center">

                    <div class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold"
                         style="background: var(--gold-soft); color: var(--gold-dark);">
                        <span class="h-2 w-2 rounded-full" style="background: var(--gold);"></span>
                        ការគ្រប់គ្រងបុគ្គលិក
                    </div>
                </div>
            </div>


            {{-- តារាងបង្ហាញទិន្នន័យ --}}
            <div class="overflow-x-auto">

                <table class="min-w-[1050px] w-full text-left text-sm">

                    <thead class="th-brand text-xs font-bold tracking-wider">

                        <tr>
                            <th class="px-5 py-4">ព័ត៌មានបុគ្គលិក</th>
                            <th class="px-5 py-4">លេខកូដបុគ្គលិក</th>
                            <th class="px-5 py-4">មុខតំណែង</th>
                            <th class="px-5 py-4">ថ្នាក់ដែលទទួលបន្ទុក</th>
                            <th class="px-5 py-4">ព័ត៌មានទំនាក់ទំនង</th>
                            <th class="px-5 py-4">ទីតាំង</th>
                            <th class="px-5 py-4">ស្ថានភាព</th>
                            <th class="px-5 py-4 text-center">សកម្មភាព</th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-[#f3e8ea]">

                        @forelse ($staffList as $staff)

                            <tr class="row-hover group transition duration-200">

                                {{-- ព័ត៌មានបុគ្គលិក --}}
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">

                                        @if ($staff->photo)
                                            <img src="{{ asset('storage/' . $staff->photo) }}"
                                                 alt="{{ $staff->staff_name_en }}"
                                                 class="h-11 w-11 shrink-0 rounded-full border-2 border-[#d9a521]/60 object-cover">
                                        @else
                                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full font-bold"
                                                 style="background: linear-gradient(135deg, #f3d27a, var(--gold)); color: var(--m-900);">
                                                {{ strtoupper(substr($staff->staff_name_en ?? 'S', 0, 1)) }}
                                            </div>
                                        @endif

                                        <div class="min-w-0">
                                            <p class="font-bold transition group-hover:text-[#9a1b2f]" style="color: var(--ink);">
                                                {{ $staff->staff_name_en }}
                                            </p>

                                            <p class="mt-1 text-xs text-slate-500">
                                                {{ $staff->staff_name_kh ?? 'មិនមានឈ្មោះជាភាសាខ្មែរ' }}
                                            </p>
                                        </div>

                                    </div>
                                </td>


                                {{-- លេខកូដបុគ្គលិក --}}
                                <td class="px-5 py-4">
                                    <span class="rounded-lg px-2.5 py-1.5 font-mono text-xs font-semibold"
                                          style="background: var(--m-100); color: var(--m-800);">
                                        {{ $staff->staff_code }}
                                    </span>
                                </td>


                                {{-- មុខតំណែង --}}
                                <td class="px-5 py-4">
                                    <span class="inline-block rounded-md border px-2.5 py-1 text-xs font-semibold"
                                          style="background: var(--gold-soft); color: var(--gold-dark); border-color: rgba(217,165,33,.35);">
                                        {{ $staff->position->position_name ?? $staff->position->name ?? '-' }}
                                    </span>
                                </td>


                                {{-- ថ្នាក់ដែលបុគ្គលិកទទួលបន្ទុក --}}
                                <td class="px-5 py-4">
                                    @if ($staff->classes->isNotEmpty())
                                        <div class="space-y-1.5">
                                            @foreach ($staff->classes as $class)
                                                <div class="rounded-lg bg-[#fdf4f5] px-2.5 py-1.5">
                                                    <p class="font-semibold text-[#7a1424]">{{ $class->class_name }}</p>
                                                    <p class="text-xs text-slate-500">
                                                        {{ $class->class_code }}
                                                        @if ($class->major)
                                                            · {{ $class->major->major_name_kh }}
                                                        @endif
                                                    </p>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-slate-400">មិនទាន់ទទួលបន្ទុកថ្នាក់</span>
                                    @endif
                                </td>


                                {{-- ព័ត៌មានទំនាក់ទំនង --}}
                                <td class="px-5 py-4">
                                    <div class="space-y-1">
                                        <p class="font-medium text-slate-700">
                                            {{ $staff->phone_number ?? '-' }}
                                        </p>

                                        <p class="max-w-[180px] truncate text-xs text-slate-400">
                                            {{ $staff->email ?? '-' }}
                                        </p>
                                    </div>
                                </td>


                                {{-- ទីតាំង --}}
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2 text-slate-600">
                                        <svg class="h-4 w-4 shrink-0" style="color: var(--m-600);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>

                                        {{ $staff->currentCity->city_name ?? $staff->currentCity->name ?? '-' }}
                                    </div>
                                </td>


                                {{-- ស្ថានភាព --}}
                                <td class="px-5 py-4">

                                    @if ($staff->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            កំពុងបម្រើការងារ
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                            <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                            ឈប់បម្រើការងារ
                                        </span>
                                    @endif

                                </td>


                                {{-- សកម្មភាព --}}
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-center gap-2">

                                        {{-- មើលព័ត៌មាន --}}
                                        <a href="{{ route('staff.show', $staff) }}"
                                           title="មើលព័ត៌មានបុគ្គលិក"
                                           class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#e3c4ca] bg-[#fdf4f5] text-[#7a1424] transition hover:border-[#7a1424] hover:bg-[#7a1424] hover:text-white">

                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>


                                        {{-- កែប្រែព័ត៌មាន --}}
                                        <a href="{{ route('staff.edit', $staff) }}"
                                           title="កែប្រែព័ត៌មានបុគ្គលិក"
                                           class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#ecd48a] bg-[#fdf6e0] text-[#a97c0f] transition hover:border-[#d9a521] hover:bg-[#d9a521] hover:text-[#3b0a12]">

                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>


                                        {{-- លុបបុគ្គលិក --}}
                                        <form method="POST"
                                              action="{{ route('staff.destroy', $staff) }}"
                                              class="delete-form">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    title="លុបបុគ្គលិក"
                                                    data-name="{{ $staff->staff_name_en }}"
                                                    class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-500 transition hover:border-red-600 hover:bg-red-600 hover:text-white">

                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4h6v3m-9 0h12"/>
                                                </svg>
                                            </button>

                                        </form>

                                    </div>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="8" class="px-5 py-16 text-center">

                                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl"
                                         style="background: var(--m-100); color: var(--m-600);">
                                        <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M17 20h5v-2a3 3 0 00-5.196-2.004M17 20H7m10 0v-2c0-.656-.126-1.283-.354-1.854M7 20H2v-2a3 3 0 015.196-2.004M7 20v-2c0-.656.126-1.283.354-1.854m0 0a5.002 5.002 0 019.292 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </div>

                                    <h3 class="mt-4 text-base font-bold" style="color: var(--m-900);">
                                        រកមិនឃើញទិន្នន័យបុគ្គលិកទេ
                                    </h3>

                                    <p class="mt-1 text-sm text-slate-400">
                                        សូមព្យាយាមកែប្រែពាក្យស្វែងរក ឬលក្ខខណ្ឌត្រងទិន្នន័យ។
                                    </p>

                                    @if (\Illuminate\Support\Facades\Route::has('staff.create'))
                                        <a href="{{ route('staff.create') }}"
                                           class="btn-gold mt-4 inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition">
                                            + បន្ថែមបុគ្គលិកថ្មី
                                        </a>
                                    @endif

                                </td>
                            </tr>

                        @endforelse

                    </tbody>
                </table>
            </div>


            {{-- ការបែងចែកទំព័រ --}}
            <div class="flex flex-col gap-4 border-t border-[#f3e8ea] px-5 py-4 lg:flex-row lg:items-center lg:justify-between"
                 style="background: var(--m-50);">

                {{-- ជ្រើសរើសចំនួនទិន្នន័យក្នុងមួយទំព័រ --}}
                <form method="GET" action="{{ route('staff.index') }}" class="flex flex-wrap items-center gap-2">

                    @if (request()->filled('search'))
                        <input type="hidden" name="search" value="{{ request('search') }}">
                    @endif

                    @if (request()->has('is_active') && request('is_active') !== '')
                        <input type="hidden" name="is_active" value="{{ request('is_active') }}">
                    @endif

                    <label for="per_page" class="text-xs font-medium text-slate-500">បង្ហាញ</label>

                    <div class="relative">
                        <select name="per_page"
                                id="per_page"
                                onchange="this.form.submit()"
                                class="perpage-select">
                            @foreach ([10, 20, 50, 100] as $number)
                                <option value="{{ $number }}" @selected((int) $perPage === $number)>
                                    {{ $number }}
                                </option>
                            @endforeach
                        </select>

                        <svg class="pointer-events-none absolute right-2.5 top-1/2 h-4 w-4 -translate-y-1/2"
                             style="color: var(--m-700);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>

                    <span class="text-xs font-medium text-slate-500">ទិន្នន័យក្នុងមួយទំព័រ</span>
                </form>

                <p class="text-xs text-slate-500">
                    បង្ហាញពី
                    <span class="font-semibold" style="color: var(--m-800);">{{ $staffList->firstItem() ?? 0 }}</span>
                    ដល់
                    <span class="font-semibold" style="color: var(--m-800);">{{ $staffList->lastItem() ?? 0 }}</span>
                    នៃទិន្នន័យសរុប
                    <span class="font-semibold" style="color: var(--m-800);">{{ $staffList->total() }}</span>
                    នាក់
                </p>

                @if ($staffList->hasPages())
                    <div>
                        {{ $staffList->withQueryString()->links() }}
                    </div>
                @endif

            </div>

        </div>


        {{-- បាតទំព័រ --}}
        <div class="flex flex-col items-center justify-between gap-2 border-t border-[#e8d9dc] pt-5 sm:flex-row">
            <p class="text-xs text-slate-400">
                ប្រព័ន្ធគ្រប់គ្រងធនធានមនុស្ស
            </p>

            <p class="text-xs text-slate-400">
                បញ្ជីឈ្មោះបុគ្គលិក · {{ now()->format('d M Y') }}
            </p>
        </div>

    </div>
</div>


{{-- SWEETALERT2 --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

    // បញ្ជាក់មុនពេលលុបបុគ្គលិក
    document.querySelectorAll('.delete-form').forEach(form => {

        form.addEventListener('submit', function(e) {

            e.preventDefault();

            const button = form.querySelector('button');
            const staffName = button.dataset.name;

            Swal.fire({
                title: 'តើអ្នកប្រាកដថាចង់លុបមែនទេ?',
                html: `អ្នកកំពុងលុបបុគ្គលិកឈ្មោះ <strong>${escapeHtml(staffName)}</strong>។<br><span class="text-sm text-slate-500">សកម្មភាពនេះមិនអាចត្រឡប់ក្រោយបានទេ។</span>`,
                icon: 'warning',

                showCancelButton: true,

                confirmButtonColor: '#9a1b2f',
                cancelButtonColor: '#64748b',

                confirmButtonText: 'យល់ព្រម លុប',
                cancelButtonText: 'បោះបង់',

                reverseButtons: true,
                focusCancel: true,

                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-lg px-5 py-2.5',
                    cancelButton: 'rounded-lg px-5 py-2.5'
                }

            }).then((result) => {

                if (result.isConfirmed) {

                    Swal.fire({
                        title: 'កំពុងលុប...',
                        text: 'សូមរង់ចាំ។',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => Swal.showLoading()
                    });

                    form.submit();
                }

            });

        });

    });


    // ការពារការបញ្ចូល HTML មិនមានសុវត្ថិភាពក្នុងឈ្មោះបុគ្គលិក
    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    }


    // សារជោគជ័យ
    @if (session('success'))
        Swal.fire({
            icon: 'success',
            title: 'ជោគជ័យ!',
            text: @json(session('success')),
            confirmButtonColor: '#7a1424',
            timer: 2500,
            timerProgressBar: true
        });
    @endif


    // សារកំហុស
    @if (session('error'))
        Swal.fire({
            icon: 'error',
            title: 'មានបញ្ហា!',
            text: @json(session('error')),
            confirmButtonColor: '#7a1424'
        });
    @endif

</script>

@endsection