@extends('layouts.app')

@section('title', 'សិទ្ធិផ្ទាល់ខ្លួន · User permissions')

@section('content')
@php
    $actionLabels = ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete'];
    $grouped = [];
    foreach ($features as $key => $feature) {
        $grouped[$feature['group'] ?? 'Other'][$key] = $feature;
    }
@endphp

<div class="min-h-screen bg-[#faf6f6] px-4 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-6xl space-y-6">

        <header class="rounded-2xl bg-gradient-to-r from-[#3b0a12] via-[#5a0f1b] to-[#7a1424] p-6 text-white shadow-lg">
            <p class="text-sm text-amber-200">Permission Panel · សិទ្ធិផ្ទាល់ខ្លួន</p>
            <h1 class="mt-2 text-2xl font-bold">{{ $user->username }} <span class="text-base font-normal text-amber-100/80">({{ $user->role?->role_name ?? '—' }})</span></h1>
            <p class="mt-1 text-xs text-amber-100/80">{{ $user->email }} — ធីក «Override» ដើម្បីបញ្ជាក់សិទ្ធិផ្ទាល់ខ្លួន (tick Override to apply a personal permission instead of the role).</p>
        </header>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.permissions.index') }}" class="rounded-xl border border-[#efe3e5] bg-white px-4 py-2 text-sm font-bold text-[#5a0f1b]">← ត្រឡប់ / Back to matrix</a>
        </div>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">
            <div class="h-1 bg-gradient-to-r from-[#5a0f1b] to-[#d9a521]"></div>
            <form method="POST" action="{{ route('admin.permissions.user.save', ['user' => $user->user_id]) }}" class="p-5 sm:p-6">
                @csrf
                @method('PUT')

                <div class="max-h-[36rem] overflow-auto rounded-xl border border-[#efe3e5]">
                    <table class="w-full min-w-[52rem] text-left text-sm">
                        <thead class="sticky top-0 bg-rose-50 text-[#5a0f1b]">
                            <tr>
                                <th class="border-b-2 border-[#d9a521] px-3 py-2">មុខងារ / Feature</th>
                                <th class="border-b-2 border-[#d9a521] px-3 py-2 text-center">Override</th>
                                @foreach ($actions as $action)
                                    <th class="border-b-2 border-[#d9a521] px-3 py-2 text-center">{{ $actionLabels[$action] }}</th>
                                @endforeach
                                <th class="border-b-2 border-[#d9a521] px-3 py-2 text-center">Role</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-rose-100">
                            @foreach ($grouped as $groupName => $groupFeatures)
                                <tr class="bg-[#fdf4f5]">
                                    <td colspan="7" class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-[#7a1424]">{{ $groupName }}</td>
                                </tr>
                                @foreach ($groupFeatures as $featureKey => $feature)
                                    @php
                                        $override = $overrides[$featureKey] ?? null;
                                        $enabled = $override !== null;
                                        $roleRow = $roleMatrix[$featureKey] ?? [];
                                    @endphp
                                    <tr>
                                        <td class="px-3 py-2">
                                            <span class="font-semibold text-[#3b0a12]">{{ $feature['label'] ?? $featureKey }}</span>
                                            <span class="block font-mono text-[10px] text-slate-400">{{ $featureKey }}</span>
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <input type="checkbox" class="accent-[#7a1424]" name="overrides[{{ $featureKey }}][enabled]" value="1" @checked($enabled)>
                                        </td>
                                        @foreach ($actions as $action)
                                            <td class="px-3 py-2 text-center">
                                                <input type="checkbox" class="accent-[#7a1424]"
                                                       name="overrides[{{ $featureKey }}][{{ $action }}]" value="1"
                                                       @checked($override ? ! empty($override[$action]) : false)
                                                       aria-label="{{ $featureKey }} · {{ $action }}">
                                            </td>
                                        @endforeach
                                        <td class="px-3 py-2 text-center text-[11px] text-slate-500">
                                            {{ ! empty($roleRow['view']) ? 'V' : '·' }}{{ ! empty($roleRow['create']) ? 'C' : '·' }}{{ ! empty($roleRow['edit']) ? 'E' : '·' }}{{ ! empty($roleRow['delete']) ? 'D' : '·' }}
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <button type="submit" class="mt-4 rounded-xl bg-gradient-to-r from-[#f0c24a] to-[#d9a521] px-6 py-3 text-sm font-bold text-[#3b0a12] shadow-md">
                    រក្សាទុក (Save overrides)
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
