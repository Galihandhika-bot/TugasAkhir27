<?php

namespace Tests\Feature\Api;

use App\Models\Branch;
use App\Models\Closure;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Tanggal tutup (B4) dari aplikasi mobile — paritas halaman web `admin/closures`.
 *
 * Kontrak: docs/api-admin.md bagian 20.
 */
class AdminClosureApiTest extends TestCase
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

    private function token(User $user, ?int $branchId): string
    {
        $token = $user->createToken('admin-mobile', ['admin'], now()->addDays(30));

        DB::table('personal_access_tokens')
            ->where('id', $token->accessToken->id)
            ->update(['branch_id' => $branchId]);

        return $token->plainTextToken;
    }

    /** @param array<string, mixed> $attributes */
    private function superAdmin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'super.closure@example.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'status' => 'active',
            'branch_id' => null,
        ], $attributes));
    }

    /** @param array<string, mixed> $attributes */
    private function branchAdmin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'closure.admin@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan->id,
        ], $attributes));
    }

    private function asUser(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function room(Branch $branch, string $name): Room
    {
        return Room::factory()->create([
            'branch_id' => $branch->id,
            'name' => $name,
        ]);
    }

    public function test_list_only_contains_active_branch_closures(): void
    {
        $admin = $this->branchAdmin();

        Closure::query()->create([
            'branch_id' => $this->gedangan->id,
            'room_id' => null,
            'date' => '2026-12-24',
            'reason' => 'Libur Natal',
        ]);
        Closure::query()->create([
            'branch_id' => $this->sedati->id,
            'room_id' => null,
            'date' => '2026-12-25',
            'reason' => 'Cabang lain',
        ]);

        $this->asUser($this->token($admin, $this->gedangan->id))
            ->getJson('/api/v1/admin/closures')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.date', '2026-12-24')
            ->assertJsonPath('data.0.reason', 'Libur Natal')
            ->assertJsonPath('data.0.branch_id', $this->gedangan->id);
    }

    public function test_month_filter_limits_the_list(): void
    {
        $admin = $this->branchAdmin();

        Closure::query()->create([
            'branch_id' => $this->gedangan->id,
            'room_id' => null,
            'date' => '2026-12-24',
            'reason' => 'Natal',
        ]);
        Closure::query()->create([
            'branch_id' => $this->gedangan->id,
            'room_id' => null,
            'date' => '2027-01-01',
            'reason' => 'Tahun baru',
        ]);

        $this->asUser($this->token($admin, $this->gedangan->id))
            ->getJson('/api/v1/admin/closures?month=2027-01')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.date', '2027-01-01');
    }

    public function test_branch_admin_creates_closure_for_whole_branch(): void
    {
        $admin = $this->branchAdmin();

        $this->asUser($this->token($admin, $this->gedangan->id))
            ->postJson('/api/v1/admin/closures', [
                'date' => '2026-12-31',
                'reason' => 'Malam tahun baru',
            ])
            ->assertCreated()
            ->assertJsonPath('data.date', '2026-12-31')
            ->assertJsonPath('data.reason', 'Malam tahun baru')
            ->assertJsonPath('data.room_id', null)
            ->assertJsonPath('message', 'Tanggal tutup ditambahkan.');

        $this->assertDatabaseHas('closures', [
            'branch_id' => $this->gedangan->id,
            'room_id' => null,
            'date' => '2026-12-31 00:00:00',
            'reason' => 'Malam tahun baru',
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'closure.create']);
    }

    public function test_closure_can_target_one_room(): void
    {
        $admin = $this->branchAdmin();
        $room = $this->room($this->gedangan, 'REGULAR');

        $this->asUser($this->token($admin, $this->gedangan->id))
            ->postJson('/api/v1/admin/closures', [
                'date' => '2026-12-20',
                'room_id' => $room->id,
                'reason' => 'Servis AC',
            ])
            ->assertCreated()
            ->assertJsonPath('data.room_id', $room->id)
            ->assertJsonPath('data.room_name', 'REGULAR');
    }

    public function test_duplicate_date_is_rejected(): void
    {
        $admin = $this->branchAdmin();
        Closure::query()->create([
            'branch_id' => $this->gedangan->id,
            'room_id' => null,
            'date' => '2026-12-24',
            'reason' => 'Natal',
        ]);

        $this->asUser($this->token($admin, $this->gedangan->id))
            ->postJson('/api/v1/admin/closures', ['date' => '2026-12-24'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }

    public function test_room_from_another_branch_is_rejected(): void
    {
        $admin = $this->branchAdmin();
        $otherRoom = $this->room($this->sedati, 'VIP SEDATI');

        $this->asUser($this->token($admin, $this->gedangan->id))
            ->postJson('/api/v1/admin/closures', [
                'date' => '2026-12-22',
                'room_id' => $otherRoom->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['room_id']);
    }

    public function test_invalid_date_format_is_rejected(): void
    {
        $admin = $this->branchAdmin();

        $this->asUser($this->token($admin, $this->gedangan->id))
            ->postJson('/api/v1/admin/closures', ['date' => '24-12-2026'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }

    public function test_all_branches_mode_cannot_create_closure(): void
    {
        $super = $this->superAdmin();

        $this->asUser($this->token($super, null))
            ->postJson('/api/v1/admin/closures', ['date' => '2026-12-24'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pilih salah satu cabang di menu atas.');
    }

    public function test_admin_deletes_own_branch_closure(): void
    {
        $admin = $this->branchAdmin();
        $closure = Closure::query()->create([
            'branch_id' => $this->gedangan->id,
            'room_id' => null,
            'date' => '2026-12-24',
            'reason' => 'Natal',
        ]);

        $this->asUser($this->token($admin, $this->gedangan->id))
            ->deleteJson("/api/v1/admin/closures/{$closure->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Tanggal tutup dihapus.');

        $this->assertDatabaseMissing('closures', ['id' => $closure->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'closure.delete']);
    }

    public function test_admin_cannot_delete_other_branch_closure(): void
    {
        $admin = $this->branchAdmin();
        $closure = Closure::query()->create([
            'branch_id' => $this->sedati->id,
            'room_id' => null,
            'date' => '2026-12-25',
            'reason' => 'Cabang lain',
        ]);

        $this->asUser($this->token($admin, $this->gedangan->id))
            ->deleteJson("/api/v1/admin/closures/{$closure->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('closures', ['id' => $closure->id]);
    }

    public function test_customer_cannot_access_closures(): void
    {
        $customer = User::factory()->create([
            'email' => 'pelanggan.closure@example.test',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->asUser($this->token($customer, null))
            ->getJson('/api/v1/admin/closures')
            ->assertForbidden();

        $this->asUser($this->token($customer, null))
            ->postJson('/api/v1/admin/closures', ['date' => '2026-12-24'])
            ->assertForbidden();
    }
}
