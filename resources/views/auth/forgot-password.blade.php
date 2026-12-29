<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ភ្លេចពាក្យសម្ងាត់ — Sandech Preah Mahasangharajah Bour Kry University</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,500;1,600&family=Noto+Serif+Khmer:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>

    <style type="text/tailwindcss">
        @theme {
            --color-maroon-deep: #4A1010;
            --color-maroon-mid: #6B1A1A;
            --color-gold-royal: #C89B3C;
            --color-gold-bright: #EFC466;
            --color-gold-pale: #F3DFA6;
            --color-parchment: #FBF4E4;
            --color-parchment-dim: #F1E6CC;
            --color-ink: #2A1B10;
            --color-ink-soft: #6B5A45;
            --color-line: #E4D6B8;
            --color-muted: #B7A889;

            --font-khmer: 'Khmer Viravuth', 'Noto Serif Khmer', serif;
            --font-display: 'Cormorant Garamond', 'Noto Serif Khmer', serif;
            --font-sans: 'Inter', 'Noto Serif Khmer', sans-serif;

            --animate-rays: rays 90s linear infinite;
            @keyframes rays { to { rotate: 360deg; } }
        }

        @layer components {
            .field-label {
                @apply text-xs font-semibold uppercase tracking-wider text-ink-soft;
            }
            .field-km {
                @apply ml-1.5 font-khmer text-[.78rem] font-normal normal-case tracking-normal;
            }
            .field-input {
                @apply w-full rounded-[9px] border-[1.5px] border-line bg-white px-3.5 py-3 text-base text-ink outline-none transition
                       placeholder:text-muted focus:-translate-y-0.5 focus:border-gold-royal focus:ring-4 focus:ring-gold-royal/20;
            }
            .btn-primary {
                @apply relative mt-2 flex w-full cursor-pointer items-center justify-center gap-2 overflow-hidden rounded-[9px] bg-linear-to-b from-maroon-mid to-maroon-deep
                       px-4 py-3.5 text-[.95rem] font-semibold text-parchment shadow-lg shadow-maroon-deep/40 transition
                       hover:-translate-y-0.5 hover:brightness-110 active:translate-y-0
                       focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-gold-royal;
            }
            .toggle-pass {
                @apply absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer px-1.5 py-1 text-xs font-semibold text-maroon-mid;
            }
        }

        .rays {
            background: repeating-conic-gradient(from 0deg, rgba(239,196,102,.10) 0deg 3deg, transparent 3deg 9deg);
            mask-image: radial-gradient(circle at center, black 8%, transparent 46%);
        }
    </style>

    <style>
        @keyframes fadeUp { from { opacity: 0; transform: translateY(18px); } }
        @keyframes float { 50% { transform: translateY(-7px); } }
        @keyframes turn { to { transform: rotate(360deg); } }
        @keyframes glow { 50% { filter: drop-shadow(0 0 18px rgba(239,196,102,.8)); } }
        @keyframes shine { 0%, 60% { left: -60%; } 100% { left: 130%; } }

        .enter > * { animation: fadeUp .6s ease backwards; }
        .enter > :nth-child(2) { animation-delay: .1s; }
        .enter > :nth-child(3) { animation-delay: .2s; }
        .enter > :nth-child(4) { animation-delay: .3s; }
        .enter > :nth-child(n+5) { animation-delay: .4s; }
        .seal { animation: float 4s ease-in-out infinite; }
        .seal img { animation: glow 3s ease-in-out infinite; }

        .btn-primary::after {
            content: ""; position: absolute; top: 0; bottom: 0; left: -60%; width: 40%;
            background: linear-gradient(100deg, transparent, rgba(255,224,140,.5), transparent);
            animation: shine 3.2s ease-in-out infinite;
        }

        .loader { opacity: 0; visibility: hidden; transition: opacity .3s, visibility .3s; }
        .loader.show { opacity: 1; visibility: visible; }
        .ring { animation: turn .9s linear infinite; }

        @media (prefers-reduced-motion: reduce) {
            .enter > *, .seal, .seal img, .btn-primary::after, .ring { animation: none !important; }
        }
    </style>
