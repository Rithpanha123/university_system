@extends('layouts.app')

@section('content')
@php
    $text = fn ($item) => $item
        ? collect($item->getAttributes())->first(fn ($value, $key) => $value && preg_match('/(name|title)(_kh|_en)?$/', $key)) ?? $item->getKey()
        : '—';

    $date = fn ($value) => $value ? $value->format('d M Y') : '—';

    $sections = [
        'ព័ត៌មានផ្ទាល់ខ្លួន' => [
            'ភេទ' => $text($student->gender),
            'ថ្ងៃខែឆ្នាំកំណើត' => $date($student->date_of_birth),
            'សញ្ជាតិ' => $text($student->nationality),
            'សាសនា' => $text($student->religion),
            'លេខទូរស័ព្ទ' => $student->phone_number ?: '—',
            'អ៊ីមែល' => $student->email ?: '—',
        ],
        'ព័ត៌មានសិក្សា' => [
            'មហាវិទ្យាល័យ' => $text($student->faculty),
            'ដេប៉ាតឺម៉ង់' => $text($student->department),
            'ជំនាញ' => $text($student->major),
            'កម្រិតសិក្សា' => $text($student->degree),
            'វេនសិក្សា' => $text($student->studyShift),
            'អាហារូបករណ៍' => $text($student->scholarship),
            'ឆ្នាំសិក្សា' => $student->academic_year ?: '—',
            'ជំនាន់' => $student->generation ?: '—',
            'ឆ្នាំចូលរៀន' => $student->admission_year ?: '—',
            'ថ្ងៃចុះឈ្មោះ' => $date($student->enrollment_date),
            'ស្ថានភាព' => $text($student->status),
        ],
        'ព័ត៌មានគ្រួសារ' => [
            'ឈ្មោះឪពុក' => $student->dad_name ?: '—',
            'ទូរស័ព្ទឪពុក' => $student->dad_phone ?: '—',
            'ឈ្មោះម្តាយ' => $student->mom_name ?: '—',
            'ទូរស័ព្ទម្តាយ' => $student->mom_phone ?: '—',
        ],
    ];

    $homeAddress = implode(', ', array_filter([
        $student->home_number,
        $student->home_street,
        $text($student->homeVillage),
        $text($student->homeCommune),
        $text($student->homeDistrict),
        $text($student->homeCity),
    ], fn ($value) => $value !== '—' && $value !== null && $value !== ''));

    $currentAddress = implode(', ', array_filter([
        $student->current_home_number,
        $student->current_street,
        $text($student->currentVillage),
        $text($student->currentCommune),
        $text($student->currentDistrict),
        $text($student->currentCity),
    ], fn ($value) => $value !== '—' && $value !== null && $value !== ''));
@endphp

