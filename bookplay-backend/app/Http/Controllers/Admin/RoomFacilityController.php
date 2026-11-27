<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomFacilityRequest;
use App\Http\Requests\Admin\UpdateRoomFacilityRequest;
use App\Models\RoomCategory;
use App\Models\RoomFacility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoomFacilityController extends Controller
{
    public function index(Request $request, RoomCategory $roomCategory): View
    {
        Gate::authorize('viewAny', RoomFacility::class);

        $facilities = RoomFacility::query()
            ->where('room_category_id', $roomCategory->id)
            ->orderBy('sort_order')
            ->paginate(15)
            ->withQueryString();

        return view('admin.room-facilities.index', compact('roomCategory', 'facilities'));
    }

    public function create(RoomCategory $roomCategory): View
    {
        Gate::authorize('create', RoomFacility::class);

        return view('admin.room-facilities.form', [
            'roomCategory' => $roomCategory,
            'facility' => new RoomFacility(),
        ]);
    }

    public function store(StoreRoomFacilityRequest $request, RoomCategory $roomCategory): RedirectResponse
    {
        Gate::authorize('create', RoomFacility::class);

        $maxSortOrder = RoomFacility::where('room_category_id', $roomCategory->id)->max('sort_order') ?? -1;

        RoomFacility::create($request->validated() + [
            'room_category_id' => $roomCategory->id,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $maxSortOrder + 1,
        ]);

        return redirect()->route('admin.room-facilities.index', $roomCategory)
            ->with('success', 'Facility created.');
    }

    public function edit(RoomCategory $roomCategory, RoomFacility $roomFacility): View
    {
        Gate::authorize('update', $roomFacility);

        abort_unless($roomFacility->room_category_id === $roomCategory->id, 404);

        return view('admin.room-facilities.form', [
            'roomCategory' => $roomCategory,
            'facility' => $roomFacility,
        ]);
    }

    public function update(UpdateRoomFacilityRequest $request, RoomCategory $roomCategory, RoomFacility $roomFacility): RedirectResponse
    {
        Gate::authorize('update', $roomFacility);

        abort_unless($roomFacility->room_category_id === $roomCategory->id, 404);

        $roomFacility->update($request->validated() + [
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.room-facilities.index', $roomCategory)
            ->with('success', 'Facility updated.');
    }

    public function destroy(RoomCategory $roomCategory, RoomFacility $roomFacility): RedirectResponse
    {
        Gate::authorize('delete', $roomFacility);

        abort_unless($roomFacility->room_category_id === $roomCategory->id, 404);

        $roomFacility->delete();

        return redirect()->route('admin.room-facilities.index', $roomCategory)
            ->with('success', 'Facility deleted.');
    }

    public function reorder(Request $request, RoomCategory $roomCategory): RedirectResponse
    {
        Gate::authorize('update', RoomFacility::class);

        $order = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:room_facilities,id'],
        ]);

        foreach ($order['order'] as $index => $id) {
            RoomFacility::where('id', $id)
                ->where('room_category_id', $roomCategory->id)
                ->update(['sort_order' => $index]);
        }

        return redirect()->route('admin.room-facilities.index', $roomCategory)
            ->with('success', 'Facilities reordered.');
    }
}