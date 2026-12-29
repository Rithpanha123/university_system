@extends('layouts.app')

@section('title', 'ព័ត៌មានខ្ញុំ · My profile')

@section('content')
@include('layouts.student._ui')

@php
    $active = (bool) ($status['active'] ?? true);
    $reason = $status['reason'] ?? 'not_configured';
    $expiresOn = $status['expires_on'] ?? null;
    $graceDays = (int) ($status['grace_days'] ?? 0);
    $fullName = $student?->s_name_kh ?: ($student?->s_name_en ?: $user->username);
    $initials = mb_strtoupper(mb_substr(trim((string) $fullName), 0, 2));
    $periodCount = ($periods ?? collect())->count();
    $receiptCount = $payments->count();
    $allowPay = route('student.access.required');

    $reasonLabels = [
        'paid' => 'បង់ប្រាក់រួច (Paid)',
        'grace' => 'ថ្ងៃអនុគ្រោះ (Grace days)',
        'grant' => 'សិទ្ធិបណ្តោះអាសន្ន (Temporary access)',
        'none' => 'មិនទាន់បង់ប្រាក់ (Not paid)',
        'not_configured' => 'មិនទាន់កំណត់ឆ្នាំសិក្សា (No term)',
    ];

    $kpis = [
        [
            'label' => $active ? 'សិទ្ធិចូលប្រើ៖ សកម្ម' : 'សិទ្ធិចូលប្រើ៖ ចាក់សោ',
            'en' => $active ? 'Access active' : 'Access locked',
            'value' => $reasonLabels[$reason] ?? $reason,
            'icon' => $active ? 'fa-lock-open' : 'fa-lock',
            'accent' => $active ? '#0f9d8f' : '#f43f5e',
            'bg' => $active ? '#e3f6f3' : '#fdecef',
            'meta' => $academicYear ? 'ឆ្នាំសិក្សា ' . $academicYear : 'គ្មានឆ្នាំសិក្សា',
            'small' => true,
        ],
        [
            'label' => 'ផុតកំណត់',
            'en' => 'Expires on',
            'value' => $expiresOn ? $expiresOn->format('d/m/Y') : '—',
            'icon' => 'fa-calendar-check',
            'accent' => '#d9a521',
            'bg' => '#fdf6e0',
            'meta' => $graceDays > 0 ? 'ថ្ងៃអនុគ្រោះ ' . $graceDays . ' ថ្ងៃ' : 'គ្មានថ្ងៃអនុគ្រោះ',
            'small' => true,
        ],
        [
            'label' => 'ឆមាសដែលបានបង់',
            'en' => 'Paid periods',
            'value' => number_format($periodCount),
            'icon' => 'fa-receipt',
            'accent' => '#6366f1',
            'bg' => '#eef0ff',
            'meta' => 'ឆមាសទី១ · ឆមាសទី២ · ១ ឆ្នាំ',
            'small' => false,
        ],
        [
            'label' => 'បង្កាន់ដៃថ្មីៗ',
            'en' => 'Recent receipts',
            'value' => number_format($receiptCount),
            'icon' => 'fa-file-invoice-dollar',
            'accent' => '#7a1424',
            'bg' => '#fbe9ec',
            'meta' => 'បង្កាន់ដៃចុងក្រោយៗ',
            'small' => false,
        ],
    ];

    $info = [
        ['label' => 'ឈ្មោះខ្មែរ', 'value' => $student?->s_name_kh, 'icon' => 'fa-user'],
        ['label' => 'Name (EN)', 'value' => $student?->s_name_en, 'icon' => 'fa-user'],
        ['label' => 'លេខសម្គាល់ / Code', 'value' => $student?->student_code, 'icon' => 'fa-hashtag'],
        ['label' => 'អ៊ីមែល / Email', 'value' => $student?->email ?: $user->email, 'icon' => 'fa-envelope'],
        ['label' => 'ជំនាញ / Program', 'value' => $student?->major?->major_name_kh, 'icon' => 'fa-graduation-cap'],
        ['label' => 'ភេទ / Gender', 'value' => $student?->gender?->gender_name, 'icon' => 'fa-venus-mars'],
        ['label' => 'ទូរស័ព្ទ / Phone', 'value' => $student?->phone_number, 'icon' => 'fa-phone'],
        ['label' => 'ថ្នាក់ / Class', 'value' => collect($student?->classes ?? [])->pluck('class_name')->filter()->implode(', '), 'icon' => 'fa-chalkboard'],
    ];