<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wght@400;500;600;700;800&display=swap');

    :root {
        --m-900: #3b0a12;
        --m-800: #5a0f1b;
        --m-700: #7a1424;
        --m-100: #fbe9ec;
        --gold: #d9a521;
        --gold-dark: #a97c0f;
    }

    .student-profile {
        font-family: 'Noto Sans Khmer', 'Khmer OS Battambang', sans-serif;
        background: #faf7f7;
        min-height: 100vh;
    }

    .student-hero {
        background: linear-gradient(120deg, var(--m-900), var(--m-800) 55%, var(--m-700));
    }

    .student-card {
        position: relative;
        overflow: hidden;
        border: 1px solid #eee3e5;
        border-radius: 1rem;
        background: #fff;
        transition: all .25s ease;
    }

    .student-card::before {
        position: absolute;
        inset: 0 0 auto;
        height: 4px;
        background: var(--bar);
        content: '';
    }

    .student-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 28px rgba(59, 10, 18, .07);
    }

    .student-label {
        color: #7c8798;
        font-size: .75rem;
        font-weight: 600;
        line-height: 1.8;
    }

    .student-value {
        color: #263244;
        font-size: .875rem;
        font-weight: 600;
        line-height: 1.9;
        overflow-wrap: anywhere;
    }

    .student-icon {
        display: flex;
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        background: #fbe9ec;
        color: var(--m-800);
    }

    .btn-student-gold {
        background: linear-gradient(135deg, #f0c24a, var(--gold));
        color: var(--m-900);
    }

    .btn-student-gold:hover {
        background: linear-gradient(135deg, #f6cf62, #e0ac28);
    }

    .student-detail {
        border-bottom: 1px solid #f1eeee;
        padding-bottom: 12px;
    }

    .student-detail:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    @media (max-width: 640px) {
        .student-hero-content {
            align-items: flex-start;
        }
    }
</style>

<div class="student-profile py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

        {{-- Student Profile Header --}}
        <section class="student-hero relative overflow-hidden rounded-2xl p-6 shadow-xl sm:p-8">

            <div class="absolute -right-10 -top-16 h-64 w-64 rounded-full border border-dashed border-[#d9a521]/40"></div>
            <div class="absolute -bottom-24 -left-10 h-64 w-64 rounded-full border border-dashed border-white/10"></div>

            <div class="student-hero-content relative z-10 flex flex-col justify-between gap-6 sm:flex-row sm:items-center">

                <div class="flex min-w-0 items-center gap-5">

                    {{-- Student Photo --}}
                    @if ($student->photo)
                        <img
                            src="{{ asset('storage/' . $student->photo) }}"
                            alt="{{ $student->s_name_en }}"
                            class="h-20 w-20 rounded-2xl border-4 border-[#d9a521]/70 object-cover shadow-lg sm:h-28 sm:w-28"
                        >
                    @else
                        <div class="flex h-20 w-20 flex-shrink-0 items-center justify-center rounded-2xl border-4 border-[#d9a521]/70 bg-gradient-to-br from-[#f3d27a] to-[#d9a521] text-3xl font-bold text-[#3b0a12] shadow-lg sm:h-28 sm:w-28">
                            {{ strtoupper(substr($student->s_name_en ?: 'S', 0, 1)) }}
                        </div>
                    @endif

                    <div class="min-w-0 text-white">

                        <span class="inline-flex items-center gap-2 rounded-full border border-[#d9a521]/40 bg-white/10 px-3 py-1.5 text-xs font-semibold text-[#f3d27a]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A9 9 0 0112 15a9 9 0 016.879 2.804M15 10a3 3 0 11-6 0 3 3 0 016 0zM12 22a10 10 0 110-20 10 10 0 010 20z"/>
                            </svg>
                            ប្រវត្តិរូបនិស្សិត
                        </span>

                        <h1 class="mt-3 truncate text-xl font-extrabold sm:text-3xl">
                            {{ $student->s_name_en }}
                        </h1>

                        <p class="mt-1 text-sm font-medium text-[#f3d27a] sm:text-base">
                            {{ $student->s_name_kh }}
                        </p>

                        <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-rose-100/90 sm:text-sm">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-4 w-4 text-[#f3d27a]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10M7 12h10M7 17h10M4 4h16v16H4z"/>
                                </svg>
                                លេខកូដ៖ {{ $student->student_code }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('students.index') }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-[#d9a521]/50 bg-white/10 px-5 py-3 text-sm font-semibold text-[#f3d27a] transition hover:bg-white/20">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                        </svg>

                        ត្រឡប់ទៅបញ្ជី
                    </a>

                    <a href="{{ route('students.edit', $student) }}"
                       class="btn-student-gold inline-flex items-center gap-2 rounded-xl px-5 py-3 text-sm font-bold shadow-lg transition hover:-translate-y-1">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>

                        កែប្រែព័ត៌មាន
                    </a>
                </div>

            </div>
        </section>

        {{-- Information Sections --}}
        <div class="grid gap-5 lg:grid-cols-2">

            @foreach ($sections as $heading => $details)

                <section
                    class="student-card p-5 shadow-sm {{ $loop->last ? 'lg:col-span-2' : '' }}"
                    style="--bar: {{ $loop->first ? 'var(--m-800)' : ($loop->last ? 'var(--gold-dark)' : 'var(--gold)') }};"
                >

                    {{-- Section Heading --}}
                    <div class="mb-5 flex items-center gap-3">

                        <div class="student-icon">
                            @if ($loop->first)
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 21a8 8 0 0116 0"/>
                                </svg>
                            @elseif ($loop->last)
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            @else
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zM12 14l6.16-3.422A12.083 12.083 0 0121 16.5M12 14l-6.16-3.422A12.083 12.083 0 003 16.5M12 14v7m-9-4.5V12"/>
                                </svg>
                            @endif
                        </div>

                        <div>
                            <h2 class="font-bold text-[#3b0a12]">
                                {{ $heading }}
                            </h2>
                            <p class="mt-0.5 text-xs text-slate-400">
                                ព័ត៌មានលម្អិតអំពី{{ $heading }}
                            </p>
                        </div>

                    </div>

                    {{-- Details --}}
                    <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">

                        @foreach ($details as $label => $value)

                            <div class="student-detail min-w-0">
                                <dt class="student-label">
                                    {{ $label }}
                                </dt>

                                <dd class="student-value mt-1">
                                    {{ $value }}
                                </dd>
                            </div>

                        @endforeach

                    </dl>
                </section>

            @endforeach

            {{-- Class and responsible staff --}}
            <section class="student-card p-5 shadow-sm lg:col-span-2" style="--bar: var(--m-800);">
                <div class="mb-5">
                    <h2 class="font-bold text-[#3b0a12]">ថ្នាក់ / បុគ្គលិកទទួលបន្ទុក</h2>
                    <p class="mt-0.5 text-xs text-slate-400">ថ្នាក់ដែលសិស្សបានចូលរៀន និងបុគ្គលិកទទួលបន្ទុក</p>
                </div>

                @if ($student->classes->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($student->classes as $class)
                            <div class="grid gap-3 rounded-xl border border-rose-100 bg-rose-50/50 p-4 sm:grid-cols-2">
                                <div>
                                    <p class="student-label">ថ្នាក់</p>
                                    <p class="student-value">{{ $class->class_name }} ({{ $class->class_code }})</p>
                                </div>
                                <div>
                                    <p class="student-label">បុគ្គលិកទទួលបន្ទុក</p>
                                    <p class="student-value">
                                        {{ $class->staff?->staff_name_kh ?? 'មិនទាន់កំណត់' }}
                                        @if ($class->staff?->staff_name_en)
                                            <span class="text-sm font-normal text-slate-500">/ {{ $class->staff->staff_name_en }}</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">សិស្សនេះមិនទាន់បានចាត់ចូលថ្នាក់ទេ។</p>
                @endif
            </section>

            {{-- Address Information --}}
            <section class="student-card p-5 shadow-sm lg:col-span-2" style="--bar: var(--gold-dark);">

                <div class="mb-5 flex items-center gap-3">

                    <div class="student-icon">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>

                    <div>
                        <h2 class="font-bold text-[#3b0a12]">
                            អាសយដ្ឋាន
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-400">
                            ព័ត៌មានទីតាំងស្នាក់នៅរបស់និស្សិត
                        </p>
                    </div>

                </div>

                <div class="grid gap-4 sm:grid-cols-2">

                    {{-- Permanent Address --}}
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">

                        <div class="mb-3 flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-[#7a1424]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10l9-7 9 7v10a1 1 0 01-1 1h-6v-7H10v7H4a1 1 0 01-1-1V10z"/>
                                </svg>
                            </span>

                            <h3 class="text-sm font-bold text-[#5a0f1b]">
                                អាសយដ្ឋានអចិន្ត្រៃយ៍
                            </h3>
                        </div>

                        <p class="text-sm leading-7 text-slate-700">
                            {{ $homeAddress ?: 'មិនមានព័ត៌មានអាសយដ្ឋានទេ។' }}
                        </p>

                    </div>

                    {{-- Current Address --}}
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">

                        <div class="mb-3 flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-[#a97c0f]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21s-7-4.438-7-11a7 7 0 1114 0c0 6.562-7 11-7 11z"/>
                                    <circle cx="12" cy="10" r="2" stroke="currentColor" stroke-width="2"/>
                                </svg>
                            </span>

                            <h3 class="text-sm font-bold text-[#5a0f1b]">
                                អាសយដ្ឋានបច្ចុប្បន្ន
                            </h3>
                        </div>

                        <p class="text-sm leading-7 text-slate-700">
                            {{ $currentAddress ?: 'មិនមានព័ត៌មានអាសយដ្ឋានទេ។' }}
                        </p>

                    </div>

                </div>
            </section>

        </div>

        {{-- Footer --}}
        <div class="flex flex-col items-center justify-between gap-2 border-t border-rose-100 pt-5 text-xs text-slate-400 sm:flex-row">
            <p>ប្រព័ន្ធគ្រប់គ្រងនិស្សិត</p>
            <p>ព័ត៌មានប្រវត្តិរូបនិស្សិត</p>
        </div>

    </div>
</div>
@endsection