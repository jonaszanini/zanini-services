<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('heading', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset_v('favicon.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset_v('apple-touch-icon.png') }}">
    {{-- Theme bootstrap: set data-theme before CSS paints to avoid flash.
         This script is allowed by CSP via sha256 hash (see config/csp.php).
         DO NOT modify this script without updating the hash in config/csp.php
         and public/.htaccess - the test suite will fail if they drift. --}}
    <script>(function(){var t=localStorage.getItem('theme');if(!t){t=window.matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light'}document.documentElement.setAttribute('data-theme',t)})()</script>
    <link rel="stylesheet" href="{{ asset_v('css/admin.css') }}">
    @stack('head')
</head>
<body>
    <div class="admin-shell">
        <header class="admin-topbar">
            <div style="display:flex;align-items:center;">
                <button type="button" class="admin-topbar__menu-btn" data-sidebar-toggle aria-label="Toggle navigation" aria-expanded="false">
                    &#9776;
                </button>
                <a href="{{ route('admin.dashboard') }}" class="admin-topbar__brand">
                    <span class="admin-topbar__logo" aria-hidden="true">Z</span>
                    Zanini Services
                </a>
            </div>
            <div class="admin-topbar__actions">
                <button type="button" class="admin-theme-toggle" data-theme-toggle aria-label="Toggle dark mode">
                    <span class="admin-theme-toggle__icon--light" aria-hidden="true">☀️</span>
                    <span class="admin-theme-toggle__icon--dark" aria-hidden="true">🌙</span>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="admin-btn admin-btn--ghost admin-btn--sm">Logout</button>
                </form>
            </div>
        </header>

        @include('admin.partials.sidebar')

        <main class="admin-main">
            <div class="admin-content">
                <div class="admin-page-header">
                    <h1>@yield('heading', 'Dashboard')</h1>
                    @hasSection('subtitle')
                        <div class="admin-page-header__subtitle">@yield('subtitle')</div>
                    @endif
                </div>

                @include('admin.partials.flash')

                @yield('content')
            </div>
        </main>
    </div>

    <script src="{{ asset_v('js/admin.js') }}"></script>
    @stack('scripts')
</body>
</html>
