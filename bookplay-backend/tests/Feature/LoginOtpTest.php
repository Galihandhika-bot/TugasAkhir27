<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Login pelanggan dua langkah: kata sandi (plus captcha bila aktif) lalu OTP email.
 * Captcha sengaja dimatikan di kelas ini supaya fokus ke alur OTP.
 */
class LoginOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.turnstile.secret_key' => null]);
        Mail::fake();
    }

    private function user(string $email = 'pelanggan@example.test', string $status = 'active'): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => $status,
        ]);
    }

    private function codeFromLastMail(): string
    {
        $code = '';
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    public function test_login_does_not_return_a_token_before_otp(): void
    {
        $this->user();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.test',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('data.email', 'pelanggan@example.test')
            ->assertJsonMissingPath('data.token');

        Mail::assertSent(OtpCodeMail::class);
        $this->assertDatabaseHas('email_verification_codes', [
            'email' => 'pelanggan@example.test',
            'purpose' => 'login',
        ]);
    }

    public function test_login_with_otp_returns_a_token(): void
    {
        $this->user();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.test',
            'password' => 'password123',
        ])->assertOk();

        $code = $this->codeFromLastMail();

        $token = $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'pelanggan@example.test',
            'code' => $code,
        ])->assertOk()->assertJsonStructure(['data' => ['token', 'user']])->json('data.token');

        // Token hasil verifikasi OTP benar-benar bisa dipakai.
        $this->withToken($token)->getJson('/api/v1/branches')->assertOk();
    }

    public function test_wrong_password_never_sends_a_login_code(): void
    {
        $this->user();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.test',
            'password' => 'salah-sekali',
        ])->assertStatus(422);

        Mail::assertNothingSent();
    }

    public function test_pending_user_gets_a_login_code_and_becomes_active_after_verifying(): void
    {
        $this->user('pending@example.test', 'pending');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pending@example.test',
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('data.email', 'pending@example.test');

        $code = $this->codeFromLastMail();

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'pending@example.test',
            'code' => $code,
        ])->assertOk()->assertJsonStructure(['data' => ['token']]);

        $this->assertSame('active', User::where('email', 'pending@example.test')->value('status'));
    }

    public function test_inactive_user_cannot_start_login(): void
    {
        $this->user('blocked@example.test', 'inactive');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'blocked@example.test',
            'password' => 'password123',
        ])->assertStatus(422);

        Mail::assertNothingSent();
    }

    public function test_login_code_can_be_resent(): void
    {
        $this->user();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.test',
            'password' => 'password123',
        ])->assertOk();

        $firstCode = $this->codeFromLastMail();

        // Cooldown 60 detik: mundurkan waktu kode pertama supaya kirim ulang diizinkan.
        EmailVerificationCode::query()->where('purpose', 'login')->update(['created_at' => now()->subMinutes(2)]);

        $this->postJson('/api/v1/auth/resend-otp', ['email' => 'pelanggan@example.test'])
            ->assertOk()
            ->assertJsonPath('data.email', 'pelanggan@example.test');

        $this->assertNotSame($firstCode, $this->codeFromLastMail());
    }

    public function test_admin_account_cannot_use_customer_login_endpoint(): void
    {
        // Akun admin harus lewat konsol (kata sandi + Google Authenticator), bukan API pelanggan.
        User::factory()->create([
            'email' => 'admin.api@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin.api@example.test',
            'password' => 'password123',
        ])->assertStatus(422)->assertJson(['error' => 'admin_requires_console']);

        Mail::assertNothingSent();
    }

    public function test_wrong_login_code_is_rejected(): void
    {
        $this->user();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.test',
            'password' => 'password123',
        ])->assertOk();

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'pelanggan@example.test',
            'code' => '000000',
        ])->assertStatus(422);
    }
}
