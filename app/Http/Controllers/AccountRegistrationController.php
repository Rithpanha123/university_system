<?php

namespace App\Http\Controllers;

use App\Models\AccountRegistrationRequest as RegistrationRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountRegistrationController extends Controller
{
    public function create(Request $request)
    {
        $googleRegistration = $request->session()->get('google_registration');

        if (! $googleRegistration) {
            return redirect()->route('login')->withErrors([
                'google' => 'Continue with Google before completing the registration form.',
            ]);
        }

        return view('auth.register', compact('googleRegistration'));
    }

    public function store(Request $request)
    {
        $googleRegistration = $request->session()->get('google_registration');

        if (! $googleRegistration) {
            return redirect()->route('login')->withErrors([
                'google' => 'Continue with Google before completing the registration form.',
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone_number' => ['required', 'string', 'max:20'],
            'account_type' => ['required', 'in:student,staff'],
        ]);

        $email = $googleRegistration['email'];

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $request->session()->forget('google_registration');

            return redirect()->route('login')->withErrors([
                'google' => 'An account already exists for this Google email. Sign in or contact an administrator.',
            ]);
        }

        $registration = RegistrationRequest::query()->firstOrNew(['email' => $email]);

        if ($registration->exists && $registration->status === 'pending') {
            $request->session()->put('account_registration_email', $email);
            $request->session()->forget('google_registration');

            return redirect()->route('account-registration.pending');
        }

        if ($registration->exists && $registration->status === 'approved') {
            return redirect()->route('login')->withErrors([
                'google' => 'This registration has already been approved. Continue with Google to sign in.',
            ]);
        }

        $registration->fill([
            'name' => trim($validated['name']),
            'phone_number' => trim($validated['phone_number']),
            'account_type' => $validated['account_type'],
            'status' => 'pending',
            'reviewed_by' => null,
            'reviewed_at' => null,
        ])->save();

        $request->session()->put('account_registration_email', $email);
        $request->session()->forget('google_registration');

        return redirect()->route('account-registration.pending');
    }

    public function pending(Request $request)
    {
        $email = $request->session()->get('account_registration_email');
        $registration = $email
            ? RegistrationRequest::query()->where('email', $email)->first()
            : null;

        if (! $registration || $registration->status !== 'pending') {
            return redirect()->route('login')->withErrors([
                'google' => 'No pending account registration was found.',
            ]);
        }

        return view('auth.registration-pending', compact('registration'));
    }

    public function index()
    {
        $registrations = RegistrationRequest::query()
            ->where('status', 'pending')
            ->latest()
            ->paginate(20);

        return view('layouts.admin.account-requests', compact('registrations'));
    }

    public function approve(Request $request, RegistrationRequest $registrationRequest)
    {
        if ($registrationRequest->status !== 'pending') {
            return back()->withErrors(['request' => 'This registration request has already been reviewed.']);
        }

        $role = $this->roleForAccountType($registrationRequest->account_type);

        if (! $role) {
            return back()->withErrors([
                'request' => 'No active '.strtoupper($registrationRequest->account_type).' role is configured. Create that role before approving this request.',
            ]);
        }

        $result = DB::transaction(function () use ($registrationRequest, $role, $request) {
            $registration = RegistrationRequest::query()
                ->whereKey($registrationRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($registration->status !== 'pending') {
                return 'reviewed';
            }

            $activeRole = Role::query()
                ->whereKey($role->getKey())
                ->where('is_active', true)
                ->first();

            if (! $activeRole) {
                return 'role-inactive';
            }

            if (User::query()->whereRaw('LOWER(email) = ?', [Str::lower($registration->email)])->exists()) {
                return 'existing-account';
            }

            User::query()->create([
                'username' => $this->uniqueUsername($registration->name, $registration->email),
                'email' => $registration->email,
                'password_hash' => Hash::make(Str::random(64)),
                'role_id' => $activeRole->role_id,
                'is_active' => true,
            ]);

            $registration->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->user_id,
                'reviewed_at' => now(),
            ]);

            return 'approved';
        });

        if ($result === 'existing-account') {
            return back()->withErrors([
                'request' => 'An account already exists for this email. Review the existing account instead.',
            ]);
        }

        if ($result === 'reviewed') {
            return back()->withErrors(['request' => 'This registration request has already been reviewed.']);
        }

        if ($result === 'role-inactive') {
            return back()->withErrors(['request' => 'The requested role was deactivated before approval.']);
        }

        return back()->with('success', 'The account was approved. The applicant can now sign in with Google.');
    }

    public function reject(Request $request, RegistrationRequest $registrationRequest)
    {
        $rejected = DB::transaction(function () use ($registrationRequest, $request) {
            $registration = RegistrationRequest::query()
                ->whereKey($registrationRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($registration->status !== 'pending') {
                return false;
            }

            $registration->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->user_id,
                'reviewed_at' => now(),
            ]);

            return true;
        });

        if (! $rejected) {
            return back()->withErrors(['request' => 'This registration request has already been reviewed.']);
        }

        return back()->with('success', 'The registration request was rejected.');
    }

    private function roleForAccountType(string $accountType): ?Role
    {
        $identifiers = array_map(
            fn (string $identifier) => mb_strtolower(trim($identifier)),
            array_merge([$accountType], config("permissions.role_aliases.{$accountType}", []))
        );

        return Role::query()
            ->where('is_active', true)
            ->get()
            ->first(fn (Role $role) => in_array(
                mb_strtolower(trim($role->role_name)),
                $identifiers,
                true
            ));
    }

    private function uniqueUsername(string $name, string $email): string
    {
        $base = Str::limit(Str::slug($name) ?: Str::before($email, '@'), 40, '');
        $username = $base;
        $suffix = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = Str::limit($base, 45, '').'-'.$suffix++;
        }

        return $username;
    }
}
