<?php

namespace Tests\Feature\MoorePark;

use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class DashboardRedirectTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_moore_park_root_redirects_to_dashboard(): void
    {
        $this->actingAsAdmin()
            ->get('/admin/moore-park')
            ->assertRedirect('/admin/moore-park/dashboard');
    }

    public function test_moore_park_root_with_trailing_slash_redirects_to_dashboard(): void
    {
        $this->actingAsAdmin()
            ->get('/admin/moore-park/')
            ->assertRedirect('/admin/moore-park/dashboard');
    }
}
