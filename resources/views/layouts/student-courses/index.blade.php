@extends('layouts.app')

@section('title', 'ការចុះឈ្មោះមុខវិជ្ជារបស់និស្សិត')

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

    /* Table */
    .bk-table { width:100%; min-width:56rem; border-collapse:collapse; text-align:left; font-size:.875rem; }
    .bk-table thead th { border-bottom:2px solid var(--gold); background:var(--m-50); color:var(--m-800); padding:.875rem 1rem; white-space:nowrap; }
    .bk-table tbody td { border-bottom:1px solid #f3e8ea; padding:.75rem 1rem; }
    .bk-table tbody tr:hover { background:var(--m-50); }
    .bk-code { display:inline-block; border-radius:.375rem; background:var(--m-100); color:var(--m-800); padding:.125rem .5rem; font-family:ui-monospace,monospace; font-size:.75rem; font-weight:700; white-space:nowrap; }

    /* Status pills */
    .bk-pill { display:inline-block; border:1px solid; border-radius:9999px; padding:.25rem .875rem; font-size:.75rem; font-weight:700; white-space:nowrap; }
    .bk-pill-Enrolled { border-color:var(--gold); background:var(--gold-soft); color:#7c5a0a; }
    .bk-pill-Passed { border-color:#a7f3d0; background:#ecfdf5; color:#047857; }
    .bk-pill-Failed { border-color:#fecdd3; background:#fff1f2; color:#be123c; }
    .bk-pill-Dropped { border-color:#e3c4ca; background:var(--m-100); color:var(--m-800); }

    /* Icon buttons */
    .bk-icon { display:inline-flex; align-items:center; justify-content:center; width:2.75rem; height:2.75rem; border:0; border-radius:.75rem; cursor:pointer; }
    .bk-icon-edit { background:var(--gold-soft); color:var(--gold-dark); }
    .bk-icon-edit:hover { background:var(--gold); color:var(--m-900); }
    .bk-icon-delete { background:#f1f5f9; color:#475569; }
    .bk-icon-delete:hover { background:#e11d48; color:#fff; }
    .bk-icon:focus-visible { outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }

    /* Pagination */
    .bk-pager { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem; padding:1rem; font-size:.875rem; color:#475569; }
    .bk-size { display:inline-flex; align-items:center; gap:.5rem; font-weight:600; color:var(--m-900); }
    .bk-size select.bk-input { width:auto; min-height:2.5rem; margin-top:0; font-weight:700; }
    .bk-pages { display:flex; flex-wrap:wrap; align-items:center; gap:.25rem; }
    .bk-page-btn { display:inline-flex; align-items:center; justify-content:center; min-width:2.5rem; height:2.5rem; border:1px solid #efe3e5; border-radius:.75rem; background:#fff; color:var(--m-700); padding:0 .625rem; font-weight:700; }
    a.bk-page-btn:hover { background:var(--m-100); }
    .bk-page-btn[aria-current="page"] { border-color:var(--gold); background:linear-gradient(135deg,#f0c24a,var(--gold)); color:var(--m-900); }
    .bk-page-btn[aria-disabled="true"] { opacity:.4; }
    .bk-page-btn:focus-visible { outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }
</style>

<div class="bk-page min-h-screen py-4 sm:py-8">
    <div class="mx-auto max-w-9xl space-y-6 px-4 sm:px-6 lg:px-8">
        <header class="bk-hero rounded-2xl p-5 text-white shadow-lg sm:p-8">
            <div class="bk-stripes" aria-hidden="true"></div>
            <div class="bk-circle -right-12 -top-16 h-52 w-52" aria-hidden="true"></div>
            <div class="relative flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <span class="bk-hero-badge">ការចុះឈ្មោះសិក្សា</span>
                    <h1 class="font-display mt-3 text-2xl font-bold sm:text-4xl">គ្រប់គ្រងមុខវិជ្ជារបស់និស្សិត</h1>
                </div>
                <a href="{{ route('student-courses.create') }}" class="bk-btn bk-btn-gold">+ ចុះឈ្មោះថ្មី</a>
            </div>
        </header>

        <section class="bk-card">
            <div class="bk-card-head p-4 sm:px-5">
                <span class="bk-tile"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8L3 5z"/></svg></span>
                <h2 class="font-display text-lg font-bold text-[#3b0a12]">ស្វែងរក និងច្រោះ</h2>
            </div>
            <form method="GET" action="{{ route('student-courses.index') }}" class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-5" data-filter-form id="enrollment-filter">
                <label class="bk-label min-w-0 lg:col-span-2">ស្វែងរក
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="និស្សិត ឬមុខវិជ្ជា" class="bk-input">
                </label>

                <div class="min-w-0">
                    <label for="student_id" class="bk-label">និស្សិត</label>
                    <select id="student_id" name="student_id" class="bk-input" data-dropdown="និស្សិត">
                        <option value="">និស្សិតទាំងអស់</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->student_id }}" @selected(request('student_id') == $student->student_id)>
                                {{ $student->student_code }} - {{ $student->s_name_kh ?: $student->s_name_en }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label for="course_id" class="bk-label">មុខវិជ្ជា</label>
                    <select id="course_id" name="course_id" class="bk-input" data-dropdown="មុខវិជ្ជា">
                        <option value="">មុខវិជ្ជាទាំងអស់</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->course_id }}" @selected(request('course_id') == $course->course_id)>
                                {{ $course->course_code }} - {{ $course->course_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <label class="bk-label min-w-0">ស្ថានភាព
                    <select name="status" class="bk-input">
                        <option value="">ស្ថានភាពទាំងអស់</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(request('status') == $status)>{{ ['Enrolled' => 'កំពុងសិក្សា', 'Passed' => 'ជាប់', 'Failed' => 'ធ្លាក់', 'Dropped' => 'បានដកចេញ'][$status] ?? $status }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="flex gap-3 border-t border-[#f3e8ea] pt-4 sm:col-span-2 sm:justify-end lg:col-span-5">
                    <a href="{{ route('student-courses.index') }}" class="bk-btn bk-btn-outline flex-1 sm:flex-none">សម្អាត</a>
                    <button type="submit" class="bk-btn bk-btn-gold flex-1 sm:flex-none">ច្រោះ</button>
                </div>
            </form>
        </section>

        <section class="bk-card">
            <div class="overflow-x-auto">
                <table class="bk-table">
                    <thead>
                        <tr>
                            <th>និស្សិត</th>
                            <th>មុខវិជ្ជា</th>
                            <th>ថ្នាក់</th>
                            <th>ឆមាស</th>
                            <th>ថ្ងៃចុះឈ្មោះ</th>
                            <th>ស្ថានភាព</th>
                            <th class="!text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($enrollments as $enrollment)
                            <tr>
                                <td>
                                    <div class="font-bold text-[#3b0a12]">{{ $enrollment->student?->s_name_kh ?: $enrollment->student?->s_name_en }}</div>
                                    <span class="bk-code">{{ $enrollment->student?->student_code }}</span>
                                </td>
                                <td>
                                    <div class="font-bold">{{ $enrollment->course?->course_name }}</div>
                                    <span class="bk-code">{{ $enrollment->course?->course_code }}</span>
                                </td>
                                <td>{{ $enrollment->classes?->class_name ?: '—' }}</td>
                                <td>{{ $enrollment->semester?->semester_name ?: '—' }}</td>
                                <td class="whitespace-nowrap tabular-nums">{{ optional($enrollment->enrollment_date)->format('Y-m-d') ?: '—' }}</td>
                                <td>
                                    <span class="bk-pill bk-pill-{{ $enrollment->status }}">
                                        {{ ['Enrolled' => 'កំពុងសិក្សា', 'Passed' => 'ជាប់', 'Failed' => 'ធ្លាក់', 'Dropped' => 'បានដកចេញ'][$enrollment->status] ?? $enrollment->status }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('student-courses.edit', $enrollment) }}" class="bk-icon bk-icon-edit" title="កែប្រែ" aria-label="កែប្រែ"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></a>
                                        <form action="{{ route('student-courses.destroy', $enrollment) }}" method="POST" data-delete-form
                                              data-item="{{ $enrollment->student?->s_name_kh ?: $enrollment->student?->s_name_en }} · {{ $enrollment->course?->course_name }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="bk-icon bk-icon-delete" title="លុប" aria-label="លុប"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"/></svg></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="!py-10 text-center text-slate-500">រកមិនឃើញការចុះឈ្មោះមុខវិជ្ជាទេ។</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @php
                // Keep the filters in every page link
                $enrollments->appends(request()->except('page'));
                $current = $enrollments->currentPage();
                $last = $enrollments->lastPage();
                $pages = collect([1, $current - 1, $current, $current + 1, $last])
                    ->filter(fn ($page) => $page >= 1 && $page <= $last)
                    ->unique()->sort()->values();
                $sizes = collect([10, 20, 50, 100, $enrollments->perPage()])->unique()->sort()->values();
                $previousShown = 0;
            @endphp
            <div class="bk-pager">
                <label class="bk-size">បង្ហាញ
                    <select name="per_page" form="enrollment-filter" class="bk-input" data-page-size>
                        @foreach ($sizes as $size)
                            <option value="{{ $size }}" @selected($enrollments->perPage() == $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </label>

                <p>បង្ហាញ {{ $enrollments->firstItem() ?? 0 }}–{{ $enrollments->lastItem() ?? 0 }} នៃ {{ $enrollments->total() }}</p>

                <nav class="bk-pages" aria-label="ទំព័រ">
                    @if ($enrollments->onFirstPage())
                        <span class="bk-page-btn" aria-disabled="true">‹</span>
                    @else
                        <a class="bk-page-btn" href="{{ $enrollments->previousPageUrl() }}" aria-label="ទំព័រមុន">‹</a>
                    @endif

                    @foreach ($pages as $page)
                        @if ($page - $previousShown > 1)
                            <span>…</span>
                        @endif
                        @if ($page === $current)
                            <span class="bk-page-btn" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="bk-page-btn" href="{{ $enrollments->url($page) }}">{{ $page }}</a>
                        @endif
                        @php
                            $previousShown = $page;
                        @endphp
                    @endforeach

                    @if ($enrollments->hasMorePages())
                        <a class="bk-page-btn" href="{{ $enrollments->nextPageUrl() }}" aria-label="ទំព័របន្ទាប់">›</a>
                    @else
                        <span class="bk-page-btn" aria-disabled="true">›</span>
                    @endif
                </nav>
            </div>
        </section>
    </div>
</div>

<script>
// Reload with the new page size, keeping the filters (starts again at page 1)
document.querySelector('[data-page-size]')?.addEventListener('change', (event) => {
    event.target.form?.requestSubmit();
});

(() => {
    // Button dropdowns with a search box that shows 5 results.
    // The real select stays in the form, so the submitted fields do not change.
    const LIMIT = 5;
    const dropdowns = [];
    const form = document.querySelector('[data-filter-form]');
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

    let asking = false;
    document.querySelectorAll('[data-delete-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (asking) return;
            asking = true;

            const title = 'លុបការចុះឈ្មោះនេះ?';
            const text = form.dataset.item;
            const Swal = await swalReady;
            const confirmed = Swal
                ? (await Swal.fire({
                    icon: 'warning',
                    title,
                    text,
                    showCancelButton: true,
                    confirmButtonText: 'លុប',
                    cancelButtonText: 'បោះបង់',
                    confirmButtonColor: '#9a1b2f',
                    reverseButtons: true,
                    focusCancel: true,
                })).isConfirmed
                : window.confirm(`${title}\n${text}`);

            // Stays locked after confirming, so it cannot be sent twice
            if (confirmed) form.submit();
            else asking = false;
        });
    });
    window.addEventListener('pageshow', () => { asking = false; });

    const notify = async (icon, title, text) => {
        const Swal = await swalReady;
        if (!Swal) {
            window.alert(`${title}\n${text}`);
            return;
        }
        await Swal.fire({ icon, title, text, confirmButtonText: 'យល់ព្រម', confirmButtonColor: '#7a1424' });
    };

    const success = @json(session('success'));
    const failure = @json(session('error'));
    const invalid = @json($errors->first());

    (async () => {
        if (success) await notify('success', 'ជោគជ័យ', success);
        if (failure) await notify('error', 'មានបញ្ហា', failure);
        if (invalid) await notify('error', 'សូមពិនិត្យទិន្នន័យ', invalid);
    })();
})();
</script>
@endsection