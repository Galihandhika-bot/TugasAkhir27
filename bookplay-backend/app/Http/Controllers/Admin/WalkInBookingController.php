<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreWalkInBookingRequest;
use App\Models\FnbItem;
use App\Models\Room;
use App\Services\WalkInBooking;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * B3: form booking walk-in untuk kasir (pelanggan datang langsung).
 */
class WalkInBookingController extends Controller
{
    public function __construct(
        private readonly BranchContext $branch,
        private readonly WalkInBooking $walkIn,
    ) {
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $branchId = $this->branch->id();

        return view('admin.bookings.walk-in', [
            'branchId' => $branchId,
            'rooms' => $branchId === null
                ? collect()
                : Room::query()->where('branch_id', $branchId)->orderBy('name')->get(['id', 'name', 'price_per_hour']),
            'fnbItems' => $branchId === null
                ? collect()
                : FnbItem::query()->where('branch_id', $branchId)->where('is_available', true)->orderBy('name')->get(['id', 'name', 'price', 'quantity']),
        ]);
    }

    public function store(StoreWalkInBookingRequest $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $branchId = $this->branch->id();
        if ($branchId === null) {
            return back()->withErrors(['branch_id' => 'Pilih cabang tertentu di menu atas sebelum membuat booking walk-in.'])->withInput();
        }

        $payload = $request->validated();
        $payload['branch_id'] = $branchId;
        $payload['check_in_now'] = $request->boolean('check_in_now');

        try {
            $booking = $this->walkIn->create($payload, (int) $request->user()->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('success', 'Booking walk-in '.$booking->booking_code.' dibuat.');
    }
}
