<?php

namespace Tests\Feature\Api;

use App\Mail\BranchNotificationMail;
use App\Models\Branch;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Cabang dari aplikasi mobile (G5) — super admin saja.
 *
 * Kontrak: docs/api-admin.md bagian 15.
 */
class AdminBranchApiTest extends TestCase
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
    /** Muatan ganti cabang dari mobile: kata sandi + kode 2FA (aksi ini = login ulang). */
    private function reauthPayload(User $user, int $branchId): array
    {
        return [
            'branch_id' => $branchId,
            'password' => 'password123',
            'code' => app(\App\Services\TotpService::class)->code((string) $user->two_factor_secret),
        ];
    }

    private function superAdmin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'super.branch@example.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'status' => 'active',
            'branch_id' => null,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    private function asAdmin(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_super_admin_lists_branches_with_counts(): void
    {
        Room::factory()->create(['branch_id' => $this->gedangan->id]);
        $token = $this->token($this->superAdmin(), null);

        $this->asAdmin($token)->getJson('/api/v1/admin/branches')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'PSB-GDG')
            ->assertJsonPath('data.0.rooms_count', 1)
            ->assertJsonPath('data.1.code', 'PSB-BDR')
            ->assertJsonPath('active_branch_id', 0);
    }

    public function test_store_branch_creates_record(): void
    {
        $token = $this->token($this->superAdmin(), null);

        $this->asAdmin($token)->postJson('/api/v1/admin/branches', [
            'code' => 'PSB-WRU',
            'name' => 'PlayBook Waru',
            'city' => 'Sidoarjo',
            'email' => 'waru@example.test',
        ])->assertCreated()->assertJsonPath('data.code', 'PSB-WRU');

        $this->assertDatabaseHas('branches', ['code' => 'PSB-WRU', 'is_active' => true]);
    }

    public function test_store_branch_validates_unique_code(): void
    {
        $token = $this->token($this->superAdmin(), null);

        $this->asAdmin($token)->postJson('/api/v1/admin/branches', [
            'code' => 'PSB-GDG',
            'name' => 'Duplikat',
        ])->assertStatus(422)->assertJsonValidationErrors(['code']);
    }

    public function test_update_branch_and_deactivate_with_data(): void
    {
        Room::factory()->create(['branch_id' => $this->sedati->id]);
        $token = $this->token($this->superAdmin(), null);

        $this->asAdmin($token)->putJson("/api/v1/admin/branches/{$this->sedati->id}", [
            'code' => 'PSB-BDR',
            'name' => 'PlayBook Sedati Baru',
            'is_active' => false,
        ])->assertOk()->assertJsonPath('data.name', 'PlayBook Sedati Baru');

        // Cabang berisi data tidak dihapus, hanya dinonaktifkan.
        $this->asAdmin($token)->deleteJson("/api/v1/admin/branches/{$this->sedati->id}")
            ->assertOk()
            ->assertJsonPath('deactivated', true);

        $this->assertDatabaseHas('branches', ['id' => $this->sedati->id, 'is_active' => false]);
    }

    public function test_delete_empty_branch_is_hard_delete(): void
    {
        $branch = Branch::create(['code' => 'PSB-TMP', 'name' => 'Sementara', 'is_active' => true]);
        $token = $this->token($this->superAdmin(), null);

        $this->asAdmin($token)->deleteJson("/api/v1/admin/branches/{$branch->id}")
            ->assertOk()
            ->assertJsonPath('deactivated', false);

        $this->assertDatabaseMissing('branches', ['id' => $branch->id]);
    }

    public function test_delete_branch_with_upcoming_booking_is_rejected(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $room = Room::factory()->create(['branch_id' => $this->sedati->id]);
        \App\Models\Booking::factory()->create([
            'user_id' => $customer->id,
            'branch_id' => $this->sedati->id,
            'room_id' => $room->id,
            'booking_date' => now()->addDay()->toDateTimeString(),
            'status' => 'pending',
        ]);

        $token = $this->token($this->superAdmin(), null);

        $this->asAdmin($token)->deleteJson("/api/v1/admin/branches/{$this->sedati->id}")
            ->assertStatus(422)
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('branches', ['id' => $this->sedati->id, 'is_active' => true]);
    }

    public function test_test_email_sends_and_reports_empty_address(): void
    {
        Mail::fake();
        $token = $this->token($this->superAdmin(), null);
        $this->gedangan->update(['email' => 'gdg@example.test']);

        $this->asAdmin($token)->postJson("/api/v1/admin/branches/{$this->gedangan->id}/test-email")
            ->assertOk();

        Mail::assertSent(BranchNotificationMail::class);

        $this->gedangan->update(['email' => null]);

        $this->asAdmin($token)->postJson("/api/v1/admin/branches/{$this->gedangan->id}/test-email")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_switch_branch_returns_active_branch(): void
    {
        $super = $this->superAdmin();
        $token = $this->token($super, null);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/branch/switch', $this->reauthPayload($super, $this->sedati->id))
            ->assertOk()
            ->assertJsonPath('active_branch_id', $this->sedati->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/branch/switch', $this->reauthPayload($super, 0))
            ->assertOk()
            ->assertJsonPath('active_branch_id', 0);
    }

    /** Tanpa kata sandi + kode 2FA, ganti cabang harus ditolak (login ulang). */
    public function test_switch_branch_requires_password_and_two_factor(): void
    {
        $super = $this->superAdmin();
        $token = $this->token($super, null);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/branch/switch', ['branch_id' => $this->sedati->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password', 'code']);

        $payload = $this->reauthPayload($super, $this->sedati->id);
        $payload['password'] = 'kata-sandi-salah';

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/branch/switch', $payload)
            ->assertStatus(422)
            ->assertJsonPath('error', 'reauth_required');

        $payload = $this->reauthPayload($super, $this->sedati->id);
        $payload['code'] = '000000';

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/branch/switch', $payload)
            ->assertStatus(422)
            ->assertJsonPath('error', 'reauth_required');
    }

    public function test_switch_branch_rejects_inactive_and_unknown(): void
    {
        $inactive = Branch::create(['code' => 'PSB-OFF', 'name' => 'Tutup', 'is_active' => false]);
        $super = $this->superAdmin();
        $token = $this->token($super, null);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/branch/switch', $this->reauthPayload($super, $inactive->id))
            ->assertStatus(422);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/branch/switch', $this->reauthPayload($super, 9999))
            ->assertStatus(422);
    }

    public function test_branch_admin_is_forbidden(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin', 'status' => 'active', 'branch_id' => $this->gedangan->id,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
        $token = $this->token($admin, $this->gedangan->id);

        $this->asAdmin($token)->getJson('/api/v1/admin/branches')->assertStatus(403);
        $this->asAdmin($token)->postJson('/api/v1/admin/branch/switch', ['branch_id' => $this->sedati->id])
            ->assertStatus(403);
    }
}
