<script src="https://cdn.tailwindcss.com"></script>

@php
    // number of requests waiting for a decision
    $pendingRequests = 0;

    if (auth()->user()?->canViewModule('users')) {
        try {
            // read the model class from the approve() method, e.g. approve(XxxxX $registration)
            $approveRoute = \Illuminate\Support\Facades\Route::getRoutes()->getByName('admin.account-requests.approve');

            foreach ($approveRoute?->signatureParameters() ?? [] as $parameter) {
                $type = $parameter->getType();
                $class = $type instanceof \ReflectionNamedType ? $type->getName() : null;

                if ($class && is_subclass_of($class, \Illuminate\Database\Eloquent\Model::class)) {
                    $pendingRequests = $class::where('status', 'pending')->count();
                    break;
                }
            }
        } catch (\Throwable $e) {
            report($e); // keep the sidebar working; the reason goes to storage/logs
        }
    }
@endphp

<header class="navbar">
    <button class="hamburger" id="hamburger">
        <i class="fas fa-bars"></i>
    </button>

    <div class="page-title">
        <span class="en">Welcome</span>
        <span class="km">ផ្ទាំងគ្រប់គ្រង កាលវិភាគសិក្សា</span>
    </div>

    <div class="navbar-search">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="ស្វែងរក...">
    </div>

    {{-- Dark / light mode switch (same state as the sidebar footer switch) --}}
    <button type="button" class="icon-btn theme-btn" id="themeToggleTop" aria-pressed="false"
            aria-label="បិទ/បើក Dark mode" title="Dark mode" style="opacity:1;animation:none">
        <i class="fas fa-moon"></i>
    </button>

    {{-- Notification bell: pending registration requests --}}
    <a href="{{ auth()->user()?->canViewModule('users') ? route('admin.account-requests.index') : '#' }}"
       class="relative rounded-full p-2 hover:bg-gray-100"
       title="សំណើចុះឈ្មោះ" aria-label="សំណើកំពុងរង់ចាំ {{ $pendingRequests }}">
        <i class="fas fa-bell text-xl"></i>

        @if ($pendingRequests > 0)
            <span class="absolute -right-2 -top-1 flex h-5 min-w-5 animate-bounce items-center justify-center rounded-full border-2 border-white bg-red-500 px-1 text-[10px] font-bold text-white motion-reduce:animate-none">
                {{ $pendingRequests > 99 ? '99+' : $pendingRequests }}
            </span>
        @endif
    </a>

    <div class="navbar-divider"></div>

    @php
        $user = auth()->user();

        // A Student login is linked to a university_students record (by email),
        // so the navbar shows the STUDENT's name and photo — not the login
        // account's username/picture — to match the page content.
        $student = $user && $user->isStudent()
            ? app(\App\Services\Access\StudentAccessService::class)->studentForUser($user)
            : null;

        $displayName = $student
            ? ($student->s_name_kh ?: ($student->s_name_en ?: ($student->student_code ?: $user->username)))
            : ($user ? $user->username : 'Guest');

        // Students never fall back to the account picture (it may belong to
        // someone else) — a missing student photo shows the initials instead.
        $avatar = $student ? $student->photo : $user?->profile_picture;

        $accountEmail = $student?->email ?: $user?->email;
    @endphp

    <div class="relative" id="userDropdownWrap">
    <button type="button" class="user-menu" id="userMenuButton" aria-haspopup="true" aria-expanded="false" aria-controls="userMenu">
        <!-- Avatar -->
        @if($avatar)
            <img src="{{ asset('storage/' . ltrim($avatar, '/')) }}"
                 alt="{{ $displayName }}"
                 class="user-avatar"
                 width="40" height="40">
        @else
            <span class="user-avatar">
                {{ mb_strtoupper(mb_substr(trim((string) $displayName), 0, 2)) ?: 'GU' }}
            </span>
        @endif

        <span class="user-info">
            <span class="user-name">{{ $displayName }}</span>
            <span class="user-role">
                @if($user && $user->role)
                    {{ $user->role->role_name }}
                @else
                    User
                @endif
            </span>
        </span>
        <i class="fas fa-chevron-down user-caret"></i>
    </button>

        {{-- Dropdown --}}
        <div id="userMenu"
             class="absolute right-0 top-full z-50 mt-2 hidden w-56 overflow-hidden rounded-xl border border-slate-200 bg-white text-left shadow-xl">
            <div class="border-b border-slate-100 bg-[#fdf4f5] px-4 py-3">
                <p class="truncate text-sm font-bold text-[#5a0f1b]">{{ $displayName }}</p>
                @if ($student?->student_code)
                    <p class="truncate text-xs font-semibold text-[#7a1424]">លេខសម្គាល់ {{ $student->student_code }}</p>
                @endif
                <p class="truncate text-xs text-slate-500">{{ $accountEmail }}</p>
            </div>

            <a href="{{ $user && $user->isStudent() ? route('student.profile') : (Route::has('profile.show') ? route('profile.show') : '#') }}"
               class="flex items-center gap-3 px-4 py-3 text-sm text-slate-700 hover:bg-[#fdf4f5] hover:text-[#7a1424]">
                <i class="fas fa-user w-4 text-center"></i>
                <span>Profile</span>
            </a>

            <a href="{{ Route::has('settings') ? route('settings') : '#' }}"
               class="flex items-center gap-3 px-4 py-3 text-sm text-slate-700 hover:bg-[#fdf4f5] hover:text-[#7a1424]">
                <i class="fas fa-cog w-4 text-center"></i>
                <span>Setting</span>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100">
                @csrf
                <button type="submit"
                        class="flex w-full items-center gap-3 px-4 py-3 text-left text-sm font-semibold text-rose-700 hover:bg-rose-50">
                    <i class="fas fa-sign-out-alt w-4 text-center"></i>
                    <span>ចាកចេញ</span>
                </button>
            </form>
        </div>
    </div>
</header>

<script>
    (function () {
        const wrap = document.getElementById('userDropdownWrap');
        const button = document.getElementById('userMenuButton');
        const menu = document.getElementById('userMenu');

        function setOpen(open) {
            menu.classList.toggle('hidden', !open);
            button.setAttribute('aria-expanded', open);
        }

        button.addEventListener('click', function () {
            setOpen(menu.classList.contains('hidden'));
        });

        // close when clicking outside or pressing Esc
        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) setOpen(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') setOpen(false);
        });
    })();
</script>