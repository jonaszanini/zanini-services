<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Room;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class RoomsTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_guest_cannot_view_rooms(): void
    {
        $this->get(route('admin.moore-park.rooms.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_rooms_grouped_by_floor(): void
    {
        Room::factory()->create(['floor' => Room::FLOOR_BASEMENT, 'name' => 'Basement Room']);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.rooms.index'))
            ->assertOk()
            ->assertSee('Basement Room')
            ->assertSee('Vacant');
    }

    public function test_admin_can_create_a_room(): void
    {
        $response = $this->actingAsAdmin()->post(route('admin.moore-park.rooms.store'), [
            'floor' => Room::FLOOR_FIRST,
            'name' => 'Room 1',
            'has_ensuite' => '1',
            'rent_amount' => 950.00,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Rooms', [
            'name' => 'Room 1',
            'has_ensuite' => 1,
            'rent_amount' => 950.00,
        ]);
    }

    public function test_creating_a_room_requires_a_name_and_rent(): void
    {
        $this->actingAsAdmin()
            ->post(route('admin.moore-park.rooms.store'), ['floor' => Room::FLOOR_FIRST])
            ->assertSessionHasErrors(['name', 'rent_amount']);
    }

    public function test_admin_can_update_a_room(): void
    {
        $room = Room::factory()->create(['name' => 'Old Name']);

        $this->actingAsAdmin()->put(route('admin.moore-park.rooms.update', $room), [
            'floor' => $room->floor,
            'name' => 'New Name',
            'rent_amount' => 1000,
        ])->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Rooms', ['id' => $room->id, 'name' => 'New Name']);
    }

    public function test_admin_can_delete_a_room(): void
    {
        $room = Room::factory()->create();

        $this->actingAsAdmin()->delete(route('admin.moore-park.rooms.destroy', $room))
            ->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseMissing('MoorePark_Rooms', ['id' => $room->id]);
    }
}
