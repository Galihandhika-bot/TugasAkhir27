<?php

namespace Tests\Feature\Api;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * CRUD ruangan dari aplikasi mobile (G4).
 *
 * Kontrak: docs/api-admin.md bagian 7. Foto diuji terpisah di
 * `AdminRoomPhotoApiTest`.
 */
class AdminRoomApiTest extends TestCase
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
            'email' => 'admin.room@example.test',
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
            'email' => 'super.room@example.test',
            'role' => 'super_admin',
            'branch_id' => null,
        ]);
    }

    private function asAdmin(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_list_and_detail_are_scoped_to_own_branch(): void
    {
        $category = RoomCategory::factory()->create();
        $own = Room::factory()->create([
            'name' => 'Room Gedangan', 'branch_id' => $this->gedangan->id, 'room_category_id' => $category->id,
        ]);
        Room::factory()->create(['name' => 'Room Sedati', 'branch_id' => $this->sedati->id]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $names = collect($this->asAdmin($token)->getJson('/api/v1/admin/rooms')->assertOk()->json('data.data'))
            ->pluck('name');

        $this->assertTrue($names->contains('Room Gedangan'));
        $this->assertFalse($names->contains('Room Sedati'));

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/rooms/'.$own->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Room Gedangan')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonStructure(['data' => [
                'id', 'name', 'type', 'room_category_id', 'price_per_hour', 'quantity',
                'status', 'is_closed', 'photos', 'cover_url', 'category',
            ]]);

        $other = Room::query()->where('name', 'Room Sedati')->firstOrFail();
        $this->asAdmin($token)->getJson('/api/v1/admin/rooms/'.$other->id)->assertStatus(403);
    }

    public function test_list_supports_search_and_status_filters(): void
    {
        Room::factory()->create([
            'name' => 'REGULAR A', 'type' => 'regular', 'status' => 'available',
            'branch_id' => $this->gedangan->id,
        ]);
        Room::factory()->create([
            'name' => 'VVIP Servis', 'type' => 'vvip', 'status' => 'maintenance',
            'branch_id' => $this->gedangan->id,
        ]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        // Cari berdasarkan nama/tipe (paritas kolom "Cari room" di web).
        $found = collect(
            $this->asAdmin($token)->getJson('/api/v1/admin/rooms?q=vvip')->assertOk()->json('data.data')
        )->pluck('name');
        $this->assertSame(['VVIP Servis'], $found->all());

        // Filter status (paritas dropdown Status di web).
        $available = collect(
            $this->asAdmin($token)->getJson('/api/v1/admin/rooms?status=available')->assertOk()->json('data.data')
        )->pluck('name');
        $this->assertTrue($available->contains('REGULAR A'));
        $this->assertFalse($available->contains('VVIP Servis'));

        // Status tidak dikenal ditolak agar tidak diam-diam mengembalikan semua.
        $this->asAdmin($token)
            ->getJson('/api/v1/admin/rooms?status=rusak')
            ->assertStatus(422);
    }

    public function test_admin_can_create_room_bound_to_own_branch(): void
    {
        $category = RoomCategory::factory()->create(['name' => 'VIP X']);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->postJson('/api/v1/admin/rooms', [
                'name' => 'VIP Baru',
                'room_category_id' => $category->id,
                'price_per_hour' => 75_000,
                'quantity' => 2,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.branch_id', $this->gedangan->id)
            ->assertJsonPath('data.type', 'VIP X');

        $this->assertSame('VIP Baru', $response->json('data.name'));
    }

    public function test_create_requires_name_and_category_or_type(): void
    {
        $token = $this->token($this->admin(), $this->gedangan->id);

        // Tanpa kategori, `type` wajib diisi (aturan StoreRoomRequest yang sama dengan web).
        $this->asAdmin($token)
            ->postJson('/api/v1/admin/rooms', ['name' => '', 'price_per_hour' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'type']);
    }

    public function test_super_admin_in_all_branches_mode_cannot_create_room(): void
    {
        $token = $this->token($this->superAdmin(), null);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/rooms', [
                'name' => 'Room Tanpa Cabang',
                'room_category_id' => RoomCategory::factory()->create()->id,
                'price_per_hour' => 50_000,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pilih salah satu cabang di menu atas.');
    }

    public function test_admin_can_update_own_room_only(): void
    {
        $own = Room::factory()->create(['branch_id' => $this->gedangan->id, 'price_per_hour' => 30_000]);
        $other = Room::factory()->create(['branch_id' => $this->sedati->id, 'price_per_hour' => 30_000]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/rooms/'.$own->id, ['price_per_hour' => 45_000, 'status' => 'Maintenance'])
            ->assertOk()
            ->assertJsonPath('data.price_per_hour', 45_000)
            ->assertJsonPath('data.status', 'Maintenance');

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/rooms/'.$other->id, ['price_per_hour' => 45_000])
            ->assertStatus(403);

        $this->assertSame(30_000, (int) $other->fresh()->price_per_hour);
    }

    public function test_delete_without_history_removes_room_and_with_history_deactivates(): void
    {
        $empty = Room::factory()->create(['branch_id' => $this->gedangan->id]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/rooms/'.$empty->id)
            ->assertOk()
            ->assertJsonPath('message', 'Room deleted.');

        $this->assertDatabaseMissing('rooms', ['id' => $empty->id]);

        $used = Room::factory()->create(['branch_id' => $this->gedangan->id]);
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active', 'branch_id' => $this->gedangan->id]);
        Booking::factory()->for($customer)->for($used)->create(['branch_id' => $this->gedangan->id]);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/rooms/'.$used->id)
            ->assertOk()
            ->assertJsonPath('data.is_closed', true);

        $this->assertDatabaseHas('rooms', ['id' => $used->id, 'is_closed' => true]);
    }

    public function test_customer_is_rejected_on_room_admin_endpoints(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/rooms')->assertStatus(403);
    }

    public function test_guest_is_rejected_on_room_admin_endpoints(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/rooms')->assertStatus(401);
    }
}
