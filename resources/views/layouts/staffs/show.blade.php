@extends('layouts.app')

@section('content')

<style>
    :root {
        --m-900: #3b0a12; --m-800: #5a0f1b; --m-700: #7a1424; --m-600: #9a1b2f;
        --m-100: #fbe9ec; --m-50: #fdf4f5;
        --gold: #d9a521; --gold-dark: #a97c0f; --gold-soft: #fdf6e0;
    }
    .font-display { font-family: 'Noto Serif Khmer', 'Khmer OS Battambang', 'Georgia', serif; }
    .page-bg { background: #faf6f6; }
    .brand-hero { background: linear-gradient(120deg, var(--m-900) 0%, var(--m-800) 55%, var(--m-700) 100%); }
    .brand-hero::after {
        content: ''; position: absolute; inset: 0; pointer-events: none;
        background:
            radial-gradient(circle at 88% 30%, rgba(217,165,33,.18) 0, transparent 38%),
            repeating-linear-gradient(135deg, rgba(255,255,255,.025) 0 2px, transparent 2px 14px);
    }
    .btn-gold { background: linear-gradient(135deg, #f0c24a, var(--gold)); color: var(--m-900); }
    .btn-gold:hover { background: linear-gradient(135deg, #f6cf62, #e0ac28); }
    .stat-card { position: relative; background: #fff; border: 1px solid #efe3e5; border-radius: 1rem; overflow: hidden; }
    .stat-card::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: var(--bar); }
    .form-card { position: relative; }
    .form-card::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: linear-gradient(90deg, var(--m-800), var(--gold)); }
</style>


<div class="min-h-screen page-bg py-8">
    <div class="mx-auto max-w-9xl space-y-6 px-4 sm:px-6 lg:px-8">

        {{-- ================= ក្បាលទំព័រ ================= --}}
        <div class="brand-hero relative overflow-hidden rounded-2xl p-6 shadow-xl sm:p-8">

            {{-- ការតុបតែងផ្ទៃខាងក្រោយ --}}
            <div class="absolute -right-10 -top-16 h-64 w-64 rounded-full border border-dashed border-[#d9a521]/40"></div>
            <div class="absolute -right-2 -top-8 h-44 w-44 rounded-full border border-[#d9a521]/30"></div>
            <div class="absolute bottom-6 right-24 h-5 w-5 rounded-full bg-[#d9a521]/70"></div>

            <div class="relative z-10 flex flex-col justify-between gap-6 lg:flex-row lg:items-center">

                <div class="flex flex-col gap-5 sm:flex-row sm:items-center">

                    {{-- រូបថតបុគ្គលិក --}}
                    <div class="shrink-0">
                        @if ($staff->photo)
                            <img
                                src="{{ asset('storage/' . $staff->photo) }}"
                                alt="{{ $staff->staff_name_en }}"
                                onclick="previewStaffPhoto(this.src)"
                                class="h-24 w-24 cursor-pointer rounded-2xl border-4 border-[#d9a521]/70 object-cover shadow-lg transition hover:scale-105 sm:h-28 sm:w-28"
                            >
                        @else
                            <div class="font-display flex h-24 w-24 items-center justify-center rounded-2xl border-4 border-[#d9a521]/70 bg-gradient-to-br from-[#f3d27a] to-[#d9a521] text-4xl font-bold text-[#3b0a12] shadow-lg sm:h-28 sm:w-28">
                                {{ strtoupper(substr($staff->staff_name_en ?? 'S', 0, 1)) }}
                            </div>
                        @endif
                    </div>

                    {{-- ព័ត៌មានបុគ្គលិក --}}
                    <div class="text-white">

                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span class="rounded-full border border-[#d9a521]/40 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wider text-[#f3d27a]">
                                ប្រវត្តិរូបបុគ្គលិក
                            </span>

                            <span class="rounded-full px-3 py-1 text-xs font-semibold
                                {{ $staff->is_active ? 'bg-emerald-400/20 text-emerald-100' : 'bg-rose-400/25 text-rose-100' }}">
                                <span class="mr-1 inline-block h-2 w-2 rounded-full
                                    {{ $staff->is_active ? 'bg-emerald-300' : 'bg-rose-300' }}"></span>
                                {{ $staff->is_active ? 'កំពុងបម្រើការងារ' : 'អសកម្ម' }}
                            </span>
                        </div>

                        <h1 class="font-display text-3xl font-bold sm:text-4xl">
                            {{ $staff->staff_name_en }}
                        </h1>

                        <p class="mt-1 text-lg text-[#f3d27a]">
                            {{ $staff->staff_name_kh ?? '-' }}
                        </p>

                        <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-rose-100/90">

                            <span>
                                <i class="mr-1">#</i>
                                {{ $staff->staff_code }}
                            </span>

                            <span>
                                {{ $staff->position->position_name ?? 'មិនទាន់កំណត់មុខតំណែង' }}
                            </span>

                        </div>
                    </div>
                </div>

                {{-- ប៊ូតុងសកម្មភាព --}}
                <div class="flex flex-wrap gap-3">

                    <a href="{{ route('staff.index') }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-[#d9a521]/50 bg-white/10 px-5 py-3 text-sm font-semibold text-[#f3d27a] backdrop-blur transition hover:bg-white/20">

                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M15 19l-7-7 7-7"/>
                        </svg>

                        ត្រឡប់ក្រោយ
                    </a>

                    <a href="{{ route('staff.edit', $staff) }}"
                       class="inline-flex items-center gap-2 btn-gold rounded-xl px-5 py-3 text-sm font-bold shadow-lg transition hover:-translate-y-1">

                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>

                        កែប្រែព័ត៌មានបុគ្គលិក
                    </a>

                </div>
            </div>
        </div>


        {{-- ================= ព័ត៌មានសង្ខេប ================= --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            {{-- លេខកូដបុគ្គលិក --}}
            <div class="stat-card p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md" style="--bar: var(--m-800);">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">លេខកូដបុគ្គលិក</p>
                        <h3 class="font-display mt-2 text-2xl font-bold text-[#3b0a12]">
                            {{ $staff->staff_code }}
                        </h3>
                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#fbe9ec] text-[#7a1424]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M7 7h10M7 12h10M7 17h10M4 4h16v16H4z"/>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- មុខតំណែង --}}
            <div class="stat-card p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md" style="--bar: var(--gold);">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">មុខតំណែង</p>
                        <h3 class="font-display mt-2 text-xl font-bold text-[#3b0a12]">
                            {{ $staff->position->position_name ?? '-' }}
                        </h3>
                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#fdf6e0] text-[#a97c0f]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 14l9-5-9-5-9 5 9 5z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M5 12v5c3 3 11 3 14 0v-5"/>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- ប្រាក់បៀវត្សរ៍ --}}
            <div class="stat-card p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md" style="--bar: #1f8a70;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">ប្រាក់បៀវត្សរ៍ប្រចាំខែ</p>
                        <h3 class="font-display mt-2 text-2xl font-bold text-[#3b0a12]">
                            {{ $staff->salary !== null ? number_format((float) $staff->salary, 2) : '-' }}
                        </h3>
                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 8c-2 0-3 1-3 2s1 2 3 2 3 1 3 2-1 2-3 2m0-8V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- ថ្ងៃចូលបម្រើការងារ --}}
            <div class="stat-card p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md" style="--bar: var(--m-600);">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">ថ្ងៃចូលបម្រើការងារ</p>
                        <h3 class="font-display mt-2 text-2xl font-bold text-[#3b0a12]">
                            {{ $staff->hire_date?->format('d M Y') ?? '-' }}
                        </h3>
                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#fbe9ec] text-[#9a1b2f]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14H4V6a1 1 0 011-1z"/>
                        </svg>
                    </div>
                </div>
            </div>

        </div>


        {{-- ================= ព័ត៌មានផ្ទាល់ខ្លួន ================= --}}
        <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

            <div class="flex items-center gap-3 border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#fbe9ec] text-[#7a1424]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM5 21a7 7 0 0114 0H5z"/>
                    </svg>
                </div>

                <div>
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">ព័ត៌មានផ្ទាល់ខ្លួន</h2>
                    <p class="text-xs text-slate-500">ព័ត៌មានផ្ទាល់ខ្លួន និងអត្តសញ្ញាណរបស់បុគ្គលិក</p>
                </div>
            </div>

            <div class="grid gap-6 p-6 sm:grid-cols-2 lg:grid-cols-3">

                @php
                    $personalInfo = [
                        ['label' => 'ឈ្មោះជាភាសាអង់គ្លេស', 'value' => $staff->staff_name_en],
                        ['label' => 'ឈ្មោះជាភាសាខ្មែរ', 'value' => $staff->staff_name_kh],
                        ['label' => 'ភេទ', 'value' => $staff->gender->gender_name ?? '-'],
                        ['label' => 'ថ្ងៃខែឆ្នាំកំណើត', 'value' => $staff->date_of_birth?->format('d M Y') ?? '-'],
                        ['label' => 'សញ្ជាតិ', 'value' => $staff->nationality->nationality_name ?? '-'],
                        ['label' => 'កម្រិតវប្បធម៌', 'value' => $staff->degree->degree_name_en ?? $staff->degree->degree_name_kh ?? '-'],
                        ['label' => 'លេខអត្តសញ្ញាណប័ណ្ណ', 'value' => $staff->id_card_number],
                        ['label' => 'លេខ NTFS', 'value' => $staff->ntfs_number ?? '-'],
                        ['label' => 'លេខទូរស័ព្ទ', 'value' => $staff->phone_number ?? '-'],
                        ['label' => 'អាសយដ្ឋានអ៊ីមែល', 'value' => $staff->email ?? '-'],
                    ];
                @endphp

                @foreach ($personalInfo as $item)
                    <div class="group border-b border-[#f3e8ea] pb-3 transition hover:border-[#d9a521]">
                        <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-400">
                            {{ $item['label'] }}
                        </p>

                        <p class="break-words text-sm font-semibold text-[#2a1a1d] group-hover:text-[#9a1b2f]">
                            {{ $item['value'] ?: '-' }}
                        </p>
                    </div>
                @endforeach

            </div>
        </section>


        {{-- ================= ព័ត៌មានការងារ ================= --}}
        <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

            <div class="flex items-center gap-3 border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#fdf6e0] text-[#a97c0f]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M20 7h-9m9 0v10a2 2 0 01-2 2H6a2 2 0 01-2-2V7m16 0l-2-3H6L4 7m4 4h8"/>
                    </svg>
                </div>

                <div>
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">ព័ត៌មានការងារ</h2>
                    <p class="text-xs text-slate-500">មុខតំណែង ប្រាក់បៀវត្សរ៍ និងស្ថានភាពការងារ</p>
                </div>
            </div>

            <div class="grid gap-6 p-6 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">មុខតំណែង</p>
                    <p class="mt-2 text-sm font-semibold text-[#2a1a1d]">
                        {{ $staff->position->position_name ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">ប្រាក់បៀវត្សរ៍</p>
                    <p class="mt-2 text-sm font-semibold text-[#2a1a1d]">
                        {{ $staff->salary !== null ? number_format((float) $staff->salary, 2) : '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">ស្ថានភាពការងារ</p>
                    <div class="mt-2">
                        <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold
                            {{ $staff->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20' }}">

                            <span class="h-2 w-2 rounded-full
                                {{ $staff->is_active ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>

                            {{ $staff->is_active ? 'កំពុងបម្រើការងារ' : 'អសកម្ម' }}
                        </span>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">ថ្ងៃចូលបម្រើការងារ</p>
                    <p class="mt-2 text-sm font-semibold text-[#2a1a1d]">
                        {{ $staff->hire_date?->format('d M Y') ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">ថ្ងៃបញ្ចប់ការងារ</p>
                    <p class="mt-2 text-sm font-semibold text-[#2a1a1d]">
                        {{ $staff->end_date?->format('d M Y') ?? '-' }}
                    </p>
                </div>

            </div>
        </section>


        {{-- ================= ព័ត៌មានអាសយដ្ឋាន ================= --}}
        <section class="grid gap-6 lg:grid-cols-2">

            {{-- អាសយដ្ឋានអចិន្ត្រៃយ៍ --}}
            <div class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm transition hover:shadow-md">

                <div class="flex items-center gap-3 border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#fbe9ec] text-[#7a1424]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 10l9-7 9 7v10a1 1 0 01-1 1H4a1 1 0 01-1-1V10z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 21v-8h6v8"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="font-display text-lg font-bold text-[#3b0a12]">អាសយដ្ឋានអចិន្ត្រៃយ៍</h2>
                        <p class="text-xs text-slate-500">អាសយដ្ឋានលំនៅឋានអចិន្ត្រៃយ៍</p>
                    </div>
                </div>

                <div class="p-6">
                    <div class="rounded-xl border border-[#f0dde1] border-l-4 border-l-[#9a1b2f] bg-[#fdf4f5] p-5">
                        <p class="text-sm leading-8 text-slate-700">
                            {{ collect([
                                $staff->home_number,
                                $staff->home_street,
                                $staff->homeVillage->village_name ?? null,
                                $staff->homeCommune->commune_name ?? null,
                                $staff->homeDistrict->district_name ?? null,
                                $staff->homeCity->city_name ?? null,
                            ])->filter()->implode(', ') ?: 'មិនមានព័ត៌មានអាសយដ្ឋាន។' }}
                        </p>
                    </div>
                </div>
            </div>


            {{-- អាសយដ្ឋានបច្ចុប្បន្ន --}}
            <div class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm transition hover:shadow-md">

                <div class="flex items-center gap-3 border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#fdf6e0] text-[#a97c0f]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>

                    <div>
                        <h2 class="font-display text-lg font-bold text-[#3b0a12]">អាសយដ្ឋានបច្ចុប្បន្ន</h2>
                        <p class="text-xs text-slate-500">ទីតាំងលំនៅឋានបច្ចុប្បន្ន</p>
                    </div>
                </div>

                <div class="p-6">
                    <div class="rounded-xl border border-[#ecd48a]/60 border-l-4 border-l-[#d9a521] bg-[#fdf6e0]/60 p-5">
                        <p class="text-sm leading-8 text-slate-700">
                            {{ collect([
                                $staff->current_home_number,
                                $staff->current_street,
                                $staff->currentVillage->village_name ?? null,
                                $staff->currentCommune->commune_name ?? null,
                                $staff->currentDistrict->district_name ?? null,
                                $staff->currentCity->city_name ?? null,
                            ])->filter()->implode(', ') ?: 'មិនមានព័ត៌មានអាសយដ្ឋាន។' }}
                        </p>
                    </div>
                </div>
            </div>

        </section>


        {{-- ================= ព័ត៌មានកំណត់ត្រាប្រព័ន្ធ ================= --}}
        <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

            <div class="flex items-center gap-3 border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#fbe9ec] text-[#7a1424]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>

                <div>
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">ព័ត៌មានកំណត់ត្រា</h2>
                    <p class="text-xs text-slate-500">សកម្មភាព និងប្រវត្តិកំណត់ត្រាក្នុងប្រព័ន្ធ</p>
                </div>
            </div>

            <div class="grid gap-6 p-6 sm:grid-cols-2 lg:grid-cols-4">

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">លេខសម្គាល់បុគ្គលិក</p>
                    <p class="mt-2 text-sm font-bold text-[#2a1a1d]">
                        #{{ $staff->staff_id }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">កាលបរិច្ឆេទបង្កើត</p>
                    <p class="mt-2 text-sm font-semibold text-[#2a1a1d]">
                        {{ $staff->created_at?->format('d M Y, H:i') ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">បង្កើតដោយ</p>
                    <p class="mt-2 text-sm font-semibold text-[#2a1a1d]">
                        {{ $staff->createdBy->username ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">កាលបរិច្ឆេទកែប្រែ</p>
                    <p class="mt-2 text-sm font-semibold text-[#2a1a1d]">
                        {{ $staff->updated_at?->format('d M Y, H:i') ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">កែប្រែដោយ</p>
                    <p class="mt-2 text-sm font-semibold text-[#2a1a1d]">
                        {{ $staff->updatedBy->username ?? '-' }}
                    </p>
                </div>

            </div>
        </section>


        {{-- ================= ផ្នែកបាតទំព័រ ================= --}}
        <div class="flex flex-col items-center justify-between gap-3 border-t border-[#e8d9dc] pt-5 sm:flex-row">
            <p class="text-xs text-slate-400">
                ប្រព័ន្ធគ្រប់គ្រងបុគ្គលិក · លេខសម្គាល់បុគ្គលិក #{{ $staff->staff_id }}
            </p>

            <a href="{{ route('staff.index') }}"
               class="text-sm font-semibold text-[#7a1424] transition hover:text-[#d9a521]">
                ← ត្រឡប់ទៅបញ្ជីបុគ្គលិក
            </a>
        </div>

    </div>
</div>


{{-- ================= SWEETALERT2 ================= --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

    // បង្ហាញរូបថតបុគ្គលិកក្នុងផ្ទាំងពង្រីក
    function previewStaffPhoto(imageUrl) {
        Swal.fire({
            imageUrl: imageUrl,
            imageAlt: 'រូបថតប្រវត្តិរូបបុគ្គលិក',
            showConfirmButton: false,
            showCloseButton: true,
            background: '#ffffff',
            padding: '10px',
            width: '450px',
            customClass: {
                popup: 'rounded-2xl'
            }
        });
    }


    // សារជូនដំណឹងពេលដំណើរការជោគជ័យ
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


    // សារជូនដំណឹងពេលមានកំហុស
    @if (session('error'))
        Swal.fire({
            icon: 'error',
            title: 'មានបញ្ហាកើតឡើង!',
            text: @json(session('error')),
            confirmButtonColor: '#7a1424'
        });
    @endif

</script>

@endsection