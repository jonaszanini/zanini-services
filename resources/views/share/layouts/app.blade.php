<!DOCTYPE html>
<html lang="en-CA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Partner share report') · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset_v('favicon.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset_v('apple-touch-icon.png') }}">
    <script>(function(){var t=localStorage.getItem('theme');if(!t){t=window.matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light'}document.documentElement.setAttribute('data-theme',t)})()</script>
    <link rel="stylesheet" href="{{ asset_v('css/admin.css') }}">
    @stack('head')
</head>
<body class="share-page-body">
    <div class="share-page">
        <header class="share-page__header share-no-print">
            <h1 class="share-page__title">@yield('title', 'Partner share report')</h1>
            <button type="button" class="admin-theme-toggle" data-theme-toggle aria-label="Toggle dark mode">
                <span class="admin-theme-toggle__icon--light" aria-hidden="true">☀️</span>
                <span class="admin-theme-toggle__icon--dark" aria-hidden="true">🌙</span>
            </button>
        </header>
        <main class="share-page__main">
            @yield('content')
        </main>
    </div>
    <script src="{{ asset_v('js/admin.js') }}"></script>
    @stack('scripts')
</body>
</html>