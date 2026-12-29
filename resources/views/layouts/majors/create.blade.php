@extends('layouts.app')

@section('title', $major->exists ? 'កែប្រែជំនាញ' : 'បន្ថែមជំនាញ')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Serif+Khmer:wght@600;700&family=Playfair+Display:wght@600;700&display=swap');

    .bku-page {
        --m-900: #3b0a12;
        --m-800: #5a0f1b;
        --m-700: #7a1424;
        --m-600: #9a1b2f;
        --m-100: #fbe9ec;
        --m-50: #fdf4f5;
        --gold: #d9a521;
        --gold-dark: #a97c0f;
        --gold-soft: #fdf6e0;
        background: #faf6f6;
    }

    .bku-page .font-display {
        font-family: 'Playfair Display', Georgia, 'Noto Serif Khmer', serif;
    }

    /* Header banner */
    .bku-page .bku-banner {
        background: linear-gradient(120deg, var(--m-900) 0%, var(--m-800) 55%, var(--m-700) 100%);
    }

    .bku-page .bku-stripes {
        background-image: repeating-linear-gradient(45deg, rgba(255, 255, 255, .045) 0 2px, transparent 2px 14px);
    }

    /* Form card */
    .bku-page .bku-card {
        border: 1px solid #efe3e5;
    }

    .bku-page .bku-card-bar {
        height: 1rem;
        border-radius: 1rem 1rem 0 0;
        background: linear-gradient(90deg, var(--m-800), var(--gold)) top / 100% 4px no-repeat, var(--m-50);
    }

    .bku-page .bku-card-head {
        background: var(--m-50);
        border-bottom: 1px solid #f3e8ea;
    }

    /* Inputs and selects */
    .bku-page .bku-input {
        width: 100%;
        border: 1px solid #e2e8f0;
        border-radius: .75rem;
        background-color: #f8fafc;
        padding: .75rem 1rem;
        font-size: .875rem;
        color: #1e293b;
        outline: none;
        transition: border-color .2s, box-shadow .2s, background-color .2s;
    }

    .bku-page .bku-input:focus {
        border-color: var(--m-600);
        background-color: #fff;
        box-shadow: 0 0 0 4px rgba(154, 27, 47, .12);
    }

    .bku-page select.bku-input {
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
        cursor: pointer;
        padding-right: 2.75rem;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%237a1424' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right .85rem center;
        background-size: 1.1rem;
    }

    /* Status pill: emerald when Active, rose when Inactive */
    .bku-page select#is_active {
        border-radius: 9999px;
        font-weight: 700;
    }

    .bku-page select#is_active:has(option[value="1"]:checked) {
        border-color: #a7f3d0;
        background-color: #ecfdf5;
        color: #047857;
    }

    .bku-page select#is_active:has(option[value="0"]:checked) {
        border-color: #fecdd3;
        background-color: #fff1f2;
        color: #be123c;
    }

    .bku-page select#is_active option {
        background: #fff;
        color: #1e293b;
    }

    /* Searchable dropdowns */
    .bku-page .bku-picker { position: relative; }
    .bku-page .bku-picker select.bku-native {
        position: absolute; left: 0; bottom: 0; width: 100%; height: 100%;
        opacity: 0; pointer-events: none;
    }
    .bku-page .bku-trigger {
        position: relative; display: flex; justify-content: space-between; gap: .5rem; text-align: left;
    }
    .bku-page .bku-trigger:disabled { opacity: .55; cursor: not-allowed; }
    .bku-page .bku-trigger.is-invalid { border-color: #be123c; }
    .bku-page .bku-panel {
        position: absolute; left: 0; right: 0; top: 100%; z-index: 30; margin-top: .25rem; padding: .5rem;
        background: #fff; border: 1.5px solid #e3c4ca; border-radius: .75rem;
        box-shadow: 0 10px 25px rgba(59, 10, 18, .15);
    }
    .bku-page .bku-panel[hidden] { display: none; }
    .bku-page .bku-panel input.bku-input { flex: 1; min-width: 0; font-size: 16px; padding: .5rem .75rem; }
    .bku-page .bku-search-btn {
        flex-shrink: 0; border-radius: .5rem; background: var(--m-700); color: #fff;
        padding: .5rem 1rem; font-size: .875rem; font-weight: 700;
    }
    .bku-page .bku-option { cursor: pointer; border-radius: .5rem; padding: .7rem .75rem; font-size: .875rem; }
    .bku-page .bku-option:hover,
    .bku-page .bku-option.is-active { background: var(--m-100); color: var(--m-800); }
    .bku-page .bku-option[aria-selected="true"] { font-weight: 700; }

    /* Action bar and buttons */
    .bku-page .bku-actions {
        background: rgba(255, 255, 255, .95);
        -webkit-backdrop-filter: blur(8px);
        backdrop-filter: blur(8px);
        border: 1px solid #efe3e5;
        border-top: 2px solid var(--gold);
    }

    .bku-page .bku-btn-gold {
        background: linear-gradient(135deg, #f0c24a, #d9a521);
        color: var(--m-900);
    }

    .bku-page .bku-btn-outline {
        border: 1.5px solid var(--m-700);
        color: var(--m-700);
    }

    .bku-page .bku-btn-outline:hover {
        background: var(--m-50);
    }

    .bku-page .bku-btn-gold:focus-visible,
    .bku-page .bku-btn-outline:focus-visible {
        outline: 3px solid rgba(154, 27, 47, .35);
        outline-offset: 2px;
    }
    .bku-page button[type="submit"]:disabled { cursor:default; opacity:.65; transform:none; }
</style>

<div class="bku-page min-h-screen py-6 sm:py-8">
    <div class="mx-auto max-w-8xl space-y-6 px-4 sm:px-6 lg:px-8">

        {{-- Header banner --}}
        <div class="bku-banner relative overflow-hidden rounded-2xl p-6 text-white shadow-lg sm:p-8">
            <div class="bku-stripes pointer-events-none absolute inset-0"></div>
            <div class="pointer-events-none absolute -right-12 -top-16 h-52 w-52 rounded-full border-2 border-dashed border-[#d9a521]/40"></div>
            <div class="pointer-events-none absolute -bottom-20 right-20 h-40 w-40 rounded-full border-2 border-dashed border-[#d9a521]/25"></div>
            <div class="pointer-events-none absolute right-10 top-8 h-3 w-3 rounded-full bg-[#d9a521]"></div>

            <div class="relative">
                <p class="inline-flex items-center rounded-full border border-[#d9a521] px-3 py-1 text-xs font-bold text-[#f3d27a]">
                    រចនាសម្ព័ន្ធសិក្សា
                </p>
                <h1 class="font-display mt-4 text-3xl font-bold sm:text-4xl">{{ $major->exists ? 'កែប្រែជំនាញ' : 'បន្ថែមជំនាញ' }}</h1>
                <p class="mt-2 text-sm text-rose-100/90">Bour Kry University &middot; ប្រអប់ដែលមានសញ្ញា * ត្រូវតែបំពេញ។</p>
            </div>
        </div>

        <form method="POST"
              action="{{ $major->exists ? route('majors.update', $major) : route('majors.store') }}"
              class="space-y-4" data-major-form>
            @csrf
            @if ($major->exists)
                @method('PUT')
            @endif

            <div class="bku-card rounded-2xl bg-white shadow-sm">
                <div class="bku-card-bar"></div>

                <div class="bku-card-head flex items-center gap-3 px-5 pb-4 sm:px-6">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7a1424] text-[#f3d27a]">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 9 12 4 2 9l10 5 10-5Z"></path>
                            <path d="M6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5M22 9v6"></path>
                        </svg>
                    </div>
                    <h2 class="font-display text-lg font-bold text-[#3b0a12] sm:text-xl">ព័ត៌មានជំនាញ</h2>
                </div>

                <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                    <div>
                        <label for="major_code" class="mb-2 block text-sm font-semibold text-[#3b0a12]">លេខកូដជំនាញ *</label>
                        <input id="major_code" name="major_code" type="text" required maxlength="20"
                               value="{{ old('major_code', $major->major_code) }}"
                               class="bku-input uppercase">
                    </div>

                    <div>
                        <label for="total_credits" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ចំនួនក្រេឌីតសរុប</label>
                        <input id="total_credits" name="total_credits" type="number" min="0"
                               value="{{ old('total_credits', $major->total_credits) }}"
                               class="bku-input">
                    </div>

                    <div>
                        <label for="major_name_kh" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ឈ្មោះជំនាញ (ខ្មែរ) *</label>
                        <input id="major_name_kh" name="major_name_kh" type="text" required maxlength="100"
                               value="{{ old('major_name_kh', $major->major_name_kh) }}"
                               class="bku-input">
                    </div>

                    <div>
                        <label for="major_name_en" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ឈ្មោះជំនាញ (អង់គ្លេស) *</label>
                        <input id="major_name_en" name="major_name_en" type="text" required maxlength="100"
                               value="{{ old('major_name_en', $major->major_name_en) }}"
                               class="bku-input">
                    </div>

                    <div>
                        <label for="faculty_id" class="mb-2 block text-sm font-semibold text-[#3b0a12]">មហាវិទ្យាល័យ *</label>
                        <select id="faculty_id" name="faculty_id" required class="bku-input">
                            <option value="">ជ្រើសរើសមហាវិទ្យាល័យ</option>
                            @foreach ($faculties as $faculty)
                                <option value="{{ $faculty->faculty_id }}" data-search="{{ $faculty->faculty_name_kh }} {{ $faculty->faculty_name_en }}" @selected((string) old('faculty_id', $major->faculty_id) === (string) $faculty->faculty_id)>
                                    {{ $faculty->faculty_name_kh ?: $faculty->faculty_name_en }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="department_id" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ដេប៉ាតឺម៉ង់ *</label>
                        <select id="department_id" name="department_id" required class="bku-input">
                            <option value="">ជ្រើសរើសដេប៉ាតឺម៉ង់</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->department_id }}" data-search="{{ $department->department_name_kh }} {{ $department->department_name_en }}" data-faculty-id="{{ $department->faculty_id }}"
                                        @selected((string) old('department_id', $major->department_id) === (string) $department->department_id)>
                                    {{ $department->department_name_kh ?: $department->department_name_en }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="degree_id" class="mb-2 block text-sm font-semibold text-[#3b0a12]">កម្រិតសញ្ញាបត្រ *</label>
                        <select id="degree_id" name="degree_id" required class="bku-input">
                            <option value="">ជ្រើសរើសកម្រិតសញ្ញាបត្រ</option>
                            @foreach ($degrees as $degree)
                                <option value="{{ $degree->degree_id }}" data-search="{{ $degree->degree_name_kh }} {{ $degree->degree_name_en }}" @selected((string) old('degree_id', $major->degree_id) === (string) $degree->degree_id)>
                                    {{ $degree->degree_name_kh ?: $degree->degree_name_en }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="is_active" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ស្ថានភាព *</label>
                        <select id="is_active" name="is_active" required class="bku-input">
                            <option value="1" @selected((string) old('is_active', $major->exists ? (int) $major->is_active : 1) === '1')>សកម្ម</option>
                            <option value="0" @selected((string) old('is_active', $major->exists ? (int) $major->is_active : 1) === '0')>អសកម្ម</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ការពិពណ៌នា</label>
                        <textarea id="description" name="description" rows="4" maxlength="5000"
                                  class="bku-input">{{ old('description', $major->description) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Sticky action bar --}}
            <div class="bku-actions sticky bottom-0 z-20 flex flex-col-reverse gap-3 rounded-2xl p-4 shadow-lg sm:flex-row sm:justify-end">
                <a href="{{ route('majors.index') }}"
                   class="bku-btn-outline rounded-xl px-5 py-3 text-center text-sm font-bold transition">បោះបង់</a>
                <button type="submit"
                        class="bku-btn-gold rounded-xl px-6 py-3 text-sm font-bold shadow-md transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                    {{ $major->exists ? 'ធ្វើបច្ចុប្បន្នភាព' : 'បង្កើតជំនាញ' }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const facultySelect = document.getElementById('faculty_id');
    const departmentSelect = document.getElementById('department_id');

    function filterDepartments(resetSelection = false) {
        const facultyId = facultySelect.value;

        if (resetSelection) {
            departmentSelect.value = '';
        }

        Array.from(departmentSelect.options).forEach((option) => {
            if (option.value) {
                option.hidden = !facultyId || option.dataset.facultyId !== facultyId;
            }
        });

        if (departmentSelect.selectedOptions.length && departmentSelect.selectedOptions[0].hidden) {
            departmentSelect.value = '';
        }
    }

    facultySelect.addEventListener('change', () => filterDepartments(true));
    filterDepartments();
</script>

<script>
(() => {
    const normalize = (text) => text.normalize('NFC').replace(/\u200B/g, '').toLowerCase().trim();
    const pickers = [];
    const refresh = () => pickers.forEach((picker) => picker.refresh());

    ['faculty_id', 'department_id', 'degree_id'].forEach((id) => {
        const select = document.getElementById(id);
        const label = document.querySelector(`label[for="${id}"]`);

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

        trigger.setAttribute('aria-label', label.textContent.trim());
        search.setAttribute('aria-label', 'ស្វែងរក ' + label.textContent.replace('*', '').trim());
        list.setAttribute('aria-label', label.textContent.replace('*', '').trim());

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
                .filter((option) => normalize(`${option.textContent} ${option.dataset.search}`).includes(term))
                .slice(0, 5);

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
            status.textContent = matches.length ? '' : 'រកមិនឃើញ';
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
        select.addEventListener('change', refresh);

        pickers.push({
            refresh() {
                const option = select.selectedOptions[0] || select.options[0];
                trigger.firstElementChild.textContent = option.textContent.trim();
                trigger.disabled = id === 'department_id' && !document.getElementById('faculty_id').value;
                if (select.value) trigger.classList.remove('is-invalid');
            },
        });
    });

    refresh();
})();

// Block a second click while the form is being sent
(() => {
    const submit = document.querySelector('[data-major-form] button[type="submit"]');
    submit.form.addEventListener('submit', () => { submit.disabled = true; });
    window.addEventListener('pageshow', () => { submit.disabled = false; });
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