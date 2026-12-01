<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\TwoFactorRecoveryCode;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Support\AdminTwoFactorLogin;
use Tests\TestCase;

/**
 * Login administrator: kata sandi + kode Google Authenticator (TOTP).
 * Tidak ada lagi OTP lewat email pada alur ini.
 */
class AdminTwoFactorLoginTest extends TestCase
{
    use AdminTwoFactorLogin;
    use RefreshDatabase;

    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin.dua.faktor@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => Branch::query()->where('code', 'PSB-GDG')->value('id'),
        ], $attributes));
    }

    private function startLogin(string $email = 'admin.dua.faktor@example.test', string $password = 'password123')
    {
        return $this->post(route('admin.login.store'), [
            'email' => $email,
            'password' => $password,
        ]);
    }

    public function test_password_step_does_not_grant_a_session_and_sends_no_email(): void
    {
        $this->admin();
        Mail::fake();

        $this->startLogin()->assertRedirect(route('admin.two-factor.show'));

        $this->assertGuest();
        Mail::assertNothingSent();
        $this->assertDatabaseMissing('email_verification_codes', [
            'purpose' => 'admin_login',
        ]);
    }

    public function test_valid_google_authenticator_code_logs_the_admin_in(): void
    {
        $admin = $this->admin();

        $this->startLogin()->assertRedirect(route('admin.two-factor.show'));

        $this->post(route('admin.two-factor.verify'), ['code' => $this->totpCodeFor($admin)])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin->fresh());
        $this->assertNotNull($admin->fresh()->two_factor_last_used_at);
    }

    public function test_super_admin_can_login_with_google_authenticator(): void
    {
        $super = User::factory()->create([
            'email' => 'super.dua.faktor@example.test',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'status' => 'active',
            'branch_id' => null,
        ]);

        $this->startLogin('super.dua.faktor@example.test')->assertRedirect(route('admin.two-factor.show'));
        $this->post(route('admin.two-factor.verify'), ['code' => $this->totpCodeFor($super)])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($super->fresh());
        $this->assertSame(0, (int) session('admin_active_branch_id'));
    }

    public function test_wrong_code_is_rejected_and_counts_down_attempts(): void
    {
        $admin = $this->admin();
        $wrong = $this->totpCodeFor($admin, app(TotpService::class)->currentTimeSlice() - 10);

        $this->startLogin();

        $response = $this->post(route('admin.two-factor.verify'), ['code' => $wrong]);
        $response->assertSessionHasErrors('code');
        $this->assertStringContainsString('Sisa percobaan: 4', (string) session('errors')->first('code'));

        $this->assertGuest();
    }

    public function test_expired_code_is_rejected(): void
    {
        $admin = $this->admin();
        $expired = $this->totpCodeFor($admin, app(TotpService::class)->currentTimeSlice() - 5);

        $this->startLogin();
        $this->post(route('admin.two-factor.verify'), ['code' => $expired])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_code_cannot_be_replayed(): void
    {
        $admin = $this->admin();
        $code = $this->totpCodeFor($admin);

        $this->startLogin();
        $this->post(route('admin.two-factor.verify'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'));

        $this->post(route('admin.logout'));
        $this->startLogin();

        // Kode yang sama (pada jendela waktu yang sama) tidak boleh dipakai dua kali.
        $this->post(route('admin.two-factor.verify'), ['code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_too_many_wrong_codes_end_the_pending_session(): void
    {
        $admin = $this->admin();
        $wrong = $this->totpCodeFor($admin, app(TotpService::class)->currentTimeSlice() - 10);

        $this->startLogin();

        for ($i = 0; $i < 4; $i++) {
            $this->post(route('admin.two-factor.verify'), ['code' => $wrong])
                ->assertSessionHasErrors('code');
        }

        $this->post(route('admin.two-factor.verify'), ['code' => $wrong])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        // Sesi verifikasi dibatalkan: kode benar pun tidak bisa dipakai lagi.
        $this->post(route('admin.two-factor.verify'), ['code' => $this->totpCodeFor($admin)])
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_two_factor_page_requires_a_started_login(): void
    {
        $this->get(route('admin.two-factor.show'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.two-factor.verify'), ['code' => '123456'])
            ->assertRedirect(route('admin.login'));
    }

    public function test_recovery_code_logs_in_once_and_cannot_be_reused(): void
    {
        $admin = $this->admin();
        $code = 'ABCD-EFGH';
        TwoFactorRecoveryCode::create([
            'user_id' => $admin->id,
            'code_hash' => Hash::make($code),
        ]);

        $this->startLogin();
        $this->post(route('admin.two-factor.recovery'), ['recovery_code' => $code])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin->fresh());

        $this->assertNotNull(
            TwoFactorRecoveryCode::where('user_id', $admin->id)->first()->used_at
        );

        $this->post(route('admin.logout'));
        $this->startLogin();
        $this->post(route('admin.two-factor.recovery'), ['recovery_code' => $code])
            ->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_admin_without_two_factor_is_forced_to_enroll_before_the_dashboard(): void
    {
        $legacy = User::factory()->withoutTwoFactor()->create([
            'email' => 'admin.lama@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => Branch::query()->where('code', 'PSB-GDG')->value('id'),
        ]);

        $this->startLogin('admin.lama@example.test')
            ->assertRedirect(route('admin.two-factor.setup'));

        // Belum bisa masuk dasbor sebelum enrollment selesai.
        $this->assertGuest();
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.two-factor.setup'))->assertOk();
    }

    public function test_enrollment_saves_encrypted_secret_and_issues_single_use_recovery_codes(): void
    {
        $admin = User::factory()->withoutTwoFactor()->create([
            'email' => 'admin.baru.2fa@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => Branch::query()->where('code', 'PSB-GDG')->value('id'),
        ]);

        $this->startLogin('admin.baru.2fa@example.test')->assertRedirect(route('admin.two-factor.setup'));

        $page = $this->get(route('admin.two-factor.setup'))->assertOk();
        $page->assertSee('Aktifkan Google Authenticator');

        // Secret tersimpan di session hanya selama enrollment, lalu dipakai untuk kode pertama.
        $secret = session('admin_2fa_enroll_secret');
        $this->assertIsString($secret);
        $this->assertSame(32, strlen($secret));

        $code = app(TotpService::class)->code($secret);

        $this->post(route('admin.two-factor.confirm'), ['code' => $code])
            ->assertRedirect(route('admin.two-factor.recovery-codes'));

        $this->assertAuthenticated();

        $fresh = $admin->fresh();
        $this->assertTrue($fresh->hasTwoFactorEnabled());

        // Secret tersimpan terenkripsi: nilai mentah di database bukan secret aslinya.
        $raw = DB::table('users')->where('id', $admin->id)->value('two_factor_secret');
        $this->assertNotSame($secret, $raw);
        $this->assertSame($secret, $fresh->two_factor_secret);

        $this->assertSame(8, $fresh->twoFactorRecoveryCodes()->count());
        $this->assertSame(8, $fresh->twoFactorRecoveryCodes()->whereNotNull('code_hash')->count());

        // Halaman kode pemulihan tampil sekali lalu dibersihkan.
        $this->get(route('admin.two-factor.recovery-codes'))->assertOk()->assertSee('kode pemulihan', false);
        $this->post(route('admin.two-factor.recovery-codes.done'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.two-factor.recovery-codes'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_wrong_confirmation_code_does_not_activate_two_factor(): void
    {
        $admin = User::factory()->withoutTwoFactor()->create([
            'email' => 'admin.salah.kode@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => Branch::query()->where('code', 'PSB-GDG')->value('id'),
        ]);

        $this->startLogin('admin.salah.kode@example.test');
        $this->get(route('admin.two-factor.setup'));

        $this->post(route('admin.two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertFalse($admin->fresh()->hasTwoFactorEnabled());
        $this->assertGuest();
    }

    public function test_customer_account_cannot_use_admin_login(): void
    {
        $customer = User::factory()->create([
            'email' => 'pelanggan@example.test',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->startLogin('pelanggan@example.test')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_session_without_enrollment_is_pushed_to_setup(): void
    {
        $legacy = User::factory()->withoutTwoFactor()->create([
            'email' => 'sesi.lama@example.test',
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => Branch::query()->where('code', 'PSB-GDG')->value('id'),
        ]);

        // Sesi lama (sebelum 2FA diwajibkan) tetap tidak bisa membuka dasbor.
        $this->actingAs($legacy)->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.two-factor.setup'));
    }
}
