<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use App\Support\ActivityLogger;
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

    public function update(Request $request, User $user): RedirectResponse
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
}
