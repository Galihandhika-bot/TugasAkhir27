<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Bundle;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\RoomFacility;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function rooms(Request $request): JsonResponse
    {
        $rooms = Room::query()->with(['category', 'photos'])->orderBy('type')->paginate(50);
        $rooms->getCollection()->transform(fn (Room $room) => array_merge($room->toArray(), [
            'photos' => $room->photosForApi(),
            'cover_url' => $room->coverUrl(),
        ]));

        return response()->json(['data' => $rooms]);
    }

    public function storeRoom(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required_without:room_category_id', 'nullable', 'string', 'max:255'],
            'room_category_id' => ['nullable', 'integer', 'exists:room_categories,id'],
            'price_per_hour' => ['required', 'integer', 'min:0'],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:999'],
            'status' => ['nullable', 'string', 'max:255'],
            'is_closed' => ['nullable', 'boolean'],
        ]);

        $room = Room::create($this->withRoomCategory($validated));

        return response()->json(['data' => $room->load('category')], 201);
    }

    public function updateRoom(Request $request, Room $room): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'nullable', 'string', 'max:255'],
            'room_category_id' => ['sometimes', 'nullable', 'integer', 'exists:room_categories,id'],
            'price_per_hour' => ['sometimes', 'integer', 'min:0'],
            'quantity' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'status' => ['sometimes', 'string', 'max:255'],
            'is_closed' => ['sometimes', 'boolean'],
        ]);

        $room->update($this->withRoomCategory($validated));

        return response()->json(['data' => $room->fresh()->load('category')]);
    }

    public function deleteRoom(Request $request, Room $room): JsonResponse
    {
        if ($room->bookings()->exists()) {
            $room->update(['status' => 'Unavailable', 'is_closed' => true]);

            return response()->json(['data' => $room->fresh(), 'message' => 'Room deactivated because it has booking history.']);
        }

        $room->delete();

        return response()->json(['message' => 'Room deleted.']);
    }

    public function roomCategories(Request $request): JsonResponse
    {
        $categories = RoomCategory::query()->withCount(['rooms', 'bundles', 'facilities'])->orderBy('name')->get();

        return response()->json(['data' => $categories]);
    }

    public function storeRoomCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:room_categories,name'],
            'is_active' => ['nullable', 'boolean'],
            'tv_size_inch' => ['nullable', 'integer', 'min:0', 'max:255'],
            'playstation_count' => ['nullable', 'integer', 'min:0', 'max:255'],
            'controller_count' => ['nullable', 'integer', 'min:0', 'max:255'],
            'seat_type' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'privacy_type' => ['sometimes', 'in:shared,private'],
            'additional_facilities' => ['nullable', 'string'],
        ]);

        $category = RoomCategory::create($validated);

        return response()->json(['data' => $category], 201);
    }

    public function updateRoomCategory(Request $request, RoomCategory $roomCategory): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', 'unique:room_categories,name,'.$roomCategory->id],
            'is_active' => ['sometimes', 'boolean'],
            'tv_size_inch' => ['nullable', 'integer', 'min:0', 'max:255'],
            'playstation_count' => ['nullable', 'integer', 'min:0', 'max:255'],
            'controller_count' => ['nullable', 'integer', 'min:0', 'max:255'],
            'seat_type' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'privacy_type' => ['sometimes', 'in:shared,private'],
            'additional_facilities' => ['nullable', 'string'],
        ]);

        $roomCategory->update($validated);

        return response()->json(['data' => $roomCategory->fresh()]);
    }

    public function roomFacilities(Request $request, RoomCategory $roomCategory): JsonResponse
    {
        $facilities = $roomCategory->facilities()->orderBy('sort_order')->get();

        return response()->json(['data' => $facilities]);
    }

    public function storeRoomFacility(Request $request, RoomCategory $roomCategory): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $maxSortOrder = $roomCategory->facilities()->max('sort_order') ?? -1;

        $facility = $roomCategory->facilities()->create($validated + [
            'sort_order' => $validated['sort_order'] ?? $maxSortOrder + 1,
        ]);

        return response()->json(['data' => $facility], 201);
    }

    public function updateRoomFacility(Request $request, RoomCategory $roomCategory, RoomFacility $roomFacility): JsonResponse
    {
        abort_unless($roomFacility->room_category_id === $roomCategory->id, 404);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $roomFacility->update($validated);

        return response()->json(['data' => $roomFacility->fresh()]);
    }

    public function deleteRoomFacility(Request $request, RoomCategory $roomCategory, RoomFacility $roomFacility): JsonResponse
    {
        abort_unless($roomFacility->room_category_id === $roomCategory->id, 404);

        $roomFacility->delete();

        return response()->json(['message' => 'Facility deleted.']);
    }

    public function reorderRoomFacilities(Request $request, RoomCategory $roomCategory): JsonResponse
    {
        $order = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:room_facilities,id'],
        ]);

        foreach ($order['order'] as $index => $id) {
            RoomFacility::where('id', $id)
                ->where('room_category_id', $roomCategory->id)
                ->update(['sort_order' => $index]);
        }

        return response()->json(['message' => 'Facilities reordered.']);
    }

    private function withRoomCategory(array $data): array
    {
        $categoryId = $data['room_category_id'] ?? null;
        if ($categoryId === null) {
            return $data;
        }

        $category = RoomCategory::query()->findOrFail($categoryId);
        $data['room_category_id'] = $category->id;
        $data['type'] = $category->name;

        return $data;
    }

    public function deleteFnbCategory(Request $request, FnbCategory $category): JsonResponse
    {
        $items = $category->items()->withCount('bookingItems')->get();
        $withHistory = $items->filter(fn ($item) => $item->booking_items_count > 0);

        if ($withHistory->isNotEmpty()) {
            return response()->json([
                'message' => "Category {$category->name} cannot be deleted because {$withHistory->count()} of its menu item(s) are used in booking history.",
            ], 422);
        }

        $deletedItems = $items->count();

        DB::transaction(function () use ($category, $items): void {
            foreach ($items as $item) {
                $item->delete();
            }
            $category->delete();
        });

        return response()->json(['message' => 'Category deleted.', 'deleted_items' => $deletedItems]);
    }

    public function deleteFnbItem(Request $request, FnbItem $item): JsonResponse
    {
        if ($item->bookingItems()->exists()) {
            $item->update(['is_available' => false]);

            return response()->json(['data' => $item->fresh(), 'message' => 'Menu item deactivated because it has booking history.']);
        }

        $item->delete();

        return response()->json(['message' => 'Item deleted.']);
    }

    public function deleteBundle(Request $request, Bundle $bundle): JsonResponse
    {
        if ($bundle->bookings()->exists()) {
            $bundle->update(['is_active' => false]);

            return response()->json(['data' => $bundle->fresh(), 'message' => 'Bundle deactivated because it has booking history.']);
        }

        $bundle->delete();

        return response()->json(['message' => 'Bundle deleted.']);
    }

    public function fnbCategories(Request $request): JsonResponse
    {
        $categories = FnbCategory::query()->with('items')->orderBy('name')->get();

        return response()->json(['data' => $categories]);
    }

    public function storeFnbCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:fnb_categories,name'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category = FnbCategory::create($validated);

        return response()->json(['data' => $category], 201);
    }

    public function fnbItems(Request $request): JsonResponse
    {
        $items = FnbItem::query()->with('category')->orderBy('name')->get();

        return response()->json(['data' => $items]);
    }

    public function storeFnbItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fnb_category_id' => ['required', 'integer', 'exists:fnb_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0'],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $item = FnbItem::create($validated);

        return response()->json(['data' => $item->load('category')], 201);
    }

    public function updateFnbItem(Request $request, FnbItem $item): JsonResponse
    {
        $validated = $request->validate([
            'fnb_category_id' => ['sometimes', 'integer', 'exists:fnb_categories,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'price' => ['sometimes', 'integer', 'min:0'],
            'quantity' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        $item->update($validated);

        return response()->json(['data' => $item->fresh()->load('category')]);
    }

    public function bundles(Request $request): JsonResponse
    {
        $bundles = Bundle::query()->with('category')->orderBy('name')->get();

        return response()->json(['data' => $bundles]);
    }

    public function storeBundle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'included_description' => ['required', 'string'],
            'price' => ['required', 'integer', 'min:0'],
            'room_type' => ['required_without:room_category_id', 'nullable', 'string', 'max:255'],
            'room_category_id' => ['nullable', 'integer', 'exists:room_categories,id'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:24'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $bundle = Bundle::create($this->withRoomCategory($validated));

        return response()->json(['data' => $bundle->load('category')], 201);
    }

    public function operatingHours(Request $request): JsonResponse
    {
        $hours = OperatingHour::query()->orderBy('day_of_week')->get();

        return response()->json(['data' => $hours]);
    }

    public function updateOperatingHour(Request $request, OperatingHour $operatingHour): JsonResponse
    {
        $validated = $request->validate([
            'open_time' => ['nullable', 'date_format:H:i', 'required_if:is_open,true'],
            'close_time' => ['nullable', 'date_format:H:i', 'required_if:is_open,true', 'after:open_time'],
            'is_open' => ['nullable', 'boolean'],
        ]);

        $operatingHour->update($validated);

        return response()->json(['data' => $operatingHour->fresh()]);
    }

    public function bookings(Request $request): JsonResponse
    {
        $bookings = Booking::query()
            ->with(['user', 'room', 'bundle', 'items', 'transaction', 'ticket'])
            ->latest()
            ->paginate(20);

        return response()->json(['data' => $bookings]);
    }

    public function users(Request $request): JsonResponse
    {
        $users = User::query()->orderBy('name')->get();

        return response()->json(['data' => $users]);
    }
}
