<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class PasswordResetOtpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('user_id');
            $table->string('username')->unique();
            $table->string('password_hash');
            $table->string('email')->nullable()->unique();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login')->nullable();
            $table->string('profile_picture')->nullable();
            $table->timestamps();
        });

        Schema::create('password_reset_otps', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token_hash');
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::create('account_registration_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->string('phone_number', 20);
            $table->string('account_type', 20);
            $table->string('status', 20)->default('pending');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->bigIncrements('role_id');
            $table->string('role_name');
            $table->string('role_code')->nullable();
            $table->boolean('is_active')->default(true);
        });
    }

    public function test_it_emails_a_one_time_code_and_resets_the_password(): void
    {
        Mail::fake();

        DB::table('users')->insert([
            'username' => 'test-user',
            'password_hash' => Hash::make('OldPassword123!'),
            'email' => 'user@example.com',
            'role_id' => 5,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post(route('password.otp.send'), ['email' => 'USER@example.com'])
            ->assertRedirect(route('password.otp.request'));

        $otp = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return $mail->hasTo('user@example.com');
        });

        $this->post(route('password.otp.verify'), [
            'otp' => $otp,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('login'));

        $user = DB::table('users')->where('email', 'user@example.com')->first();
        $this->assertTrue(Hash::check('NewPassword123!', $user->password_hash));
        $this->assertDatabaseMissing('password_reset_otps', ['email' => 'user@example.com']);

        $this->post(route('password.otp.verify'), [
            'otp' => $otp,
            'password' => 'AnotherPassword123!',
            'password_confirmation' => 'AnotherPassword123!',
        ])->assertRedirect(route('password.otp.request'));

        $user = DB::table('users')->where('email', 'user@example.com')->first();
        $this->assertTrue(Hash::check('NewPassword123!', $user->password_hash));
    }

    public function test_unknown_email_gets_the_same_request_response_without_an_email(): void
    {
        Mail::fake();

        $this->post(route('password.otp.send'), ['email' => 'unknown@example.com'])
            ->assertRedirect(route('password.otp.request'))
            ->assertSessionHas('status');

        Mail::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_otps', ['email' => 'unknown@example.com']);
    }

    public function test_google_sign_in_authenticates_an_active_user_with_a_verified_registered_email(): void
    {
        DB::table('users')->insert([
            'username' => 'test-user',
            'password_hash' => Hash::make('OldPassword123!'),
            'email' => 'user@example.com',
            'role_id' => 5,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $googleUser = GoogleUser::fake(['email' => 'USER@example.com']);
        $googleUser->user['verified_email'] = true;
        Socialite::fake('google', $googleUser);

        $this->get(route('google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_google_sign_in_redirects_an_unregistered_user_to_the_registration_form(): void
    {
        $googleUser = GoogleUser::fake(['email' => 'unknown@example.com']);
        $googleUser->name = 'New Applicant';
        $googleUser->user['verified_email'] = true;
        Socialite::fake('google', $googleUser);

        $this->get(route('google.callback'))
            ->assertRedirect(route('account-registration.create'))
            ->assertSessionHas('google_registration.email', 'unknown@example.com')
            ->assertSessionHas('google_registration.name', 'New Applicant');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unknown@example.com']);
    }

    public function test_google_registration_form_saves_a_pending_request_without_creating_an_account(): void
    {
        $googleUser = GoogleUser::fake(['email' => 'new@example.com']);
        $googleUser->user['verified_email'] = true;
        Socialite::fake('google', $googleUser);

        $this->get(route('google.callback'))
            ->assertRedirect(route('account-registration.create'));

        $this->get(route('account-registration.create'))
            ->assertOk()
            ->assertSee('Request an account');

        $this->post(route('account-registration.store'), [
            'name' => 'New Applicant',
            'phone_number' => '+85512345678',
            'account_type' => 'student',
        ])->assertRedirect(route('account-registration.pending'));

        $this->assertDatabaseHas('account_registration_requests', [
            'email' => 'new@example.com',
            'name' => 'New Applicant',
            'account_type' => 'student',
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_admin_approval_creates_an_active_user_with_only_the_requested_role(): void
    {
        DB::table('roles')->insert([
            ['role_id' => 1, 'role_name' => 'Administrator', 'role_code' => 'ADMIN', 'is_active' => true],
            ['role_id' => 2, 'role_name' => 'Student', 'role_code' => 'STUDENT', 'is_active' => true],
        ]);

        DB::table('users')->insert([
            'user_id' => 1,
            'username' => 'admin',
            'password_hash' => Hash::make('AdminPassword123!'),
            'email' => 'admin@example.com',
            'role_id' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $requestId = DB::table('account_registration_requests')->insertGetId([
            'name' => 'New Student',
            'email' => 'student@example.com',
            'phone_number' => '+85512345678',
            'account_type' => 'student',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(\App\Models\User::query()->findOrFail(1))
            ->get(route('admin.account-requests.index'))
            ->assertOk()
            ->assertSee('student@example.com');

        $this->actingAs(\App\Models\User::query()->findOrFail(1))
            ->post(route('admin.account-requests.approve', $requestId))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'student@example.com',
            'role_id' => 2,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('account_registration_requests', [
            'id' => $requestId,
            'status' => 'approved',
            'reviewed_by' => 1,
        ]);
    }

    public function test_password_login_accepts_the_registered_email_address(): void
    {
        DB::table('users')->insert([
            'username' => 'test-user',
            'password_hash' => Hash::make('OldPassword123!'),
            'email' => 'user@example.com',
            'role_id' => 5,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post(route('login.post'), [
            'username' => 'USER@example.com',
            'password' => 'OldPassword123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }
}
