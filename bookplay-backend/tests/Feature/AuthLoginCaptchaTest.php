<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthLoginCaptchaTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
            'services.turnstile.verify_url' => self::VERIFY_URL,
            'services.turnstile.expected_hostnames' => [],
        ]);
    }

    private function activeUser(): User
    {
        return User::factory()->create([
            'email' => 'pelanggan@example.test',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'active',
        ]);
    }

    public function test_login_requires_a_captcha_token(): void
    {
        $this->activeUser();
        Http::fake();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.test',
            'password' => 'password123',
        ])->assertStatus(422)->assertJson(['error' => 'captcha_required']);

        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_login_succeeds_with_a_valid_captcha_token(): void
    {
        $this->activeUser();
        Mail::fake();

        Http::fake([
            self::VERIFY_URL => Http::response(['success' => true, 'hostname' => 'example.test'], 200),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.test',
            'password' => 'password123',
            'cf-turnstile-response' => 'valid-token',
        ])->assertOk()
            ->assertJsonPath('data.email', 'pelanggan@example.test')
            ->assertJsonMissingPath('data.token');

        Mail::assertSent(OtpCodeMail::class);

        Http::assertSent(function ($request) {
            return $request->url() === self::VERIFY_URL
                && $request['secret'] === 'test-secret-key'
                && $request['response'] === 'valid-token';
        });
    }

    public function test_login_is_rejected_when_cloudflare_refuses_the_token(): void
    {
        $this->activeUser();

        Http::fake([
            self::VERIFY_URL => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']], 200),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.test',
            'password' => 'password123',
            'cf-turnstile-response' => 'expired-token',
        ])->assertStatus(422)->assertJson(['error' => 'captcha_failed']);
    }

    public function test_login_is_rejected_when_the_verify_request_fails(): void
    {
        $this->activeUser();

        Http::fake([self::VERIFY_URL => Http::response('server error', 500)]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.test',
            'password' => 'password123',
            'cf-turnstile-response' => 'some-token',
        ])->assertStatus(422)->assertJson(['error' => 'captcha_failed']);
    }

    public function test_unexpected_hostname_is_rejected(): void
    {
        config(['services.turnstile.expected_hostnames' => ['bookplay.example.test']]);
        $this->activeUser();

        Http::fake([
            self::VERIFY_URL => Http::response(['success' => true, 'hostname' => 'evil.example.test'], 200),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.test',
            'password' => 'password123',
            'cf-turnstile-response' => 'valid-token',
        ])->assertStatus(422)->assertJson(['error' => 'captcha_failed']);
    }

    public function test_register_still_uses_otp_without_captcha(): void
    {
        Http::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Budi Santoso',
            'email' => 'baru@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(201);

        Http::assertNothingSent();
    }

    public function test_widget_page_renders_the_site_key(): void
    {
        $this->get('/api/v1/auth/turnstile-widget')
            ->assertOk()
            ->assertSee('test-site-key', false);
    }

    public function test_widget_page_still_loads_when_captcha_is_disabled(): void
    {
        config(['services.turnstile.site_key' => null]);

        $this->get('/api/v1/auth/turnstile-widget')->assertOk();
    }

    public function test_login_without_captcha_when_server_has_no_secret(): void
    {
        config(['services.turnstile.secret_key' => null]);
        $this->activeUser();
        Http::fake();
        Mail::fake();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pelanggan@example.test',
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('data.email', 'pelanggan@example.test');

        Http::assertNothingSent();
        Mail::assertSent(OtpCodeMail::class);
    }
}
