@extends('layouts.app')

@section('title', 'ស្កេនវត្តមាន')

@section('content')
@include('layouts.student._ui')
<style>
    /* ---- scanner (QR library injects its own buttons / select / video) ---- */
    #attendance-scanner{
        overflow:hidden; margin:0 auto; max-width:32rem; padding:12px;
        border:2px dashed #d9a521 !important; border-radius:20px; background:#fffdf7; text-align:center;
    }
    #attendance-scanner video{ max-width:100%; border-radius:14px; }
    #attendance-scanner img{ border-radius:14px; }
    #attendance-scanner select{
        max-width:100%; margin:.35rem; border:1px solid #e3c4ca; border-radius:12px; background:#fff;
        padding:.55rem .8rem; font-size:.85rem; color:#5a0f1b;
    }
    #attendance-scanner select:focus{ border-color:#7a1424; outline:none; box-shadow:0 0 0 3px rgba(122,20,36,.18); }
    #attendance-scanner a{ color:#7a1424; font-weight:700; }
    #attendance-scanner button{
        display:inline-flex; align-items:center; justify-content:center; min-height:2.6rem; margin:.3rem;
        border:0; border-radius:.85rem; background:linear-gradient(135deg,#f7d582,#d9a521); color:#3b0a12;
        padding:.55rem 1.15rem; font-size:.85rem; font-weight:700; cursor:pointer;
        box-shadow:0 12px 22px -14px rgba(217,165,33,.95);
    }
    #attendance-scanner button:not(:disabled):hover{ filter:brightness(1.05); transform:translateY(-1px); }
    #attendance-scanner button:disabled{ cursor:default; opacity:.6; }
    #attendance-scanner button:focus-visible{ outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }

    /* ---- helper blocks ---- */
    .scan-step{
        display:flex; align-items:flex-start; gap:12px; padding:12px 14px; border:1px solid rgba(15,23,42,.07);
        border-radius:16px; background:#fff;
    }
    .scan-step-no{
        width:26px; height:26px; flex:none; border-radius:9px; display:flex; align-items:center; justify-content:center;
        font-size:.72rem; font-weight:800; background:#fdf6e0; color:#a97c0f;
    }
</style>

@php
    $totalScans = $records->count();
    $lateScans = $records->where('status', 'Late')->count();
    $presentScans = $totalScans - $lateScans;
    $studentName = $student->s_name_kh ?: $student->s_name_en;
@endphp

