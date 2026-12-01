<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\AdminTwoFactorLogin;
use Tests\TestCase;

class AdminLoginBranchTest extends TestCase
{
    use AdminTwoFactorLogin;
    use RefreshDatabase;

    private function branch(string $code): Branch
    {
        return Branch::query()->where('code', $code)->firstOrFail();
    }

    private function adminAt(Branch $branch): User
    {
        return User::factory()->create([
            'email' => 'admin.cabang@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $branch->id,
        ]);
    }

    public function test_branch_admin_logs_in_without_choosing_access(): void
    {
        $admin = $this->adminAt($this->branch('PSB-BDR'));

        $this->post(route('admin.login.store'), [
            'email' => 'admin.cabang@example.test',
            'password' => 'password123',
        ])->assertRedirect(route('admin.two-factor.show'));

        $this->post(route('admin.two-factor.verify'), ['code' => $this->totpCodeFor($admin)])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
        $this->assertSame($this->branch('PSB-BDR')->id, (int) session('admin_active_branch_id'));
    }

    public function test_branch_is_not_required_on_login(): void
    {
        $this->adminAt($this->branch('PSB-BDR'));

        $this->post(route('admin.login.store'), [
            'email' => 'admin.cabang@example.test',
            'password' => 'password123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.two-factor.show'));
    }

    public function test_super_admin_gets_access_to_all_branches(): void
    {
        $super = User::factory()->create([
            'email' => 'super@example.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'status' => 'active',
            'branch_id' => null,
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'super@example.test',
            'password' => 'password123',
        ])->assertRedirect(route('admin.two-factor.show'));

        $this->post(route('admin.two-factor.verify'), ['code' => $this->totpCodeFor($super)])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame(0, (int) session('admin_active_branch_id'));
    }

    public function test_admin_without_any_branch_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'tanpa.cabang@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => null,
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'tanpa.cabang@example.test',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->adminAt($this->branch('PSB-BDR'));

        $this->post(route('admin.login.store'), [
            'email' => 'admin.cabang@example.test',
            'password' => 'salah-sekali',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
