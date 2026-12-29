@extends('layouts.app')

@section('title', 'ដាក់ពិន្ទុ · ' . $course->course_name)

@section('content')
@php
    $defaultMaxima = ['attendance_weight' => 15, 'assignment_weight' => 20, 'midterm_weight' => 20, 'final_weight' => 45];
@endphp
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

    /* Cards (clip, not hidden, so the sticky action bar works) */
    .bk-card { overflow:clip; border:1px solid #efe3e5; border-radius:1rem; background:#fff; box-shadow:0 4px 16px rgba(59,10,18,.06); }
    .bk-card::before { content:""; display:block; height:4px; background:linear-gradient(90deg,var(--m-800),var(--gold)); }
    .bk-card-head { background:var(--m-50); border-bottom:1px solid #f3e8ea; }
    .bk-tile { display:flex; flex:none; align-items:center; justify-content:center; width:2.75rem; height:2.75rem; border-radius:.75rem; background:var(--gold-soft); color:var(--gold-dark); }
    .bk-code { display:inline-block; border-radius:.375rem; background:var(--m-100); color:var(--m-800); padding:.125rem .5rem; font-family:ui-monospace,monospace; font-size:.75rem; font-weight:700; white-space:nowrap; }

    /* Course tabs */
    .bk-tab { display:block; min-width:max-content; border:1px solid; border-radius:.75rem; padding:.625rem 1rem; font-size:.875rem; font-weight:700; }
    .bk-tab-active { border-color:var(--m-700); background:var(--m-700); color:#fff; }
    .bk-tab-idle { border-color:#efe3e5; background:#fff; color:var(--m-800); }
    .bk-tab-idle:hover { border-color:var(--gold); background:var(--gold-soft); }

    /* Buttons */
    .bk-btn { display:inline-flex; align-items:center; justify-content:center; min-height:2.75rem; border:1px solid transparent; border-radius:.75rem; padding:.625rem 1.25rem; font-size:.875rem; font-weight:700; cursor:pointer; }
    .bk-btn-gold { background:linear-gradient(135deg,#f0c24a,var(--gold)); color:var(--m-900); box-shadow:0 4px 10px rgba(169,124,15,.25); transition:transform .2s; }
    .bk-btn-gold:hover { transform:translateY(-.25rem); }
    .bk-btn-outline { border-color:var(--m-700); background:#fff; color:var(--m-700); }
    .bk-btn-outline:hover { background:var(--m-100); }
    .bk-btn-maroon { background:var(--m-700); color:#fff; }
    .bk-btn-maroon:hover { background:var(--m-800); }
    .bk-btn-ghost { border-color:var(--gold); color:#f3d27a; }
    .bk-btn-ghost:hover { background:rgba(255,255,255,.1); color:#f3d27a; }
    .bk-btn:focus-visible, .bk-tab:focus-visible, .bk-reopen:focus-visible { outline:3px solid rgba(217,165,33,.8); outline-offset:2px; }
    .bk-reopen { margin-top:.375rem; border:1px solid var(--gold); border-radius:.5rem; background:var(--gold-soft); color:var(--m-800); padding:.25rem .625rem; font-size:.75rem; font-weight:700; white-space:nowrap; cursor:pointer; }

    /* Inputs */
    .entry-input { width:100%; min-width:5.25rem; border:1px solid #e2e8f0; border-radius:.75rem; background:#f8fafc; padding:.55rem .65rem; font-size:.875rem; font-weight:400; }
    .entry-input:focus { border-color:var(--m-600); background:#fff; outline:none; box-shadow:0 0 0 4px rgba(154,27,47,.12); }
    .entry-input:invalid { border-color:#e11d48; background:#fff1f2; }

    /* Table: header on top, name column on the left */
    .score-table { width:100%; min-width:78rem; border-collapse:separate; border-spacing:0; text-align:left; font-size:.875rem; }
    .score-table th, .score-table td { border-bottom:1px solid #f3e8ea; }
    .score-table thead th { position:sticky; top:0; z-index:20; border-bottom:2px solid var(--gold); background:var(--m-50); color:var(--m-800); vertical-align:bottom; }
    .score-table .student-sticky { position:sticky; left:0; z-index:10; min-width:11rem; border-right:1px solid #efe3e5; background:#fff; }
    .score-table thead .student-sticky { z-index:30; background:var(--m-50); }
    .score-table tbody tr:hover td { background:var(--m-50); }
    @media (max-width:640px) { .score-table .student-sticky { min-width:9rem; } }

    /* Status pills */
    .bk-pill { display:inline-block; border:1px solid; border-radius:9999px; padding:.25rem .75rem; font-size:.75rem; font-weight:700; white-space:nowrap; }
    .bk-pill-submitted { border-color:#a7f3d0; background:#ecfdf5; color:#047857; }
    .bk-pill-draft { border-color:var(--gold); background:var(--gold-soft); color:#7c5a0a; }
    .bk-pill-none { border-color:#fecdd3; background:#fff1f2; color:#be123c; }

    /* Sticky action bar */
    .bk-bar { position:sticky; bottom:0; z-index:40; border-top:1px solid var(--gold); background:rgba(255,255,255,.95); -webkit-backdrop-filter:blur(8px); backdrop-filter:blur(8px); }
</style>

<div class="bk-page min-h-screen py-4 sm:py-8">
    <div class="mx-auto max-w-[96rem] space-y-5 px-3 sm:px-6 lg:px-8">
        <header class="bk-hero rounded-2xl p-5 text-white shadow-lg sm:p-7">
            <div class="bk-stripes" aria-hidden="true"></div>
            <div class="bk-dot right-10 bottom-8" aria-hidden="true"></div>
            <div class="bk-circle -right-12 -top-16 h-52 w-52" aria-hidden="true"></div>
            <div class="bk-circle -bottom-20 right-24 h-36 w-36" aria-hidden="true"></div>
            <div class="relative">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('student-scores.classes.show', ['class' => $class->class_id, 'semester_id' => $semesterId]) }}"
                       class="text-sm font-bold text-rose-100 hover:text-white">&larr; ត្រឡប់ទៅមុខវិជ្ជា</a>
                    <a href="{{ route('student-scores.classes.summary', ['class' => $class->class_id, 'semester_id' => $semesterId]) }}"
                       class="bk-btn bk-btn-ghost">
                        លទ្ធផលសរុបថ្នាក់
                    </a>
                </div>
                <div class="mt-4"><span class="bk-hero-badge">{{ $class->class_code }} · {{ $course->course_code }}</span></div>
                <h1 class="font-display mt-3 text-2xl font-bold sm:text-4xl">{{ $class->class_name }}</h1>
                <h2 class="font-display mt-1 text-lg font-semibold text-rose-100 sm:text-2xl">{{ $course->course_name }}</h2>
                <div class="mt-4 flex flex-wrap gap-2 text-sm">
                    <span class="bk-chip">{{ $class->major?->major_name_kh ?: $class->major?->major_name_en ?: '—' }}</span>
                    <span class="bk-chip">ឆ្នាំទី {{ $class->year_level ?: '—' }}</span>
                    <span class="bk-chip">{{ $offering->semester->semester_name ?: 'ឆមាស ' . $offering->semester->semester_number }}</span>
                    <span class="bk-chip">{{ $class->studyShift?->shift_name ?: 'មិនទាន់កំណត់វេន' }}</span>
                </div>
            </div>
        </header>

        <nav aria-label="ប្តូរមុខវិជ្ជា" class="flex gap-2 overflow-x-auto p-1">
            @foreach ($offerings as $item)
                <a href="{{ route('student-scores.classes.courses.show', [
                    'class' => $class->class_id,
                    'course' => $item->course_id,
                    'semester_id' => $item->semester_id,
                ]) }}"
                   @class([
                       'bk-tab',
                       'bk-tab-active' => (int) $item->course_id === (int) $course->course_id,
                       'bk-tab-idle' => (int) $item->course_id !== (int) $course->course_id,
                   ])>
                    <span class="block font-mono text-xs opacity-80">{{ $item->course->course_code }}</span>
                    <span>{{ $item->course->course_name }}</span>
                </a>
            @endforeach
        </nav>

        @if ($isAdmin)
            <section class="bk-card">
                <div class="bk-card-head flex items-center gap-3 p-4 sm:px-5">
                    <span class="bk-tile"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h8M16 18h4M14 4v4M6 10v4M12 16v4"/></svg></span>
                    <div>
                        <h2 class="font-display text-lg font-bold text-[#3b0a12]">ពិន្ទុអតិបរមាតាមផ្នែក (Admin)</h2>
                        <p class="mt-1 text-sm text-slate-600">សរុបត្រូវស្មើ 100។ មិនអាចប្តូរបានទេ បើមានពិន្ទុបានបញ្ជូន រហូតដល់បើកឱ្យកែសិន។</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('student-scores.classes.weights.update', $class) }}" data-weight-form
                      class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-4 sm:p-5">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="course_id" value="{{ $course->course_id }}">
                    <input type="hidden" name="semester_id" value="{{ $semesterId }}">
                    @foreach ([
                        'attendance_weight' => 'វត្តមាន',
                        'assignment_weight' => 'កិច្ចការ',
                        'midterm_weight' => 'ពាក់កណ្ដាលឆមាស',
                        'final_weight' => 'បញ្ចប់ឆមាស',
                    ] as $field => $label)
                        <label class="flex flex-col justify-between gap-1 text-sm font-semibold text-[#3b0a12]">{{ $label }} (អតិបរមា)
                            <input name="{{ $field }}" type="number" min="0" max="100" step="0.01" required
                                   value="{{ old($field, $setting->{$field} ?? $defaultMaxima[$field]) }}" class="entry-input">
                        </label>
                    @endforeach
                    <div class="col-span-2 sm:col-span-4">
                        <button class="bk-btn bk-btn-gold w-full sm:w-auto">រក្សាទុកពិន្ទុអតិបរមា</button>
                    </div>
                </form>
            </section>
        @endif

        <section class="bk-card">
            <div class="bk-card-head p-4 sm:px-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="font-display text-xl font-bold text-[#3b0a12]">បញ្ជីពិន្ទុនិស្សិត</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            សរុបគឺបូកពិន្ទុទាំង 4 ផ្នែកដោយផ្ទាល់ (មិនគុណភាគរយ)។ វត្តមាន {{ $setting->attendance_weight }} · កិច្ចការ {{ $setting->assignment_weight }} ·
                            ពាក់កណ្ដាលឆមាស {{ $setting->midterm_weight }} · បញ្ចប់ឆមាស {{ $setting->final_weight }} ពិន្ទុ
                        </p>
                        <p class="mt-1 text-xs text-slate-500">Attendance គណនាស្វ័យប្រវត្តិ៖ មក ១ ពិន្ទុ, យឺត/ច្បាប់ ០.៥ ពិន្ទុ, អវត្តមាន ០ ពិន្ទុ។</p>
                    </div>
                    <input id="student-search" type="search" placeholder="ស្វែងរកឈ្មោះ ឬអត្តលេខ" aria-label="ស្វែងរកនិស្សិត"
                           class="entry-input sm:!w-72">
                </div>
            </div>

            @if ($gradeStudents->isEmpty())
                <p class="p-8 text-center text-sm text-slate-500">មិនមាននិស្សិតបានចុះឈ្មោះក្នុងមុខវិជ្ជានេះទេ។</p>
            @else
                @php
                    $hasOpenScores = $gradeStudents->contains(fn ($student) => ! $scores->get($student->student_id)?->submitted_at);
                @endphp
                @if ($isAdmin)
                    @foreach ($gradeStudents as $student)
                        @php
                            $reopenScore = $scores->get($student->student_id);
                        @endphp
                        @if ($reopenScore?->submitted_at)
                            <form id="reopen-score-{{ $reopenScore->score_id }}" method="POST" action="{{ route('student-scores.reopen', $reopenScore) }}" class="hidden"
                                  data-reopen-form data-student="{{ $student->s_name_kh ?: $student->s_name_en }}">
                                @csrf
                            </form>
                        @endif
                    @endforeach
                @endif

                <form method="POST" action="{{ route('student-scores.classes.scores.save', $class) }}" data-score-form
                      data-attendance-max="{{ $setting->attendance_weight }}"
                      data-assignment-max="{{ $setting->assignment_weight }}"
                      data-midterm-max="{{ $setting->midterm_weight }}"
                      data-final-max="{{ $setting->final_weight }}">
                    @csrf
                    <input type="hidden" name="course_id" value="{{ $course->course_id }}">
                    <input type="hidden" name="semester_id" value="{{ $semesterId }}">
                    <div class="max-h-[70vh] overflow-auto">
                        <table class="score-table">
                            <thead>
                                <tr>
                                    <th class="w-12 px-3 py-3 text-center">ល.រ</th>
                                    <th class="w-28 px-3 py-3">អត្តលេខ</th>
                                    <th class="student-sticky px-3 py-3">ឈ្មោះនិស្សិត</th>
                                    @foreach ([
                                        'attendance_score' => 'Attendance',
                                        'assignment_score' => 'Assignment',
                                        'midterm_score' => 'Midterm',
                                        'final_score' => 'Final',
                                    ] as $field => $label)
                                        @php
                                            $maximumField = str_replace('_score', '_weight', $field);
                                            $maximum = $setting->{$maximumField};
                                        @endphp
                                        <th class="min-w-32 px-3 py-3">{{ $label }}<span class="block text-xs font-normal">0–{{ $maximum }}</span></th>
                                    @endforeach
                                    <th class="min-w-24 px-3 py-3">សរុប</th>
                                    <th class="min-w-20 px-3 py-3">និទ្ទេស</th>
                                    <th class="min-w-20 px-3 py-3">GPA</th>
                                    <th class="min-w-48 px-3 py-3">កំណត់ចំណាំ</th>
                                    <th class="min-w-28 px-3 py-3">ស្ថានភាព</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($gradeStudents as $student)
                                    @php
                                        $score = $scores->get($student->student_id);
                                        $isSubmitted = (bool) $score?->submitted_at;
                                        $components = ['attendance_score', 'assignment_score', 'midterm_score', 'final_score'];
                                        $attendanceScore = $isSubmitted
                                            ? (float) $score->attendance_score
                                            : (float) ($attendanceScores[$student->student_id] ?? 0);
                                        $complete = collect(array_slice($components, 1))
                                            ->every(fn ($field) => $score?->{$field} !== null);
                                        $total = (float) ($score?->total_score ?? 0);
                                    @endphp
                                    <tr data-score-row data-search="{{ mb_strtolower($student->student_code . ' ' . $student->s_name_kh . ' ' . $student->s_name_en) }}">
                                        <td class="px-3 py-3 text-center text-slate-400">{{ $loop->iteration }}</td>
                                        <td class="whitespace-nowrap px-3 py-3"><span class="bk-code">{{ $student->student_code }}</span></td>
                                        <td class="student-sticky px-3 py-3 font-semibold text-[#3b0a12]">{{ $student->s_name_kh ?: $student->s_name_en }}</td>
                                        @foreach ($components as $field)
                                            @php
                                                $maximum = $setting->{str_replace('_score', '_weight', $field)};
                                            @endphp
                                            <td class="px-3 py-2">
                                                @if ($isSubmitted)
                                                    <span class="tabular-nums">{{ number_format((float) $score->{$field}, 2) }}</span>
                                                @elseif ($field === 'attendance_score')
                                                    <input name="scores[{{ $student->student_id }}][{{ $field }}]" type="number"
                                                           min="0" max="{{ $maximum }}" step="0.01"
                                                           value="{{ number_format($attendanceScore, 2, '.', '') }}"
                                                           readonly
                                                           class="entry-input cursor-not-allowed bg-slate-100 text-slate-600"
                                                           data-score-field="{{ $field }}" aria-label="Attendance ស្វ័យប្រវត្តិ {{ $student->student_code }}">
                                                @else
                                                    <input name="scores[{{ $student->student_id }}][{{ $field }}]" type="number"
                                                           min="0" max="{{ $maximum }}" step="0.01" inputmode="decimal"
                                                           value="{{ old('scores.' . $student->student_id . '.' . $field, $score?->{$field}) }}"
                                                           class="entry-input" data-score-field="{{ $field }}" aria-label="{{ $student->student_code }} {{ $field }}">
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="px-3 py-3 font-bold tabular-nums text-[#7a1424]" data-total>{{ number_format($total, 2) }}</td>
                                        <td class="px-3 py-3 font-bold" data-grade>{{ $score?->grade ?: '—' }}</td>
                                        <td class="px-3 py-3 tabular-nums" data-gpa>{{ $score?->gpa_point === null ? '—' : number_format((float) $score->gpa_point, 2) }}</td>
                                        <td class="px-3 py-2">
                                            @if ($isSubmitted)
                                                {{ $score->remarks ?: '—' }}
                                            @else
                                                <input name="scores[{{ $student->student_id }}][remarks]" type="text" maxlength="1000"
                                                       value="{{ old('scores.' . $student->student_id . '.remarks', $score?->remarks) }}"
                                                       class="entry-input min-w-40" aria-label="កំណត់ចំណាំ {{ $student->student_code }}">
                                            @endif
                                        </td>
                                        <td class="px-3 py-3">
                                            @if ($isSubmitted)
                                                <span class="bk-pill bk-pill-submitted">បានបញ្ជូន</span>
                                                @if ($isAdmin)
                                                    <div><button type="submit" form="reopen-score-{{ $score->score_id }}" class="bk-reopen">បើកឱ្យកែ</button></div>
                                                @endif
                                            @elseif ($score)
                                                <span class="bk-pill bk-pill-draft">ព្រាង{{ $complete ? '' : ' · មិនទាន់គ្រប់' }}</span>
                                            @else
                                                <span class="bk-pill bk-pill-none">មិនទាន់ដាក់</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($hasOpenScores)
                        <div class="bk-bar flex flex-wrap gap-3 p-4 sm:justify-end">
                            <a href="{{ route('student-scores.classes.show', ['class' => $class->class_id, 'semester_id' => $semesterId]) }}"
                               class="bk-btn bk-btn-outline flex-1 sm:flex-none">បោះបង់</a>
                            <button type="submit" name="action" value="save" class="bk-btn bk-btn-gold flex-1 sm:flex-none">រក្សាទុកព្រាង</button>
                            <button type="submit" name="action" value="submit" data-submit-grades class="bk-btn bk-btn-maroon w-full sm:w-auto">បញ្ជូនពិន្ទុ</button>
                        </div>
                    @else
                        <p class="border-t border-[#f3e8ea] p-4 text-right text-sm font-semibold text-emerald-700">ពិន្ទុទាំងអស់បានបញ្ជូនរួចហើយ។</p>
                    @endif
                </form>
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

    let asking = false;
    const ask = async (title, text) => {
        if (asking) return false;
        asking = true;
        const Swal = await swalReady;
        let confirmed;
        if (Swal) {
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
            confirmed = result.isConfirmed;
        } else {
            confirmed = window.confirm(`${title}\n${text}`);
        }
        asking = false;
        return confirmed;
    };

    const success = @json(session('success'));
    const failure = @json(session('error'));
    const invalid = @json($errors->first());

    (async () => {
        if (success) await notify('success', 'ជោគជ័យ', success);
        if (failure) await notify('error', 'មានបញ្ហា', failure);
        if (invalid) await notify('error', 'ទិន្នន័យមិនត្រឹមត្រូវ', invalid);
    })();

    const form = document.querySelector('[data-score-form]');
    let dirty = false;

    // Saving the maximum points reloads the page, so confirm it first
    const weightForm = document.querySelector('[data-weight-form]');
    weightForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const warning = dirty ? ' ពិន្ទុដែលមិនទាន់រក្សាទុកនឹងបាត់បង់។' : '';
        if (!await ask('រក្សាទុកពិន្ទុអតិបរមា?', 'ការកំណត់នេះនឹងប្តូរពិន្ទុអតិបរមានៃមុខវិជ្ជានេះ។' + warning)) return;
        dirty = false;
        weightForm.submit();
    });

    document.querySelectorAll('[data-reopen-form]').forEach((reopenForm) => {
        reopenForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const warning = dirty ? ' ពិន្ទុដែលមិនទាន់រក្សាទុកនឹងបាត់បង់។' : '';
            if (!await ask('បើកឱ្យកែពិន្ទុ?', `និស្សិត៖ ${reopenForm.dataset.student}។${warning}`)) return;
            dirty = false;
            reopenForm.submit();
        });
    });

    if (!form) return;

    const maxima = {
        attendance_score: Number(form.dataset.attendanceMax),
        assignment_score: Number(form.dataset.assignmentMax),
        midterm_score: Number(form.dataset.midtermMax),
        final_score: Number(form.dataset.finalMax),
    };
    const fields = Object.keys(maxima);
    const gradeBands = [[90, 'A', 4], [85, 'B+', 3.5], [80, 'B', 3], [75, 'C+', 2.5], [70, 'C', 2], [65, 'D+', 1.5], [60, 'D', 1]];

    form.querySelectorAll('[data-score-row]').forEach((row) => {
        const inputs = row.querySelectorAll('[data-score-field]');
        if (!inputs.length) return;

        const update = () => {
            let complete = true;
            let total = 0;
            inputs.forEach((input) => {
                if (input.value === '') {
                    complete = false;
                    return;
                }
                total += Number(input.value);
            });
            total = Math.round(total * 100) / 100;
            const result = complete ? (gradeBands.find(([minimum]) => total >= minimum) || [0, 'F', 0]) : null;
            row.querySelector('[data-total]').textContent = total.toFixed(2);
            row.querySelector('[data-grade]').textContent = result ? result[1] : '—';
            row.querySelector('[data-gpa]').textContent = result ? Number(result[2]).toFixed(2) : '—';
        };

        inputs.forEach((input) => {
            input.addEventListener('input', () => {
                dirty = true;
                update();
            });
            input.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter') return;
                event.preventDefault();
                // Skip rows hidden by the search
                const column = Array.from(form.querySelectorAll(`[data-score-field="${input.dataset.scoreField}"]`))
                    .filter((item) => !item.closest('tr').hidden);
                column[column.indexOf(input) + 1]?.focus();
            });
        });
        row.querySelectorAll('input[name$="[remarks]"]').forEach((input) => input.addEventListener('input', () => { dirty = true; }));
        update();
    });

    const search = document.getElementById('student-search');
    const filterRows = () => {
        const term = search.value.normalize('NFC').toLowerCase().trim();
        form.querySelectorAll('[data-score-row]').forEach((row) => {
            row.hidden = !row.dataset.search.normalize('NFC').includes(term);
        });
    };
    search?.addEventListener('input', filterRows);

    // Show every row again, so a problem field is never hidden by the search
    const showAllRows = () => {
        if (!search?.value) return;
        search.value = '';
        filterRows();
    };
    form.addEventListener('invalid', showAllRows, true);

    let submitConfirmed = false;
    const submitButton = form.querySelector('[data-submit-grades]');
    submitButton?.addEventListener('click', async (event) => {
        if (submitConfirmed) return;
        event.preventDefault();

        const empty = Array.from(form.querySelectorAll('[data-score-field]')).find((input) => input.value === '');
        if (empty) {
            showAllRows();
            await notify('warning', 'ពិន្ទុមិនទាន់គ្រប់', 'សូមបំពេញពិន្ទុគ្រប់ផ្នែកសម្រាប់និស្សិតដែលមិនទាន់បញ្ជូន។');
            // Wait until the popup has closed and given focus back
            window.setTimeout(() => empty.focus(), 350);
            return;
        }
        if (!form.reportValidity()) return;
        if (!await ask('បញ្ជូនពិន្ទុ?', 'តើអ្នកចង់បញ្ជូនពិន្ទុទាំងអស់មែនទេ? បន្ទាប់ពីបញ្ជូន ត្រូវការ Admin បើកឱ្យកែឡើងវិញ។')) return;

        // requestSubmit keeps the button's action=submit value in the request
        submitConfirmed = true;
        form.requestSubmit(submitButton);
        submitConfirmed = false;
    });

    // After a validation error the typed values are not saved yet
    dirty = Boolean(invalid);
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', (event) => {
        if (!dirty) return;
        event.preventDefault();
        event.returnValue = '';
    });
})();
</script>
@endsection