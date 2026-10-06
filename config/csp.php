<?php

/**
 * Content Security Policy configuration.
 *
 * The CSP is defined here and used by both:
 * - SecurityHeaders middleware (for PHP-sent headers)
 * - public/.htaccess (for server-level headers as fallback)
 *
 * Using a static hash for the theme bootstrap script allows us to set the CSP
 * in .htaccess, which overrides Hostinger's server-level CSP. Nonce-based CSP
 * cannot be set in .htaccess since nonces must be unique per request.
 *
 * IMPORTANT: If you modify the theme bootstrap script in the Blade templates,
 * you must update the hash here. The test suite will fail if they drift.
 * Generate a new hash with:
 *   echo -n '<script contents>' | openssl dgst -sha256 -binary | openssl base64
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Theme Bootstrap Script
    |--------------------------------------------------------------------------
    |
    | This exact script runs before CSS loads to set the theme and prevent
    | flash of wrong theme. It MUST remain byte-for-byte identical in:
    | - resources/views/admin/layouts/app.blade.php
    | - resources/views/admin/auth/login.blade.php
    |
    | The script reads the theme from localStorage, falls back to OS preference,
    | and sets data-theme on <html> before the first paint.
    |
    */
    'theme_bootstrap_script' => "(function(){var t=localStorage.getItem('theme');if(!t){t=window.matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light'}document.documentElement.setAttribute('data-theme',t)})()",

    /*
    |--------------------------------------------------------------------------
    | Theme Bootstrap Script SHA256 Hash
    |--------------------------------------------------------------------------
    |
    | The base64-encoded SHA256 hash of theme_bootstrap_script above.
    | Used in the CSP script-src directive to allow the inline script.
    |
    */
    'theme_bootstrap_hash' => 'sha256-LRZ8JO7eG8dpijYoBUnBHan3E0A8ASJ2dBebvvZLwjY=',

    /*
    |--------------------------------------------------------------------------
    | Full CSP Directive String
    |--------------------------------------------------------------------------
    |
    | The complete Content-Security-Policy header value. This is used by both
    | the SecurityHeaders middleware and copied into public/.htaccess.
    |
    | When updating, ensure both locations stay in sync.
    |
    */
    'policy' => "default-src 'self'; script-src 'self' 'sha256-LRZ8JO7eG8dpijYoBUnBHan3E0A8ASJ2dBebvvZLwjY='; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'; upgrade-insecure-requests",
];
