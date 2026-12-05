<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.settings.edit'))->assertRedirect(route('admin.login'));
    }

    public function test_super_admin_can_view_and_update_app_settings(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);

        $this->actingAs($superAdmin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Pengaturan aplikasi');

        $this->actingAs($superAdmin)
            ->put(route('admin.settings.update'), [
                'business_name' => 'PlayBook Gedangan',
                'contact_phone' => '0812-3456-7890',
                'contact_email' => 'cs@playbook.test',
                'cancellation_policy' => 'Batal maksimal 2 jam sebelum jadwal.',
                'checkin_policy' => 'Tunjukkan QR saat datang.',
            ])
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertDatabaseHas('settings', ['key' => 'business_name', 'value' => 'PlayBook Gedangan']);
        $this->assertDatabaseHas('settings', ['key' => 'contact_phone', 'value' => '0812-3456-7890']);

        $this->actingAs($superAdmin)
            ->get(route('admin.settings.edit'))
            ->assertSee('Batal maksimal 2 jam sebelum jadwal.');
    }

    public function test_branch_admin_cannot_open_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($admin)
            ->put(route('admin.settings.update'), ['business_name' => 'Diubah cabang'])
            ->assertForbidden();
    }

    public function test_empty_business_name_is_rejected(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);

        $this->actingAs($superAdmin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), ['business_name' => '', 'contact_email' => 'bukan-email'])
            ->assertSessionHasErrors(['business_name', 'contact_email']);
    }

    public function test_settings_menu_link_only_appears_for_super_admin(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertSee(route('admin.settings.edit'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertDontSee(route('admin.settings.edit'));
    }
}
