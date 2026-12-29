<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration pending</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #f7f3f3; color: #342126; font-family: Arial, sans-serif; }
        main { width: min(100%, 520px); padding: 40px; border: 1px solid #eadbdd; border-radius: 18px; background: white; text-align: center; box-shadow: 0 18px 48px #3b0a1214; }
        h1 { color: #5a0f1b; }
        p { color: #6b5b5e; line-height: 1.6; }
        a { display: inline-block; margin-top: 12px; color: #7a1424; font-weight: 700; }
        .email { color: #342126; font-weight: 600; }
    </style>
</head>
<body>
<main>
    <h1>Request submitted</h1>
    <p>Your {{ $registration->account_type }} account request for <span class="email">{{ $registration->email }}</span> is waiting for administrator approval.</p>
    <p>You can return here by choosing Continue with Google after your request is reviewed.</p>
    <a href="{{ route('login') }}">Back to sign in</a>
</main>
</body>
</html>
