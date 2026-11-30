<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFnbGroupingTest extends TestCase
{
    use RefreshDatabase;

    public function test_items_are_grouped_by_category(): void
    {
        $branch = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'admin', 'status' => 'active', 'branch_id' => $branch->id,
        ]);

        $makanan = FnbCategory::create(['name' => 'Makanan', 'is_active' => true]);
        $minuman = FnbCategory::create(['name' => 'Minuman', 'is_active' => true]);

        FnbItem::factory()->for($makanan, 'category')->create([
            'name' => 'Nasi Goreng', 'branch_id' => $branch->id,
        ]);
        FnbItem::factory()->for($minuman, 'category')->create([
            'name' => 'Es Teh', 'branch_id' => $branch->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.fnb.items.index'));

        $response->assertOk()
            ->assertSeeInOrder(['Makanan', 'Nasi Goreng', 'Minuman', 'Es Teh'])
            ->assertSee('2 item dalam 2 kategori.');

        // Kategori tampil sebagai header grup, bukan kolom berulang di tiap baris.
        $response->assertDontSee('<th class="px-3 py-2.5 font-medium">Kategori</th>', false);
    }
}
