<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Super Admin Access — TravelNest</title>
    <meta name="description" content="Secure Super Admin access to the TravelNest operations platform.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --ink: #172d35;
            --muted: #718087;
            --orange: #e78332;
            --line: #e7e9e7;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: #f5f6f4;
            color: var(--ink);
            font-family: 'DM Sans', sans-serif;
        }
        .super-login {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(390px, .82fr);
        }
        .super-login-brand {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: clamp(32px, 6vw, 88px);
            color: white;
            background:
                radial-gradient(circle at 75% 22%, rgba(245, 158, 72, .24), transparent 30%),
                linear-gradient(145deg, #17343c, #10252d 72%);
        }
        .super-login-logo { display: flex; align-items: center; gap: 12px; font: 700 20px 'Space Grotesk', sans-serif; }
        .super-login-logo i {
            display: grid; width: 42px; height: 42px; place-items: center;
            border-radius: 13px; background: var(--orange); color: white;
        }
        .super-login-copy { max-width: 580px; padding: 48px 0; }
        .super-login-eyebrow {
            display: inline-flex; gap: 8px; align-items: center; margin-bottom: 20px;
            color: #ffc184; font-size: 12px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase;
        }
        .super-login-copy h1 { max-width: 540px; margin: 0 0 18px; font: 600 clamp(38px, 5vw, 64px)/1.08 'Space Grotesk', sans-serif; }
        .super-login-copy p { max-width: 500px; color: #c3ced0; font-size: 17px; line-height: 1.7; }
        .super-login-foot { color: #9daeb1; font-size: 13px; }
        .super-login-panel { display: grid; place-items: center; padding: 32px; }
        .super-login-card { width: min(100%, 440px); padding: clamp(28px, 4vw, 44px); border: 1px solid var(--line); border-radius: 22px; background: white; box-shadow: 0 24px 70px rgba(25, 45, 50, .09); }
        .super-login-card h2 { margin: 0 0 8px; font: 600 28px 'Space Grotesk', sans-serif; }
        .super-login-card .intro { margin: 0 0 28px; color: var(--muted); line-height: 1.6; }
        .super-login-label { display: block; margin: 0 0 8px; font-size: 13px; font-weight: 700; }
        .super-login-input {
            width: 100%; height: 48px; margin-bottom: 18px; padding: 0 14px;
            border: 1px solid #dfe4e2; border-radius: 10px; outline: none; font: inherit;
        }
        .super-login-input:focus { border-color: var(--orange); box-shadow: 0 0 0 3px rgba(231, 131, 50, .14); }
        .super-login-options { display: flex; justify-content: space-between; align-items: center; margin: 2px 0 22px; color: var(--muted); font-size: 13px; }
        .super-login-options label { display: flex; gap: 8px; align-items: center; }
        .super-login-options a { color: #536a70; text-decoration: none; }
        .super-login-options a:hover { color: var(--orange); }
        .super-login-submit {
            display: flex; width: 100%; min-height: 50px; justify-content: center; align-items: center; gap: 9px;
            border: 0; border-radius: 10px; background: var(--orange); color: white;
            font: 700 15px 'DM Sans', sans-serif; cursor: pointer;
        }
        .super-login-submit:hover { background: #d97020; }
        .super-login-error { margin: 0 0 18px; padding: 12px 14px; border-radius: 10px; background: #fff0ef; color: #9d332d; font-size: 13px; }
        .super-login-success { margin: 0 0 18px; padding: 12px 14px; border-radius: 10px; background: #eaf7ef; color: #216b42; font-size: 13px; }
        .super-login-links { display: flex; justify-content: space-between; gap: 12px; margin-top: 24px; font-size: 13px; }
        .super-login-links a { color: #55686e; text-decoration: none; }
        .super-login-links a:hover { color: var(--orange); }
        .super-login-secure { display: flex; gap: 8px; align-items: center; margin-top: 24px; color: var(--muted); font-size: 12px; }
        .super-login-secure i { color: #26866c; }
        @media (max-width: 850px) {
            .super-login { grid-template-columns: 1fr; }
            .super-login-brand { min-height: 280px; padding: 28px; }
            .super-login-copy { padding: 40px 0 18px; }
            .super-login-copy h1 { font-size: 40px; }
            .super-login-panel { padding: 24px; }
        }
        @media (max-width: 460px) {
            .super-login-panel { padding: 14px; }
            .super-login-card { padding: 24px 20px; }
            .super-login-links { flex-direction: column; }
        }
    </style>
</head>
<body>
    @php($mode = $mode ?? 'login')
    <main class="super-login">
        <section class="super-login-brand">
            <a class="super-login-logo" href="{{ route('home') }}" style="color:inherit;text-decoration:none;">
                <i class="fa-solid fa-globe"></i>
                <span>TravelNest</span>
            </a>
            <div class="super-login-copy">
                <div class="super-login-eyebrow"><i class="fa-solid fa-shield-halved"></i> Restricted workspace</div>
                <h1>One view of your entire travel business.</h1>
                <p>Review platform activity, oversee agency operations, and manage the tools that keep every journey moving.</p>
            </div>
            <div class="super-login-foot">Authorized Super Administrators only · TravelNest Operations</div>
        </section>

        <section class="super-login-panel">
            <div class="super-login-card">
                <h2>
                    @if ($mode === 'forgot')
                        Forgot password
                    @elseif ($mode === 'reset')
                        Choose a new password
                    @else
                        Sign in as Super Admin
                    @endif
                </h2>
                <p class="intro">
                    @if ($mode === 'forgot')
                        Enter your Super Admin email and we’ll send password reset instructions if the account is eligible.
                    @elseif ($mode === 'reset')
                        Set a new password with at least 16 characters.
                    @else
                        Use your designated Super Admin account to continue.
                    @endif
                </p>

                @if ($errors->any())
                    <div class="super-login-error" role="alert">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif
                @if (session('status'))
                    <div class="super-login-success" role="status">{{ session('status') }}</div>
                @endif

                @if ($mode === 'forgot')
                    <form method="POST" action="{{ route('super-admin.password.email') }}">
                @elseif ($mode === 'reset')
                    <form method="POST" action="{{ route('super-admin.password.update') }}">
                @else
                    <form method="POST" action="{{ route('super-admin.login.submit') }}">
                @endif
                    @csrf
                    @if ($mode === 'reset')
                        <input type="hidden" name="token" value="{{ old('token', $token ?? '') }}">
                    @endif

                    <label class="super-login-label" for="superAdminEmail">Email address</label>
                    <input class="super-login-input" id="superAdminEmail" name="email" type="email"
                        value="{{ old('email', $email ?? '') }}" placeholder="name@company.com"
                        autocomplete="username" required autofocus>

                    @if ($mode === 'reset')
                        <label class="super-login-label" for="superAdminPassword">New password</label>
                        <input class="super-login-input" id="superAdminPassword" name="password" type="password"
                            autocomplete="new-password" minlength="16" required>

                        <label class="super-login-label" for="superAdminPasswordConfirmation">Confirm new password</label>
                        <input class="super-login-input" id="superAdminPasswordConfirmation"
                            name="password_confirmation" type="password" autocomplete="new-password" minlength="16" required>
                    @elseif ($mode === 'login')
                        <label class="super-login-label" for="superAdminPassword">Password</label>
                        <input class="super-login-input" id="superAdminPassword" name="password" type="password"
                            placeholder="Enter your password" autocomplete="current-password" required>

                        <div class="super-login-options">
                            <label for="superAdminRemember">
                                <input id="superAdminRemember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                                Remember me
                            </label>
                            <a href="{{ route('super-admin.password.request') }}">Forgot password?</a>
                        </div>
                    @endif

                    <button class="super-login-submit" type="submit">
                        @if ($mode === 'forgot')
                            Send reset instructions
                        @elseif ($mode === 'reset')
                            Update password
                        @else
                            Continue to dashboard
                        @endif
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>

                @if ($mode === 'login')
                    <div class="super-login-secure">
                        <i class="fa-solid fa-lock"></i>
                        <span>Protected sign-in · Access attempts are rate limited.</span>
                    </div>
                    <div class="super-login-links">
                        <a href="{{ route('home') }}"><i class="fa-solid fa-arrow-left me-1"></i> Return to TravelNest</a>
                        <a href="{{ route('agency.login') }}">Agency portal</a>
                    </div>
                @else
                    <div class="super-login-links">
                        <a href="{{ route('super-admin.login') }}"><i class="fa-solid fa-arrow-left me-1"></i> Back to sign in</a>
                        <a href="{{ route('home') }}">Return to TravelNest</a>
                    </div>
                @endif
            </div>
        </section>
    </main>
</body>
</html>
