<?php

namespace Tests\Feature\Api;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Staf (akun admin) dari aplikasi mobile (G5) — super admin saja.
 *
 * Kontrak: docs/api-admin.md bagian 15.
 */
class AdminStaffApiTest extends TestCase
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
    private function superAdmin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'super.staff@example.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'status' => 'active',
            'branch_id' => null,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    /** @param array<string, mixed> $attributes */
    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'staf.admin@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan->id,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    private function asUser(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_staff_list_only_contains_admin_accounts(): void
    {
        $super = $this->superAdmin();
        $this->admin();
        User::factory()->create(['role' => 'user', 'status' => 'active']);

        $this->asUser($this->token($super, null))->getJson('/api/v1/admin/staff')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['email' => 'staf.admin@example.test', 'role' => 'admin'])
            ->assertJsonFragment(['email' => 'super.staff@example.test', 'role' => 'super_admin']);
    }

    public function test_super_admin_promotes_admin_to_super_admin(): void
    {
        $super = $this->superAdmin();
        $admin = $this->admin();

        $this->asUser($this->token($super, null))
            ->patchJson("/api/v1/admin/staff/{$admin->id}", ['role' => 'super_admin'])
            ->assertOk()
            ->assertJsonPath('data.role', 'super_admin')
            ->assertJsonPath('data.branch_id', null);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'super_admin', 'branch_id' => null]);
    }

    public function test_role_admin_requires_branch(): void
    {
        $super = $this->superAdmin();
        $admin = $this->admin();

        $this->asUser($this->token($super, null))
            ->patchJson("/api/v1/admin/staff/{$admin->id}", ['role' => 'admin'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['branch_id']);
    }

    public function test_admin_can_be_moved_to_another_branch(): void
    {
        $super = $this->superAdmin();
        $admin = $this->admin();

        $this->asUser($this->token($super, null))
            ->patchJson("/api/v1/admin/staff/{$admin->id}", [
                'role' => 'admin',
                'branch_id' => $this->sedati->id,
            ])->assertOk();

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'branch_id' => $this->sedati->id]);
    }

    public function test_cannot_change_own_role(): void
    {
        $super = $this->superAdmin();
        $plainAdmin = $this->admin(['email' => 'lain@example.test']);

        // Super admin mengubah peran akun sendiri.
        $this->asUser($this->token($super, null))
            ->patchJson("/api/v1/admin/staff/{$super->id}", ['role' => 'admin', 'branch_id' => $this->gedangan->id])
            ->assertStatus(422);

        // Admin cabang tidak bisa menyentuh menu staf sama sekali (BranchPolicy).
        $this->asUser($this->token($plainAdmin, $this->gedangan->id))
            ->patchJson("/api/v1/admin/staff/{$plainAdmin->id}", ['role' => 'super_admin'])
            ->assertStatus(403);
    }

    public function test_last_super_admin_cannot_be_demoted(): void
    {
        $super = $this->superAdmin();
        $viewer = $this->admin(['email' => 'lain2@example.test']);

        $this->asUser($this->token($super, null))
            ->patchJson("/api/v1/admin/staff/{$super->id}", ['role' => 'admin', 'branch_id' => $this->gedangan->id])
            ->assertStatus(422);

        $this->assertDatabaseHas('users', ['id' => $super->id, 'role' => 'super_admin']);
        $this->assertDatabaseHas('users', ['id' => $viewer->id, 'role' => 'admin']);
    }

    public function test_reset_two_factor_clears_secret_and_recovery_codes(): void
    {
        $super = $this->superAdmin();
        $admin = $this->admin();

        $this->asUser($this->token($super, null))
            ->postJson("/api/v1/admin/staff/{$admin->id}/reset-two-factor")
            ->assertOk()
            ->assertJsonPath('message', "2FA akun {$admin->email} direset. Pemilik akun wajib memindai QR baru.");

        $admin->refresh();
        $this->assertNull($admin->two_factor_secret);
        $this->assertNull($admin->two_factor_confirmed_at);
    }

    public function test_reset_own_two_factor_is_rejected(): void
    {
        $super = $this->superAdmin();

        $this->asUser($this->token($super, null))
            ->postJson("/api/v1/admin/staff/{$super->id}/reset-two-factor")
            ->assertStatus(422);
    }

    public function test_branch_admin_is_forbidden(): void
    {
        $admin = $this->admin();
        $other = $this->admin(['email' => 'lain3@example.test']);

        // Menu staf = super admin saja (`BranchPolicy::before`).
        $this->asUser($this->token($admin, $this->gedangan->id))
            ->getJson('/api/v1/admin/staff')
            ->assertStatus(403);

        $this->asUser($this->token($admin, $this->gedangan->id))
            ->postJson("/api/v1/admin/staff/{$other->id}/reset-two-factor")
            ->assertStatus(403);
    }

    public function test_guest_is_rejected(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/staff')->assertStatus(401);
    }
}