@endphp

<div class="min-h-screen px-4 py-6 sm:px-6 lg:px-8">
    <div class="st-shell">
        <div class="st-grid">

            {{-- ============ HERO ============ --}}
            <section class="st-hero st-reveal">
                <div class="st-ring" aria-hidden="true"></div>
                <div class="relative z-10 grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                    <div class="flex min-w-0 items-center gap-4">
                        @if ($student?->photo)
                            <img src="{{ asset('storage/' . ltrim($student->photo, '/')) }}"
                                 alt="{{ $fullName }}"
                                 class="h-16 w-16 flex-none rounded-2xl border border-white/25 object-cover shadow-lg">
                        @else
                            <span class="flex h-16 w-16 flex-none items-center justify-center rounded-2xl border border-white/25 bg-white/10 text-xl font-extrabold text-[#f6d98a] backdrop-blur">
                                {{ $initials ?: 'ST' }}
                            </span>
                        @endif
                        <div class="min-w-0">
                            <span class="st-chip">
                                <span class="st-dot"></span>
                                គណនីរបស់ខ្ញុំ · My account
                            </span>
                            <h1 class="mt-3 truncate text-[1.5rem] font-extrabold leading-tight tracking-tight sm:text-[2rem]">
                                {{ $fullName }}
                            </h1>
                            <p class="mt-1.5 text-sm text-rose-100/85">
                                {{ $user->username }}
                                @if ($student?->student_code) · {{ $student->student_code }} @endif
                                · {{ $user->role?->role_name ?? 'Student' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        <div class="st-glass">
                            <span class="st-cap">សិទ្ធិចូលប្រើ</span>
                            @if ($active)
                                <b class="mt-1 block text-lg font-extrabold text-[#9ff0d0]">✓ សកម្ម</b>
                            @else
                                <b class="mt-1 block text-lg font-extrabold text-[#ffb3c1]">🔒 ចាក់សោ</b>
                            @endif

                            @if ($active && $expiresOn)
                                @include('layouts.student._countdown', ['expiresAt' => $expiresOn, 'tone' => 'glass'])
                            @endif
                        </div>
                        <a href="{{ route('student.tuition.index') }}" class="st-btn st-btn-ghost st-noprint">
                            <i class="fas fa-credit-card"></i> បង់ប្រាក់សិក្សា
                        </a>
                    </div>
                </div>
            </section>

            {{-- ============ KPI ============ --}}
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($kpis as $kpi)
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
                        <p class="st-num st-kpi-value mt-4 text-slate-900 {{ $kpi['small'] ? '!text-[1rem]' : '' }}">{{ $kpi['value'] }}</p>
                        <div class="mt-3 flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full" style="background: {{ $kpi['accent'] }}"></span>
                            <span class="truncate text-[11.5px] text-slate-500">{{ $kpi['meta'] }}</span>
                        </div>
                    </div>
                @endforeach
            </section>

            {{-- ============ ACCESS ============ --}}
            <section class="st-card st-reveal">
                <div class="st-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="st-tile" style="background:{{ $active ? '#e3f6f3' : '#fdecef' }}; color:{{ $active ? '#0f9d8f' : '#f43f5e' }}">
                            <i class="fas {{ $active ? 'fa-lock-open' : 'fa-lock' }}"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 class="st-title">
                                {{ $active ? '✅ សិទ្ធិចូលប្រើសកម្ម (Access active)' : '🔒 សិទ្ធិចូលប្រើត្រូវបានចាក់សោ (Access locked)' }}
                            </h2>
                            <p class="st-sub">{{ $reasonLabels[$reason] ?? $reason }}</p>
                        </div>
                    </div>
                    @unless ($active)
                        <a href="{{ $allowPay }}" class="st-btn st-btn-gold">
                            <i class="fas fa-qrcode"></i> សូមបង់ប្រាក់ (Please pay)
                        </a>
                    @endunless
                </div>

                <div class="st-body">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="st-row">
                            <span class="st-tile" style="background:#fdf6e0; color:#a97c0f"><i class="fas fa-calendar-check"></i></span>
                            <span class="min-w-0">
                                <span class="block text-[10.5px] font-bold uppercase tracking-[.12em] text-slate-400">ផុតកំណត់ · Expires</span>
                                <span class="block text-[13px] font-semibold text-slate-900">{{ $expiresOn ? $expiresOn->format('d/m/Y') : '—' }}</span>
                            </span>
                        </div>
                        <div class="st-row">
                            <span class="st-tile" style="background:#eef0ff; color:#6366f1"><i class="fas fa-hourglass-half"></i></span>
                            <span class="min-w-0">
                                <span class="block text-[10.5px] font-bold uppercase tracking-[.12em] text-slate-400">ថ្ងៃអនុគ្រោះ · Grace</span>
                                <span class="block text-[13px] font-semibold text-slate-900">{{ $graceDays }} ថ្ងៃ</span>
                            </span>
                        </div>
                        <div class="st-row">
                            <span class="st-tile" style="background:#fbe9ec; color:#7a1424"><i class="fas fa-graduation-cap"></i></span>
                            <span class="min-w-0">
                                <span class="block text-[10.5px] font-bold uppercase tracking-[.12em] text-slate-400">ឆ្នាំសិក្សា · Year</span>
                                <span class="block text-[13px] font-semibold text-slate-900">{{ $academicYear ?: '—' }}</span>
                            </span>
                        </div>
                    </div>

                    {{-- Countdown: ពេលសល់រហូតដល់សិទ្ធិចូលប្រើផុតកំណត់ --}}
                    @if ($active && $expiresOn)
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#efe3e5] bg-[#fbfcfe] p-4">
                            @include('layouts.student._countdown', ['expiresAt' => $expiresOn, 'tone' => 'light'])
                            <a href="{{ route('student.tuition.index') }}" class="st-btn st-btn-gold st-noprint">
                                <i class="fas fa-credit-card"></i> បង់បន្ត (Renew)
                            </a>
                        </div>
                    @endif
                </div>
            </section>

            {{-- ============ STUDENT INFO ============ --}}
            @if ($student)
                <section class="st-card st-reveal">
                    <div class="st-head flex-wrap items-center">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="st-tile" style="background:#fbe9ec; color:#7a1424"><i class="fas fa-id-card"></i></span>
                            <div class="min-w-0">
                                <h2 class="st-title">ព័ត៌មានផ្ទាល់ខ្លួន (Personal information)</h2>
                                <p class="st-sub">ព័ត៌មានពីកំណត់ត្រានិស្សិត · {{ $student->student_code }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="st-body">
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            @foreach ($info as $row)
                                <div class="st-row">
                                    <span class="st-tile" style="background:#f8fafc; color:#64748b">
                                        <i class="fas {{ $row['icon'] }}"></i>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-[10.5px] font-bold uppercase tracking-[.12em] text-slate-400">{{ $row['label'] }}</span>
                                        <span class="block truncate text-[13px] font-semibold text-slate-900">{{ $row['value'] ?: '—' }}</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            {{-- ============ PAID PERIODS ============ --}}
            <section class="st-card st-reveal">
                <div class="st-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="st-tile" style="background:#e3f6f3; color:#0f9d8f"><i class="fas fa-receipt"></i></span>
                        <div class="min-w-0">
                            <h2 class="st-title">ឆមាសដែលបានបង់ (Paid periods)</h2>
                            <p class="st-sub">ឆមាសទី១ · ឆមាសទី២ · ១ ឆ្នាំ — {{ number_format($periodCount) }} កំណត់ត្រា</p>
                        </div>
                    </div>
                </div>

                <div class="st-body">
                    @if (($periods ?? collect())->isEmpty())
                        <div class="flex flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-[#efe3e5] bg-[#fbfcfe] px-6 py-10 text-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#fdf6e0] text-[#a97c0f]"><i class="fas fa-receipt"></i></span>
                            <p class="text-sm font-semibold text-slate-600">មិនទាន់មានឆមាសដែលបានបង់នៅឡើយទេ។</p>
                            <a href="{{ route('student.tuition.index') }}" class="st-btn st-btn-gold mt-1">
                                <i class="fas fa-qrcode"></i> បង់ប្រាក់សិក្សា
                            </a>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[34rem] text-left text-sm">
                                <thead class="border-b-2 border-[#d9a521] bg-rose-50 text-[#5a0f1b]">
                                    <tr>
                                        <th class="px-4 py-3 text-[12px] uppercase tracking-wide">ឆមាស / Period</th>
                                        <th class="px-4 py-3 text-[12px] uppercase tracking-wide">ចាប់ផ្តើម</th>
                                        <th class="px-4 py-3 text-[12px] uppercase tracking-wide">ផុតកំណត់</th>
                                        <th class="px-4 py-3 text-[12px] uppercase tracking-wide">ស្ថានភាព</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-rose-100">
                                    @foreach ($periods as $period)
                                        @php $isActive = $period->status === 'active'; @endphp
                                        <tr class="transition hover:bg-[#fbfcfe]">
                                            <td class="px-4 py-3 font-semibold text-[#3b0a12]">
                                                {{ \App\Models\TermSetting::PERIODS[$period->period] ?? $period->period }}
                                                @if ($period->academicYear?->name)
                                                    <span class="block text-[11px] text-slate-400">{{ $period->academicYear->name }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 tabular-nums">{{ $period->starts_on?->format('d/m/Y') }}</td>
                                            <td class="px-4 py-3 tabular-nums">{{ $period->ends_on?->format('d/m/Y') }}</td>
                                            <td class="px-4 py-3">
                                                <span class="st-pill {{ $isActive ? 'st-pill-ok' : 'st-pill-bad' }}">
                                                    {{ $isActive ? 'សកម្ម' : 'ផុតកំណត់' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>

            {{-- ============ RECENT RECEIPTS ============ --}}
            <section class="st-card st-reveal">
                <div class="st-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="st-tile" style="background:#fbe9ec; color:#7a1424"><i class="fas fa-file-invoice-dollar"></i></span>
                        <div class="min-w-0">
                            <h2 class="st-title">បង្កាន់ដៃថ្មីៗ (Recent receipts)</h2>
                            <p class="st-sub">{{ number_format($receiptCount) }} បង្កាន់ដៃចុងក្រោយ</p>
                        </div>
                    </div>
                    <a href="{{ route('student.tuition.index') }}" class="st-btn st-btn-outline st-noprint">
                        <i class="fas fa-list"></i> មើលទាំងអស់
                    </a>
                </div>

                <div class="st-body">
                    @if ($payments->isEmpty())
                        <p class="rounded-2xl border border-dashed border-[#efe3e5] bg-[#fbfcfe] px-4 py-8 text-center text-sm text-slate-500">
                            មិនទាន់មានការបង់ប្រាក់នៅឡើយទេ។
                        </p>
                    @else
                        <div class="space-y-3">
                            @foreach ($payments as $payment)
                                <div class="st-row flex-wrap justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="st-tile" style="background:#e3f6f3; color:#0f9d8f"><i class="fas fa-receipt"></i></span>
                                        <div class="min-w-0">
                                            <p class="truncate font-mono text-[12px] font-bold text-[#5a0f1b]">{{ $payment->receipt_number }}</p>
                                            <p class="truncate text-[11px] text-slate-500">
                                                {{ $payment->payment_date?->format('d/m/Y H:i') }}
                                                · {{ $payment->paymentMethod?->payment_method_name ?? '—' }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="st-num text-sm font-bold text-slate-900">
                                            {{ number_format((float) $payment->paid_amount, 2) }}
                                            <span class="text-[11px] font-semibold text-slate-400">{{ $payment->moneyType?->money_type_name }}</span>
                                        </span>
                                        <a class="st-btn st-btn-outline !min-h-0 px-3 py-1.5 text-[12px]"
                                           href="{{ route('student.tuition.receipt', ['payment' => $payment->payment_id]) }}" target="_blank">
                                            <i class="fas fa-eye"></i> មើល
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
