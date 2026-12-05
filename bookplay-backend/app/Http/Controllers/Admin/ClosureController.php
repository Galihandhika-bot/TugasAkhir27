<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClosureRequest;
use App\Models\Branch;
use App\Models\Closure;
use App\Models\Room;
use App\Services\ClosureActions;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Hari libur / penutupan per tanggal (B4).
 *
 * Admin cabang hanya mengelola cabangnya sendiri; super admin memilih cabang
 * lewat pemilih cabang di menu atas. Aturan duplikat, pesan, dan log dipusatkan
 * di `ClosureActions` supaya web dan API tidak bercabang (A1/A6).
 */
class ClosureController extends Controller
{
    public function __construct(
        private readonly BranchContext $branch,
        private readonly ClosureActions $closures,
    ) {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $branchId = $this->branch->id();

        $closures = Closure::query()
            ->with(['branch', 'room'])
            ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))
            ->when($request->filled('month') && $request->date('month') !== null, function ($query) use ($request): void {
                $query->whereBetween('date', [
                    $request->date('month')->startOfMonth()->toDateString(),
                    $request->date('month')->endOfMonth()->toDateString(),
                ]);
            })
            ->orderBy('date')
            ->get();

        $rooms = $branchId === null
            ? collect()
            : Room::query()->where('branch_id', $branchId)->orderBy('name')->get(['id', 'name']);

        return view('admin.closures.index', [
            'closures' => $closures,
            'rooms' => $rooms,
            'branchId' => $branchId,
            'branches' => $request->user()->isSuperAdmin() ? Branch::query()->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function store(StoreClosureRequest $request): RedirectResponse
    {
        $branchId = $this->branch->id();
        if ($branchId === null) {
            return back()
                ->withErrors(['branch_id' => 'Pilih cabang tertentu di menu atas sebelum menambah hari libur.'])
                ->withInput();
        }

        $validated = $request->validated();

        $roomId = $validated['room_id'] ?? null;

        if ($roomId !== null && ! Room::query()->whereKey($roomId)->where('branch_id', $branchId)->exists()) {
            return back()
                ->withErrors(['room_id' => 'Ruangan itu bukan milik cabang yang dipilih.'])
                ->withInput();
        }

        if ($this->closures->duplicateExists($branchId, (string) $validated['date'], $roomId)) {
            return back()->withErrors(['date' => 'Tanggal ini sudah ditandai tutup.'])->withInput();
        }

        $this->closures->create($branchId, $validated);

        return back()->with('success', 'Tanggal tutup ditambahkan.');
    }

    public function destroy(Request $request, Closure $closure): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless($this->branch->allows($closure->branch_id), 403);

        $this->closures->delete($closure);

        return back()->with('success', 'Tanggal tutup dihapus.');
    }
}
