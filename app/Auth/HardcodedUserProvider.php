<?php

namespace App\Auth;

use App\Models\AdminUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Hashing\Hasher;

/**
 * Authenticates against a single, hardcoded administrator account defined
 * entirely by environment variables (ADMIN_USERNAME / ADMIN_PASSWORD_HASH).
 *
 * There is no database table for users. This is intentional: it removes an
 * entire class of risk (SQL injection into user lookups, leaked user
 * tables, credential stuffing against a users table, etc.) for an app that
 * only ever needs one operator account.
 */
class HardcodedUserProvider implements UserProvider
{
    public function __construct(protected Hasher $hasher)
    {
    }

    public function retrieveById($identifier)
    {
        if ((int) $identifier !== AdminUser::ID) {
            return null;
        }

        return $this->buildAdminUser();
    }

    public function retrieveByToken($identifier, $token)
    {
        // Remember-me tokens are not supported for the single admin account.
        return null;
    }

    public function updateRememberToken(Authenticatable $user, $token)
    {
        // No-op: remember-me tokens are not supported.
    }

    public function retrieveByCredentials(array $credentials)
    {
        if (empty($credentials['username'])) {
            return null;
        }

        $configuredUsername = (string) config('admin.username');

        if ($configuredUsername === '' || ! hash_equals($configuredUsername, (string) $credentials['username'])) {
            return null;
        }

        return $this->buildAdminUser();
    }

    public function validateCredentials(Authenticatable $user, array $credentials)
    {
        if (empty($credentials['password'])) {
            return false;
        }

        return $this->hasher->check($credentials['password'], $user->getAuthPassword());
    }

    protected function buildAdminUser(): AdminUser
    {
        return new AdminUser(
            (string) config('admin.username'),
            (string) config('admin.password_hash')
        );
    }
}
