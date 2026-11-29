<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_and_regular_user_is_forbidden(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $this->actingAs($user)->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('Akses ditolak');
    }

    public function test_active_admin_can_login_and_inactive_admin_cannot(): void
    {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
        ]);
        User::factory()->create([
            'email' => 'inactive-admin@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'inactive',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'admin@example.test',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.login.store'), [
            'email' => 'inactive-admin@example.test',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_change_own_role_or_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)->patch(route('admin.users.role', $admin), ['role' => 'user'])
            ->assertSessionHasErrors('user');
        $this->actingAs($admin)->patch(route('admin.users.status', $admin), ['status' => 'inactive'])
            ->assertSessionHasErrors('user');
    }
}
