<?php

namespace Tests\Feature\Api;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pengaturan aplikasi dari aplikasi mobile (super admin) — paritas halaman web
 * `admin/settings`. Kontrak: docs/api-admin.md bagian 21.
 */
class AdminSettingsApiTest extends TestCase
{
    use RefreshDatabase;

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
            'email' => 'super.setting@example.test',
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
            'email' => 'setting.admin@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => Branch::query()->where('code', 'PSB-GDG')->firstOrFail()->id,
        ], $attributes));
    }

    private function asUser(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_super_admin_reads_current_settings(): void
    {
        $super = $this->superAdmin();

        $this->asUser($this->token($super))
            ->getJson('/api/v1/admin/settings')
            ->assertOk()
            ->assertJsonPath('data.business_name', 'PlayBook')
            ->assertJsonStructure([
                'data' => ['business_name', 'contact_phone', 'contact_email', 'cancellation_policy', 'checkin_policy'],
            ]);
    }

    public function test_super_admin_updates_settings_and_public_endpoint_follows(): void
    {
        $super = $this->superAdmin();

        $this->asUser($this->token($super))
            ->putJson('/api/v1/admin/settings', [
                'business_name' => 'PlayBook Sidoarjo',
                'contact_phone' => '0812-1111-2222',
                'contact_email' => 'cs@playbook.test',
                'cancellation_policy' => 'Batal minimal 2 jam sebelum main.',
                'checkin_policy' => 'Tunjukkan QR di kasir.',
            ])
            ->assertOk()
            ->assertJsonPath('data.business_name', 'PlayBook Sidoarjo')
            ->assertJsonPath('message', 'Pengaturan aplikasi disimpan.');

        $this->assertDatabaseHas('settings', ['key' => 'business_name', 'value' => 'PlayBook Sidoarjo']);

        // Endpoint publik yang dipakai aplikasi pelanggan ikut berubah.
        $this->getJson('/api/v1/app-settings')
            ->assertOk()
            ->assertJsonPath('data.business_name', 'PlayBook Sidoarjo')
            ->assertJsonPath('data.contact_email', 'cs@playbook.test');
    }

    public function test_business_name_is_required_and_email_must_be_valid(): void
    {
        $super = $this->superAdmin();

        $this->asUser($this->token($super))
            ->putJson('/api/v1/admin/settings', ['business_name' => '', 'contact_email' => 'bukan-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['business_name', 'contact_email']);
    }

    public function test_branch_admin_cannot_read_or_write_settings(): void
    {
        $admin = $this->branchAdmin();

        $this->asUser($this->token($admin))
            ->getJson('/api/v1/admin/settings')
            ->assertForbidden();

        $this->asUser($this->token($admin))
            ->putJson('/api/v1/admin/settings', ['business_name' => 'Diubah cabang'])
            ->assertForbidden();

        $this->assertDatabaseMissing('settings', ['key' => 'business_name', 'value' => 'Diubah cabang']);
    }
}