</head>

<body class="flex min-h-screen items-start justify-center bg-parchment-dim p-3 font-sans text-ink min-[861px]:items-center min-[861px]:p-7">

<div id="pageLoader" class="loader fixed inset-0 z-50 flex flex-col items-center justify-center gap-5 bg-[#3b0a12]/95" role="status" aria-live="polite">
    <div class="relative flex size-32 items-center justify-center">
        <span class="ring absolute inset-0 rounded-full border-4 border-gold-royal/25 border-t-gold-bright"></span>
        <img src="{{ asset('assets/logo.png') }}" alt="" class="size-20 object-contain">
    </div>
    <p class="font-khmer text-lg text-gold-pale">កំពុងដំណើរការ…</p>
</div>

<main class="grid w-full max-w-[460px] grid-cols-1 overflow-hidden rounded-2xl bg-parchment shadow-2xl min-[861px]:min-h-[620px] min-[861px]:max-w-[1040px] min-[861px]:grid-cols-[1.05fr_1fr]">

    <!-- ផ្នែកខាងឆ្វេង -->
    <section class="relative flex flex-col items-center justify-center overflow-hidden bg-linear-165 from-maroon-mid via-maroon-deep to-[#360b0b] px-6 py-8 text-center text-parchment min-[861px]:p-11">

        <div class="rays pointer-events-none absolute left-1/2 top-1/2 size-[600px] -translate-x-1/2 -translate-y-[58%] animate-rays motion-reduce:animate-none min-[861px]:size-[900px]"></div>

        <div class="absolute inset-y-0 right-0 hidden w-3.5 bg-[radial-gradient(circle_at_7px_12px,var(--color-gold-royal)_0_5px,transparent_6px)] bg-[length:14px_24px] bg-repeat-y opacity-55 min-[861px]:block"></div>

        <div class="enter relative z-10 flex flex-col items-center">
            <div class="seal mb-4 min-[861px]:mb-6">
                <img src="{{ asset('assets/logo.png') }}" alt="University Logo" class="size-24 object-contain min-[861px]:size-44">
            </div>

            <p class="mb-1.5 font-khmer text-base font-bold leading-normal text-gold-pale min-[861px]:text-xl">
                សាកលវិទ្យាល័យ សម្ដេចព្រះមហាសង្ឃរាជ ប៊ួរគ្រី
            </p>
            <p class="font-display text-sm font-semibold italic tracking-wide opacity-90 min-[861px]:text-base">
                Sandech Preah Mahasangharajah Bour Kry University
            </p>

            <div class="mt-5 h-0.5 w-16 bg-linear-to-r from-transparent via-gold-royal to-transparent"></div>

            <p class="mt-4 font-khmer text-sm tracking-wide text-gold-bright">
                សុភាព · ស្មារតី · ប្រាជ្ញា
                <span class="mt-1 block font-sans text-[.66rem] uppercase tracking-[.18em] text-parchment/55">
                    Kindness · Consciousness · Intelligence
                </span>
            </p>
        </div>
    </section>

    <!-- ផ្នែកខាងស្ដាំ -->
    <section class="enter flex flex-col justify-center px-6 py-8 min-[861px]:px-15 min-[861px]:py-14">

        <p class="mb-2.5 text-[.7rem] uppercase tracking-[.24em] text-ink-soft">Account security</p>
        <h1 class="mb-1.5 font-display text-3xl font-semibold leading-tight min-[861px]:text-[2.5rem]">Forgot password?</h1>
        <p class="mb-6 font-khmer font-medium text-maroon-mid">ទទួលលេខកូដតាមអ៊ីមែល ដើម្បីកំណត់ពាក្យសម្ងាត់ថ្មី</p>

        @if ($email)
            <div>
                <p class="mb-5 text-sm text-ink-soft">
                    A code was requested for <strong class="break-all text-ink">{{ $email }}</strong>. Check your inbox and enter the code below.
                </p>

                <form method="POST" action="{{ route('password.otp.verify') }}" autocomplete="off" class="flex flex-col gap-4">
                    @csrf

                    <div class="flex flex-col gap-1.5">
                        <label for="otp" class="field-label">6-digit code <span class="field-km">លេខកូដ ៦ ខ្ទង់</span></label>
                        <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                               autocomplete="one-time-code" placeholder="000000" required
                               class="field-input text-center tracking-[.5em]">
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="password" class="field-label">New password <span class="field-km">ពាក្យសម្ងាត់ថ្មី</span></label>
                        <div class="relative">
                            <input id="password" name="password" type="password" minlength="8"
                                   autocomplete="new-password" required class="field-input pr-16">
                            <button type="button" class="toggle-pass" data-target="password">SHOW</button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="password_confirmation" class="field-label">Confirm password <span class="field-km">បញ្ជាក់ពាក្យសម្ងាត់</span></label>
                        <div class="relative">
                            <input id="password_confirmation" name="password_confirmation" type="password" minlength="8"
                                   autocomplete="new-password" required class="field-input pr-16">
                            <button type="button" class="toggle-pass" data-target="password_confirmation">SHOW</button>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary">Reset password</button>
                </form>

                <form method="POST" action="{{ route('password.otp.send') }}" class="mt-4 text-center">
                    @csrf
                    <input type="hidden" name="email" value="{{ $email }}">
                    <button type="submit" class="cursor-pointer text-sm font-semibold text-maroon-mid hover:underline">
                        Send a new code
                    </button>
                </form>
            </div>
        @else
            <form method="POST" action="{{ route('password.otp.send') }}" autocomplete="off" class="flex flex-col gap-4">
                @csrf

                <div class="flex flex-col gap-1.5">
                    <label for="email" class="field-label">Account email <span class="field-km">អ៊ីមែលគណនី</span></label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email"
                           placeholder="you@example.com" required class="field-input">
                </div>

                <button type="submit" class="btn-primary">Send verification code</button>
            </form>
        @endif

        <p class="mt-5 text-center text-sm">
            <a href="{{ route('login') }}" class="font-semibold text-maroon-mid hover:underline">← Back to sign in</a>
        </p>

        <p class="mt-8 text-center text-xs tracking-wide text-muted">
            © {{ date('Y') }} Sandech Preah Mahasangharajah Bour Kry University
        </p>
    </section>
</main>

<script>
    document.querySelectorAll('.toggle-pass').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.target);
            const hidden = input.type === 'password';

            input.type = hidden ? 'text' : 'password';
            button.textContent = hidden ? 'HIDE' : 'SHOW';
        });
    });

    // Loading animation when a form is sent
    (() => {
        const loader = document.getElementById('pageLoader');
        let sending = false;

        document.querySelectorAll('form').forEach((form) => {
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                if (sending) return;
                sending = true;
                loader.classList.add('show');
                setTimeout(() => form.submit(), 1000);
            });
        });

        window.addEventListener('pageshow', () => {
            sending = false;
            loader.classList.remove('show');
        });
    })();

    // SweetAlert2 messages
    (() => {
        const status = @json(session('status'));
        const error = @json($errors->first());
        const message = error || status;
        if (!message) return;

        if (!window.Swal) {
            alert(message);
            return;
        }

        Swal.fire({
            icon: error ? 'error' : 'success',
            title: error ? 'មានបញ្ហា' : 'ជោគជ័យ',
            text: message,
            confirmButtonText: 'យល់ព្រម',
            confirmButtonColor: '#7a1424',
        });
    })();
</script>

</body>
</html>