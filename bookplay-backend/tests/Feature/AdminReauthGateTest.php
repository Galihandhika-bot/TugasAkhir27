<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aksi sensitif wajib login ulang (kata sandi + kode Google Authenticator):
 * mengganti cabang aktif dan mengubah peran super admin.
 */
class AdminReauthGateTest extends TestCase
{
    use RefreshDatabase;

    private function sedati(): Branch
    {
        return Branch::query()->where('code', Branch::BUDURAN)->firstOrFail();
    }

    private function superAdmin(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
            'status' => 'active',
            'branch_id' => null,
        ]);
    }

    /** @return array{branch_id: int, password: string, code: string} */
    private function payload(User $user, int $branchId): array
    {
        return [
            'branch_id' => $branchId,
            'password' => 'password',
            'code' => app(TotpService::class)->code((string) $user->two_factor_secret),
        ];
    }

    public function test_switch_branch_without_password_and_2fa_is_rejected(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)
            ->from(route('admin.dashboard'))
            ->post(route('admin.branch.switch'), ['branch_id' => $this->sedati()->id])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors(['password', 'code']);

        $this->assertNotSame($this->sedati()->id, session('admin_active_branch_id'));
    }

    public function test_switch_branch_with_wrong_code_is_rejected(): void
    {
        $super = $this->superAdmin();
        $payload = $this->payload($super, $this->sedati()->id);
        $payload['code'] = '000000';

        $this->actingAs($super)
            ->from(route('admin.dashboard'))
            ->post(route('admin.branch.switch'), $payload)
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('password');

        $this->assertNotSame($this->sedati()->id, session('admin_active_branch_id'));
    }

    public function test_switch_branch_with_password_and_2fa_succeeds_and_is_logged(): void
    {
        $super = $this->superAdmin();
        $branch = $this->sedati();

        $this->actingAs($super)
            ->post(route('admin.branch.switch'), $this->payload($super, $branch->id))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_active_branch_id', $branch->id);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $super->id,
            'action' => 'branch.switch',
        ]);
    }

    public function test_promoting_staff_to_super_admin_requires_reauth(): void
    {
        $super = $this->superAdmin();
        $staff = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->sedati()->id,
        ]);

        $this->actingAs($super)
            ->from(route('admin.staff.index'))
            ->patch(route('admin.staff.update', $staff), ['role' => 'super_admin'])
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHasErrors('password');

        $this->assertSame('admin', $staff->fresh()->role);

        $this->actingAs($super)
            ->patch(route('admin.staff.update', $staff), [
                'role' => 'super_admin',
                'password' => 'password',
                'code' => app(TotpService::class)->code((string) $super->two_factor_secret),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('super_admin', $staff->fresh()->role);
    }
}
