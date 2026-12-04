<?php

namespace Tests\Feature\Api;

use App\Models\Branch;
use App\Models\OperatingHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Jam operasional dari aplikasi mobile (G5).
 *
 * Kontrak: docs/api-admin.md bagian 11. Aturan hari & pesan memakai
 * `App\Services\OperatingHourActions` — sama dengan web.
 */
class AdminOperatingHourApiTest extends TestCase
{
    use RefreshDatabase;

    private Branch $gedangan;

    private Branch $sedati;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gedangan = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
        $this->sedati = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();

        foreach ([$this->gedangan, $this->sedati] as $branch) {
            for ($day = 0; $day <= 6; $day++) {
                OperatingHour::create([
                    'branch_id' => $branch->id,
                    'day_of_week' => $day,
                    'open_time' => '10:00',
                    'close_time' => '22:00',
                    'is_open' => true,
                ]);
            }
        }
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
            'email' => 'admin.hours@example.test',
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

    public function test_list_is_scoped_to_branch_and_includes_day_names(): void
    {
        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)->getJson('/api/v1/admin/operating-hours')->assertOk();

        $hours = collect($response->json('data'));

        $this->assertCount(7, $hours);
        $this->assertTrue($hours->every(fn ($hour) => $hour['branch_id'] === $this->gedangan->id));
        $this->assertSame('Senin', $hours->firstWhere('day_of_week', 1)['day_name']);
        $response->assertJsonPath('day_names.6', 'Sabtu');
    }

    public function test_admin_can_add_hours_and_closed_day_stores_null_times(): void
    {
        OperatingHour::query()->where('branch_id', $this->gedangan->id)->where('day_of_week', 3)->delete();
        OperatingHour::query()->where('branch_id', $this->gedangan->id)->where('day_of_week', 4)->delete();

        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/operating-hours', [
                'day_of_week' => 3,
                'open_time' => '09:00',
                'close_time' => '21:00',
                'is_open' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.day_name', 'Rabu')
            ->assertJsonPath('data.open_time', '09:00')
            ->assertJsonPath('message', 'Operating hours for Rabu added.');

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/operating-hours', [
                'day_of_week' => 4,
                'is_open' => false,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.day_name', 'Kamis')
            ->assertJsonPath('data.open_time', null)
            ->assertJsonPath('data.is_open', false);
    }

    public function test_duplicate_day_is_rejected(): void
    {
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/operating-hours', [
                'day_of_week' => 1,
                'open_time' => '09:00',
                'close_time' => '21:00',
                'is_open' => true,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['day_of_week']);
    }

    public function test_day_of_week_must_be_between_zero_and_six(): void
    {
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/operating-hours', ['day_of_week' => 9])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['day_of_week']);
    }

    public function test_update_hours_and_close_day(): void
    {
        $hour = OperatingHour::query()
            ->where('branch_id', $this->gedangan->id)
            ->where('day_of_week', 1)
            ->firstOrFail();
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/operating-hours/'.$hour->id, [
                'open_time' => '11:00',
                'close_time' => '23:00',
                'is_open' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.open_time', '11:00')
            ->assertJsonPath('data.close_time', '23:00');

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/operating-hours/'.$hour->id, ['is_open' => false])
            ->assertOk()
            ->assertJsonPath('data.open_time', null)
            ->assertJsonPath('data.close_time', null)
            ->assertJsonPath('data.is_open', false);

        $this->assertDatabaseHas('operating_hours', [
            'id' => $hour->id, 'open_time' => null, 'close_time' => null, 'is_open' => 0,
        ]);
    }

    public function test_close_time_must_be_after_open_time(): void
    {
        $hour = OperatingHour::query()
            ->where('branch_id', $this->gedangan->id)
            ->where('day_of_week', 2)
            ->firstOrFail();
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/operating-hours/'.$hour->id, [
                'open_time' => '20:00',
                'close_time' => '10:00',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['close_time']);
    }

    public function test_delete_removes_row_and_reports_consequence(): void
    {
        $hour = OperatingHour::query()
            ->where('branch_id', $this->gedangan->id)
            ->where('day_of_week', 5)
            ->firstOrFail();
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/operating-hours/'.$hour->id)
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Operating hours for Jumat removed. Bookings on that day will be rejected until it is configured again.'
            );

        $this->assertDatabaseMissing('operating_hours', ['id' => $hour->id]);
    }

    public function test_hours_of_another_branch_are_forbidden(): void
    {
        $other = OperatingHour::query()
            ->where('branch_id', $this->sedati->id)
            ->where('day_of_week', 1)
            ->firstOrFail();
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->putJson('/api/v1/admin/operating-hours/'.$other->id, ['open_time' => '08:00', 'close_time' => '20:00'])
            ->assertStatus(403);

        $this->asAdmin($token)
            ->deleteJson('/api/v1/admin/operating-hours/'.$other->id)
            ->assertStatus(403);
    }

    public function test_super_admin_in_all_branches_mode_cannot_add_hours(): void
    {
        OperatingHour::query()->where('branch_id', $this->gedangan->id)->where('day_of_week', 3)->delete();
        $token = $this->token($this->admin([
            'email' => 'super.hours@example.test', 'role' => 'super_admin', 'branch_id' => null,
        ]), null);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/operating-hours', [
                'day_of_week' => 3,
                'open_time' => '09:00',
                'close_time' => '21:00',
                'is_open' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pilih salah satu cabang di menu atas.');
    }

    public function test_customer_is_rejected(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/operating-hours')->assertStatus(403);
        $this->asAdmin($token)->postJson('/api/v1/admin/operating-hours', ['day_of_week' => 3])->assertStatus(403);
    }

    public function test_guest_is_rejected(): void
    {
        // Bearer header dari tes lain ikut terbawa, jadi guest diuji di tes sendiri.
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/operating-hours')->assertStatus(401);
    }
}
