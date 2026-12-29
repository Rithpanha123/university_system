@extends('layouts.app')

@section('title', 'សិទ្ធិចូលប្រើរបស់និស្សិត · Student access')

@section('content')
@php
    $reasonLabels = [
        'paid' => 'បង់ប្រាក់រួច (Paid)',
        'grace' => 'ថ្ងៃអនុគ្រោះ (Grace)',
        'grant' => 'សិទ្ធិបណ្តោះអាសន្ន (Temporary)',
        'none' => 'មិនទាន់បង់ប្រាក់ (Not paid)',
        'not_configured' => 'មិនទាន់កំណត់ឆមាស',
    ];
@endphp

<div class="min-h-screen bg-[#faf6f6] px-4 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-6xl space-y-6">

        <header class="rounded-2xl bg-gradient-to-r from-[#3b0a12] via-[#5a0f1b] to-[#7a1424] p-6 text-white shadow-lg">
            <p class="text-sm text-amber-200">រដ្ឋបាល · សិទ្ធិចូលប្រើ</p>
            <h1 class="mt-2 text-2xl font-bold">សិទ្ធិចូលប្រើរបស់និស្សិត (Student access & temporary grants)</h1>
            <p class="mt-1 text-xs text-amber-100/80">
                @if ($academicYear) ឆ្នាំសិក្សា {{ $academicYear }} · @endif
                ថ្ងៃអនុគ្រោះ {{ $graceDays }} ថ្ងៃ · រំលឹកមុន {{ $reminderDays }} ថ្ងៃ ·
                ការផ្តល់សិទ្ធិបណ្តោះអាសន្នត្រូវកត់ត្រាក្នុង audit log។
            </p>
        </header>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('admin.access.index') }}" class="flex gap-2 rounded-2xl border border-[#efe3e5] bg-white p-4 shadow-sm">
            <input type="search" name="search" value="{{ $search }}" placeholder="ស្វែងរក ឈ្មោះ / កូដ / អ៊ីមែល..."
                   class="flex-1 rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
            <button type="submit" class="rounded-xl bg-[#5a0f1b] px-5 py-2.5 text-sm font-bold text-white">ស្វែងរក</button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">
            <div class="h-1 bg-gradient-to-r from-[#5a0f1b] to-[#d9a521]"></div>
            <div class="overflow-x-auto p-5 sm:p-6">
                <table class="w-full min-w-[60rem] text-left text-sm">
                    <thead class="border-b-2 border-[#d9a521] bg-rose-50 text-[#5a0f1b]">
                        <tr>
                            <th class="px-3 py-2">និស្សិត / Student</th>
                            <th class="px-3 py-2">ស្ថានភាព / Access</th>
                            <th class="px-3 py-2">សិទ្ធិបណ្តោះអាសន្ន / Temporary access</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-100">
                        @forelse ($students as $student)
                            @php $status = $statuses[$student->student_id] ?? null; @endphp
                            <tr>
                                <td class="px-3 py-3 align-top">
                                    <p class="font-semibold text-[#3b0a12]">{{ $student->s_name_kh ?: ($student->s_name_en ?: '—') }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $student->student_code }} · {{ $student->email ?: '—' }}</p>
                                </td>
                                <td class="px-3 py-3 align-top text-xs">
                                    @if ($status)
                                        @if ($status['active'])
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-bold text-emerald-800">✓ Active</span>
                                        @else
                                            <span class="rounded-full bg-rose-100 px-2.5 py-0.5 font-bold text-rose-800">🔒 Locked</span>
                                        @endif
                                        <p class="mt-1 text-slate-600">{{ $reasonLabels[$status['reason']] ?? $status['reason'] }}</p>
                                        @if ($status['expires_on'])
                                            <p class="text-slate-500">ផុតកំណត់ {{ $status['expires_on']->format('d/m/Y') }}</p>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-3 py-3 align-top">@include('layouts.admin._access-grant-form', ['student' => $student, 'grantsForStudent' => $grants[$student->student_id] ?? collect()])</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-3 py-10 text-center text-slate-500">មិនមាននិស្សិតទេ។</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div>{{ $students->links() }}</div>
    </div>
</div>
@endsection
