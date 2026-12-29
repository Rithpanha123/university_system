@extends('layouts.app_student')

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

    /* ---- Student walk-in mascot ---- */
    .student-walk {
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
    .student-walk .leg-back,
    .student-walk .leg-front {
        transform-origin: 20px 34px;
        animation: legSwing 0.32s ease-in-out 4;
        animation-delay: 0.1s;
    }
    .student-walk .leg-front { animation-delay: 0.26s; }
    @keyframes legSwing {
        0%, 100% { transform: rotate(0deg); }
        50%      { transform: rotate(14deg); }
    }
    .student-walk .arm-wave {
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
        .student-walk, .student-walk .leg-back,
        .student-walk .leg-front, .student-walk .arm-wave {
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
                    <svg class="student-walk shrink-0 text-[#D8A93A]" width="48" height="48" viewBox="0 0 44 48" fill="none"
                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <!-- backpack -->
                        <rect x="10" y="16" width="7" height="10" rx="2"/>
                        <!-- head -->
                        <circle cx="22" cy="10" r="5.5"/>
                        <!-- body -->
                        <line x1="22" y1="15.5" x2="22" y2="30"/>
                        <!-- back leg -->
                        <line class="leg-back" x1="22" y1="30" x2="14" y2="42"/>
                        <!-- front leg -->
                        <line class="leg-front" x1="22" y1="30" x2="28" y2="42"/>
                        <!-- static arm -->
                        <line x1="22" y1="20" x2="15" y2="27"/>
                        <!-- waving arm -->
                        <line class="arm-wave" x1="22" y1="18" x2="31" y2="12"/>
                    </svg>
                </div>

                <div>
                    @php
                        $hour = now()->hour;
                        $greeting = $hour < 12 ? 'អរុណសួស្តី' : ($hour < 18 ? 'ទិវាសួស្តី' : 'សាយណ្ហសួស្តី');
                        $name = auth()->user()->name ?? (auth()->user()->username ?? 'និស្សិត');
                    @endphp

                    <p class="text-xs font-medium tracking-widest uppercase text-[#D8A93A] mb-1">
                        {{ $greeting }}, {{ $name }} 👋
                    </p>

                    <h1 class="font-display text-2xl sm:text-2xl font-semibold text-white tracking-tight">
                        សាកលវិទ្យាល័យ សម្ដេចព្រះមហាសង្ឃរាជ ប៊ួរគ្រី
                    </h1>
                    
                    <p class="text-xs sm:text-sm text-slate-300 mt-2">
                        {{ now()->translatedFormat('l, d F Y') }} • ឆ្នាំសិក្សា ២០២៥ - ២០២៦
                    </p>
                </div>
            </div>

            <div class="hidden lg:flex items-center gap-3 bg-white/5 border border-white/10 px-5 py-3 rounded-2xl backdrop-blur-sm">
                <div class="text-right">
                    <div class="text-[11px] text-[#D8A93A] font-medium uppercase tracking-wider">ស្ថានភាពនិស្សិត</div>
                    <div class="text-sm font-semibold text-white">កំពុងសិក្សាធម្មតា</div>
                </div>
                <div class="h-8 w-[1px] bg-white/10"></div>
                <div class="p-2.5 bg-[#D8A93A]/20 text-[#D8A93A] rounded-xl">
                    <i class="fas fa-graduation-cap text-lg"></i>
                </div>
            </div>

        </div>
    </div>

    <!-- Stats Grid Overview -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1 -->
        <div class="stat-card bg-white border border-slate-200 rounded-2xl shadow-sm p-5 hover:-translate-y-1 hover:shadow-lg transition-all duration-300" style="--accent-color:#4E0C0E;">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wide">មុខវិជ្ជាចុះឈ្មោះ</span>
                <div class="w-9 h-9 rounded-lg flex items-center justify-center bg-[#4E0C0E]/10">
                    <i class="fas fa-book-open text-sm text-[#4E0C0E]"></i>
                </div>
            </div>
            <p class="font-display text-3xl font-semibold text-slate-900 counter" data-target="8">0</p>
        </div>

        <!-- Card 2 -->
        <div class="stat-card bg-white border border-slate-200 rounded-2xl shadow-sm p-5 hover:-translate-y-1 hover:shadow-lg transition-all duration-300" style="--accent-color:#D8A93A;">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wide">ពិន្ទុមធ្យមភាគ (GPA)</span>
                <div class="w-9 h-9 rounded-lg flex items-center justify-center bg-[#D8A93A]/15">
                    <i class="fas fa-award text-sm text-[#B8860B]"></i>
                </div>
            </div>
            <p class="font-display text-3xl font-semibold text-slate-900">3.75</p>
        </div>

        <!-- Card 3 -->
        <div class="stat-card bg-white border border-slate-200 rounded-2xl shadow-sm p-5 hover:-translate-y-1 hover:shadow-lg transition-all duration-300" style="--accent-color:#2F8F86;">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wide">អត្រាចូលរួមរៀន</span>
                <div class="w-9 h-9 rounded-lg flex items-center justify-center bg-[#2F8F86]/10">
                    <i class="fas fa-calendar-check text-sm text-[#2F8F86]"></i>
                </div>
            </div>
            <p class="font-display text-3xl font-semibold text-slate-900">98%</p>
        </div>

        <!-- Card 4 -->
        <div class="stat-card bg-white border border-slate-200 rounded-2xl shadow-sm p-5 hover:-translate-y-1 hover:shadow-lg transition-all duration-300" style="--accent-color:#C1554A;">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wide">ការជូនដំណឹង</span>
                <div class="w-9 h-9 rounded-lg flex items-center justify-center bg-[#C1554A]/10">
                    <i class="fas fa-bell text-sm text-[#C1554A]"></i>
                </div>
            </div>
            <p class="font-display text-3xl font-semibold text-slate-900 counter" data-target="3">0</p>
        </div>
    </div>

    <!-- Content Sections Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left 2 Columns: Quick Actions & Schedule -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Quick Actions Banner -->
            <div class="p-6 rounded-2xl text-white shadow-md flex flex-col sm:flex-row items-center justify-between gap-4"
                 style="background: linear-gradient(135deg, #4E0C0E 0%, #661216 100%);">
                <div>
                    <h3 class="text-lg font-bold">ពិនិត្យមើលលទ្ធផលសិក្សារបស់អ្នក</h3>
                    <p class="text-amber-100/80 text-sm mt-1">អ្នកអាចឆែកមើលពិន្ទុប្រចាំឆមាស និងកាលវិភាគប្រឡងបានទីនេះ។</p>
                </div>
                <a href="#" class="px-5 py-2.5 bg-[#D8A93A] text-slate-900 hover:bg-[#e4b545] font-semibold text-sm rounded-xl shadow transition-colors shrink-0">
                    មើលពិន្ទុឥឡូវនេះ
                </a>
            </div>

            <!-- Today's Schedule -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
                        <i class="fas fa-clock text-[#4E0C0E]"></i> កាលវិភាគសិក្សាថ្ងៃនេះ
                    </h3>
                    <span class="text-xs font-medium text-slate-500 bg-slate-100 px-3 py-1 rounded-full">
                        {{ now()->locale('km')->isoFormat('dddd, D MMMM YYYY') }}
                    </span>
                </div>

                <div class="space-y-3">
                    <!-- Schedule Item -->
                    <div class="flex items-center justify-between p-4 bg-slate-50 rounded-xl border border-slate-100 hover:border-[#4E0C0E]/30 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-[#4E0C0E]/10 text-[#4E0C0E] font-bold rounded-xl flex items-center justify-center text-sm">
                                08:00
                            </div>
                            <div>
                                <h4 class="font-semibold text-slate-900 text-sm">Web Development Frameworks</h4>
                                <p class="text-xs text-slate-500 mt-0.5">បន្ទប់ ៣០២ • សាស្រ្តាចារ្យ ៖ ឈ្មោះ គ្រូ</p>
                            </div>
                        </div>
                        <span class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-100 px-2.5 py-1 rounded-lg">កំពុងរៀបចំ</span>
                    </div>

                    <!-- Schedule Item 2 -->
                    <div class="flex items-center justify-between p-4 bg-slate-50 rounded-xl border border-slate-100 hover:border-[#4E0C0E]/30 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-amber-500/10 text-amber-700 font-bold rounded-xl flex items-center justify-center text-sm">
                                02:00
                            </div>
                            <div>
                                <h4 class="font-semibold text-slate-900 text-sm">Database Management Systems</h4>
                                <p class="text-xs text-slate-500 mt-0.5">បន្ទប់ ៤០១ • សាស្រ្តាចារ្យ ៖ ឈ្មោះ គ្រូ</p>
                            </div>
                        </div>
                        <span class="text-xs font-medium text-slate-600 bg-slate-200/60 px-2.5 py-1 rounded-lg">រសៀល</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right 1 Column: Announcements / News -->
        <div class="space-y-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <h3 class="font-bold text-slate-900 text-base flex items-center gap-2 mb-4">
                    <i class="fas fa-bullhorn text-[#C1554A]"></i> ដំណឹងសាកលវិទ្យាល័យ
                </h3>

                <div class="space-y-4">
                    <div class="pb-4 border-b border-slate-100">
                        <span class="text-[10px] font-bold text-[#4E0C0E] bg-[#4E0C0E]/10 px-2 py-0.5 rounded">សេចក្តីជូនដំណឹង</span>
                        <h4 class="text-xs font-bold text-slate-900 mt-1.5 leading-snug">ការស្ដីពីកាលបរិច្ឆេទបង់ប្រាក់ថ្លៃសិក្សាឆមាសទី១</h4>
                        <p class="text-xs text-slate-500 mt-1">សូមនិស្សិតទាំងអស់មេត្តាជ្រាបថា ការកំណត់បង់ប្រាក់នឹងត្រូវ...</p>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold text-[#2F8F86] bg-[#2F8F86]/10 px-2 py-0.5 rounded">កម្មវិធីសិក្សា</span>
                        <h4 class="text-xs font-bold text-slate-900 mt-1.5 leading-snug">កិច្ចប្រជុំសិក្ខាសាលាស្ដីពី AI ក្នុងវិស័យអប់រំ</h4>
                        <p class="text-xs text-slate-500 mt-1">សាកលវិទ្យាល័យនឹងរៀបចំកម្មវិធីពិសេសសម្រាប់និស្សិតគ្រប់ជំនាន់...</p>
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