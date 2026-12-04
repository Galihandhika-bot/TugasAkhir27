<?php

namespace Tests\Feature\Api;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Log aktivitas dari aplikasi mobile (G5).
 *
 * Kontrak: docs/api-admin.md bagian 14. Hanya admin & super admin
 * (`ActivityLogPolicy`), daftar dibatasi cabang aktif.
 */
class AdminActivityLogApiTest extends TestCase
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
    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin.logs@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan->id,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    private function asAdmin(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function log(User $user, Branch $branch, string $action, string $description): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $user->id,
            'branch_id' => $branch->id,
            'action' => $action,
            'description' => $description,
            'ip_address' => '127.0.0.1',
        ]);
    }

    public function test_list_is_scoped_to_branch_and_includes_user_and_actions(): void
    {
        $admin = $this->admin();
        $this->log($admin, $this->gedangan, 'booking.status', 'Booking BK-1 dikonfirmasi');
        $this->log($admin, $this->sedati, 'booking.status', 'Booking BK-2 dikonfirmasi');

        $token = $this->token($admin, $this->gedangan->id);

        $response = $this->asAdmin($token)->getJson('/api/v1/admin/activity-logs')->assertOk();

        $response->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.description', 'Booking BK-1 dikonfirmasi')
            ->assertJsonPath('data.data.0.user.name', $admin->name)
            ->assertJsonPath('actions.0', 'booking.status');
    }

    public function test_filter_by_action_and_date(): void
    {
        $admin = $this->admin();
        $this->log($admin, $this->gedangan, 'booking.status', 'Booking dikonfirmasi');
        $this->log($admin, $this->gedangan, 'transaction.status', 'Transaksi dibayar');

        $token = $this->token($admin, $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/activity-logs?action=transaction.status')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.description', 'Transaksi dibayar');

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/activity-logs?date='.today()->toDateString())
            ->assertOk()
            ->assertJsonPath('data.total', 2);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/activity-logs?date=2020-01-01')
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    }

    public function test_search_matches_description_or_user_name(): void
    {
        $admin = $this->admin(['name' => 'Sari Admin']);
        $this->log($admin, $this->gedangan, 'booking.status', 'Booking BK-AAA dikonfirmasi');
        $this->log($admin, $this->gedangan, 'fnb.item', 'Menu Es Teh ditambah');

        $token = $this->token($admin, $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/activity-logs?q=Es%20Teh')
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/activity-logs?q=Sari')
            ->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    public function test_pagination_shape(): void
    {
        $admin = $this->admin();
        for ($i = 0; $i < 35; $i++) {
            $this->log($admin, $this->gedangan, 'booking.status', 'Catatan '.$i);
        }

        $token = $this->token($admin, $this->gedangan->id);

        $response = $this->asAdmin($token)->getJson('/api/v1/admin/activity-logs')->assertOk();

        $response->assertJsonPath('data.current_page', 1)
            ->assertJsonPath('data.last_page', 2)
            ->assertJsonPath('data.total', 35);

        $this->assertCount(30, $response->json('data.data'));
    }

    public function test_super_admin_in_all_branches_sees_all_logs(): void
    {
        $super = User::factory()->create([
            'role' => 'super_admin', 'status' => 'active', 'branch_id' => null,
            'email' => 'super.logs@example.test',
        ]);
        $this->log($super, $this->gedangan, 'branch.switch', 'Pindah ke Gedangan');
        $this->log($super, $this->sedati, 'branch.switch', 'Pindah ke Sedati');

        $token = $this->token($super, null);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/activity-logs')
            ->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    public function test_customer_is_rejected(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/activity-logs')->assertStatus(403);
    }

    public function test_guest_is_rejected(): void
    {
        // Bearer header dari tes lain ikut terbawa, jadi guest diuji di tes sendiri.
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/activity-logs')->assertStatus(401);
    }
}
