<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ApiPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'player@playbook.test',
            'password' => Hash::make('oldpassword'),
            'role' => 'user',
            'status' => 'active',
            'email_verified_at' => now(),
        ], $overrides));
    }

    private function codeFromMail(): string
    {
        $code = '';
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return $mail->purpose === 'reset_password';
        });

        return $code;
    }

    public function test_forgot_password_sends_code_for_active_user(): void
    {
        Mail::fake();
        $this->user();

        $response = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'player@playbook.test']);

        $response->assertOk()->assertJsonPath('success', true);
        Mail::assertSent(OtpCodeMail::class, 1);
        $this->assertDatabaseHas('email_verification_codes', [
            'email' => 'player@playbook.test',
            'purpose' => 'reset_password',
        ]);
    }

    public function test_forgot_password_does_not_reveal_unknown_email(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'tidak-ada@playbook.test']);

        $response->assertOk()->assertJsonPath('success', true);
        Mail::assertNothingSent();
        $this->assertDatabaseMissing('email_verification_codes', ['email' => 'tidak-ada@playbook.test']);
    }

    public function test_reset_password_changes_password_and_revokes_tokens(): void
    {
        Mail::fake();
        $user = $this->user();
        $user->createToken('hp-lain');

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        $code = $this->codeFromMail();

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'code' => $code,
            'password' => 'password-baru-123',
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        // Aplikasi memakai keberadaan `data` sebagai tanda berhasil.
        $response->assertJsonPath('data.message', 'Kata sandi berhasil diperbarui.');
        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count(), 'Semua token lama harus dicabut.');

        // Kode hanya bisa dipakai sekali.
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'code' => $code,
            'password' => 'password-lain-456',
        ])->assertStatus(422)->assertJsonPath('error', 'otp_not_found');
    }

    public function test_reset_password_rejects_wrong_code_and_counts_attempts(): void
    {
        Mail::fake();
        $user = $this->user();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        $code = $this->codeFromMail();
        $wrong = $code === '000000' ? '111111' : '000000';

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'code' => $wrong,
            'password' => 'password-baru-123',
        ]);

        $response->assertStatus(422)->assertJsonPath('error', 'otp_invalid');
        // Pesan harus menyebut kode salah dan sandi belum berubah.
        $message = (string) $response->json('message');
        $this->assertStringContainsString('Kode OTP salah', $message);
        $this->assertStringContainsString('Kata sandi belum diubah', $message);

        $this->assertTrue(Hash::check('oldpassword', $user->fresh()->password), 'Sandi tidak boleh berubah.');
        $this->assertDatabaseHas('email_verification_codes', [
            'email' => $user->email,
            'purpose' => 'reset_password',
            'attempts' => 1,
        ]);
    }

    public function test_three_wrong_reset_attempts_close_the_code(): void
    {
        Mail::fake();
        $user = $this->user();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        $code = $this->codeFromMail();
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'code' => $wrong,
            'password' => 'password-baru-123',
        ])->assertStatus(422)
            ->assertJsonPath('error', 'otp_invalid')
            ->assertJsonPath('message', 'Kode OTP salah. Kata sandi belum diubah. Sisa percobaan: 2.');

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'code' => $wrong,
            'password' => 'password-baru-123',
        ])->assertStatus(422)->assertJsonPath('error', 'otp_invalid');

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'code' => $wrong,
            'password' => 'password-baru-123',
        ])->assertStatus(422)->assertJsonPath('error', 'otp_too_many_attempts');

        // Setelah 3 kali salah, kode yang benar tidak berlaku lagi.
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'code' => $code,
            'password' => 'password-baru-123',
        ])->assertStatus(422)->assertJsonPath('error', 'otp_too_many_attempts');

        $this->assertTrue(Hash::check('oldpassword', $user->fresh()->password));
    }

    public function test_reset_password_rejects_expired_code(): void
    {
        Mail::fake();
        $user = $this->user();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        $code = $this->codeFromMail();

        \App\Models\EmailVerificationCode::query()
            ->where('email', $user->email)
            ->update(['expires_at' => now()->subMinute()]);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'code' => $code,
            'password' => 'password-baru-123',
        ])->assertStatus(422)->assertJsonPath('error', 'otp_expired');
    }

    public function test_new_password_can_be_used_to_login(): void
    {
        Mail::fake();
        $user = $this->user();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        $code = $this->codeFromMail();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'code' => $code,
            'password' => 'password-baru-123',
        ])->assertOk();

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password-baru-123',
        ])->assertOk()->assertJsonPath('data.user.email', $user->email);
    }
}
