<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Room;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class ArchiveTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_guests_index_shows_status_filter(): void
    {
        $response = $this->actingAsAdmin()->get(route('admin.moore-park.guests.index'));

        $response->assertOk();
        $response->assertSee('Active guests');
        $response->assertSee('Archived guests');
        $response->assertSee('All guests');
    }

    public function test_guests_index_defaults_to_active_only(): void
    {
        $activeGuest = Guest::factory()->create(['name' => 'Active Guest', 'archived_at' => null]);
        $archivedGuest = Guest::factory()->create(['name' => 'Archived Guest', 'archived_at' => now()]);

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.guests.index'));

        $response->assertOk();
        $response->assertSee('Active Guest');
        $response->assertDontSee('Archived Guest');
    }

    public function test_guests_index_can_filter_by_archived(): void
    {
        $activeGuest = Guest::factory()->create(['name' => 'Active Guest', 'archived_at' => null]);
        $archivedGuest = Guest::factory()->create(['name' => 'Archived Guest', 'archived_at' => now()]);

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.guests.index', ['status' => 'archived']));

        $response->assertOk();
        $response->assertDontSee('Active Guest');
        $response->assertSee('Archived Guest');
    }

    public function test_guests_index_can_show_all(): void
    {
        $activeGuest = Guest::factory()->create(['name' => 'Active Guest', 'archived_at' => null]);
        $archivedGuest = Guest::factory()->create(['name' => 'Archived Guest', 'archived_at' => now()]);

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.guests.index', ['status' => 'all']));

        $response->assertOk();
        $response->assertSee('Active Guest');
        $response->assertSee('Archived Guest');
    }

    public function test_guest_can_be_archived(): void
    {
        $guest = Guest::factory()->create(['name' => 'Test Guest', 'archived_at' => null]);

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.guests.archive', $guest));

        $response->assertRedirect(route('admin.moore-park.guests.index'));
        $this->assertNotNull($guest->fresh()->archived_at);
    }

    public function test_guest_can_be_unarchived(): void
    {
        $guest = Guest::factory()->create(['name' => 'Test Guest', 'archived_at' => now()]);

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.guests.unarchive', $guest));

        $response->assertRedirect(route('admin.moore-park.guests.index', ['status' => 'archived']));
        $this->assertNull($guest->fresh()->archived_at);
    }

    public function test_rooms_index_shows_status_filter(): void
    {
        $response = $this->actingAsAdmin()->get(route('admin.moore-park.rooms.index'));

        $response->assertOk();
        $response->assertSee('Active rooms');
        $response->assertSee('Archived rooms');
        $response->assertSee('All rooms');
    }

    public function test_rooms_index_defaults_to_active_only(): void
    {
        $activeRoom = Room::factory()->create(['name' => 'Active Room', 'is_active' => true]);
        $archivedRoom = Room::factory()->create(['name' => 'Archived Room', 'is_active' => false]);

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.rooms.index'));

        $response->assertOk();
        $response->assertSee('Active Room');
        $response->assertDontSee('Archived Room');
    }

    public function test_rooms_index_can_filter_by_archived(): void
    {
        $activeRoom = Room::factory()->create(['name' => 'Active Room', 'is_active' => true]);
        $archivedRoom = Room::factory()->create(['name' => 'Archived Room', 'is_active' => false]);

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.rooms.index', ['status' => 'archived']));

        $response->assertOk();
        $response->assertDontSee('Active Room');
        $response->assertSee('Archived Room');
    }

    public function test_room_can_be_archived(): void
    {
        $room = Room::factory()->create(['name' => 'Test Room', 'is_active' => true]);

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.rooms.archive', $room));

        $response->assertRedirect(route('admin.moore-park.rooms.index'));
        $this->assertFalse($room->fresh()->is_active);
    }

    public function test_room_can_be_unarchived(): void
    {
        $room = Room::factory()->create(['name' => 'Test Room', 'is_active' => false]);

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.rooms.unarchive', $room));

        $response->assertRedirect(route('admin.moore-park.rooms.index', ['status' => 'archived']));
        $this->assertTrue($room->fresh()->is_active);
    }

    public function test_archived_view_shows_unarchive_button_for_guests(): void
    {
        $archivedGuest = Guest::factory()->create(['name' => 'Archived Guest', 'archived_at' => now()]);

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.guests.index', ['status' => 'archived']));

        $response->assertOk();
        $response->assertSee('Unarchive');
    }

    public function test_archived_view_shows_unarchive_button_for_rooms(): void
    {
        $archivedRoom = Room::factory()->create(['name' => 'Archived Room', 'is_active' => false]);

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.rooms.index', ['status' => 'archived']));

        $response->assertOk();
        $response->assertSee('Unarchive');
    }
}
