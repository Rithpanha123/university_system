@extends('layouts.app')

@section('title', $course->exists ? 'កែប្រែមុខវិជ្ជា' : 'បន្ថែមមុខវិជ្ជា')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Serif+Khmer:wght@600;700&family=Playfair+Display:wght@600;700&display=swap');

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
    .bku-page button[type="submit"]:disabled { cursor:default; opacity:.65; transform:none; }
</style>

<div class="bku-page min-h-screen py-6 sm:py-8">
    <div class="mx-auto max-w-8xl space-y-6 px-4 sm:px-6 lg:px-8">

        <div class="bku-banner relative overflow-hidden rounded-2xl p-6 text-white shadow-lg sm:p-8">
            <div class="bku-stripes pointer-events-none absolute inset-0"></div>
            <div class="pointer-events-none absolute -right-12 -top-16 h-52 w-52 rounded-full border-2 border-dashed border-[#d9a521]/40"></div>
            <div class="pointer-events-none absolute -bottom-20 right-20 h-40 w-40 rounded-full border-2 border-dashed border-[#d9a521]/25"></div>
            <div class="pointer-events-none absolute right-10 top-8 h-3 w-3 rounded-full bg-[#d9a521]"></div>

            <div class="relative">
                <p class="inline-flex items-center rounded-full border border-[#d9a521] px-3 py-1 text-xs font-bold text-[#f3d27a]">រចនាសម្ព័ន្ធសិក្សា</p>
                <h1 class="font-display mt-4 text-3xl font-bold sm:text-4xl">{{ $course->exists ? 'កែប្រែមុខវិជ្ជា' : 'បន្ថែមមុខវិជ្ជា' }}</h1>
                <p class="mt-2 text-sm text-rose-100/90">Bour Kry University &middot; ប្រអប់ដែលមានសញ្ញា * ត្រូវតែបំពេញ។</p>
            </div>
        </div>

        <form method="POST"
              action="{{ $course->exists ? route('courses.update', $course) : route('courses.store') }}"
              class="space-y-4" data-course-form>
            @csrf
            @if ($course->exists)
                @method('PUT')
            @endif

            <div class="bku-card rounded-2xl bg-white shadow-sm">
                <div class="bku-card-bar"></div>

                <div class="bku-card-head flex items-center gap-3 px-5 pb-4 sm:px-6">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7a1424] text-[#f3d27a]">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 6.5C10.5 5 8 4.5 4 4.5v14c4 0 6.5.5 8 2 1.5-1.5 4-2 8-2v-14c-4 0-6.5.5-8 2Zm0 0v14"></path>
                        </svg>
                    </div>
                    <h2 class="font-display text-lg font-bold text-[#3b0a12] sm:text-xl">ព័ត៌មានមុខវិជ្ជា</h2>
                </div>

                <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                    <div>
                        <label for="course_code" class="mb-2 block text-sm font-semibold text-[#3b0a12]">លេខកូដមុខវិជ្ជា *</label>
                        <input id="course_code" name="course_code" type="text" required maxlength="20"
                               value="{{ old('course_code', $course->course_code) }}"
                               class="bku-input uppercase">
                    </div>

                    <div>
                        <label for="credits" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ចំនួនក្រេឌីត *</label>
                        <input id="credits" name="credits" type="number" required min="1" max="30"
                               value="{{ old('credits', $course->credits) }}"
                               class="bku-input">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="course_name" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ឈ្មោះមុខវិជ្ជា *</label>
                        <input id="course_name" name="course_name" type="text" required maxlength="255"
                               value="{{ old('course_name', $course->course_name) }}"
                               class="bku-input">
                    </div>

                    <div>
                        <label for="major_id" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ជំនាញ</label>
                        <select id="major_id" name="major_id" class="bku-input">
                            <option value="">គ្មានជំនាញ</option>
                            @foreach ($majors as $major)
                                <option value="{{ $major->major_id }}" data-search="{{ $major->major_name_kh }} {{ $major->major_name_en }} {{ $major->major_code }}" @selected((string) old('major_id', $course->major_id) === (string) $major->major_id)>
                                    {{ $major->major_name_kh ?: $major->major_name_en ?: $major->major_code }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="department_id" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ដេប៉ាតឺម៉ង់</label>
                        <select id="department_id" name="department_id" class="bku-input">
                            <option value="">គ្មានដេប៉ាតឺម៉ង់</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->department_id }}" data-search="{{ $department->department_name_kh }} {{ $department->department_name_en }} {{ $department->department_code }}" @selected((string) old('department_id', $course->department_id) === (string) $department->department_id)>
                                    {{ $department->department_name_kh ?: $department->department_name_en ?: $department->department_code }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ការពិពណ៌នា</label>
                        <textarea id="description" name="description" rows="5" maxlength="5000"
                                  class="bku-input">{{ old('description', $course->description) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="bku-actions sticky bottom-0 z-20 flex flex-col-reverse gap-3 rounded-2xl p-4 shadow-lg sm:flex-row sm:justify-end">
                <a href="{{ route('courses.index') }}" class="bku-btn-outline rounded-xl px-5 py-3 text-center text-sm font-bold transition">បោះបង់</a>
                <button type="submit" class="bku-btn-gold rounded-xl px-6 py-3 text-sm font-bold shadow-md transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                    {{ $course->exists ? 'ធ្វើបច្ចុប្បន្នភាព' : 'បង្កើតមុខវិជ្ជា' }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const normalize = (text) => text.normalize('NFC').replace(/\u200B/g, '').toLowerCase().trim();

    ['major_id', 'department_id'].forEach((id) => {
        const select = document.getElementById(id);
        const label = document.querySelector(`label[for="${id}"]`);
        const name = label.textContent.trim();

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
            showSelected();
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
                .filter((option) => option.value)
                .filter((option) => normalize(`${option.textContent} ${option.dataset.search}`).includes(term))
                .slice(0, 5);
            status.textContent = matches.length ? '' : 'រកមិនឃើញ';

            // The field is optional, so allow clearing a chosen value
            if (!term && select.value) matches.unshift(select.options[0]);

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

        showSelected();
    });
})();

// Block a second click while the form is being sent
(() => {
    const submit = document.querySelector('[data-course-form] button[type="submit"]');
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