<?php

namespace Tests\Feature\Api;

use App\Models\Branch;
use App\Models\Bundle;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\RoomFacility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Kategori ruangan + fasilitas dari aplikasi mobile (G4).
 *
 * Kontrak: docs/api-admin.md bagian 8.
 */
class AdminRoomCategoryApiTest extends TestCase
{
    use RefreshDatabase;

    private Branch $gedangan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gedangan = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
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
            'email' => 'admin.category@example.test',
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

    public function test_list_categories_returns_counts_for_rooms_bundles_and_facilities(): void
    {
        $category = RoomCategory::factory()->create(['name' => 'Alpha Room']);
        RoomCategory::factory()->create(['name' => 'Beta Room']);
        Room::factory()->create(['branch_id' => $this->gedangan->id, 'room_category_id' => $category->id]);
        Bundle::factory()->create(['room_category_id' => $category->id]);
        RoomFacility::create([
            'room_category_id' => $category->id, 'name' => 'AC', 'is_active' => true, 'sort_order' => 0,
        ]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)->getJson('/api/v1/admin/room-categories')->assertOk();

        $response->assertJsonPath('data.0.name', 'Alpha Room')
            ->assertJsonPath('data.0.rooms_count', 1)
            ->assertJsonPath('data.0.bundles_count', 1)
            ->assertJsonPath('data.0.facilities_count', 1)
            ->assertJsonPath('data.1.name', 'Beta Room')
            ->assertJsonPath('data.1.rooms_count', 0);
    }

    public function test_admin_can_create_and_update_category(): void
    {
        $token = $this->token($this->admin(), $this->gedangan->id);

        $created = $this->asAdmin($token)
            ->postJson('/api/v1/admin/room-categories', [
                'name' => 'VVIP Baru',
                'price_per_hour' => 120_000,
                'tv_size_inch' => 65,
                'playstation_count' => 2,
                'controller_count' => 4,
                'seat_type' => 'Sofa',
                'privacy_type' => 'private',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'VVIP Baru')
            ->assertJsonPath('data.price_per_hour', 120_000)
            ->assertJsonPath('data.privacy_type', 'private');

        $id = $created->json('data.id');

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/room-categories/'.$id, ['price_per_hour' => 150_000, 'is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.price_per_hour', 150_000)
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('room_categories', ['id' => $id, 'price_per_hour' => 150_000]);
    }

    public function test_category_name_must_be_unique(): void
    {
        RoomCategory::factory()->create(['name' => 'Duplikat']);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/room-categories', ['name' => 'Duplikat'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_delete_category_deactivates_instead_of_removing_it(): void
    {
        $category = RoomCategory::factory()->create(['name' => 'Mau Dihapus']);
        Room::factory()->create(['branch_id' => $this->gedangan->id, 'room_category_id' => $category->id]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/room-categories/'.$category->id)
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('message', 'Room category Mau Dihapus deactivated. 1 room(s) and 0 bundle(s) keep their category.');

        $this->assertDatabaseHas('room_categories', ['id' => $category->id, 'is_active' => false]);
    }

    public function test_facilities_are_listed_in_sort_order_and_new_facility_goes_last(): void
    {
        $category = RoomCategory::factory()->create();
        RoomFacility::create(['room_category_id' => $category->id, 'name' => 'AC', 'sort_order' => 0, 'is_active' => true]);
        RoomFacility::create(['room_category_id' => $category->id, 'name' => 'Sofa', 'sort_order' => 1, 'is_active' => true]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/room-categories/'.$category->id.'/facilities')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'AC')
            ->assertJsonPath('data.1.name', 'Sofa');

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/room-categories/'.$category->id.'/facilities', ['name' => 'Proyektor'])
            ->assertStatus(201)
            ->assertJsonPath('data.sort_order', 2);
    }

    public function test_update_and_reorder_facilities(): void
    {
        $category = RoomCategory::factory()->create();
        $first = RoomFacility::create(['room_category_id' => $category->id, 'name' => 'AC', 'sort_order' => 0, 'is_active' => true]);
        $second = RoomFacility::create(['room_category_id' => $category->id, 'name' => 'Sofa', 'sort_order' => 1, 'is_active' => true]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/room-categories/'.$category->id.'/facilities/'.$second->id, [
                'name' => 'Sofa Kulit', 'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Sofa Kulit')
            ->assertJsonPath('data.is_active', false);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/room-categories/'.$category->id.'/facilities/reorder', [
                'order' => [$second->id, $first->id],
            ])
            ->assertOk();

        $this->assertSame(0, (int) $second->fresh()->sort_order);
        $this->assertSame(1, (int) $first->fresh()->sort_order);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/room-categories/'.$category->id.'/facilities/reorder', ['order' => []])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['order']);
    }

    public function test_delete_facility(): void
    {
        $category = RoomCategory::factory()->create();
        $facility = RoomFacility::create(['room_category_id' => $category->id, 'name' => 'AC', 'sort_order' => 0, 'is_active' => true]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/room-categories/'.$category->id.'/facilities/'.$facility->id)
            ->assertOk()
            ->assertJsonPath('message', 'Facility deleted.');

        $this->assertDatabaseMissing('room_facilities', ['id' => $facility->id]);
    }

    public function test_facility_of_another_category_is_not_found(): void
    {
        $category = RoomCategory::factory()->create();
        $other = RoomCategory::factory()->create();
        $facility = RoomFacility::create(['room_category_id' => $other->id, 'name' => 'AC', 'sort_order' => 0, 'is_active' => true]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/room-categories/'.$category->id.'/facilities/'.$facility->id, ['name' => 'X'])
            ->assertStatus(404);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/room-categories/'.$category->id.'/facilities/'.$facility->id)
            ->assertStatus(404);
    }

    public function test_customer_is_rejected_on_category_endpoints(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/room-categories')->assertStatus(403);
        $this->asAdmin($token)->postJson('/api/v1/admin/room-categories', ['name' => 'X'])->assertStatus(403);
    }

    public function test_guest_is_rejected_on_category_endpoints(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/room-categories')->assertStatus(401);
        $this->postJson('/api/v1/admin/room-categories', ['name' => 'X'])->assertStatus(401);
    }
}
