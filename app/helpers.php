<?php

/**
 * Small, pure global helpers shared across the application.
 * Keep this file free of business logic - put that in app/Services instead.
 */

if (! function_exists('asset_v')) {
    /**
     * Generate an asset URL with a cache-busting query string based on the
     * file's last modified time, so browsers pick up new CSS/JS on deploy.
     */
    function asset_v(string $path): string
    {
        $fullPath = public_path($path);

        $version = is_file($fullPath) ? filemtime($fullPath) : time();

        return asset($path).'?v='.$version;
    }
}

if (! function_exists('csp_nonce')) {
    /**
     * Get the Content-Security-Policy nonce for inline scripts.
     * The nonce is generated per-request by the SecurityHeaders middleware.
     */
    function csp_nonce(): string
    {
        return app()->bound('csp-nonce') ? app('csp-nonce') : '';
    }
}
