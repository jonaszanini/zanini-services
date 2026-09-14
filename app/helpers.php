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
