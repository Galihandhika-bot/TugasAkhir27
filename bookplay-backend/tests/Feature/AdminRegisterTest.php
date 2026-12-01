<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRegisterTest extends TestCase
{
    use RefreshDatabase;

    private function branch(string $code): Branch
    {
        return Branch::query()->where('code', $code)->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Staf Baru',
            'email' => 'staf.baru@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'access' => 'branch',
            'branch_id' => $this->branch('PSB-BDR')->id,
        ], $overrides);
    }

    public function test_admin_can_register_a_branch_account_then_login(): void
    {
        $this->post(route('admin.register.store'), $this->payload())
            ->assertRedirect(route('admin.login'));

        $user = User::query()->where('email', 'staf.baru@example.test')->firstOrFail();
        $this->assertSame('admin', $user->role);
        $this->assertSame($this->branch('PSB-BDR')->id, $user->branch_id);
        $this->assertSame('active', $user->status);

        // Akun baru belum punya Google Authenticator: login mengarah ke halaman aktivasi.
        $this->post(route('admin.login.store'), [
            'email' => 'staf.baru@example.test',
            'password' => 'password123',
        ])->assertRedirect(route('admin.two-factor.setup'));

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_admin_can_register_a_super_admin_account(): void
    {
        $this->post(route('admin.register.store'), $this->payload([
            'email' => 'super.baru@example.test',
            'access' => 'super_admin',
            'branch_id' => null,
        ]))->assertRedirect(route('admin.login'));

        $user = User::query()->where('email', 'super.baru@example.test')->firstOrFail();
        $this->assertSame('super_admin', $user->role);
        $this->assertNull($user->branch_id);
    }

    public function test_branch_access_requires_a_branch(): void
    {
        $this->post(route('admin.register.store'), $this->payload(['branch_id' => null]))
            ->assertSessionHasErrors('branch_id');
    }

    public function test_same_email_can_be_registered_to_another_branch(): void
    {
        $this->post(route('admin.register.store'), $this->payload())->assertRedirect();

        $this->post(route('admin.register.store'), $this->payload([
            'branch_id' => $this->branch('PSB-GDG')->id,
        ]))->assertRedirect(route('admin.login'));

        $user = User::query()->where('email', 'staf.baru@example.test')->firstOrFail();
        $this->assertSame(1, User::query()->where('email', 'staf.baru@example.test')->count());
        $this->assertTrue($user->adminBranches()->whereKey($this->branch('PSB-BDR')->id)->exists());
        $this->assertTrue($user->adminBranches()->whereKey($this->branch('PSB-GDG')->id)->exists());
    }

    public function test_same_email_with_wrong_password_is_rejected(): void
    {
        $this->post(route('admin.register.store'), $this->payload())->assertRedirect();

        $this->post(route('admin.register.store'), $this->payload([
            'branch_id' => $this->branch('PSB-GDG')->id,
            'password' => 'password-lain',
            'password_confirmation' => 'password-lain',
        ]))->assertSessionHasErrors('email');
    }

    public function test_name_with_numbers_is_rejected(): void
    {
        $this->post(route('admin.register.store'), $this->payload(['name' => 'Staf123']))
            ->assertSessionHasErrors('name');
    }
}
