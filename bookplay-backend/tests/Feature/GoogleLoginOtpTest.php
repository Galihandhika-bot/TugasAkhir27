<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GoogleLoginOtpTest extends TestCase
{
    use RefreshDatabase;

    private function googleCode(User $user, string $code = '123456', string $purpose = 'google_login'): EmailVerificationCode
    {
        return EmailVerificationCode::create([
            'email' => $user->email,
            'code_hash' => Hash::make($code),
            'purpose' => $purpose,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
        ]);
    }

    public function test_google_login_otp_verifies_active_user_and_returns_token(): void
    {
        $user = User::factory()->create([
            'name' => 'Google User',
            'email' => 'google-user@example.test',
            'status' => 'active',
        ]);
        $record = $this->googleCode($user);

        $response = $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'google-user@example.test',
            'code' => '123456',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.email', 'google-user@example.test')
            ->assertJsonPath('data.user.status', 'active');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertNotNull($record->fresh()->consumed_at);
    }

    public function test_google_login_otp_wrong_code_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'google-wrong@example.test',
            'status' => 'active',
        ]);
        $record = $this->googleCode($user);

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'google-wrong@example.test',
            'code' => '000000',
        ])->assertStatus(422)->assertJsonPath('error', 'otp_invalid');

        $this->assertSame(1, $record->fresh()->attempts);
        $this->assertNull($record->fresh()->consumed_at);
    }

    public function test_google_login_otp_expired_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'google-expired@example.test',
            'status' => 'active',
        ]);
        $record = $this->googleCode($user);
        $record->update(['expires_at' => now()->subMinute()]);

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'google-expired@example.test',
            'code' => '123456',
        ])->assertStatus(422)->assertJsonPath('error', 'otp_expired');
    }

    public function test_resend_otp_sends_new_google_login_code_for_active_user(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'google-resend@example.test',
            'status' => 'active',
        ]);
        $record = $this->googleCode($user);
        $record->forceFill(['created_at' => now()->subMinutes(5)])->save();

        $this->postJson('/api/v1/auth/resend-otp', ['email' => 'google-resend@example.test'])
            ->assertOk()
            ->assertJsonPath('success', true);

        Mail::assertSent(OtpCodeMail::class);
        $this->assertSame(1, EmailVerificationCode::query()
            ->where('email', 'google-resend@example.test')
            ->where('purpose', 'google_login')
            ->whereNull('consumed_at')
            ->count());
    }

    public function test_active_user_without_pending_code_gets_already_verified(): void
    {
        User::factory()->create([
            'email' => 'google-nocode@example.test',
            'status' => 'active',
        ]);

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'google-nocode@example.test',
            'code' => '123456',
        ])->assertStatus(422)->assertJsonPath('error', 'already_verified');
    }

    public function test_registered_user_can_still_set_nickname_via_profile(): void
    {
        $user = User::factory()->create(['status' => 'active', 'name' => 'Player']);
        $token = $user->createToken('android')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson('/api/v1/profile', ['name' => 'Raka'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Raka');

        $this->assertSame('Raka', $user->fresh()->name);
    }
}
