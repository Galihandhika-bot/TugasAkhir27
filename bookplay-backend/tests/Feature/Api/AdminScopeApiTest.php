<?php

namespace Tests\Feature\Api;

use App\Models\Bundle;
use App\Models\Branch;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Otorisasi & scope cabang pada endpoint admin mobile.
 *
 * Aturan: docs/api-admin.md bagian 0.5 dan 16 — admin cabang hanya cabangnya,
 * super admin boleh memilih cabang, penolakan Policy = 403, penolakan aturan
 * bisnis = 422.
 */
class AdminScopeApiTest extends TestCase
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
            'email' => 'admin.scope@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan->id,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    private function superAdmin(): User
    {
        return $this->admin([
            'email' => 'super.scope@example.test',
            'role' => 'super_admin',
            'branch_id' => null,
        ]);
    }

    private function asAdmin(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function roomIn(Branch $branch, string $name): Room
    {
        return Room::factory()->create([
            'name' => $name,
            'branch_id' => $branch->id,
            'status' => 'Available',
        ]);
    }

    public function test_room_list_only_contains_own_branch(): void
    {
        $this->roomIn($this->gedangan, 'Gedangan A');
        $this->roomIn($this->sedati, 'Sedati A');

        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->getJson('/api/v1/admin/rooms')
            ->assertOk();

        $names = collect($response->json('data.data'))->pluck('name');

        $this->assertTrue($names->contains('Gedangan A'));
        $this->assertFalse($names->contains('Sedati A'));
    }

    public function test_admin_cannot_update_room_from_other_branch(): void
    {
        $room = $this->roomIn($this->sedati, 'Sedati B');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/rooms/'.$room->id, ['price_per_hour' => 1])
            ->assertStatus(403);

        $this->assertNotSame(1, $room->fresh()->price_per_hour);
    }

    public function test_admin_cannot_delete_room_from_other_branch(): void
    {
        $room = $this->roomIn($this->sedati, 'Sedati C');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/rooms/'.$room->id)
            ->assertStatus(403);

        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
    }

    public function test_bundle_with_booking_history_cannot_be_deleted(): void
    {
        $customer = User::factory()->create([
            'role' => 'user', 'status' => 'active', 'branch_id' => $this->gedangan->id,
        ]);
        $bundle = Bundle::factory()->create(['branch_id' => $this->gedangan->id]);
        $room = $this->roomIn($this->gedangan, 'Gedangan D');

        \App\Models\Booking::factory()->for($customer)->for($room)->create([
            'branch_id' => $this->gedangan->id,
            'bundle_id' => $bundle->id,
        ]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/bundles/'.$bundle->id)
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Paritas web: bundle beriwayat dinonaktifkan, bukan dihapus / 403.
        $this->assertDatabaseHas('bundles', ['id' => $bundle->id, 'is_active' => 0]);
    }

    public function test_super_admin_in_all_branches_mode_cannot_create_room(): void
    {
        $token = $this->token($this->superAdmin(), null);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/rooms', [
                'name' => 'Room Baru',
                'room_category_id' => RoomCategory::factory()->create()->id,
                'price_per_hour' => 50_000,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Pilih salah satu cabang di menu atas.');
    }

    public function test_super_admin_can_create_room_after_choosing_branch(): void
    {
        $category = RoomCategory::factory()->create();
        $token = $this->token($this->superAdmin(), null);

        $response = $this->asAdmin($token)
            ->postJson('/api/v1/admin/rooms', [
                'name' => 'Room Sedati Baru',
                'room_category_id' => $category->id,
                'price_per_hour' => 60_000,
                'branch_id' => $this->sedati->id,
            ])
            ->assertStatus(201);

        $this->assertSame($this->sedati->id, (int) $response->json('data.branch_id'));
    }

    public function test_fnb_item_list_is_scoped_to_own_branch(): void
    {
        $category = FnbCategory::factory()->create();

        FnbItem::factory()->create([
            'fnb_category_id' => $category->id, 'name' => 'Kopi Gedangan', 'branch_id' => $this->gedangan->id,
        ]);
        FnbItem::factory()->create([
            'fnb_category_id' => $category->id, 'name' => 'Kopi Sedati', 'branch_id' => $this->sedati->id,
        ]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $names = collect($this->asAdmin($token)->getJson('/api/v1/admin/fnb/items')->json('data'))
            ->pluck('name');

        $this->assertTrue($names->contains('Kopi Gedangan'));
        $this->assertFalse($names->contains('Kopi Sedati'));
    }

    public function test_admin_cannot_update_operating_hours_from_other_branch(): void
    {
        $hour = OperatingHour::factory()->create([
            'branch_id' => $this->sedati->id,
            'day_of_week' => 3,
            'is_open' => true,
            'open_time' => '10:00',
            'close_time' => '20:00',
        ]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/operating-hours/'.$hour->id, [
                'open_time' => '08:00',
                'close_time' => '22:00',
            ])
            ->assertStatus(403);

        $this->assertSame('10:00', substr((string) $hour->fresh()->open_time, 0, 5));
    }

    public function test_customer_token_is_rejected_on_catalog_endpoints(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/rooms')->assertStatus(403);
        $this->asAdmin($token)->getJson('/api/v1/admin/bundles')->assertStatus(403);
        $this->asAdmin($token)->getJson('/api/v1/admin/users')->assertStatus(403);
    }

    public function test_guest_is_rejected_on_catalog_endpoints(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/rooms')->assertStatus(401);
        $this->getJson('/api/v1/admin/operating-hours')->assertStatus(401);
    }
}
