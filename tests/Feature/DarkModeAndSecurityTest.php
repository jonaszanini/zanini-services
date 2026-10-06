<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DarkModeAndSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'admin.username' => 'admin',
            'admin.password_hash' => Hash::make('password'),
        ]);
    }

    public function test_login_page_has_theme_bootstrap_script_with_nonce(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee("localStorage.getItem('theme')", false);
        $content = $response->getContent();
        $this->assertMatchesRegularExpression('/nonce="[A-Za-z0-9+\/=]+"/', $content);
    }

    public function test_admin_layout_has_theme_toggle_button(): void
    {
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'password',
        ]);

        $response = $this->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee('admin-theme-toggle', false);
    }

    public function test_admin_layout_has_theme_bootstrap_script_with_nonce(): void
    {
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'password',
        ]);

        $response = $this->get('/admin/dashboard');

        $response->assertOk();
        $content = $response->getContent();
        $this->assertMatchesRegularExpression('/nonce="[A-Za-z0-9+\/=]+"/', $content);
        $this->assertStringContainsString("localStorage.getItem('theme')", $content);
        $this->assertStringContainsString("prefers-color-scheme:dark", $content);
    }

    public function test_csp_header_is_present_and_allows_nonce(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('Content-Security-Policy');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }

    public function test_csp_header_does_not_contain_unsafe_inline_for_scripts(): void
    {
        $response = $this->get('/login');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString("script-src 'unsafe-inline'", $csp);
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_csp_nonce_matches_script_nonce_on_login_page(): void
    {
        $response = $this->get('/login');
        $response->assertOk();

        $cspHeaders = $response->headers->all()['content-security-policy'] ?? [];
        $this->assertCount(1, $cspHeaders, 'CSP header should appear exactly once');

        $csp = $cspHeaders[0];
        preg_match("/script-src 'self' 'nonce-([A-Za-z0-9+\/=]+)'/", $csp, $cspMatches);
        $this->assertNotEmpty($cspMatches[1], 'CSP header should contain a nonce');
        $cspNonce = $cspMatches[1];

        $content = $response->getContent();
        preg_match_all('/nonce="([A-Za-z0-9+\/=]+)"/', $content, $htmlMatches);
        $this->assertNotEmpty($htmlMatches[1], 'HTML should contain at least one script with nonce');

        foreach ($htmlMatches[1] as $htmlNonce) {
            $this->assertSame($cspNonce, $htmlNonce, 'Script nonce in HTML must match CSP header nonce');
        }
    }

    public function test_csp_nonce_matches_script_nonce_on_admin_page(): void
    {
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'password',
        ]);

        $response = $this->get('/admin/dashboard');
        $response->assertOk();

        $cspHeaders = $response->headers->all()['content-security-policy'] ?? [];
        $this->assertCount(1, $cspHeaders, 'CSP header should appear exactly once');

        $csp = $cspHeaders[0];
        preg_match("/script-src 'self' 'nonce-([A-Za-z0-9+\/=]+)'/", $csp, $cspMatches);
        $this->assertNotEmpty($cspMatches[1], 'CSP header should contain a nonce');
        $cspNonce = $cspMatches[1];

        $content = $response->getContent();
        preg_match_all('/nonce="([A-Za-z0-9+\/=]+)"/', $content, $htmlMatches);
        $this->assertNotEmpty($htmlMatches[1], 'HTML should contain at least one script with nonce');

        foreach ($htmlMatches[1] as $htmlNonce) {
            $this->assertSame($cspNonce, $htmlNonce, 'Script nonce in HTML must match CSP header nonce');
        }
    }
}
