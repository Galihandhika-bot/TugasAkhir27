<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_users_and_view_details_without_sensitive_fields(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $target = User::factory()->create([
            'name' => 'Search Target',
            'email' => 'target@example.test',
            'password' => Hash::make('secret-password'),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'target@example.test']))
            ->assertOk()
            ->assertSee('Search Target')
            ->assertSee('target@example.test')
            ->assertDontSee('secret-password')
            ->assertDontSee('plainTextToken');

        $this->actingAs($admin)
            ->get(route('admin.users.show', $target))
            ->assertOk()
            ->assertSee('Search Target')
            ->assertSee('target@example.test')
            ->assertDontSee('secret-password')
            ->assertDontSee('plainTextToken')
            ->assertDontSee('remember_token');
    }

    public function test_admin_can_update_other_user_role_and_status(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $target = User::factory()->create(['role' => 'user', 'status' => 'active']);

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $target), ['role' => 'admin'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->patch(route('admin.users.status', $target), ['status' => 'inactive'])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'admin', 'status' => 'inactive']);
    }

    public function test_admin_cannot_change_own_role_or_status_and_regular_user_is_denied(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)
            ->patch(route('admin.users.role', $admin), ['role' => 'user'])
            ->assertSessionHasErrors('user');
        $this->actingAs($admin)
            ->patch(route('admin.users.status', $admin), ['status' => 'inactive'])
            ->assertSessionHasErrors('user');

        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users.show', $admin))->assertForbidden();
    }

    public function test_invalid_role_and_status_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $target), ['role' => 'owner'])
            ->assertSessionHasErrors('role');
        $this->actingAs($admin)
            ->patch(route('admin.users.status', $target), ['status' => 'disabled'])
            ->assertSessionHasErrors('status');
    }
}
