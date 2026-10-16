<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Stores a hash of the current admin remember-me token.
 * The plaintext token exists only in the HttpOnly cookie.
 */
class AdminRememberToken extends Model
{
    protected $fillable = [
        'token_hash',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];
}
