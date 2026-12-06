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

    /** Muatan perubahan peran super admin: kata sandi + kode 2FA (wajib login ulang). */
    private function reauthPayload(User $user): array
    {
        return [
            'password' => 'password123',
            'code' => app(\App\Services\TotpService::class)->code((string) $user->two_factor_secret),
        ];
    }

    public function test_super_admin_promotes_admin_to_super_admin(): void
    {
        $super = $this->superAdmin();
        $admin = $this->admin();

        $this->asUser($this->token($super, null))
            ->patchJson("/api/v1/admin/staff/{$admin->id}", array_merge(
                ['role' => 'super_admin'],
                $this->reauthPayload($super)
            ))
            ->assertOk()
            ->assertJsonPath('data.role', 'super_admin')
            ->assertJsonPath('data.branch_id', null);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'super_admin', 'branch_id' => null]);
    }

    /** Naik ke super admin tanpa kata sandi + 2FA harus ditolak. */
    public function test_promoting_to_super_admin_requires_password_and_two_factor(): void
    {
        $super = $this->superAdmin();
        $admin = $this->admin();

        $this->asUser($this->token($super, null))
            ->patchJson("/api/v1/admin/staff/{$admin->id}", ['role' => 'super_admin'])
            ->assertStatus(422)
            ->assertJsonPath('error', 'reauth_required');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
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

    public function test_super_admin_creates_branch_admin_with_temporary_password(): void
    {
        $super = $this->superAdmin();

        $response = $this->asUser($this->token($super, null))
            ->postJson('/api/v1/admin/staff', [
                'name' => 'Admin Baru',
                'email' => 'admin.baru@example.test',
                'role' => 'admin',
                'branch_id' => $this->sedati->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'admin.baru@example.test')
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.branch_id', $this->sedati->id)
            ->assertJsonPath('data.status', 'active');

        $password = (string) $response->json('temporary_password');
        $this->assertSame(12, strlen($password));

        $created = User::query()->where('email', 'admin.baru@example.test')->firstOrFail();
        $this->assertTrue(Hash::check($password, $created->password));
        $this->assertNotNull($created->email_verified_at);
        $this->assertNull($created->two_factor_secret);
        $this->assertDatabaseHas('branch_admin', [
            'branch_id' => $this->sedati->id,
            'user_id' => $created->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'staff.store',
            'subject_id' => $created->id,
        ]);
    }

    public function test_super_admin_creates_super_admin_without_branch(): void
    {
        $super = $this->superAdmin();

        $this->asUser($this->token($super, null))
            ->postJson('/api/v1/admin/staff', [
                'name' => 'Super Baru',
                'email' => 'super.baru@example.test',
                'role' => 'super_admin',
                'branch_id' => $this->gedangan->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'super_admin')
            ->assertJsonPath('data.branch_id', null);

        $this->assertDatabaseHas('users', [
            'email' => 'super.baru@example.test',
            'branch_id' => null,
        ]);
        $this->assertDatabaseMissing('branch_admin', [
            'user_id' => User::query()->where('email', 'super.baru@example.test')->value('id'),
        ]);
    }

    public function test_create_staff_validates_email_role_and_branch(): void
    {
        $super = $this->superAdmin();
        $token = $this->token($super, null);

        $this->asUser($token)
            ->postJson('/api/v1/admin/staff', [
                'name' => '',
                'email' => 'bukan-email',
                'role' => 'operator',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'role']);

        // Peran admin wajib memilih cabang.
        $this->asUser($token)
            ->postJson('/api/v1/admin/staff', [
                'name' => 'Admin Tanpa Cabang',
                'email' => 'tanpa.cabang@example.test',
                'role' => 'admin',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['branch_id']);

        // Email duplikat ditolak.
        $this->asUser($token)
            ->postJson('/api/v1/admin/staff', [
                'name' => 'Duplikat',
                'email' => $super->email,
                'role' => 'super_admin',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_branch_admin_cannot_create_staff(): void
    {
        $admin = $this->admin();

        $this->asUser($this->token($admin, $this->gedangan->id))
            ->postJson('/api/v1/admin/staff', [
                'name' => 'Tidak Boleh',
                'email' => 'tidak.boleh@example.test',
                'role' => 'admin',
                'branch_id' => $this->gedangan->id,
            ])
            ->assertStatus(403);

        $this->assertDatabaseMissing('users', ['email' => 'tidak.boleh@example.test']);
    }

    public function test_guest_cannot_create_staff(): void
    {
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/v1/admin/staff', [
            'name' => 'Tamu',
            'email' => 'tamu@example.test',
            'role' => 'super_admin',
        ])->assertStatus(401);
    }
}
