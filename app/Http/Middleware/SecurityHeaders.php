<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Adds security-hardening HTTP headers to all responses.
 *
 * These headers protect against common attacks (clickjacking, MIME sniffing,
 * XSS, etc.) and enforce HTTPS in production. The CSP is intentionally
 * restrictive since the admin UI uses only local assets (no CDN scripts).
 *
 * CSP nonces allow specific inline scripts (like the theme bootstrap) to
 * execute while blocking unauthorized inline scripts. The nonce is generated
 * once per request and available via app('csp-nonce') or the csp_nonce() helper.
 *
 * Note: On Hostinger shared hosting (Apache/LiteSpeed), the server may add its
 * own headers. We use header_remove() and .htaccess directives to ensure our
 * headers take precedence. See public/.htaccess for the server-side config.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        if (app()->bound('csp-nonce')) {
            $nonce = app('csp-nonce');
        } else {
            $nonce = base64_encode(random_bytes(16));
            app()->instance('csp-nonce', $nonce);
        }

        /** @var Response $response */
        $response = $next($request);

        // HSTS should be sent over HTTPS in non-local/testing environments.
        // We don't require APP_ENV === 'production' exactly, since production
        // setups may use other values like 'prod' or 'live'. The key safety
        // check is that the request is actually secure (HTTPS).
        $env = config('app.env');
        $isLocalOrTesting = in_array($env, ['local', 'testing'], true);

        if (!$isLocalOrTesting && $this->isSecureRequest($request)) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        $csp = $this->buildContentSecurityPolicy($nonce);
        $response->headers->set('Content-Security-Policy', $csp);

        // Laravel's headers->remove() only removes headers set by the framework.
        // PHP's own X-Powered-By header must be removed with header_remove().
        // We also handle this in .htaccess as a defense-in-depth measure.
        $response->headers->remove('X-Powered-By');
        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }

        return $response;
    }

    /**
     * Check if the request is over HTTPS, accounting for reverse proxies.
     *
     * On shared hosting with LiteSpeed/reverse proxy, $request->secure() depends
     * on TrustProxies being configured. This method also checks common forwarded
     * headers as a fallback.
     */
    protected function isSecureRequest(Request $request): bool
    {
        if ($request->secure()) {
            return true;
        }

        // Check forwarded headers that proxies commonly set
        $forwardedProto = $request->header('X-Forwarded-Proto');
        if ($forwardedProto === 'https') {
            return true;
        }

        // LiteSpeed and some CDNs use this header
        $forwardedSsl = $request->header('X-Forwarded-Ssl');
        if ($forwardedSsl === 'on') {
            return true;
        }

        return false;
    }

    protected function buildContentSecurityPolicy(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self'",
            "connect-src 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
            "upgrade-insecure-requests",
        ]);
    }
}
