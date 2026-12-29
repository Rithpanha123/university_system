@extends('layouts.app')

@section('title', 'ការបង់ប្រាក់')

@section('content')
<div class="min-h-screen bg-[#faf6f6] px-4 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-8xl space-y-6">
        <header class="flex flex-col justify-between gap-4 rounded-2xl bg-gradient-to-r from-[#3b0a12] via-[#5a0f1b] to-[#7a1424] p-6 text-white shadow-lg sm:flex-row sm:items-center">
            <div>
                <p class="text-sm text-amber-200">ហិរញ្ញវត្ថុ · និស្សិត</p>
                <h1 class="mt-2 text-2xl font-bold">បញ្ជីការបង់ប្រាក់</h1>
            </div>
            <a href="{{ route('payments.create') }}" class="rounded-xl bg-gradient-to-r from-[#f0c24a] to-[#d9a521] px-5 py-3 text-center text-sm font-bold text-[#3b0a12]">
                + បញ្ចូលការបង់ប្រាក់
            </a>
        </header>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif

        <form method="GET" action="{{ route('payments.index') }}" class="flex flex-col gap-3 rounded-2xl border border-[#efe3e5] bg-white p-4 shadow-sm sm:flex-row">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="ស្វែងរកលេខបង្កាន់ដៃ ឬនិស្សិត"
                   class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm focus:border-[#9a1b2f] focus:outline-none focus:ring-4 focus:ring-[#9a1b2f]/10">
            <button type="submit" class="rounded-xl bg-[#7a1424] px-5 py-3 text-sm font-bold text-white">ស្វែងរក</button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">
            <div class="h-1 bg-gradient-to-r from-[#5a0f1b] to-[#d9a521]"></div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[68rem] text-left text-sm">
                    <thead class="border-b-2 border-[#d9a521] bg-[#fdf4f5] text-[#5a0f1b]">
                        <tr>
                            <th class="px-4 py-3">លេខបង្កាន់ដៃ</th>
                            <th class="px-4 py-3">និស្សិត</th>
                            <th class="px-4 py-3">វិក្កយបត្រ</th>
                            <th class="px-4 py-3">ចំនួនប្រាក់</th>
                            <th class="px-4 py-3">កាលបរិច្ឆេទ</th>
                            <th class="px-4 py-3">វិធីបង់</th>
                            <th class="px-4 py-3 text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f3e8ea]">
                        @forelse ($payments as $payment)
                            <tr class="hover:bg-[#fdf4f5]">
                                <td class="whitespace-nowrap px-4 py-3 font-mono font-bold text-[#5a0f1b]">{{ $payment->receipt_number }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[#3b0a12]">{{ $payment->student?->s_name_kh ?: $payment->student?->s_name_en ?: '—' }}</div>
                                    <div class="text-xs text-slate-500">{{ $payment->student?->student_code }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $payment->invoice?->invoice_number ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold tabular-nums">{{ number_format((float) $payment->paid_amount, 2) }} {{ $payment->moneyType?->money_type_name }}</td>
                                <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $payment->payment_date?->format('d/m/Y H:i') ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $payment->paymentMethod?->payment_method_name ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="{{ route('payments.edit', $payment) }}" class="inline-flex rounded-lg bg-[#fdf6e0] px-3 py-2 text-xs font-bold text-[#7a5a0a] hover:bg-[#d9a521] hover:text-white">កែប្រែ</a>
                                    <form action="{{ route('payments.destroy', $payment) }}" method="POST" class="inline"
                                          data-delete-form data-item="បង្កាន់ដៃ {{ $payment->receipt_number }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-600 hover:text-white">លុប</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-slate-500">មិនទាន់មានការបង់ប្រាក់ទេ។</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#efe3e5] p-4">{{ $payments->links() }}</div>
        </section>
    </div>
</div>
@endsection
