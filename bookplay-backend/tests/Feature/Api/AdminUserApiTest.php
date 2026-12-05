<?php

namespace Tests\Feature\Api;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Bundle;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pengguna dari aplikasi mobile (G5).
 *
 * Kontrak: docs/api-admin.md bagian 13. Admin cabang hanya boleh menyentuh akun
 * pelanggan; mengubah peran/status diri sendiri ditolak `422` (sama dengan web).
 */
class AdminUserApiTest extends TestCase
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
            'email' => 'admin.users@example.test',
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

    public function test_list_includes_bookings_count_and_searchable_by_name(): void
    {
        $customer = User::factory()->create([
            'name' => 'Budi Santoso', 'role' => 'user', 'status' => 'active',
            'branch_id' => $this->gedangan->id, 'email' => 'budi@example.test',
        ]);
        $other = User::factory()->create([
            'name' => 'Siti Aminah', 'role' => 'user', 'status' => 'active',
            'branch_id' => $this->gedangan->id, 'email' => 'siti@example.test',
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)->getJson('/api/v1/admin/users?q=Budi')->assertOk();

        $names = collect($response->json('data'))->pluck('name');
        $this->assertTrue($names->contains('Budi Santoso'));
        $this->assertFalse($names->contains('Siti Aminah'));
        $this->assertArrayHasKey('bookings_count', $response->json('data.0'));

        // Parameter `search` (dipakai web) juga diterima agar kontraknya sama.
        $emails = collect($this->asAdmin($token)->getJson('/api/v1/admin/users?search=siti@example.test')->assertOk()->json('data'))->pluck('email');
        $this->assertTrue($emails->contains('siti@example.test'));
        $this->assertFalse($emails->contains('budi@example.test'));
    }

    public function test_branch_admin_list_excludes_staff_accounts(): void
    {
        $admin = $this->admin();
        User::factory()->create([
            'name' => 'Pelanggan Satu', 'role' => 'user', 'status' => 'active',
            'email' => 'pelanggan.satu@example.test',
        ]);

        $response = $this->asAdmin($this->token($admin, $this->gedangan->id))
            ->getJson('/api/v1/admin/users')
            ->assertOk();

        $roles = collect($response->json('data'))->pluck('role')->unique()->values()->all();

        // Sama seperti halaman web Pengguna: admin cabang hanya melihat pelanggan.
        $this->assertSame(['user'], $roles);
        $this->assertFalse(collect($response->json('data'))->pluck('email')->contains('admin.users@example.test'));
    }

    public function test_super_admin_list_still_includes_staff_accounts(): void
    {
        $this->admin();
        $super = User::factory()->create([
            'email' => 'super.users@example.test', 'role' => 'super_admin', 'status' => 'active',
        ]);

        $emails = collect(
            $this->asAdmin($this->token($super))->getJson('/api/v1/admin/users')->assertOk()->json('data')
        )->pluck('email');

        $this->assertTrue($emails->contains('admin.users@example.test'));
        $this->assertTrue($emails->contains('super.users@example.test'));
    }

    public function test_detail_loads_bookings_scoped_to_admin_branch(): void
    {
        $customer = User::factory()->create([
            'role' => 'user', 'status' => 'active', 'branch_id' => $this->gedangan->id,
            'email' => 'detail@example.test',
        ]);
        $room = Room::factory()->create(['branch_id' => $this->gedangan->id]);
        $bundle = Bundle::factory()->create(['branch_id' => $this->gedangan->id]);
        Booking::factory()->for($customer)->for($room)->for($bundle)->create([
            'branch_id' => $this->gedangan->id,
        ]);
        $otherBundle = Bundle::factory()->create(['branch_id' => $this->sedati->id]);
        Booking::factory()->for($customer)->for($otherBundle)->create([
            'branch_id' => $this->sedati->id,
        ]);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->getJson('/api/v1/admin/users/'.$customer->id)
            ->assertOk()
            ->assertJsonPath('data.name', $customer->name);

        // Admin cabang hanya melihat riwayat booking cabangnya sendiri.
        $this->assertCount(1, $response->json('data.bookings'));
        $this->assertSame($this->gedangan->id, $response->json('data.bookings.0.branch_id'));
    }

    public function test_admin_can_change_role_and_status_of_customer(): void
    {
        $customer = User::factory()->create([
            'role' => 'user', 'status' => 'active', 'branch_id' => $this->gedangan->id,
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        // Status diubah dulu: setelah peran naik jadi `admin`, admin cabang tidak
        // lagi boleh menyentuh akun itu (aturan web `UserPolicy@canReach`).
        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/users/'.$customer->id.'/status', ['status' => 'inactive'])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive')
            ->assertJsonPath('message', 'User status updated.');

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/users/'.$customer->id.'/role', ['role' => 'admin'])
            ->assertOk()
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('message', 'User role updated.');

        $this->assertDatabaseHas('users', ['id' => $customer->id, 'role' => 'admin', 'status' => 'inactive']);
    }

    public function test_self_role_or_status_change_is_rejected(): void
    {
        $admin = $this->admin();
        $token = $this->token($admin, $this->gedangan->id);

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/users/'.$admin->id.'/role', ['role' => 'user'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'You cannot change your own role.');

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/users/'.$admin->id.'/status', ['status' => 'inactive'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'You cannot deactivate yourself.');

        $this->asAdmin($token)->deleteJson('/api/v1/admin/users/'.$admin->id)->assertStatus(422);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin', 'status' => 'active']);
    }

    public function test_role_and_status_validation(): void
    {
        $customer = User::factory()->create([
            'role' => 'user', 'status' => 'active', 'branch_id' => $this->gedangan->id,
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/users/'.$customer->id.'/role', ['role' => 'super_admin'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role']);

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/users/'.$customer->id.'/status', ['status' => 'deleted'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_delete_removes_user_and_their_bookings(): void
    {
        $customer = User::factory()->create([
            'role' => 'user', 'status' => 'active', 'branch_id' => $this->gedangan->id,
        ]);
        $room = Room::factory()->create(['branch_id' => $this->gedangan->id]);
        $booking = Booking::factory()->for($customer)->for($room)->create([
            'branch_id' => $this->gedangan->id,
        ]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/users/'.$customer->id)
            ->assertOk()
            ->assertJsonPath('message', 'User deleted.');

        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
    }

    public function test_branch_admin_cannot_touch_other_staff(): void
    {
        $staff = $this->admin(['email' => 'staff.sedati@example.test', 'branch_id' => $this->sedati->id]);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)->getJson('/api/v1/admin/users/'.$staff->id)->assertStatus(403);
        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/users/'.$staff->id.'/role', ['role' => 'admin'])
            ->assertStatus(403);
        $this->asAdmin($token)->deleteJson('/api/v1/admin/users/'.$staff->id)->assertStatus(403);
    }

    public function test_super_admin_in_all_branches_can_view_users(): void
    {
        $super = User::factory()->create([
            'role' => 'super_admin', 'status' => 'active', 'branch_id' => null,
            'email' => 'super.users@example.test',
        ]);
        $customer = User::factory()->create([
            'role' => 'user', 'status' => 'active', 'branch_id' => $this->sedati->id,
        ]);
        $token = $this->token($super, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/users/'.$customer->id)->assertOk();
    }

    public function test_customer_is_rejected(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/users')->assertStatus(403);
        $this->asAdmin($token)->getJson('/api/v1/admin/users/'.$customer->id)->assertStatus(403);
    }

    public function test_guest_is_rejected(): void
    {
        // Bearer header dari tes lain ikut terbawa, jadi guest diuji di tes sendiri.
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/users')->assertStatus(401);
    }
}
