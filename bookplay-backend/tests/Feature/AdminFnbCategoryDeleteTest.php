<?php

namespace Tests\Feature;

use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFnbCategoryDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active']);
    }

    public function test_category_is_deactivated_instead_of_deleted(): void
    {
        $admin = $this->admin();
        $category = FnbCategory::factory()->create(['name' => 'Snacks']);

        $this->actingAs($admin)->delete(route('admin.fnb.categories.destroy', $category))
            ->assertRedirect(route('admin.fnb.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('fnb_categories', ['id' => $category->id, 'is_active' => 0]);

        $this->actingAs($admin)->get(route('admin.fnb.categories.index'))
            ->assertOk()
            ->assertSee('Snacks')
            ->assertSee('Inactive');
    }

    public function test_deactivating_category_also_deactivates_its_items(): void
    {
        $admin = $this->admin();
        $category = FnbCategory::factory()->create(['name' => 'Drinks']);
        $water = FnbItem::factory()->for($category, 'category')->create(['name' => 'Water']);
        $juice = FnbItem::factory()->for($category, 'category')->create(['name' => 'Juice']);

        $this->actingAs($admin)->delete(route('admin.fnb.categories.destroy', $category))
            ->assertRedirect(route('admin.fnb.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('fnb_categories', ['id' => $category->id, 'is_active' => 0]);
        $this->assertDatabaseHas('fnb_items', ['id' => $water->id, 'is_available' => 0]);
        $this->assertDatabaseHas('fnb_items', ['id' => $juice->id, 'is_available' => 0]);
        $this->assertDatabaseCount('fnb_items', 2);
    }

    public function test_category_with_booking_history_can_be_deactivated(): void
    {
        $admin = $this->admin();
        $category = FnbCategory::factory()->create(['name' => 'History Drinks']);
        $item = FnbItem::factory()->for($category, 'category')->create(['name' => 'Old Water']);
        $booking = \App\Models\Booking::factory()->create();
        $item->bookingItems()->create([
            'booking_id' => $booking->id,
            'item_name' => $item->name,
            'unit_price' => $item->price,
            'quantity' => 1,
            'subtotal' => $item->price,
        ]);

        $this->actingAs($admin)->delete(route('admin.fnb.categories.destroy', $category))
            ->assertRedirect(route('admin.fnb.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('fnb_categories', ['id' => $category->id, 'is_active' => 0]);
        $this->assertDatabaseHas('fnb_items', ['id' => $item->id, 'is_available' => 0]);
        $this->assertDatabaseCount('booking_items', 1);
    }

    public function test_inactive_category_is_still_offered_when_adding_an_item(): void
    {
        $admin = $this->admin();
        FnbCategory::factory()->create(['name' => 'Active Drinks']);
        FnbCategory::factory()->create(['name' => 'Retired Drinks', 'is_active' => false]);

        $this->actingAs($admin)->get(route('admin.fnb.items.create'))
            ->assertOk()
            ->assertSee('Active Drinks')
            ->assertSee('Retired Drinks (Inactive)');
    }

    public function test_editing_an_item_keeps_its_inactive_category_selected(): void
    {
        $admin = $this->admin();
        $category = FnbCategory::factory()->create(['name' => 'Legacy Drinks', 'is_active' => false]);
        $item = FnbItem::factory()->for($category, 'category')->create(['name' => 'Legacy Water']);

        $this->actingAs($admin)->get(route('admin.fnb.items.edit', $item))
            ->assertOk()
            ->assertSee('Legacy Drinks (Inactive)')
            ->assertSee('value="'.$category->id.'" selected', false);
    }
}