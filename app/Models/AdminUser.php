<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;

/**
 * Represents the single, hardcoded administrator account.
 *
 * This is intentionally NOT an Eloquent model. There is no "users" table:
 * the username and bcrypt password hash live in the environment (.env) and
 * are resolved by \App\Auth\HardcodedUserProvider. This keeps the whole
 * concept of "users" out of the database entirely, which is the point of
 * the single hardcoded account requirement.
 */
class AdminUser implements AuthenticatableContract
{
    /**
     * Fixed identifier for the single admin account.
     */
    public const ID = 1;

    protected string $username;
    protected string $passwordHash;
    protected ?string $rememberToken = null;

    public function __construct(string $username, string $passwordHash)
    {
        $this->username = $username;
        $this->passwordHash = $passwordHash;
    }

    public function getAuthIdentifierName()
    {
        return 'id';
    }

    public function getAuthIdentifier()
    {
        return self::ID;
    }

    public function getAuthPassword()
    {
        return $this->passwordHash;
    }

    public function getAuthPasswordName()
    {
        return 'password';
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    /**
     * Plaintext remember token for the current request only.
     * The database stores a SHA-256 hash, never this value.
     */
    public function getRememberToken()
    {
        return $this->rememberToken;
    }

    public function setRememberToken($value)
    {
        $this->rememberToken = $value === null || $value === '' ? null : (string) $value;
    }

    public function getRememberTokenName()
    {
        return 'remember_token';
    }
}
