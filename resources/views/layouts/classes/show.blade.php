@extends('layouts.app')

@section('title', 'Class details')

@section('content')
<style>
    :root {
        --m-900: #3b0a12; --m-800: #5a0f1b; --m-700: #7a1424; --m-600: #9a1b2f;
        --m-100: #fbe9ec; --m-50: #fdf4f5;
        --gold: #d9a521; --gold-dark: #a97c0f; --gold-soft: #fdf6e0;
    }
    .font-display { font-family: 'Kh Battambang', 'Inter', sans-serif; , '', serif; }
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
    // load the related data once, so the list does not query per student
    $class->students->loadMissing(['gender', 'faculty', 'major', 'status']);
    $availableStudents->loadMissing(['gender', 'faculty', 'major', 'status']);

    // shows the first "...name" column of a related table
    $text = fn ($item) => $item
        ? collect($item->getAttributes())->first(fn ($value, $key) => $value && preg_match('/(name|title)(_kh|_en)?$/', $key)) ?? $item->getKey()
        : '—';

    // options for the filters of the "add students" list
    $facultyOptions = $availableStudents->filter(fn ($st) => $st->faculty_id)->unique('faculty_id')
        ->mapWithKeys(fn ($st) => [$st->faculty_id => $text($st->faculty)]);
    $statusOptions = $availableStudents->filter(fn ($st) => $st->status_id)->unique('status_id')
        ->mapWithKeys(fn ($st) => [$st->status_id => $text($st->status)]);

    $fieldClass = 'field w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400';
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
                        {{ $class->class_code }}
                    </div>
                    <h1 class="font-display text-3xl font-bold text-white sm:text-4xl">{{ $class->class_name }}</h1>
                    <p class="mt-2 text-sm text-rose-100/90">ព័ត៌មានលម្អិតនៃថ្នាក់ · Class details</p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('classes.index') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#d9a521]/50 bg-white/10 px-5 py-3 text-sm font-semibold text-[#f3d27a] backdrop-blur transition hover:bg-[#d9a521] hover:text-[#3b0a12]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                        </svg>
                        ត្រឡប់ក្រោយ
                    </a>
                    @if (! $isTeacher && auth()->user()->canViewModule('staff'))
                        <a href="{{ route('classes.edit', $class) }}"
                           class="btn-gold inline-flex items-center justify-center rounded-xl px-6 py-3 text-sm font-bold shadow-md">
                            កែប្រែថ្នាក់
                        </a>
                    @endif
                </div>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 border-l-4 border-l-[#9a1b2f] bg-[#fdf4f5] p-5 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- CLASS INFORMATION --}}
        <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">
            <div class="border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                <h2 class="font-display text-lg font-bold text-[#3b0a12]">ព័ត៌មានថ្នាក់ · Class Information</h2>
            </div>

            <dl class="grid gap-5 p-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['ជំនាញ', 'Major', $class->major?->major_name_kh ?? '—'],
                    ['ឆ្នាំទី', 'Year', $class->year_level],
                    ['ឆមាស', 'Semester', $class->semester?->semester_name ?? '—'],
                    ['បុគ្គលិកទទួលបន្ទុក', 'Responsible staff', $class->staff?->staff_name_kh ?? 'មិនទាន់កំណត់'],
                ] as [$kh, $en, $value])
                    <div class="rounded-xl border border-[#f3e8ea] bg-[#fdf4f5]/60 p-4">
                        <dt class="text-xs font-semibold text-[#a97c0f]">{{ $kh }} · {{ $en }}</dt>
                        <dd class="mt-1 font-semibold text-[#3b0a12]">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- STUDENTS --}}
        <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                <h2 class="font-display text-lg font-bold text-[#3b0a12]">សិស្ស · Students</h2>
                <span class="rounded-full bg-[#fdf6e0] px-3 py-1 text-xs font-bold text-[#a97c0f]">{{ $class->students->count() }}</span>
            </div>

            <div class="space-y-6 p-6">
                <div>
                    <div class="overflow-x-auto rounded-xl border border-[#efe3e5]">
                        <table class="w-full table-auto text-left text-sm">
                            <thead class="border-b-2 border-[#d9a521] bg-[#fdf4f5] text-[#5a0f1b]">
                                <tr>
                                    @foreach (['ល.រ', 'សិស្ស', 'កូដ', 'ភេទ', 'មហាវិទ្យាល័យ / ជំនាញ', 'ទូរស័ព្ទ', 'ស្ថានភាព', ''] as $heading)
                                        <th class="whitespace-nowrap px-3 py-3 text-xs font-bold tracking-wide">{{ $heading }}</th>
                                    @endforeach
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse ($class->students as $student)
                                    <tr class="transition duration-200 hover:bg-[#fdf4f5]">
                                        <td class="px-3 py-3 text-slate-400">{{ $loop->iteration }}</td>
                                        <td class="px-3 py-3">
                                            <div class="flex items-center gap-3">
                                                @if ($student->photo)
                                                    <img src="{{ asset('storage/' . $student->photo) }}" alt="រូបថតនិស្សិត" class="h-10 w-10 shrink-0 rounded-full border-2 border-[#d9a521]/60 object-cover">
                                                @else
                                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#f3d27a] to-[#d9a521] font-bold text-[#3b0a12]">
                                                        {{ strtoupper(substr($student->s_name_en ?: 'S', 0, 1)) }}
                                                    </div>
                                                @endif
                                                <div class="min-w-0">
                                                    <div class="font-bold text-[#2a1a1d]">{{ $student->s_name_kh ?: '—' }}</div>
                                                    <div class="text-xs text-slate-500">{{ $student->s_name_en ?: '—' }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3">
                                            <span class="rounded-lg bg-[#fbe9ec] px-2 py-1 font-mono text-xs font-semibold text-[#5a0f1b]">{{ $student->student_code }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $text($student->gender) }}</td>
                                        <td class="px-3 py-3">
                                            <div class="leading-snug">{{ $text($student->faculty) }}</div>
                                            <div class="text-xs leading-snug text-slate-500">{{ $text($student->major) }}</div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $student->phone_number ?: '—' }}</td>
                                        <td class="px-3 py-3">
                                            <span class="inline-flex whitespace-nowrap rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                {{ $text($student->status) }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-right">
                                            @if (! $isTeacher && auth()->user()->canViewModule('staff'))
                                                <form action="{{ route('classes.students.destroy', [$class, $student]) }}" method="POST"
                                                      data-confirm="តើអ្នកចង់ដកសិស្ស {{ $student->s_name_kh }} ចេញពីថ្នាក់នេះមែនទេ?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="whitespace-nowrap rounded-lg bg-[#fbe9ec] px-3 py-2 text-xs font-bold text-[#7a1424] hover:bg-[#f6d5db]">ដកចេញ</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-3 py-10 text-center text-slate-400">
                                            @if ($isTeacher)
                                                មិនទាន់មានសិស្សក្នុងថ្នាក់នេះទេ។
                                            @else
                                                មិនទាន់មានសិស្សក្នុងថ្នាក់នេះទេ។ សូមជ្រើសរើសសិស្សខាងក្រោម រួចចុច «បន្ថែមសិស្សដែលបានជ្រើស»។
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ADD STUDENTS --}}
                @if (! $isTeacher && auth()->user()->canViewModule('staff'))
                    <form action="{{ route('classes.students.store', $class) }}" method="POST"
                      class="space-y-3 rounded-xl border border-[#ecd48a] bg-[#fdf6e0]/50 p-5">
                    @csrf
                    <label for="student_filter" class="block text-sm font-semibold text-[#3b0a12]">
                        បន្ថែមសិស្ស <span class="font-normal text-slate-400">· Add students</span>
                    </label>

                    {{-- SEARCH AND FILTERS --}}
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <input id="student_filter" type="search" placeholder="ស្វែងរកតាមឈ្មោះ ឬកូដ..." autocomplete="off"
                               class="{{ $fieldClass }} lg:col-span-2" @disabled($availableStudents->isEmpty())>

                        <select id="filter_faculty" class="{{ $fieldClass }}" @disabled($availableStudents->isEmpty())>
                            <option value="">មហាវិទ្យាល័យទាំងអស់</option>
                            @foreach ($facultyOptions as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>

                        <select id="filter_status" class="{{ $fieldClass }}" @disabled($availableStudents->isEmpty())>
                            <option value="">ស្ថានភាពទាំងអស់</option>
                            @foreach ($statusOptions as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-[#efe3e5] bg-white">
                        <table class="w-full table-auto text-left text-sm">
                            <thead class="border-b-2 border-[#d9a521] bg-[#fdf4f5] text-[#5a0f1b]">
                                <tr>
                                    <th class="w-10 px-3 py-3"><input type="checkbox" id="check_all" aria-label="ជ្រើសរើសទាំងអស់ក្នុងទំព័រនេះ" class="h-4 w-4 accent-[#7a1424]"></th>
                                    @foreach (['ល.រ', 'សិស្ស', 'កូដ', 'ភេទ', 'មហាវិទ្យាល័យ / ជំនាញ', 'ទូរស័ព្ទ', 'ស្ថានភាព'] as $heading)
                                        <th class="whitespace-nowrap px-3 py-3 text-xs font-bold tracking-wide">{{ $heading }}</th>
                                    @endforeach
                                </tr>
                            </thead>

                            <tbody id="student_rows" class="divide-y divide-slate-100 text-slate-700">
                                @forelse ($availableStudents as $student)
                                    <tr class="cursor-pointer transition hover:bg-[#fdf4f5]"
                                        data-search="{{ $student->s_name_kh }} {{ $student->s_name_en }} {{ $student->student_code }} {{ $student->phone_number }}"
                                        data-faculty="{{ $student->faculty_id }}" data-status="{{ $student->status_id }}">
                                        <td class="px-3 py-3">
                                            <input type="checkbox" name="student_ids[]" value="{{ $student->student_id }}"
                                                   aria-label="{{ $student->s_name_kh }}" class="h-4 w-4 accent-[#7a1424]">
                                        </td>
                                        <td class="row-number px-3 py-3 text-slate-400"></td>
                                        <td class="px-3 py-3">
                                            <div class="flex items-center gap-3">
                                                @if ($student->photo)
                                                    <img src="{{ asset('storage/' . $student->photo) }}" alt="" class="h-10 w-10 shrink-0 rounded-full border-2 border-[#d9a521]/60 object-cover">
                                                @else
                                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#f3d27a] to-[#d9a521] font-bold text-[#3b0a12]">
                                                        {{ strtoupper(substr($student->s_name_en ?: 'S', 0, 1)) }}
                                                    </div>
                                                @endif
                                                <div class="min-w-0">
                                                    <div class="font-bold text-[#2a1a1d]">{{ $student->s_name_kh ?: '—' }}</div>
                                                    <div class="text-xs text-slate-500">{{ $student->s_name_en ?: '—' }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3">
                                            <span class="rounded-lg bg-[#fbe9ec] px-2 py-1 font-mono text-xs font-semibold text-[#5a0f1b]">{{ $student->student_code }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $text($student->gender) }}</td>
                                        <td class="px-3 py-3">
                                            <div class="leading-snug">{{ $text($student->faculty) }}</div>
                                            <div class="text-xs leading-snug text-slate-500">{{ $text($student->major) }}</div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ $student->phone_number ?: '—' }}</td>
                                        <td class="px-3 py-3">
                                            <span class="inline-flex whitespace-nowrap rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                {{ $text($student->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-3 py-8 text-center text-slate-400">
                                            គ្មានសិស្សដែលមិនទាន់មានថ្នាក់ទេ។ សិស្សដែលនៅក្នុងថ្នាក់នេះបានបង្ហាញខាងលើ។
                                        </td>
                                    </tr>
                                @endforelse

                                <tr id="no_match" hidden>
                                    <td colspan="8" class="px-3 py-8 text-center text-slate-400">រកមិនឃើញសិស្សទេ។</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- PAGINATION --}}
                    <div class="flex flex-col items-center justify-between gap-3 sm:flex-row">
                        <p id="page_info" class="text-xs text-slate-500"></p>
                        <nav id="pager" class="flex flex-wrap items-center gap-1" aria-label="Pagination"></nav>
                    </div>

                    <p class="text-xs text-slate-400">ដាក់ធីកលើសិស្សដែលចង់បន្ថែម (ការជ្រើសរើសនៅរក្សាទុកពេលប្តូរទំព័រ) រួចចុចប៊ូតុងខាងក្រោម។ បានជ្រើស៖ <span id="selected_count" class="font-bold text-[#7a1424]">0</span></p>

                    <button type="submit" @disabled($availableStudents->isEmpty())
                        class="btn-gold rounded-xl px-6 py-3 text-sm font-bold shadow-md disabled:cursor-not-allowed disabled:opacity-50">
                        បន្ថែមសិស្សដែលបានជ្រើស
                    </button>
                    </form>
                @endif
            </div>
        </section>

        <div class="border-t border-[#e8d9dc] pt-5 text-center">
            <p class="text-xs text-slate-400">Student Management System</p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // "add students": search, filters, pagination (10 per page) and selection counter
    (function () {
        const PAGE_SIZE = 10;

        const rows = Array.from(document.querySelectorAll('#student_rows tr[data-search]'));
        if (!rows.length) return;

        const input = document.getElementById('student_filter');
        const faculty = document.getElementById('filter_faculty');
        const status = document.getElementById('filter_status');
        const all = document.getElementById('check_all');
        const count = document.getElementById('selected_count');
        const info = document.getElementById('page_info');
        const pager = document.getElementById('pager');
        const noMatch = document.getElementById('no_match');

        const norm = v => v.normalize('NFC').toLowerCase().replace(/[\s\u200B-\u200D]/g, '');
        const box = row => row.querySelector('input[type=checkbox]');

        rows.forEach(row => { row.dataset.norm = norm(row.dataset.search); });

        let filtered = rows;
        let page = 1;

        function applyFilters() {
            const q = norm(input.value);
            filtered = rows.filter(row =>
                (q === '' || row.dataset.norm.includes(q)) &&
                (faculty.value === '' || row.dataset.faculty === faculty.value) &&
                (status.value === '' || row.dataset.status === status.value));
            page = 1;
            render();
        }

        function button(label, target, options = {}) {
            const b = document.createElement('button');
            b.type = 'button'; // never submits the form
            b.textContent = label;
            b.disabled = !!options.disabled;
            b.className = 'min-w-[2.25rem] rounded-lg border px-3 py-1.5 text-sm font-semibold transition '
                + (options.active
                    ? 'border-[#7a1424] bg-[#7a1424] text-white'
                    : 'border-[#e3c4ca] bg-white text-[#7a1424] hover:bg-[#fdf4f5] disabled:cursor-not-allowed disabled:opacity-40');
            b.addEventListener('click', function () { page = target; render(); });
            return b;
        }

        function render() {
            const pages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
            page = Math.min(page, pages);

            const start = (page - 1) * PAGE_SIZE;
            const shown = new Set(filtered.slice(start, start + PAGE_SIZE));

            rows.forEach(row => { row.hidden = !shown.has(row); });
            Array.from(shown).forEach((row, i) => {
                row.querySelector('.row-number').textContent = start + i + 1;
            });

            noMatch.hidden = filtered.length > 0;
            all.checked = shown.size > 0 && Array.from(shown).every(row => box(row).checked);

            info.textContent = filtered.length
                ? `បង្ហាញ ${start + 1}–${start + shown.size} ក្នុងចំណោម ${filtered.length} នាក់`
                : '';

            // previous, page numbers (with ...), next
            pager.replaceChildren();
            if (pages > 1) {
                pager.append(button('‹', page - 1, { disabled: page === 1 }));

                const numbers = [];
                for (let i = 1; i <= pages; i++) {
                    if (i === 1 || i === pages || Math.abs(i - page) <= 1) numbers.push(i);
                    else if (numbers[numbers.length - 1] !== '…') numbers.push('…');
                }

                numbers.forEach(n => {
                    if (n === '…') {
                        const dots = document.createElement('span');
                        dots.textContent = '…';
                        dots.className = 'px-2 text-slate-400';
                        pager.append(dots);
                    } else {
                        pager.append(button(n, n, { active: n === page }));
                    }
                });

                pager.append(button('›', page + 1, { disabled: page === pages }));
            }

            refresh();
        }

        function refresh() {
            count.textContent = rows.filter(row => box(row).checked).length;
        }

        input.addEventListener('input', applyFilters);
        faculty.addEventListener('change', applyFilters);
        status.addEventListener('change', applyFilters);
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') e.preventDefault();
        });

        // select all = every row on the current page
        all.addEventListener('change', function () {
            rows.filter(row => !row.hidden).forEach(row => { box(row).checked = all.checked; });
            refresh();
        });

        rows.forEach(function (row) {
            row.addEventListener('click', function (e) {
                if (e.target.tagName !== 'INPUT') box(row).checked = !box(row).checked;
                all.checked = rows.filter(r => !r.hidden).every(r => box(r).checked);
                refresh();
            });
        });

        render();
    })();

    // confirm before removing a student
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.ok) return;
            e.preventDefault();

            Swal.fire({
                title: 'ដកសិស្សចេញ?',
                text: form.dataset.confirm,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#7a1424',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'ដកចេញ',
                cancelButtonText: 'បោះបង់',
                reverseButtons: true,
                focusCancel: true
            }).then(function (result) {
                if (!result.isConfirmed) return;
                form.dataset.ok = '1';
                form.submit();
            });
        });
    });
</script>
@endsection