<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Models\Branch;
use App\Models\User;
use App\Services\AdminReauth;
use App\Services\StaffActions;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Branch::class);

        return view('admin.staff.index', [
            'staff' => User::query()
                ->whereIn('role', ['admin', 'super_admin'])
                ->with('branch')
                ->orderBy('name')
                ->get(),
            'branches' => Branch::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Tambah akun staf baru (super admin). Kata sandi sementara dibuat server dan
     * hanya ditampilkan sekali di pesan sukses; 2FA wajib dipasang saat login pertama.
     */
    public function store(StoreStaffRequest $request, StaffActions $actions): RedirectResponse
    {
        $result = $actions->create($request->validated());

        $target = $result['user'];

        return back()->with(
            'success',
            "Akun {$target->email} dibuat sebagai {$this->roleLabel($target)}. "
            ."Kata sandi sementara: {$result['password']} — tampil sekali, minta pemilik akun segera menggantinya."
        );
    }

    public function update(Request $request, User $user, AdminReauth $reauth): RedirectResponse
    {
        Gate::authorize('viewAny', Branch::class);

        if ($user->is($request->user())) {
            return back()->withErrors(['staff' => 'Tidak bisa mengubah peran akun sendiri.']);
        }

        $data = $request->validate([
            'role' => ['required', Rule::in(['admin', 'super_admin'])],
            'branch_id' => [
                Rule::requiredIf($request->input('role') === 'admin'),
                'nullable', 'integer', Rule::exists('branches', 'id'),
            ],
        ], [], [
            'role' => 'peran',
            'branch_id' => 'cabang',
        ]);

        // Naik/turun peran super admin = pindah tingkat akses, jadi diperlakukan
        // sebagai login ulang: kata sandi + kode 2FA admin yang sedang bertindak.
        $touchesSuperAdmin = $data['role'] !== $user->role
            && ($user->role === 'super_admin' || $data['role'] === 'super_admin');

        if ($touchesSuperAdmin) {
            $failure = $reauth->failure(
                $request->user(),
                $request->input('password'),
                $request->input('code')
            );

            if ($failure !== null) {
                return back()->withErrors(['password' => $failure]);
            }
        }

        if ($user->role === 'super_admin' && $data['role'] !== 'super_admin') {
            $otherSuperAdmins = User::query()
                ->where('role', 'super_admin')
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherSuperAdmins === 0) {
                return back()->withErrors(['staff' => 'Minimal harus ada satu super admin aktif.']);
            }
        }

        $user->update([
            'role' => $data['role'],
            'branch_id' => $data['role'] === 'super_admin' ? null : (int) $data['branch_id'],
        ]);

        $target = $user->fresh('branch');

        ActivityLogger::log('staff.update', "Peran {$user->email} diubah menjadi {$this->roleLabel($target)}.", $user, [
            'role' => $target, 'branch_id' => $user->branch_id,
        ]);

        return back()->with('success', "Akun {$user->email} sekarang {$this->roleLabel($target)}.");
    }

    private function roleLabel(User $user): string
    {
        if ($user->role === 'super_admin') {
            return 'super admin (semua cabang)';
        }

        return 'admin '.($user->branch?->name ?? 'tanpa cabang');
    }

    /**
     * Reset 2FA akun staf (hanya super admin). Secret TOTP dan kode pemulihan dihapus
     * sehingga pemilik akun wajib memindai QR baru saat login berikutnya.
     */
    public function resetTwoFactor(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('viewAny', Branch::class);

        if (! $request->user()->isSuperAdmin()) {
            abort(403, 'Hanya super admin yang boleh mereset 2FA.');
        }

        if ($user->is($request->user())) {
            return back()->withErrors(['staff' => 'Tidak bisa mereset 2FA akun sendiri dari halaman ini.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_used_at' => null,
        ])->save();

        $user->twoFactorRecoveryCodes()->delete();

        // Putuskan sesi login aktif akun tersebut (kalau tabel session dipakai).
        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        ActivityLogger::log(
            'staff.reset_2fa',
            "2FA {$user->email} direset super admin. Akun wajib aktivasi ulang Google Authenticator.",
            $user
        );

        return back()->with('success', "2FA {$user->email} direset. Akun akan diminta memindai QR Google Authenticator saat login berikutnya.");
    }
}
