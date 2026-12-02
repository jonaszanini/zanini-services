<?php

namespace App\Auth;

use App\Models\AdminRememberToken;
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
        if ((int) $identifier !== AdminUser::ID || ! is_string($token) || $token === '') {
            return null;
        }

        $row = AdminRememberToken::query()
            ->where('token_hash', $this->hashRememberToken($token))
            ->where('expires_at', '>', now())
            ->first();

        if (! $row) {
            return null;
        }

        $user = $this->buildAdminUser();
        $user->setRememberToken($token);

        return $user;
    }

    public function updateRememberToken(Authenticatable $user, $token)
    {
        AdminRememberToken::query()->delete();

        if (! is_string($token) || $token === '') {
            return;
        }

        AdminRememberToken::create([
            'token_hash' => $this->hashRememberToken($token),
            'expires_at' => now()->addMinutes((int) config('admin.remember_minutes', 60 * 24 * 30)),
        ]);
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

    /**
     * The admin password hash lives in ADMIN_PASSWORD_HASH; it is not stored in the DB.
     */
    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
    }

    protected function hashRememberToken(string $token): string
    {
        return hash('sha256', $token);
    }

    protected function buildAdminUser(): AdminUser
    {
        return new AdminUser(
            (string) config('admin.username'),
            (string) config('admin.password_hash')
        );
    }
}
