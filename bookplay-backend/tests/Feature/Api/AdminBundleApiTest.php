<?php

namespace Tests\Feature\Api;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Bundle;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Bundling dari aplikasi mobile (G4).
 *
 * Kontrak: docs/api-admin.md bagian 10. Tipe room diturunkan dari kategori room
 * dan daftar item F&B disinkronkan lewat `App\Services\BundleActions` — aturan
 * yang sama dengan web.
 */
class AdminBundleApiTest extends TestCase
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
            'email' => 'admin.bundle@example.test',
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

    private function fnbItem(string $name, int $price = 5_000): FnbItem
    {
        return FnbItem::factory()
            ->for(FnbCategory::factory(), 'category')
            ->create(['branch_id' => $this->gedangan->id, 'name' => $name, 'price' => $price]);
    }

    public function test_list_is_scoped_to_branch_and_includes_category_and_items(): void
    {
        $category = RoomCategory::factory()->create(['name' => 'Deluxe']);
        $bundle = Bundle::factory()->for($category, 'category')->create([
            'branch_id' => $this->gedangan->id, 'name' => 'Paket Deluxe', 'room_type' => 'Deluxe',
        ]);
        $bundle->fnbItems()->attach($this->fnbItem('Es Teh')->id, ['quantity' => 2]);

        Bundle::factory()->for($category, 'category')->create([
            'branch_id' => $this->sedati->id, 'name' => 'Paket Sedati',
        ]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)->getJson('/api/v1/admin/bundles')->assertOk();

        $names = collect($response->json('data'))->pluck('name');
        $this->assertTrue($names->contains('Paket Deluxe'));
        $this->assertFalse($names->contains('Paket Sedati'));

        $response->assertJsonPath('data.0.category.name', 'Deluxe')
            ->assertJsonPath('data.0.fnb_items.0.name', 'Es Teh')
            ->assertJsonPath('data.0.bookings_count', 0);
    }

    public function test_detail_returns_category_and_items(): void
    {
        $category = RoomCategory::factory()->create(['name' => 'VVIP']);
        $bundle = Bundle::factory()->for($category, 'category')->create([
            'branch_id' => $this->gedangan->id, 'name' => 'Paket VVIP',
        ]);
        $item = $this->fnbItem('Kopi Susu');
        $bundle->fnbItems()->attach($item->id, ['quantity' => 3]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/bundles/'.$bundle->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Paket VVIP')
            ->assertJsonPath('data.category.name', 'VVIP')
            ->assertJsonPath('data.fnb_items.0.name', 'Kopi Susu')
            ->assertJsonPath('data.fnb_items.0.pivot.quantity', 3);
    }

    public function test_create_derives_room_type_and_syncs_fnb_items(): void
    {
        $category = RoomCategory::factory()->create(['name' => 'VIP']);
        $first = $this->fnbItem('Es Jeruk');
        $second = $this->fnbItem('Roti Bakar');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->postJson('/api/v1/admin/bundles', [
                'name' => 'Paket Main VIP',
                'included_description' => '2 jam VIP + 2 minuman + 1 snack',
                'price' => 120_000,
                'room_category_id' => $category->id,
                'duration_hours' => 2,
                'is_active' => true,
                'fnb_items' => [
                    ['fnb_item_id' => $first->id, 'quantity' => 2],
                    ['fnb_item_id' => $second->id, 'quantity' => 1],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'Paket Main VIP')
            ->assertJsonPath('data.room_type', 'VIP')
            ->assertJsonPath('data.branch_id', $this->gedangan->id);

        $this->assertCount(2, $response->json('data.fnb_items'));
        $this->assertDatabaseHas('bundle_fnb_items', [
            'bundle_id' => $response->json('data.id'), 'fnb_item_id' => $first->id, 'quantity' => 2,
        ]);
    }

    public function test_create_requires_room_type_or_category(): void
    {
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/bundles', [
                'name' => 'Paket Tanpa Tipe',
                'included_description' => 'Tanpa room',
                'price' => 50_000,
                'duration_hours' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['room_type']);
    }

    public function test_update_changes_fields_and_resyncs_items(): void
    {
        $category = RoomCategory::factory()->create(['name' => 'Regular']);
        $bundle = Bundle::factory()->for($category, 'category')->create([
            'branch_id' => $this->gedangan->id, 'name' => 'Paket Reguler', 'price' => 60_000, 'duration_hours' => 1,
        ]);
        $keep = $this->fnbItem('Air Mineral');
        $drop = $this->fnbItem('Keripik');
        $bundle->fnbItems()->attach($keep->id, ['quantity' => 1]);
        $bundle->fnbItems()->attach($drop->id, ['quantity' => 2]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/bundles/'.$bundle->id, [
                'name' => 'Paket Reguler 2 Jam',
                'price' => 90_000,
                'duration_hours' => 2,
                'fnb_items' => [['fnb_item_id' => $keep->id, 'quantity' => 3]],
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Paket Reguler 2 Jam')
            ->assertJsonPath('data.duration_hours', 2);

        $this->assertDatabaseHas('bundle_fnb_items', ['bundle_id' => $bundle->id, 'fnb_item_id' => $keep->id, 'quantity' => 3]);
        $this->assertDatabaseMissing('bundle_fnb_items', ['bundle_id' => $bundle->id, 'fnb_item_id' => $drop->id]);
    }

    public function test_update_can_change_category_and_room_type_follows(): void
    {
        $regular = RoomCategory::factory()->create(['name' => 'Regular']);
        $vip = RoomCategory::factory()->create(['name' => 'VIP']);
        $bundle = Bundle::factory()->for($regular, 'category')->create([
            'branch_id' => $this->gedangan->id, 'room_type' => 'Regular',
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/bundles/'.$bundle->id, ['room_category_id' => $vip->id])
            ->assertOk()
            ->assertJsonPath('data.room_type', 'VIP');

        $this->assertSame('VIP', $bundle->fresh()->room_type);
    }

    public function test_bundle_of_another_branch_is_forbidden(): void
    {
        $category = RoomCategory::factory()->create(['name' => 'Regular']);
        $other = Bundle::factory()->for($category, 'category')->create(['branch_id' => $this->sedati->id]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)->getJson('/api/v1/admin/bundles/'.$other->id)->assertStatus(403);
        $this->asAdmin($token)->putJson('/api/v1/admin/bundles/'.$other->id, ['name' => 'X'])->assertStatus(403);
        $this->asAdmin($token)->deleteJson('/api/v1/admin/bundles/'.$other->id)->assertStatus(403);
    }

    public function test_delete_removes_bundle_without_history_and_deactivates_with_history(): void
    {
        $category = RoomCategory::factory()->create(['name' => 'Regular']);
        $fresh = Bundle::factory()->for($category, 'category')->create([
            'branch_id' => $this->gedangan->id, 'name' => 'Paket Baru',
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/bundles/'.$fresh->id)
            ->assertOk()
            ->assertJsonPath('message', 'Bundle deleted.');

        $this->assertDatabaseMissing('bundles', ['id' => $fresh->id]);

        $used = Bundle::factory()->for($category, 'category')->create([
            'branch_id' => $this->gedangan->id, 'name' => 'Paket Terpakai', 'is_active' => true,
        ]);
        Booking::factory()->for($used)->create(['branch_id' => $this->gedangan->id]);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/bundles/'.$used->id)
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('bundles', ['id' => $used->id, 'is_active' => 0]);
    }

    public function test_super_admin_in_all_branches_mode_cannot_create_bundle(): void
    {
        $category = RoomCategory::factory()->create(['name' => 'Regular']);
        $token = $this->token($this->admin([
            'email' => 'super.bundle@example.test', 'role' => 'super_admin', 'branch_id' => null,
        ]), null);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/bundles', [
                'name' => 'Paket Tanpa Cabang',
                'included_description' => 'X',
                'price' => 10_000,
                'room_category_id' => $category->id,
                'duration_hours' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pilih salah satu cabang di menu atas.');
    }

    public function test_customer_is_rejected(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/bundles')->assertStatus(403);
        $this->asAdmin($token)->postJson('/api/v1/admin/bundles', ['name' => 'X'])->assertStatus(403);
    }

    public function test_guest_is_rejected(): void
    {
        // Bearer header dari tes lain ikut terbawa, jadi guest diuji di tes sendiri.
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/bundles')->assertStatus(401);
    }
}
