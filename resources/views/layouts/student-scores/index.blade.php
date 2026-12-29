@extends('layouts.app')

@section('title', 'ដាក់ពិន្ទុនិស្សិត')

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

    /* Cards (no overflow hidden on the filter card, so menus are not cut off) */
    .bk-card { border:1px solid #efe3e5; border-radius:1rem; background:#fff; box-shadow:0 4px 16px rgba(59,10,18,.06); }
    .bk-card::before { content:""; display:block; height:4px; border-radius:1rem 1rem 0 0; background:linear-gradient(90deg,var(--m-800),var(--gold)); }
    .bk-card-head { display:flex; align-items:center; gap:.875rem; background:var(--m-50); border-bottom:1px solid #f3e8ea; }
    .bk-tile { display:flex; flex:none; align-items:center; justify-content:center; width:2.75rem; height:2.75rem; border-radius:.75rem; background:var(--m-100); color:var(--m-700); }
    .bk-code { display:inline-block; border-radius:.375rem; background:var(--m-100); color:var(--m-800); padding:.125rem .5rem; font-family:ui-monospace,monospace; font-size:.75rem; font-weight:700; }
    .bk-class { transition:transform .2s, box-shadow .2s; }
    .bk-class:hover { transform:translateY(-.25rem); box-shadow:0 10px 24px rgba(59,10,18,.12); }

    /* Buttons */
    .bk-btn { display:inline-flex; align-items:center; justify-content:center; min-height:2.75rem; border:1px solid transparent; border-radius:.75rem; padding:.625rem 1.5rem; font-size:.875rem; font-weight:700; cursor:pointer; }
    .bk-btn-gold { background:linear-gradient(135deg,#f0c24a,var(--gold)); color:var(--m-900); box-shadow:0 4px 10px rgba(169,124,15,.25); transition:transform .2s; }
    .bk-btn-gold:hover { transform:translateY(-.25rem); }
    .bk-btn-outline { border-color:var(--m-700); background:#fff; color:var(--m-700); }
    .bk-btn-outline:hover { background:var(--m-100); }
    .bk-btn-maroon { background:var(--m-700); color:#fff; }
    .bk-btn-maroon:hover { background:var(--m-800); color:#fff; }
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
    .bk-dd-menu { position:absolute; top:calc(100% + .375rem); left:0; right:0; z-index:30; border:1px solid #efe3e5; border-top:4px solid var(--gold); border-radius:.75rem; background:#fff; box-shadow:0 12px 28px rgba(59,10,18,.18); padding:.625rem; }
    .bk-dd-search { display:flex; gap:.375rem; }
    .bk-dd-search input { margin-top:0; min-width:0; }
    .bk-dd-go { flex:none; border:0; border-radius:.75rem; background:var(--m-700); color:#fff; padding:0 .875rem; font-size:.875rem; font-weight:700; cursor:pointer; }
    .bk-dd-go:hover { background:var(--m-800); }
    .bk-dd-option { display:block; width:100%; min-height:2.5rem; border:0; border-radius:.5rem; background:transparent; color:#1e293b; padding:.5rem .75rem; font-size:.875rem; text-align:left; cursor:pointer; }
    .bk-dd-option:hover { background:var(--m-50); }
    .bk-dd-option[aria-pressed="true"] { background:var(--m-100); color:var(--m-800); font-weight:700; }
    .bk-dd-note { padding:.375rem .75rem 0; font-size:.75rem; color:#64748b; }

    /* Laravel pagination links */
    .bk-links nav a, .bk-links nav span { border-color:#efe3e5 !important; }
    .bk-links nav a { background:#fff !important; color:var(--m-700) !important; }
    .bk-links nav a:hover { background:var(--m-100) !important; }
    .bk-links nav [aria-current="page"] > span { background:var(--gold) !important; color:var(--m-900) !important; font-weight:700; }
    .bk-links nav p, .bk-links nav p span { color:#475569 !important; }
</style>

<div class="bk-page min-h-screen py-4 sm:py-8">
    <div class="mx-auto max-w-9xl space-y-6 px-4 sm:px-6 lg:px-8">
        <header class="bk-hero rounded-2xl p-5 text-white shadow-lg sm:p-8">
            <div class="bk-stripes" aria-hidden="true"></div>
            <div class="bk-dot right-10 top-8" aria-hidden="true"></div>
            <div class="bk-circle -right-12 -top-16 h-52 w-52" aria-hidden="true"></div>
            <div class="bk-circle -bottom-20 right-24 h-36 w-36" aria-hidden="true"></div>
            <div class="relative">
                <span class="bk-hero-badge">ការគ្រប់គ្រងពិន្ទុ</span>
                <h1 class="font-display mt-3 text-3xl font-bold sm:text-4xl">ដាក់ពិន្ទុនិស្សិត</h1>
                <p class="mt-2 text-sm text-rose-100/90">ជ្រើសរើសថ្នាក់ ដើម្បីដាក់ពិន្ទុ</p>
            </div>
        </header>

        <section class="bk-card">
            <div class="bk-card-head px-4 py-4 sm:px-5">
                <span class="bk-tile"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8L3 5z"/></svg></span>
                <h2 class="font-display text-xl font-bold text-[#3b0a12]">ស្វែងរក និងច្រោះ</h2>
            </div>

            <form method="GET" action="{{ route('student-scores.index') }}" class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-4">
                <label class="bk-label min-w-0 sm:col-span-2">ស្វែងរក
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="ឈ្មោះថ្នាក់ ឬមុខវិជ្ជា" class="bk-input">
                </label>

                <div class="bk-label min-w-0">មុខវិជ្ជា
                    <select name="course_id" class="bk-input" aria-label="មុខវិជ្ជា" data-dropdown="មុខវិជ្ជា">
                        <option value="">មុខវិជ្ជាទាំងអស់</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->course_id }}" @selected(request('course_id') == $course->course_id)>{{ $course->course_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="bk-label min-w-0">មហាវិទ្យាល័យ
                    <select name="faculty_id" class="bk-input" aria-label="មហាវិទ្យាល័យ" data-dropdown="មហាវិទ្យាល័យ">
                        <option value="">មហាវិទ្យាល័យទាំងអស់</option>
                        @foreach ($faculties as $faculty)
                            <option value="{{ $faculty->faculty_id }}" @selected(request('faculty_id') == $faculty->faculty_id)>{{ $faculty->faculty_name_kh ?: $faculty->faculty_name_en }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="bk-label min-w-0">ជំនាញ
                    <select name="major_id" class="bk-input" aria-label="ជំនាញ" data-dropdown="ជំនាញ">
                        <option value="">ជំនាញទាំងអស់</option>
                        @foreach ($majors as $major)
                            <option value="{{ $major->major_id }}" @selected(request('major_id') == $major->major_id)>{{ $major->major_name_kh ?: $major->major_name_en }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="bk-label min-w-0">ឆ្នាំសិក្សា
                    <select name="year_level" class="bk-input">
                        <option value="">គ្រប់ឆ្នាំ</option>
                        @for ($year = 1; $year <= 6; $year++)
                            <option value="{{ $year }}" @selected(request('year_level') == $year)>ឆ្នាំទី {{ $year }}</option>
                        @endfor
                    </select>
                </label>

                <div class="bk-label min-w-0">ឆមាស
                    <select name="semester_id" class="bk-input" aria-label="ឆមាស" data-dropdown="ឆមាស">
                        <option value="">ឆមាសទាំងអស់</option>
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester->semester_id }}" @selected(request('semester_id') == $semester->semester_id)>{{ $semester->semester_name ?: 'ឆមាសទី ' . $semester->semester_number }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="bk-label min-w-0">វេន
                    <select name="study_shift_id" class="bk-input" aria-label="វេន" data-dropdown="វេន">
                        <option value="">វេនទាំងអស់</option>
                        @foreach ($studyShifts as $shift)
                            <option value="{{ $shift->shift_id }}" @selected(request('study_shift_id') == $shift->shift_id)>{{ $shift->shift_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-3 border-t border-[#f3e8ea] pt-4 sm:col-span-2 sm:justify-end lg:col-span-4">
                    <a href="{{ route('student-scores.index') }}" class="bk-btn bk-btn-outline flex-1 sm:flex-none">សម្អាត</a>
                    <button type="submit" class="bk-btn bk-btn-gold flex-1 sm:flex-none">ស្វែងរក</button>
                </div>
            </form>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($classes as $class)
                @php
                    $hasCourses = $class->studentCourses->whereNotNull('course')->isNotEmpty();
                    $subjectCount = $class->studentCourses->where('status', '!=', 'Dropped')->whereNotNull('course')->unique('course_id')->count();
                @endphp
                <div class="bk-card bk-class flex min-w-0 flex-col">
                    <div class="flex flex-1 flex-col p-5">
                        <p><span class="bk-code">{{ $class->class_code }}</span></p>
                        <h2 class="font-display mt-2 text-xl font-bold text-[#3b0a12]">{{ $class->class_name }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ $class->major?->major_name_kh ?: $class->major?->major_name_en }}</p>
                        <p class="text-sm text-slate-500">
                            ឆ្នាំទី {{ $class->year_level ?: '—' }} · {{ $class->semester?->semester_name ?: '—' }} · {{ $class->studyShift?->shift_name ?: '—' }}
                        </p>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <p class="rounded-xl border border-[#efe3e5] bg-[#fdf4f5] px-3 py-2 text-sm font-bold text-[#7a1424]">និស្សិត {{ $class->students_count }} នាក់</p>
                            <p class="rounded-xl border border-[#d9a521]/40 bg-[#fdf6e0] px-3 py-2 text-sm font-bold text-[#7c5a0a]">មុខវិជ្ជា {{ $subjectCount }}</p>
                        </div>

                        <div class="mt-auto pt-4">
                            @if ($hasCourses)
                                <a href="{{ route('student-scores.classes.show', ['class' => $class->class_id]) }}"
                                   class="bk-btn bk-btn-maroon w-full">មើលមុខវិជ្ជា →</a>
                            @else
                                <p class="rounded-xl border border-dashed border-[#e3c4ca] px-4 py-3 text-center text-sm text-slate-500">មិនទាន់មានមុខវិជ្ជា</p>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <p class="rounded-2xl border border-dashed border-[#e3c4ca] bg-white p-8 text-center text-sm text-slate-500 sm:col-span-2 lg:col-span-3">រកមិនឃើញថ្នាក់ទេ</p>
            @endforelse
        </div>

        <div class="bk-links">{{ $classes->links() }}</div>
    </div>
</div>

<script>
(() => {
    // Button dropdowns with a search box that shows 5 results.
    // The real select stays in the form (hidden), so the submitted fields do not change.
    const LIMIT = 5;
    const dropdowns = [];
    const clean = (text) => text.normalize('NFC').toLowerCase().trim();
    const make = (tag, className, text = '') => {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = text;
        if (tag === 'button') element.type = 'button';
        return element;
    };

    document.querySelectorAll('select[data-dropdown]').forEach((select) => {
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

        input.type = 'search';
        input.autocomplete = 'off';
        input.placeholder = 'ស្វែងរក' + name;
        input.setAttribute('aria-label', 'ស្វែងរក' + name);
        note.setAttribute('aria-live', 'polite');
        toggle.append(current, make('span', '', '▾'));
        toggle.setAttribute('aria-expanded', 'false');
        bar.append(input, go);
        menu.append(bar, list, note);
        menu.hidden = true;
        box.append(toggle, menu);
        select.hidden = true;
        select.after(box);

        const sync = () => {
            current.textContent = select.options[select.selectedIndex].text;
            toggle.setAttribute('aria-label', `${name}: ${current.textContent}`);
        };
        const close = () => {
            menu.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        };
        const option = (item) => {
            const button = make('button', 'bk-dd-option', item.text);
            button.setAttribute('aria-pressed', String(item.value === select.value));
            button.addEventListener('click', () => {
                select.value = item.value;
                sync();
                close();
                toggle.focus();
            });
            return button;
        };
        const show = () => {
            const [all, ...rest] = Array.from(select.options);
            const found = rest.filter((item) => clean(item.text).includes(clean(input.value)));
            list.replaceChildren(option(all), ...found.slice(0, LIMIT).map(option));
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
            // Enter searches the list instead of submitting the whole form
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

        sync();
        dropdowns.push({ sync, close });
    });

    // Refresh the button text if the browser restores earlier choices
    window.addEventListener('pageshow', () => dropdowns.forEach((dropdown) => dropdown.sync()));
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
        if (invalid) await notify('error', 'ទិន្នន័យមិនត្រឹមត្រូវ', invalid);
    })();
})();
</script>
@endsection