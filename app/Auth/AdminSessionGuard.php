<?php

namespace App\Auth;

use App\Models\AdminRememberToken;
use Illuminate\Auth\SessionGuard;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Session guard for the single admin account.
 *
 * Remember-me uses Laravel's recaller cookie (id|token|password hash) with
 * a 30-day lifetime. The cookie is HttpOnly and SameSite=Lax. Secure follows
 * session.secure, which is on in production.
 *
 * Session key names stay on SessionGuard::class so existing sessions survive
 * this subclass.
 */
class AdminSessionGuard extends SessionGuard
{
    public function getName()
    {
        return 'login_'.$this->name.'_'.sha1(SessionGuard::class);
    }

    public function getRecallerName()
    {
        return 'remember_'.$this->name.'_'.sha1(SessionGuard::class);
    }

    public function queueForgetRememberCookie(): void
    {
        $this->getCookieJar()->unqueue($this->getRecallerName());
        $this->getCookieJar()->queue($this->makeRememberCookie(null, -2628000));
    }

    protected function createRecaller($value)
    {
        return $this->makeRememberCookie($value, $this->getRememberDuration());
    }

    protected function clearUserDataFromStorage()
    {
        $this->session->remove($this->getName());

        $this->getCookieJar()->unqueue($this->getRecallerName());

        if (! is_null($this->recaller())) {
            $this->getCookieJar()->queue($this->makeRememberCookie(null, -2628000));
        }
    }

    protected function userFromRecaller($recaller)
    {
        $user = parent::userFromRecaller($recaller);

        if (! $user) {
            return $user;
        }

        $hash = (string) $recaller->hash();

        // A password change invalidates outstanding remember cookies.
        if ($hash === '' || ! hash_equals((string) $user->getAuthPassword(), $hash)) {
            $this->viaRemember = false;
            AdminRememberToken::query()->delete();

            return null;
        }

        return $user;
    }

    protected function makeRememberCookie(?string $value, int $minutes): Cookie
    {
        return $this->getCookieJar()->make(
            $this->getRecallerName(),
            $value,
            $minutes,
            config('session.path'),
            config('session.domain'),
            $this->rememberCookieIsSecure(),
            true,
            false,
            Cookie::SAMESITE_LAX
        );
    }

    protected function rememberCookieIsSecure(): bool
    {
        return filter_var(config('session.secure'), FILTER_VALIDATE_BOOLEAN);
    }
}
