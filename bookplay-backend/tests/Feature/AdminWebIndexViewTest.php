<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWebIndexViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_index_views_render_server_side(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $category = FnbCategory::factory()->create(['name' => 'Web Drinks']);
        FnbItem::factory()->for($category, 'category')->create(['name' => 'Web Water', 'price' => 5000]);
        Bundle::factory()->create(['name' => 'Web Bundle', 'room_type' => 'Standard', 'price' => 90000]);
        OperatingHour::factory()->create(['day_of_week' => 1]);

        $this->actingAs($admin)->get(route('admin.fnb.categories.index'))
            ->assertOk()
            ->assertSee('Web Drinks')
            ->assertDontSee('openAddCategoryModal')
            ->assertDontSee('Loading...');

        $this->actingAs($admin)->get(route('admin.fnb.items.index'))
            ->assertOk()
            ->assertSee('Web Water')
            ->assertSee('Rp5.000')
            ->assertDontSee('openAddItemModal')
            ->assertDontSee('Loading...');

        $this->actingAs($admin)->get(route('admin.bundles.index'))
            ->assertOk()
            ->assertSee('Web Bundle')
            ->assertDontSee('openAddBundleModal')
            ->assertDontSee('Loading...');

        $this->actingAs($admin)->get(route('admin.operating-hours.index'))
            ->assertOk()
            ->assertSee('Senin')
            ->assertDontSee('Loading...');
    }

    public function test_users_and_bookings_index_views_render_server_side(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        User::factory()->create(['name' => 'Web Member', 'email' => 'member@example.test']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Web Member')
            ->assertSee('member@example.test')
            ->assertDontSee('Loading...');

        $this->actingAs($admin)->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertDontSee('Loading...');
    }

    public function test_fnb_item_form_shows_category_selector(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        FnbCategory::factory()->create(['name' => 'Beverages']);

        $this->actingAs($admin)->get(route('admin.fnb.items.create'))
            ->assertOk()
            ->assertSee('name="fnb_category_id"', false)
            ->assertSee('Pilih kategori')
            ->assertSee('Beverages');
    }

    public function test_fnb_item_form_warns_when_no_category_exists(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)->get(route('admin.fnb.items.create'))
            ->assertOk()
            ->assertSee('Belum ada kategori F&B', false)
            ->assertSee('Tambah kategori');
    }
}