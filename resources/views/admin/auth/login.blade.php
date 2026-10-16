<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset_v('favicon.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset_v('apple-touch-icon.png') }}">
    {{-- Theme bootstrap: set data-theme before CSS paints to avoid flash.
         This script is allowed by CSP via sha256 hash (see config/csp.php).
         DO NOT modify this script without updating the hash in config/csp.php
         and public/.htaccess - the test suite will fail if they drift. --}}
    <script>(function(){var t=localStorage.getItem('theme');if(!t){t=window.matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light'}document.documentElement.setAttribute('data-theme',t)})()</script>
    <link rel="stylesheet" href="{{ asset_v('css/admin.css') }}">
</head>
<body>
    <div class="admin-auth-page">
        <button type="button" class="admin-theme-toggle" data-theme-toggle aria-label="Toggle dark mode" style="position: fixed; top: 16px; right: 16px;">
            <span class="admin-theme-toggle__icon--light" aria-hidden="true">☀️</span>
            <span class="admin-theme-toggle__icon--dark" aria-hidden="true">🌙</span>
        </button>
        <div class="admin-auth-card">
            <div class="admin-auth-card__logo" aria-hidden="true">Z</div>
            <div class="admin-auth-card__title">Zanini Services</div>
            <div class="admin-auth-card__subtitle">Sign in to continue</div>

            <div class="admin-card admin-card--narrow">
                @include('admin.partials.flash')

                <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                    @csrf

                    <div class="admin-form-group">
                        <label for="username">Username</label>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            class="admin-input @error('username') admin-input--error @enderror"
                            value="{{ old('username') }}"
                            autocomplete="username"
                            autofocus
                            required
                            maxlength="190"
                        >
                    </div>

                    <div class="admin-form-group">
                        <label for="password">Password</label>
                        <div class="admin-password-field">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                class="admin-input @error('password') admin-input--error @enderror"
                                autocomplete="current-password"
                                required
                                maxlength="190"
                            >
                            <button type="button" class="admin-password-field__toggle" data-password-toggle="password" aria-pressed="false">
                                Show
                            </button>
                        </div>
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-checkbox" for="remember">
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                @checked(old('remember'))
                            >
                            Remember me
                        </label>
                        <div class="admin-form-help">Stay signed in for 30 days on this device. Leave this off on a shared computer.</div>
                    </div>

                    <button type="submit" class="admin-btn admin-btn--primary admin-btn--block">
                        Sign in
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="{{ asset_v('js/admin.js') }}"></script>
</body>
</html>
