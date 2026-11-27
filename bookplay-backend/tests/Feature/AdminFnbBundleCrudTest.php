<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Booking;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminFnbBundleCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active']);
    }

    public function test_admin_can_complete_category_item_and_bundle_crud(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.fnb.categories.store'), ['name' => 'Drinks', 'is_active' => 1])
            ->assertRedirect(route('admin.fnb.categories.index'));
        $category = FnbCategory::firstOrFail();

        $this->put(route('admin.fnb.categories.update', $category), ['name' => 'Cold Drinks', 'is_active' => 1])
            ->assertRedirect(route('admin.fnb.categories.index'));

        $this->post(route('admin.fnb.items.store'), [
            'category_id' => $category->id,
            'name' => 'Water',
            'price' => 5000,
            'quantity' => 10,
            'is_available' => 1,
        ])->assertRedirect(route('admin.fnb.items.index'));
        $item = FnbItem::firstOrFail();

        $this->put(route('admin.fnb.items.update', $item), [
            'fnb_category_id' => $category->id,
            'name' => 'Mineral Water',
            'price' => 6000,
            'quantity' => 8,
            'is_available' => 1,
        ])->assertRedirect(route('admin.fnb.items.index'));

        $this->post(route('admin.bundles.store'), [
            'name' => 'Starter',
            'included_description' => 'Room and drinks',
            'price' => 100000,
            'room_type' => 'Standard',
            'duration_hours' => 2,
            'is_active' => 1,
        ])->assertRedirect(route('admin.bundles.index'));
        $bundle = Bundle::firstOrFail();

        $this->put(route('admin.bundles.update', $bundle), [
            'name' => 'Starter Plus',
            'included_description' => 'Room, drinks, and snacks',
            'price' => 120000,
            'room_type' => 'Standard',
            'duration_hours' => 3,
            'is_active' => 1,
        ])->assertRedirect(route('admin.bundles.index'));

        $this->assertDatabaseHas('fnb_items', ['id' => $item->id, 'name' => 'Mineral Water', 'fnb_category_id' => $category->id]);
        $this->assertDatabaseHas('bundles', ['id' => $bundle->id, 'name' => 'Starter Plus']);
    }

    public function test_catalog_validation_rejects_negative_prices_and_invalid_category(): void
    {
        $this->actingAs($this->admin());
        $category = FnbCategory::factory()->create();

        $this->from(route('admin.fnb.items.create'))->post(route('admin.fnb.items.store'), [
            'category_id' => 999999,
            'name' => 'Invalid',
            'price' => -1,
            'quantity' => -5,
        ])->assertRedirect(route('admin.fnb.items.create'))->assertSessionHasErrors(['category_id', 'price', 'quantity']);

        $this->from(route('admin.bundles.create'))->post(route('admin.bundles.store'), [
            'name' => 'Invalid',
            'included_description' => 'Invalid',
            'price' => -1,
            'room_type' => 'Standard',
            'duration_hours' => 2,
        ])->assertRedirect(route('admin.bundles.create'))->assertSessionHasErrors('price');

        $this->assertDatabaseCount('fnb_items', 0);
        $this->assertDatabaseCount('bundles', 0);
        $this->assertDatabaseHas('fnb_categories', ['id' => $category->id]);
    }

    public function test_records_with_history_are_not_removed(): void
    {
        $this->actingAs($this->admin());
        $category = FnbCategory::factory()->create();
        $item = FnbItem::factory()->for($category, 'category')->create();
        $bundle = Bundle::factory()->create();
        $booking = Booking::factory()->for($bundle)->create();
        $item->bookingItems()->create([
            'booking_id' => $booking->id,
            'item_name' => $item->name,
            'unit_price' => $item->price,
            'quantity' => 1,
            'subtotal' => $item->price,
        ]);

        $this->delete(route('admin.fnb.categories.destroy', $category))
            ->assertRedirect(route('admin.fnb.categories.index'))
            ->assertSessionHas('success');
        $this->delete(route('admin.fnb.items.destroy', $item))
            ->assertRedirect();
        $this->delete(route('admin.bundles.destroy', $bundle))
            ->assertRedirect();

        $this->assertDatabaseHas('fnb_categories', ['id' => $category->id, 'is_active' => 0]);
        $this->assertDatabaseHas('fnb_items', ['id' => $item->id, 'is_available' => 0]);
        $this->assertDatabaseHas('bundles', ['id' => $bundle->id, 'is_active' => 0]);
    }

    public function test_regular_user_cannot_access_catalog_admin_routes(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);

        $this->actingAs($user)->get(route('admin.fnb.categories.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.fnb.items.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.bundles.index'))->assertForbidden();
    }

    public function test_catalog_api_excludes_inactive_and_unavailable_records(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'user', 'status' => 'active']));
        $activeCategory = FnbCategory::factory()->create(['is_active' => true]);
        $inactiveCategory = FnbCategory::factory()->create(['is_active' => false]);
        FnbItem::factory()->for($activeCategory, 'category')->create(['is_available' => true]);
        FnbItem::factory()->for($activeCategory, 'category')->create(['is_available' => false]);
        FnbItem::factory()->for($inactiveCategory, 'category')->create(['is_available' => true]);
        Bundle::factory()->create(['is_active' => true]);
        Bundle::factory()->create(['is_active' => false]);

        $this->getJson('/api/v1/fnb/categories')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(1, 'data.0.items');
        $this->getJson('/api/v1/bundles')->assertOk()->assertJsonCount(1, 'data');
    }
}
