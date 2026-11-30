<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminLoginOtpTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
        ], $attributes));
    }

    private function login(): void
    {
        $this->post(route('admin.login.store'), [
            'email' => 'admin@example.test',
            'password' => 'password123',
        ])->assertRedirect(route('admin.otp.show'));
    }

    private function lastCode(): string
    {
        return Mail::sent(OtpCodeMail::class)->last()->code;
    }

    public function test_valid_password_only_starts_verification_and_sends_a_code(): void
    {
        $admin = $this->admin();
        Mail::fake();

        $this->login();

        $this->assertGuest();
        Mail::assertSent(OtpCodeMail::class, fn (OtpCodeMail $mail) => $mail->purpose === 'admin_login');
        $this->assertDatabaseHas('email_verification_codes', [
            'email' => $admin->email,
            'purpose' => 'admin_login',
        ]);
    }

    public function test_wrong_password_never_sends_a_code(): void
    {
        $this->admin();
        Mail::fake();

        $this->post(route('admin.login.store'), [
            'email' => 'admin@example.test',
            'password' => 'salah-total',
        ])->assertSessionHasErrors('email');

        Mail::assertNothingSent();
        $this->assertGuest();
    }

    public function test_customer_account_cannot_start_admin_verification(): void
    {
        User::factory()->create([
            'email' => 'customer@example.test',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'active',
        ]);
        Mail::fake();

        $this->post(route('admin.login.store'), [
            'email' => 'customer@example.test',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_correct_code_logs_the_admin_in_and_consumes_it(): void
    {
        $admin = $this->admin();
        Mail::fake();

        $this->login();
        $code = $this->lastCode();

        $this->post(route('admin.otp.verify'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('email_verification_codes', [
            'email' => $admin->email,
            'purpose' => 'admin_login',
        ]);
        $this->assertNotNull(EmailVerificationCode::query()->latest('id')->first()->consumed_at);

        // Kode yang sama tidak bisa dipakai dua kali.
        $this->post(route('admin.logout'));
        $this->post(route('admin.otp.verify'), ['code' => $code])
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_code_is_locked_after_three_wrong_attempts(): void
    {
        $this->admin();
        Mail::fake();

        $this->login();

        $this->post(route('admin.otp.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('admin.otp.verify'), ['code' => '111111'])->assertSessionHasErrors('code');
        $this->post(route('admin.otp.verify'), ['code' => '222222'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_expired_code_is_rejected(): void
    {
        $this->admin();
        Mail::fake();

        $this->login();
        $code = $this->lastCode();

        $this->travel(11)->minutes();

        $this->post(route('admin.otp.verify'), ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_resend_respects_the_cooldown_and_then_sends_a_new_code(): void
    {
        $this->admin();
        Mail::fake();

        $this->login();

        $this->post(route('admin.otp.resend'))->assertSessionHasErrors('code');
        Mail::assertSent(OtpCodeMail::class, 1);

        $this->travel(61)->seconds();

        $this->post(route('admin.otp.resend'))
            ->assertRedirect(route('admin.otp.show'))
            ->assertSessionHas('status');
        Mail::assertSent(OtpCodeMail::class, 2);
    }

    public function test_otp_page_requires_a_started_login(): void
    {
        $this->get(route('admin.otp.show'))->assertRedirect(route('admin.login'));
    }
}
