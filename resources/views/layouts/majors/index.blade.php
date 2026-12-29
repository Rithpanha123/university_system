@extends('layouts.app')

@section('title', 'ជំនាញ')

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

    .bku-page select.bku-input { -webkit-appearance:none; appearance:none; padding-right:2.75rem; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%237a1424' stroke-width='2'%3E%3Cpath d='M6 8l4 4 4-4'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right .85rem center; background-size:1.1rem; }
    .bku-page .bku-btn-gold { background:linear-gradient(135deg, #f0c24a, #d9a521); color:var(--m-900); }
    .bku-page .bku-btn-outline { border:1.5px solid var(--m-700); color:var(--m-700); }
    .bku-page .bku-btn-outline:hover { background:var(--m-50); }
    .bku-page .bku-btn-gold:focus-visible, .bku-page .bku-btn-outline:focus-visible { outline:3px solid rgba(154,27,47,.35); outline-offset:2px; }
    /* Pagination */
    .bk-pager { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem; padding:1rem; font-size:.875rem; color:#475569; }
    .bk-size { display:inline-flex; align-items:center; gap:.5rem; font-weight:600; color:var(--m-900); }
    .bku-page .bk-size select.bku-input { width:auto; height:2.75rem; padding-top:.375rem; padding-bottom:.375rem; font-weight:700; }
    .bk-pages { display:flex; flex-wrap:wrap; align-items:center; gap:.25rem; }
    .bk-page-btn { display:inline-flex; align-items:center; justify-content:center; min-width:2.5rem; height:2.5rem; border:1px solid #efe3e5; border-radius:.75rem; background:#fff; color:var(--m-700); padding:0 .625rem; font-weight:700; }
    a.bk-page-btn:hover { background:var(--m-100); }
    .bk-page-btn[aria-current="page"] { border-color:var(--gold); background:linear-gradient(135deg,#f0c24a,var(--gold)); color:var(--m-900); }
    .bk-page-btn[aria-disabled="true"] { opacity:.4; }
    .bk-page-btn:focus-visible { outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }
</style>

<div class="bku-page min-h-screen py-6 sm:py-8">
    <div class="mx-auto max-w-8xl space-y-6 px-4 sm:px-6 lg:px-8">

        <div class="bku-banner relative overflow-hidden rounded-2xl p-6 text-white shadow-lg sm:p-8">
            <div class="bku-stripes pointer-events-none absolute inset-0"></div>
            <div class="pointer-events-none absolute -right-12 -top-16 h-52 w-52 rounded-full border-2 border-dashed border-[#d9a521]/40"></div>
            <div class="pointer-events-none absolute right-10 top-8 h-3 w-3 rounded-full bg-[#d9a521]"></div>
            <div class="relative flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="inline-flex rounded-full border border-[#d9a521] px-3 py-1 text-xs font-bold text-[#f3d27a]">រចនាសម្ព័ន្ធសិក្សា</p>
                    <h1 class="font-display mt-4 text-3xl font-bold sm:text-4xl">ជំនាញ</h1>
                    <p class="mt-2 text-sm text-rose-100/90">Bour Kry University</p>
                </div>
                <a href="{{ route('majors.create') }}" class="bku-btn-gold rounded-xl px-5 py-3 text-center text-sm font-bold shadow-md transition hover:-translate-y-1">+ បន្ថែមជំនាញ</a>
            </div>
        </div>

        <form method="GET" action="{{ route('majors.index') }}" class="bku-card rounded-2xl bg-white shadow-sm" id="major-filter">
            <div class="bku-card-bar"></div>
            <div class="grid grid-cols-1 items-end gap-4 p-5 md:grid-cols-[1fr_1fr_auto]">
                <div>
                    <label for="search" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ស្វែងរក</label>
                    <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="លេខកូដ ឬ ឈ្មោះជំនាញ" class="bku-input">
                </div>
                <div>
                    <label for="department_id" class="mb-2 block text-sm font-semibold text-[#3b0a12]">ដេប៉ាតឺម៉ង់</label>
                    <select id="department_id" name="department_id" class="bku-input">
                        <option value="">ដេប៉ាតឺម៉ង់ទាំងអស់</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->department_id }}" data-search="{{ $department->department_name_kh }} {{ $department->department_name_en }}" @selected(request('department_id') == $department->department_id)>
                                {{ $department->department_name_kh ?: $department->department_name_en }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-xl bg-[#7a1424] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#5a0f1b]">ច្រោះទិន្នន័យ</button>
            </div>
        </form>

        <div class="bku-card overflow-hidden rounded-2xl bg-white shadow-sm">
            <div class="h-1 bg-gradient-to-r from-[#5a0f1b] to-[#d9a521]"></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b-2 border-[#d9a521] bg-[#fdf4f5] text-[#5a0f1b]">
                        <tr>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">លេខកូដ</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">ជំនាញ</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">ដេប៉ាតឺម៉ង់</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">មហាវិទ្យាល័យ</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">សញ្ញាបត្រ</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">ក្រេឌីត</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">ស្ថានភាព</th>
                            <th scope="col" class="px-4 py-3 text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f3e8ea]">
                        @forelse ($majors as $major)
                            <tr class="transition hover:bg-[#fdf4f5]">
                                <td class="px-4 py-3">
                                    <span class="whitespace-nowrap rounded-lg bg-[#fbe9ec] px-2 py-1 font-mono text-xs font-bold text-[#5a0f1b]">
                                        {{ $major->major_code }}
                                    </span>
                                </td>
                                <td class="min-w-[12rem] px-4 py-3">
                                    <div class="font-bold text-[#3b0a12]">{{ $major->major_name_kh }}</div>
                                    <div class="text-xs text-slate-500">{{ $major->major_name_en }}</div>
                                </td>
                                <td class="min-w-[10rem] px-4 py-3">{{ $major->department?->department_name_kh ?: $major->department?->department_name_en ?: '—' }}</td>
                                <td class="min-w-[10rem] px-4 py-3">{{ $major->faculty?->faculty_name_kh ?: $major->faculty?->faculty_name_en ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $major->degree?->degree_name_kh ?: $major->degree?->degree_name_en ?: '—' }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $major->total_credits ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-block whitespace-nowrap rounded-full border px-3 py-1 text-xs font-bold {{ $major->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' }}">
                                        {{ $major->is_active ? 'សកម្ម' : 'អសកម្ម' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="{{ route('majors.edit', $major) }}" title="កែប្រែ" aria-label="កែប្រែ" class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-[#fdf6e0] align-middle text-[#a97c0f] hover:bg-[#d9a521] hover:text-white">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/></svg>
                                    </a>
                                    <form action="{{ route('majors.destroy', $major) }}" method="POST" class="inline"
                                          data-delete-form data-item="{{ $major->major_code }} · {{ $major->major_name_kh ?: $major->major_name_en }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="លុប" aria-label="លុប" class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 align-middle text-slate-500 hover:bg-rose-600 hover:text-white">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-slate-500">រកមិនឃើញជំនាញទេ។</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @php
                // Keep the filters in every page link
                $majors->appends(request()->except('page'));
                $current = $majors->currentPage();
                $last = $majors->lastPage();
                $pages = collect([1, $current - 1, $current, $current + 1, $last])
                    ->filter(fn ($page) => $page >= 1 && $page <= $last)
                    ->unique()->sort()->values();
                $sizes = collect([10, 20, 50, 100, $majors->perPage()])->unique()->sort()->values();
                $previousShown = 0;
            @endphp
            <div class="bk-pager">
                <label class="bk-size">បង្ហាញ
                    <select name="per_page" form="major-filter" class="bku-input" data-page-size>
                        @foreach ($sizes as $size)
                            <option value="{{ $size }}" @selected($majors->perPage() == $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </label>

                <p>បង្ហាញ {{ $majors->firstItem() ?? 0 }}–{{ $majors->lastItem() ?? 0 }} នៃ {{ $majors->total() }}</p>

                <nav class="bk-pages" aria-label="ទំព័រ">
                    @if ($majors->onFirstPage())
                        <span class="bk-page-btn" aria-disabled="true">‹</span>
                    @else
                        <a class="bk-page-btn" href="{{ $majors->previousPageUrl() }}" aria-label="ទំព័រមុន">‹</a>
                    @endif

                    @foreach ($pages as $page)
                        @if ($page - $previousShown > 1)
                            <span>…</span>
                        @endif
                        @if ($page === $current)
                            <span class="bk-page-btn" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="bk-page-btn" href="{{ $majors->url($page) }}">{{ $page }}</a>
                        @endif
                        @php
                            $previousShown = $page;
                        @endphp
                    @endforeach

                    @if ($majors->hasMorePages())
                        <a class="bk-page-btn" href="{{ $majors->nextPageUrl() }}" aria-label="ទំព័របន្ទាប់">›</a>
                    @else
                        <span class="bk-page-btn" aria-disabled="true">›</span>
                    @endif
                </nav>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const normalize = (text) => text.normalize('NFC').replace(/\u200B/g, '').toLowerCase().trim();

    ['department_id'].forEach((id) => {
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

            // Filters are optional, so allow going back to "all"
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

// Reload with the new page size, keeping the filters (starts again at page 1)
document.querySelector('[data-page-size]')?.addEventListener('change', (event) => {
    event.target.form?.requestSubmit();
});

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

            const title = 'លុបជំនាញនេះ?';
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