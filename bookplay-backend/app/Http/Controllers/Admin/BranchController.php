<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Branch::class);

        return view('admin.branches.index', [
            'branches' => Branch::query()
                ->withCount(['rooms', 'staff', 'bookings'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Branch::class);

        return view('admin.branches.form', ['branch' => new Branch(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Branch::class);

        $branch = Branch::create($this->validated($request) + [
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLogger::log('branch.create', "Cabang {$branch->name} dibuat.", $branch);

        return redirect()->route('admin.branches.index')
            ->with('success', "Cabang {$branch->name} dibuat. Lengkapi alamat dan telepon agar tampil di aplikasi.");
    }

    public function edit(Branch $branch): View
    {
        Gate::authorize('update', $branch);

        return view('admin.branches.form', compact('branch'));
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        Gate::authorize('update', $branch);

        $branch->update($this->validated($request, $branch) + [
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLogger::log('branch.update', "Cabang {$branch->name} diperbarui.", $branch);

        return redirect()->route('admin.branches.index')->with('success', "Cabang {$branch->name} diperbarui.");
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        Gate::authorize('delete', $branch);

        $upcoming = $branch->bookings()
            ->whereDate('booking_date', '>=', today())
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        if ($upcoming) {
            return back()->withErrors([
                'branch' => "Cabang {$branch->name} masih memiliki booking mendatang. Selesaikan atau batalkan dulu sebelum menonaktifkan.",
            ]);
        }

        if ($branch->rooms()->exists() || $branch->bookings()->exists() || $branch->staff()->exists()) {
            $branch->update(['is_active' => false]);

            return redirect()->route('admin.branches.index')
                ->with('success', "Cabang {$branch->name} dinonaktifkan karena sudah memiliki data. Riwayat tetap tersimpan.");
        }

        $branch->delete();

        return redirect()->route('admin.branches.index')->with('success', 'Cabang dihapus.');
    }

    /** Ganti cabang aktif (super admin saja). */
    public function switch(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $data = $request->validate([
            'branch_id' => ['required', 'integer'],
        ], [], ['branch_id' => 'cabang']);

        if ((int) $data['branch_id'] === 0) {
            $request->session()->put('admin_active_branch_id', 0);

            return redirect()->route('admin.dashboard')->with('success', 'Menampilkan gabungan semua cabang.');
        }

        $branch = Branch::query()->find((int) $data['branch_id']);

        if ($branch === null) {
            return back()->withErrors(['branch_id' => 'Cabang tidak ditemukan.']);
        }

        if (! $branch->is_active) {
            return back()->withErrors(['branch_id' => "Cabang {$branch->name} sedang nonaktif."]);
        }

        $request->session()->put('admin_active_branch_id', $branch->id);

        return redirect()->route('admin.dashboard')->with('success', "Cabang aktif: {$branch->name}.");
    }

    private function validated(Request $request, ?Branch $branch = null): array
    {
        return $request->validate([
            'code' => [
                'required', 'string', 'max:20',
                Rule::unique('branches', 'code')->ignore($branch?->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ], [], [
            'code' => 'kode cabang',
            'name' => 'nama cabang',
            'city' => 'kota',
            'address' => 'alamat',
            'phone' => 'telepon',
        ]);
    }
}
