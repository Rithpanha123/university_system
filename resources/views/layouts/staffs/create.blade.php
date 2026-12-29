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
    .form-card { position: relative; }
    .form-card::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: linear-gradient(90deg, var(--m-800), var(--gold)); }
    .field:focus { border-color: var(--m-600); box-shadow: 0 0 0 4px rgba(154,27,47,.12); background: #fff; }
    .field:hover:not(:focus) { border-color: #e3c4ca; }
</style>

@php
    $isEditing = $staff->exists;

    $inputClass = 'field w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400';

    $selectClass = 'field w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition';

    $labelClass = 'mb-2 block text-sm font-semibold text-[#3b0a12]';

    // ខេត្ត/រាជធានី → ស្រុក/ខណ្ឌ → ឃុំ/សង្កាត់ → ភូមិ (ទាញយកទិន្នន័យតាម cambodia-address.js)
    $addressFields = fn (string $prefix) => [
        ['level' => 'province', 'name' => "{$prefix}_city_id", 'label' => 'ខេត្ត/រាជធានី'],
        ['level' => 'district', 'name' => "{$prefix}_district_id", 'label' => 'ស្រុក/ខណ្ឌ'],
        ['level' => 'commune', 'name' => "{$prefix}_commune_id", 'label' => 'ឃុំ/សង្កាត់'],
        ['level' => 'village', 'name' => "{$prefix}_village_id", 'label' => 'ភូមិ'],
    ];

    // ដំណើរការបាន ទោះបី Model មិនបានកំណត់ Date Cast ក៏ដោយ
    $formatDate = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d') : '';

    $homeAddress = $addressFields('home');
    $currentAddress = $addressFields('current');
@endphp

<div class="min-h-screen page-bg py-8">
    <div class="mx-auto max-w-9xl space-y-6 px-4 sm:px-6 lg:px-8">

        {{-- ផ្នែកក្បាលទំព័រ --}}
        <div class="brand-hero relative overflow-hidden rounded-2xl p-6 shadow-lg sm:p-8">

            <div class="absolute -right-10 -top-16 h-64 w-64 rounded-full border border-dashed border-[#d9a521]/40"></div>
            <div class="absolute -right-2 -top-8 h-44 w-44 rounded-full border border-[#d9a521]/30"></div>
            <div class="absolute bottom-6 right-24 h-5 w-5 rounded-full bg-[#d9a521]/70"></div>

            <div class="relative z-10 flex flex-col justify-between gap-5 sm:flex-row sm:items-center">

                <div>
                    <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-[#d9a521]/40 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wider text-[#f3d27a]">
                        <span class="h-2 w-2 rounded-full bg-[#d9a521]"></span>
                        ការគ្រប់គ្រងធនធានមនុស្ស
                    </div>

                    <h1 class="font-display text-3xl font-bold text-white sm:text-4xl">
                        {{ $isEditing ? 'កែប្រែព័ត៌មានបុគ្គលិក' : 'បន្ថែមបុគ្គលិកថ្មី' }}
                    </h1>

                    <p class="mt-2 text-sm text-rose-100/90">
                        {{ $isEditing ? 'ធ្វើបច្ចុប្បន្នភាព និងគ្រប់គ្រងព័ត៌មានបុគ្គលិក។' : 'បង្កើតប្រវត្តិរូបបុគ្គលិកថ្មី និងបញ្ចូលព័ត៌មានផ្ទាល់ខ្លួន។' }}
                    </p>
                </div>

                <a href="{{ route('staff.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#d9a521]/50 bg-white/10 px-5 py-3 text-sm font-semibold text-[#f3d27a] backdrop-blur transition hover:bg-[#d9a521] hover:text-[#3b0a12]">

                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>

                    ត្រឡប់ទៅបញ្ជីបុគ្គលិក
                </a>

            </div>
        </div>


        {{-- បង្ហាញកំហុសក្នុងការផ្ទៀងផ្ទាត់ទិន្នន័យ --}}
        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 border-l-4 border-l-[#9a1b2f] bg-[#fdf4f5] p-5">
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#fbe9ec] font-bold text-[#9a1b2f]">
                        !
                    </div>

                    <div>
                        <h3 class="font-bold text-[#5a0f1b]">សូមពិនិត្យព័ត៌មានដែលអ្នកបានបញ្ចូល</h3>
                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif


        {{-- ទម្រង់បញ្ចូលព័ត៌មានសំខាន់ --}}
        <form id="staffForm"
              method="POST"
              action="{{ $isEditing ? route('staff.update', $staff) : route('staff.store') }}"
              enctype="multipart/form-data"
              class="space-y-6">

            @csrf

            @if ($isEditing)
                @method('PUT')
            @endif


            {{-- ================= រូបថតបុគ្គលិក ================= --}}
            <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

                <div class="border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">រូបថតបុគ្គលិក</h2>
                    <p class="mt-1 text-xs text-slate-500">បញ្ចូលរូបថតសម្រាប់សម្គាល់អត្តសញ្ញាណបុគ្គលិក។</p>
                </div>

                <div class="flex flex-col gap-5 p-6 sm:flex-row sm:items-center">

                    <div class="shrink-0">
                        <img id="photoPreview"
                             src="{{ $staff->photo ? asset('storage/' . $staff->photo) : '' }}"
                             alt="រូបភាពបង្ហាញជាមុន"
                             class="{{ $staff->photo ? '' : 'hidden' }} h-28 w-28 rounded-2xl border-4 border-[#d9a521]/50 object-cover shadow-sm">

                        <div id="photoPlaceholder"
                             class="{{ $staff->photo ? 'hidden' : 'flex' }} h-28 w-28 items-center justify-center rounded-2xl border-2 border-dashed border-[#d9a521]/60 bg-[#fdf6e0] text-[#a97c0f]">

                            <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM5 21a7 7 0 0114 0H5z"/>
                            </svg>
                        </div>
                    </div>

                    <div class="flex-1">
                        <label for="photo" class="{{ $labelClass }}">ជ្រើសរើសរូបថតបុគ្គលិក</label>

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
                        <p class="text-xs text-slate-500">ព័ត៌មានមូលដ្ឋាន និងអត្តសញ្ញាណផ្ទាល់ខ្លួន។</p>
                    </div>

                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2 lg:grid-cols-3">

                    {{-- លេខកូដបុគ្គលិក --}}
                    <div>
                        <label for="staff_code" class="{{ $labelClass }}">លេខកូដបុគ្គលិក <span class="text-red-500">*</span></label>
                        <input id="staff_code" name="staff_code"
                               value="{{ old('staff_code', $staff->staff_code) }}"
                               required maxlength="20"
                               placeholder="បញ្ចូលលេខកូដបុគ្គលិក"
                               class="{{ $inputClass }}">
                    </div>

                    {{-- លេខអត្តសញ្ញាណប័ណ្ណ --}}
                    <div>
                        <label for="id_card_number" class="{{ $labelClass }}">លេខអត្តសញ្ញាណប័ណ្ណ <span class="text-red-500">*</span></label>
                        <input id="id_card_number" name="id_card_number"
                               value="{{ old('id_card_number', $staff->id_card_number) }}"
                               required maxlength="20"
                               placeholder="បញ្ចូលលេខអត្តសញ្ញាណប័ណ្ណ"
                               class="{{ $inputClass }}">
                    </div>

                    {{-- ឈ្មោះជាភាសាអង់គ្លេស --}}
                    <div>
                        <label for="staff_name_en" class="{{ $labelClass }}">ឈ្មោះជាភាសាអង់គ្លេស <span class="text-red-500">*</span></label>
                        <input id="staff_name_en" name="staff_name_en"
                               value="{{ old('staff_name_en', $staff->staff_name_en) }}"
                               required maxlength="100"
                               placeholder="បញ្ចូលឈ្មោះជាភាសាអង់គ្លេស"
                               class="{{ $inputClass }}">
                    </div>

                    {{-- ឈ្មោះជាភាសាខ្មែរ --}}
                    <div>
                        <label for="staff_name_kh" class="{{ $labelClass }}">ឈ្មោះជាភាសាខ្មែរ <span class="text-red-500">*</span></label>
                        <input id="staff_name_kh" name="staff_name_kh"
                               value="{{ old('staff_name_kh', $staff->staff_name_kh) }}"
                               required maxlength="255"
                               placeholder="បញ្ចូលឈ្មោះជាភាសាខ្មែរ"
                               class="{{ $inputClass }}">
                    </div>

                    {{-- ភេទ --}}
                    <div>
                        <label for="gender_id" class="{{ $labelClass }}">ភេទ</label>
                        <select id="gender_id" name="gender_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសភេទ</option>
                            @foreach ($genders as $gender)
                                <option value="{{ $gender->gender_id }}"
                                    @selected(old('gender_id', $staff->gender_id) == $gender->gender_id)>
                                    {{ $gender->gender_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- ថ្ងៃខែឆ្នាំកំណើត --}}
                    <div>
                        <label for="date_of_birth" class="{{ $labelClass }}">ថ្ងៃខែឆ្នាំកំណើត</label>
                        <input id="date_of_birth" name="date_of_birth" type="date"
                               value="{{ old('date_of_birth', $formatDate($staff->date_of_birth)) }}"
                               class="{{ $inputClass }}">
                    </div>

                    {{-- សញ្ជាតិ --}}
                    <div>
                        <label for="nationality_id" class="{{ $labelClass }}">សញ្ជាតិ</label>
                        <select id="nationality_id" name="nationality_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសសញ្ជាតិ</option>
                            @foreach ($nationalities as $nationality)
                                <option value="{{ $nationality->nationality_id }}"
                                    @selected(old('nationality_id', $staff->nationality_id) == $nationality->nationality_id)>
                                    {{ $nationality->nationality_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- កម្រិតវប្បធម៌ --}}
                    <div>
                        <label for="degree_id" class="{{ $labelClass }}">កម្រិតវប្បធម៌</label>
                        <select id="degree_id" name="degree_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសកម្រិតវប្បធម៌</option>
                            @foreach ($degrees as $degree)
                                <option value="{{ $degree->degree_id }}"
                                    @selected(old('degree_id', $staff->degree_id) == $degree->degree_id)>
                                    {{ $degree->degree_name_en ?? $degree->degree_name_kh }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- លេខទូរស័ព្ទ --}}
                    <div>
                        <label for="phone_number" class="{{ $labelClass }}">លេខទូរស័ព្ទ</label>
                        <input id="phone_number" name="phone_number"
                               value="{{ old('phone_number', $staff->phone_number) }}"
                               maxlength="20"
                               placeholder="បញ្ចូលលេខទូរស័ព្ទ"
                               class="{{ $inputClass }}">
                    </div>

                    {{-- អ៊ីមែល --}}
                    <div>
                        <label for="email" class="{{ $labelClass }}">អាសយដ្ឋានអ៊ីមែល</label>
                        <input id="email" name="email" type="email"
                               value="{{ old('email', $staff->email) }}"
                               maxlength="50"
                               placeholder="example@email.com"
                               class="{{ $inputClass }}">
                    </div>

                    {{-- លេខ NTFS --}}
                    <div>
                        <label for="ntfs_number" class="{{ $labelClass }}">លេខ NTFS</label>
                        <input id="ntfs_number" name="ntfs_number"
                               value="{{ old('ntfs_number', $staff->ntfs_number) }}"
                               maxlength="20"
                               placeholder="បញ្ចូលលេខ NTFS"
                               class="{{ $inputClass }}">
                    </div>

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
                        <p class="text-xs text-slate-500">មុខតំណែង ប្រាក់បៀវត្សរ៍ និងព័ត៌មានទាក់ទងនឹងការងារ។</p>
                    </div>

                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2 lg:grid-cols-3">

                    <div>
                        <label for="position_id" class="{{ $labelClass }}">មុខតំណែង</label>
                        <select id="position_id" name="position_id" class="{{ $selectClass }}">
                            <option value="">ជ្រើសរើសមុខតំណែង</option>
                            @foreach ($positions as $position)
                                <option value="{{ $position->position_id }}"
                                    @selected(old('position_id', $staff->position_id) == $position->position_id)>
                                    {{ $position->position_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="salary" class="{{ $labelClass }}">ប្រាក់បៀវត្សរ៍</label>
                        <input id="salary" name="salary"
                               type="number" step="0.01" min="0"
                               value="{{ old('salary', $staff->salary) }}"
                               placeholder="បញ្ចូលប្រាក់បៀវត្សរ៍"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="hire_date" class="{{ $labelClass }}">ថ្ងៃចូលបម្រើការងារ</label>
                        <input id="hire_date" name="hire_date" type="date"
                               value="{{ old('hire_date', $formatDate($staff->hire_date)) }}"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="end_date" class="{{ $labelClass }}">ថ្ងៃបញ្ចប់ការងារ</label>
                        <input id="end_date" name="end_date" type="date"
                               value="{{ old('end_date', $formatDate($staff->end_date)) }}"
                               class="{{ $inputClass }}">
                    </div>

                    {{-- ស្ថានភាពការងារ --}}
                    <div class="flex items-center justify-between rounded-xl border border-[#ecd48a] bg-[#fdf6e0]/60 p-4 sm:col-span-2">

                        <div>
                            <h3 class="text-sm font-bold text-[#3b0a12]">ស្ថានភាពការងារ</h3>
                            <p class="mt-1 text-xs text-slate-500">បើក ឬបិទស្ថានភាពបុគ្គលិកនេះ។</p>
                        </div>

                        <label class="relative inline-flex cursor-pointer items-center">
                            {{-- ផ្ញើតម្លៃ 0 នៅពេលបិទប៊ូតុង --}}
                            <input type="hidden" name="is_active" value="0">

                            <input type="checkbox"
                                   id="is_active"
                                   name="is_active"
                                   value="1"
                                   @checked(old('is_active', $staff->is_active ?? true))
                                   class="peer sr-only">

                            <div class="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 peer-focus:ring-4 peer-focus:ring-emerald-200 after:absolute after:left-[3px] after:top-[3px] after:h-[18px] after:w-[18px] after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:translate-x-5"></div>
                        </label>

                    </div>

                </div>
            </section>


            {{-- ================= អាសយដ្ឋានអចិន្ត្រៃយ៍ ================= --}}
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
                        <p class="text-xs text-slate-500">អាសយដ្ឋានលំនៅឋានអចិន្ត្រៃយ៍។</p>
                    </div>

                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">

                    <div>
                        <label for="home_number" class="{{ $labelClass }}">លេខផ្ទះ</label>
                        <input id="home_number" name="home_number"
                               value="{{ old('home_number', $staff->home_number) }}"
                               maxlength="10"
                               placeholder="បញ្ចូលលេខផ្ទះ"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="home_street" class="{{ $labelClass }}">ផ្លូវ</label>
                        <input id="home_street" name="home_street"
                               value="{{ old('home_street', $staff->home_street) }}"
                               maxlength="20"
                               placeholder="បញ្ចូលឈ្មោះផ្លូវ"
                               class="{{ $inputClass }}">
                    </div>

                    @foreach ($homeAddress as $field)
                        @php $selected = old($field['name'], $staff->{$field['name']}); @endphp
                        <div>
                            <label for="{{ $field['name'] }}" class="{{ $labelClass }}">
                                {{ $field['label'] }}
                            </label>

                            <select id="{{ $field['name'] }}"
                                    name="{{ $field['name'] }}"
                                    class="{{ $selectClass }}"
                                    data-level="{{ $field['level'] }}"
                                    data-value="{{ $selected }}">

                                {{-- រក្សាតម្លៃដែលបានរក្សាទុក ទោះបី Script មិនដំណើរការក៏ដោយ --}}
                                <option value="{{ $selected }}">{{ $field['label'] }}</option>

                            </select>
                        </div>
                    @endforeach

                </div>
            </section>


            {{-- ================= អាសយដ្ឋានបច្ចុប្បន្ន ================= --}}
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
                        <p class="text-xs text-slate-500">ទីតាំងលំនៅឋានបច្ចុប្បន្ន។</p>
                    </div>

                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">

                    <div>
                        <label for="current_home_number" class="{{ $labelClass }}">លេខផ្ទះ</label>
                        <input id="current_home_number" name="current_home_number"
                               value="{{ old('current_home_number', $staff->current_home_number) }}"
                               maxlength="10"
                               placeholder="បញ្ចូលលេខផ្ទះ"
                               class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="current_street" class="{{ $labelClass }}">ផ្លូវ</label>
                        <input id="current_street" name="current_street"
                               value="{{ old('current_street', $staff->current_street) }}"
                               maxlength="20"
                               placeholder="បញ្ចូលឈ្មោះផ្លូវ"
                               class="{{ $inputClass }}">
                    </div>

                    @foreach ($currentAddress as $field)
                        @php $selected = old($field['name'], $staff->{$field['name']}); @endphp
                        <div>
                            <label for="{{ $field['name'] }}" class="{{ $labelClass }}">
                                {{ $field['label'] }}
                            </label>

                            <select id="{{ $field['name'] }}"
                                    name="{{ $field['name'] }}"
                                    class="{{ $selectClass }}"
                                    data-level="{{ $field['level'] }}"
                                    data-value="{{ $selected }}">

                                {{-- រក្សាតម្លៃដែលបានរក្សាទុក ទោះបី Script មិនដំណើរការក៏ដោយ --}}
                                <option value="{{ $selected }}">{{ $field['label'] }}</option>

                            </select>
                        </div>
                    @endforeach

                </div>
            </section>


            {{-- ================= ប៊ូតុងសកម្មភាព ================= --}}
            <div class="sticky bottom-0 z-20 rounded-2xl border border-[#e3c4ca] border-t-2 border-t-[#d9a521] bg-white/95 p-4 shadow-lg backdrop-blur sm:px-6">

                <div class="flex flex-col-reverse justify-between gap-3 sm:flex-row sm:items-center">

                    <p class="text-xs text-slate-400">
                        <span class="text-red-500">*</span> ព័ត៌មានដែលតម្រូវឱ្យបំពេញ
                    </p>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row">

                        <a href="{{ route('staff.index') }}"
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

                            {{ $isEditing ? 'ធ្វើបច្ចុប្បន្នភាពព័ត៌មានបុគ្គលិក' : 'រក្សាទុកព័ត៌មានបុគ្គលិក' }}

                        </button>

                    </div>

                </div>
            </div>

        </form>


        {{-- ផ្នែកបាតទំព័រ --}}
        <div class="border-t border-[#e8d9dc] pt-5 text-center">
            <p class="text-xs text-slate-400">
                ប្រព័ន្ធគ្រប់គ្រងធនធានមនុស្ស · ការគ្រប់គ្រងបុគ្គលិក
            </p>
        </div>

    </div>
</div>


{{-- ================= SWEETALERT2 ================= --}}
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
                text: 'សូមជ្រើសរើសឯកសាររូបភាព។',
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

        // បន្ថែមប្រអប់ស្វែងរកសម្រាប់ប្រអប់ជ្រើសរើសផ្សេងៗ (បង្ហាញ ៥ លទ្ធផល)
        ['gender_id', 'nationality_id', 'degree_id', 'position_id'].forEach(function (id) {
            CambodiaAddress.searchable(document.getElementById(id), { lang: 'en', maxResults: 5 });
        });
    } else {
        console.error('រកមិនឃើញ cambodia-address.js នៅក្នុង public/vendor/cambodia-address/');
    }


    // បញ្ជាក់មុនពេលបញ្ជូនទម្រង់
    const staffForm = document.getElementById('staffForm');

    let confirmedSubmit = false;

    staffForm.addEventListener('submit', function(e) {

        if (confirmedSubmit) return;

        e.preventDefault();

        Swal.fire({
            title: @json($isEditing ? 'តើអ្នកចង់ធ្វើបច្ចុប្បន្នភាពព័ត៌មានបុគ្គលិកនេះឬទេ?' : 'តើអ្នកចង់បង្កើតប្រវត្តិរូបបុគ្គលិកថ្មីឬទេ?'),

            text: @json($isEditing
                ? 'តើអ្នកប្រាកដថាចង់ធ្វើបច្ចុប្បន្នភាពព័ត៌មានបុគ្គលិកនេះមែនទេ?'
                : 'តើអ្នកប្រាកដថាចង់បង្កើតប្រវត្តិរូបបុគ្គលិកថ្មីនេះមែនទេ?'),

            icon: 'question',

            showCancelButton: true,

            confirmButtonColor: '#7a1424',
            cancelButtonColor: '#64748b',

            confirmButtonText: @json($isEditing ? 'បាទ/ចាស, ធ្វើបច្ចុប្បន្នភាព' : 'បាទ/ចាស, រក្សាទុក'),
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


    // ស្ដារប៊ូតុងឡើងវិញ នៅពេលប្រើប៊ូតុងត្រឡប់ក្រោយរបស់ Browser
    const submitButtonHtml = document.getElementById('submitButton').innerHTML;

    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) return;

        const button = document.getElementById('submitButton');

        confirmedSubmit = false;
        button.disabled = false;
        button.innerHTML = submitButtonHtml;
    });


    // បន្លិចប្រអប់បញ្ចូលព័ត៌មានដែលមានកំហុស
    @json($errors->keys()).forEach(function (name) {
        const field = document.getElementById(name);

        if (!field) return;

        // ប្រអប់ជ្រើសរើសអាសយដ្ឋានដែលមានមុខងារស្វែងរក បង្ហាញជាប៊ូតុងជំនួស Select
        const visible = field.closest('.ca-box')?.querySelector('.ca-toggle') || field;

        visible.style.borderColor = '#dc2626';
    });


    // សារបញ្ជាក់ពីភាពជោគជ័យ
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


    // សារបង្ហាញកំហុស
    @if (session('error'))
        Swal.fire({
            icon: 'error',
            title: 'មានបញ្ហាកើតឡើង!',
            text: @json(session('error')),
            confirmButtonColor: '#7a1424'
        });
    @endif


    // សារជូនដំណឹងអំពីកំហុសក្នុងការផ្ទៀងផ្ទាត់ទិន្នន័យ
    @if ($errors->any())
        Swal.fire({
            icon: 'error',
            title: 'ទិន្នន័យមិនត្រឹមត្រូវ',
            text: 'សូមពិនិត្យទម្រង់ និងកែតម្រូវព័ត៌មានដែលត្រូវបានបន្លិច។',
            confirmButtonColor: '#7a1424'
        });
    @endif

</script>

@endsection