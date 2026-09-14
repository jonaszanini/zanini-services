<?php

namespace Tests\Feature\Admin;

use App\Models\Item;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class ItemsTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_guest_cannot_view_items(): void
    {
        $this->get(route('admin.items.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_items_index(): void
    {
        Item::factory()->create(['name' => 'Sample Item']);

        $this->actingAsAdmin()
            ->get(route('admin.items.index'))
            ->assertOk()
            ->assertSee('Sample Item');
    }

    public function test_admin_can_create_an_item(): void
    {
        $response = $this->actingAsAdmin()->post(route('admin.items.store'), [
            'name' => 'Brand New Item',
            'description' => 'Created from the feature test.',
            'status' => Item::STATUS_ACTIVE,
        ]);

        $response->assertRedirect(route('admin.items.index'));
        $this->assertDatabaseHas('items', ['name' => 'Brand New Item']);
    }

    public function test_creating_an_item_requires_a_name(): void
    {
        $this->actingAsAdmin()
            ->post(route('admin.items.store'), ['status' => Item::STATUS_ACTIVE])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_can_update_an_item(): void
    {
        $item = Item::factory()->create();

        $response = $this->actingAsAdmin()->put(route('admin.items.update', $item), [
            'name' => 'Updated Name',
            'description' => $item->description,
            'status' => Item::STATUS_ARCHIVED,
        ]);

        $response->assertRedirect(route('admin.items.index'));
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'name' => 'Updated Name',
            'status' => Item::STATUS_ARCHIVED,
        ]);
    }

    public function test_admin_can_delete_an_item(): void
    {
        $item = Item::factory()->create();

        $response = $this->actingAsAdmin()->delete(route('admin.items.destroy', $item));

        $response->assertRedirect(route('admin.items.index'));
        $this->assertDatabaseMissing('items', ['id' => $item->id]);
    }
}
