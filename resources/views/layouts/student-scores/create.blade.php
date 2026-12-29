@extends('layouts.app')

@section('title', $score->exists ? 'កែប្រែពិន្ទុនិស្សិត' : 'បន្ថែមពិន្ទុនិស្សិត')

@section('content')
<style>
    .bku-page { --m-900:#3b0a12; --m-800:#5a0f1b; --m-700:#7a1424; --m-600:#9a1b2f; --m-100:#fbe9ec; --m-50:#fdf4f5; --gold:#d9a521; --gold-dark:#a97c0f; --gold-soft:#fdf6e0; background:#faf6f6; }
    .bku-page .font-display { font-family: 'Playfair Display', Georgia, 'Noto Serif Khmer', serif; }
    .bku-page .bku-banner { background: linear-gradient(120deg, var(--m-900) 0%, var(--m-800) 55%, var(--m-700) 100%); }
    .bku-page .bku-stripes { background-image: repeating-linear-gradient(45deg, rgba(255,255,255,.045) 0 2px, transparent 2px 14px); }
    .bku-page .bku-card { border: 1px solid #efe3e5; }
    .bku-page .bku-card-bar { height: 1rem; border-radius: 1rem 1rem 0 0; background: linear-gradient(90deg, var(--m-800), var(--gold)) top / 100% 4px no-repeat, var(--m-50); }
    .bku-page .bku-card-head { background: var(--m-50); border-bottom: 1px solid #f3e8ea; }

    .bku-page .bku-input { width:100%; border:1px solid #e2e8f0; border-radius:.75rem; background-color:#f8fafc; padding:.75rem 1rem; font-size:.875rem; color:#1e293b; outline:none; transition: border-color .2s, box-shadow .2s, background-color .2s; }
    .bku-page .bku-input:focus { border-color: var(--m-600); background-color:#fff; box-shadow: 0 0 0 4px rgba(154,27,47,.12); }

    .bku-page .bku-picker { position: relative; }
    .bku-page .bku-picker select.bku-native { position:absolute; left:0; bottom:0; width:100%; height:100%; opacity:0; pointer-events:none; }
    .bku-page .bku-trigger { position:relative; display:flex; justify-content:space-between; gap:.5rem; text-align:left; }
    .bku-page .bku-panel { position:absolute; left:0; right:0; top:100%; z-index:30; margin-top:.25rem; padding:.5rem; background:#fff; border:1.5px solid #e3c4ca; border-radius:.75rem; box-shadow:0 10px 25px rgba(59,10,18,.15); }
    .bku-page .bku-panel[hidden] { display:none; }
    .bku-page .bku-panel input.bku-input { flex:1; min-width:0; font-size:16px; padding:.5rem .75rem; }
    .bku-page .bku-search-btn { flex-shrink:0; border-radius:.5rem; background:var(--m-700); color:#fff; padding:.5rem 1rem; font-size:.875rem; font-weight:700; }
    .bku-page .bku-option { cursor:pointer; border-radius:.5rem; padding:.7rem .75rem; font-size:.875rem; }
    .bku-page .bku-option:hover, .bku-page .bku-option.is-active { background:var(--m-100); color:var(--m-800); }
    .bku-page .bku-option[aria-selected="true"] { font-weight:700; }

    .bku-page .bku-actions { background:rgba(255,255,255,.95); -webkit-backdrop-filter:blur(8px); backdrop-filter:blur(8px); border:1px solid #efe3e5; border-top:2px solid var(--gold); }
    .bku-page .bku-btn-gold { background:linear-gradient(135deg, #f0c24a, #d9a521); color:var(--m-900); }
    .bku-page .bku-btn-outline { border:1.5px solid var(--m-700); color:var(--m-700); }
    .bku-page .bku-btn-outline:hover { background:var(--m-50); }
    .bku-page .bku-btn-gold:focus-visible, .bku-page .bku-btn-outline:focus-visible { outline:3px solid rgba(154,27,47,.35); outline-offset:2px; }

    .bku-page select.bku-input { -webkit-appearance:none; appearance:none; padding-right:2.75rem; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%237a1424' stroke-width='2'%3E%3Cpath d='M6 8l4 4 4-4'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right .85rem center; background-size:1.1rem; }
    .bku-page .bku-trigger:disabled { opacity:.55; cursor:not-allowed; }
    .bku-page .bku-trigger.is-invalid { border-color:#be123c; }
</style>

<div class="bku-page min-h-screen py-6 sm:py-8">
    <div class="mx-auto max-w-8xl space-y-6 px-4 sm:px-6 lg:px-8">

        <div class="bku-banner relative overflow-hidden rounded-2xl p-6 text-white shadow-lg sm:p-8">
            <div class="bku-stripes pointer-events-none absolute inset-0"></div>
            <div class="pointer-events-none absolute -right-12 -top-16 h-52 w-52 rounded-full border-2 border-dashed border-[#d9a521]/40"></div>
            <div class="pointer-events-none absolute -bottom-20 right-20 h-40 w-40 rounded-full border-2 border-dashed border-[#d9a521]/25"></div>
            <div class="pointer-events-none absolute right-10 top-8 h-3 w-3 rounded-full bg-[#d9a521]"></div>

            <div class="relative">
                <p class="inline-flex items-center rounded-full border border-[#d9a521] px-3 py-1 text-xs font-bold text-[#f3d27a]">លទ្ធផលសិក្សា</p>
                <h1 class="font-display mt-4 text-3xl font-bold sm:text-4xl">{{ $score->exists ? 'កែប្រែពិន្ទុនិស្សិត' : 'បន្ថែមពិន្ទុនិស្សិត' }}</h1>
                <p class="mt-2 text-sm text-rose-100/90">Bour Kry University &middot; ប្រអប់ដែលមានសញ្ញា * ត្រូវតែបំពេញ។</p>
            </div>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
              action="{{ $score->exists ? route('student-scores.update', $score) : route('student-scores.store') }}"
              class="space-y-4">
            @csrf
            @if ($score->exists)
                @method('PUT')
            @endif

            <div class="bku-card rounded-2xl bg-white shadow-sm">
                <div class="bku-card-bar"></div>
                <div class="bku-card-head flex items-center gap-3 px-5 pb-4 sm:px-6">
                    <span class="h-8 w-2 rounded-full bg-[#d9a521]"></span>
                    <h2 class="font-display text-lg font-bold text-[#3b0a12] sm:text-xl">និស្សិត និងមុខវិជ្ជា</h2>
                </div>
                <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                    <div>
                        <label for="student_id" class="mb-2 block text-sm font-semibold text-[#3b0a12]">និស្សិត *</label>
                        <select id="student_id" name="student_id" required class="bku-input">
                            <option value="">ជ្រើសរើសនិស្សិត</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->student_id }}" data-search="{{ $student->s_name_kh }} {{ $student->s_name_en }}" @selected((string) old('student_id', $score->student_id) === (string) $student->student_id)>
                                    {{ $student->student_code }} - {{ $student->s_name_kh ?: $student->s_name_en }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="department_id" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ដេប៉ាតឺម៉ង់ *</label>
                        <select id="department_id" name="department_id" required class="bku-input">
                            <option value="">ជ្រើសរើសដេប៉ាតឺម៉ង់</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->department_id }}" data-search="{{ $department->department_name_kh }} {{ $department->department_name_en }}" @selected((string) old('department_id', $score->course?->major?->department_id) === (string) $department->department_id)>
                                    {{ $department->department_name_en ?: $department->department_name_kh }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="major_id" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ជំនាញ *</label>
                        <select id="major_id" name="major_id" required disabled class="bku-input">
                            <option value="">ជ្រើសរើសជំនាញ</option>
                            @foreach ($majors as $major)
                                <option value="{{ $major->major_id }}" data-search="{{ $major->major_name_kh }} {{ $major->major_name_en }}" data-department-id="{{ $major->department_id }}" @selected((string) old('major_id', $score->course?->major_id) === (string) $major->major_id)>
                                    {{ $major->major_name_en ?: $major->major_name_kh }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="course_id" class="mb-2 block text-sm font-semibold text-[#3b0a12]">មុខវិជ្ជា *</label>
                        <select id="course_id" name="course_id" required disabled class="bku-input">
                            <option value="">ជ្រើសរើសមុខវិជ្ជា</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->course_id }}" data-search="{{ $course->course_code }} {{ $course->course_name }}" data-major-id="{{ $course->major_id }}" @selected((string) old('course_id', $score->course_id) === (string) $course->course_id)>
                                    {{ $course->course_code }} - {{ $course->course_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="semester_id" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ឆមាស *</label>
                        <select id="semester_id" name="semester_id" required class="bku-input">
                            <option value="">ជ្រើសរើសឆមាស</option>
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->semester_id }}" @selected((string) old('semester_id', $score->semester_id) === (string) $semester->semester_id)>
                                    {{ $semester->semester_name ?: 'Semester ' . $semester->semester_number }} - {{ $semester->academic_year }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="bku-card rounded-2xl bg-white shadow-sm">
                <div class="bku-card-bar"></div>
                <div class="bku-card-head flex items-center gap-3 px-5 pb-4 sm:px-6">
                    <span class="h-8 w-2 rounded-full bg-[#d9a521]"></span>
                    <h2 class="font-display text-lg font-bold text-[#3b0a12] sm:text-xl">ពិន្ទុ</h2>
                </div>
                <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-4">
                    @foreach ([
                        'attendance_score' => ['ពិន្ទុវត្តមាន', '15'],
                        'assignment_score' => ['ពិន្ទុកិច្ចការ', '20'],
                        'midterm_score' => ['ពិន្ទុពាក់កណ្ដាលឆមាស', '30'],
                        'final_score' => ['ពិន្ទុប្រឡងបញ្ចប់', '45'],
                    ] as $field => [$label, $weight])
                        <div>
                            <label for="{{ $field }}" class="mb-2 block text-sm font-semibold text-[#3b0a12]">
                                {{ $label }} ({{ $weight }}%)
                            </label>
                            <input id="{{ $field }}" name="{{ $field }}" type="number" min="0" max="100" step="0.01" required
                                   value="{{ old($field, $score->{$field} ?? 0) }}"
                                   class="bku-input">
                        </div>
                    @endforeach

                    <div class="sm:col-span-2 lg:col-span-4">
                        <label for="remarks" class="mb-2 block text-sm font-semibold text-[#3b0a12]">កំណត់សម្គាល់</label>
                        <textarea id="remarks" name="remarks" rows="4" maxlength="1000"
                                  class="bku-input">{{ old('remarks', $score->remarks) }}</textarea>
                    </div>

                    <p class="rounded-xl border border-[#d9a521]/50 bg-[#fdf6e0] px-4 py-3 text-sm text-[#5a0f1b] sm:col-span-2 lg:col-span-4">
                        ពិន្ទុសរុប និទ្ទេស និង GPA ត្រូវបានគណនាដោយស្វ័យប្រវត្តិតាមភាគរយនៃពិន្ទុនីមួយៗ។
                    </p>
                </div>
            </div>

            <div class="bku-actions sticky bottom-0 z-20 flex flex-col-reverse gap-3 rounded-2xl p-4 shadow-lg sm:flex-row sm:justify-end">
                <a href="{{ route('student-scores.index') }}" class="bku-btn-outline rounded-xl px-5 py-3 text-center text-sm font-bold transition">បោះបង់</a>
                <button type="submit" class="bku-btn-gold rounded-xl px-6 py-3 text-sm font-bold shadow-md transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                    {{ $score->exists ? 'ធ្វើបច្ចុប្បន្នភាព' : 'បង្កើតពិន្ទុ' }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const departmentSelect = document.getElementById('department_id');
    const majorSelect = document.getElementById('major_id');
    const courseSelect = document.getElementById('course_id');

    function filterCourses(resetSelection = false) {
        const majorId = majorSelect.value;
        courseSelect.disabled = !majorId;

        if (resetSelection) {
            courseSelect.value = '';
        }

        Array.from(courseSelect.options).forEach((option) => {
            if (option.value) {
                option.hidden = !majorId || option.dataset.majorId !== majorId;
            }
        });

        if (courseSelect.selectedOptions.length && courseSelect.selectedOptions[0].hidden) {
            courseSelect.value = '';
        }
    }

    function filterMajors(resetSelection = false) {
        const departmentId = departmentSelect.value;
        majorSelect.disabled = !departmentId;

        if (resetSelection) {
            majorSelect.value = '';
            courseSelect.value = '';
        }

        Array.from(majorSelect.options).forEach((option) => {
            if (option.value) {
                option.hidden = !departmentId || option.dataset.departmentId !== departmentId;
            }
        });

        if (majorSelect.selectedOptions.length && majorSelect.selectedOptions[0].hidden) {
            majorSelect.value = '';
            courseSelect.value = '';
        }

        filterCourses();
    }

    departmentSelect.addEventListener('change', () => filterMajors(true));
    majorSelect.addEventListener('change', () => filterCourses(true));
    filterMajors();
</script>

<script>
(() => {
    const pickers = [];
    const normalize = (text) => text.normalize('NFC').replace(/\u200B/g, '').toLowerCase().trim();

    ['student_id', 'department_id', 'major_id', 'course_id'].forEach((id) => {
        const select = document.getElementById(id);
        const label = document.querySelector(`label[for="${id}"]`);
        const name = label.textContent.replace('*', '').trim();

        const wrap = document.createElement('div');
        wrap.className = 'bku-picker';
        select.before(wrap);
        wrap.innerHTML = `
            <button type="button" class="bku-input bku-trigger" aria-haspopup="listbox" aria-expanded="false">
                <span></span><span aria-hidden="true">▾</span>
            </button>
            <div class="bku-panel" hidden>
                <div class="flex gap-2">
                    <input type="search" class="bku-input" autocomplete="off" maxlength="100" placeholder="ខ្មែរ ឬ អង់គ្លេស"
                           role="combobox" aria-expanded="true" aria-autocomplete="list" aria-controls="${id}_list">
                    <button type="button" class="bku-search-btn">ស្វែងរក</button>
                </div>
                <ul id="${id}_list" role="listbox" class="mt-2"></ul>
                <p role="status" class="px-3 py-1 text-sm text-slate-500"></p>
            </div>`;

        select.classList.add('bku-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        wrap.appendChild(select);

        const trigger = wrap.querySelector('.bku-trigger');
        const panel = wrap.querySelector('.bku-panel');
        const search = wrap.querySelector('input');
        const button = wrap.querySelector('.bku-search-btn');
        const list = wrap.querySelector('ul');
        const status = wrap.querySelector('[role="status"]');
        let matches = [];
        let active = -1;

        const showSelected = () => {
            const text = select.options[select.selectedIndex].textContent.trim();
            trigger.firstElementChild.textContent = text;
            trigger.setAttribute('aria-label', `${name}: ${text}`);
        };
        search.setAttribute('aria-label', 'ស្វែងរក ' + name);
        list.setAttribute('aria-label', name);

        const close = (focus = false) => {
            panel.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (focus) trigger.focus();
        };

        const choose = (option) => {
            if (select.value !== option.value) {
                select.value = option.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            close(true);
        };

        const highlight = (index) => {
            active = index;
            Array.from(list.children).forEach((li, i) => li.classList.toggle('is-active', i === index));
            if (list.children[index]) search.setAttribute('aria-activedescendant', list.children[index].id);
            else search.removeAttribute('aria-activedescendant');
        };

        const render = () => {
            const term = normalize(search.value);
            matches = Array.from(select.options)
                .filter((option) => option.value && !option.hidden)
                .filter((option) => normalize(`${option.textContent} ${option.dataset.search || ''}`).includes(term))
                .slice(0, 5);
            status.textContent = matches.length ? '' : 'រកមិនឃើញ';

            list.replaceChildren(...matches.map((option, i) => {
                const li = document.createElement('li');
                li.id = `${id}_option_${i}`;
                li.className = 'bku-option';
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', String(option.selected));
                li.textContent = option.textContent.trim();
                li.addEventListener('click', () => choose(option));
                return li;
            }));
            highlight(-1);
        };

        trigger.addEventListener('click', () => {
            if (!panel.hidden) return close();
            panel.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            search.value = '';
            render();
            search.focus();
        });

        button.addEventListener('click', render);
        search.addEventListener('input', render);

        search.addEventListener('keydown', (event) => {
            const count = matches.length;

            if (event.key === 'Enter') {
                event.preventDefault(); // never submit the form
                if (event.isComposing) return;
                if (active >= 0) choose(matches[active]);
                else render();
            } else if (event.key === 'ArrowDown' && count) {
                event.preventDefault();
                highlight((active + 1) % count);
            } else if (event.key === 'ArrowUp' && count) {
                event.preventDefault();
                highlight(active <= 0 ? count - 1 : active - 1);
            }
        });

        wrap.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !panel.hidden) {
                event.preventDefault();
                close(true);
            }
        });

        wrap.addEventListener('focusout', (event) => {
            if (event.relatedTarget && !wrap.contains(event.relatedTarget)) close();
        });

        document.addEventListener('pointerdown', (event) => {
            if (!wrap.contains(event.target)) close();
        });

        label.addEventListener('click', (event) => {
            event.preventDefault();
            trigger.focus();
        });

        select.addEventListener('invalid', () => trigger.classList.add('is-invalid'));
        select.addEventListener('change', () => pickers.forEach((refresh) => refresh()));

        pickers.push(() => {
            showSelected();
            trigger.disabled = select.disabled;
            if (select.value) trigger.classList.remove('is-invalid');
        });
    });

    pickers.forEach((refresh) => refresh());
})();
</script>
@endsection