@extends('layouts.app')

@section('content')
<style>
    :root {
        --m-900: #3b0a12; --m-800: #5a0f1b; --m-700: #7a1424; --m-600: #9a1b2f;
        --m-100: #fbe9ec; --m-50: #fdf4f5;
        --gold: #d9a521; --gold-dark: #a97c0f; --gold-soft: #fdf6e0;
    }
    .font-display { font-family: 'Kh Battambang', 'Inter', sans-serif;  }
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
    .form-card { position: relative; }
    .form-card::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: linear-gradient(90deg, var(--m-800), var(--gold)); }
    .field:focus { border-color: var(--m-600); box-shadow: 0 0 0 4px rgba(154,27,47,.12); background: #fff; }
    .field:hover:not(:focus) { border-color: #e3c4ca; }
</style>

@php
    $class = $class ?? null;
    $isEditing = $class && $class->exists;

    $inputClass = 'field w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400';
    $selectClass = 'field w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition';
    $labelClass = 'mb-2 block text-sm font-semibold text-[#3b0a12]';
@endphp

<div class="min-h-screen page-bg py-8">
    <div class="mx-auto max-w-9xl space-y-6 px-4 sm:px-6 lg:px-8">

        {{-- HEADER --}}
        <div class="brand-hero relative overflow-hidden rounded-2xl p-6 shadow-lg sm:p-8">
            <div class="absolute -right-10 -top-16 h-64 w-64 rounded-full border border-dashed border-[#d9a521]/40"></div>
            <div class="absolute -right-2 -top-8 h-44 w-44 rounded-full border border-[#d9a521]/30"></div>
            <div class="absolute bottom-6 right-24 h-5 w-5 rounded-full bg-[#d9a521]/70"></div>

            <div class="relative z-10 flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                <div>
                    <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-[#d9a521]/40 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wider text-[#f3d27a]">
                        <span class="h-2 w-2 rounded-full bg-[#d9a521]"></span>
                        CLASS MANAGEMENT
                    </div>
                    <h1 class="font-display text-3xl font-bold text-white sm:text-4xl">
                        {{ $isEditing ? 'កែប្រែព័ត៌មានថ្នាក់' : 'បន្ថែមថ្នាក់ថ្មី' }}
                    </h1>
                    <p class="mt-2 text-sm text-rose-100/90">
                        {{ $isEditing ? 'Update class information.' : 'Create a new class.' }}
                    </p>
                </div>

                <a href="{{ route('classes.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#d9a521]/50 bg-white/10 px-5 py-3 text-sm font-semibold text-[#f3d27a] backdrop-blur transition hover:bg-[#d9a521] hover:text-[#3b0a12]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    ត្រឡប់ក្រោយ
                </a>
            </div>
        </div>

        {{-- VALIDATION ERRORS --}}
        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 border-l-4 border-l-[#9a1b2f] bg-[#fdf4f5] p-5">
                <h3 class="font-bold text-[#5a0f1b]">សូមពិនិត្យព័ត៌មានឡើងវិញ</h3>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- FORM --}}
        <form id="classForm" method="POST"
              action="{{ $isEditing ? route('classes.update', $class) : route('classes.store') }}"
              class="space-y-6">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">
                <div class="border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">ព័ត៌មានថ្នាក់ · Class Information</h2>
                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">

                    <div>
                        <label for="class_code" class="{{ $labelClass }}">កូដថ្នាក់ <span class="font-normal text-slate-400">· Class code</span> <span class="text-red-500">*</span></label>
                        <input id="class_code" name="class_code" type="text" required maxlength="50"
                               value="{{ old('class_code', $class->class_code ?? '') }}"
                               class="{{ $inputClass }}">
                        @error('class_code')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="class_name" class="{{ $labelClass }}">ឈ្មោះថ្នាក់ <span class="font-normal text-slate-400">· Class name</span> <span class="text-red-500">*</span></label>
                        <input id="class_name" name="class_name" type="text" required maxlength="100"
                               value="{{ old('class_name', $class->class_name ?? '') }}"
                               class="{{ $inputClass }}">
                        @error('class_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="major_id" class="{{ $labelClass }}">ជំនាញ <span class="font-normal text-slate-400">· Major</span> <span class="text-red-500">*</span></label>
                        <select id="major_id" name="major_id" required class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសជំនាញ</option>
                            @foreach ($majors as $item)
                                <option value="{{ $item->major_id }}" @selected(old('major_id', $class->major_id ?? '') == $item->major_id)>
                                    {{ $item->major_name_kh }}
                                </option>
                            @endforeach
                        </select>
                        @error('major_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="year_level" class="{{ $labelClass }}">ឆ្នាំទី <span class="font-normal text-slate-400">· Year level</span> <span class="text-red-500">*</span></label>
                        <input id="year_level" name="year_level" type="number" required min="1" max="6"
                               value="{{ old('year_level', $class->year_level ?? 1) }}"
                               class="{{ $inputClass }}">
                        @error('year_level')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="study_shift_id" class="{{ $labelClass }}">វេនសិក្សា <span class="font-normal text-slate-400">· Study shift</span></label>
                        <select id="study_shift_id" name="study_shift_id" class="{{ $selectClass }}">
                            <option value="">មិនទាន់កំណត់</option>
                            @foreach ($studyShifts as $item)
                                <option value="{{ $item->shift_id }}" @selected(old('study_shift_id', $class->study_shift_id ?? '') == $item->shift_id)>
                                    {{ $item->shift_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('study_shift_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="semester_id" class="{{ $labelClass }}">ឆមាស <span class="font-normal text-slate-400">· Semester</span> <span class="text-red-500">*</span></label>
                        <select id="semester_id" name="semester_id" required class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសឆមាស</option>
                            @foreach ($semesters as $item)
                                <option value="{{ $item->semester_id }}" @selected(old('semester_id', $class->semester_id ?? '') == $item->semester_id)>
                                    {{ $item->semester_name }} ({{ $item->academic_year }})
                                </option>
                            @endforeach
                        </select>
                        @error('semester_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="instructor_id" class="{{ $labelClass }}">សាស្ត្រាចារ្យបង្រៀន <span class="font-normal text-slate-400">· Instructor</span></label>
                        <select id="instructor_id" name="instructor_id" class="{{ $selectClass }}">
                            <option value="">មិនទាន់កំណត់</option>
                            @foreach ($instructors as $item)
                                <option value="{{ $item->instructor_id }}" @selected(old('instructor_id', $class->instructor_id ?? '') == $item->instructor_id)>
                                    {{ $item->s_name_kh ?: $item->s_name_en }}{{ $item->is_active ? '' : ' (អសកម្ម)' }}
                                </option>
                            @endforeach
                        </select>
                        @error('instructor_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="staff_id" class="{{ $labelClass }}">បុគ្គលិកទទួលបន្ទុក <span class="font-normal text-slate-400">· Responsible staff</span></label>
                        <select id="staff_id" name="staff_id" class="{{ $selectClass }}">
                            <option value="">មិនទាន់កំណត់</option>
                            @foreach ($staffMembers as $item)
                                <option value="{{ $item->staff_id }}" @selected(old('staff_id', $class->staff_id ?? '') == $item->staff_id)>
                                    {{ $item->staff_name_kh }}{{ $item->staff_name_en ? ' / ' . $item->staff_name_en : '' }}{{ $item->is_active ? '' : ' (អសកម្ម)' }}
                                </option>
                            @endforeach
                        </select>
                        @error('staff_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                </div>
            </section>

<div class="sticky bottom-0 z-20 rounded-2xl border border-[#e3c4ca] border-t-2 border-t-[#d9a521] bg-white/95 p-4 shadow-lg backdrop-blur sm:px-6">

                <div class="flex flex-col-reverse justify-between gap-3 sm:flex-row sm:items-center">

                    <p class="text-xs text-slate-400">
                        <span class="text-red-500">*</span> ចាំបាច់ត្រូវបំពេញ
                    </p>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row">

                        <a href="{{ route('classes.index') }}"
                           class="inline-flex items-center justify-center rounded-xl border border-[#e3c4ca] px-6 py-3 text-sm font-semibold text-[#7a1424] transition hover:bg-[#fdf4f5]">
                            បោះបង់
                        </a>

                        <button type="submit"
                                id="submitButton"
                                class="inline-flex items-center justify-center gap-2 btn-gold rounded-xl px-7 py-3 text-sm font-bold shadow-md shadow-[#d9a521]/30 transition hover:-translate-y-0.5">

                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M5 13l4 4L19 7"/>
                            </svg>

                            {{ $isEditing ? 'រក្សាទុកការកែប្រែ' : 'រក្សាទុក' }}

                        </button>

                    </div>

                </div>
            </div>

        </form>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('vendor/cambodia-address/cambodia-address.js') }}?v=2"></script>
<script>
    // search box (5 results) on the dropdowns
    if (window.CambodiaAddress) {
        ['major_id', 'semester_id', 'study_shift_id', 'instructor_id', 'staff_id'].forEach(function (id) {
            CambodiaAddress.searchable(document.getElementById(id), { lang: 'km', maxResults: 5 });
        });
    }

    const classForm = document.getElementById('classForm');
    let confirmedSubmit = false;

    classForm.addEventListener('submit', function (e) {
        if (confirmedSubmit) return;
        e.preventDefault();

        Swal.fire({
            title: @json($isEditing ? 'រក្សាទុកការកែប្រែ?' : 'បង្កើតថ្នាក់ថ្មី?'),
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#7a1424',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'បាទ/ចាស',
            cancelButtonText: 'បោះបង់',
            reverseButtons: true,
            focusCancel: true
        }).then(function (result) {
            if (!result.isConfirmed) return;
            confirmedSubmit = true;
            document.getElementById('submitButton').disabled = true;
            classForm.submit();
        });
    });

    @if (session('success'))
        Swal.fire({ icon: 'success', title: 'ជោគជ័យ!', text: @json(session('success')), confirmButtonColor: '#7a1424', timer: 2500 });
    @endif
</script>
@endsection