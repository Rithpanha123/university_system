@extends('layouts.app')

@section('content')
<style>
    :root {
        --m-900: #3b0a12; --m-800: #5a0f1b; --m-700: #7a1424; --m-600: #9a1b2f;
        --m-100: #fbe9ec; --m-50: #fdf4f5;
        --gold: #d9a521; --gold-dark: #a97c0f; --gold-soft: #fdf6e0;
    }

    .font-display {
        font-family: 'Noto Serif Khmer', 'Khmer OS Battambang', serif;
    }

    .page-bg { background: #faf6f6; }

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

    .form-card { position: relative; }

    .form-card::before {
        content: '';
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--m-800), var(--gold));
    }

    .field:focus {
        border-color: var(--m-600);
        box-shadow: 0 0 0 4px rgba(154,27,47,.12);
        background: #fff;
    }

    .field:hover:not(:focus) {
        border-color: #e3c4ca;
    }
</style>

@php
    $isEditing = $student->exists;

    $inputClass = 'field w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400';

    $selectClass = 'field w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition';

    $labelClass = 'mb-2 block text-sm font-semibold text-[#3b0a12]';

    // អាសយដ្ឋាន៖ ខេត្ត/រាជធានី → ស្រុក/ខណ្ឌ → ឃុំ/សង្កាត់ → ភូមិ
    $addressFields = fn (string $prefix) => [
        ['level' => 'province', 'name' => "{$prefix}_city_id", 'label' => 'ខេត្ត/រាជធានី'],
        ['level' => 'district', 'name' => "{$prefix}_district_id", 'label' => 'ស្រុក/ខណ្ឌ'],
        ['level' => 'commune', 'name' => "{$prefix}_commune_id", 'label' => 'ឃុំ/សង្កាត់'],
        ['level' => 'village', 'name' => "{$prefix}_village_id", 'label' => 'ភូមិ'],
    ];

    $formatDate = fn ($value) => $value
        ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d')
        : '';

    $optionText = fn ($item) => collect($item->getAttributes())
        ->first(fn ($value, $key) => $value && preg_match('/(name|title)(_kh|_en)?$/', $key))
        ?? $item->getKey();

    $homeAddress = $addressFields('home');
    $currentAddress = $addressFields('current');
