<?php

namespace Tests\Feature\Api;

use App\Models\Branch;
use App\Models\TwoFactorRecoveryCode;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Login admin lewat REST API untuk aplikasi mobile.
 *
 * Kontrak: docs/api-admin.md bagian 1.
 */
class AdminAuthApiTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    /**
     * Guard Sanctum menyimpan user dari request pertama selama satu instance aplikasi.
     * Di pengujian beberapa request berjalan di proses yang sama, jadi guard harus
     * dilepas antar request supaya token yang dipakai benar-benar token terbaru.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app['auth']->forgetGuards();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    private function branchId(): int
    {
        return (int) Branch::query()->where('code', 'PSB-GDG')->value('id');
    }

    /** @param array<string, mixed> $attributes */
    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin.api@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->branchId(),
            'two_factor_secret' => self::SECRET,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_used_at' => null,
        ], $attributes));
    }

    private function login(string $email, string $password = 'password123')
    {
        return $this->postJson('/api/v1/admin/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);
    }

    private function code(?int $slice = null): string
    {
        return app(TotpService::class)->code(self::SECRET, $slice);
    }

    private function challenge(string $email): string
    {
        return (string) $this->login($email)->json('data.challenge_token');
    }

    /** Token admin penuh; reset penanda kode terpakai supaya dapat kode yang sama. */
    private function adminToken(User $user): string
    {
        // update() langsung ke DB: forceFill(null) saat nilai di memori sudah null
        // tidak dianggap dirty, sehingga kolom tidak ikut diperbarui.
        DB::table('users')->where('id', $user->id)->update(['two_factor_last_used_at' => null]);

        $challenge = $this->challenge($user->email);

        return (string) $this->withHeader('Authorization', 'Bearer '.$challenge)
            ->postJson('/api/v1/admin/auth/two-factor', ['code' => $this->code()])
            ->json('data.token');
    }

    public function test_customer_account_is_rejected_on_admin_login(): void
    {
        User::factory()->create([
            'email' => 'pelanggan@example.test',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->login('pelanggan@example.test')
            ->assertStatus(422)
            ->assertJsonPath('error', 'admin_requires_console');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->admin();

        $this->login('admin.api@example.test', 'kata-sandi-salah')->assertStatus(401);
    }

    public function test_login_returns_only_a_pending_challenge_token(): void
    {
        $admin = $this->admin();

        $this->login($admin->email)
            ->assertOk()
            ->assertJsonPath('data.two_factor_required', true)
            ->assertJsonPath('data.two_factor_setup_required', false)
            ->assertJsonStructure(['data' => ['challenge_token', 'expires_in']]);

        $record = DB::table('personal_access_tokens')->latest('id')->first();

        $this->assertSame(['two-factor:pending'], json_decode($record->abilities, true));
        $this->assertNull($record->branch_id);
        $this->assertNotNull($record->expires_at);
    }

    public function test_pending_token_cannot_open_admin_endpoints(): void
    {
        $admin = $this->admin();
        $challenge = $this->challenge($admin->email);

        $this->withHeader('Authorization', 'Bearer '.$challenge)
            ->getJson('/api/v1/admin/bookings')
            ->assertStatus(403);

        $this->withHeader('Authorization', 'Bearer '.$challenge)
            ->getJson('/api/v1/admin/rooms')
            ->assertStatus(403);
    }

    public function test_two_factor_returns_admin_token_bound_to_branch(): void
    {
        $admin = $this->admin();
        $challenge = $this->challenge($admin->email);

        $response = $this->withHeader('Authorization', 'Bearer '.$challenge)
            ->postJson('/api/v1/admin/auth/two-factor', ['code' => $this->code()])
            ->assertOk()
            ->assertJsonPath('data.branch_id', $this->branchId())
            ->assertJsonPath('data.user.role', 'admin');

        $record = DB::table('personal_access_tokens')->where('name', 'admin-mobile')->latest('id')->first();

        $this->assertSame(['admin'], json_decode($record->abilities, true));
        $this->assertSame($this->branchId(), (int) $record->branch_id);

        // Token challenge sudah dicabut setelah dipakai.
        $this->withHeader('Authorization', 'Bearer '.$challenge)
            ->getJson('/api/v1/admin/rooms')
            ->assertStatus(401);

        $this->withHeader('Authorization', 'Bearer '.$response->json('data.token'))
            ->getJson('/api/v1/admin/rooms')
            ->assertOk();
    }

    public function test_totp_code_cannot_be_reused(): void
    {
        $admin = $this->admin();
        $code = $this->code();

        $this->withHeader('Authorization', 'Bearer '.$this->challenge($admin->email))
            ->postJson('/api/v1/admin/auth/two-factor', ['code' => $code])
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$this->challenge($admin->email))
            ->postJson('/api/v1/admin/auth/two-factor', ['code' => $code])
            ->assertStatus(422);
    }

    public function test_recovery_code_works_only_once(): void
    {
        $admin = $this->admin();

        $recovery = app(TotpService::class)->generateRecoveryCode();

        TwoFactorRecoveryCode::create([
            'user_id' => $admin->id,
            'code_hash' => Hash::make($recovery),
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->challenge($admin->email))
            ->postJson('/api/v1/admin/auth/recovery', ['recovery_code' => $recovery])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user']]);

        $this->withHeader('Authorization', 'Bearer '.$this->challenge($admin->email))
            ->postJson('/api/v1/admin/auth/recovery', ['recovery_code' => $recovery])
            ->assertStatus(422);
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $admin = $this->admin();

        $first = $this->adminToken($admin);
        $second = $this->adminToken($admin);

        $this->withHeader('Authorization', 'Bearer '.$first)
            ->postJson('/api/v1/admin/auth/logout')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$first)
            ->getJson('/api/v1/admin/rooms')
            ->assertStatus(401);

        $this->withHeader('Authorization', 'Bearer '.$second)
            ->getJson('/api/v1/admin/rooms')
            ->assertOk();
    }

    public function test_logout_all_revokes_every_token(): void
    {
        $admin = $this->admin();

        $first = $this->adminToken($admin);
        $second = $this->adminToken($admin);

        $this->withHeader('Authorization', 'Bearer '.$first)
            ->postJson('/api/v1/admin/auth/logout-all')
            ->assertOk();

        foreach ([$first, $second] as $token) {
            $this->withHeader('Authorization', 'Bearer '.$token)
                ->getJson('/api/v1/admin/rooms')
                ->assertStatus(401);
        }
    }

    public function test_admin_without_two_factor_activates_from_mobile(): void
    {
        $admin = $this->admin([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ]);

        $challenge = (string) $this->login($admin->email)
            ->assertOk()
            ->assertJsonPath('data.two_factor_required', false)
            ->assertJsonPath('data.two_factor_setup_required', true)
            ->json('data.challenge_token');

        $secretResponse = $this->withHeader('Authorization', 'Bearer '.$challenge)
            ->getJson('/api/v1/admin/auth/setup')
            ->assertOk()
            ->assertJsonStructure(['data' => ['secret', 'otpauth_uri']]);

        // Secret ditampilkan berkelompok per 4 karakter; rakit lagi untuk hitung kode.
        $secret = str_replace(' ', '', (string) $secretResponse->json('data.secret'));
        $code = app(TotpService::class)->code($secret);

        $confirm = $this->withHeader('Authorization', 'Bearer '.$challenge)
            ->postJson('/api/v1/admin/auth/setup', ['code' => $code])
            ->assertOk()
            ->assertJsonCount(8, 'data.recovery_codes');

        $this->assertNotNull($admin->refresh()->two_factor_confirmed_at);
        $this->assertSame(8, $admin->twoFactorRecoveryCodes()->count());

        // Token hasil aktivasi langsung bisa dipakai.
        $this->withHeader('Authorization', 'Bearer '.$confirm->json('data.token'))
            ->getJson('/api/v1/admin/rooms')
            ->assertOk();
    }

    public function test_super_admin_token_records_all_branches(): void
    {
        $super = $this->admin([
            'email' => 'super.api@example.test',
            'role' => 'super_admin',
            'branch_id' => null,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->challenge($super->email))
            ->postJson('/api/v1/admin/auth/two-factor', ['code' => $this->code()])
            ->assertOk()
            ->assertJsonPath('data.branch_id', 0)
            ->assertJsonPath('data.user.is_super_admin', true);
    }

    public function test_customer_token_cannot_open_admin_endpoints(): void
    {
        $customer = User::factory()->create([
            'role' => 'user',
            'status' => 'active',
        ]);

        $token = $customer->createToken('android')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/admin/rooms')
            ->assertStatus(403);
    }

    public function test_admin_token_without_enrollment_is_blocked(): void
    {
        $admin = $this->admin([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ]);

        $token = $admin->createToken('admin-mobile', ['admin'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/admin/rooms')
            ->assertStatus(403)
            ->assertJsonPath('error', 'two_factor_enrollment_required');
    }

    public function test_two_factor_requires_a_six_digit_code(): void
    {
        $admin = $this->admin();

        $this->withHeader('Authorization', 'Bearer '.$this->challenge($admin->email))
            ->postJson('/api/v1/admin/auth/two-factor', ['code' => '12'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }
}
