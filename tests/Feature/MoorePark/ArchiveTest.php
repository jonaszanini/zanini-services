<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Room;
use App\Models\MoorePark\Transaction;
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
        Guest::factory()->create(['name' => 'Active Guest', 'archived_at' => null]);
        Guest::factory()->create(['name' => 'Archived Guest', 'archived_at' => now()]);

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.guests.index', ['status' => 'archived']));

        $response->assertOk();
        $response->assertDontSee('Active Guest');
        $response->assertSee('Archived Guest');
    }

    public function test_guests_index_can_show_all(): void
    {
        Guest::factory()->create(['name' => 'Active Guest', 'archived_at' => null]);
        Guest::factory()->create(['name' => 'Archived Guest', 'archived_at' => now()]);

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

    public function test_admin_can_archive_a_guest_with_payment_history(): void
    {
        $guest = Guest::factory()->create();
        $assignment = Assignment::factory()->create(['guest_id' => $guest->id]);
        Transaction::factory()->create(['assignment_id' => $assignment->id]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.guests.archive', $guest))
            ->assertRedirect(route('admin.moore-park.guests.index'));

        $this->assertNotNull($guest->fresh()->archived_at);
    }

    public function test_cannot_delete_guest_with_payment_history(): void
    {
        $guest = Guest::factory()->create();
        $assignment = Assignment::factory()->create(['guest_id' => $guest->id]);
        Transaction::factory()->create(['assignment_id' => $assignment->id]);

        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.guests.destroy', $guest))
            ->assertRedirect()
            ->assertSessionHas('flash_error');

        $this->assertDatabaseHas('MoorePark_Guests', ['id' => $guest->id]);
    }

    public function test_can_delete_guest_without_payment_history(): void
    {
        $guest = Guest::factory()->create();

        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.guests.destroy', $guest))
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('MoorePark_Guests', ['id' => $guest->id]);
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
        Room::factory()->create(['name' => 'Active Room', 'archived_at' => null]);
        $archivedRoom = Room::factory()->create(['name' => 'Archived Room', 'archived_at' => null]);
        $archivedRoom->archive();

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.rooms.index'));

        $response->assertOk();
        $response->assertSee('Active Room');
        $response->assertDontSee('Archived Room');
    }

    public function test_rooms_index_can_filter_by_archived(): void
    {
        Room::factory()->create(['name' => 'Active Room', 'archived_at' => null]);
        $archivedRoom = Room::factory()->create(['name' => 'Archived Room', 'archived_at' => null]);
        $archivedRoom->archive();

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.rooms.index', ['status' => 'archived']));

        $response->assertOk();
        $response->assertDontSee('Active Room');
        $response->assertSee('Archived Room');
    }

    public function test_room_can_be_archived(): void
    {
        $room = Room::factory()->create(['name' => 'Test Room']);

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.rooms.archive', $room));

        $response->assertRedirect(route('admin.moore-park.rooms.index'));
        $this->assertNotNull($room->fresh()->archived_at);
    }

    public function test_room_can_be_unarchived(): void
    {
        $room = Room::factory()->create(['name' => 'Test Room']);
        $room->archive();

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.rooms.unarchive', $room));

        $response->assertRedirect(route('admin.moore-park.rooms.index', ['status' => 'archived']));
        $this->assertNull($room->fresh()->archived_at);
    }

    public function test_admin_can_archive_a_room_with_payment_history(): void
    {
        $room = Room::factory()->create();
        $assignment = Assignment::factory()->create(['room_id' => $room->id]);
        Transaction::factory()->create(['assignment_id' => $assignment->id]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.rooms.archive', $room))
            ->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertNotNull($room->fresh()->archived_at);
    }

    public function test_cannot_delete_room_with_payment_history(): void
    {
        $room = Room::factory()->create();
        $assignment = Assignment::factory()->create(['room_id' => $room->id]);
        Transaction::factory()->create(['assignment_id' => $assignment->id]);

        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.rooms.destroy', $room))
            ->assertRedirect()
            ->assertSessionHas('flash_error');

        $this->assertDatabaseHas('MoorePark_Rooms', ['id' => $room->id]);
    }

    public function test_archived_view_shows_unarchive_button_for_guests(): void
    {
        Guest::factory()->create(['name' => 'Archived Guest', 'archived_at' => now()]);

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.guests.index', ['status' => 'archived']));

        $response->assertOk();
        $response->assertSee('Unarchive');
    }

    public function test_archived_view_shows_unarchive_button_for_rooms(): void
    {
        $archivedRoom = Room::factory()->create(['name' => 'Archived Room']);
        $archivedRoom->archive();

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.rooms.index', ['status' => 'archived']));

        $response->assertOk();
        $response->assertSee('Unarchive');
    }
}
