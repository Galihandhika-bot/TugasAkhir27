<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function registerUser(string $email = 'otp@example.test'): string
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Otp User',
            'email' => $email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()
            ->assertJsonPath('data.email', $email)
            ->assertJsonMissingPath('data.token');

        $code = '';
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$code, $email): bool {
            $code = $mail->code;

            return $mail->hasTo($email);
        });

        return $code;
    }

    public function test_register_creates_pending_user_and_sends_otp(): void
    {
        $code = $this->registerUser();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertDatabaseHas('users', [
            'email' => 'otp@example.test',
            'status' => 'pending',
        ]);
        $this->assertSame(1, EmailVerificationCode::where('email', 'otp@example.test')->count());

        $record = EmailVerificationCode::where('email', 'otp@example.test')->firstOrFail();
        $this->assertNotSame($code, $record->code_hash);
        $this->assertTrue($record->expires_at->isFuture());
    }

    public function test_verify_with_correct_code_activates_account_and_returns_token(): void
    {
        $code = $this->registerUser();

        $response = $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'otp@example.test',
            'code' => $code,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.email', 'otp@example.test')
            ->assertJsonPath('data.user.status', 'active');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertNotNull(User::where('email', 'otp@example.test')->firstOrFail()->email_verified_at);
        $this->assertNotNull(EmailVerificationCode::where('email', 'otp@example.test')->firstOrFail()->consumed_at);
    }

    public function test_wrong_code_increments_attempts_and_returns_error(): void
    {
        $this->registerUser();

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'otp@example.test',
            'code' => '000000',
        ])->assertStatus(422)->assertJsonPath('error', 'otp_invalid');

        $this->assertSame(1, EmailVerificationCode::where('email', 'otp@example.test')->firstOrFail()->attempts);
        $this->assertSame('pending', User::where('email', 'otp@example.test')->firstOrFail()->status);
    }

    public function test_expired_code_is_rejected(): void
    {
        $code = $this->registerUser();

        EmailVerificationCode::where('email', 'otp@example.test')
            ->update(['expires_at' => now()->subMinute()]);

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'otp@example.test',
            'code' => $code,
        ])->assertStatus(422)->assertJsonPath('error', 'otp_expired');
    }

    public function test_three_wrong_attempts_consume_code(): void
    {
        $code = $this->registerUser();

        // Percobaan 1 dan 2 masih memberi sisa kesempatan.
        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'otp@example.test',
            'code' => '000000',
        ])->assertStatus(422)
            ->assertJsonPath('error', 'otp_invalid')
            ->assertJsonPath('message', 'Kode OTP salah. Sisa percobaan: 2.');

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'otp@example.test',
            'code' => '000000',
        ])->assertStatus(422)
            ->assertJsonPath('error', 'otp_invalid')
            ->assertJsonPath('message', 'Kode OTP salah. Sisa percobaan: 1.');

        // Percobaan ke-3 menutup kode.
        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'otp@example.test',
            'code' => '000000',
        ])->assertStatus(422)->assertJsonPath('error', 'otp_too_many_attempts');

        // Kode yang benar pun tidak bisa dipakai lagi.
        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'otp@example.test',
            'code' => $code,
        ])->assertStatus(422)->assertJsonPath('error', 'otp_too_many_attempts');
    }

    public function test_resend_is_blocked_during_cooldown_and_allowed_after(): void
    {
        $this->registerUser();

        $this->postJson('/api/v1/auth/resend-otp', ['email' => 'otp@example.test'])
            ->assertStatus(422)
            ->assertJsonPath('error', 'otp_cooldown');

        $this->travel(61)->seconds();

        Mail::fake();
        $this->postJson('/api/v1/auth/resend-otp', ['email' => 'otp@example.test'])
            ->assertOk()
            ->assertJsonPath('success', true);

        Mail::assertSent(OtpCodeMail::class);
        $this->assertSame(2, EmailVerificationCode::where('email', 'otp@example.test')->count());
    }

    public function test_pending_user_login_starts_email_verification_instead_of_failing(): void
    {
        $this->registerUser();

        // Login orang yang belum verifikasi tetap mengirim kode OTP, bukan ditolak.
        $this->postJson('/api/v1/auth/login', [
            'email' => 'otp@example.test',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('data.email', 'otp@example.test')
            ->assertJsonMissingPath('data.token');

        Mail::assertSent(OtpCodeMail::class);
    }

    public function test_resend_does_not_reveal_unknown_email(): void
    {
        $this->postJson('/api/v1/auth/resend-otp', ['email' => 'unknown@example.test'])
            ->assertOk()
            ->assertJsonPath('success', true);
    }
}
