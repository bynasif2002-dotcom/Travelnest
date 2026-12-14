<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Agency Login — TravelNest</title>
    <meta name="description" content="Sign in to the TravelNest Agency Partner Portal.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/custom.css') }}?v={{ filemtime(public_path('css/custom.css')) }}" rel="stylesheet">
</head>

<body style="margin:0;padding:0;">
    <main class="login-page">
        <div class="row g-0">
            <section class="col-lg-6">
                <div class="login-left">
                    <div class="login-left-content">
                        <div class="login-brand-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <h1 class="login-brand-name">TravelNest</h1>
                        <p class="login-brand-tagline">Agency Partner Portal</p>
                        <p class="login-subtitle">
                            Your workspace for managing travel packages and keeping up with customer bookings.
                        </p>

                        <div class="login-stats">
                            <div class="login-stat">
                                <div class="login-stat-value"><i class="fas fa-suitcase-rolling"></i></div>
                                <div class="login-stat-label">Manage packages</div>
                            </div>
                            <div class="login-stat">
                                <div class="login-stat-value"><i class="fas fa-calendar-check"></i></div>
                                <div class="login-stat-label">Track bookings</div>
                            </div>
                            <div class="login-stat">
                                <div class="login-stat-value"><i class="fas fa-chart-line"></i></div>
                                <div class="login-stat-label">View activity</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="col-lg-6">
                <div class="login-right">
                    <div class="login-form-card">
                        <h2 class="login-heading">Agency login</h2>
                        <p class="login-subheading">Sign in to your agency account to continue.</p>

                        @if ($errors->any() || $errors->getBag('agency_login')->any())
                            <div class="alert alert-danger"
                                style="border-radius:8px;font-size:14px;border:none;background:rgba(229,69,69,0.1);color:var(--destructive);">
                                @foreach ($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                                @foreach ($errors->getBag('agency_login')->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        <form method="POST" action="{{ route('agency.login.submit') }}">
                            @csrf
                            <div class="login-form-group">
                                <label class="tn-form-label" for="agencyEmail">Email address</label>
                                <input class="tn-form-control" id="agencyEmail" type="email" name="email"
                                    value="{{ old('email') }}" placeholder="you@agency.com" autocomplete="username"
                                    required autofocus>
                            </div>

                            <div class="login-form-group">
                                <label class="tn-form-label" for="agencyPassword">Password</label>
                                <div class="login-password-wrapper">
                                    <input class="tn-form-control" id="agencyPassword" type="password" name="password"
                                        placeholder="Enter your password" autocomplete="current-password" required>
                                    <button class="toggle-password" type="button" onclick="toggleAgencyPassword()"
                                        aria-label="Show password">
                                        <i class="fas fa-eye" id="agencyPasswordIcon"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="login-remember-row">
                                <label class="form-check-label" for="agencyRemember">
                                    <input class="form-check-input me-1" id="agencyRemember" type="checkbox"
                                        name="remember" value="1" @checked(old('remember'))>
                                    Remember me
                                </label>
                            </div>

                            <button class="login-submit-btn" type="submit">
                                Sign in to agency portal <i class="fas fa-arrow-right ms-1"></i>
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <span class="text-muted-tn">New to TravelNest?</span>
                            <a class="fw-semibold ms-1" href="{{ route('agency.register') }}">Register your agency</a>
                        </div>
                        <div class="text-center mt-3">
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
        function toggleAgencyPassword() {
            const input = document.getElementById('agencyPassword');
            const icon = document.getElementById('agencyPasswordIcon');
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
