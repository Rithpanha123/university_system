<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetOtpMail;
use App\Models\AccountRegistrationRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class AuthController extends Controller
{
    public function dashboard()
    {
        $user = auth()->user();

        return view('auth.login', compact('user'));
    }

    public function index()
    {
        $seconds = 0;

        // Check Session lockout_until when User Refresh Page (GET Request)
        if (session()->has('lockout_until')) {
            $remaining = session('lockout_until') - time();

            if ($remaining > 0) {
                $seconds = $remaining;
            } else {
                // if end of time delete session
                session()->forget(['lockout_until', 'lockout_seconds']);
            }
        }

        return view('auth.login', compact('seconds'));
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identity = trim($validated['username']);
        $throttleKey = Str::lower($identity).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            session(['lockout_seconds' => $seconds]);
            session(['lockout_until' => time() + $seconds]);

            return back()->withErrors([
                'username' => "Too many login attempts. Please try again in $seconds seconds.",
            ])->with('lockout_seconds', $seconds)->onlyInput('username');
        }

        $user = User::query()
            ->where('username', $identity)
            ->orWhereRaw('LOWER(email) = ?', [Str::lower($identity)])
            ->first();

        if ($user && $user->is_active && Hash::check($validated['password'], $user->getAuthPassword())) {
            Auth::login($user, $request->boolean('remember'));
            $user->forceFill(['last_login' => now()])->save();

            RateLimiter::clear($throttleKey);
            session()->forget(['lockout_until', 'lockout_seconds']);
            $request->session()->regenerate();

            return redirect()->route('dashboard');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'username' => 'Email/username or password is incorrect.',
        ])->onlyInput('username');
    }

    public function redirectToGoogle()
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google sign-in is not configured. Set the Google OAuth credentials first.',
            ]);
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'email', 'profile'])
            ->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google sign-in was cancelled or could not be completed.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $exception) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google sign-in expired. Please try again.',
            ]);
        }

        $email = Str::lower(trim((string) $googleUser->getEmail()));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ($googleUser->user['verified_email'] ?? false) !== true) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google did not provide a verified email address.',
            ]);
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user && ! $user->is_active) {
            return redirect()->route('login')->withErrors([
                'google' => 'This account is inactive. Contact an administrator for help.',
            ]);
        }

        if (! $user) {
            $registration = AccountRegistrationRequest::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();

            if ($registration && $registration->status === 'pending') {
                $request->session()->put('account_registration_email', $email);

                return redirect()->route('account-registration.pending');
            }

            $request->session()->put('google_registration', [
                'email' => $email,
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
            ]);

            return redirect()->route('account-registration.create');
        }

        Auth::login($user);
        $user->forceFill(['last_login' => now()])->save();
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password', [
            'email' => session('password_reset_email'),
        ]);
    }

    public function sendPasswordResetOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = 'password-reset-send:'.hash('sha256', $email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            return back()->withErrors([
                'email' => 'Please wait before requesting another code.',
            ])->withInput();
        }

        RateLimiter::hit($throttleKey, 60);
        $request->session()->put('password_reset_email', $email);

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('is_active', true)
            ->first();

        if ($user) {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $now = now();

            DB::table('password_reset_otps')->updateOrInsert(
                ['email' => $email],
                [
                    'token_hash' => Hash::make($otp),
                    'expires_at' => $now->copy()->addMinutes(10),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            Mail::to($email)->send(new PasswordResetOtpMail($otp));
        }

        return redirect()->route('password.otp.request')->with(
            'status',
            'If an active account uses that email, a verification code has been sent.'
        );
    }

    public function resetPasswordWithOtp(Request $request)
    {
        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ]);

        $email = $request->session()->get('password_reset_email');

        if (! $email) {
            return redirect()->route('password.otp.request')->withErrors([
                'email' => 'Request a password reset code first.',
            ]);
        }

        $throttleKey = 'password-reset-verify:'.hash('sha256', $email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors([
                'otp' => 'Too many incorrect attempts. Request a new code later.',
            ]);
        }

        $reset = DB::transaction(function () use ($email, $validated) {
            $record = DB::table('password_reset_otps')
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if (! $record || now()->greaterThan($record->expires_at) || ! Hash::check($validated['otp'], $record->token_hash)) {
                return false;
            }

            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $user) {
                return false;
            }

            $user->password_hash = Hash::make($validated['password']);
            $user->save();
            DB::table('password_reset_otps')->where('email', $email)->delete();

            return true;
        });

        if (! $reset) {
            RateLimiter::hit($throttleKey, 600);

            return back()->withErrors([
                'otp' => 'The code is invalid or expired. Request a new code and try again.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear('password-reset-send:'.hash('sha256', $email.'|'.$request->ip()));
        $request->session()->forget('password_reset_email');

        return redirect()->route('login')->with(
            'status',
            'Your password has been reset. You can now sign in with your email and new password.'
        );
    }

    // Method for update session
    public function updateLockoutSession(Request $request)
    {
        $seconds = $request->input('seconds');
        if ($seconds !== null && $seconds > 0) {
            session(['lockout_seconds' => $seconds]);

            return response()->json(['success' => true, 'seconds' => $seconds]);
        } else {
            session()->forget('lockout_seconds');
            session()->forget('lockout_until');

            return response()->json(['success' => true, 'seconds' => 0, 'closed' => true]);
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /**
     * Get user's profile picture URL or generate avatar
     */
    public function getAvatarUrlAttribute()
    {
        // ប្រសិនបើមានរូបភាពក្នុង Database
        if ($this->profile_picture) {
            return asset('storage/'.$this->profile_picture);
        }

        // ប្រសិនបើគ្មានរូបភាព បង្កើត Avatar URL
        return $this->getAvatarUrl();
    }

    /**
     * Get avatar with first letter
     */
    public function getAvatarLetterAttribute()
    {
        // យកអក្សរដំបូងពី username
        return strtoupper(substr($this->username, 0, 2));
    }

    /**
     * Generate avatar URL using UI Avatars API
     */
    public function getAvatarUrl()
    {
        $name = urlencode($this->username);
        $backgroundColor = $this->getAvatarColor();

        // ប្រើ UI Avatars API (Free)
        return "https://ui-avatars.com/api/?name={$name}&background={$backgroundColor}&color=fff&size=128&rounded=true&bold=true";
    }

    /**
     * Get random color for avatar based on user id
     */
    private function getAvatarColor()
    {
        $colors = [
            '1abc9c', '2ecc71', '3498db', '9b59b6',
            'e67e22', 'e74c3c', '1abc9c', '2c3e50',
            '16a085', '27ae60', '2980b9', '8e44ad',
            'd35400', 'c0392b', '7f8c8d', '2c3e50',
        ];

        return $colors[$this->user_id % count($colors)];
    }

    /**
     * Get user's display name
     */
    public function getDisplayNameAttribute()
    {
        return $this->username;
    }

    /**
     * Get user's role display
     */
    public function getRoleDisplayAttribute()
    {
        if ($this->role) {
            return $this->role->role_name;
        }

        return 'User';
    }
}
