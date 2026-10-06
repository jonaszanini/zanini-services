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
