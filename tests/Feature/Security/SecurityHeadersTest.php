<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_response_includes_x_frame_options_deny(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_response_includes_x_content_type_options(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_response_includes_referrer_policy(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_response_includes_permissions_policy(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');
    }

    public function test_response_includes_content_security_policy(): void
    {
        $response = $this->get('/login');

        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertNotNull($csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }

    public function test_csp_uses_sha256_hash_for_inline_script(): void
    {
        $response = $this->get('/login');

        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertNotNull($csp);
        // CSP should use sha256 hash, not nonces
        $this->assertStringContainsString("'sha256-", $csp);
        $this->assertStringNotContainsString("'nonce-", $csp);
        // Verify the configured hash is in the CSP
        $configuredHash = config('csp.theme_bootstrap_hash');
        $this->assertStringContainsString("'{$configuredHash}'", $csp);
    }

    public function test_csp_hash_matches_theme_bootstrap_script(): void
    {
        // Get the configured script and hash
        $configuredScript = config('csp.theme_bootstrap_script');
        $configuredHash = config('csp.theme_bootstrap_hash');

        // Compute the actual hash of the script
        $computedHash = 'sha256-' . base64_encode(hash('sha256', $configuredScript, true));

        $this->assertSame(
            $configuredHash,
            $computedHash,
            'The configured hash must match the SHA256 of the theme bootstrap script. ' .
            "Run: echo -n '{$configuredScript}' | openssl dgst -sha256 -binary | openssl base64"
        );
    }

    public function test_rendered_theme_script_matches_configured_script(): void
    {
        $response = $this->get('/login');
        $content = $response->getContent();

        // Extract the theme bootstrap script from the rendered HTML
        // The script is: <script>(function(){...})()</script>
        preg_match('/<script>\(function\(\)\{var t=localStorage[^<]+\)<\/script>/', $content, $matches);

        $this->assertNotEmpty($matches, 'Theme bootstrap script should be present in rendered HTML');

        // Extract just the script content (without <script> tags)
        $renderedScript = preg_replace('/<\/?script>/', '', $matches[0]);

        $configuredScript = config('csp.theme_bootstrap_script');

        $this->assertSame(
            $configuredScript,
            $renderedScript,
            'The rendered theme bootstrap script must exactly match config/csp.php. ' .
            'If you changed the script, update the hash in config/csp.php and public/.htaccess'
        );
    }

    public function test_csp_includes_upgrade_insecure_requests(): void
    {
        $response = $this->get('/login');

        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertNotNull($csp);
        $this->assertStringContainsString('upgrade-insecure-requests', $csp);
    }

    public function test_response_does_not_expose_x_powered_by(): void
    {
        $response = $this->get('/login');

        $this->assertNull($response->headers->get('X-Powered-By'));
    }

    public function test_hsts_header_in_production_over_https(): void
    {
        config(['app.env' => 'production']);

        // Simulate HTTPS request via X-Forwarded-Proto header (as behind a proxy)
        $response = $this->get('/login', ['X-Forwarded-Proto' => 'https']);

        $response->assertHeader('Strict-Transport-Security');
        $hsts = $response->headers->get('Strict-Transport-Security');
        $this->assertStringContainsString('max-age=31536000', $hsts);
        $this->assertStringContainsString('includeSubDomains', $hsts);
    }

    public function test_hsts_header_sent_for_any_non_local_env_over_https(): void
    {
        // HSTS should be sent for any env that isn't 'local' or 'testing'
        foreach (['production', 'prod', 'live', 'staging'] as $env) {
            config(['app.env' => $env]);

            $response = $this->get('/login', ['X-Forwarded-Proto' => 'https']);

            $response->assertHeader('Strict-Transport-Security', null, "HSTS should be sent for env '{$env}'");
        }
    }

    public function test_hsts_header_absent_in_testing(): void
    {
        config(['app.env' => 'testing']);

        // Even over HTTPS, testing env should not send HSTS
        $response = $this->get('/login', ['X-Forwarded-Proto' => 'https']);

        $this->assertNull($response->headers->get('Strict-Transport-Security'));
    }

    public function test_hsts_header_absent_in_local(): void
    {
        config(['app.env' => 'local']);

        // Even over HTTPS, local env should not send HSTS
        $response = $this->get('/login', ['X-Forwarded-Proto' => 'https']);

        $this->assertNull($response->headers->get('Strict-Transport-Security'));
    }

    public function test_hsts_header_absent_over_http(): void
    {
        config(['app.env' => 'production']);

        // Plain HTTP request (no HTTPS indicators)
        $response = $this->get('/login');

        // HSTS should not be sent over HTTP to avoid issues with HTTP-only setups
        $this->assertNull($response->headers->get('Strict-Transport-Security'));
    }

    public function test_hsts_header_sent_when_x_forwarded_ssl_is_on(): void
    {
        config(['app.env' => 'production']);

        // Some proxies use X-Forwarded-Ssl: on
        $response = $this->get('/login', ['X-Forwarded-Ssl' => 'on']);

        $response->assertHeader('Strict-Transport-Security');
    }
}
