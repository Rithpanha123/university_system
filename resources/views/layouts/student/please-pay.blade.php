@extends('layouts.app')

@section('title', 'សូមបង់ប្រាក់ · Please pay')

@section('content')
@php
    $studentName = $student?->s_name_kh ?: $student?->s_name_en ?: $student?->student_code;
    $graceDays = (int) ($graceDays ?? 0);
@endphp

<div class="min-h-screen bg-[#faf6f6] px-4 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-4xl space-y-6">

        <header class="rounded-2xl bg-gradient-to-r from-[#3b0a12] via-[#5a0f1b] to-[#7a1424] p-6 text-white shadow-lg sm:p-8">
            <p class="text-sm font-semibold text-[#f3d27a]">សិទ្ធិចូលប្រើ · Student access</p>
            <h1 class="mt-2 text-3xl font-bold">សូមបង់ប្រាក់សិក្សា / Please pay</h1>
            <p class="mt-2 text-sm text-rose-100/90">
                @if ($studentName)
                    {{ $studentName }} ({{ $student?->student_code }})
                @else
                    {{ auth()->user()?->username }}
                @endif
                @if ($academicYear) · ឆ្នាំសិក្សា {{ $academicYear }} @endif
            </p>
        </header>

        <section class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-900">
            <p class="font-bold">🔒 មុខងារផ្សេងទៀតត្រូវបានចាក់សោ រហូតដល់អ្នកបង់ប្រាក់សិក្សា។ (Locked until your payment is verified as PAID.)</p>
            <p class="mt-2 text-rose-800/90">
                អ្នកនៅតែអាចប្រើ៖ ព័ត៌មានផ្ទាល់ខ្លួន · ថ្លៃសិក្សា · QR បង់ប្រាក់ · វិក្កយបត្រ · បង្កាន់ដៃ។
                (Profile, fees, payment/QR, invoices and receipts stay available.)
            </p>
        </section>

        @if (! $student)
            <section class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                គណនីនេះមិនទាន់ភ្ជាប់ទៅកំណត់ត្រានិស្សិតទេ។ សូមទាក់ទងរដ្ឋបាល។
                (No student record is linked to this account — please contact the administration.)
            </section>
        @else
            <section class="overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">
                <div class="h-1 bg-gradient-to-r from-[#5a0f1b] to-[#d9a521]"></div>
                <div class="space-y-4 p-5 sm:p-6">
                    <h2 class="text-lg font-bold text-[#3b0a12]">ជ្រើសរើសកញ្ចប់បង់ប្រាក់ (Semester 1 · Semester 2 · Full Year)</h2>

                    <div class="grid gap-3 sm:grid-cols-3">
                        @forelse ($plans as $plan)
                            @php
                                $covered = ! empty($plan['covered']);
                                $priced = (float) $plan['amount'] > 0;
                            @endphp
                            <div class="rounded-xl border-2 p-4 {{ $covered ? 'border-emerald-300 bg-emerald-50' : ($priced ? 'border-[#efe3e5] bg-[#fdfaf5]' : 'border-dashed border-amber-300 bg-amber-50/60') }}">
                                <p class="text-sm font-bold text-[#3b0a12]">{{ $plan['label'] }}</p>
                                @if ($covered)
                                    <p class="mt-1 text-xs font-bold text-emerald-700">✓ បង់រួចហើយ (Paid)</p>
                                @elseif ($priced)
                                    <p class="mt-1 text-lg font-bold tabular-nums text-[#7a1424]">${{ number_format((float) $plan['amount'], 2) }}</p>
                                @else
                                    <p class="mt-1 text-xs font-bold text-amber-700">⚠ មិនទាន់កំណត់តម្លៃ (Admin)</p>
                                @endif
                                @if (! empty($plan['start_date']) && ! empty($plan['end_date']))
                                    <p class="mt-2 text-[11px] text-slate-500">
                                        {{ \Illuminate\Support\Carbon::parse($plan['start_date'])->format('d/m/Y') }} –
                                        {{ \Illuminate\Support\Carbon::parse($plan['end_date'])->format('d/m/Y') }}
                                        @if (! empty($plan['months'])) · {{ $plan['months'] }} ខែ @endif
                                    </p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">មិនទាន់មានកញ្ចប់បង់ប្រាក់នៅឡើយទេ។</p>
                        @endforelse
                    </div>

                    <div class="flex flex-wrap gap-3 pt-1">
                        <a href="{{ route('student.tuition.index') }}"
                           class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#f0c24a] to-[#d9a521] px-6 py-3 text-sm font-bold text-[#3b0a12] shadow-md">
                            <i class="fas fa-qrcode"></i> បង់ប្រាក់ឥឡូវនេះ (Pay now · QR)
                        </a>
                        <a href="{{ route('student.profile') }}"
                           class="inline-flex items-center gap-2 rounded-xl border border-[#efe3e5] bg-white px-6 py-3 text-sm font-bold text-[#5a0f1b]">
                            <i class="fas fa-id-card"></i> ព័ត៌មានខ្ញុំ (My profile)
                        </a>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-[#efe3e5] bg-white p-5 text-sm text-slate-600 shadow-sm sm:p-6">
                <p class="font-bold text-[#3b0a12]">សិទ្ធិចូលប្រើនឹងបើកដោយស្វ័យប្រវត្តិ (Access unlocks automatically)</p>
                <p class="mt-1 text-xs">
                    Access unlocks as soon as your payment is verified as PAID and locks again when the paid period ends
                    @if ($graceDays > 0) (+ {{ $graceDays }} grace days)@endif.
                    If you need access before paying, ask the administration for temporary access.
                </p>
            </section>
        @endif
    </div>
</div>
@endsection
