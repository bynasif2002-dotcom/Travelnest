<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>User Login — TravelNest</title>
    <meta name="description" content="Sign in to your TravelNest customer account.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&family=Space+Grotesk:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/custom.css') }}?v={{ filemtime(public_path('css/custom.css')) }}" rel="stylesheet">
</head>

<body class="user-login-page" style="margin:0;padding:0;">
    <main class="login-page">
        <div class="row g-0">
            <section class="col-lg-6">
                <div class="login-left">
                    <div class="login-left-content">
                        <div class="login-brand-icon">
                            <i class="fas fa-globe"></i>
                        </div>
                        <h1 class="login-brand-name">TravelNest</h1>
                        <p class="login-brand-tagline">Customer Portal</p>
                        <p class="login-subtitle">
                            Discover memorable destinations, manage your bookings, and keep every journey in one place.
                        </p>

                        <div class="login-stats">
                            <div class="login-stat">
                                <div class="login-stat-value"><i class="fas fa-suitcase-rolling"></i></div>
                                <div class="login-stat-label">Explore packages</div>
                            </div>
                            <div class="login-stat">
                                <div class="login-stat-value"><i class="fas fa-calendar-check"></i></div>
                                <div class="login-stat-label">Manage bookings</div>
                            </div>
                            <div class="login-stat">
                                <div class="login-stat-value"><i class="fas fa-plane-departure"></i></div>
                                <div class="login-stat-label">Plan your journey</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="col-lg-6">
                <div class="login-right">
                    <div class="login-form-card">
                        <h2 class="login-heading">Welcome back</h2>
                        <p class="login-subheading">Sign in to your TravelNest customer account.</p>

                        @if ($errors->getBag('login')->any())
                            <div class="alert alert-danger"
                                style="border-radius:8px;font-size:14px;border:none;background:rgba(229,69,69,0.1);color:var(--destructive);">
                                @foreach ($errors->getBag('login')->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        @if (session('register_success'))
                            <div class="alert alert-success"
                                style="border-radius:8px;font-size:14px;border:none;background:rgba(45,138,122,0.12);color:#0f766e;">
                                {{ session('register_success') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.submit') }}">
                            @csrf
                            <div class="login-form-group">
                                <label class="tn-form-label" for="userEmail">Email address</label>
                                <input class="tn-form-control" id="userEmail" type="email" name="email"
                                    value="{{ old('email') }}" placeholder="you@example.com"
                                    autocomplete="username" required autofocus>
                            </div>

                            <div class="login-form-group">
                                <label class="tn-form-label" for="userPassword">Password</label>
                                <div class="login-password-wrapper">
                                    <input class="tn-form-control" id="userPassword" type="password" name="password"
                                        placeholder="Enter your password" autocomplete="current-password" required>
                                    <button class="toggle-password" type="button" onclick="toggleUserPassword()"
                                        aria-label="Show password">
                                        <i class="fas fa-eye" id="userPasswordIcon"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="login-remember-row">
                                <label class="form-check-label" for="userRemember">
                                    <input class="form-check-input me-1" id="userRemember" type="checkbox"
                                        name="remember" value="1" @checked(old('remember'))>
                                    Remember me
                                </label>
                                <a href="{{ route('contact') }}">Need help?</a>
                            </div>

                            <button class="login-submit-btn" type="submit">
                                Sign in to TravelNest <i class="fas fa-arrow-right ms-1"></i>
                            </button>
                        </form>

                        <div class="login-divider">or continue with</div>
                        <div class="login-social-row">
                            <a class="login-social-btn" href="{{ route('socialite.redirect', 'google') }}">
                                <i class="fab fa-google"></i> Google
                            </a>
                            <a class="login-social-btn" href="{{ route('socialite.redirect', 'facebook') }}">
                                <i class="fab fa-facebook-f"></i> Facebook
                            </a>
                        </div>

                        <div class="text-center mt-4">
                            <span class="text-muted-tn">New to TravelNest?</span>
                            <a class="fw-semibold ms-1" href="{{ route('register') }}">Create an account</a>
                        </div>
                        <div class="text-center mt-3">
                            <a class="text-muted-tn small" href="{{ route('agency.login') }}">
                                Agency login <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                        <div class="text-center mt-2">
                            <a class="text-muted-tn small" href="{{ route('home') }}">
                                <i class="fas fa-arrow-left me-1"></i> Back to TravelNest
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script>
        function toggleUserPassword() {
            const input = document.getElementById('userPassword');
            const icon = document.getElementById('userPasswordIcon');
            const button = icon.closest('button');
            const isPassword = input.type === 'password';

            input.type = isPassword ? 'text' : 'password';
            button.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            icon.classList.toggle('fa-eye', !isPassword);
            icon.classList.toggle('fa-eye-slash', isPassword);
        }
    </script>
</body>

</html>
