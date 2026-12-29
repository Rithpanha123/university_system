<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ចូលប្រើប្រាស់ — Sandech Preah Mahasangharajah Bour Kry University</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,500&family=Noto+Serif+Khmer:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script src="{{ asset('js/script.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Only effects that Tailwind classes cannot express -->
    <style>
        @keyframes fadeUp { from { opacity:0; transform:translateY(18px); } }
        @keyframes float { 50% { transform:translateY(-7px); } }
        @keyframes turn { to { transform:rotate(360deg); } }
        @keyframes glow { 50% { box-shadow:0 0 45px 12px rgba(239,196,102,.4); } }
        @keyframes shine { 0%,60% { left:-60%; } 100% { left:130%; } }
        @keyframes rise { 20% { opacity:.9; } to { transform:translateY(-105vh); opacity:0; } }
        @keyframes fill { to { width:100%; } }

        .enter > * { animation:fadeUp .6s ease backwards; }
        .enter > :nth-child(2) { animation-delay:.1s; }
        .enter > :nth-child(3) { animation-delay:.2s; }
        .enter > :nth-child(n+4) { animation-delay:.3s; }

        .rays { background:repeating-conic-gradient(rgba(239,196,102,.1) 0 3deg, transparent 3deg 9deg);
                 -webkit-mask-image:radial-gradient(circle, #000 8%, transparent 46%); mask-image:radial-gradient(circle, #000 8%, transparent 46%);
                 animation:turn 90s linear infinite; }

        .login-loader { opacity:0; visibility:hidden; transition:opacity .3s, visibility .3s; }
        .login-loader.show { opacity:1; visibility:visible; }
        .spark { position:absolute; bottom:-10px; width:7px; height:7px; border-radius:50%; background:#F3DFA6; box-shadow:0 0 10px 2px #C89B3C; opacity:0; }
        .login-loader.show .spark { animation:rise 2.4s linear infinite; }
        .login-loader.show .loader-fill { animation:fill 1.4s ease-out forwards; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration:.001ms !important; animation-iteration-count:1 !important; transition-duration:.001ms !important; }
        }
    </style>
</head>
<body class="flex min-h-screen items-start justify-center bg-[#F1E6CC] font-['Inter',sans-serif] text-[#2A1B10] min-[381px]:p-5 min-[861px]:items-center min-[861px]:p-7 [@media(max-height:480px)_and_(orientation:landscape)]:items-center">

<div class="login-loader fixed inset-0 z-[2000] flex flex-col items-center justify-center gap-6 overflow-hidden bg-[radial-gradient(circle,#6B1A1A,#2d060d)]" id="loginLoader" role="status" aria-live="polite">
    <div class="relative flex h-32 w-32 items-center justify-center">
        <span class="absolute inset-0 animate-spin rounded-full border-4 border-[#C89B3C]/25 border-t-[#EFC466]"></span>
        <span class="absolute -inset-3.5 rounded-full border-2 border-dashed border-[#F3DFA6]/60 [animation:turn_4s_linear_infinite_reverse]"></span>
        <img src="{{ asset('assets/logo.png') }}" alt="" class="h-20 w-20 object-contain [animation:float_1.6s_ease-in-out_infinite]">
    </div>
    <p class="font-['Khmer_Viravuth','Noto_Serif_Khmer',serif] text-lg text-[#F3DFA6]">កំពុងចូលប្រព័ន្ធគ្រប់គ្រងសកលវិទ្យាល័យ</p>
    <div class="h-1.5 w-56 overflow-hidden rounded-full bg-white/15" aria-hidden="true">
        <div class="loader-fill h-full w-0 bg-[linear-gradient(90deg,#C89B3C,#F3DFA6)]"></div>
    </div>
    <span class="spark" style="left:8%;animation-delay:0s"></span>
    <span class="spark" style="left:20%;animation-delay:1.1s"></span>
    <span class="spark" style="left:33%;animation-delay:0.4s"></span>
    <span class="spark" style="left:46%;animation-delay:1.7s"></span>
    <span class="spark" style="left:58%;animation-delay:0.8s"></span>
    <span class="spark" style="left:70%;animation-delay:2s"></span>
    <span class="spark" style="left:82%;animation-delay:0.2s"></span>
    <span class="spark" style="left:92%;animation-delay:1.4s"></span>
</div>

<div class="grid w-full grid-cols-1 overflow-hidden bg-[#FBF4E4] min-[381px]:rounded-2xl min-[381px]:shadow-[0_30px_70px_-25px_rgba(42,27,16,.45)] sm:max-w-[460px] min-[861px]:min-h-[620px] min-[861px]:max-w-[1040px] min-[861px]:grid-cols-[1.05fr_1fr] [@media(max-height:480px)_and_(orientation:landscape)]:max-w-[760px] [@media(max-height:480px)_and_(orientation:landscape)]:min-h-0 [@media(max-height:480px)_and_(orientation:landscape)]:grid-cols-[.8fr_1fr]">

    <section class="relative flex flex-col items-center justify-center overflow-hidden bg-[linear-gradient(165deg,#6B1A1A,#4A1010_62%,#360b0b)] px-6 py-8 text-center text-[#FBF4E4] min-[861px]:px-11 min-[861px]:py-14">
        <div class="pointer-events-none absolute left-1/2 top-1/2 -ml-[450px] -mt-[520px] h-[900px] w-[900px]"><div class="rays h-full w-full"></div></div>
        <div class="absolute inset-y-0 right-0 hidden w-3.5 bg-[radial-gradient(circle_at_7px_12px,#C89B3C_0_5px,transparent_6px)] bg-[length:14px_24px] opacity-55 min-[861px]:block"></div>

        <div class="enter relative z-10 flex flex-col items-center">
            <div class="mb-5 flex h-24 w-24 items-center justify-center rounded-full [animation:fadeUp_.6s_ease_backwards,glow_3s_ease-in-out_1s_infinite] sm:h-32 sm:w-32 min-[861px]:h-44 min-[861px]:w-44 [@media(max-height:480px)_and_(orientation:landscape)]:h-20 [@media(max-height:480px)_and_(orientation:landscape)]:w-20">
                <img src="{{ asset('assets/logo.png') }}" alt="University Logo" class="h-full w-full object-contain drop-shadow-lg [animation:float_4s_ease-in-out_infinite]">
            </div>
            <p class="font-['Khmer_Viravuth','Noto_Serif_Khmer',serif] mb-1.5 text-base font-bold leading-normal text-[#F3DFA6] min-[861px]:text-[1.32rem]">សាកលវិទ្យាល័យ សម្ដេចព្រះមហាសង្ឃរាជ ប៊ួរគ្រី</p>
            <p class="font-['Cormorant_Garamond',serif] text-[.85rem] font-semibold italic opacity-90 min-[861px]:text-base">Sandech Preah Mahasangharajah Bour Kry University</p>
            <div class="font-['Khmer_Viravuth','Noto_Serif_Khmer',serif] mt-5 border-t border-[#C89B3C]/60 pt-4 text-[.85rem] text-[#EFC466] [@media(max-height:480px)_and_(orientation:landscape)]:hidden">
                សុភាព · ស្មារតី · ប្រាជ្ញា
                <span class="mt-1 block font-['Inter',sans-serif] text-[.62rem] uppercase tracking-[.2em] text-[#FBF4E4]/55">Kindness · Consciousness · Intelligence</span>
            </div>
        </div>
    </section>

    <section class="enter flex flex-col justify-center px-5 py-8 sm:px-8 min-[861px]:px-[60px] min-[861px]:py-14 [@media(max-height:480px)_and_(orientation:landscape)]:py-5">
        <p class="mb-2 text-[.7rem] uppercase tracking-[.24em] text-[#6B5A45]">Student &amp; Staff Portal</p>
        <h1 class="font-['Cormorant_Garamond',serif] text-3xl font-semibold leading-tight min-[861px]:text-[2.5rem]">Sign in</h1>
        <p class="font-['Khmer_Viravuth','Noto_Serif_Khmer',serif] mb-6 font-medium text-[#6B1A1A]">ចូលប្រើប្រាស់គណនីរបស់អ្នក</p>

        <form method="POST" action="{{ route('login.post') }}" autocomplete="off" id="loginForm" class="flex flex-col gap-4">
            @csrf

            <div class="flex flex-col gap-2">
                <label class="text-[.72rem] font-semibold uppercase tracking-wide text-[#6B5A45]">Email or username <span class="font-['Khmer_Viravuth','Noto_Serif_Khmer',serif] ml-1.5 text-[.78rem] font-normal normal-case tracking-normal">អ៊ីមែល ឬឈ្មោះអ្នកប្រើប្រាស់</span></label>
                <div class="relative transition focus-within:-translate-y-0.5">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-[17px] w-[17px] -translate-y-1/2 stroke-[#6B1A1A] opacity-65" viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>
                    <input type="text" name="username" value="{{ old('username') }}" placeholder="Email or username" required class="w-full rounded-[9px] border-[1.5px] border-[#E4D6B8] bg-white py-[13px] pl-[42px] pr-3.5 text-base text-[#2A1B10] outline-none transition placeholder:text-[#B7A889] focus:border-[#C89B3C] focus:shadow-[0_0_0_4px_rgba(200,155,60,.18)] sm:text-[.95rem]">
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-[.72rem] font-semibold uppercase tracking-wide text-[#6B5A45]">Password <span class="font-['Khmer_Viravuth','Noto_Serif_Khmer',serif] ml-1.5 text-[.78rem] font-normal normal-case tracking-normal">ពាក្យសម្ងាត់</span></label>
                <div class="relative transition focus-within:-translate-y-0.5">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-[17px] w-[17px] -translate-y-1/2 stroke-[#6B1A1A] opacity-65" viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    <input id="password" type="password" name="password" placeholder="Password" required class="w-full rounded-[9px] border-[1.5px] border-[#E4D6B8] bg-white py-[13px] pl-[42px] pr-3.5 text-base text-[#2A1B10] outline-none transition placeholder:text-[#B7A889] focus:border-[#C89B3C] focus:shadow-[0_0_0_4px_rgba(200,155,60,.18)] sm:text-[.95rem] !pr-16">
                    <button type="button" id="togglePass" class="absolute right-3 top-1/2 -translate-y-1/2 px-1.5 py-1 text-[.72rem] font-semibold text-[#6B1A1A]">SHOW</button>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-[.82rem]">
                <label class="flex items-center gap-2 text-[#6B5A45]"><input type="checkbox" name="remember" class="h-4 w-4 accent-[#6B1A1A]"> Remember me</label>
                <a href="{{ route('password.otp.request') }}" class="font-semibold text-[#6B1A1A] hover:underline">Forgot password?</a>
            </div>

            <button type="submit" class="btn-signin group relative mt-2 flex w-full items-center justify-center gap-2 overflow-hidden rounded-[9px] bg-[linear-gradient(180deg,#6B1A1A,#4A1010)] px-4 py-3.5 text-[.95rem] font-semibold text-[#FBF4E4] shadow-lg transition enabled:hover:-translate-y-0.5 enabled:hover:shadow-xl">
                <span class="pointer-events-none absolute inset-y-0 w-2/5 -skew-x-12 bg-[linear-gradient(100deg,transparent,rgba(255,224,140,.5),transparent)] [animation:shine_3.2s_ease-in-out_infinite]"></span>
                Sign in
                <svg class="h-4 w-4 transition group-hover:translate-x-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m13 5 7 7-7 7"/></svg>
            </button>
        </form>

        <a href="{{ route('google.redirect') }}" id="googleLogin" class="mt-4 flex items-center justify-center gap-3 rounded-lg border border-slate-300 bg-[#eef1f5] px-4 py-3 text-[.95rem] font-medium text-slate-800 transition hover:-translate-y-0.5 hover:bg-[#e4e9f0] hover:shadow-md">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"></path>
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"></path>
                <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"></path>
                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"></path>
            </svg>
            Continue with Google
        </a>

        <p class="mt-2 text-center text-[.85rem] text-[#6B5A45]">New here? Continue with Google, complete the registration form, and wait for administrator approval.</p>
        <p class="mt-8 text-center text-[.72rem] text-[#B7A889]">© {{ date('Y') }} Sandech Preah Mahasangharajah Bour Kry University</p>
    </section>
</div>

@if(session('success'))
<script>
Swal.fire({
    icon: 'success',
    title: 'Success',
    text: @json(session('success')),
    confirmButtonColor: '#7a1424'
});
</script>
@endif

@if(session('error'))
<script>
Swal.fire({
    icon: 'error',
    title: 'Login Failed',
    text: @json(session('error')),
    confirmButtonColor: '#7a1424'
});
</script>
@endif

@if(session('status'))
<script>
Swal.fire({
    icon: 'success',
    title: 'Success',
    text: @json(session('status')),
    confirmButtonColor: '#7a1424'
});
</script>
@endif

@if($errors->any())
<script>
Swal.fire({
    icon: 'error',
    title: 'Validation Error',
    text: @json($errors->first()),
    confirmButtonColor: '#7a1424'
});
</script>
@endif

<script>
const toggle = document.getElementById('togglePass');
const pass = document.getElementById('password');

toggle.addEventListener('click', function () {

    if(pass.type === 'password'){
        pass.type='text';
        toggle.innerHTML='HIDE';
    }else{
        pass.type='password';
        toggle.innerHTML='SHOW';
    }

});
</script>

<!-- LOGIN ANIMATION -->
<script>
(() => {
    const form = document.getElementById('loginForm');
    const loader = document.getElementById('loginLoader');
    let sending = false;

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (sending) return;
        sending = true;
        loader.classList.add('show');
        // Short pause so the animation can be seen
        setTimeout(() => form.submit(), 1400);
    });

    // Same animation for Google login
    const google = document.getElementById('googleLogin');
    google.addEventListener('click', (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        if (sending) return;
        sending = true;
        loader.classList.add('show');
        setTimeout(() => { window.location.href = google.href; }, 1400);
    });

    // Hide the animation if the user comes back with the Back button
    window.addEventListener('pageshow', () => {
        sending = false;
        loader.classList.remove('show');
    });
})();
</script>

<!-- COUNTDOWN -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    // retrive remind time and calculate in Controller
    let seconds = {{ $seconds ?? session('lockout_seconds') ?? 0 }};

    if (seconds <= 0) {
        return;
    }

    // close Sign In button
    const submitBtn = document.querySelector('.btn-signin');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.style.opacity = '0.6';
        submitBtn.style.cursor = 'not-allowed';
    }

    let timerInterval;

    Swal.fire({
        icon: 'error',
        title: 'Too Many Login Attempts',
        html: 'Please try again in <b id="swal-countdown" style="color: #7a1424;">' + seconds + '</b> seconds.',
        timer: seconds * 1000,
        timerProgressBar: true,
        showConfirmButton: true,
        confirmButtonText: 'OK',
        confirmButtonColor: '#7a1424',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => {
            const countdownEl = document.getElementById('swal-countdown');
            const confirmBtn = Swal.getConfirmButton();

            // When start close button ok untill the end of time
            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.style.opacity = '0.6';
                confirmBtn.style.cursor = 'not-allowed';
            }

            timerInterval = setInterval(() => {
                seconds--;
                if (countdownEl && seconds >= 0) {
                    countdownEl.textContent = seconds;
                }

                // coldown until 0s to open butoon OK
                if (seconds <= 0 && confirmBtn) {
                    confirmBtn.disabled = false;
                    confirmBtn.style.opacity = '1';
                    confirmBtn.style.cursor = 'pointer';
                }
            }, 1000);
        },
        willClose: () => {
            clearInterval(timerInterval);
        }
    }).then((result) => {
        // coldown 0s and  close swal alert
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.style.cursor = 'pointer';
        }

        // send AJAX to Server for clear session
        fetch('/update-lockout-session', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ seconds: 0 })
        }).catch(err => console.error(err));
    });
});
</script>

</body>
</html>