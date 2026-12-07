<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Login | {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/admin/css/admin.css') }}" rel="stylesheet">
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="login-card" aria-labelledby="login-title">
            <a class="login-brand" href="{{ route('admin.login') }}" aria-label="Bus Booking administration">
                <span class="brand-mark"><i class="bi bi-bus-front-fill"></i></span>
                <span>
                    <strong>Transit<span>Flow</span></strong>
                    <small>BUS BOOKING MANAGEMENT</small>
                </span>
            </a>

            <div class="login-intro">
                <span class="eyebrow">ADMIN PORTAL</span>
                <h1 id="login-title">Welcome back</h1>
                <p>Sign in to manage your transport operations.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger login-alert" role="alert">
                    <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.submit') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="email">Email address</label>
                    <div class="input-group login-input-group">
                        <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                        <input
                            class="form-control @error('email') is-invalid @enderror"
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            placeholder="you@company.com"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group login-input-group">
                        <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                        <input
                            class="form-control"
                            id="password"
                            name="password"
                            type="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                        <button class="input-group-text password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="login-options">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        <span class="form-check-label">Remember me</span>
                    </label>
                </div>

                <button class="btn btn-primary login-submit" type="submit">
                    Sign in <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </button>
            </form>

            <div class="login-footer">
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                Secure administrator access
            </div>

            @if (in_array(config('app.env'), ['local', 'testing'], true))
                <aside class="demo-credentials" aria-label="Development admin credentials">
                    <strong><i class="bi bi-info-circle" aria-hidden="true"></i> Development login</strong>
                    <span>Email <code>admin@busbooking.com</code></span>
                    <span>Password <code>Admin@12345</code></span>
                    <small>For development only. Change this password before deployment.</small>
                </aside>
            @endif
        </section>
        <p class="login-copyright">&copy; {{ now()->year }} TransitFlow. All rights reserved.</p>
    </main>
    <script src="{{ asset('assets/admin/js/admin.js') }}" defer></script>
</body>
</html>
