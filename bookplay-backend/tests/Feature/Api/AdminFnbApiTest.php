<?php

namespace Tests\Feature\Api;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Bundle;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * F&B dari aplikasi mobile (G4): kategori + item, tanpa foto.
 *
 * Kontrak: docs/api-admin.md bagian 9. Hapus kategori = nonaktifkan kategori
 * dan itemnya — aturan yang sama dipakai web lewat `FnbCategoryActions`.
 */
class AdminFnbApiTest extends TestCase
{
    use RefreshDatabase;

    private Branch $gedangan;

    private Branch $sedati;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gedangan = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
        $this->sedati = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();
    }

    private function token(User $user, ?int $branchId = null): string
    {
        $token = $user->createToken('admin-mobile', ['admin'], now()->addDays(30));

        DB::table('personal_access_tokens')
            ->where('id', $token->accessToken->id)
            ->update(['branch_id' => $branchId]);

        return $token->plainTextToken;
    }

    /** @param array<string, mixed> $attributes */
    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin.fnb@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan->id,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    private function asAdmin(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_categories_list_includes_items_and_can_be_created(): void
    {
        $category = FnbCategory::factory()->create(['name' => 'Minuman']);
        FnbItem::factory()->for($category, 'category')->create([
            'branch_id' => $this->gedangan->id, 'name' => 'Es Teh', 'price' => 5_000, 'quantity' => 20,
        ]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/fnb/categories')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Minuman')
            ->assertJsonPath('data.0.items.0.name', 'Es Teh');

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/fnb/categories', ['name' => 'Makanan', 'is_active' => true])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'Makanan');

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/fnb/categories', ['name' => 'Makanan'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_category_can_be_updated(): void
    {
        $category = FnbCategory::factory()->create(['name' => 'Snack']);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/fnb/categories/'.$category->id, ['name' => 'Snack & Roti', 'is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.name', 'Snack & Roti')
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('fnb_categories', ['id' => $category->id, 'name' => 'Snack & Roti', 'is_active' => 0]);
    }

    public function test_deleting_category_deactivates_category_and_items(): void
    {
        $category = FnbCategory::factory()->create(['name' => 'Kopi']);
        $item = FnbItem::factory()->for($category, 'category')->create([
            'branch_id' => $this->gedangan->id, 'name' => 'Latte', 'is_available' => true,
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/fnb/categories/'.$category->id)
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Category Kopi deactivated. 1 menu item(s) were also deactivated.'
            );

        $this->assertDatabaseHas('fnb_categories', ['id' => $category->id, 'is_active' => 0]);
        $this->assertDatabaseHas('fnb_items', ['id' => $item->id, 'is_available' => 0]);
    }

    public function test_items_are_scoped_to_branch_and_include_category(): void
    {
        $category = FnbCategory::factory()->create(['name' => 'Minuman']);
        FnbItem::factory()->for($category, 'category')->create(['branch_id' => $this->gedangan->id, 'name' => 'Teh Gedangan']);
        FnbItem::factory()->for($category, 'category')->create(['branch_id' => $this->sedati->id, 'name' => 'Teh Sedati']);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $names = collect($this->asAdmin($token)->getJson('/api/v1/admin/fnb/items')->assertOk()->json('data'))
            ->pluck('name');

        $this->assertTrue($names->contains('Teh Gedangan'));
        $this->assertFalse($names->contains('Teh Sedati'));

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/fnb/items')
            ->assertJsonPath('data.0.category.name', 'Minuman');
    }

    public function test_admin_can_create_item_with_stock_and_payload_uses_category_id(): void
    {
        $category = FnbCategory::factory()->create(['name' => 'Snack']);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->postJson('/api/v1/admin/fnb/items', [
                'category_id' => $category->id,
                'name' => 'Kentang',
                'price' => 15_000,
                'quantity' => 12,
                'is_available' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'Kentang')
            ->assertJsonPath('data.quantity', 12)
            ->assertJsonPath('data.category_id', $category->id)
            ->assertJsonPath('data.branch_id', $this->gedangan->id);

        $this->assertDatabaseHas('fnb_items', ['id' => $response->json('data.id'), 'fnb_category_id' => $category->id]);
    }

    public function test_item_validation_rejects_missing_category_or_negative_price(): void
    {
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/fnb/items', ['name' => '', 'price' => -1, 'quantity' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_id', 'name', 'price']);
    }

    public function test_item_detail_update_and_stock_toggle(): void
    {
        $category = FnbCategory::factory()->create(['name' => 'Minuman']);
        $item = FnbItem::factory()->for($category, 'category')->create([
            'branch_id' => $this->gedangan->id, 'name' => 'Air Mineral', 'price' => 4_000, 'quantity' => 30, 'is_available' => true,
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/fnb/items/'.$item->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Air Mineral')
            ->assertJsonPath('data.category.id', $category->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/fnb/items/'.$item->id, [
                'category_id' => $category->id,
                'name' => 'Air Mineral Dingin',
                'price' => 5_000,
                'quantity' => 8,
                'is_available' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Air Mineral Dingin')
            ->assertJsonPath('data.quantity', 8)
            ->assertJsonPath('data.is_available', false);
    }

    public function test_item_of_another_branch_is_forbidden(): void
    {
        $category = FnbCategory::factory()->create(['name' => 'Minuman']);
        $item = FnbItem::factory()->for($category, 'category')->create([
            'branch_id' => $this->sedati->id, 'name' => 'Teh Sedati',
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)->getJson('/api/v1/admin/fnb/items/'.$item->id)->assertStatus(403);
        $this->asAdmin($token)
            ->putJson('/api/v1/admin/fnb/items/'.$item->id, ['name' => 'X'])
            ->assertStatus(403);
        $this->asAdmin($token)->deleteJson('/api/v1/admin/fnb/items/'.$item->id)->assertStatus(403);
    }

    public function test_delete_item_removes_row_without_history_and_deactivates_with_history(): void
    {
        $category = FnbCategory::factory()->create(['name' => 'Snack']);
        $fresh = FnbItem::factory()->for($category, 'category')->create([
            'branch_id' => $this->gedangan->id, 'name' => 'Keripik',
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/fnb/items/'.$fresh->id)
            ->assertOk()
            ->assertJsonPath('message', 'Item deleted.');

        $this->assertDatabaseMissing('fnb_items', ['id' => $fresh->id]);

        $used = FnbItem::factory()->for($category, 'category')->create([
            'branch_id' => $this->gedangan->id, 'name' => 'Kopi Susu', 'is_available' => true,
        ]);
        $bundle = Bundle::factory()->create(['branch_id' => $this->gedangan->id]);
        $booking = Booking::factory()->for($bundle)->create(['branch_id' => $this->gedangan->id]);
        $used->bookingItems()->create([
            'booking_id' => $booking->id,
            'item_name' => $used->name,
            'unit_price' => $used->price,
            'quantity' => 1,
            'subtotal' => $used->price,
        ]);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/fnb/items/'.$used->id)
            ->assertOk();

        $this->assertDatabaseHas('fnb_items', ['id' => $used->id, 'is_available' => 0]);
    }

    public function test_customer_is_rejected(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/fnb/categories')->assertStatus(403);
        $this->asAdmin($token)->getJson('/api/v1/admin/fnb/items')->assertStatus(403);
    }

    public function test_guest_is_rejected(): void
    {
        // Bearer header dari tes lain ikut terbawa, jadi guest diuji di tes sendiri.
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/fnb/categories')->assertStatus(401);
    }
}
