<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Guest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class GuestsTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_guest_cannot_view_guest_directory(): void
    {
        $this->get(route('admin.moore-park.guests.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_search_the_guest_directory(): void
    {
        Guest::factory()->create(['name' => 'Alice Example']);
        Guest::factory()->create(['name' => 'Bob Example']);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.guests.index', ['search' => 'Alice']))
            ->assertOk()
            ->assertSee('Alice Example')
            ->assertDontSee('Bob Example');
    }

    public function test_admin_can_create_a_guest_with_a_photo_id(): void
    {
        Storage::fake('public');

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.guests.store'), [
            'name' => 'New Guest',
            'email' => 'guest@example.com',
            'phone' => '5551234567',
            'photo_id' => UploadedFile::fake()->create('id.jpg', 100, 'image/jpeg'),
        ]);

        $response->assertRedirect(route('admin.moore-park.guests.index'));

        $guest = Guest::where('name', 'New Guest')->first();
        $this->assertNotNull($guest);
        $this->assertNotNull($guest->photo_id_path);
        Storage::disk('public')->assertExists($guest->photo_id_path);
    }

    public function test_creating_a_guest_requires_a_name(): void
    {
        $this->actingAsAdmin()
            ->post(route('admin.moore-park.guests.store'), [])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_can_delete_a_guest(): void
    {
        $guest = Guest::factory()->create();

        $this->actingAsAdmin()->delete(route('admin.moore-park.guests.destroy', $guest))
            ->assertRedirect(route('admin.moore-park.guests.index'));

        $this->assertDatabaseMissing('MoorePark_Guests', ['id' => $guest->id]);
    }
}
