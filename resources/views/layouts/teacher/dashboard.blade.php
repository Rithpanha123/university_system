@extends('layouts.teacher.index')

@section('title', 'Dashboard')

@section('content')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap');

    .font-display { font-family: 'Fraunces', 'Kh Battambang', serif; font-optical-sizing: auto; }

    .seal-ring {
        stroke-dasharray: 4 6;
        animation: spin 40s linear infinite;
        transform-origin: center;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    .stat-card { position: relative; overflow: hidden; }
    .stat-card::before {
        content: '';
        position: absolute; top: 0; left: 0; right: 0; height: 3px;
        background: var(--accent-color, #4E0C0E);
    }

    /* ---- Teacher walk-in mascot / icon animation ---- */
    .teacher-walk {
        opacity: 0;
        transform: translateX(-26px);
        animation: walkIn 0.65s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        animation-delay: 0.1s;
    }
    @keyframes walkIn {
        0%   { opacity: 0; transform: translateX(-26px) translateY(0); }
        60%  { opacity: 1; }
        100% { opacity: 1; transform: translateX(0) translateY(0); }
    }
    .teacher-walk .leg-back,
    .teacher-walk .leg-front {
        transform-origin: 20px 34px;
        animation: legSwing 0.32s ease-in-out 4;
        animation-delay: 0.1s;
    }
    .teacher-walk .leg-front { animation-delay: 0.26s; }
    @keyframes legSwing {
        0%, 100% { transform: rotate(0deg); }
        50%      { transform: rotate(14deg); }
    }
    .teacher-walk .arm-wave {
        transform-origin: 27px 18px;
        animation: wave 0.5s ease-in-out 2;
        animation-delay: 0.85s;
    }
    @keyframes wave {
        0%, 100% { transform: rotate(0deg); }
        50%      { transform: rotate(-22deg); }
    }

    @media (prefers-reduced-motion: reduce) {
        .seal-ring { animation: none; }
        .teacher-walk, .teacher-walk .leg-back,
        .teacher-walk .leg-front, .teacher-walk .arm-wave {
            animation: none; opacity: 1; transform: none;
        }
    }
</style>

<div class="max-w-10xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

    <!-- Hero Banner with University Theme Colors -->
    <div class="relative overflow-hidden rounded-2xl mb-8 shadow-lg"
         style="background: linear-gradient(135deg, #320708 0%, #4E0C0E 55%, #661216 100%);">

        <!-- Decorative seal motif -->
        <svg class="absolute -right-6 -top-10 w-48 h-48 opacity-[0.18] hidden sm:block pointer-events-none" viewBox="0 0 200 200" fill="none">
            <circle class="seal-ring" cx="100" cy="100" r="90" stroke="#D8A93A" stroke-width="2"/>
            <circle cx="100" cy="100" r="68" stroke="#D8A93A" stroke-width="1"/>
            <circle cx="100" cy="100" r="10" fill="#D8A93A"/>
        </svg>

        <div class="relative px-7 py-8 sm:px-10 sm:py-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            
            <div class="flex items-center gap-5">
                <div class="p-3.5 bg-white/10 backdrop-blur-md rounded-2xl border border-white/10 shadow-inner shrink-0">
                    <svg class="teacher-walk shrink-0 text-[#D8A93A]" width="48" height="48" viewBox="0 0 44 48" fill="none"
                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <!-- briefcase -->
                        <rect x="9" y="20" width="8" height="11" rx="1.5"/>
                        <path d="M11 20V18C11 17.4477 11.4477 17 12 17H14C14.5523 17 15 17.4477 15 18V20"/>
                        <!-- head -->
                        <circle cx="26" cy="10" r="5.5"/>
                        <!-- body -->
                        <line x1="26" y1="15.5" x2="25" y2="30"/>
                        <!-- back leg -->
                        <line class="leg-back" x1="25" y1="30" x2="18" y2="42"/>
                        <!-- front leg -->
                        <line class="leg-front" x1="25" y1="30" x2="31" y2="42"/>
                        <!-- waving arm -->
                        <line class="arm-wave" x1="25.5" y1="18" x2="16" y2="23"/>
                    </svg>
                </div>

                <div>
                    @php
                        $hour = now()->hour;
                        $greeting = $hour < 12 ? 'អរុណសួស្តី' : ($hour < 18 ? 'ទិវាសួស្តី' : 'សាយណ្ហសួស្តី');
                        $name = auth()->user()->name ?? (auth()->user()->username ?? 'លោកគ្រូ/អ្នកគ្រូ');
                    @endphp

                    <p class="text-xs font-medium tracking-widest uppercase text-[#D8A93A] mb-1">
                        {{ $greeting }}, {{ $name }} 👨‍🏫
                    </p>

                    <h1 class="font-display text-2xl sm:text-3xl font-semibold text-white tracking-tight">
                        សាកលវិទ្យាល័យ សម្ដេចព្រះមហាសង្ឃរាជ ប៊ួរគ្រី
                    </h1>
                    
                    <p class="text-xs sm:text-sm text-slate-300 mt-2">
                        {{ now()->translatedFormat('l, d F Y') }} • ឆ្នាំសិក្សា ២០២៥ - ២០២៦
                    </p>
                </div>
            </div>

            <div class="hidden lg:flex items-center gap-3 bg-white/5 border border-white/10 px-5 py-3 rounded-2xl backdrop-blur-sm">
                <div class="text-right">
                    <div class="text-[11px] text-[#D8A93A] font-medium uppercase tracking-wider">តួនាទី</div>
                    <div class="text-sm font-semibold text-white">សាស្ត្រាចារ្យបង្រៀន</div>
                </div>
                <div class="h-8 w-[1px] bg-white/10"></div>
                <div class="p-2.5 bg-[#D8A93A]/20 text-[#D8A93A] rounded-xl">
                    <i class="fas fa-chalkboard-teacher text-lg"></i>
                </div>
            </div>

        </div>
    </div>

    <!-- Stats Grid Overview for Teachers -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Assigned Subjects -->
        <div class="stat-card bg-white border border-slate-200 rounded-2xl shadow-sm p-5 hover:-translate-y-1 hover:shadow-lg transition-all duration-300" style="--accent-color:#4E0C0E;">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wide">មុខវិជ្ជាទទួលខុសត្រូវ</span>
                <div class="w-9 h-9 rounded-lg flex items-center justify-center bg-[#4E0C0E]/10">
                    <i class="fas fa-book text-sm text-[#4E0C0E]"></i>
                </div>
            </div>
            <p class="font-display text-3xl font-semibold text-slate-900 counter" data-target="4">0</p>
        </div>

        <!-- Card 2: Total Students -->
        <div class="stat-card bg-white border border-slate-200 rounded-2xl shadow-sm p-5 hover:-translate-y-1 hover:shadow-lg transition-all duration-300" style="--accent-color:#D8A93A;">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wide">និស្សិតសរុបក្នុងបន្ទប់</span>
                <div class="w-9 h-9 rounded-lg flex items-center justify-center bg-[#D8A93A]/15">
                    <i class="fas fa-user-graduate text-sm text-[#B8860B]"></i>
                </div>
            </div>
            <p class="font-display text-3xl font-semibold text-slate-900 counter" data-target="125">0</p>
        </div>

        <!-- Card 3: Classes Today -->
        <div class="stat-card bg-white border border-slate-200 rounded-2xl shadow-sm p-5 hover:-translate-y-1 hover:shadow-lg transition-all duration-300" style="--accent-color:#2F8F86;">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wide">ម៉ោងបង្រៀនថ្ងៃនេះ</span>
                <div class="w-9 h-9 rounded-lg flex items-center justify-center bg-[#2F8F86]/10">
                    <i class="fas fa-calendar-alt text-sm text-[#2F8F86]"></i>
                </div>
            </div>
            <p class="font-display text-3xl font-semibold text-slate-900 counter" data-target="2">0</p>
        </div>

        <!-- Card 4: Pending Grades Input -->
        <div class="stat-card bg-white border border-slate-200 rounded-2xl shadow-sm p-5 hover:-translate-y-1 hover:shadow-lg transition-all duration-300" style="--accent-color:#C1554A;">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wide">ត្រូវបញ្ចូលពិន្ទុ</span>
                <div class="w-9 h-9 rounded-lg flex items-center justify-center bg-[#C1554A]/10">
                    <i class="fas fa-file-invoice text-sm text-[#C1554A]"></i>
                </div>
            </div>
            <p class="font-display text-3xl font-semibold text-slate-900 counter" data-target="1">0</p>
        </div>
    </div>

    <!-- Content Sections Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left 2 Columns: Quick Actions & Teaching Schedule -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Quick Actions Banner -->
            <div class="p-6 rounded-2xl text-white shadow-md flex flex-col sm:flex-row items-center justify-between gap-4"
                 style="background: linear-gradient(135deg, #4E0C0E 0%, #661216 100%);">
                <div>
                    <h3 class="text-lg font-bold">ពិន្ទុនិស្សិត (គ្រប់គ្រងពិន្ទុ)</h3>
                    <p class="text-amber-100/80 text-sm mt-1">លោកគ្រូ/អ្នកគ្រូអាចបញ្ចូលពិន្ទុប្រចាំឆមាស ឬឆែកមើលបញ្ជីឈ្មោះនិស្សិតទីនេះ។</p>
                </div>
                <a href="#" class="px-5 py-2.5 bg-[#D8A93A] text-slate-900 hover:bg-[#e4b545] font-semibold text-sm rounded-xl shadow transition-colors shrink-0">
                    បញ្ចូលពិន្ទុថ្មី
                </a>
            </div>

            <!-- Today's Teaching Schedule -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
                        <i class="fas fa-chalkboard text-[#4E0C0E]"></i> កាលវិភាគបង្រៀនថ្ងៃនេះ
                    </h3>
                    <span class="text-xs font-medium text-slate-500 bg-slate-100 px-3 py-1 rounded-full">
                        {{ now()->locale('km')->isoFormat('dddd, D MMMM YYYY') }}
                    </span>
                </div>

                <div class="space-y-3">
                    <!-- Schedule Item 1 -->
                    <div class="flex items-center justify-between p-4 bg-slate-50 rounded-xl border border-slate-100 hover:border-[#4E0C0E]/30 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-[#4E0C0E]/10 text-[#4E0C0E] font-bold rounded-xl flex items-center justify-center text-sm">
                                08:00
                            </div>
                            <div>
                                <h4 class="font-semibold text-slate-900 text-sm">Web Development Frameworks</h4>
                                <p class="text-xs text-slate-500 mt-0.5">ឆ្នាំទី៣ ជំនាន់ទី៥ • បន្ទប់ ៣០២ (និស្សិត ៤៥ នាក់)</p>
                            </div>
                        </div>
                        <span class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-100 px-2.5 py-1 rounded-lg">ពេលព្រឹក</span>
                    </div>

                    <!-- Schedule Item 2 -->
                    <div class="flex items-center justify-between p-4 bg-slate-50 rounded-xl border border-slate-100 hover:border-[#4E0C0E]/30 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-amber-500/10 text-amber-700 font-bold rounded-xl flex items-center justify-center text-sm">
                                02:00
                            </div>
                            <div>
                                <h4 class="font-semibold text-slate-900 text-sm">Database Management Systems</h4>
                                <p class="text-xs text-slate-500 mt-0.5">ឆ្នាំទី២ ជំនាន់ទី៦ • បន្ទប់ ៤០១ (និស្សិត ៤០ នាក់)</p>
                            </div>
                        </div>
                        <span class="text-xs font-medium text-slate-600 bg-slate-200/60 px-2.5 py-1 rounded-lg">ពេលរសៀល</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right 1 Column: University Announcements -->
        <div class="space-y-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <h3 class="font-bold text-slate-900 text-base flex items-center gap-2 mb-4">
                    <i class="fas fa-bullhorn text-[#C1554A]"></i> ដំណឹងសាកលវិទ្យាល័យ
                </h3>

                <div class="space-y-4">
                    <div class="pb-4 border-b border-slate-100">
                        <span class="text-[10px] font-bold text-[#4E0C0E] bg-[#4E0C0E]/10 px-2 py-0.5 rounded">ការប្រជុំគ្រូ</span>
                        <h4 class="text-xs font-bold text-slate-900 mt-1.5 leading-snug">កិច្ចប្រជុំបូកសរុបការបង្រៀនប្រចាំខែ</h4>
                        <p class="text-xs text-slate-500 mt-1">សូមគោរពអញ្ជើញសាស្រ្តាចារ្យទាំងអស់ចូលរួមកិច្ចប្រជុំនៅសាលប្រជុំធំ...</p>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold text-[#2F8F86] bg-[#2F8F86]/10 px-2 py-0.5 rounded">កាលបរិច្ឆេទ</span>
                        <h4 class="text-xs font-bold text-slate-900 mt-1.5 leading-snug">ការដាក់ពិន្ទុប្រចាំឆមាសទី១</h4>
                        <p class="text-xs text-slate-500 mt-1">សូមសាស្រ្តាចារ្យផ្ញើបញ្ជីពិន្ទុមកកាន់ផ្នែកការិយាល័យសិក្សា...</p>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>

<script>
    // Counter Animation
    document.querySelectorAll('.counter').forEach(function (el) {
        var target = parseInt(el.getAttribute('data-target'), 10) || 0;
        var duration = 900;
        var startTime = null;
        function step(timestamp) {
            if (!startTime) startTime = timestamp;
            var progress = Math.min((timestamp - startTime) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.floor(eased * target);
            if (progress < 1) requestAnimationFrame(step);
            else el.textContent = target;
        }
        requestAnimationFrame(step);
    });
</script>
@endsection