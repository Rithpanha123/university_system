@extends('layouts.app')

@php
    $isEditing = $payment->exists;
@endphp

@section('title', $isEditing ? 'កែប្រែការបង់ប្រាក់' : 'បញ្ចូលការបង់ប្រាក់')

@section('content')
<div class="min-h-screen bg-[#faf6f6] px-4 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-4xl space-y-6">
        <header class="rounded-2xl bg-gradient-to-r from-[#3b0a12] via-[#5a0f1b] to-[#7a1424] p-6 text-white shadow-lg">
            <p class="text-sm text-amber-200">ហិរញ្ញវត្ថុ · និស្សិត</p>
            <h1 class="mt-2 text-2xl font-bold">{{ $isEditing ? 'កែប្រែការបង់ប្រាក់' : 'បញ្ចូលការបង់ប្រាក់ថ្មី' }}</h1>
        </header>

        <section class="overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">
            <div class="h-1 bg-gradient-to-r from-[#5a0f1b] to-[#d9a521]"></div>
            <form method="POST"
                  action="{{ $isEditing ? route('payments.update', $payment) : route('payments.store') }}"
                  class="space-y-5 p-5 sm:p-7">
                @csrf
                @if ($isEditing)
                    @method('PUT')
                @endif

                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block text-sm font-semibold text-[#3b0a12]">
                        លេខបង្កាន់ដៃ
                        <input name="receipt_number" required maxlength="50"
                               value="{{ old('receipt_number', $payment->receipt_number) }}"
                               class="mt-1 w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 font-normal text-slate-800 focus:border-[#9a1b2f] focus:outline-none focus:ring-4 focus:ring-[#9a1b2f]/10">
                        @error('receipt_number')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-[#3b0a12]">
                        និស្សិត
                        <select name="student_id" required
                                class="mt-1 w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 font-normal text-slate-800 focus:border-[#9a1b2f] focus:outline-none focus:ring-4 focus:ring-[#9a1b2f]/10">
                            <option value="">ជ្រើសរើសនិស្សិត</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->student_id }}" @selected((string) old('student_id', $payment->student_id) === (string) $student->student_id)>
                                    {{ $student->student_code }} · {{ $student->s_name_kh ?: $student->s_name_en }}
                                </option>
                            @endforeach
                        </select>
                        @error('student_id')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-[#3b0a12]">
                        វិក្កយបត្រ
                        <select name="invoice_id" required
                                class="mt-1 w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 font-normal text-slate-800 focus:border-[#9a1b2f] focus:outline-none focus:ring-4 focus:ring-[#9a1b2f]/10">
                            <option value="">ជ្រើសរើសវិក្កយបត្រ</option>
                            @foreach ($invoices as $invoice)
                                <option value="{{ $invoice->invoice_id }}" @selected((string) old('invoice_id', $payment->invoice_id) === (string) $invoice->invoice_id)>
                                    {{ $invoice->invoice_number }} · {{ $invoice->student?->student_code }} · {{ number_format((float) $invoice->net_amount, 2) }}
                                </option>
                            @endforeach
                        </select>
                        @error('invoice_id')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-[#3b0a12]">
                        ចំនួនប្រាក់ដែលបានបង់
                        <input type="number" name="paid_amount" min="0.01" step="0.01" required
                               value="{{ old('paid_amount', $payment->paid_amount) }}"
                               class="mt-1 w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 font-normal text-slate-800 focus:border-[#9a1b2f] focus:outline-none focus:ring-4 focus:ring-[#9a1b2f]/10">
                        @error('paid_amount')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-[#3b0a12]">
                        កាលបរិច្ឆេទបង់ប្រាក់
                        <input type="datetime-local" name="payment_date" required
                               value="{{ old('payment_date', $payment->payment_date?->format('Y-m-d\TH:i') ?: now()->format('Y-m-d\TH:i')) }}"
                               class="mt-1 w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 font-normal text-slate-800 focus:border-[#9a1b2f] focus:outline-none focus:ring-4 focus:ring-[#9a1b2f]/10">
                        @error('payment_date')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-[#3b0a12]">
                        វិធីបង់ប្រាក់
                        <select name="payment_method_id" required
                                class="mt-1 w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 font-normal text-slate-800 focus:border-[#9a1b2f] focus:outline-none focus:ring-4 focus:ring-[#9a1b2f]/10">
                            <option value="">ជ្រើសរើសវិធីបង់ប្រាក់</option>
                            @foreach ($paymentMethods as $method)
                                <option value="{{ $method->payment_method_id }}" @selected((string) old('payment_method_id', $payment->payment_method_id) === (string) $method->payment_method_id)>
                                    {{ $method->payment_method_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('payment_method_id')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-[#3b0a12]">
                        រូបិយប័ណ្ណ
                        <select name="money_type_id" required
                                class="mt-1 w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 font-normal text-slate-800 focus:border-[#9a1b2f] focus:outline-none focus:ring-4 focus:ring-[#9a1b2f]/10">
                            <option value="">ជ្រើសរើសរូបិយប័ណ្ណ</option>
                            @foreach ($moneyTypes as $moneyType)
                                <option value="{{ $moneyType->money_type_id }}" @selected((string) old('money_type_id', $payment->money_type_id) === (string) $moneyType->money_type_id)>
                                    {{ $moneyType->money_type_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('money_type_id')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-[#3b0a12]">
                        លេខប្រតិបត្តិការធនាគារ <span class="font-normal text-slate-500">(មិនចាំបាច់)</span>
                        <input name="bank_transaction_ref" maxlength="100"
                               value="{{ old('bank_transaction_ref', $payment->bank_transaction_ref) }}"
                               class="mt-1 w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 font-normal text-slate-800 focus:border-[#9a1b2f] focus:outline-none focus:ring-4 focus:ring-[#9a1b2f]/10">
                        @error('bank_transaction_ref')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                    </label>

                    <label class="block text-sm font-semibold text-[#3b0a12] sm:col-span-2">
                        កំណត់សម្គាល់ <span class="font-normal text-slate-500">(មិនចាំបាច់)</span>
                        <textarea name="remarks" rows="3" maxlength="5000"
                                  class="mt-1 w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 font-normal text-slate-800 focus:border-[#9a1b2f] focus:outline-none focus:ring-4 focus:ring-[#9a1b2f]/10">{{ old('remarks', $payment->remarks) }}</textarea>
                        @error('remarks')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                    </label>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-[#efe3e5] pt-5 sm:flex-row sm:justify-end">
                    <a href="{{ route('payments.index') }}" class="rounded-xl border border-[#7a1424] px-5 py-3 text-center text-sm font-bold text-[#7a1424] hover:bg-[#fdf4f5]">ត្រឡប់</a>
                    <button type="submit" class="rounded-xl bg-gradient-to-r from-[#f0c24a] to-[#d9a521] px-5 py-3 text-sm font-bold text-[#3b0a12]">
                        {{ $isEditing ? 'រក្សាទុកការកែប្រែ' : 'រក្សាទុកការបង់ប្រាក់' }}
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