<div class="min-h-screen px-4 py-6 sm:px-6 lg:px-8">
    <div class="st-shell">
        <div class="st-grid">

            {{-- ============ HERO ============ --}}
            <section class="st-hero st-reveal">
                <div class="st-ring" aria-hidden="true"></div>
                <div class="relative z-10 grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                    <div class="min-w-0">
                        <span class="st-chip">
                            <span class="st-dot"></span>
                            វត្តមាន · Attendance
                        </span>
                        <h1 class="mt-4 text-[1.6rem] font-extrabold leading-tight tracking-tight sm:text-[2.05rem]">
                            ស្កេនវត្តមាន
                        </h1>
                        <p class="mt-2 max-w-xl text-sm leading-relaxed text-rose-100/85">
                            សួស្តី {{ $studentName }} — ដាក់កាមេរ៉ាទូរស័ព្ទទៅ QR របស់គ្រូ។ ត្រូវអនុញ្ញាត camera ដើម្បីស្កេន។
                        </p>
                    </div>

                    <div class="st-glass flex items-center gap-6">
                        <div>
                            <span class="st-cap">ស្កេនសរុប</span>
                            <b class="st-num text-2xl font-extrabold">{{ $totalScans }}</b>
                        </div>
                        <div class="h-10 w-px bg-white/20"></div>
                        <div>
                            <span class="st-cap">មក</span>
                            <b class="st-num text-2xl font-extrabold text-[#9ff0d0]">{{ $presentScans }}</b>
                        </div>
                        <div>
                            <span class="st-cap">យឺត</span>
                            <b class="st-num text-2xl font-extrabold text-[#f6d98a]">{{ $lateScans }}</b>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ============ KPI ============ --}}
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach ([
                    ['label' => 'ស្កេនសរុប', 'en' => 'Total scans', 'value' => $totalScans, 'icon' => 'fa-qrcode', 'accent' => '#7a1424', 'bg' => '#fbe9ec', 'meta' => 'កំណត់ត្រាវត្តមានរបស់អ្នក'],
                    ['label' => 'មកទាន់ពេល', 'en' => 'Present', 'value' => $presentScans, 'icon' => 'fa-circle-check', 'accent' => '#0f9d8f', 'bg' => '#e3f6f3', 'meta' => 'ស្កេនក្នុងពេលកំណត់'],
                    ['label' => 'មកយឺត', 'en' => 'Late', 'value' => $lateScans, 'icon' => 'fa-clock', 'accent' => '#d9a521', 'bg' => '#fdf6e0', 'meta' => 'ស្កេនក្រោយពេលកំណត់'],
                ] as $kpi)
                    <div class="st-kpi st-reveal" style="--accent: {{ $kpi['accent'] }}; transition-delay: {{ $loop->index * 60 }}ms">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-semibold text-slate-600">{{ $kpi['label'] }}</p>
                                <p class="truncate text-[10.5px] uppercase tracking-[.14em] text-slate-400">{{ $kpi['en'] }}</p>
                            </div>
                            <span class="st-kpi-icon" style="background: {{ $kpi['bg'] }}; color: {{ $kpi['accent'] }}">
                                <i class="fas {{ $kpi['icon'] }}"></i>
                            </span>
                        </div>
                        <p class="st-num st-kpi-value mt-4 text-slate-900">{{ number_format($kpi['value']) }}</p>
                        <div class="mt-3 flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full" style="background: {{ $kpi['accent'] }}"></span>
                            <span class="truncate text-[11.5px] text-slate-500">{{ $kpi['meta'] }}</span>
                        </div>
                    </div>
                @endforeach
            </section>

            {{-- ============ SCANNER ============ --}}
            <section class="st-card st-reveal">
                <div class="st-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="st-tile" style="background:#fdf6e0; color:#a97c0f"><i class="fas fa-qrcode"></i></span>
                        <div class="min-w-0">
                            <h2 class="st-title">កាមេរ៉ាស្កេន QR</h2>
                            <p class="st-sub">សូមប្រើ HTTPS ឬ localhost ដើម្បីអនុញ្ញាតការប្រើកាមេរ៉ា។</p>
                        </div>
                    </div>
                    <button id="start-attendance-camera" type="button" class="st-btn st-btn-gold w-full sm:w-auto">
                        <i class="fas fa-camera"></i> បើកកាមេរ៉ា
                    </button>
                </div>

                <div class="st-body space-y-4">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="scan-step">
                            <span class="scan-step-no">1</span>
                            <div class="min-w-0">
                                <p class="text-[13px] font-bold text-slate-900">ចុច «បើកកាមេរ៉ា»</p>
                                <p class="text-[11.5px] text-slate-500">អនុញ្ញាត camera ពេល browser សួរ</p>
                            </div>
                        </div>
                        <div class="scan-step">
                            <span class="scan-step-no">2</span>
                            <div class="min-w-0">
                                <p class="text-[13px] font-bold text-slate-900">ដាក់ QR របស់គ្រូក្នុងស៊ុម</p>
                                <p class="text-[11.5px] text-slate-500">ឱ្យ QR ទាំងមូលនៅកណ្ដាល និងមានពន្លឺគ្រប់គ្រាន់</p>
                            </div>
                        </div>
                        <div class="scan-step">
                            <span class="scan-step-no">3</span>
                            <div class="min-w-0">
                                <p class="text-[13px] font-bold text-slate-900">ប្រព័ន្ធចុះវត្តមានស្វ័យប្រវត្តិ</p>
                                <p class="text-[11.5px] text-slate-500">បង្ហាញ «មក» ឬ «យឺត» ភ្លាមៗ</p>
                            </div>
                        </div>
                    </div>

                    <div id="attendance-scanner" class="hidden"></div>
                    <div id="attendance-scan-result" role="status" aria-live="polite" class="hidden rounded-2xl p-4 text-sm"></div>
                </div>
            </section>

            {{-- ============ RECENT SCANS ============ --}}
            <section class="st-card st-reveal">
                <div class="st-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="st-tile" style="background:#e3f6f3; color:#0f9d8f"><i class="fas fa-clipboard-check"></i></span>
                        <div class="min-w-0">
                            <h2 class="st-title">វត្តមានដែលបានស្កេនថ្មីៗ</h2>
                            <p class="st-sub">Recent attendance scans · {{ number_format($totalScans) }} កំណត់ត្រា</p>
                        </div>
                    </div>
                </div>

                <div class="st-body">
                    @if ($records->isEmpty())
                        <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-[#efe3e5] bg-[#fbfcfe] px-6 py-12 text-center">
                            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#fdf6e0] text-[#a97c0f] text-xl">
                                <i class="fas fa-qrcode"></i>
                            </span>
                            <p class="text-sm font-semibold text-slate-600">មិនទាន់មានវត្តមានបានស្កេនទេ។</p>
                            <p class="max-w-sm text-[12px] text-slate-400">
                                ចុច «បើកកាមេរ៉ា» ខាងលើ រួចស្កេន QR របស់គ្រូ ដើម្បីចុះវត្តមានថ្ងៃនេះ។
                            </p>
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach ($records as $record)
                                @php $late = $record->status === 'Late'; @endphp
                                <article class="st-row flex-col items-stretch sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="st-tile" style="background:{{ $late ? '#fdf6e0' : '#fbe9ec' }}; color:{{ $late ? '#a97c0f' : '#7a1424' }}">
                                            <i class="fas fa-chalkboard"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <h3 class="truncate text-sm font-bold text-slate-900">
                                                {{ $record->session->classRoom?->class_name ?: '—' }}
                                            </h3>
                                            <p class="truncate text-xs text-slate-500">
                                                {{ $record->session->course?->course_name ?: '—' }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between gap-3 sm:flex-col sm:items-end sm:gap-1">
                                        <span class="st-pill {{ $late ? 'st-pill-warn' : 'st-pill-ok' }}">
                                            <i class="fas {{ $late ? 'fa-clock' : 'fa-circle-check' }}"></i>
                                            {{ $late ? 'យឺត' : 'មក' }}
                                        </span>
                                        <span class="st-num text-[11px] text-slate-500">
                                            {{ $record->scanned_at?->format('d/m/Y H:i:s') }}
                                        </span>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </div>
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

    const success = @json(session('success'));
    const failure = @json(session('error'));
    const invalid = @json($errors->first());

    const flashed = (async () => {
        if (success) await notify('success', 'ជោគជ័យ', success);
        if (failure) await notify('error', 'មានបញ្ហា', failure);
        if (invalid) await notify('error', 'ទិន្នន័យមិនត្រឹមត្រូវ', invalid);
    })();

    const startButton = document.getElementById('start-attendance-camera');
    const scannerElement = document.getElementById('attendance-scanner');
    const result = document.getElementById('attendance-scan-result');
    if (!startButton || !scannerElement || !result) return;

    let scanner = null;
    let handlingScan = false;
    const scanEndpointTemplate = @json(route('attendance.sessions.scan', ['session' => '__SESSION__']));
    const csrfToken = @json(csrf_token());
    const statusLabels = { Present: 'មក', Late: 'យឺត' };

    const deviceKey = () => {
        const keyName = 'university-attendance-device-key';
        let key = localStorage.getItem(keyName);
        if (!key) {
            const bytes = new Uint8Array(32);
            crypto.getRandomValues(bytes);
            key = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
            localStorage.setItem(keyName, key);
        }
        return key;
    };

    const showResult = (message, success) => {
        result.textContent = message;
        result.className = `mt-4 rounded-xl p-4 text-sm ${success
            ? 'border border-emerald-200 bg-emerald-50 text-emerald-800'
            : 'border border-rose-200 bg-rose-50 text-rose-800'}`;
        result.classList.remove('hidden');
    };

    const showScanHint = () => {
        const message = 'កំពុងស្វែងរក QR… សូមដាក់ QR ទាំងមូលនៅកណ្ដាលកាមេរ៉ា ក្នុងកន្លែងមានពន្លឺគ្រប់គ្រាន់។';
        if (result.textContent === message) return;
        result.textContent = message;
        result.className = 'mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900';
        result.classList.remove('hidden');
    };

    const onScanSuccess = async (decodedText) => {
        if (handlingScan) return;
        handlingScan = true;

        try {
            const qrUrl = new URL(decodedText);
            if (qrUrl.origin !== window.location.origin) {
                throw new Error('QR នេះមិនមែនមកពីប្រព័ន្ធសាកលវិទ្យាល័យទេ។');
            }

            const match = qrUrl.pathname.match(/\/attendance\/scan\/validate\/(\d+)$/);
            if (!match) throw new Error('QR មិនត្រឹមត្រូវទេ។ សូមស្កេន QR របស់វគ្គវត្តមាន។');

            const endpoint = scanEndpointTemplate.replace('__SESSION__', match[1]);
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ qr_url: qrUrl.href, device_key: deviceKey() }),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'មិនអាចចុះវត្តមានបានទេ។');

            const message = `${data.message} ${data.student_name} · ${data.status_label} · ម៉ោង ${data.scanned_at}`;
            showResult(message, true);
            startButton.textContent = 'ស្កេនរួចហើយ';
            startButton.disabled = true;
            // The attendance is already saved, so a camera shutdown problem must not show as a failed scan.
            if (scanner) await scanner.clear().catch(() => {});
            scannerElement.classList.add('hidden');
            await notify('success', 'ចុះវត្តមានបានជោគជ័យ', message);
        } catch (exception) {
            const message = exception.message || 'QR នេះផុតកំណត់ ឬមិនត្រឹមត្រូវ។ សូមស្កេន QR ថ្មី។';
            showResult(message, false);
            await notify('error', 'ស្កេនមិនបានសម្រេច', message);
            // Short pause so the same QR still in view does not reopen the popup at once.
            window.setTimeout(() => { handlingScan = false; }, 2000);
        }
    };

    startButton.addEventListener('click', async () => {
        await flashed;
        const Scanner = window.AttendanceQr?.Html5QrcodeScanner;
        if (!Scanner) {
            const message = 'មិនអាចផ្ទុកប្រព័ន្ធកាមេរ៉ាស្កេនបានទេ។ សូម refresh ទំព័រ។';
            showResult(message, false);
            notify('error', 'មានបញ្ហា', message);
            return;
        }

        scannerElement.classList.remove('hidden');
        startButton.disabled = true;
        showScanHint();
        try {
            scanner = new Scanner('attendance-scanner', {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                formatsToSupport: [window.AttendanceQr.Html5QrcodeSupportedFormats.QR_CODE],
                rememberLastUsedCamera: true,
                showTorchButtonIfSupported: true,
            });
            await scanner.render(onScanSuccess, showScanHint);
        } catch (exception) {
            const message = exception.message || 'មិនអាចបើកកាមេរ៉ាបានទេ។ សូមអនុញ្ញាត camera permission។';
            startButton.disabled = false;
            showResult(message, false);
            notify('error', 'មានបញ្ហា', message);
        }
    });
})();
</script>
@endsection