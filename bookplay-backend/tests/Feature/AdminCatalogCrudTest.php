<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCatalogCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_catalog_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin);

        $this->post(route('admin.rooms.store'), [
            'name' => 'Room One',
            'type' => 'Standard',
            'price_per_hour' => 50000,
            'quantity' => 2,
            'status' => 'Available',
        ])->assertRedirect(route('admin.rooms.index'));

        $this->post(route('admin.fnb.categories.store'), [
            'name' => 'Drinks',
            'is_active' => '1',
        ])->assertRedirect(route('admin.fnb.categories.index'));
        $categoryId = \App\Models\FnbCategory::query()->value('id');

        $this->post(route('admin.fnb.items.store'), [
            'category_id' => $categoryId,
            'name' => 'Water',
            'price' => 5000,
            'quantity' => 10,
            'is_available' => '1',
        ])->assertRedirect(route('admin.fnb.items.index'));

        $this->post(route('admin.bundles.store'), [
            'name' => 'Starter',
            'included_description' => 'Room and drinks',
            'price' => 100000,
            'room_type' => 'Standard',
            'duration_hours' => 2,
            'is_active' => '1',
        ])->assertRedirect(route('admin.bundles.index'));

        $this->assertDatabaseHas('rooms', ['name' => 'Room One']);
        $this->assertDatabaseHas('fnb_items', ['name' => 'Water', 'fnb_category_id' => $categoryId]);
        $this->assertDatabaseHas('bundles', ['name' => 'Starter']);
    }

    public function test_regular_user_cannot_create_catalog_records(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);

        $this->actingAs($user)->post(route('admin.rooms.store'), [
            'name' => 'Forbidden',
            'type' => 'Standard',
            'price_per_hour' => 1,
            'status' => 'Available',
        ])->assertForbidden();
    }
}
