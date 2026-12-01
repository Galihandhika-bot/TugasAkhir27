<?php

namespace Tests\Support;

use App\Models\User;
use App\Services\TotpService;

/**
 * Bantuan untuk menguji login admin dua langkah (kata sandi + Google Authenticator).
 */
trait AdminTwoFactorLogin
{
    protected string $adminTwoFactorSecret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    /** Aktifkan TOTP dengan secret yang diketahui supaya kode bisa dihitung. */
    protected function enableTwoFactorFor(User $user): User
    {
        $user->forceFill([
            'two_factor_secret' => $this->adminTwoFactorSecret,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_used_at' => null,
        ])->save();

        return $user->refresh();
    }

    protected function totpCodeFor(User $user, ?int $timeSlice = null): string
    {
        return app(TotpService::class)->code((string) $user->two_factor_secret, $timeSlice);
    }

    /** Login penuh: email + kata sandi, lalu kode TOTP. */
    protected function loginAdmin(User $user, string $password = 'password123'): void
    {
        $this->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('admin.two-factor.show'));

        $this->post(route('admin.two-factor.verify'), [
            'code' => $this->totpCodeFor($user),
        ])->assertRedirect(route('admin.dashboard'));
    }
}
