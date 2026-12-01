<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\TwoFactorRecoveryCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Prosedur pemulihan terotorisasi: super admin bisa mereset 2FA akun staf
 * sehingga akun tersebut wajib aktivasi ulang Google Authenticator.
 */
class AdminTwoFactorResetTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->create([
            'email' => 'super@example.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'status' => 'active',
            'branch_id' => null,
        ]);
    }

    private function branchAdmin(): User
    {
        return User::factory()->create([
            'email' => 'admin.cabang@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => Branch::query()->where('code', 'PSB-GDG')->value('id'),
        ]);
    }

    public function test_super_admin_can_reset_staff_two_factor(): void
    {
        $super = $this->superAdmin();
        $target = $this->branchAdmin();

        TwoFactorRecoveryCode::create([
            'user_id' => $target->id,
            'code_hash' => Hash::make('ABCD-EFGH'),
        ]);

        // Halaman Staf menampilkan status 2FA dan tombol Reset untuk super admin.
        $this->actingAs($super)->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('2FA')
            ->assertSee('Reset')
            ->assertSee('Aktif');

        $this->actingAs($super)
            ->post(route('admin.staff.reset-two-factor', $target))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $fresh = $target->fresh();
        $this->assertNull($fresh->two_factor_secret);
        $this->assertNull($fresh->two_factor_confirmed_at);
        $this->assertNull($fresh->two_factor_last_used_at);
        $this->assertFalse($fresh->hasTwoFactorEnabled());
        $this->assertSame(0, $fresh->twoFactorRecoveryCodes()->count());
    }

    public function test_branch_admin_cannot_reset_two_factor(): void
    {
        $admin = $this->branchAdmin();
        $target = $this->superAdmin();

        $this->actingAs($admin)
            ->post(route('admin.staff.reset-two-factor', $target))
            ->assertForbidden();

        $this->assertTrue($target->fresh()->hasTwoFactorEnabled());
    }

    public function test_staff_cannot_reset_their_own_two_factor(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)
            ->post(route('admin.staff.reset-two-factor', $super))
            ->assertSessionHasErrors('staff');

        $this->assertTrue($super->fresh()->hasTwoFactorEnabled());
    }

    public function test_after_reset_the_admin_must_enrol_again_before_reaching_the_dashboard(): void
    {
        $super = $this->superAdmin();
        $target = User::factory()->withoutTwoFactor()->create([
            'email' => 'admin.reset@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => Branch::query()->where('code', 'PSB-GDG')->value('id'),
        ]);

        // Set dulu 2FA, lalu reset oleh super admin.
        $target->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($super)->post(route('admin.staff.reset-two-factor', $target))->assertRedirect();

        $this->post(route('admin.logout'));

        $this->post(route('admin.login.store'), [
            'email' => $target->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.two-factor.setup'));

        $this->assertGuest();
    }
}
