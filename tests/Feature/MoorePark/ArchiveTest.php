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

    public function test_archived_guests_are_hidden_from_active_list(): void
    {
        $activeGuest = Guest::factory()->create(['name' => 'Active Guest']);
        $archivedGuest = Guest::factory()->create(['name' => 'Archived Guest']);
        $archivedGuest->archive();

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.guests.index'))
            ->assertOk()
            ->assertSee('Active Guest')
            ->assertDontSee('Archived Guest');
    }

    public function test_admin_can_view_archived_guests(): void
    {
        $archivedGuest = Guest::factory()->create(['name' => 'Archived Guest']);
        $archivedGuest->archive();

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.guests.index', ['archived' => '1']))
            ->assertOk()
            ->assertSee('Archived Guest');
    }

    public function test_admin_can_unarchive_a_guest(): void
    {
        $guest = Guest::factory()->create();
        $guest->archive();

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.guests.unarchive', $guest))
            ->assertRedirect();

        $this->assertNull($guest->fresh()->archived_at);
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

    public function test_admin_can_archive_a_room(): void
    {
        $room = Room::factory()->create();
        $assignment = Assignment::factory()->create(['room_id' => $room->id]);
        Transaction::factory()->create(['assignment_id' => $assignment->id]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.rooms.archive', $room))
            ->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertNotNull($room->fresh()->archived_at);
    }

    public function test_archived_rooms_are_hidden_from_active_list(): void
    {
        $activeRoom = Room::factory()->create(['name' => 'Active Room']);
        $archivedRoom = Room::factory()->create(['name' => 'Archived Room']);
        $archivedRoom->archive();

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.rooms.index'))
            ->assertOk()
            ->assertSee('Active Room')
            ->assertDontSee('Archived Room');
    }

    public function test_admin_can_unarchive_a_room(): void
    {
        $room = Room::factory()->create();
        $room->archive();

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.rooms.unarchive', $room))
            ->assertRedirect();

        $this->assertNull($room->fresh()->archived_at);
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
}