@endphp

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
                        ប្រព័ន្ធគ្រប់គ្រងនិស្សិត
                    </div>

                    <h1 class="font-display text-3xl font-bold text-white sm:text-4xl">
                        {{ $isEditing ? 'កែប្រែព័ត៌មាននិស្សិត' : 'បន្ថែមនិស្សិតថ្មី' }}
                    </h1>

                    <p class="mt-2 text-sm text-rose-100/90">
                        {{ $isEditing ? 'កែប្រែ និងធ្វើបច្ចុប្បន្នភាពព័ត៌មាននិស្សិត។' : 'បំពេញព័ត៌មានដើម្បីបង្កើតប្រវត្តិរូបនិស្សិតថ្មី។' }}
                    </p>
                </div>

                <a href="{{ route('students.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#d9a521]/50 bg-white/10 px-5 py-3 text-sm font-semibold text-[#f3d27a] backdrop-blur transition hover:bg-[#d9a521] hover:text-[#3b0a12]">

                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>

                    ត្រឡប់ទៅបញ្ជីនិស្សិត
                </a>

            </div>
        </div>

        {{-- សារកំហុសក្នុងការបំពេញ Form --}}
        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 border-l-4 border-l-[#9a1b2f] bg-[#fdf4f5] p-5">
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#fbe9ec] font-bold text-[#9a1b2f]">
                        !
                    </div>

                    <div>
                        <h3 class="font-bold text-[#5a0f1b]">សូមពិនិត្យព័ត៌មានដែលបានបំពេញ</h3>
                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        {{-- ទម្រង់បំពេញព័ត៌មាន --}}
        <form id="staffForm"
              method="POST"
              action="{{ $isEditing ? route('students.update', $student) : route('students.store') }}"
              enctype="multipart/form-data"
              class="space-y-6">

            @csrf

            @if ($isEditing)
                @method('PUT')
            @endif

            {{-- រូបថតនិស្សិត --}}
            <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

                <div class="border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">រូបថតនិស្សិត</h2>
                    <p class="mt-1 text-xs text-slate-500">បញ្ចូលរូបថតសម្រាប់សម្គាល់អត្តសញ្ញាណនិស្សិត។</p>
                </div>

                <div class="flex flex-col gap-5 p-6 sm:flex-row sm:items-center">

                    <div class="shrink-0">
                        <img id="photoPreview"
                             src="{{ $student->photo ? asset('storage/' . $student->photo) : '' }}"
                             alt="រូបថតនិស្សិត"
                             class="{{ $student->photo ? '' : 'hidden' }} h-28 w-28 rounded-2xl border-4 border-[#d9a521]/50 object-cover shadow-sm">

                        <div id="photoPlaceholder"
                             class="{{ $student->photo ? 'hidden' : 'flex' }} h-28 w-28 items-center justify-center rounded-2xl border-2 border-dashed border-[#d9a521]/60 bg-[#fdf6e0] text-[#a97c0f]">

                            <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM5 21a7 7 0 0114 0H5z"/>
                            </svg>
                        </div>
                    </div>

                    <div class="flex-1">
                        <label for="photo" class="{{ $labelClass }}">ជ្រើសរើសរូបថត</label>

                        <input id="photo"
                               name="photo"
                               type="file"
                               accept="image/jpeg,image/png,image/webp"
                               class="{{ $inputClass }} file:mr-4 file:rounded-lg file:border-0 file:bg-[#fbe9ec] file:px-4 file:py-2 file:text-xs file:font-semibold file:text-[#7a1424] hover:file:bg-[#f6d5db]">

                        <p class="mt-2 text-xs text-slate-400">
                            ប្រភេទឯកសារដែលអាចប្រើបាន៖ JPG, JPEG, PNG, WEBP។
                        </p>
                    </div>

                </div>
            </section>

            {{-- ព័ត៌មានផ្ទាល់ខ្លួន --}}
            <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

                <div class="border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">ព័ត៌មានផ្ទាល់ខ្លួន</h2>
                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2 lg:grid-cols-3">

                    <div>
                        <label for="student_code" class="{{ $labelClass }}">លេខកូដនិស្សិត <span class="text-red-500">*</span></label>
                        <input id="student_code" name="student_code" type="text" required
                               value="{{ old('student_code', $student->student_code) }}"
                               placeholder="បញ្ចូលលេខកូដនិស្សិត"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="s_name_kh" class="{{ $labelClass }}">ឈ្មោះជាភាសាខ្មែរ <span class="text-red-500">*</span></label>
                        <input id="s_name_kh" name="s_name_kh" type="text" required
                               value="{{ old('s_name_kh', $student->s_name_kh) }}"
                               placeholder="បញ្ចូលឈ្មោះជាភាសាខ្មែរ"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="s_name_en" class="{{ $labelClass }}">ឈ្មោះជាភាសាអង់គ្លេស <span class="text-red-500">*</span></label>
                        <input id="s_name_en" name="s_name_en" type="text" required
                               value="{{ old('s_name_en', $student->s_name_en) }}"
                               placeholder="បញ្ចូលឈ្មោះជាភាសាអង់គ្លេស"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="gender_id" class="{{ $labelClass }}">ភេទ</label>
                        <select id="gender_id" name="gender_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសភេទ</option>
                            @foreach ($genders as $item)
                                <option value="{{ $item->gender_id }}" @selected(old('gender_id', $student->gender_id) == $item->gender_id)>
                                    {{ $optionText($item) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="date_of_birth" class="{{ $labelClass }}">ថ្ងៃខែឆ្នាំកំណើត</label>
                        <input id="date_of_birth" name="date_of_birth" type="date"
                               value="{{ old('date_of_birth', $formatDate($student->date_of_birth)) }}"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="nationality_id" class="{{ $labelClass }}">សញ្ជាតិ</label>
                        <select id="nationality_id" name="nationality_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសសញ្ជាតិ</option>
                            @foreach ($nationalities as $item)
                                <option value="{{ $item->nationality_id }}" @selected(old('nationality_id', $student->nationality_id) == $item->nationality_id)>
                                    {{ $optionText($item) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="religion_id" class="{{ $labelClass }}">សាសនា</label>
                        <select id="religion_id" name="religion_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសសាសនា</option>
                            @foreach ($religions as $item)
                                <option value="{{ $item->religion_id }}" @selected(old('religion_id', $student->religion_id) == $item->religion_id)>
                                    {{ $optionText($item) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="phone_number" class="{{ $labelClass }}">លេខទូរស័ព្ទ</label>
                        <input id="phone_number" name="phone_number" type="text"
                               value="{{ old('phone_number', $student->phone_number) }}"
                               placeholder="បញ្ចូលលេខទូរស័ព្ទ"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="email" class="{{ $labelClass }}">អ៊ីមែល</label>
                        <input id="email" name="email" type="email"
                               value="{{ old('email', $student->email) }}"
                               placeholder="បញ្ចូលអាសយដ្ឋានអ៊ីមែល"
                               class="{{ $inputClass }}">
                    </div>

                </div>
            </section>

            {{-- ព័ត៌មានអំពីការសិក្សា --}}
            <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

                <div class="border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">ព័ត៌មានអំពីការសិក្សា</h2>
                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2 lg:grid-cols-3">

                    <div>
                        <label for="faculty_id" class="{{ $labelClass }}">មហាវិទ្យាល័យ</label>
                        <select id="faculty_id" name="faculty_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសមហាវិទ្យាល័យ</option>
                            @foreach ($faculties as $item)
                                <option value="{{ $item->faculty_id }}" @selected(old('faculty_id', $student->faculty_id) == $item->faculty_id)>
                                    {{ $optionText($item) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="department_id" class="{{ $labelClass }}">ដេប៉ាតឺម៉ង់</label>
                        <select id="department_id" name="department_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសដេប៉ាតឺម៉ង់</option>
                            @foreach ($departments as $item)
                                <option value="{{ $item->department_id }}" @selected(old('department_id', $student->department_id) == $item->department_id)>
                                    {{ $optionText($item) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="major_id" class="{{ $labelClass }}">ជំនាញឯកទេស</label>
                        <select id="major_id" name="major_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសជំនាញឯកទេស</option>
                            @foreach ($majors as $item)
                                <option value="{{ $item->major_id }}" @selected(old('major_id', $student->major_id) == $item->major_id)>
                                    {{ $optionText($item) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="degree_id" class="{{ $labelClass }}">កម្រិតសិក្សា</label>
                        <select id="degree_id" name="degree_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសកម្រិតសិក្សា</option>
                            @foreach ($degrees as $item)
                                <option value="{{ $item->degree_id }}" @selected(old('degree_id', $student->degree_id) == $item->degree_id)>
                                    {{ $optionText($item) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="study_shift_id" class="{{ $labelClass }}">វេនសិក្សា</label>
                        <select id="study_shift_id" name="study_shift_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសវេនសិក្សា</option>
                            @foreach ($studyShifts as $item)
                                <option value="{{ $item->shift_id }}" @selected(old('study_shift_id', $student->study_shift_id) == $item->shift_id)>
                                    {{ $optionText($item) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="scholarship_id" class="{{ $labelClass }}">អាហារូបករណ៍</label>
                        <select id="scholarship_id" name="scholarship_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសអាហារូបករណ៍</option>
                            @foreach ($scholarships as $item)
                                <option value="{{ $item->scholarship_id }}" @selected(old('scholarship_id', $student->scholarship_id) == $item->scholarship_id)>
                                    {{ $optionText($item) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="admission_year" class="{{ $labelClass }}">ឆ្នាំចូលសិក្សា</label>
                        <input id="admission_year" name="admission_year" type="text"
                               value="{{ old('admission_year', $student->admission_year) }}"
                               placeholder="ឧ. ២០២៤"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="academic_year" class="{{ $labelClass }}">ឆ្នាំសិក្សា</label>
                        <input id="academic_year" name="academic_year" type="text"
                               value="{{ old('academic_year', $student->academic_year) }}"
                               placeholder="ឧ. ២០២៤-២០២៥"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="generation" class="{{ $labelClass }}">ជំនាន់</label>
                        <input id="generation" name="generation" type="text"
                               value="{{ old('generation', $student->generation) }}"
                               placeholder="បញ្ចូលជំនាន់"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="enrollment_date" class="{{ $labelClass }}">កាលបរិច្ឆេទចុះឈ្មោះចូលរៀន</label>
                        <input id="enrollment_date" name="enrollment_date" type="date"
                               value="{{ old('enrollment_date', $formatDate($student->enrollment_date)) }}"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="status_id" class="{{ $labelClass }}">ស្ថានភាពនិស្សិត</label>
                        <select id="status_id" name="status_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសស្ថានភាព</option>
                            @foreach ($statuses as $item)
                                <option value="{{ $item->status_id }}" @selected(old('status_id', $student->status_id) == $item->status_id)>
                                    {{ $optionText($item) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                </div>
            </section>

            {{-- ព័ត៌មានអាណាព្យាបាល --}}
            <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

                <div class="border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">ព័ត៌មានអាណាព្យាបាល</h2>
                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2 lg:grid-cols-3">

                    <div>
                        <label for="dad_name" class="{{ $labelClass }}">ឈ្មោះឪពុក</label>
                        <input id="dad_name" name="dad_name" type="text"
                               value="{{ old('dad_name', $student->dad_name) }}"
                               placeholder="បញ្ចូលឈ្មោះឪពុក"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="dad_phone" class="{{ $labelClass }}">លេខទូរស័ព្ទឪពុក</label>
                        <input id="dad_phone" name="dad_phone" type="text"
                               value="{{ old('dad_phone', $student->dad_phone) }}"
                               placeholder="បញ្ចូលលេខទូរស័ព្ទឪពុក"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="mom_name" class="{{ $labelClass }}">ឈ្មោះម្តាយ</label>
                        <input id="mom_name" name="mom_name" type="text"
                               value="{{ old('mom_name', $student->mom_name) }}"
                               placeholder="បញ្ចូលឈ្មោះម្តាយ"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="mom_phone" class="{{ $labelClass }}">លេខទូរស័ព្ទម្តាយ</label>
                        <input id="mom_phone" name="mom_phone" type="text"
                               value="{{ old('mom_phone', $student->mom_phone) }}"
                               placeholder="បញ្ចូលលេខទូរស័ព្ទម្តាយ"
                               class="{{ $inputClass }}">
                    </div>

                </div>
            </section>

            {{-- អាសយដ្ឋានអចិន្ត្រៃយ៍ --}}
            <section data-address class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

                <div class="flex items-center gap-3 border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#fbe9ec] text-[#7a1424]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 10l9-7 9 7v10a1 1 0 01-1 1H4a1 1 0 01-1-1V10z"/>
                        </svg>
                    </div>

                    <div>
                        <h2 class="font-display text-lg font-bold text-[#3b0a12]">អាសយដ្ឋានអចិន្ត្រៃយ៍</h2>
                        <p class="text-xs text-slate-500">អាសយដ្ឋានលំនៅឋានអចិន្ត្រៃយ៍របស់និស្សិត។</p>
                    </div>

                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">

                    <div>
                        <label for="home_number" class="{{ $labelClass }}">លេខផ្ទះ</label>
                        <input id="home_number" name="home_number"
                               value="{{ old('home_number', $student->home_number) }}"
                               maxlength="10"
                               placeholder="បញ្ចូលលេខផ្ទះ"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="home_street" class="{{ $labelClass }}">ផ្លូវ</label>
                        <input id="home_street" name="home_street"
                               value="{{ old('home_street', $student->home_street) }}"
                               maxlength="20"
                               placeholder="បញ្ចូលលេខផ្លូវ"
                               class="{{ $inputClass }}">
                    </div>

                    @foreach ($homeAddress as $field)
                        @php $selected = old($field['name'], $student->{$field['name']}); @endphp
                        <div>
                            <label for="{{ $field['name'] }}" class="{{ $labelClass }}">
                                {{ $field['label'] }}
                            </label>

                            <select id="{{ $field['name'] }}"
                                    name="{{ $field['name'] }}"
                                    class="{{ $selectClass }}"
                                    data-level="{{ $field['level'] }}"
                                    data-value="{{ $selected }}">

                                <option value="{{ $selected }}">{{ $field['label'] }}</option>

                            </select>
                        </div>
                    @endforeach

                </div>
            </section>

            {{-- អាសយដ្ឋានបច្ចុប្បន្ន --}}
            <section data-address class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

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
                        <p class="text-xs text-slate-500">ទីតាំងដែលនិស្សិតកំពុងស្នាក់នៅបច្ចុប្បន្ន។</p>
                    </div>

                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">

                    <div>
                        <label for="current_home_number" class="{{ $labelClass }}">លេខផ្ទះ</label>
                        <input id="current_home_number" name="current_home_number"
                               value="{{ old('current_home_number', $student->current_home_number) }}"
                               maxlength="10"
                               placeholder="បញ្ចូលលេខផ្ទះ"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="current_street" class="{{ $labelClass }}">ផ្លូវ</label>
                        <input id="current_street" name="current_street"
                               value="{{ old('current_street', $student->current_street) }}"
                               maxlength="20"
                               placeholder="បញ្ចូលលេខផ្លូវ"
                               class="{{ $inputClass }}">
                    </div>

                    @foreach ($currentAddress as $field)
                        @php $selected = old($field['name'], $student->{$field['name']}); @endphp
                        <div>
                            <label for="{{ $field['name'] }}" class="{{ $labelClass }}">
                                {{ $field['label'] }}
                            </label>

                            <select id="{{ $field['name'] }}"
                                    name="{{ $field['name'] }}"
                                    class="{{ $selectClass }}"
                                    data-level="{{ $field['level'] }}"
                                    data-value="{{ $selected }}">

                                <option value="{{ $selected }}">{{ $field['label'] }}</option>

                            </select>
                        </div>
                    @endforeach

                </div>
            </section>

            {{-- ប៊ូតុងរក្សាទុក --}}
            <div class="sticky bottom-0 z-20 rounded-2xl border border-[#e3c4ca] border-t-2 border-t-[#d9a521] bg-white/95 p-4 shadow-lg backdrop-blur sm:px-6">

                <div class="flex flex-col-reverse justify-between gap-3 sm:flex-row sm:items-center">

                    <p class="text-xs text-slate-400">
                        <span class="text-red-500">*</span> ជាព័ត៌មានដែលត្រូវបំពេញ
                    </p>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row">

                        <a href="{{ route('students.index') }}"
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

                            {{ $isEditing ? 'កែប្រែព័ត៌មាននិស្សិត' : 'រក្សាទុកនិស្សិត' }}

                        </button>

                    </div>

                </div>
            </div>

        </form>

        {{-- បាតទំព័រ --}}
        <div class="border-t border-[#e8d9dc] pt-5 text-center">
            <p class="text-xs text-slate-400">
                ប្រព័ន្ធគ្រប់គ្រងនិស្សិត
            </p>
        </div>

    </div>
</div>

{{-- SWEETALERT2 --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('vendor/cambodia-address/cambodia-address.js') }}?v=2"></script>

<script>

    // បង្ហាញរូបថតជាមុន
    document.getElementById('photo').addEventListener('change', function(event) {

        const file = event.target.files[0];

        if (!file) return;

        if (!file.type.startsWith('image/')) {
            Swal.fire({
                icon: 'error',
                title: 'ឯកសារមិនត្រឹមត្រូវ',
                text: 'សូមជ្រើសរើសឯកសារជារូបភាព។',
                confirmButtonText: 'យល់ព្រម',
                confirmButtonColor: '#7a1424'
            });

            this.value = '';
            return;
        }

        const reader = new FileReader();

        reader.onload = function(e) {
            const preview = document.getElementById('photoPreview');
            const placeholder = document.getElementById('photoPlaceholder');

            preview.src = e.target.result;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
        };

        reader.readAsDataURL(file);
    });


    // ជ្រើសរើសអាសយដ្ឋានតាមលំដាប់
    if (window.CambodiaAddress) {

        document.querySelectorAll('[data-address]').forEach(function (section) {
            CambodiaAddress.attach(section, {
                dataUrl: @json(asset('vendor/cambodia-address/cambodia-address.json'))
            });
        });

        // ប្រអប់ស្វែងរកសម្រាប់ព័ត៌មានផ្សេងៗ
        [
            'gender_id',
            'nationality_id',
            'religion_id',
            'faculty_id',
            'department_id',
            'major_id',
            'degree_id',
            'study_shift_id',
            'scholarship_id',
            'status_id'
        ].forEach(function (id) {

            const element = document.getElementById(id);

            if (element) {
                CambodiaAddress.searchable(element, {
                    lang: 'en',
                    maxResults: 5
                });
            }

        });

    } else {
        console.error('រកមិនឃើញឯកសារ cambodia-address.js');
    }


    // បញ្ជាក់មុនពេលរក្សាទុក
    const staffForm = document.getElementById('staffForm');

    let confirmedSubmit = false;

    staffForm.addEventListener('submit', function(e) {

        if (confirmedSubmit) return;

        e.preventDefault();

        Swal.fire({

            title: @json($isEditing ? 'តើអ្នកចង់កែប្រែព័ត៌មាននិស្សិតមែនទេ?' : 'តើអ្នកចង់បន្ថែមនិស្សិតថ្មីមែនទេ?'),

            text: @json($isEditing
                ? 'តើអ្នកប្រាកដថាចង់កែប្រែព័ត៌មាននិស្សិតនេះមែនទេ?'
                : 'តើអ្នកប្រាកដថាចង់បង្កើតប្រវត្តិរូបនិស្សិតថ្មីនេះមែនទេ?'),

            icon: 'question',

            showCancelButton: true,

            confirmButtonColor: '#7a1424',
            cancelButtonColor: '#64748b',

            confirmButtonText: @json($isEditing ? 'បាទ/ចាស កែប្រែ' : 'បាទ/ចាស រក្សាទុក'),
            cancelButtonText: 'បោះបង់',

            reverseButtons: true,
            focusCancel: true,

            customClass: {
                popup: 'rounded-2xl',
                confirmButton: 'rounded-xl px-5 py-2.5',
                cancelButton: 'rounded-xl px-5 py-2.5'
            }

        }).then((result) => {

            if (result.isConfirmed) {

                confirmedSubmit = true;

                document.getElementById('submitButton').disabled = true;

                document.getElementById('submitButton').innerHTML = `
                    <svg class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10"
                            stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    កំពុងដំណើរការ...
                `;

                staffForm.submit();
            }

        });

    });


    // ស្ដារប៊ូតុងក្រោយពេលចុច Back
    const submitButtonHtml = document.getElementById('submitButton').innerHTML;

    window.addEventListener('pageshow', function (event) {

        if (!event.persisted) return;

        const button = document.getElementById('submitButton');

        confirmedSubmit = false;
        button.disabled = false;
        button.innerHTML = submitButtonHtml;

    });


    // បន្លិចប្រអប់ដែលមានកំហុស
    @json($errors->keys()).forEach(function (name) {

        const field = document.getElementById(name);

        if (!field) return;

        const visible = field.closest('.ca-box')?.querySelector('.ca-toggle') || field;

        visible.style.borderColor = '#dc2626';

    });


    // សារជោគជ័យ
    @if (session('success'))
        Swal.fire({
            icon: 'success',
            title: 'ជោគជ័យ!',
            text: @json(session('success')),
            confirmButtonText: 'យល់ព្រម',
            confirmButtonColor: '#7a1424',
            timer: 2500,
            timerProgressBar: true
        });
    @endif


    // សារកំហុស
    @if (session('error'))
        Swal.fire({
            icon: 'error',
            title: 'មានបញ្ហាកើតឡើង!',
            text: @json(session('error')),
            confirmButtonText: 'យល់ព្រម',
            confirmButtonColor: '#7a1424'
        });
    @endif


    // សារកំហុសពេលបំពេញព័ត៌មាន
    @if ($errors->any())
        Swal.fire({
            icon: 'error',
            title: 'មានកំហុសក្នុងការបំពេញព័ត៌មាន',
            text: 'សូមពិនិត្យ និងកែតម្រូវព័ត៌មានដែលបានបំពេញឡើងវិញ។',
            confirmButtonText: 'យល់ព្រម',
            confirmButtonColor: '#7a1424'
        });
    @endif

</script>

@endsection