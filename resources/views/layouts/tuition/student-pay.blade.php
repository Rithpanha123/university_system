@extends('layouts.app')

@section('title', 'បង់ប្រាក់សិក្សា · Student Tuition Payment')

@section('content')
@include('layouts.student._ui')

@php
    $studentName = $student->s_name_kh ?: $student->s_name_en ?: $student->student_code;
    $classNames = $student->classes
        ->map(fn ($c) => trim(($c->class_code ?? '').' '.($c->class_name ?? '')))
        ->filter()
        ->implode(', ');
    $methods = [];
    if (($gateways['payway']['configured'] ?? false)) {
        $methods['payway'] = 'ABA PayWay (KHQR)';
    }
    if (($gateways['bakong']['configured'] ?? false)) {
        $methods['bakong'] = 'Bakong KHQR';
    }
    $defaultMethod = array_key_first($methods) ?: 'payway';

    $accessActive = (bool) ($access['active'] ?? true);
    $expiresOn = $access['expires_on'] ?? null;
    $reasonLabels = [
        'paid' => 'បង់ប្រាក់រួច (Paid)',
        'grace' => 'ថ្ងៃអនុគ្រោះ (Grace days)',
        'grant' => 'សិទ្ធិបណ្តោះអាសន្ន (Temporary access)',
        'none' => 'មិនទាន់បង់ប្រាក់ (Not paid)',
        'not_configured' => 'មិនទាន់កំណត់ឆ្នាំសិក្សា (No term)',
    ];
    $accessReason = $reasonLabels[$access['reason'] ?? 'not_configured'] ?? ($access['reason'] ?? '—');

    $planRows = collect($plans);
    $pricedPlans = $planRows->filter(fn ($p) => $p['amount'] > 0 && empty($p['covered']))->values();
    $firstPricedKey = $pricedPlans->first()['key'] ?? null;
    $allCovered = $planRows->isNotEmpty() && $planRows->every(fn ($p) => ! empty($p['covered']));

    $outstandingTotal = (float) $outstanding->sum('balance');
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
                            បង់ប្រាក់សិក្សា · Student self-service
                        </span>
                        <h1 class="mt-4 text-[1.5rem] font-extrabold leading-tight tracking-tight sm:text-[2rem]">
                            {{ $studentName }}
                            <span class="text-base font-semibold text-amber-100/80">({{ $student->student_code }})</span>
                        </h1>
                        <p class="mt-2 text-sm leading-relaxed text-rose-100/85">
                            ថ្នាក់៖ {{ $classNames ?: '—' }}
                            @if ($student->phone_number) · ទូរស័ព្ទ៖ {{ $student->phone_number }} @endif
                        </p>

                        <div class="st-noprint mt-5 flex flex-wrap items-center gap-2.5">
                            <a href="#plans" class="st-btn st-btn-gold">
                                <i class="fas fa-qrcode"></i> បង់ប្រាក់ឥឡូវនេះ
                            </a>
                            <a href="{{ route('student.profile') }}" class="st-btn st-btn-ghost">
                                <i class="fas fa-id-card"></i> ព័ត៌មានខ្ញុំ
                            </a>
                        </div>
                    </div>

                    <div class="st-glass">
                        <span class="st-cap">សិទ្ធិចូលប្រើ</span>
                        @if ($accessActive)
                            <b class="mt-1 block text-lg font-extrabold text-[#9ff0d0]">✓ សកម្ម</b>
                        @else
                            <b class="mt-1 block text-lg font-extrabold text-[#ffb3c1]">🔒 ចាក់សោ</b>
                        @endif

                        @if ($accessActive && $expiresOn)
                            @include('layouts.student._countdown', ['expiresAt' => $expiresOn, 'tone' => 'glass'])
                        @endif
                    </div>
                </div>
            </section>
            {{-- ============ KPI ============ --}}
            @php
                $kpis = [
                    [
                        'label' => $accessActive ? 'សិទ្ធិចូលប្រើ៖ សកម្ម' : 'សិទ្ធិចូលប្រើ៖ ចាក់សោ',
                        'en' => $accessActive ? 'Access active' : 'Access locked',
                        'value' => $accessReason,
                        'icon' => $accessActive ? 'fa-lock-open' : 'fa-lock',
                        'accent' => $accessActive ? '#0f9d8f' : '#f43f5e',
                        'bg' => $accessActive ? '#e3f6f3' : '#fdecef',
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
                        'meta' => $expiresOn ? 'សូមបង់បន្តមុនថ្ងៃនេះ' : 'គ្មានកំណត់ពេលសកម្ម',
                        'small' => true,
                    ],
                    [
                        'label' => 'វិក្កយបត្រជំពាក់',
                        'en' => 'Outstanding invoices',
                        'value' => number_format($outstanding->count()),
                        'icon' => 'fa-file-invoice-dollar',
                        'accent' => '#6366f1',
                        'bg' => '#eef0ff',
                        'meta' => '$' . number_format($outstandingTotal, 2) . ' ត្រូវបង់',
                        'small' => false,
                    ],
                    [
                        'label' => 'ការបង់ប្រាក់ថ្មីៗ',
                        'en' => 'Recent payments',
                        'value' => number_format($payments->count()),
                        'icon' => 'fa-receipt',
                        'accent' => '#7a1424',
                        'bg' => '#fbe9ec',
                        'meta' => 'ប្រវត្តិការបង់ប្រាក់ចុងក្រោយ',
                        'small' => false,
                    ],
                ];
            @endphp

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
            {{-- ============ ALERTS ============ --}}
            @isset($access)
                @if (empty($access['active']))
                    <div role="alert" class="st-card st-reveal border-[#fecdd3] bg-[#fff1f2] p-4 sm:p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="st-tile" style="background:#fdecef; color:#f43f5e"><i class="fas fa-lock"></i></span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-rose-900">🔒 មុខងារផ្សេងទៀតត្រូវបានចាក់សោ — សូមបង់ប្រាក់សិក្សា</p>
                                    <p class="mt-0.5 text-[12px] text-rose-800/80">
                                        (ឆមាសទី១ / ឆមាសទី២ / ១ ឆ្នាំ) · Other features stay locked until your payment is verified as PAID.
                                    </p>
                                </div>
                            </div>
                            <a class="st-btn st-btn-outline" href="{{ route('student.access.required') }}">មើល / Details</a>
                        </div>
                    </div>
                @endif
            @endisset

            @if ($nextDue && $daysLeft !== null)
                @if ($daysLeft < 0)
                    <div role="alert" class="st-card st-reveal border-[#fecdd3] bg-[#fff1f2] p-4 sm:p-5">
                        <p class="text-sm text-rose-900">
                            ⚠️ <b>ហួសកំណត់បង់ប្រាក់ {{ abs($daysLeft) }} ថ្ងៃ!</b>
                            វិក្កយបត្រ <b>{{ $nextDue->invoice_number }}</b> ({{ number_format((float) $nextDue->balance, 2) }} {{ strtoupper($nextDue->currency_code ?: 'USD') }})
                            ត្រូវបង់ត្រឹមថ្ងៃទី {{ $nextDue->due_date?->format('d/m/Y') }} — សូមបង់ប្រាក់ឥឡូវនេះ។
                        </p>
                    </div>
                @elseif ($daysLeft <= $alertWindow)
                    <div role="alert" class="st-card st-reveal border-[#fde68a] bg-[#fffbeb] p-4 sm:p-5">
                        <p class="text-sm text-amber-900">
                            ⏰ <b>ជិតដល់ថ្ងៃបង់ប្រាក់!</b> វិក្កយបត្រ <b>{{ $nextDue->invoice_number }}</b>
                            ({{ number_format((float) $nextDue->balance, 2) }} {{ strtoupper($nextDue->currency_code ?: 'USD') }})
                            ត្រូវបង់ត្រឹមថ្ងៃទី {{ $nextDue->due_date?->format('d/m/Y') }} —
                            <b>{{ $daysLeft === 0 ? 'កំណត់បង់ថ្ងៃនេះ' : 'សល់ '.$daysLeft.' ថ្ងៃ' }}</b>។
                        </p>
                    </div>
                @else
                    <div class="st-card st-reveal p-4 text-sm text-slate-600 sm:p-5">
                        📅 ថ្ងៃបង់ប្រាក់បន្ទាប់៖ <b>{{ $nextDue->due_date?->format('d/m/Y') }}</b> (សល់ {{ $daysLeft }} ថ្ងៃ) —
                        {{ $nextDue->invoice_number }} · {{ number_format((float) $nextDue->balance, 2) }} {{ strtoupper($nextDue->currency_code ?: 'USD') }}
                    </div>
                @endif
            @endif

            @if (empty($methods))
                <div role="alert" class="st-card st-reveal border-[#fde68a] bg-[#fffbeb] p-4 text-sm text-amber-900 sm:p-5">
                    ⚠️ មិនទាន់មានច្រកបង់ប្រាក់ QR (ABA PayWay / Bakong) ដែលបានកំណត់នៅឡើយទេ។ សូមទាក់ទងបេឡាករ ឬរដ្ឋបាល។
                </div>
            @endif
            {{-- ============ 1. TUITION PLAN ============ --}}
            <section id="plans" class="st-card st-reveal">
                <div class="st-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="st-tile" style="background:#fdf6e0; color:#a97c0f"><i class="fas fa-layer-group"></i></span>
                        <div class="min-w-0">
                            <h2 class="st-title">១. ជ្រើសរើសកញ្ចប់បង់ប្រាក់ (Tuition plan)</h2>
                            <p class="st-sub">ឆមាសទី១ ឬ ឆមាសទី២ ឬ ១ ឆ្នាំ — តម្លៃគិតតាមជំនាញ / ថ្នាក់ (USD)។</p>
                        </div>
                    </div>
                </div>

                <div class="st-body space-y-4">
                    @if (empty($plans))
                        <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">មិនទាន់មានកញ្ចប់បង់ប្រាក់នៅឡើយទេ។</p>
                    @else
                        @if ($pricedPlans->isEmpty() && ! $allCovered)
                            <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                ⚠ <b>ថ្លៃសិក្សាមិនទាន់បានកំណត់នៅឡើយទេ</b> — Admin កំណត់នៅ «ឆ្នាំសិក្សា និងថ្លៃសិក្សា → តម្លៃតាមជំនាញ / ថ្នាក់ (USD)»។
                                បើមានវិក្កយបត្រជំពាក់ អ្នកអាចបង់វានៅផ្នែកខាងក្រោម។
                            </p>
                        @endif
                        @if ($allCovered)
                            <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                                ✓ អ្នកបានបង់គ្រប់ឆមាសសម្រាប់ឆ្នាំសិក្សានេះរួចហើយ។ (All periods are paid for this academic year.)
                            </p>
                        @endif

                        <div class="grid gap-3 sm:grid-cols-3" id="planList">
                            @foreach ($plans as $plan)
                                @php
                                    $planCovered = ! empty($plan['covered']);
                                    $planSet = $plan['amount'] > 0 && ! $planCovered;
                                    $tone = $planCovered ? 'border-emerald-300 bg-emerald-50' : ($planSet ? 'border-[#efe3e5] bg-[#fdfaf5] hover:border-[#d9a521]' : 'border-dashed border-amber-300 bg-amber-50/60');
                                @endphp
                                <label class="{{ $planSet ? 'cursor-pointer' : 'cursor-not-allowed' }}">
                                    <input type="radio" name="plan" value="{{ $plan['key'] }}" class="plan-radio peer sr-only"
                                           data-amount="{{ number_format($plan['amount'], 2, '.', '') }}"
                                           @checked($planSet && $plan['key'] === $firstPricedKey) @disabled(! $planSet)>

                                    <span class="block h-full rounded-2xl border-2 p-4 transition {{ $tone }} {{ $planSet ? 'peer-checked:border-[#7a1424] peer-checked:bg-[#fdf4f5] peer-checked:shadow-[0_18px_30px_-20px_rgba(122,20,36,.8)]' : 'opacity-80' }}">
                                        <span class="flex items-start justify-between gap-2">
                                            <span class="text-sm font-bold text-[#3b0a12]">{{ $plan['label'] }}</span>
                                            @if ($planSet)
                                                <span class="mt-0.5 flex h-5 w-5 flex-none items-center justify-center rounded-full border-2 border-[#e3c4ca] text-[10px] text-white peer-checked:border-[#7a1424] peer-checked:bg-[#7a1424]">
                                                    <i class="fas fa-check"></i>
                                                </span>
                                            @endif
                                        </span>

                                        @if ($planCovered)
                                            <span class="mt-2 block text-xs font-bold text-emerald-700">✓ បង់រួចហើយ (Paid)</span>
                                        @elseif ($planSet)
                                            <span class="mt-2 block text-2xl font-bold tabular-nums text-[#7a1424]">${{ number_format($plan['amount'], 2) }}</span>
                                        @else
                                            <span class="mt-2 block text-xs font-bold text-amber-700">⚠ មិនទាន់កំណត់តម្លៃ (Admin កំណត់)</span>
                                        @endif

                                        @if (! empty($plan['start_date']) && ! empty($plan['end_date']))
                                            <span class="mt-2 block text-[10.5px] text-slate-500">
                                                {{ \Illuminate\Support\Carbon::parse($plan['start_date'])->format('d/m/Y') }} –
                                                {{ \Illuminate\Support\Carbon::parse($plan['end_date'])->format('d/m/Y') }}
                                                @if (! empty($plan['months'])) · {{ $plan['months'] }} ខែ @endif
                                            </span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        {{-- វិធីបង់ប្រាក់ + សរុប + ប៊ូតុង --}}
                        <div class="grid gap-4 rounded-2xl border border-[#efe3e5] bg-[#fdf4f5] p-4 lg:grid-cols-[minmax(0,1fr)_auto_auto] lg:items-end">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wide text-[#7a1424]">វិធីបង់ប្រាក់</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($methods as $key => $label)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="method" value="{{ $key }}" class="method-radio peer sr-only" @checked($key === $defaultMethod)>
                                            <span class="flex items-center gap-2 rounded-xl border-2 border-[#efe3e5] bg-white px-3 py-2 text-sm font-semibold text-[#3b0a12] transition peer-checked:border-[#7a1424] peer-checked:bg-[#fbe9ec]">
                                                <span class="h-2 w-2 rounded-full bg-[#d9a521]"></span> {{ $label }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="lg:text-right">
                                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">សរុបត្រូវបង់</p>
                                <p id="planTotal" class="st-num text-3xl font-extrabold text-[#3b0a12]">${{ number_format((float) ($firstPricedKey ? $pricedPlans->first()['amount'] : 0), 2) }}</p>
                            </div>

                            <button type="button" id="payPlanBtn" @disabled(empty($methods) || $pricedPlans->isEmpty()) data-ready="{{ empty($methods) || $pricedPlans->isEmpty() ? '0' : '1' }}"
                                    class="st-btn st-btn-gold w-full lg:w-auto">
                                <i class="fas fa-qrcode"></i> បង្កើត QR បង់ប្រាក់
                            </button>
                        </div>
                    @endif
                </div>
            </section>
            {{-- ============ 2. OUTSTANDING INVOICES ============ --}}
            <section class="st-card st-reveal">
                <div class="st-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="st-tile" style="background:#eef0ff; color:#6366f1"><i class="fas fa-file-invoice-dollar"></i></span>
                        <div class="min-w-0">
                            <h2 class="st-title">២. វិក្កយបត្រជំពាក់ (Outstanding invoices)</h2>
                            <p class="st-sub">{{ $outstanding->count() }} វិក្កយបត្រ · ${{ number_format($outstandingTotal, 2) }}</p>
                        </div>
                    </div>
                    @if ($outstanding->count() > 1 && ! empty($methods))
                        <button type="button" id="payAllBtn" class="st-btn st-btn-outline">
                            <i class="fas fa-layer-group"></i> បង់ជំពាក់ទាំងអស់
                        </button>
                    @endif
                </div>

                <div class="st-body">
                    @if ($outstanding->isEmpty())
                        <p class="rounded-2xl border border-dashed border-emerald-200 bg-emerald-50/60 px-4 py-6 text-center text-sm font-semibold text-emerald-800">
                            ✓ គ្មានវិក្កយបត្រជំពាក់ទេ។
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[44rem] text-left text-sm">
                                <thead class="border-b-2 border-[#d9a521] bg-rose-50 text-[#5a0f1b]">
                                    <tr>
                                        <th class="px-4 py-3 text-[12px] uppercase tracking-wide">វិក្កយបត្រ</th>
                                        <th class="px-4 py-3 text-[12px] uppercase tracking-wide">ប្រភេទថ្លៃ</th>
                                        <th class="px-4 py-3 text-[12px] uppercase tracking-wide">ថ្ងៃកំណត់</th>
                                        <th class="px-4 py-3 text-right text-[12px] uppercase tracking-wide">សមតុល្យ</th>
                                        <th class="px-4 py-3"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-rose-100">
                                    @foreach ($outstanding as $invoice)
                                        <tr class="transition hover:bg-[#fbfcfe]">
                                            <td class="px-4 py-3">
                                                <span class="rounded-md bg-[#fbe9ec] px-2 py-0.5 font-mono text-[11px] font-bold text-[#7a1424]">{{ $invoice->invoice_number }}</span>
                                            </td>
                                            <td class="px-4 py-3">{{ $invoice->feeType?->fee_type_name ?? '—' }}</td>
                                            <td class="px-4 py-3 tabular-nums">{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</td>
                                            <td class="px-4 py-3 text-right font-bold tabular-nums text-slate-900">
                                                {{ number_format((float) $invoice->balance, 2) }} {{ strtoupper($invoice->currency_code ?: 'USD') }}
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <button type="button" class="pay-invoice-btn st-btn st-btn-outline !min-h-0 px-3 py-1.5 text-[12px]"
                                                        data-invoice-id="{{ $invoice->invoice_id }}" @disabled(empty($methods))>
                                                    បង់មួយនេះ
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
            {{-- ============ 3. QR PAYMENT PANEL ============ --}}
            <section id="qrPanel" class="st-noprint hidden" style="border:1px solid #d9a521; border-radius:22px; background:#fff; box-shadow:0 26px 52px -30px rgba(217,165,33,.85)">
                <div class="st-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="st-tile" style="background:#fdf6e0; color:#a97c0f"><i class="fas fa-qrcode"></i></span>
                        <div class="min-w-0">
                            <h2 class="st-title">បង់ប្រាក់តាម QR · <span id="qrGatewayLabel">QR</span></h2>
                            <p class="st-sub">ស្កេនដោយកម្មវិធីធនាគារ (ABA Mobile / Bakong)</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="block text-[10px] font-bold uppercase tracking-[.16em] text-slate-400">សរុបត្រូវបង់</span>
                        <p class="st-num text-2xl font-extrabold text-[#3b0a12]"><span id="qrAmount">$0.00</span></p>
                    </div>
                </div>

                <div class="st-body grid gap-6 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-start">
                    <div class="mx-auto rounded-2xl border-2 border-dashed border-[#d9a521] bg-[#fffdf7] p-3">
                        <img id="qrImage" src="" alt="KHQR" class="h-56 w-56 rounded-xl bg-white p-1">
                    </div>

                    <div class="space-y-3 text-sm">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="st-row">
                                <span class="st-tile" style="background:#fbe9ec; color:#7a1424"><i class="fas fa-file-invoice"></i></span>
                                <span class="min-w-0">
                                    <span class="block text-[10.5px] font-bold uppercase tracking-[.12em] text-slate-400">វិក្កយបត្រ</span>
                                    <span id="qrInvoiceNumber" class="block truncate font-mono text-[13px] font-bold text-slate-900">—</span>
                                </span>
                            </div>
                            <div class="st-row">
                                <span class="st-tile" style="background:#fdf6e0; color:#a97c0f"><i class="fas fa-clock"></i></span>
                                <span class="min-w-0">
                                    <span class="block text-[10.5px] font-bold uppercase tracking-[.12em] text-slate-400">ពេលសល់</span>
                                    <span id="qrCountdown" class="st-num block text-[15px] font-extrabold text-[#7a1424]">—</span>
                                </span>
                            </div>
                        </div>

                        <p id="qrStatus" class="rounded-2xl bg-slate-100 px-4 py-3 text-xs text-slate-700">—</p>

                        <div id="qrPaidBox" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                            ✅ បង់ប្រាក់បានជោគជ័យ!
                            <a id="qrReceiptLink" href="#" target="_blank" class="ml-2 font-bold underline">🧾 បង្ហាញបង្កាន់ដៃ</a>
                        </div>

                        <button type="button" id="qrRefreshBtn" class="st-btn st-btn-outline hidden">
                            <i class="fas fa-rotate"></i> បង្កើត QR ថ្មី
                        </button>
                    </div>
                </div>
            </section>
            {{-- ============ 4. PAYMENT HISTORY ============ --}}
            <section class="st-card st-reveal">
                <div class="st-head flex-wrap items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="st-tile" style="background:#fbe9ec; color:#7a1424"><i class="fas fa-clock-rotate-left"></i></span>
                        <div class="min-w-0">
                            <h2 class="st-title">៣. ប្រវត្តិការបង់ប្រាក់ (Payment history)</h2>
                            <p class="st-sub">{{ $payments->count() }} ប្រតិបត្តិការចុងក្រោយ · ចុច «បង្កាន់ដៃ» ដើម្បីមើល</p>
                        </div>
                    </div>
                </div>

                <div class="st-body">
                    @if ($payments->isEmpty())
                        <p class="rounded-2xl border border-dashed border-[#efe3e5] bg-[#fbfcfe] px-4 py-8 text-center text-sm text-slate-500">
                            មិនទាន់មានការបង់ប្រាក់នៅឡើយទេ។
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[44rem] text-left text-sm">
                                <thead class="border-b-2 border-[#d9a521] bg-rose-50 text-[#5a0f1b]">
                                    <tr>
                                        <th class="px-4 py-3 text-[12px] uppercase tracking-wide">កាលបរិច្ឆេទ</th>
                                        <th class="px-4 py-3 text-[12px] uppercase tracking-wide">បង្កាន់ដៃ</th>
                                        <th class="px-4 py-3 text-[12px] uppercase tracking-wide">វិក្កយបត្រ</th>
                                        <th class="px-4 py-3 text-[12px] uppercase tracking-wide">វិធី</th>
                                        <th class="px-4 py-3 text-right text-[12px] uppercase tracking-wide">ចំនួន</th>
                                        <th class="px-4 py-3"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-rose-100">
                                    @foreach ($payments as $payment)
                                        @php
                                            $moneyName = strtoupper((string) ($payment->moneyType?->money_type_name ?? ''));
                                            $currency = str_starts_with($moneyName, 'KHR') ? 'KHR' : 'USD';
                                        @endphp
                                        <tr class="transition hover:bg-[#fbfcfe]">
                                            <td class="px-4 py-3 tabular-nums">{{ $payment->payment_date?->format('d/m/Y H:i') }}</td>
                                            <td class="px-4 py-3">
                                                <span class="rounded-md bg-[#fbe9ec] px-2 py-0.5 font-mono text-[11px] font-bold text-[#7a1424]">{{ $payment->receipt_number }}</span>
                                            </td>
                                            <td class="px-4 py-3 font-mono text-[11px] text-slate-600">{{ $payment->invoice?->invoice_number ?? '—' }}</td>
                                            <td class="px-4 py-3 text-xs">{{ $payment->paymentMethod?->payment_method_name ?? '—' }}</td>
                                            <td class="px-4 py-3 text-right font-bold tabular-nums text-slate-900">
                                                {{ $currency === 'KHR' ? number_format((float) $payment->paid_amount, 0) : number_format((float) $payment->paid_amount, 2) }} {{ $currency }}
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <a href="{{ route('student.tuition.receipt', ['payment' => $payment->payment_id]) }}" target="_blank"
                                                   class="st-btn st-btn-outline !min-h-0 px-3 py-1.5 text-[12px]">
                                                    🧾 បង្កាន់ដៃ
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>

<script>
(function () {
    const CSRF = '{{ csrf_token() }}';
    const POLL_MS = {{ (int) $pollIntervalMs }};
    const checkoutUrl = "{{ route('student.tuition.checkout') }}";

    const qrPanel = document.getElementById('qrPanel');
    const qrImage = document.getElementById('qrImage');
    const qrAmount = document.getElementById('qrAmount');
    const qrGatewayLabel = document.getElementById('qrGatewayLabel');
    const qrInvoiceNumber = document.getElementById('qrInvoiceNumber');
    const qrCountdown = document.getElementById('qrCountdown');
    const qrStatus = document.getElementById('qrStatus');
    const qrPaidBox = document.getElementById('qrPaidBox');
    const qrReceiptLink = document.getElementById('qrReceiptLink');
    const qrRefreshBtn = document.getElementById('qrRefreshBtn');
    const planTotal = document.getElementById('planTotal');

    let lastPayload = null;
    let pollTimer = null;
    let countdownTimer = null;

    function fmt(n) { return '$' + Number(n).toFixed(2); }

    function currentMethod() {
        const checked = document.querySelector('.method-radio:checked');
        return checked ? checked.value : null;
    }

    function updatePlanTotal() {
        if (!planTotal) return;
        const plan = document.querySelector('.plan-radio:checked');
        let total = plan ? Number(plan.dataset.amount) : 0;
        planTotal.textContent = fmt(total);

        const btn = document.getElementById('payPlanBtn');
        if (btn) {
            btn.disabled = btn.dataset.ready !== '1' || !plan || total <= 0;
        }
    }

    document.querySelectorAll('.plan-radio').forEach(function (el) {
        el.addEventListener('change', updatePlanTotal);
    });

    function stopTimers() {
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
        if (countdownTimer) { clearInterval(countdownTimer); countdownTimer = null; }
    }

    function setStatus(text, tone) {
        qrStatus.textContent = text;
        qrStatus.className = 'rounded-lg px-3 py-2 text-xs ' + (
            tone === 'ok' ? 'bg-emerald-100 text-emerald-800'
            : tone === 'warn' ? 'bg-amber-100 text-amber-900'
            : tone === 'err' ? 'bg-rose-100 text-rose-800'
            : 'bg-slate-100 text-slate-700'
        );
    }

    function startCountdown(seconds) {
        let left = Math.max(0, Number(seconds) || 0);
        if (countdownTimer) clearInterval(countdownTimer);
        function tick() {
            const m = Math.floor(left / 60), s = left % 60;
            qrCountdown.textContent = m + ':' + String(s).padStart(2, '0');
            if (left <= 0) { clearInterval(countdownTimer); countdownTimer = null; return; }
            left--;
        }
        tick();
        countdownTimer = setInterval(tick, 1000);
    }

    function startPolling(statusUrl) {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(async function () {
            try {
                const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (data.paid) {
                    stopTimers();
                    qrPaidBox.classList.remove('hidden');
                    qrReceiptLink.href = data.receipt_url || '#';
                    qrRefreshBtn.classList.add('hidden');
                    setStatus('បង់ប្រាក់បានជោគជ័យ — បង្កាន់ដៃបានបង្កើតរួចរាល់។', 'ok');
                } else if (data.status === 'expired' || data.status === 'failed' || data.status === 'cancelled') {
                    stopTimers();
                    qrRefreshBtn.classList.remove('hidden');
                    setStatus('QR ផុតកំណត់ ឬមិនបានសម្រេច — សូមចុច «បង្កើត QR ថ្មី»។', 'warn');
                } else if (typeof data.remaining_seconds === 'number' && data.remaining_seconds > 0) {
                    startCountdown(data.remaining_seconds);
                }
            } catch (err) { /* keep polling */ }
        }, POLL_MS);
    }

    function showQr(data) {
        const tx = data.transaction;
        qrPanel.classList.remove('hidden');
        qrPaidBox.classList.add('hidden');
        qrRefreshBtn.classList.add('hidden');
        qrImage.src = tx.qr_image || '';
        qrAmount.textContent = fmt(tx.amount);
        qrGatewayLabel.textContent = tx.gateway_label || tx.gateway;
        qrInvoiceNumber.textContent = data.invoice ? data.invoice.number : '';
        setStatus('សូមស្កេន QR ដោយកម្មវិធីធនាគារ (ABA Mobile / Bakong) ហើយបញ្ជាក់ទឹកប្រាក់ឲ្យគ្រប់ចំនួន។', 'info');
        startCountdown(tx.remaining_seconds);
        startPolling(tx.status_url);
        qrPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    async function checkout(payload) {
        const method = currentMethod();
        if (!method) { alert('មិនទាន់មានច្រកបង់ប្រាក់ QR ទេ។'); return; }
        payload.method = method;
        lastPayload = payload;
        stopTimers();
        qrPaidBox.classList.add('hidden');
        qrRefreshBtn.classList.add('hidden');
        qrPanel.classList.remove('hidden');
        setStatus('កំពុងបង្កើត QR…', 'info');
        qrPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        try {
            const res = await fetch(checkoutUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify(payload)
            });
            const data = await res.json().catch(function () { return {}; });
            if (!res.ok || data.ok === false) {
                setStatus('✗ ' + (data.message || (data.errors ? Object.values(data.errors)[0][0] : 'មិនអាចបង្កើត QR បានទេ។')), 'err');
                return;
            }
            showQr(data);
        } catch (err) {
            setStatus('✗ ' + err.message, 'err');
        }
    }

    const payPlanBtn = document.getElementById('payPlanBtn');
    if (payPlanBtn) {
        payPlanBtn.addEventListener('click', function () {
            const plan = document.querySelector('.plan-radio:checked');
            if (!plan) { alert('សូមជ្រើសរើសកញ្ចប់បង់ប្រាក់។'); return; }
            if (Number(plan.dataset.amount) <= 0) { alert('ថ្លៃសម្រាប់កញ្ចប់នេះមិនទាន់បានកំណត់នៅឡើយទេ។ សូមទាក់ទងរដ្ឋបាល។'); return; }
            checkout({ mode: 'plan', plan: plan.value });
        });
    }

    document.querySelectorAll('.pay-invoice-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            checkout({ mode: 'invoice', invoice_id: Number(btn.dataset.invoiceId) });
        });
    });

    const payAllBtn = document.getElementById('payAllBtn');
    if (payAllBtn) {
        payAllBtn.addEventListener('click', function () { checkout({ mode: 'outstanding' }); });
    }

    qrRefreshBtn.addEventListener('click', function () {
        if (lastPayload) { checkout(lastPayload); }
    });

    updatePlanTotal();
})();
</script>
@endsection
