@extends('layouts.app')

@section('title', 'បញ្ជីវត្តមាន · ' . $session->classRoom->class_name)

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Serif+Khmer:wght@600;700&family=Playfair+Display:wght@600;700&display=swap');

    :root {
        --m-900: #3b0a12; --m-800: #5a0f1b; --m-700: #7a1424; --m-600: #9a1b2f; --m-100: #fbe9ec; --m-50: #fdf4f5;
        --gold: #d9a521; --gold-dark: #a97c0f; --gold-soft: #fdf6e0;
    }
    .bk-page { background: #faf6f6; }
    .font-display { font-family: 'Playfair Display', Georgia, 'Noto Serif Khmer', serif; line-height: 1.6; }

    /* Header */
    .bk-hero { position: relative; overflow: hidden; background: linear-gradient(120deg, var(--m-900), var(--m-800) 55%, var(--m-700)); }
    .bk-circle { position: absolute; border: 2px dashed rgba(217, 165, 33, .4); border-radius: 9999px; pointer-events: none; }
    .bk-badge { display: inline-block; border: 1px solid #d9a521; border-radius: 9999px; background: #fdf6e0; color: #3b0a12; padding: .25rem .875rem; font-size: .75rem; font-weight: 700; }
    .bk-chip { border: 1px solid rgba(255, 255, 255, .18); border-radius: 9999px; background: rgba(255, 255, 255, .08); color: #fbe9ec; padding: .375rem .875rem; }

    .bk-stripes { position: absolute; inset: 0; pointer-events: none; background-image: repeating-linear-gradient(45deg, rgba(255, 255, 255, .045) 0 2px, transparent 2px 14px); }
    .bk-dot { position: absolute; width: .75rem; height: .75rem; border-radius: 9999px; background: var(--gold); pointer-events: none; }
    .bk-hero-badge { display: inline-block; border: 1px solid var(--gold); border-radius: 9999px; color: #f3d27a; padding: .25rem .875rem; font-size: .75rem; font-weight: 700; }

    /* Status pills */
    .bk-pill { display: inline-flex; align-items: center; gap: .375rem; border-radius: 9999px; padding: .375rem .875rem; font-weight: 700; }
    .bk-pill::before { content: ''; width: .5rem; height: .5rem; border-radius: 9999px; background: currentColor; }
    .bk-pill-active { background: #dcfce7; color: #166534; }
    .bk-pill-inactive { background: #ffe4e6; color: #9f1239; }

    /* Cards */
    .bk-card { overflow: clip; border: 1px solid #efe3e5; border-radius: 1rem; background: #fff; box-shadow: 0 4px 16px rgba(59, 10, 18, .06); }
    .bk-card::before { content: ''; display: block; height: 4px; background: linear-gradient(90deg, var(--m-800), var(--gold)); }
    .bk-card-head { border-bottom: 1px solid #efe3e5; background: #fdf4f5; }

    .bk-tile { display: flex; flex: none; align-items: center; justify-content: center; width: 2.75rem; height: 2.75rem; border-radius: .75rem; background: var(--m-100); color: var(--m-700); }
    .bk-tile-gold { background: var(--gold-soft); color: var(--gold-dark); }
    .bk-code { display: inline-block; border-radius: .375rem; background: var(--m-100); color: var(--m-800); padding: .125rem .5rem; font-family: ui-monospace, monospace; font-size: .75rem; font-weight: 700; }
    .bk-bar { position: sticky; bottom: 0; z-index: 20; border-top: 1px solid var(--gold); background: rgba(255, 255, 255, .95); -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px); }

    /* Buttons */
    .bk-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.75rem; border: 1px solid transparent; border-radius: .75rem; padding: .625rem 1.25rem; font-size: .875rem; font-weight: 700; cursor: pointer; transition: filter .15s, background-color .15s; }
    .bk-btn:focus-visible { outline: 3px solid rgba(122, 20, 36, .45); outline-offset: 2px; }
    .bk-btn:disabled { cursor: default; opacity: .65; }
    .bk-btn-gold { background: linear-gradient(135deg, #f0c24a, var(--gold)); color: var(--m-900); box-shadow: 0 4px 10px rgba(169, 124, 15, .25); transition: transform .2s; }
    .bk-btn-gold:not(:disabled):hover { transform: translateY(-.25rem); }
    .bk-btn-outline { border-color: #7a1424; background: #fff; color: #7a1424; }
    .bk-btn-outline:hover { background: #fbe9ec; }
    .bk-btn-maroon { background: #7a1424; color: #fff; }
    .bk-btn-maroon:hover { background: #5a0f1b; }

    .bk-btn-ghost { border-color: var(--gold); background: #fff; color: var(--m-700); }
    .bk-btn-ghost:hover { background: var(--gold-soft); }

    /* Inputs */
    .bk-input { width: 100%; min-height: 2.75rem; border: 1px solid #e2e8f0; border-radius: .75rem; background-color: #f8fafc; padding: .5rem .75rem; }
    .bk-input:focus { border-color: var(--m-600); background-color: #fff; outline: none; box-shadow: 0 0 0 4px rgba(154, 27, 47, .12); }
    select.bk-input { -webkit-appearance: none; appearance: none; min-width: 8rem; border: 1.5px solid #e3c4ca; color: var(--m-700); padding-right: 2.5rem; font-weight: 700; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%237a1424' stroke-width='2'%3E%3Cpath d='M6 8l4 4 4-4'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right .75rem center; background-size: 1.1rem; }
    select.bk-input[data-tone="Present"] { border-color: #86efac; background-color: #f0fdf4; color: #166534; }
    select.bk-input[data-tone="Late"] { border-color: #d9a521; background-color: #fdf6e0; color: #7c5a0a; }
    select.bk-input[data-tone="Excused"] { border-color: #e3c4ca; background-color: var(--m-100); color: var(--m-800); }
    select.bk-input[data-tone="Absent"] { border-color: #fda4af; background-color: #fff1f2; color: #9f1239; }

    /* Table */
    .bk-table { width: 100%; min-width: 48rem; border-collapse: separate; border-spacing: 0; text-align: left; font-size: .875rem; }
    .bk-table thead th { position: sticky; top: 0; z-index: 10; border-bottom: 2px solid #d9a521; background: #fdf4f5; color: #5a0f1b; padding: .875rem .75rem; white-space: nowrap; }
    .bk-table tbody td { border-bottom: 1px solid #f3e8ea; padding: .625rem .75rem; }
    .bk-table tbody tr:hover td { background: var(--m-50); }

    #attendance-qr-canvas { max-width: 100%; height: auto !important; }
</style>

<div class="bk-page min-h-screen py-4 sm:py-8">
    <div class="mx-auto max-w-9xl space-y-5 px-4 sm:px-6 lg:px-8">
        <header class="bk-hero rounded-2xl p-5 text-white shadow-lg sm:p-8">
            <div class="bk-stripes" aria-hidden="true"></div>
            <div class="bk-dot right-10 top-8" aria-hidden="true"></div>
            <div class="bk-circle -right-12 -top-16 h-56 w-56" aria-hidden="true"></div>
            <div class="bk-circle -bottom-20 right-24 h-40 w-40" aria-hidden="true"></div>

            <div class="relative">
                <a href="{{ route('attendance.index') }}" class="text-sm font-semibold text-rose-100 hover:text-white">&larr; ត្រឡប់ទៅវត្តមាន</a>
                <div class="mt-4">
                    <span class="bk-hero-badge">{{ $session->classRoom->class_code }} · {{ $session->course->course_code }}</span>
                </div>
                <h1 class="font-display mt-3 text-2xl font-bold sm:text-4xl">{{ $session->classRoom->class_name }}</h1>
                <h2 class="font-display mt-1 text-lg font-semibold text-rose-100 sm:text-2xl">{{ $session->course->course_name }}</h2>
                <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                    <span class="bk-chip">{{ $session->semester->semester_name ?: 'ឆមាស ' . $session->semester->semester_number }}</span>
                    <span class="bk-chip">{{ $session->session_at->format('d/m/Y H:i') }}</span>
                    <span class="bk-chip">កំណត់យឺតក្រោយ {{ $session->late_after_minutes }} នាទី</span>
                    <span class="bk-pill {{ $session->status === 'closed' ? 'bk-pill-inactive' : 'bk-pill-active' }}">{{ $session->status === 'closed' ? 'បានបិទ' : 'កំពុងបើក' }}</span>
                </div>
            </div>
        </header>

        @if ($session->status === 'open')
            <section class="bk-card">
                <div class="bk-card-head flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <div class="flex items-center gap-3">
                        <span class="bk-tile bk-tile-gold"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2z"/></svg></span>
                        <div>
                        <h2 class="font-display text-xl font-bold text-[#3b0a12]">QR សម្រាប់ស្កេនវត្តមាន</h2>
                        <p class="mt-1 text-sm text-slate-600">QR ថ្មីរៀងរាល់ 30 វិនាទី · និស្សិតត្រូវចូលគណនីមុនស្កេន។</p>
                    </div>
                    </div>
                    <button id="show-attendance-qr" type="button" class="bk-btn bk-btn-gold w-full sm:w-auto">
                        បង្ហាញ QR លើអេក្រង់
                    </button>
                </div>
                <div id="attendance-qr-panel" class="hidden grid gap-5 p-4 sm:p-5 lg:grid-cols-[minmax(16rem,24rem)_1fr]">
                    <div class="flex min-w-0 flex-col items-center rounded-2xl border border-[#efe3e5] bg-[#fdf4f5] p-4">
                        <canvas id="attendance-qr-canvas" class="rounded-xl border-2 border-[#d9a521] bg-white p-2"></canvas>
                        <p id="attendance-qr-countdown" class="mt-3 text-center text-sm font-bold text-[#7a1424]"></p>
                    </div>
                    <div class="min-w-0 rounded-2xl border border-[#efe3e5] bg-[#fdf4f5] p-4">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="font-display font-bold text-[#3b0a12]">បានស្កេន</h3>
                            <p id="attendance-live-count" aria-live="polite" class="bk-badge">0/{{ $records->count() }}</p>
                        </div>
                        <ol id="attendance-live-list" class="mt-3 max-h-80 space-y-2 overflow-auto text-sm">
                            <li class="text-slate-500">រង់ចាំនិស្សិតស្កេន…</li>
                        </ol>
                    </div>
                </div>
                <p id="attendance-qr-error" role="alert" class="hidden px-5 py-3 text-sm font-semibold text-rose-700"></p>
            </section>
        @endif

        <section class="bk-card">
            <div class="bk-card-head flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="flex items-center gap-3">
                    <span class="bk-tile"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM22 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></span>
                    <div>
                    <h2 class="font-display text-xl font-bold text-[#3b0a12]">បញ្ជីនិស្សិត</h2>
                    <p class="mt-1 text-sm text-slate-600">សរុប {{ $records->count() }} នាក់ · កែស្ថានភាព រួចចុចរក្សាទុក។</p>
                </div>
                </div>
                <button type="button" id="mark-all-present" class="bk-btn bk-btn-ghost w-full sm:w-auto">
                    មកទាំងអស់
                </button>
            </div>

            @if ($records->isEmpty())
                <p class="p-8 text-center text-sm text-slate-500">មិនមាននិស្សិតសម្រាប់វគ្គនេះទេ។</p>
            @else
                <form id="attendance-records-form" method="POST" action="{{ route('attendance.sessions.records.update', $session) }}">
                    @csrf
                    @method('PUT')
                    <div class="max-h-[70vh] overflow-auto">
                        <table class="bk-table">
                            <thead>
                                <tr>
                                    <th class="text-center">ល.រ</th>
                                    <th>អត្តលេខ</th>
                                    <th>ឈ្មោះនិស្សិត</th>
                                    <th>ស្ថានភាព</th>
                                    <th>កំណត់ចំណាំ</th>
                                    <th>កែចុងក្រោយ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($records as $record)
                                    <tr>
                                        <td class="text-center text-slate-400">{{ $loop->iteration }}</td>
                                        <td class="whitespace-nowrap"><span class="bk-code">{{ $record->student?->student_code }}</span></td>
                                        <td class="whitespace-nowrap font-semibold text-[#3b0a12]">
                                            {{ $record->student?->s_name_kh ?: $record->student?->s_name_en }}
                                        </td>
                                        <td>
                                            <select name="attendance[{{ $record->student_id }}][status]" required class="bk-input"
                                                    aria-label="ស្ថានភាព {{ $record->student?->student_code }}">
                                                @foreach ($statuses as $status)
                                                    <option value="{{ $status }}" @selected(old('attendance.' . $record->student_id . '.status', $record->status) === $status)>
                                                        {{ ['Present' => 'មក', 'Late' => 'យឺត', 'Excused' => 'ច្បាប់', 'Absent' => 'អវត្តមាន'][$status] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input name="attendance[{{ $record->student_id }}][remarks]" type="text" maxlength="1000"
                                                   value="{{ old('attendance.' . $record->student_id . '.remarks', $record->remarks) }}"
                                                   class="bk-input min-w-40"
                                                   aria-label="កំណត់ចំណាំ {{ $record->student?->student_code }}">
                                        </td>
                                        <td class="whitespace-nowrap text-xs text-slate-500">
                                            {{ $record->markedBy?->username ?: '—' }}
                                            · {{ $record->marked_at?->format('d/m/Y H:i') ?: '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="bk-bar flex gap-3 p-4 sm:justify-end">
                        <a href="{{ route('attendance.index') }}" class="bk-btn bk-btn-outline flex-1 sm:flex-none">បោះបង់</a>
                        <button type="submit" class="bk-btn bk-btn-gold flex-1 sm:flex-none">
                            រក្សាទុកវត្តមាន
                        </button>
                    </div>
                </form>
            @endif

            @if ($session->status !== 'closed')
                <form id="attendance-close-form" method="POST" action="{{ route('attendance.sessions.close', $session) }}"
                      class="flex border-t border-[#efe3e5] p-4 sm:justify-end">
                    @csrf
                    <button type="submit" class="bk-btn bk-btn-maroon w-full sm:w-auto">
                        បិទវត្តមាន
                    </button>
                </form>
            @else
                <div class="border-t border-[#efe3e5] p-4 text-right text-sm">
                    <span class="bk-pill bk-pill-inactive">វគ្គវត្តមានបានបិទហើយ។</span>
                </div>
            @endif
        </section>
    </div>
</div>

<script>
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

        const ask = async (title, text) => {
            const Swal = await swalReady;
            if (!Swal) return window.confirm(`${title}\n${text}`);

            const result = await Swal.fire({
                icon: 'warning',
                title,
                text,
                showCancelButton: true,
                confirmButtonText: 'យល់ព្រម',
                cancelButtonText: 'បោះបង់',
                confirmButtonColor: '#7a1424',
                reverseButtons: true,
            });
            return result.isConfirmed;
        };

        /* Attendance list */
        const selects = document.querySelectorAll('select[name$="[status]"]');
        const paint = () => selects.forEach((select) => { select.dataset.tone = select.value; });
        // After a validation error the form holds old() input that is not saved yet.
        let dirty = @json($errors->any());

        paint();
        const recordsForm = document.getElementById('attendance-records-form');
        recordsForm?.addEventListener('input', () => { dirty = true; });
        recordsForm?.addEventListener('change', () => { dirty = true; paint(); });

        document.getElementById('mark-all-present')?.addEventListener('click', async () => {
            const changing = Array.from(selects).some((select) => select.value !== 'Present');
            if (!changing) return;
            if (!await ask('កំណត់ថាមកទាំងអស់?', 'ស្ថានភាពនិស្សិតទាំងអស់នឹងប្ដូរទៅជា «មក»។')) return;

            selects.forEach((select) => {
                select.value = 'Present';
            });
            dirty = true;
            paint();
        });

        /* Close session */
        const closeForm = document.getElementById('attendance-close-form');
        let asking = false;

        closeForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (asking) return;
            asking = true;

            const warning = dirty ? ' ការកែប្រែដែលមិនទាន់រក្សាទុកនឹងបាត់បង់។' : '';
            if (await ask('បិទវត្តមាន?', 'តើអ្នកប្រាកដថាចង់បិទវត្តមាននេះមែនទេ?' + warning)) {
                closeForm.submit();
                return;
            }
            asking = false;
        });

        /* Flash messages */
        const success = @json(session('success'));
        const failure = @json(session('error'));
        const invalid = @json($errors->first());

        (async () => {
            if (success) await notify('success', 'ជោគជ័យ', success);
            if (failure) await notify('error', 'មានបញ្ហា', failure);
            if (invalid) await notify('error', 'ទិន្នន័យមិនត្រឹមត្រូវ', invalid);
        })();
    })();

    (() => {
        const button = document.getElementById('show-attendance-qr');
        if (!button) return;

        const panel = document.getElementById('attendance-qr-panel');
        const canvas = document.getElementById('attendance-qr-canvas');
        const countdown = document.getElementById('attendance-qr-countdown');
        const error = document.getElementById('attendance-qr-error');
        const count = document.getElementById('attendance-live-count');
        const list = document.getElementById('attendance-live-list');
        const qrEndpoint = @json(route('attendance.sessions.qr', $session));
        const liveEndpoint = @json(route('attendance.sessions.live', $session));
        let expiresAt = 0;
        let running = false;
        let refreshTimer = null;

        const updateLive = async () => {
            const response = await fetch(liveEndpoint, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('មិនអាចផ្ទុកបញ្ជីអ្នកស្កេនបានទេ។');

            const data = await response.json();
            count.textContent = `${data.scanned_count}/${data.total_count}`;
            list.replaceChildren();

            if (!data.students.length) {
                const item = document.createElement('li');
                item.className = 'text-slate-500';
                item.textContent = 'រង់ចាំនិស្សិតស្កេន…';
                list.append(item);
                return;
            }

            data.students.forEach((student) => {
                const item = document.createElement('li');
                item.className = 'flex items-center justify-between gap-3 rounded-xl border border-[#efe3e5] bg-white px-3 py-2';
                const identity = document.createElement('span');
                identity.textContent = `${student.student_code ?? ''} · ${student.name ?? ''}`;
                const result = document.createElement('span');
                result.className = 'shrink-0 font-bold text-emerald-700';
                result.textContent = `${student.status_label} · ${student.scanned_at}`;
                item.append(identity, result);
                list.append(item);
            });
        };

        const refreshQr = async () => {
            try {
                error.classList.add('hidden');
                const response = await fetch(qrEndpoint, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('មិនអាចបង្កើត QR បានទេ។ សូមបើកវគ្គម្ដងទៀត។');

                const data = await response.json();
                if (!window.AttendanceQr?.QRCode) throw new Error('QR library មិនទាន់បានផ្ទុកទេ។');

                await window.AttendanceQr.QRCode.toCanvas(canvas, data.url, {
                    width: 360,
                    margin: 2,
                    errorCorrectionLevel: 'M',
                });
                expiresAt = Date.parse(data.expires_at);
                window.clearTimeout(refreshTimer);
                refreshTimer = window.setTimeout(refreshQr, 25000);
            } catch (exception) {
                error.textContent = exception.message;
                error.classList.remove('hidden');
                window.clearTimeout(refreshTimer);
                refreshTimer = window.setTimeout(refreshQr, 5000);
            }
        };

        button.addEventListener('click', async () => {
            panel.classList.remove('hidden');
            button.disabled = true;
            button.textContent = 'QR កំពុងបង្ហាញ';
            await refreshQr();
            if (running) return;
            running = true;

            window.setInterval(() => {
                const seconds = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                countdown.textContent = seconds > 0
                    ? `QR ផុតកំណត់ក្នុង ${seconds} វិនាទី`
                    : 'កំពុងបង្កើត QR ថ្មី…';
            }, 1000);

            await updateLive().catch(() => {});
            window.setInterval(() => updateLive().catch((exception) => {
                error.textContent = exception.message;
                error.classList.remove('hidden');
            }), 3000);
        });
    })();
</script>
@endsection