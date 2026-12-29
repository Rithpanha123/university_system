@extends('layouts.app')

@section('title', 'លទ្ធផលសរុប · ' . $class->class_name)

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

    /* Card */
    .bk-card { overflow:hidden; border:1px solid #efe3e5; border-radius:1rem; background:#fff; box-shadow:0 4px 16px rgba(59,10,18,.06); }
    .bk-card::before { content:""; display:block; height:4px; background:linear-gradient(90deg,var(--m-800),var(--gold)); }
    .bk-card-head { display:flex; align-items:center; gap:.875rem; background:var(--m-50); border-bottom:1px solid #f3e8ea; }
    .bk-tile { display:flex; flex:none; align-items:center; justify-content:center; width:2.75rem; height:2.75rem; border-radius:.75rem; background:var(--gold-soft); color:var(--gold-dark); }
    .bk-code { display:inline-block; border-radius:.375rem; background:var(--m-100); color:var(--m-800); padding:.125rem .5rem; font-family:ui-monospace,monospace; font-size:.75rem; font-weight:700; white-space:nowrap; }
    .bk-badge { display:inline-block; min-width:2.25rem; border:1px solid var(--gold); border-radius:9999px; background:var(--gold-soft); color:var(--m-900); padding:.125rem .625rem; text-align:center; font-weight:700; white-space:nowrap; }

    /* Table: the header stays on top and the name column stays on the left */
    .bk-scroll { max-height:70vh; overflow:auto; }
    .bk-table { width:100%; min-width:72rem; border-collapse:separate; border-spacing:0; text-align:left; font-size:.875rem; }
    .bk-table th, .bk-table td { border-bottom:1px solid #f3e8ea; padding:.75rem; }
    .bk-table thead th { position:sticky; top:0; z-index:10; border-bottom:2px solid var(--gold); background:var(--m-50); color:var(--m-800); vertical-align:bottom; }
    .bk-table .bk-name { position:sticky; left:0; z-index:5; min-width:11rem; border-right:1px solid #efe3e5; background:#fff; }
    .bk-table thead .bk-name { z-index:20; background:var(--m-50); }
    .bk-table tbody tr:hover td { background:var(--m-50); }
</style>

<div class="bk-page min-h-screen py-4 sm:py-8">
    <div class="mx-auto max-w-[96rem] space-y-5 px-3 sm:px-6 lg:px-8">
        <header class="bk-hero rounded-2xl p-5 text-white shadow-lg sm:p-8">
            <div class="bk-stripes" aria-hidden="true"></div>
            <div class="bk-dot right-10 top-8" aria-hidden="true"></div>
            <div class="bk-circle -right-12 -top-16 h-52 w-52" aria-hidden="true"></div>
            <div class="bk-circle -bottom-20 right-24 h-36 w-36" aria-hidden="true"></div>
            <div class="relative">
                <a href="{{ route('student-scores.classes.show', ['class' => $class->class_id, 'semester_id' => $semesterId]) }}"
                   class="text-sm font-semibold text-rose-100 hover:text-white">&larr; ត្រឡប់ទៅមុខវិជ្ជា</a>
                <div class="mt-4"><span class="bk-hero-badge">{{ $class->class_code }}</span></div>
                <h1 class="font-display mt-3 text-2xl font-bold sm:text-4xl">លទ្ធផលសរុប · {{ $class->class_name }}</h1>
                <p class="mt-2 text-sm text-rose-100/90">{{ $class->semester?->semester_name ?: 'ឆមាស ' . $semesterId }} · {{ $offerings->count() }} មុខវិជ្ជា</p>
            </div>
        </header>

        <section class="bk-card">
            <div class="bk-card-head p-4 sm:px-5">
                <span class="bk-tile"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 21h8M12 17v4M7 4h10v6a5 5 0 01-10 0V4zM17 6h3v2a3 3 0 01-3 3M7 6H4v2a3 3 0 003 3"/></svg></span>
                <div class="min-w-0">
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">ពិន្ទុសរុប មធ្យមភាគ និងចំណាត់ថ្នាក់</h2>
                    <p class="mt-1 text-sm text-slate-600">មធ្យមភាគគណនាតាមចំនួនមុខវិជ្ជាដែលបានចុះឈ្មោះ និងបញ្ជូនពិន្ទុពេញលេញ។ មុខវិជ្ជាដែលបានដកចេញមិនរាប់បញ្ចូលទេ។</p>
                </div>
            </div>
            <div class="bk-scroll">
                <table class="bk-table">
                    <thead>
                        <tr>
                            <th class="whitespace-nowrap">ល.រ</th>
                            <th class="whitespace-nowrap">អត្តលេខ</th>
                            <th class="bk-name">ឈ្មោះនិស្សិត</th>
                            @foreach ($offerings as $offering)
                                <th class="min-w-32">
                                    <span class="bk-code">{{ $offering->course->course_code }}</span>
                                    <span class="mt-1 block">{{ $offering->course->course_name }}</span>
                                </th>
                            @endforeach
                            <th class="whitespace-nowrap">ពិន្ទុសរុប</th>
                            <th class="whitespace-nowrap">មធ្យមភាគ</th>
                            <th class="whitespace-nowrap">និទ្ទេស</th>
                            <th class="whitespace-nowrap">ចំណាត់ថ្នាក់</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($results as $result)
                            <tr>
                                <td class="text-slate-400">{{ $loop->iteration }}</td>
                                <td class="whitespace-nowrap"><span class="bk-code">{{ $result->student->student_code }}</span></td>
                                <td class="bk-name font-semibold text-[#3b0a12]">
                                    {{ $result->student->s_name_kh ?: $result->student->s_name_en }}
                                </td>
                                @foreach ($offerings as $offering)
                                    @php
                                        $courseScore = $result->course_scores[$offering->course_id] ?? null;
                                    @endphp
                                    <td class="tabular-nums">
                                        {{ $courseScore === null ? '—' : number_format((float) $courseScore, 2) }}
                                    </td>
                                @endforeach
                                <td class="font-bold tabular-nums">
                                    {{ $result->complete ? number_format($result->total, 2) : 'មិនទាន់គ្រប់' }}
                                </td>
                                <td class="font-bold tabular-nums text-[#7a1424]">
                                    {{ $result->average === null ? '—' : number_format($result->average, 2) }}
                                </td>
                                <td><span class="bk-badge">{{ $result->grade ?: '—' }}</span></td>
                                <td>
                                    <span class="bk-badge">{{ $result->rank === null ? '—' : $result->rank }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $offerings->count() + 7 }}" class="py-10 text-center text-slate-500">
                                    មិនមាននិស្សិតបានចុះឈ្មោះក្នុងមុខវិជ្ជាទាំងនេះទេ។
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection