<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

/**
 * Verifies that public user registration is disabled.
 *
 * This application uses a single hardcoded admin account; there should be
 * no registration routes or user table. These tests ensure no accidental
 * exposure of account creation endpoints.
 */
class RegistrationDisabledTest extends TestCase
{
    public function test_register_route_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_register_post_route_does_not_exist(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();
    }

    public function test_password_reset_route_does_not_exist(): void
    {
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_password_reset_post_does_not_exist(): void
    {
        $this->post('/forgot-password', [
            'email' => 'admin@example.com',
        ])->assertNotFound();
    }
}
