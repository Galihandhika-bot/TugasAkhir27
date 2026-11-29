<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AdminResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_receives_reset_link_and_can_set_a_new_password(): void
    {
        Notification::fake();

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('old-password'),
        ]);

        $this->get(route('admin.password.request'))->assertOk()->assertSee('Lupa kata sandi');

        $this->post(route('admin.password.email'), ['email' => $admin->email])
            ->assertRedirect()
            ->assertSessionHas('success');

        Notification::assertSentTo($admin, AdminResetPasswordNotification::class);

        $token = null;
        Notification::assertSentTo($admin, AdminResetPasswordNotification::class, function ($notification) use (&$token) {
            $token = $notification->toMail(new User())->viewData['url'] ?? null;

            return true;
        });

        $this->assertNotNull($token);
        $path = parse_url($token, PHP_URL_PATH);
        $this->assertStringContainsString('/admin/reset-password/', (string) $path);

        $resetToken = basename((string) $path);

        $this->get(route('admin.password.reset', ['token' => $resetToken, 'email' => $admin->email]))
            ->assertOk()
            ->assertSee('Buat kata sandi baru');

        $this->post(route('admin.password.store'), [
            'token' => $resetToken,
            'email' => $admin->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('admin.login'));

        $this->assertTrue(Hash::check('new-password-123', $admin->fresh()->password));
    }

    public function test_customers_do_not_receive_admin_reset_links(): void
    {
        Notification::fake();

        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);

        $this->post(route('admin.password.email'), ['email' => $customer->email])
            ->assertRedirect()
            ->assertSessionHas('success');

        Notification::assertNothingSent();
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->post(route('admin.password.email'), ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');
    }
}
