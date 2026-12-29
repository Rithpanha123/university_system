@extends('layouts.dashboard.index')

@section('title', 'user_list')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Font Awesome 6 (free) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<!-- Tailwind CSS (CDN build) -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                keyframes: {
                    fadeUp: {
                        '0%': { opacity: 0, transform: 'translateY(10px)' },
                        '100%': { opacity: 1, transform: 'translateY(0)' },
                    },
                    popIn: {
                        '0%': { opacity: 0, transform: 'scale(0.9)' },
                        '100%': { opacity: 1, transform: 'scale(1)' },
                    },
                },
                animation: {
                    'fade-up': 'fadeUp 0.45s ease-out both',
                    'pop-in': 'popIn 0.4s ease-out both',
                },
            },
        },
    };
</script>
<!-- Google Font (Inter) as latin fallback -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
<style>
    @font-face {
        font-family: 'Kh Battambang';
        src: url('{{ asset('fonts/Kh-Battambang.ttf') }}') format('truetype');
        font-weight: normal;
        font-style: normal;
        font-display: swap;
    }

    * { font-family: 'Kh Battambang', 'Inter', sans-serif; }
    .fas, .far, .fa { font-family: 'Kh Battambang', 'Font Awesome 5 Free' !important; }

    :root {
        --m-900: #3b0a12; --m-800: #5a0f1b; --m-700: #7a1424; --m-600: #9a1b2f;
        --m-100: #fbe9ec; --m-50: #fdf4f5;
        --gold: #d9a521; --gold-dark: #a97c0f; --gold-soft: #fdf6e0;
    }
    
    .page-bg { background: #faf6f6; }
    .brand-hero { background: linear-gradient(120deg, var(--m-900) 0%, var(--m-800) 55%, var(--m-700) 100%); }
    .brand-hero::after {
        content: ''; position: absolute; inset: 0; pointer-events: none;
        background:
            radial-gradient(circle at 88% 30%, rgba(217,165,33,.18) 0, transparent 38%),
            repeating-linear-gradient(135deg, rgba(255,255,255,.025) 0 2px, transparent 2px 14px);
    }
    .btn-gold { background: linear-gradient(135deg, #f0c24a, var(--gold)); color: var(--m-900); }
    .btn-gold:hover { background: linear-gradient(135deg, #f6cf62, #e0ac28); }
    .form-card { position: relative; }
    .form-card::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: linear-gradient(90deg, var(--m-800), var(--gold)); }
    .field:focus { border-color: var(--m-600); box-shadow: 0 0 0 4px rgba(154,27,47,.12); background: #fff; }
    .field:hover:not(:focus) { border-color: #e3c4ca; }

    ::-webkit-scrollbar { height: 8px; width: 8px; }
    ::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 9999px; }

    @media (prefers-reduced-motion: reduce) {
        * { animation: none !important; transition: none !important; }
    }
</style>

@php
    $perPage = $perPage ?? 10;
@endphp

<div class="page-bg rounded-2xl p-4 sm:p-6">
    <div class="space-y-6">

        {{-- HEADER --}}
        <div class="brand-hero relative overflow-hidden rounded-2xl p-6 shadow-lg sm:p-8">
            <div class="absolute -right-10 -top-16 h-64 w-64 rounded-full border border-dashed border-[#d9a521]/40"></div>
            <div class="absolute -right-2 -top-8 h-44 w-44 rounded-full border border-[#d9a521]/30"></div>
            <div class="absolute bottom-6 right-24 h-5 w-5 rounded-full bg-[#d9a521]/70"></div>

            <div class="relative z-10 flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                <div>
                    <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-[#d9a521]/40 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wider text-[#f3d27a]">
                        <span class="h-2 w-2 rounded-full bg-[#d9a521]"></span>
                        USER MANAGEMENT
                    </div>
                    <h1 class="font-display text-3xl font-bold text-white sm:text-4xl">អ្នកប្រើប្រាស់</h1>
                    <p class="mt-2 text-sm text-rose-100/90">គ្រប់គ្រងគណនី តួនាទី និងសិទ្ធិចូលប្រើ · សរុប {{ number_format($users->total()) }} នាក់</p>
                </div>

                <a href="{{ route('admin.users.create') }}"
                   class="btn-gold inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3 text-sm font-bold shadow-md">
                    <i class="fas fa-plus text-xs"></i> បន្ថែមអ្នកប្រើប្រាស់
                </a>
            </div>
        </div>

        {{-- SEARCH --}}
        <form method="GET" action="{{ route('admin.users.index') }}"
              class="form-card flex flex-col gap-3 overflow-hidden rounded-2xl border border-[#efe3e5] bg-white p-4 pt-5 shadow-sm sm:flex-row">
            <input type="hidden" name="per_page" value="{{ $perPage }}">

            <div class="relative flex-1">
                <i class="fas fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="ស្វែងរកតាមឈ្មោះ ឬអ៊ីមែល..."
                       class="field w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-10 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn-gold flex-1 rounded-xl px-6 py-3 text-sm font-bold sm:flex-none">ស្វែងរក</button>
                <a href="{{ route('admin.users.index') }}"
                   class="inline-flex items-center justify-center rounded-xl border border-[#e3c4ca] px-5 py-3 text-sm font-semibold text-[#7a1424] hover:bg-[#fdf4f5]">កំណត់ឡើងវិញ</a>
            </div>
        </form>

        {{-- LIST --}}
        <div class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">

            @if ($users->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full table-auto text-left text-sm">
                        <thead class="border-b-2 border-[#d9a521] bg-[#fdf4f5] text-[#5a0f1b]">
                            <tr>
                                @foreach (['អ្នកប្រើ', 'អ៊ីមែល', 'ភេទ', 'តួនាទី', 'ស្ថានភាព', 'ចូលចុងក្រោយ', 'បង្កើតនៅ'] as $heading)
                                    <th class="whitespace-nowrap px-4 py-4 text-xs font-bold tracking-wide">{{ $heading }}</th>
                                @endforeach
                                <th class="whitespace-nowrap px-4 py-4 text-right text-xs font-bold tracking-wide">សកម្មភាព</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach ($users as $index => $user)
                                <tr class="animate-fade-up transition-colors duration-150 hover:bg-[#fdf4f5]"
                                    style="animation-delay: {{ 80 + min($index, 12) * 40 }}ms">

                                    <td class="whitespace-nowrap px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            @if ($user->profile_picture)
                                                <img src="{{ asset('storage/' . $user->profile_picture) }}" alt="{{ $user->username }}"
                                                     class="h-10 w-10 shrink-0 rounded-full border-2 border-[#d9a521]/60 object-cover">
                                            @else
                                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#f3d27a] to-[#d9a521] text-xs font-bold text-[#3b0a12]">
                                                    {{ strtoupper(mb_substr($user->username ?? 'U', 0, 2)) }}
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="truncate font-bold text-[#2a1a1d]">{{ $user->username }}</p>
                                                <p class="text-xs text-slate-400">ID {{ $user->user_id }}</p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        <a href="mailto:{{ $user->email }}" class="text-slate-600 hover:text-[#7a1424] hover:underline">{{ $user->email }}</a>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">{{ $user->gender->gender_name ?? '—' }}</td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="inline-flex items-center rounded-full bg-[#fbe9ec] px-2.5 py-1 text-xs font-semibold text-[#7a1424] ring-1 ring-inset ring-[#e3c4ca]">
                                            {{ $user->role->role_name ?? 'N/A' }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($user->is_active)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span> សកម្ម
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                                <span class="h-1.5 w-1.5 rounded-full bg-rose-400"></span> អសកម្ម
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-slate-500">
                                        @if ($user->last_login)
                                            {{ \Carbon\Carbon::parse($user->last_login)->format('d/m/Y H:i') }}
                                        @else
                                            <span class="text-slate-300">មិនទាន់ចូល</span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-slate-500">
                                        {{ $user->created_at ? $user->created_at->format('d/m/Y') : '—' }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a href="{{ route('admin.users.edit', $user->user_id) }}" title="កែប្រែ"
                                               class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#fdf6e0] text-[#a97c0f] transition hover:bg-[#d9a521] hover:text-[#3b0a12]">
                                                <i class="fas fa-pen text-xs"></i>
                                            </a>
                                            <form action="{{ route('admin.users.destroy', $user->user_id) }}" method="POST" class="delete-form"
                                                  data-name="{{ $user->username }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="លុប"
                                                        class="delete-btn flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-500 transition hover:bg-rose-600 hover:text-white">
                                                    <i class="fas fa-trash text-xs"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- FOOTER: count, per page, pagination --}}
                <div class="flex flex-col items-center justify-between gap-4 border-t border-[#f3e8ea] bg-[#fdf4f5]/60 px-6 py-4 lg:flex-row">
                    <div class="flex flex-col items-center gap-3 sm:flex-row sm:gap-5">
                        <p class="text-xs text-slate-500">
                            បង្ហាញ <span class="font-bold text-[#5a0f1b]">{{ $users->firstItem() ?? 0 }}</span>
                            ដល់ <span class="font-bold text-[#5a0f1b]">{{ $users->lastItem() ?? 0 }}</span>
                            ក្នុងចំណោម <span class="font-bold text-[#5a0f1b]">{{ $users->total() }}</span> នាក់
                        </p>

                        <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-center gap-2">
                            @if (request('search'))
                                <input type="hidden" name="search" value="{{ request('search') }}">
                            @endif
                            <label for="per_page" class="text-xs text-slate-500">បង្ហាញ</label>
                            <select name="per_page" id="per_page" onchange="this.form.submit()"
                                    class="cursor-pointer rounded-lg border border-[#e3c4ca] bg-white px-2 py-1.5 text-xs font-semibold text-[#5a0f1b] outline-none focus:border-[#9a1b2f]">
                                <option value="10" @selected($perPage == 10)>10</option>
                                <option value="20" @selected($perPage == 20)>20</option>
                                <option value="30" @selected($perPage == 30)>30</option>
                                <option value="all" @selected($perPage === 'all')>ទាំងអស់</option>
                            </select>
                        </form>
                    </div>

                    @php
                        $current = $users->currentPage();
                        $last = $users->lastPage();
                        $pageClass = 'rounded-lg border border-[#e3c4ca] bg-white px-3 py-1.5 text-xs font-semibold text-[#7a1424] transition hover:bg-[#fdf4f5]';
                        $offClass = 'cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-400';
                    @endphp

                    @if ($last > 1)
                        <nav class="flex flex-wrap items-center justify-center gap-1" aria-label="Pagination">
                            @if ($users->onFirstPage())
                                <span class="{{ $offClass }}">‹ មុន</span>
                            @else
                                <a href="{{ $users->previousPageUrl() }}" class="{{ $pageClass }}">‹ មុន</a>
                            @endif

                            @php $dots = false; @endphp
                            @foreach ($users->getUrlRange(1, $last) as $page => $url)
                                @if ($page == 1 || $page == $last || abs($page - $current) <= 1)
                                    @php $dots = false; @endphp
                                    @if ($page == $current)
                                        <span class="rounded-lg bg-[#7a1424] px-3 py-1.5 text-xs font-bold text-white">{{ $page }}</span>
                                    @else
                                        <a href="{{ $url }}" class="{{ $pageClass }}">{{ $page }}</a>
                                    @endif
                                @elseif (! $dots)
                                    @php $dots = true; @endphp
                                    <span class="px-1 text-slate-400">…</span>
                                @endif
                            @endforeach

                            @if ($users->hasMorePages())
                                <a href="{{ $users->nextPageUrl() }}" class="{{ $pageClass }}">បន្ទាប់ ›</a>
                            @else
                                <span class="{{ $offClass }}">បន្ទាប់ ›</span>
                            @endif
                        </nav>
                    @endif
                </div>
            @else
                {{-- EMPTY --}}
                <div class="flex flex-col items-center justify-center px-6 py-20 text-center">
                    <div class="animate-pop-in mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-[#fdf6e0] text-[#a97c0f]">
                        <i class="fas fa-users text-lg"></i>
                    </div>
                    <h3 class="text-sm font-bold text-[#3b0a12]">មិនទាន់មានអ្នកប្រើប្រាស់ទេ</h3>
                    <p class="mt-1 max-w-xs text-sm text-slate-500">គណនីថ្មីដែលអ្នកបន្ថែមនឹងបង្ហាញនៅទីនេះ។</p>
                    <a href="{{ route('admin.users.create') }}"
                       class="btn-gold mt-5 inline-flex items-center gap-2 rounded-xl px-6 py-3 text-sm font-bold shadow-md">
                        <i class="fas fa-plus text-xs"></i> បន្ថែមអ្នកប្រើប្រាស់
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
    // confirm before deleting a user
    document.querySelectorAll('.delete-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.ok) return;
            e.preventDefault();

            Swal.fire({
                icon: 'warning',
                title: 'លុបអ្នកប្រើប្រាស់នេះ?',
                text: form.dataset.name ? 'គណនី «' + form.dataset.name + '» នឹងត្រូវលុប។' : 'សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ។',
                showCancelButton: true,
                confirmButtonText: 'លុប',
                cancelButtonText: 'បោះបង់',
                confirmButtonColor: '#9a1b2f',
                cancelButtonColor: '#64748b',
                reverseButtons: true,
                focusCancel: true
            }).then(function (result) {
                if (!result.isConfirmed) return;
                form.dataset.ok = '1';
                form.submit();
            });
        });
    });
</script>

@if (session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Swal.fire({
                icon: 'success',
                title: 'ជោគជ័យ!',
                text: @json(session('success')),
                confirmButtonText: 'យល់ព្រម',
                confirmButtonColor: '#7a1424',
                timer: 2500,
                timerProgressBar: true,
            });
        });
    </script>
@endif
@endsection