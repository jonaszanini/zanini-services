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

    public function test_login_page_has_theme_bootstrap_script(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee("localStorage.getItem('theme')", false);
        $content = $response->getContent();
        // Script should be present without nonce (uses hash-based CSP)
        $this->assertStringContainsString('<script>(function(){var t=localStorage', $content);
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

    public function test_admin_layout_has_theme_bootstrap_script(): void
    {
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'password',
        ]);

        $response = $this->get('/admin/dashboard');

        $response->assertOk();
        $content = $response->getContent();
        // Script should be present without nonce (uses hash-based CSP)
        $this->assertStringContainsString('<script>(function(){var t=localStorage', $content);
        $this->assertStringContainsString("localStorage.getItem('theme')", $content);
        $this->assertStringContainsString("prefers-color-scheme:dark", $content);
    }

    public function test_csp_header_is_present_and_allows_hash(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('Content-Security-Policy');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'sha256-", $csp);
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

    public function test_csp_hash_allows_theme_script_on_login_page(): void
    {
        $response = $this->get('/login');
        $response->assertOk();

        $cspHeaders = $response->headers->all()['content-security-policy'] ?? [];
        $this->assertCount(1, $cspHeaders, 'CSP header should appear exactly once');

        $csp = $cspHeaders[0];
        // Verify CSP contains the configured hash
        $configuredHash = config('csp.theme_bootstrap_hash');
        $this->assertStringContainsString("'{$configuredHash}'", $csp);

        // Verify the script in HTML matches the configured script
        $content = $response->getContent();
        $configuredScript = config('csp.theme_bootstrap_script');
        $this->assertStringContainsString("<script>{$configuredScript}</script>", $content);
    }

    public function test_csp_hash_allows_theme_script_on_admin_page(): void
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
        // Verify CSP contains the configured hash
        $configuredHash = config('csp.theme_bootstrap_hash');
        $this->assertStringContainsString("'{$configuredHash}'", $csp);

        // Verify the script in HTML matches the configured script
        $content = $response->getContent();
        $configuredScript = config('csp.theme_bootstrap_script');
        $this->assertStringContainsString("<script>{$configuredScript}</script>", $content);
    }
}
