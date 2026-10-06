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

    public function test_response_does_not_expose_x_powered_by(): void
    {
        $response = $this->get('/login');

        $this->assertNull($response->headers->get('X-Powered-By'));
    }

    public function test_hsts_header_in_production(): void
    {
        config(['app.env' => 'production']);

        $response = $this->get('/login');

        $response->assertHeader('Strict-Transport-Security');
        $this->assertStringContainsString('max-age=', $response->headers->get('Strict-Transport-Security'));
    }

    public function test_hsts_header_absent_in_testing(): void
    {
        config(['app.env' => 'testing']);

        $response = $this->get('/login');

        $this->assertNull($response->headers->get('Strict-Transport-Security'));
    }
}
