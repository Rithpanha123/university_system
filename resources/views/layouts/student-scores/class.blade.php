@extends('layouts.app')

@section('title', 'មុខវិជ្ជា · ' . $class->class_name)

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Noto+Serif+Khmer:wght@600;700&family=Playfair+Display:wght@600;700&display=swap');

    :root {
        --m-900:#3b0a12; --m-800:#5a0f1b; --m-700:#7a1424; --m-600:#9a1b2f; --m-100:#fbe9ec; --m-50:#fdf4f5;
        --gold:#d9a521; --gold-dark:#a97c0f; --gold-soft:#fdf6e0;
    }
    .bk-page { background:#faf6f6; }
    .font-display { font-family:'Playfair Display', Georgia, 'Noto Serif Khmer', serif; line-height:1.6; }

    /* Header */
    .bk-hero { position:relative; overflow:hidden; background:linear-gradient(120deg,var(--m-900),var(--m-800) 55%,var(--m-700)); }
    .bk-stripes { position:absolute; inset:0; pointer-events:none; background-image:repeating-linear-gradient(45deg,rgba(255,255,255,.045) 0 2px,transparent 2px 14px); }
    .bk-circle { position:absolute; border:2px dashed rgba(217,165,33,.4); border-radius:9999px; pointer-events:none; }
    .bk-dot { position:absolute; width:.75rem; height:.75rem; border-radius:9999px; background:var(--gold); pointer-events:none; }
    .bk-hero-badge { display:inline-block; border:1px solid var(--gold); border-radius:9999px; color:#f3d27a; padding:.25rem .875rem; font-size:.75rem; font-weight:700; }
    .bk-chip { border:1px solid rgba(255,255,255,.18); border-radius:9999px; background:rgba(255,255,255,.08); color:var(--m-100); padding:.375rem .875rem; }

    /* Cards */
    .bk-card { overflow:hidden; border:1px solid #efe3e5; border-radius:1rem; background:#fff; box-shadow:0 4px 16px rgba(59,10,18,.06); }
    .bk-card::before { content:""; display:block; height:4px; background:linear-gradient(90deg,var(--m-800),var(--gold)); }
    .bk-card-head { background:var(--m-50); border-bottom:1px solid #f3e8ea; }
    .bk-tile { display:flex; flex:none; align-items:center; justify-content:center; width:2.75rem; height:2.75rem; border-radius:.75rem; background:var(--gold-soft); color:var(--gold-dark); }
    .bk-code { display:inline-block; border-radius:.375rem; background:var(--m-100); color:var(--m-800); padding:.125rem .5rem; font-family:ui-monospace,monospace; font-size:.75rem; font-weight:700; }
    .bk-offering { transition:transform .2s, box-shadow .2s; }
    .bk-offering:hover { transform:translateY(-.25rem); box-shadow:0 10px 24px rgba(59,10,18,.12); }

    /* Semester tabs */
    .bk-tab { display:inline-flex; align-items:center; min-height:2.75rem; border:1px solid; border-radius:9999px; padding:.5rem 1.25rem; font-size:.875rem; font-weight:700; white-space:nowrap; }
    .bk-tab-active { border-color:var(--m-700); background:var(--m-700); color:#fff; }
    .bk-tab-idle { border-color:#efe3e5; background:#fff; color:var(--m-800); }
    .bk-tab-idle:hover { border-color:var(--gold); background:var(--gold-soft); }

    /* Buttons */
    .bk-btn { display:inline-flex; align-items:center; justify-content:center; min-height:2.75rem; border:1px solid transparent; border-radius:.75rem; padding:.625rem 1.25rem; font-size:.875rem; font-weight:700; }
    .bk-btn-ghost { border-color:var(--gold); background:#fff; color:var(--m-700); }
    .bk-btn-ghost:hover { background:var(--gold-soft); }
    .bk-btn-maroon { background:var(--m-700); color:#fff; }
    .bk-btn-maroon:hover { background:var(--m-800); color:#fff; }
    .bk-btn:focus-visible, .bk-tab:focus-visible { outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }

    /* Status pills */
    .bk-pill { display:inline-block; border:1px solid; border-radius:9999px; padding:.25rem .875rem; font-size:.75rem; font-weight:700; white-space:nowrap; }
    .bk-pill-submitted { border-color:#a7f3d0; background:#ecfdf5; color:#047857; }
    .bk-pill-draft { border-color:var(--gold); background:var(--gold-soft); color:#7c5a0a; }
    .bk-pill-none { border-color:#fecdd3; background:#fff1f2; color:#be123c; }
</style>

<div class="bk-page min-h-screen py-4 sm:py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
        <header class="bk-hero rounded-2xl p-5 text-white shadow-lg sm:p-8">
            <div class="bk-stripes" aria-hidden="true"></div>
            <div class="bk-dot right-10 top-8" aria-hidden="true"></div>
            <div class="bk-circle -right-12 -top-16 h-52 w-52" aria-hidden="true"></div>
            <div class="bk-circle -bottom-20 right-24 h-36 w-36" aria-hidden="true"></div>
            <div class="relative">
                <a href="{{ route('student-scores.index') }}" class="text-sm font-semibold text-rose-100 hover:text-white">&larr; ត្រឡប់ទៅបញ្ជីថ្នាក់</a>
                <div class="mt-4"><span class="bk-hero-badge">{{ $class->class_code }}</span></div>
                <h1 class="font-display mt-3 text-3xl font-bold sm:text-4xl">{{ $class->class_name }}</h1>
                <div class="mt-4 flex flex-wrap gap-2 text-sm">
                    <span class="bk-chip">{{ $class->major?->faculty?->faculty_name_kh ?: $class->major?->faculty?->faculty_name_en ?: '—' }}</span>
                    <span class="bk-chip">{{ $class->major?->major_name_kh ?: $class->major?->major_name_en ?: '—' }}</span>
                    <span class="bk-chip">ឆ្នាំទី {{ $class->year_level ?: '—' }}</span>
                    @php
                        // The semester being viewed, which can differ from the class's own semester
                        $viewedSemester = $semesterOptions->firstWhere('semester_id', $semesterId) ?? $class->semester;
                    @endphp
                    <span class="bk-chip">{{ $viewedSemester?->semester_name ?: ($viewedSemester?->semester_number ? 'ឆមាស ' . $viewedSemester->semester_number : '—') }}</span>
                    <span class="bk-chip">{{ $class->studyShift?->shift_name ?: 'មិនទាន់កំណត់វេន' }}</span>
                </div>
            </div>
        </header>

        @if ($semesterOptions->count() > 1)
            <nav aria-label="ជ្រើសរើសឆមាស" class="flex gap-2 overflow-x-auto p-1">
                @foreach ($semesterOptions as $semester)
                    <a href="{{ route('student-scores.classes.show', ['class' => $class->class_id, 'semester_id' => $semester->semester_id]) }}"
                       @class([
                           'bk-tab',
                           'bk-tab-active' => (int) $semester->semester_id === $semesterId,
                           'bk-tab-idle' => (int) $semester->semester_id !== $semesterId,
                       ])>
                        {{ $semester->semester_name ?: 'ឆមាស ' . $semester->semester_number }}
                    </a>
                @endforeach
            </nav>
        @endif

        <section class="bk-card">
            <div class="bk-card-head flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="flex items-center gap-3">
                    <span class="bk-tile"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span>
                    <div>
                        <h2 class="font-display text-xl font-bold text-[#3b0a12]">វឌ្ឍនភាពបញ្ជូនពិន្ទុ</h2>
                        <p class="mt-1 text-sm text-slate-600">បានបញ្ជូនពេញលេញ {{ $submittedOfferings }}/{{ $offerings->count() }} មុខវិជ្ជា</p>
                    </div>
                </div>
                <a href="{{ route('student-scores.classes.summary', ['class' => $class->class_id, 'semester_id' => $semesterId]) }}"
                   class="bk-btn bk-btn-ghost w-full sm:w-auto">
                    លទ្ធផលសរុបថ្នាក់
                </a>
            </div>
            @php
                $progress = $offerings->isEmpty() ? 0 : round($submittedOfferings / $offerings->count() * 100);
            @endphp
            <div class="flex items-center gap-3 p-4 sm:px-5">
                <div class="h-3 flex-1 overflow-hidden rounded-full bg-[#fbe9ec]" role="progressbar"
                     aria-label="វឌ្ឍនភាពបញ្ជូនពិន្ទុ" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full bg-gradient-to-r from-[#7a1424] to-[#d9a521]" style="width: {{ $progress }}%"></div>
                </div>
                <span class="font-display text-lg font-bold text-[#7a1424]">{{ $progress }}%</span>
            </div>
        </section>

        <section aria-label="មុខវិជ្ជាក្នុងថ្នាក់" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($offerings as $offering)
                @php
                    $status = [
                        'submitted' => ['បានបញ្ជូន', 'bk-pill-submitted'],
                        'draft' => ['ព្រាង', 'bk-pill-draft'],
                        'not_started' => ['មិនទាន់ដាក់', 'bk-pill-none'],
                    ][$offering->score_status];
                    $scoreProgress = $offering->enrolled_count > 0
                        ? round($offering->submitted_count / $offering->enrolled_count * 100)
                        : 0;
                @endphp
                <article class="bk-card bk-offering flex min-w-0 flex-col">
                    <div class="bk-card-head flex items-start justify-between gap-3 p-4 sm:px-5">
                        <div class="min-w-0">
                            <span class="bk-code">{{ $offering->course->course_code }}</span>
                            <h3 class="font-display mt-2 text-lg font-bold text-[#3b0a12]">{{ $offering->course->course_name }}</h3>
                            <p class="mt-1 text-xs text-slate-500">{{ $offering->semester->semester_name ?: 'ឆមាស ' . $offering->semester->semester_number }}</p>
                        </div>
                        <span class="bk-pill shrink-0 {{ $status[1] }}">{{ $status[0] }}</span>
                    </div>

                    <div class="flex flex-1 flex-col p-4 sm:p-5">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-xl border border-[#d9a521]/40 bg-[#fdf6e0] p-3">
                                <p class="text-xs text-[#7c5a0a]">បានបញ្ចូលពិន្ទុ</p>
                                <p class="font-display mt-1 text-lg font-bold text-[#3b0a12]">{{ $offering->scored_count }}/{{ $offering->enrolled_count }}</p>
                            </div>
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs text-emerald-700">បានបញ្ជូន</p>
                                <p class="font-display mt-1 text-lg font-bold text-emerald-800">{{ $offering->submitted_count }}/{{ $offering->enrolled_count }}</p>
                            </div>
                        </div>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-[#f3e8ea]">
                            <div class="h-full rounded-full bg-[#1f8a70]" style="width: {{ $scoreProgress }}%"></div>
                        </div>

                        <div class="mt-auto pt-5">
                            <a href="{{ route('student-scores.classes.courses.show', [
                                'class' => $class->class_id,
                                'course' => $offering->course_id,
                                'semester_id' => $offering->semester_id,
                            ]) }}"
                               class="bk-btn bk-btn-maroon w-full">
                                បើកមុខវិជ្ជា →
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-[#e3c4ca] bg-white p-8 text-center text-sm text-slate-500 sm:col-span-2 xl:col-span-3">
                    មិនមានមុខវិជ្ជាដែលបានចុះឈ្មោះក្នុងឆមាសនេះទេ។
                </p>
            @endforelse
        </section>
    </div>
</div>

<script>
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