@extends('layouts.app')

@section('content')
<style>
    :root {
        --m-900: #3b0a12; --m-800: #5a0f1b; --m-700: #7a1424; --m-600: #9a1b2f;
        --m-100: #fbe9ec; --m-50: #fdf4f5;
        --gold: #d9a521; --gold-dark: #a97c0f; --gold-soft: #fdf6e0;
    }

    .font-display {
        font-family: 'Noto Serif Khmer', 'Khmer OS Battambang', serif;
    }

    .page-bg { background: #faf6f6; }

    .brand-hero {
        background: linear-gradient(120deg, var(--m-900) 0%, var(--m-800) 55%, var(--m-700) 100%);
    }

    .brand-hero::after {
        content: '';
        position: absolute;
        inset: 0;
        pointer-events: none;
        background:
            radial-gradient(circle at 88% 30%, rgba(217,165,33,.18) 0, transparent 38%),
            repeating-linear-gradient(135deg, rgba(255,255,255,.025) 0 2px, transparent 2px 14px);
    }

    .btn-gold {
        background: linear-gradient(135deg, #f0c24a, var(--gold));
        color: var(--m-900);
    }

    .btn-gold:hover {
        background: linear-gradient(135deg, #f6cf62, #e0ac28);
    }

    .btn-maroon { background: var(--m-700); color: #fff; }
    .btn-maroon:hover { background: var(--m-800); }
    .stat-card { position: relative; overflow: hidden; border: 1px solid #efe3e5; border-radius: 1rem; background: #fff; }
    .stat-card::before { position: absolute; inset: 0 0 auto; height: 4px; background: var(--bar); content: ''; }
    .form-card { position: relative; }

    .form-card::before {
        content: '';
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--m-800), var(--gold));
    }

    .field:hover:not(:focus) {
        border-color: #e3c4ca;
    }

    .field:focus { border-color: var(--m-600); box-shadow: 0 0 0 4px rgba(154,27,47,.12); background: #fff; }
    .student-filters .ca-box { width: 100%; min-width: 0; }
    .student-filters .ca-toggle { min-width: 0; height: 48px; }
    .student-filters input[type="search"] { height: 48px; }
    .student-filters .ca-toggle > span:first-child {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .th-brand { border-bottom: 2px solid var(--gold); background: var(--m-50); color: var(--m-800); }
    .row-hover:hover { background: var(--m-50); }
    .perpage-select {
        min-width: 4.5rem;
        cursor: pointer;
        border: 1.5px solid #e3c4ca;
        border-radius: .6rem;
        background: #fff;
        padding: .5rem 2rem .5rem .85rem;
        color: var(--m-800);
        font-size: .85rem;
        font-weight: 700;
    }
    .perpage-select:focus { border-color: var(--m-600); outline: none; box-shadow: 0 0 0 4px rgba(154,27,47,.12); }
    nav[role="navigation"] span[aria-current="page"] > span { border-color: var(--m-700) !important; background: var(--m-700) !important; color: #fff !important; }
    nav[role="navigation"] a:hover { color: var(--m-700) !important; }
</style>

@php
    // បង្ហាញឈ្មោះពីតារាងដែលទាក់ទង
    $text = fn ($item) => $item
        ? collect($item->getAttributes())->first(fn ($value, $key) => $value && preg_match('/(name|title)(_kh|_en)?$/', $key)) ?? $item->getKey()
        : '—';

    $fieldClass = 'field w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition';
@endphp

<div class="min-h-screen page-bg py-8">
    <div class="mx-auto max-w-9xl space-y-6 px-4 sm:px-6 lg:px-8">

        {{-- ក្បាលទំព័រ --}}
        <div class="brand-hero relative overflow-hidden rounded-2xl p-6 shadow-lg sm:p-8">

            <div class="absolute -right-10 -top-16 h-64 w-64 rounded-full border border-dashed border-[#d9a521]/40"></div>
            <div class="absolute -right-2 -top-8 h-44 w-44 rounded-full border border-[#d9a521]/30"></div>

            <div class="relative z-10 flex flex-col justify-between gap-5 sm:flex-row sm:items-center">

                <div>
                    <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-[#d9a521]/40 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wider text-[#f3d27a]">
                        <span class="h-2 w-2 rounded-full bg-[#d9a521]"></span>
                        ប្រព័ន្ធគ្រប់គ្រងនិស្សិត
                    </div>

                    <h1 class="font-display text-3xl font-bold text-white sm:text-4xl">
                        បញ្ជីនិស្សិត
                    </h1>

                    <p class="mt-2 text-sm text-rose-100/90">
                        ចំនួននិស្សិតសរុប៖ {{ number_format($totalStudents) }} នាក់
                    </p>
                </div>

                <a href="{{ route('students.create') }}"
                   class="btn-gold inline-flex items-center justify-center rounded-xl px-6 py-3 text-sm font-bold shadow-md">
                    + បន្ថែមនិស្សិតថ្មី
                </a>

            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="stat-card p-5 shadow-sm" style="--bar: var(--m-800);">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">និស្សិតសរុប</p>
                <p class="font-display mt-2 text-3xl font-bold text-[#3b0a12]">{{ number_format($totalStudents) }}</p>
            </div>
            <div class="stat-card p-5 shadow-sm" style="--bar: var(--gold);">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">លទ្ធផលតាមលក្ខខណ្ឌស្វែងរក</p>
                <p class="font-display mt-2 text-3xl font-bold text-[#3b0a12]">{{ number_format($students->total()) }}</p>
            </div>
            <div class="stat-card p-5 shadow-sm" style="--bar: #1f8a70;">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">បង្ហាញក្នុងមួយទំព័រ</p>
                <p class="font-display mt-2 text-3xl font-bold text-[#3b0a12]">{{ $perPage }}</p>
            </div>
        </div>

        {{-- ស្វែងរក និងត្រងទិន្នន័យ --}}
        <div class="rounded-2xl border border-[#efe3e5] bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center gap-2">
                <svg class="h-5 w-5 text-[#7a1424]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 21l-5.2-5.2M10 18a8 8 0 110-16 8 8 0 010 16z"/>
                </svg>
                <h2 class="font-bold text-[#3b0a12]">ស្វែងរក និងត្រងទិន្នន័យ</h2>
            </div>

            <form method="GET" action="{{ route('students.index') }}"
                  class="student-filters grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-12">

                <div class="min-w-0 lg:col-span-4">
                    <label for="student-search" class="mb-1.5 block text-xs font-semibold text-slate-600">ស្វែងរក</label>
                    <input id="student-search"
                           type="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="លេខកូដ ឈ្មោះ អ៊ីមែល ឬទូរស័ព្ទ"
                           class="{{ $fieldClass }} h-12">
                </div>

                @foreach ([
                    ['faculty_id', 'faculty_id', 'មហាវិទ្យាល័យ', 'មហាវិទ្យាល័យទាំងអស់', $faculties],
                    ['status_id', 'status_id', 'ស្ថានភាព', 'ស្ថានភាពទាំងអស់', $statuses],
                    ['home_city_id', 'city_id', 'ខេត្ត/រាជធានី', 'ខេត្ត/រាជធានីទាំងអស់', $cities],
                ] as [$name, $key, $label, $placeholder, $items])
                    <div class="min-w-0 lg:col-span-2">
                        <label for="{{ $name }}" class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $label }}</label>
                        <select id="{{ $name }}"
                                name="{{ $name }}"
                                data-search
                                aria-label="{{ $label }}"
                                class="{{ $fieldClass }}">
                            <option value="">{{ $placeholder }}</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->{$key} }}" @selected(request($name) == $item->{$key})>
                                    {{ $text($item) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endforeach

                <input type="hidden" name="per_page" value="{{ $perPage }}">

                <div class="flex min-w-0 lg:col-span-2">
                    <button type="submit" class="btn-maroon h-12 w-full rounded-xl px-4 text-sm font-semibold shadow-sm transition hover:-translate-y-0.5">
                        ស្វែងរក
                    </button>
                </div>
            </form>

            @if (request()->hasAny(['search', 'faculty_id', 'status_id', 'home_city_id']))
                <a href="{{ route('students.index') }}"
                   class="mt-3 inline-flex items-center gap-2 text-sm font-medium text-[#9a1b2f] hover:underline">
                    តម្រះលក្ខខណ្ឌស្វែងរក
                </a>
            @endif
        </div>

        {{-- តារាងបញ្ជីនិស្សិត --}}
        <div class="overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-3 border-b border-[#f3e8ea] px-5 py-5 sm:flex-row sm:items-center">
                <div>
                    <h2 class="font-display text-xl font-bold text-[#3b0a12]">បញ្ជីនិស្សិត</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        បង្ហាញ {{ $students->firstItem() ?? 0 }} ដល់ {{ $students->lastItem() ?? 0 }}
                        ក្នុងចំណោម {{ number_format($students->total()) }} នាក់
                    </p>
                </div>
                <span class="inline-flex items-center gap-2 self-start rounded-lg bg-[#fdf6e0] px-3 py-2 text-xs font-semibold text-[#a97c0f] sm:self-auto">
                    <span class="h-2 w-2 rounded-full bg-[#d9a521]"></span>
                    គ្រប់គ្រងនិស្សិត
                </span>
            </div>

            <div class="overflow-x-auto">
            <table class="min-w-[1050px] w-full text-left text-sm">

                <thead class="th-brand text-xs font-bold uppercase tracking-wider">
                    <tr>
                        @foreach ([
                            'ព័ត៌មាននិស្សិត',
                            'លេខកូដ',
                            'ភេទ',
                            'មហាវិទ្យាល័យ / ជំនាញ',
                            'ថ្នាក់ / បុគ្គលិកទទួលបន្ទុក / មុខវិជ្ជា',
                            'អាសយដ្ឋាន',
                            'ទំនាក់ទំនង',
                            'ស្ថានភាព',
                            'សកម្មភាព',
                        ] as $heading)

                            <th class="whitespace-nowrap px-5 py-4">
                                {{ $heading }}
                            </th>

                        @endforeach
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#f3e8ea] text-slate-700">

                    @forelse ($students as $student)

                        <tr class="row-hover group transition duration-200">

                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                @if ($student->photo)
                                    <img src="{{ asset('storage/' . $student->photo) }}"
                                         alt="រូបថតនិស្សិត"
                                         class="h-11 w-11 shrink-0 rounded-full border-2 border-[#d9a521]/60 object-cover">
                                @else
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#f3d27a] to-[#d9a521] font-bold text-[#3b0a12]">
                                        {{ strtoupper(substr($student->s_name_en ?: 'S', 0, 1)) }}
                                    </div>
                                @endif
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#2a1a1d] group-hover:text-[#9a1b2f]">{{ $student->s_name_en }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $student->s_name_kh ?: '—' }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span class="rounded-lg bg-[#fbe9ec] px-2.5 py-1.5 font-mono text-xs font-semibold text-[#5a0f1b]">
                                    {{ $student->student_code }}
                                </span>
                            </td>

                            <td class="px-5 py-4">{{ $text($student->gender) }}</td>

                            <td class="px-5 py-4">
                                <p>{{ $text($student->faculty) }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $text($student->major) }}</p>
                            </td>

                            <td class="px-5 py-4">
                                @forelse ($student->classes as $class)
                                    <div class="mb-2 last:mb-0">
                                        <p class="font-semibold text-[#5a0f1b]">{{ $class->class_name }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $class->staff?->staff_name_kh ?? 'មិនទាន់កំណត់បុគ្គលិកទទួលបន្ទុក' }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            មុខវិជ្ជា/ជំនាញ៖ {{ $class->major?->major_name_kh ?? '—' }}
                                        </p>
                                    </div>
                                @empty
                                    <div>
                                        <span class="text-slate-400">មិនទាន់ចាត់ថ្នាក់</span>
                                        <a href="{{ route('classes.index') }}" class="ml-2 text-xs font-semibold text-rose-700 hover:underline">
                                            ចាត់ចូលថ្នាក់
                                        </a>
                                    </div>
                                @endforelse
                            </td>

                            <td class="px-5 py-4">
                                <p>{{ $text($student->homeCity) }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $text($student->homeDistrict) }}</p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium">{{ $student->phone_number ?: '—' }}</p>
                                <p class="mt-1 max-w-[180px] truncate text-xs text-slate-400">{{ $student->email ?: '—' }}</p>
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                    {{ $text($student->status) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('students.show', $student) }}" title="មើលព័ត៌មាន"
                                       class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#e3c4ca] bg-[#fdf4f5] text-[#7a1424] transition hover:bg-[#7a1424] hover:text-white">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                            <circle cx="12" cy="12" r="3" stroke-width="2"/>
                                        </svg>
                                    </a>
                                    <a href="{{ route('students.edit', $student) }}" title="កែប្រែព័ត៌មាន"
                                       class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#ecd48a] bg-[#fdf6e0] text-[#a97c0f] transition hover:bg-[#d9a521] hover:text-[#3b0a12]">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </a>
                                    <form method="POST" action="{{ route('students.destroy', $student) }}" class="student-delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="លុបនិស្សិត" data-name="{{ $student->s_name_en }}"
                                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-500 transition hover:border-red-600 hover:bg-red-600 hover:text-white">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4h6v3m-9 0h12"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="9" class="px-5 py-16 text-center">
                                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-[#fbe9ec] text-[#9a1b2f]">
                                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M17 20h5v-2a3 3 0 00-5.196-2.004M17 20H7m10 0v-2c0-.656-.126-1.283-.354-1.854M7 20H2v-2a3 3 0 015.196-2.004M7 20v-2c0-.656.126-1.283.354-1.854m0 0a5.002 5.002 0 019.292 0"/>
                                    </svg>
                                </div>
                                <h3 class="mt-4 font-bold text-[#3b0a12]">រកមិនឃើញនិស្សិត</h3>
                                <p class="mt-1 text-sm text-slate-400">សូមកែប្រែពាក្យស្វែងរក ឬលក្ខខណ្ឌតម្រង។</p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
            </div>
        </div>

        <div class="flex flex-col gap-4 rounded-b-2xl border border-[#efe3e5] bg-[#fdf4f5] px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            <form method="GET" action="{{ route('students.index') }}" class="flex flex-wrap items-center gap-2">
                @foreach (['search', 'faculty_id', 'status_id', 'home_city_id'] as $filter)
                    @if (request()->filled($filter))
                        <input type="hidden" name="{{ $filter }}" value="{{ request($filter) }}">
                    @endif
                @endforeach

                <label for="student-per-page" class="text-xs font-medium text-slate-500">បង្ហាញ</label>
                <select name="per_page" id="student-per-page" onchange="this.form.submit()" class="perpage-select">
                    @foreach ([10, 20, 50, 100] as $number)
                        <option value="{{ $number }}" @selected($perPage === $number)>{{ $number }}</option>
                    @endforeach
                </select>
                <span class="text-xs font-medium text-slate-500">នាក់ក្នុងមួយទំព័រ</span>
            </form>

            <p class="text-xs text-slate-500">
                បង្ហាញ
                <span class="font-semibold text-[#5a0f1b]">{{ $students->firstItem() ?? 0 }}</span>
                ដល់
                <span class="font-semibold text-[#5a0f1b]">{{ $students->lastItem() ?? 0 }}</span>
                ក្នុងចំណោម
                <span class="font-semibold text-[#5a0f1b]">{{ number_format($students->total()) }}</span>
                នាក់
            </p>

            @if ($students->hasPages())
                <div>{{ $students->withQueryString()->links() }}</div>
            @endif
        </div>

        {{-- បាតទំព័រ --}}
        <div class="flex flex-col items-center justify-between gap-2 border-t border-[#e8d9dc] pt-5 sm:flex-row">
            <p class="text-xs text-slate-400">
                ប្រព័ន្ធគ្រប់គ្រងនិស្សិត
            </p>
            <p class="text-xs text-slate-400">
                បញ្ជីនិស្សិត · {{ now()->format('d M Y') }}
            </p>
        </div>

    </div>
</div>

{{-- ប្រអប់ស្វែងរកក្នុង Dropdown --}}
<script src="{{ asset('vendor/cambodia-address/cambodia-address.js') }}?v=2"></script>

<script>
    if (window.CambodiaAddress) {

        document.querySelectorAll('select[data-search]').forEach(function (select) {

            CambodiaAddress.searchable(select, {
                lang: 'en',
                maxResults: 5
            });

        });

    }

    document.querySelectorAll('.student-delete-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var studentName = form.querySelector('button').dataset.name;

            Swal.fire({
                title: 'តើអ្នកប្រាកដទេ?',
                text: 'តើអ្នកចង់លុបនិស្សិត ' + studentName + ' មែនទេ? សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ។',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#9a1b2f',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'បាទ/ចាស លុប',
                cancelButtonText: 'បោះបង់',
                reverseButtons: true,
                focusCancel: true
            }).then(function (result) {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'កំពុងលុប...',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: function () { Swal.showLoading(); }
                    });
                    form.submit();
                }
            });
        });
    });

    @if (session('success'))
        Swal.fire({
            icon: 'success',
            title: 'ជោគជ័យ!',
            text: @json(session('success')),
            confirmButtonText: 'យល់ព្រម',
            confirmButtonColor: '#7a1424',
            timer: 2500,
            timerProgressBar: true
        });
    @endif

    @if (session('error'))
        Swal.fire({
            icon: 'error',
            title: 'មិនអាចធ្វើសកម្មភាពបានទេ',
            text: @json(session('error')),
            confirmButtonText: 'យល់ព្រម',
            confirmButtonColor: '#7a1424'
        });
    @endif
</script>

@endsection