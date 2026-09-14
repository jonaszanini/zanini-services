<?php

namespace Tests\Support;

use App\Models\AdminUser;

/**
 * Logs the single hardcoded admin account into the "web" guard for feature
 * tests, without needing a real HTTP login round-trip each time.
 */
trait ActsAsAdmin
{
    protected function actingAsAdmin(): static
    {
        $admin = new AdminUser(
            (string) config('admin.username', 'admin'),
            (string) config('admin.password_hash', '')
        );

        return $this->actingAs($admin, 'web');
    }
}
