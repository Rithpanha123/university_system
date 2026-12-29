<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request an account</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #f7f3f3; color: #342126; font-family: Arial, sans-serif; }
        main { width: min(100%, 480px); padding: 36px; border: 1px solid #eadbdd; border-radius: 18px; background: white; box-shadow: 0 18px 48px #3b0a1214; }
        h1 { margin: 0 0 8px; color: #5a0f1b; }
        p { color: #6b5b5e; line-height: 1.5; }
        label { display: block; margin-top: 18px; font-size: 14px; font-weight: 600; }
        input, select { width: 100%; margin-top: 7px; padding: 12px; border: 1px solid #d9c9cc; border-radius: 9px; font: inherit; }
        input[readonly] { background: #f8f6f6; color: #6b5b5e; }
        button { width: 100%; margin-top: 24px; padding: 13px; border: 0; border-radius: 9px; background: #7a1424; color: white; font: inherit; font-weight: 700; cursor: pointer; }
        .error { margin-top: 6px; color: #a11b31; font-size: 13px; }
        .hint { margin-bottom: 4px; font-size: 14px; }
    </style>
</head>
<body>
<main>
    <h1>Request an account</h1>
    <p class="hint">Google verified your email. Complete the form below to request access. An administrator must approve your account before you can sign in.</p>

    <form method="POST" action="{{ route('account-registration.store') }}">
        @csrf

        <label for="name">Full name</label>
        <input id="name" name="name" value="{{ old('name', $googleRegistration['name']) }}" maxlength="150" required autocomplete="name">
        @error('name') <div class="error">{{ $message }}</div> @enderror

        <label for="email">Google email</label>
        <input id="email" type="email" value="{{ $googleRegistration['email'] }}" readonly>

        <label for="phone_number">Phone number</label>
        <input id="phone_number" name="phone_number" value="{{ old('phone_number') }}" maxlength="20" required autocomplete="tel">
        @error('phone_number') <div class="error">{{ $message }}</div> @enderror

        <label for="account_type">Account type</label>
        <select id="account_type" name="account_type" required>
            <option value="">Choose student or staff</option>
            <option value="student" @selected(old('account_type') === 'student')>Student</option>
            <option value="staff" @selected(old('account_type') === 'staff')>Staff</option>
        </select>
        @error('account_type') <div class="error">{{ $message }}</div> @enderror

        <button type="submit">Submit for approval</button>
    </form>
</main>
</body>
</html>
