<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\EtransferEmail;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Room;
use App\Models\MoorePark\Utility;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

/**
 * Renders every remaining GET view once as the admin to catch Blade
 * compile-time errors (undefined variables, bad includes, etc.) that
 * aren't already exercised by the more targeted feature tests.
 */
class SmokeTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_all_moore_park_get_views_render_without_errors(): void
    {
        $room = Room::factory()->create();
        $guest = Guest::factory()->create();
        $assignment = Assignment::factory()->create();
        $etransferEmail = EtransferEmail::create(['label' => 'Main', 'email' => 'main@example.com', 'is_active' => true]);
        $utility = Utility::factory()->create();

        $admin = $this->actingAsAdmin();

        $routes = [
            route('admin.moore-park.rooms.create'),
            route('admin.moore-park.rooms.edit', $room),
            route('admin.moore-park.guests.create'),
            route('admin.moore-park.guests.edit', $guest),
            route('admin.moore-park.assignments.create'),
            route('admin.moore-park.assignments.edit', $assignment),
            route('admin.moore-park.transactions.expenses.create'),
            route('admin.moore-park.transactions.refunds.create'),
            route('admin.moore-park.etransfer-emails.create'),
            route('admin.moore-park.etransfer-emails.edit', $etransferEmail),
            route('admin.moore-park.utilities.create'),
            route('admin.moore-park.utilities.edit', $utility),
        ];

        foreach ($routes as $route) {
            $admin->get($route)->assertOk();
        }
    }
}
