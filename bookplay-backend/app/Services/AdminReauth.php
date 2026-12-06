<?php

namespace App\Services;

use App\Models\TwoFactorRecoveryCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Verifikasi ulang identitas admin: kata sandi + kode Google Authenticator.
 *
 * Dipakai untuk aksi sensitif yang tidak boleh terjadi hanya karena sesi masih
 * hidup. Sesuai aturan produk, mengganti cabang aktif (super admin) dan
 * berpindah peran diperlakukan sebagai "login ulang": admin harus mengetik
 * ulang kata sandi dan kode 2FA terbaru.
 */
class AdminReauth
{
    public function __construct(private readonly TotpService $totp) {}

    /**
     * Pesan kesalahan bila verifikasi gagal, atau null bila lolos.
     */
    public function failure(User $user, ?string $password, ?string $code): ?string
    {
        if (! $user->hasTwoFactorEnabled()) {
            return 'Google Authenticator belum aktif. Aktifkan dulu sebelum mengganti cabang atau peran.';
        }

        $password = (string) $password;

        if ($password === '' || ! Hash::check($password, (string) $user->password)) {
            return 'Kata sandi salah. Ganti cabang perlu login ulang.';
        }

        $code = preg_replace('/\s+/', '', (string) $code) ?? '';

        if ($code === '') {
            return 'Masukkan kode Google Authenticator 6 digit.';
        }

        // Kode TOTP normal.
        if (preg_match('/^\d+$/', $code) === 1
            && $this->totp->verify((string) $user->two_factor_secret, $code) !== null) {
            return null;
        }

        // Kode pemulihan sekali pakai, untuk admin yang kehilangan ponsel.
        $record = $user->twoFactorRecoveryCodes()
            ->whereNull('used_at')
            ->get()
            ->first(fn (TwoFactorRecoveryCode $row) => Hash::check(strtoupper($code), (string) $row->code_hash));

        if ($record === null) {
            return 'Kode Google Authenticator salah atau sudah kedaluwarsa.';
        }

        $record->forceFill(['used_at' => now()])->save();

        return null;
    }

    public function passes(User $user, ?string $password, ?string $code): bool
    {
        return $this->failure($user, $password, $code) === null;
    }
}
