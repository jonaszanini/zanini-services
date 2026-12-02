<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    public function test_unauthenticated_user_redirected_from_admin_dashboard(): void
    {
        $this->get('/admin/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_unauthenticated_user_redirected_from_items_index(): void
    {
        $this->get('/admin/items')
            ->assertRedirect(route('login'));
    }

    public function test_unauthenticated_user_redirected_from_moore_park_dashboard(): void
    {
        $this->get('/admin/moore-park/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_unauthenticated_user_redirected_from_moore_park_rooms(): void
    {
        $this->get('/admin/moore-park/rooms')
            ->assertRedirect(route('login'));
    }

    public function test_unauthenticated_user_redirected_from_moore_park_guests(): void
    {
        $this->get('/admin/moore-park/guests')
            ->assertRedirect(route('login'));
    }

    public function test_unauthenticated_user_redirected_from_moore_park_settings(): void
    {
        $this->get('/admin/moore-park/settings')
            ->assertRedirect(route('login'));
    }

    public function test_unauthenticated_user_cannot_post_to_logout(): void
    {
        $this->post('/logout')
            ->assertRedirect(route('login'));
    }

    public function test_unauthenticated_user_cannot_change_rent_lines(): void
    {
        $this->post('/admin/moore-park/transactions/rent')->assertRedirect(route('login'));
        $this->put('/admin/moore-park/transactions/1/rent')->assertRedirect(route('login'));
        $this->delete('/admin/moore-park/transactions/1')->assertRedirect(route('login'));
        $this->post('/admin/moore-park/assignments/1/end')->assertRedirect(route('login'));
    }

    public function test_root_redirects_to_admin_dashboard(): void
    {
        $this->get('/')
            ->assertRedirect('/admin/dashboard');
    }
}
