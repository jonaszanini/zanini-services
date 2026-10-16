<?php

namespace Tests\Feature\Auth;

use App\Models\AdminRememberToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\IntegrationTestCase;

class RememberMeTest extends IntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'admin.username' => 'admin',
            'admin.password_hash' => Hash::make('correct-password'),
            'session.secure' => true,
        ]);
    }

    public function test_login_without_remember_does_not_set_a_remember_cookie(): void
    {
        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'correct-password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
        $this->assertNull($this->rememberCookie($response));
        $this->assertSame(0, AdminRememberToken::query()->count());
    }

    public function test_remember_me_sets_a_secure_cookie_and_restores_a_new_session(): void
    {
        $this->assertSame(60 * 24 * 30, (int) config('admin.remember_minutes'));

        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'correct-password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        $cookie = $this->rememberCookie($response);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertTrue($cookie->isSecure());
        $this->assertSame('lax', strtolower((string) $cookie->getSameSite()));

        $lifetime = $cookie->getExpiresTime() - time();
        $this->assertGreaterThan(29 * 24 * 60 * 60, $lifetime);
        $this->assertLessThan(31 * 24 * 60 * 60, $lifetime);

        $stored = AdminRememberToken::query()->first();
        $this->assertNotNull($stored);
        $this->assertSame(64, strlen($stored->token_hash));
        $this->assertDoesNotMatchRegularExpression('/'.$stored->token_hash.'/', $cookie->getValue());
        $this->assertTrue($stored->expires_at->greaterThan(now()->addDays(29)));

        $this->forgetLoginSession();

        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get('/admin/dashboard')
            ->assertOk();

        $this->assertAuthenticated();
    }

    public function test_logout_invalidates_the_remember_cookie(): void
    {
        $login = $this->post('/login', [
            'username' => 'admin',
            'password' => 'correct-password',
            'remember' => '1',
        ]);

        $cookie = $this->rememberCookie($login);
        $this->assertNotNull($cookie);

        $logout = $this->post('/logout');
        $logout->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame(0, AdminRememberToken::query()->count());

        $cleared = $this->rememberCookie($logout);
        $this->assertNotNull($cleared);
        $this->assertTrue($cleared->getExpiresTime() < time());

        $this->forgetLoginSession();

        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get('/admin/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_remember_cookie_is_rejected_after_the_password_changes(): void
    {
        $login = $this->post('/login', [
            'username' => 'admin',
            'password' => 'correct-password',
            'remember' => '1',
        ]);

        $cookie = $this->rememberCookie($login);

        config(['admin.password_hash' => Hash::make('a-new-password')]);
        $this->forgetLoginSession();

        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get('/admin/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(0, AdminRememberToken::query()->count());
    }

    public function test_expired_remember_token_does_not_restore_the_session(): void
    {
        $login = $this->post('/login', [
            'username' => 'admin',
            'password' => 'correct-password',
            'remember' => '1',
        ]);

        $cookie = $this->rememberCookie($login);
        AdminRememberToken::query()->update(['expires_at' => now()->subMinute()]);

        $this->forgetLoginSession();

        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get('/admin/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    protected function rememberCookie($response): ?\Symfony\Component\HttpFoundation\Cookie
    {
        $name = Auth::guard('web')->getRecallerName();

        return collect($response->headers->getCookies())->first(function ($cookie) use ($name) {
            return $cookie->getName() === $name;
        });
    }

    protected function forgetLoginSession(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->flush();
    }
}
