<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoomCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active']);
    }

    public function test_admin_can_create_update_and_deactivate_room_category(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.room-categories.store'), [
            'name' => 'Deluxe',
            'is_active' => '1',
        ])->assertRedirect(route('admin.room-categories.index'));

        $category = RoomCategory::where('name', 'Deluxe')->firstOrFail();
        $this->assertTrue($category->is_active);

        $this->actingAs($admin)->put(route('admin.room-categories.update', $category), [
            'name' => 'Deluxe Suite',
        ])->assertRedirect(route('admin.room-categories.index'));

        $this->assertDatabaseHas('room_categories', ['id' => $category->id, 'name' => 'Deluxe Suite', 'is_active' => 0]);

        $this->actingAs($admin)->delete(route('admin.room-categories.destroy', $category))
            ->assertRedirect(route('admin.room-categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('room_categories', ['id' => $category->id, 'is_active' => 0]);

        $this->actingAs($admin)->get(route('admin.room-categories.index'))
            ->assertOk()
            ->assertSee('Deluxe Suite')
            ->assertSee('Nonaktif');
    }

    public function test_room_category_price_per_hour_is_saved_on_store_and_update(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.room-categories.store'), [
            'name' => 'Berharga',
            'price_per_hour' => 60000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.room-categories.index'));

        $category = RoomCategory::where('name', 'Berharga')->firstOrFail();
        $this->assertSame(60000, (int) $category->price_per_hour);

        $this->actingAs($admin)->put(route('admin.room-categories.update', $category), [
            'name' => 'Berharga',
            'price_per_hour' => 85000,
        ])->assertRedirect(route('admin.room-categories.index'));

        $this->assertSame(85000, (int) $category->fresh()->price_per_hour);
    }

    public function test_deactivating_room_category_keeps_rooms_and_bundles_attached(): void
    {
        $admin = $this->admin();
        $category = RoomCategory::factory()->create(['name' => 'Standard']);
        $room = Room::factory()->for($category, 'category')->create(['type' => 'Standard']);
        $bundle = Bundle::factory()->for($category, 'category')->create(['room_type' => 'Standard']);

        $this->actingAs($admin)->delete(route('admin.room-categories.destroy', $category))
            ->assertRedirect(route('admin.room-categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('room_categories', ['id' => $category->id, 'is_active' => 0]);
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'type' => 'Standard', 'room_category_id' => $category->id]);
        $this->assertDatabaseHas('bundles', ['id' => $bundle->id, 'room_type' => 'Standard', 'room_category_id' => $category->id]);
    }

    public function test_deactivating_unused_room_category_keeps_the_row(): void
    {
        $admin = $this->admin();
        $category = RoomCategory::factory()->create(['name' => 'Unused']);

        $this->actingAs($admin)->delete(route('admin.room-categories.destroy', $category))
            ->assertRedirect(route('admin.room-categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('room_categories', ['id' => $category->id, 'is_active' => 0]);
        $this->assertFalse($category->fresh()->is_active);
    }

    public function test_inactive_room_category_is_still_offered_when_adding_a_room(): void
    {
        $admin = $this->admin();
        RoomCategory::factory()->create(['name' => 'Active Type']);
        RoomCategory::factory()->create(['name' => 'Retired Type', 'is_active' => false]);

        $this->actingAs($admin)->get(route('admin.rooms.create'))
            ->assertOk()
            ->assertSee('Active Type')
            ->assertSee('Retired Type (nonaktif)');
    }

    public function test_editing_a_room_keeps_its_inactive_category_selected(): void
    {
        $admin = $this->admin();
        $category = RoomCategory::factory()->create(['name' => 'Legacy Type', 'is_active' => false]);
        $room = Room::factory()->for($category, 'category')->create(['type' => 'Legacy Type']);

        $this->actingAs($admin)->get(route('admin.rooms.edit', $room))
            ->assertOk()
            ->assertSee('Legacy Type (nonaktif)')
            ->assertSee('value="'.$category->id.'" selected', false);
    }

    public function test_room_category_index_lists_counts(): void
    {
        $admin = $this->admin();
        $category = RoomCategory::factory()->create(['name' => 'Family']);
        Room::factory()->for($category, 'category')->create();
        Bundle::factory()->for($category, 'category')->create();

        $this->actingAs($admin)->get(route('admin.room-categories.index'))
            ->assertOk()
            ->assertSee('Family')
            ->assertSee('Kategori room');
    }

    public function test_room_form_offers_category_selector(): void
    {
        $admin = $this->admin();
        RoomCategory::factory()->create(['name' => 'Standard']);
        RoomCategory::factory()->create(['name' => 'VIP']);

        $this->actingAs($admin)->get(route('admin.rooms.create'))
            ->assertOk()
            ->assertSee('name="room_category_id"', false)
            ->assertSee('Pilih kategori')
            ->assertSee('Standard')
            ->assertSee('VIP');
    }

    public function test_room_store_derives_type_from_category(): void
    {
        $admin = $this->admin();
        $category = RoomCategory::factory()->create(['name' => 'Deluxe']);

        $this->actingAs($admin)->post(route('admin.rooms.store'), [
            'name' => 'Deluxe Room',
            'room_category_id' => $category->id,
            'price_per_hour' => 100000,
            'quantity' => 1,
            'status' => 'Available',
        ])->assertRedirect(route('admin.rooms.index'));

        $this->assertDatabaseHas('rooms', [
            'name' => 'Deluxe Room',
            'room_category_id' => $category->id,
            'type' => 'Deluxe',
        ]);
    }

    public function test_bundle_store_derives_room_type_from_category(): void
    {
        $admin = $this->admin();
        $category = RoomCategory::factory()->create(['name' => 'VIP']);

        $this->actingAs($admin)->post(route('admin.bundles.store'), [
            'name' => 'VIP Package',
            'included_description' => 'Room with snacks',
            'price' => 150000,
            'room_category_id' => $category->id,
            'duration_hours' => 2,
            'is_active' => '1',
        ])->assertRedirect(route('admin.bundles.index'));

        $this->assertDatabaseHas('bundles', [
            'name' => 'VIP Package',
            'room_category_id' => $category->id,
            'room_type' => 'VIP',
        ]);
    }

    public function test_room_category_validation_rejects_duplicates(): void
    {
        $admin = $this->admin();
        RoomCategory::factory()->create(['name' => 'Standard']);

        $this->actingAs($admin)->post(route('admin.room-categories.store'), ['name' => 'Standard'])
            ->assertSessionHasErrors('name');
    }

    public function test_regular_user_cannot_access_room_category_admin(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);

        $this->actingAs($user)->get(route('admin.room-categories.index'))->assertForbidden();
    }

    public function test_api_exposes_active_room_categories(): void
    {
        $user = User::factory()->create();
        RoomCategory::factory()->create(['name' => 'Active Type']);
        RoomCategory::factory()->create(['name' => 'Hidden Type', 'is_active' => false]);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/room-categories')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Active Type'])
            ->assertJsonMissing(['name' => 'Hidden Type']);
    }
}