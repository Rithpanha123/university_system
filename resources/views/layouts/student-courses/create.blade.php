@extends('layouts.app')

@section('title', $enrollment->exists ? 'កែប្រែការចុះឈ្មោះ' : 'បន្ថែមការចុះឈ្មោះ')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Serif+Khmer:wght@600;700&family=Playfair+Display:wght@600;700&display=swap');

    :root {
        --m-900:#3b0a12; --m-800:#5a0f1b; --m-700:#7a1424; --m-600:#9a1b2f; --m-100:#fbe9ec; --m-50:#fdf4f5;
        --gold:#d9a521; --gold-dark:#a97c0f; --gold-soft:#fdf6e0;
    }
    .bk-page { background:#faf6f6; }
    .bk-page [hidden] { display:none !important; }
    .font-display { font-family:'Playfair Display', Georgia, 'Noto Serif Khmer', serif; line-height:1.6; }

    /* Header */
    .bk-hero { position:relative; overflow:hidden; background:linear-gradient(120deg,var(--m-900),var(--m-800) 55%,var(--m-700)); }
    .bk-stripes { position:absolute; inset:0; pointer-events:none; background-image:repeating-linear-gradient(45deg,rgba(255,255,255,.045) 0 2px,transparent 2px 14px); }
    .bk-circle { position:absolute; border:2px dashed rgba(217,165,33,.4); border-radius:9999px; pointer-events:none; }
    .bk-dot { position:absolute; width:.75rem; height:.75rem; border-radius:9999px; background:var(--gold); pointer-events:none; }
    .bk-hero-badge { display:inline-block; border:1px solid var(--gold); border-radius:9999px; color:#f3d27a; padding:.25rem .875rem; font-size:.75rem; font-weight:700; }

    /* Card (not clipped, so dropdown menus stay visible) */
    .bk-card { border:1px solid #efe3e5; border-radius:1rem; background:#fff; box-shadow:0 4px 16px rgba(59,10,18,.06); }
    .bk-card::before { content:""; display:block; height:4px; border-radius:1rem 1rem 0 0; background:linear-gradient(90deg,var(--m-800),var(--gold)); }
    .bk-card-head { display:flex; align-items:center; gap:.875rem; background:var(--m-50); border-bottom:1px solid #f3e8ea; }
    .bk-tile { display:flex; flex:none; align-items:center; justify-content:center; width:2.75rem; height:2.75rem; border-radius:.75rem; background:var(--gold-soft); color:var(--gold-dark); }

    /* Buttons */
    .bk-btn { display:inline-flex; align-items:center; justify-content:center; min-height:2.75rem; border:1px solid transparent; border-radius:.75rem; padding:.625rem 1.5rem; font-size:.875rem; font-weight:700; cursor:pointer; }
    .bk-btn-gold { background:linear-gradient(135deg,#f0c24a,var(--gold)); color:var(--m-900); box-shadow:0 4px 10px rgba(169,124,15,.25); transition:transform .2s; }
    .bk-btn-gold:not(:disabled):hover { transform:translateY(-.25rem); }
    .bk-btn-gold:disabled { cursor:default; opacity:.65; }
    .bk-btn-outline { border-color:var(--m-700); background:#fff; color:var(--m-700); }
    .bk-btn-outline:hover { background:var(--m-100); }
    .bk-btn:focus-visible, .bk-dd-toggle:focus-visible, .bk-dd-go:focus-visible, .bk-dd-option:focus-visible { outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }

    /* Inputs */
    .bk-label { display:block; font-size:.875rem; font-weight:600; color:var(--m-900); }
    .bk-input { display:block; width:100%; min-height:2.75rem; margin-top:.375rem; border:1px solid #e2e8f0; border-radius:.75rem; background-color:#f8fafc; padding:.5rem .875rem; font-size:.875rem; font-weight:400; color:#1e293b; outline:none; }
    .bk-input:focus { border-color:var(--m-600); background-color:#fff; box-shadow:0 0 0 4px rgba(154,27,47,.12); }
    select.bk-input { -webkit-appearance:none; appearance:none; border:1.5px solid #e3c4ca; color:var(--m-700); padding-right:2.75rem; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%237a1424' stroke-width='2'%3E%3Cpath d='M6 8l4 4 4-4'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right .85rem center; background-size:1.1rem; }

    /* Button dropdown with search */
    .bk-dd { position:relative; }
    .bk-dd-toggle { display:flex; align-items:center; justify-content:space-between; gap:.5rem; width:100%; min-height:2.75rem; margin-top:.375rem; border:1.5px solid #e3c4ca; border-radius:.75rem; background:#fff; color:var(--m-700); padding:.5rem .875rem; font-size:.875rem; font-weight:700; text-align:left; cursor:pointer; }
    .bk-dd-toggle span:first-child { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .bk-dd-toggle[aria-invalid="true"] { border-color:#e11d48; background:#fff1f2; }
    .bk-dd-menu { position:absolute; top:calc(100% + .375rem); left:0; right:0; z-index:30; border:1px solid #efe3e5; border-top:4px solid var(--gold); border-radius:.75rem; background:#fff; box-shadow:0 12px 28px rgba(59,10,18,.18); padding:.625rem; }
    .bk-dd-search { display:flex; gap:.375rem; }
    .bk-dd-search input { margin-top:0; min-width:0; }
    .bk-dd-go { flex:none; border:0; border-radius:.75rem; background:var(--m-700); color:#fff; padding:0 .875rem; font-size:.875rem; font-weight:700; cursor:pointer; }
    .bk-dd-go:hover { background:var(--m-800); }
    .bk-dd-option { display:block; width:100%; min-height:2.5rem; border:0; border-radius:.5rem; background:transparent; color:#1e293b; padding:.5rem .75rem; font-size:.875rem; font-weight:400; text-align:left; cursor:pointer; }
    .bk-dd-option:hover { background:var(--m-50); }
    .bk-dd-option[aria-pressed="true"] { background:var(--m-100); color:var(--m-800); font-weight:700; }
    .bk-dd-note { padding:.375rem .75rem 0; font-size:.75rem; font-weight:400; color:#64748b; }
    .bk-dd-error { margin-top:.25rem; font-size:.75rem; color:#be123c; }
</style>

<div class="bk-page min-h-screen py-4 sm:py-8">
    <div class="mx-auto max-w-8xl space-y-6 px-4 sm:px-6 lg:px-8">
        <header class="bk-hero rounded-2xl p-5 text-white shadow-lg sm:p-8">
            <div class="bk-stripes" aria-hidden="true"></div>
            <div class="bk-dot right-10 top-8" aria-hidden="true"></div>
            <div class="bk-circle -right-12 -top-16 h-52 w-52" aria-hidden="true"></div>
            <div class="relative">
                <span class="bk-hero-badge">ការចុះឈ្មោះសិក្សា</span>
                <h1 class="font-display mt-3 text-2xl font-bold sm:text-4xl">{{ $enrollment->exists ? 'កែប្រែការចុះឈ្មោះមុខវិជ្ជា' : 'ចុះឈ្មោះមុខវិជ្ជា' }}</h1>
            </div>
        </header>

        <section class="bk-card">
            <div class="bk-card-head p-4 sm:px-6">
                <span class="bk-tile"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5-10-5zM6 11v5c3 3 9 3 12 0v-5"/></svg></span>
                <h2 class="font-display text-lg font-bold text-[#3b0a12]">ព័ត៌មានចុះឈ្មោះ</h2>
            </div>

            <form method="POST"
                  action="{{ $enrollment->exists ? route('student-courses.update', $enrollment) : route('student-courses.store') }}"
                  class="space-y-6 p-4 sm:p-6" data-enrollment-form>
                @csrf
                @if ($enrollment->exists)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="min-w-0 sm:col-span-2">
                        <label for="student_id" class="bk-label">និស្សិត *</label>
                        <select id="student_id" name="student_id" required class="bk-input" data-dropdown="និស្សិត">
                            <option value="">ជ្រើសរើសនិស្សិត</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->student_id }}" @selected((string) old('student_id', $enrollment->student_id) === (string) $student->student_id)>
                                    {{ $student->student_code }} - {{ $student->s_name_kh ?: $student->s_name_en }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label for="course_id" class="bk-label">មុខវិជ្ជា *</label>
                        <select id="course_id" name="course_id" required class="bk-input" data-dropdown="មុខវិជ្ជា">
                            <option value="">ជ្រើសរើសមុខវិជ្ជា</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->course_id }}" @selected((string) old('course_id', $enrollment->course_id) === (string) $course->course_id)>
                                    {{ $course->course_code }} - {{ $course->course_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label for="class_id" class="bk-label">ថ្នាក់</label>
                        <select id="class_id" name="class_id" class="bk-input" data-dropdown="ថ្នាក់">
                            <option value="">គ្មានថ្នាក់</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->class_id }}" @selected((string) old('class_id', $enrollment->class_id) === (string) $class->class_id)>
                                    {{ $class->class_code }} - {{ $class->class_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label for="semester_id" class="bk-label">ឆមាស</label>
                        <select id="semester_id" name="semester_id" class="bk-input" data-dropdown="ឆមាស">
                            <option value="">គ្មានឆមាស</option>
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->semester_id }}" @selected((string) old('semester_id', $enrollment->semester_id) === (string) $semester->semester_id)>
                                    {{ $semester->semester_name ?: 'ឆមាស ' . $semester->semester_number }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label for="enrollment_date" class="bk-label">ថ្ងៃចុះឈ្មោះ *</label>
                        <input id="enrollment_date" name="enrollment_date" type="date" required
                               value="{{ old('enrollment_date', optional($enrollment->enrollment_date)->format('Y-m-d') ?: now()->format('Y-m-d')) }}"
                               class="bk-input">
                    </div>

                    <div class="min-w-0">
                        <label for="status" class="bk-label">ស្ថានភាព *</label>
                        <select id="status" name="status" required class="bk-input">
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(old('status', $enrollment->status ?: 'Enrolled') === $status)>
                                    {{ ['Enrolled' => 'កំពុងសិក្សា', 'Completed' => 'បានបញ្ចប់', 'Dropped' => 'បានដកចេញ', 'Failed' => 'ធ្លាក់', 'Pending' => 'រង់ចាំ', 'Withdrawn' => 'បានដកខ្លួន'][$status] ?? $status }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex gap-3 border-t border-[#f3e8ea] pt-5 sm:justify-end">
                    <a href="{{ route('student-courses.index') }}" class="bk-btn bk-btn-outline flex-1 sm:flex-none">បោះបង់</a>
                    <button type="submit" class="bk-btn bk-btn-gold flex-1 sm:flex-none">
                        {{ $enrollment->exists ? 'រក្សាទុកការកែប្រែ' : 'ចុះឈ្មោះ' }}
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

<script>
(() => {
    // Button dropdowns with a search box that shows 5 results.
    // The real select stays in the form, so the submitted fields do not change.
    const LIMIT = 5;
    const dropdowns = [];
    const form = document.querySelector('[data-enrollment-form]');
    const clean = (text) => text.normalize('NFC').toLowerCase().trim();
    const make = (tag, className, text = '') => {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = text;
        if (tag === 'button') element.type = 'button';
        return element;
    };

    form.querySelectorAll('select[data-dropdown]').forEach((select) => {
        const name = select.dataset.dropdown;
        const box = make('div', 'bk-dd');
        const toggle = make('button', 'bk-dd-toggle');
        const current = make('span', '');
        const menu = make('div', 'bk-dd-menu');
        const bar = make('div', 'bk-dd-search');
        const input = make('input', 'bk-input');
        const go = make('button', 'bk-dd-go', 'ស្វែងរក');
        const list = make('div', 'mt-2');
        const note = make('p', 'bk-dd-note');
        const error = make('p', 'bk-dd-error', `សូមជ្រើសរើស${name}។`);

        input.type = 'search';
        input.autocomplete = 'off';
        input.placeholder = `ស្វែងរក${name}`;
        input.setAttribute('aria-label', input.placeholder);
        note.setAttribute('aria-live', 'polite');
        error.setAttribute('role', 'alert');
        error.hidden = true;
        toggle.append(current, make('span', '', '▾'));
        toggle.setAttribute('aria-expanded', 'false');
        bar.append(input, go);
        menu.append(bar, list, note);
        menu.hidden = true;
        box.append(toggle, menu, error);
        select.hidden = true;
        select.after(box);

        const label = form.querySelector(`label[for="${select.id}"]`);
        label?.addEventListener('click', (event) => {
            event.preventDefault();
            toggle.focus();
        });

        const sync = () => {
            current.textContent = select.options[select.selectedIndex].text.trim();
            toggle.setAttribute('aria-label', `${name}: ${current.textContent}`);
        };
        const close = () => {
            menu.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        };
        const option = (item) => {
            const button = make('button', 'bk-dd-option', item.text.trim());
            button.setAttribute('aria-pressed', String(item.value === select.value));
            button.addEventListener('click', () => {
                select.value = item.value;
                error.hidden = true;
                toggle.removeAttribute('aria-invalid');
                sync();
                close();
                toggle.focus();
            });
            return button;
        };
        const show = () => {
            const [none, ...rest] = Array.from(select.options);
            const found = rest.filter((item) => clean(item.text).includes(clean(input.value)));
            // Optional fields keep their "No ..." choice
            const first = select.required ? [] : [option(none)];
            list.replaceChildren(...first, ...found.slice(0, LIMIT).map(option));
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
            // Enter searches the list instead of submitting the form
            if (event.key !== 'Enter') return;
            event.preventDefault();
            show();
        });
        box.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            close();
            toggle.focus();
        });
        document.addEventListener('click', (event) => {
            if (!event.composedPath().includes(box)) close();
        });
        box.addEventListener('focusout', (event) => {
            if (event.relatedTarget && !box.contains(event.relatedTarget)) close();
        });

        // The browser cannot show its message on a hidden select, so show our own
        select.addEventListener('invalid', (event) => {
            event.preventDefault();
            error.hidden = false;
            toggle.setAttribute('aria-invalid', 'true');
            if (form.querySelector('select:invalid') === select) toggle.focus();
        });

        sync();
        dropdowns.push({ sync, close });
    });

    // Block a second click while the form is being sent
    const submit = form.querySelector('button[type="submit"]');
    form.addEventListener('submit', () => { submit.disabled = true; });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        dropdowns.forEach((dropdown) => dropdown.sync());
    });
})();

(() => {
    const SWAL_SRC = 'https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js';

    const success = @json(session('success'));
    const failure = @json(session('error'));
    const invalid = @json($errors->first());
    if (!success && !failure && !invalid) return;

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

    (async () => {
        if (success) await notify('success', 'ជោគជ័យ', success);
        if (failure) await notify('error', 'មានបញ្ហា', failure);
        if (invalid) await notify('error', 'សូមពិនិត្យទិន្នន័យ', invalid);
    })();
})();
</script>
@endsection