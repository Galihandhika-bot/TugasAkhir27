<?php

namespace App\Services;

use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Pembuatan akun staf — dipakai web (`Admin\StaffController@store`) dan API
 * (`Api\AdminController@storeStaff`) supaya aturan dan efek sampingnya sama (A1/A6).
 *
 * Kata sandi sementara dibuat server dan hanya dikembalikan sekali; pemilik akun
 * wajib memindai QR Google Authenticator saat login pertama (2FA belum aktif).
 */
class StaffActions
{
    /**
     * @param  array{name: string, email: string, role: string, branch_id?: int|null}  $data
     * @return array{user: User, password: string}
     */
    public function create(array $data): array
    {
        $password = Str::password(12, symbols: false);

        $role = (string) $data['role'];

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($password),
            'role' => $role,
            'status' => 'active',
            'branch_id' => $role === 'super_admin' ? null : (int) $data['branch_id'],
            'email_verified_at' => now(),
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_used_at' => null,
        ]);

        if ($role === 'admin') {
            $user->adminBranches()->syncWithoutDetaching([(int) $data['branch_id']]);
        }

        ActivityLogger::log(
            'staff.store',
            "Akun staf {$user->email} dibuat (".$this->roleLabel($user->fresh('branch')).').',
            $user
        );

        return ['user' => $user->fresh('branch'), 'password' => $password];
    }

    private function roleLabel(User $user): string
    {
        if ($user->role === 'super_admin') {
            return 'super admin (semua cabang)';
        }

        return 'admin '.($user->branch?->name ?? 'tanpa cabang');
    }
}
