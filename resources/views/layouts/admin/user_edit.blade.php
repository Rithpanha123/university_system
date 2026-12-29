@extends('layouts.dashboard.index')

@section('title', 'Edit User')

@section('content')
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
    /* keep the Font Awesome icons working */
    .fas, .far, .fa { font-family: 'Font Awesome 5 Free', 'Font Awesome 6 Free' !important; }

    :root {
        --m-900: #3b0a12; --m-800: #5a0f1b; --m-700: #7a1424; --m-600: #9a1b2f;
        --m-100: #fbe9ec; --m-50: #fdf4f5;
        --gold: #d9a521; --gold-dark: #a97c0f; --gold-soft: #fdf6e0;
    }
    /* .font-display { font-family: 'Playfair Display', 'Georgia', 'Noto Serif Khmer', serif; } */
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

</style>

@php
    $inputClass = 'field w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400';
    $selectClass = 'field w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition';
    $labelClass = 'mb-2 block text-sm font-semibold text-[#3b0a12]';
@endphp

<div class="page-bg rounded-2xl p-4 sm:p-6">
    <div class="mx-auto max-w-8xl space-y-6">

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
                    <h1 class="font-display text-3xl font-bold text-white sm:text-4xl">កែប្រែអ្នកប្រើប្រាស់</h1>
                    <p class="mt-2 text-sm text-rose-100/90">កែប្រែព័ត៌មានគណនី · Update account details.</p>
                </div>

                <a href="{{ route('admin.users.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#d9a521]/50 bg-white/10 px-5 py-3 text-sm font-semibold text-[#f3d27a] backdrop-blur transition hover:bg-[#d9a521] hover:text-[#3b0a12]">
                    <i class="fas fa-arrow-left text-xs"></i> ត្រឡប់ក្រោយ
                </a>
            </div>
        </div>

        <form action="{{ route('admin.users.update', $user->user_id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- PROFILE --}}
            <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">
                <div class="border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">រូបថត · Profile picture</h2>
                </div>

                <div class="flex flex-col gap-5 p-6 sm:flex-row sm:items-center">
                    <div class="shrink-0">
                        <img id="photoPreview" src="{{ $user->profile_picture ? asset('storage/' . $user->profile_picture) : '' }}" alt="{{ $user->username }}" class="{{ $user->profile_picture ? '' : 'hidden' }} h-24 w-24 rounded-2xl border-4 border-[#d9a521]/50 object-cover shadow-sm">
                        <div id="photoPlaceholder" class="{{ $user->profile_picture ? 'hidden' : 'flex' }} h-24 w-24 items-center justify-center rounded-2xl border-2 border-dashed border-[#d9a521]/60 bg-[#fdf6e0] text-[#a97c0f]">
                            <i class="fas fa-user text-3xl"></i>
                        </div>
                    </div>

                    <div class="flex-1">
                        <label for="profile_picture" class="{{ $labelClass }}">ជ្រើសរើសរូបថតថ្មី</label>
                        <input id="profile_picture" name="profile_picture" type="file" accept="image/jpeg,image/png,image/webp"
                               class="{{ $inputClass }} file:mr-4 file:rounded-lg file:border-0 file:bg-[#fbe9ec] file:px-4 file:py-2 file:text-xs file:font-semibold file:text-[#7a1424] hover:file:bg-[#f6d5db]">
                        <p class="mt-1 text-xs text-slate-400">JPG, PNG, WEBP - អតិបរមា 2MB</p>
                        @error('profile_picture')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            {{-- ACCOUNT --}}
            <section class="form-card overflow-hidden rounded-2xl border border-[#efe3e5] bg-white shadow-sm">
                <div class="border-b border-[#f3e8ea] bg-[#fdf4f5] px-6 py-5">
                    <h2 class="font-display text-lg font-bold text-[#3b0a12]">ព័ត៌មានគណនី · Account</h2>
                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">
                    <div>
                        <label for="username" class="{{ $labelClass }}">ឈ្មោះអ្នកប្រើ <span class="font-normal text-slate-400">· Username</span></label>
                        <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" class="{{ $inputClass }}">
                        @error('username')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="email" class="{{ $labelClass }}">អ៊ីមែល <span class="font-normal text-slate-400">· Email</span></label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="{{ $inputClass }}">
                        @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password" class="{{ $labelClass }}">ពាក្យសម្ងាត់ថ្មី <span class="font-normal text-slate-400">· New password (មិនចាំបាច់)</span></label>
                        <div class="relative">
                            <input id="password" name="password" type="password" oninput="checkPasswordStrength(this.value)" class="{{ $inputClass }} pr-11">
                            <button type="button" onclick="togglePassword('password', this)" aria-label="បង្ហាញ/លាក់ពាក្យសម្ងាត់"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#7a1424]">
                                <i class="fas fa-eye-slash text-sm"></i>
                            </button>
                        </div>
                        <div class="mt-3">
                            <div class="flex h-1.5 gap-1">
                                <div id="bar-1" class="flex-1 rounded-full bg-slate-200 transition-colors duration-200"></div>
                                <div id="bar-2" class="flex-1 rounded-full bg-slate-200 transition-colors duration-200"></div>
                                <div id="bar-3" class="flex-1 rounded-full bg-slate-200 transition-colors duration-200"></div>
                                <div id="bar-4" class="flex-1 rounded-full bg-slate-200 transition-colors duration-200"></div>
                            </div>
                            <p id="strength-text" class="mt-1 text-xs text-slate-400">ត្រូវការយ៉ាងហោចណាស់ 8 តួអក្សរ</p>
                            <ul id="strength-checklist" class="mt-1.5 grid grid-cols-2 gap-x-3 gap-y-0.5 text-[11px] text-slate-400">
                                <li id="chk-length"><i class="fas fa-circle text-[5px] align-middle mr-1"></i>8+ តួអក្សរ</li>
                                <li id="chk-upper"><i class="fas fa-circle text-[5px] align-middle mr-1"></i>អក្សរធំ (A-Z)</li>
                                <li id="chk-lower"><i class="fas fa-circle text-[5px] align-middle mr-1"></i>អក្សរតូច (a-z)</li>
                                <li id="chk-number"><i class="fas fa-circle text-[5px] align-middle mr-1"></i>លេខ (0-9)</li>
                                <li id="chk-symbol"><i class="fas fa-circle text-[5px] align-middle mr-1"></i>និមិត្តសញ្ញា (!@#$...)</li>
                            </ul>
                        </div>
                        @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="{{ $labelClass }}">បញ្ជាក់ពាក្យសម្ងាត់ <span class="font-normal text-slate-400">· Confirm password</span></label>
                        <div class="relative">
                            <input id="password_confirmation" name="password_confirmation" type="password" class="{{ $inputClass }} pr-11">
                            <button type="button" onclick="togglePassword('password_confirmation', this)" aria-label="បង្ហាញ/លាក់ពាក្យសម្ងាត់"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#7a1424]">
                                <i class="fas fa-eye-slash text-sm"></i>
                            </button>
                        </div>
                        <p id="match-text" class="mt-2 text-xs text-slate-400">ត្រូវតែផ្គូផ្គងគ្នាជាមួយ password ខាងលើ</p>
                        @error('password_confirmation')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="role_id" class="{{ $labelClass }}">តួនាទី <span class="font-normal text-slate-400">· Role</span></label>
                        <select id="role_id" name="role_id" class="{{ $selectClass }}">
                            @foreach ($roles as $item)
                                <option value="{{ $item->role_id }}" @selected(old('role_id', $user->role_id) == $item->role_id)>{{ $item->role_name }}</option>
                            @endforeach
                        </select>
                        @error('role_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="gender_id" class="{{ $labelClass }}">ភេទ <span class="font-normal text-slate-400">· Gender</span></label>
                        <select id="gender_id" name="gender_id" class="{{ $selectClass }}">
                            <option value="">-- ជ្រើសរើសភេទ --</option>
                            @foreach ($genders as $item)
                                <option value="{{ $item->gender_id }}" @selected(old('gender_id', $user->gender_id) == $item->gender_id)>{{ $item->gender_name }}</option>
                            @endforeach
                        </select>
                        @error('gender_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>


                    {{-- ACTIVE --}}
                    <div class="flex items-center justify-between rounded-xl border border-[#ecd48a] bg-[#fdf6e0]/60 p-4 sm:col-span-2">
                        <div>
                            <h3 class="text-sm font-bold text-[#3b0a12]">ស្ថានភាពគណនី · Active account</h3>
                            <p class="mt-1 text-xs text-slate-500">បើក ឬបិទការប្រើប្រាស់គណនីនេះ។</p>
                        </div>

                        <label class="relative inline-flex cursor-pointer items-center">
                            {{-- sends 0 when the switch is off --}}
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="peer sr-only">
                            <div class="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 peer-focus:ring-4 peer-focus:ring-emerald-200 after:absolute after:left-[3px] after:top-[3px] after:h-[18px] after:w-[18px] after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:translate-x-5"></div>
                        </label>
                    </div>
                </div>
            </section>

            {{-- ACTIONS --}}
            <div class="flex flex-col-reverse justify-end gap-3 rounded-2xl border border-[#e3c4ca] border-t-2 border-t-[#d9a521] bg-white p-4 shadow-lg sm:flex-row sm:px-6">
                <a href="{{ route('admin.users.index') }}"
                   class="inline-flex items-center justify-center rounded-xl border border-[#e3c4ca] px-6 py-3 text-sm font-semibold text-[#7a1424] transition hover:bg-[#fdf4f5]">
                    បោះបង់
                </a>

                <button type="submit" id="submit-btn"
                        class="btn-gold inline-flex items-center justify-center gap-2 rounded-xl px-7 py-3 text-sm font-bold shadow-md shadow-[#d9a521]/30 transition hover:-translate-y-0.5">
                    <i class="fas fa-check text-xs"></i>
                    រក្សាទុកការកែប្រែ
                </button>
            </div>
        </form>
    </div>
</div>

{{-- SweetAlert2: បង្ហាញ validation errors ទាំងអស់ជា alert តែមួយ --}}
@if ($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Swal.fire({
                icon: 'error',
                title: 'សូមពិនិត្យទិន្នន័យឡើងវិញ',
                html: `<ul style="text-align:left; padding-left: 20px; margin:0;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                       </ul>`,
                confirmButtonText: 'យល់ព្រម',
                confirmButtonColor: '#7a1424',
            });
        });
    </script>
@endif

{{-- SweetAlert2: បង្ហាញ success message (ករណី redirect មកទំព័រនេះវិញ) --}}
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
{{-- close eye and open eye icons --}}
<script>
function togglePassword(id, btn) {
    const input = document.getElementById(id);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    }
}

function checkPasswordStrength(value) {
    const checks = {
        length: value.length >= 8,
        upper: /[A-Z]/.test(value),
        lower: /[a-z]/.test(value),
        number: /[0-9]/.test(value),
        symbol: /[^A-Za-z0-9]/.test(value),
    };

    Object.keys(checks).forEach(key => {
        const el = document.getElementById('chk-' + key);
        const icon = el.querySelector('i');
        if (checks[key]) {
            el.classList.remove('text-slate-400');
            el.classList.add('text-emerald-600');
            icon.classList.replace('fa-circle', 'fa-circle-check');
            icon.classList.remove('text-[5px]');
        } else {
            el.classList.remove('text-emerald-600');
            el.classList.add('text-slate-400');
            icon.classList.replace('fa-circle-check', 'fa-circle');
            icon.classList.add('text-[5px]');
        }
    });

    const score = Object.values(checks).filter(Boolean).length; // 0-5
    const bars = [
        document.getElementById('bar-1'),
        document.getElementById('bar-2'),
        document.getElementById('bar-3'),
        document.getElementById('bar-4'),
    ];
    const text = document.getElementById('strength-text');

    bars.forEach(b => b.className = 'flex-1 rounded-full bg-slate-200 transition-colors duration-200');

    if (value.length === 0) {
        text.textContent = 'ត្រូវការយ៉ាងហោចណាស់ 8 តួអក្សរ';
        text.className = 'text-xs mt-1 text-slate-400';
        checkPasswordMatch();
        return;
    }

    let level = 0;
    let color = 'bg-red-500';
    let label = 'ខ្សោយ (Weak)';
    let labelColor = 'text-red-500';

    if (score <= 2) {
        level = 1; color = 'bg-red-500'; label = 'ខ្សោយ (Weak)'; labelColor = 'text-red-500';
    } else if (score === 3) {
        level = 2; color = 'bg-amber-500'; label = 'មធ្យម (Medium)'; labelColor = 'text-amber-500';
    } else if (score === 4) {
        level = 3; color = 'bg-blue-500'; label = 'ល្អ (Good)'; labelColor = 'text-blue-500';
    } else if (score === 5) {
        level = 4; color = 'bg-emerald-500'; label = 'ខ្លាំង (Strong)'; labelColor = 'text-emerald-500';
    }

    for (let i = 0; i < level; i++) {
        bars[i].className = 'flex-1 rounded-full ' + color + ' transition-colors duration-200';
    }

    text.textContent = label;
    text.className = 'text-xs mt-1 font-medium ' + labelColor;

    checkPasswordMatch();
}

function checkPasswordMatch() {
    const pw = document.getElementById('password').value;
    const confirm = document.getElementById('password_confirmation').value;
    const matchText = document.getElementById('match-text');

    if (confirm.length === 0) {
        matchText.textContent = 'ត្រូវតែផ្គូផ្គងគ្នាជាមួយ password ខាងលើ';
        matchText.className = 'text-xs mt-1 text-slate-400';
        return;
    }

    if (pw === confirm) {
        matchText.textContent = 'Password ត្រូវគ្នា ✓';
        matchText.className = 'text-xs mt-1 text-emerald-600 font-medium';
    } else {
        matchText.textContent = 'Password មិនត្រូវគ្នាទេ ✗';
        matchText.className = 'text-xs mt-1 text-red-500 font-medium';
    }
}

document.getElementById('password_confirmation').addEventListener('input', checkPasswordMatch);

// profile picture preview
document.getElementById('profile_picture').addEventListener('change', function (e) {
    const file = e.target.files[0];
    if (!file) return;

    if (!file.type.startsWith('image/')) {
        Swal.fire({ icon: 'error', title: 'ឯកសារមិនត្រឹមត្រូវ', text: 'សូមជ្រើសរើសរូបភាព។', confirmButtonColor: '#7a1424', confirmButtonText: 'យល់ព្រម' });
        this.value = '';
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        Swal.fire({ icon: 'error', title: 'រូបភាពធំពេក', text: 'រូបភាពមិនអាចលើសពី 2MB បានទេ។', confirmButtonColor: '#7a1424', confirmButtonText: 'យល់ព្រម' });
        this.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = function (ev) {
        const img = document.getElementById('photoPreview');
        img.src = ev.target.result;
        img.classList.remove('hidden');
        document.getElementById('photoPlaceholder').classList.add('hidden');
    };
    reader.readAsDataURL(file);
});
</script>
@endsection