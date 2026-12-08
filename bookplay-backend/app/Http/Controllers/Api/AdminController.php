<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\BranchNotificationMail;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Bundle;
use App\Models\Closure;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Report;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\RoomFacility;
use App\Models\RoomPhoto;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use App\Http\Requests\Admin\RescheduleBookingRequest;
use App\Http\Requests\Admin\StoreClosureRequest;
use App\Http\Requests\Admin\UpdateAppSettingsRequest;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Http\Requests\Admin\StoreWalkInBookingRequest;
use App\Http\Requests\Admin\UpdateBookingItemsRequest;
use App\Http\Requests\Admin\UpdateBookingPaymentRequest;
use App\Http\Requests\Admin\UpdateBookingStatusRequest;
use App\Services\BookingActions;
use App\Services\FnbCategoryActions;
use App\Services\DashboardSummary;
use App\Services\RoomPhotoActions;
use App\Services\RoomPhotoUploader;
use App\Services\TransactionActions;
use App\Support\ActivityLogger;
use App\Support\BranchContext;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\BundleActions;
use App\Services\OperatingHourActions;
use App\Services\AdminReauth;
use App\Services\BranchActions;
use App\Services\ReportSummary;
use App\Services\StaffActions;
use App\Services\ClosureActions;
use App\Services\AppSettings;

class AdminController extends Controller
{
    public function __construct(
        private readonly BranchContext $branch,
        private readonly DashboardSummary $summary,
        private readonly BookingActions $bookingActions,
        private readonly TransactionActions $transactionActions,
        private readonly RoomPhotoUploader $photoUploader,
        private readonly RoomPhotoActions $photoActions,
        private readonly BundleActions $bundles,
        private readonly OperatingHourActions $hours,
        private readonly ReportSummary $reports,
        private readonly BranchActions $branchActions,
        private readonly ClosureActions $closures,
        private readonly AppSettings $appSettings,
    ) {
    }

    public function rooms(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Room::class);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:available,maintenance,unavailable,Available,Maintenance,Unavailable'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = trim((string) ($validated['q'] ?? $validated['search'] ?? ''));
        $status = isset($validated['status']) ? strtolower((string) $validated['status']) : '';

        $rooms = $this->branch->scope(Room::query())
            ->with(['category', 'photos'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('type', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderBy('type')
            ->paginate(50);
        $rooms->getCollection()->transform(fn (Room $room) => $this->roomPayload($room));

        return response()->json(['data' => $rooms]);
    }

    /** Bagian 7: detail room (dipakai form ubah di aplikasi). */
    public function room(Request $request, Room $room): JsonResponse
    {
        Gate::authorize('view', $room);

        $room->load(['category', 'photos']);

        return response()->json(['data' => $this->roomPayload($room)]);
    }

    /** Bentuk payload room untuk aplikasi mobile (docs/api-admin.md bagian 7). */
    private function roomPayload(Room $room): array
    {
        return array_merge($room->toArray(), [
            'photos' => $room->photosForApi(),
            'cover_url' => $room->coverUrl(),
        ]);
    }

    public function storeRoom(Request $request): JsonResponse
    {
        Gate::authorize('create', Room::class);
        $branchId = $this->writableBranchId();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required_without:room_category_id', 'nullable', 'string', 'max:255'],
            'room_category_id' => ['nullable', 'integer', 'exists:room_categories,id'],
            'price_per_hour' => ['required', 'integer', 'min:0'],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:999'],
            'status' => ['nullable', 'string', 'max:255'],
            'is_closed' => ['nullable', 'boolean'],
        ]);

        $room = Room::create($this->withRoomCategory($validated) + ['branch_id' => $branchId]);

        return response()->json(['data' => $room->load('category')], 201);
    }

    public function updateRoom(Request $request, Room $room): JsonResponse
    {
        Gate::authorize('update', $room);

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
        Gate::authorize('delete', $room);

        if ($room->bookings()->exists()) {
            $room->update(['status' => 'Unavailable', 'is_closed' => true]);

            return response()->json(['data' => $room->fresh(), 'message' => 'Room deactivated because it has booking history.']);
        }

        $room->delete();

        return response()->json(['message' => 'Room deleted.']);
    }

    /** Bagian 7: unggah foto room (multipart `photos[]`). */
    public function storeRoomPhotos(Request $request, Room $room): JsonResponse
    {
        Gate::authorize('update', $room);

        $maxKb = (int) config('room_photos.max_kilobytes', 4096);
        $maxFiles = (int) config('room_photos.max_per_room', 8);

        $request->validate([
            'photos' => ['required', 'array', 'max:'.$maxFiles],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
        ], [
            'photos.required' => 'Pilih minimal satu foto untuk diunggah.',
            'photos.max' => "Maksimal {$maxFiles} foto per unggahan.",
            'photos.*.image' => 'Berkas harus berupa gambar.',
            'photos.*.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photos.*.max' => 'Ukuran tiap foto maksimal '.round($maxKb / 1024).' MB.',
        ]);

        $result = $this->photoUploader->store($room, $request->file('photos', []));

        if ($result['error'] !== null) {
            return response()->json([
                'success' => false,
                'message' => $result['error'],
            ], 422);
        }

        $room = $room->fresh(['photos', 'category']);

        return response()->json([
            'success' => true,
            'message' => $result['uploaded'].' foto berhasil diunggah.',
            'data' => [
                'uploaded' => $result['uploaded'],
                'photos' => $room->photosForApi(),
                'cover_url' => $room->coverUrl(),
            ],
        ], 201);
    }

    /** Bagian 7: jadikan foto sebagai cover. */
    public function setRoomPhotoCover(Room $room, RoomPhoto $photo): JsonResponse
    {
        Gate::authorize('update', $room);
        abort_unless($photo->room_id === $room->id, 404);

        $this->photoActions->setCover($room, $photo);
        $room = $room->fresh(['photos', 'category']);

        return response()->json([
            'success' => true,
            'message' => 'Foto utama diperbarui.',
            'data' => [
                'photos' => $room->photosForApi(),
                'cover_url' => $room->coverUrl(),
            ],
        ]);
    }

    /** Bagian 7: geser urutan foto (`direction` = up|down). */
    public function moveRoomPhoto(Request $request, Room $room, RoomPhoto $photo): JsonResponse
    {
        Gate::authorize('update', $room);
        abort_unless($photo->room_id === $room->id, 404);

        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $result = $this->photoActions->move($room, $photo, $validated['direction']);
        $fresh = $result['room'];

        return response()->json([
            'success' => true,
            'message' => 'Urutan foto diperbarui.',
            'data' => [
                'moved' => $result['moved'],
                'photos' => $fresh->photosForApi(),
                'cover_url' => $fresh->coverUrl(),
            ],
        ]);
    }

    /** Bagian 7: hapus foto (cover otomatis pindah bila perlu). */
    public function deleteRoomPhoto(Room $room, RoomPhoto $photo): JsonResponse
    {
        Gate::authorize('update', $room);
        abort_unless($photo->room_id === $room->id, 404);

        $fresh = $this->photoActions->delete($room, $photo);

        return response()->json([
            'success' => true,
            'message' => 'Foto dihapus.',
            'data' => [
                'photos' => $fresh->photosForApi(),
                'cover_url' => $fresh->coverUrl(),
            ],
        ]);
    }

    public function roomCategories(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', RoomCategory::class);

        $categories = RoomCategory::query()->withCount(['rooms', 'bundles', 'facilities'])->orderBy('name')->get();

        return response()->json(['data' => $categories]);
    }

    public function storeRoomCategory(Request $request): JsonResponse
    {
        Gate::authorize('create', RoomCategory::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:room_categories,name'],
            'price_per_hour' => ['nullable', 'integer', 'min:0'],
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
        Gate::authorize('update', $roomCategory);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', 'unique:room_categories,name,'.$roomCategory->id],
            'price_per_hour' => ['nullable', 'integer', 'min:0'],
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

    /** Bagian 8: hapus kategori = nonaktifkan (room & bundle tetap punya kategori). */
    public function deleteRoomCategory(Request $request, RoomCategory $roomCategory): JsonResponse
    {
        Gate::authorize('update', $roomCategory);

        $roomsCount = $roomCategory->rooms()->count();
        $bundlesCount = $roomCategory->bundles()->count();

        $roomCategory->update(['is_active' => false]);

        return response()->json([
            'message' => "Room category {$roomCategory->name} deactivated. {$roomsCount} room(s) and {$bundlesCount} bundle(s) keep their category.",
            'data' => $roomCategory->fresh(),
        ]);
    }

    public function roomFacilities(Request $request, RoomCategory $roomCategory): JsonResponse
    {
        Gate::authorize('viewAny', RoomFacility::class);

        $facilities = $roomCategory->facilities()->orderBy('sort_order')->get();

        return response()->json(['data' => $facilities]);
    }

    public function storeRoomFacility(Request $request, RoomCategory $roomCategory): JsonResponse
    {
        Gate::authorize('create', RoomFacility::class);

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
        Gate::authorize('update', $roomFacility);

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
        Gate::authorize('delete', $roomFacility);

        $roomFacility->delete();

        return response()->json(['message' => 'Facility deleted.']);
    }

    public function reorderRoomFacilities(Request $request, RoomCategory $roomCategory): JsonResponse
    {
        Gate::authorize('update', $roomCategory);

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

    /** Bagian 9: hapus kategori F&B = nonaktifkan kategori + itemnya (sama dengan web). */
    public function deleteFnbCategory(Request $request, FnbCategory $category, FnbCategoryActions $actions): JsonResponse
    {
        Gate::authorize('update', $category);

        $message = $actions->deactivate($category);

        return response()->json([
            'message' => $message,
            'data' => $category->fresh()->load('items'),
        ]);
    }

    public function deleteFnbItem(Request $request, FnbItem $item): JsonResponse
    {
        // Item yang sudah dipakai booking tidak dihapus permanen: dinonaktifkan.
        // Urutan cek mengikuti web `FnbItemController@destroy` supaya 403/200 sama.
        if ($item->bookingItems()->exists()) {
            Gate::authorize('deactivate', $item);
            $item->update(['is_available' => false]);

            return response()->json([
                'message' => "Menu item {$item->name} deactivated because it has booking history.",
                'data' => $item->fresh(),
            ]);
        }

        Gate::authorize('delete', $item);
        $item->delete();

        return response()->json(['message' => 'Item deleted.']);
    }

    public function deleteBundle(Request $request, Bundle $bundle): JsonResponse
    {
        // Bundle beriwayat tidak dihapus: dinonaktifkan (sama dengan web).
        if ($bundle->bookings()->exists()) {
            Gate::authorize('deactivate', $bundle);
            $bundle->update(['is_active' => false]);

            return response()->json([
                'message' => "Bundle {$bundle->name} was deactivated because it has booking history.",
                'data' => $bundle->fresh(),
            ]);
        }

        Gate::authorize('delete', $bundle);
        $bundle->delete();

        return response()->json(['message' => 'Bundle deleted.']);
    }

    public function fnbCategories(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', FnbCategory::class);

        $categories = FnbCategory::query()->with('items')->orderBy('name')->get();

        return response()->json(['data' => $categories]);
    }

    public function storeFnbCategory(Request $request): JsonResponse
    {
        Gate::authorize('create', FnbCategory::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:fnb_categories,name'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category = FnbCategory::create($validated);

        return response()->json(['data' => $category], 201);
    }

    /** Bagian 9: ubah kategori F&B (paritas dengan form web). */
    public function updateFnbCategory(Request $request, FnbCategory $category): JsonResponse
    {
        Gate::authorize('update', $category);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', 'unique:fnb_categories,name,'.$category->id],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category->update($validated);

        return response()->json(['data' => $category->fresh()->load('items')]);
    }

    public function fnbItems(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', FnbItem::class);

        $items = $this->branch->scope(FnbItem::query())
            ->with('category')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $items]);
    }

    /** Bagian 9: detail item F&B (dipakai form ubah). */
    public function fnbItem(Request $request, FnbItem $item): JsonResponse
    {
        Gate::authorize('view', $item);

        return response()->json(['data' => $item->load('category')]);
    }

    public function storeFnbItem(Request $request): JsonResponse
    {
        Gate::authorize('create', FnbItem::class);
        $branchId = $this->writableBranchId();

        $validated = $request->validate([
            // Web memakai `category_id` (form) dan API lama memakai `fnb_category_id`.
            // Keduanya diterima, lalu dipetakan ke kolom `fnb_category_id`.
            'category_id' => ['required_without:fnb_category_id', 'nullable', 'integer', 'exists:fnb_categories,id'],
            'fnb_category_id' => ['required_without:category_id', 'nullable', 'integer', 'exists:fnb_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0'],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $validated['fnb_category_id'] = $validated['fnb_category_id'] ?? $validated['category_id'];
        unset($validated['category_id']);

        $item = FnbItem::create($validated + ['branch_id' => $branchId]);

        return response()->json(['data' => $item->load('category')], 201);
    }

    public function updateFnbItem(Request $request, FnbItem $item): JsonResponse
    {
        Gate::authorize('update', $item);

        $validated = $request->validate([
            'category_id' => ['sometimes', 'integer', 'exists:fnb_categories,id'],
            'fnb_category_id' => ['sometimes', 'integer', 'exists:fnb_categories,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'price' => ['sometimes', 'integer', 'min:0'],
            'quantity' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('category_id', $validated)) {
            $validated['fnb_category_id'] = $validated['category_id'];
            unset($validated['category_id']);
        }

        $item->update($validated);

        return response()->json(['data' => $item->fresh()->load('category')]);
    }

    public function bundles(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Bundle::class);

        $bundles = $this->branch->scope(Bundle::query())
            ->with(['category', 'fnbItems'])
            ->withCount('bookings')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $bundles]);
    }

    public function storeBundle(Request $request): JsonResponse
    {
        Gate::authorize('create', Bundle::class);
        $branchId = $this->writableBranchId();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'included_description' => ['required', 'string'],
            'price' => ['required', 'integer', 'min:0'],
            'room_type' => ['required_without:room_category_id', 'nullable', 'string', 'max:255'],
            'room_category_id' => ['nullable', 'integer', 'exists:room_categories,id'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:24'],
            'is_active' => ['nullable', 'boolean'],
            'fnb_items' => ['sometimes', 'array'],
            'fnb_items.*.fnb_item_id' => ['required', 'integer', 'exists:fnb_items,id'],
            'fnb_items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $bundle = Bundle::create($this->bundles->withCategory($validated) + ['branch_id' => $branchId]);
        $this->bundles->syncFnbItems($bundle, $validated['fnb_items'] ?? []);

        return response()->json(['data' => $bundle->load(['category', 'fnbItems'])], 201);
    }

    /** Bagian 10: detail bundling (dipakai form ubah). */
    public function bundle(Request $request, Bundle $bundle): JsonResponse
    {
        Gate::authorize('view', $bundle);

        return response()->json(['data' => $bundle->load(['category', 'fnbItems'])]);
    }

    /** Bagian 10: ubah bundling — tipe room & item F&B memakai aturan yang sama dengan web. */
    public function updateBundle(Request $request, Bundle $bundle): JsonResponse
    {
        Gate::authorize('update', $bundle);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'included_description' => ['sometimes', 'required', 'string'],
            'price' => ['sometimes', 'required', 'integer', 'min:0'],
            'room_type' => ['sometimes', 'nullable', 'string', 'max:255'],
            'room_category_id' => ['sometimes', 'nullable', 'integer', 'exists:room_categories,id'],
            'duration_hours' => ['sometimes', 'required', 'integer', 'min:1', 'max:24'],
            'is_active' => ['sometimes', 'boolean'],
            'fnb_items' => ['sometimes', 'array'],
            'fnb_items.*.fnb_item_id' => ['required', 'integer', 'exists:fnb_items,id'],
            'fnb_items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $bundle->update($this->bundles->withCategory($validated));
        $this->bundles->syncFnbItems($bundle, $validated['fnb_items'] ?? []);

        return response()->json(['data' => $bundle->fresh()->load(['category', 'fnbItems'])]);
    }

    /** Bagian 14: log aktivitas (superadmin dan admin cabang, ter-scope cabang). */
    public function activityLogs(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ActivityLog::class);

        $validated = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $logs = $this->branch->scope(ActivityLog::query())
            ->with(['user', 'branch'])
            ->when(isset($validated['action']), fn ($query) => $query->where('action', $validated['action']))
            ->when(isset($validated['date']), fn ($query) => $query->whereDate('created_at', $validated['date']))
            ->when(isset($validated['q']), function ($query) use ($validated): void {
                $search = '%'.$validated['q'].'%';
                $query->where(function ($inner) use ($search): void {
                    $inner->where('description', 'like', $search)
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $search));
                });
            })
            ->latest()
            ->paginate((int) ($validated['per_page'] ?? 30));

        $actions = ActivityLog::query()->distinct()->orderBy('action')->pluck('action');

        return response()->json(['data' => $logs, 'actions' => $actions]);
    }

    /** Bagian 12: ringkasan laporan (pendapatan, okupansi, F&B, per cabang). */
    public function reports(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Report::class);

        [$startDate, $endDate, $roomId, $status] = $this->reports->filters($request);
        $data = $this->reports->data($startDate, $endDate, $roomId, $status);

        return response()->json([
            'data' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'room_id' => $roomId,
                'status' => $status,
                'revenue_total' => (int) $data['revenueTotal'],
                'bookings_count' => $data['bookingsCount'],
                'paid_count' => $data['paidCount'],
                'pending_count' => $data['pendingCount'],
                'fnb_total' => (int) $data['fnbTotal'],
                'revenue_by_date' => collect($data['revenueByDate'])
                    ->map(fn ($amount, $date) => ['date' => $date, 'amount' => (int) $amount])
                    ->values(),
                'occupancy' => $data['occupancy'],
                'fnb_top' => $data['fnbTop']->map(fn ($row) => [
                    'fnb_item_id' => $row->fnb_item_id,
                    'item_name' => $row->item_name,
                    'total_qty' => (int) $row->total_qty,
                    'total_subtotal' => (int) $row->total_subtotal,
                ])->values(),
                'branch_summary' => $data['branchSummary']->map(fn ($row) => [
                    'branch_id' => $row['branch']->id,
                    'branch_name' => $row['branch']->name,
                    'bookings' => $row['bookings'],
                    'paid' => $row['paid'],
                    'revenue' => $row['revenue'],
                    'fnb' => $row['fnb'],
                ])->values(),
            ],
        ]);
    }

    /** Bagian 12: unduh CSV laporan (isi kolom sama dengan web). */
    public function exportReportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('export', Report::class);

        [$startDate, $endDate, $roomId, $status] = $this->reports->filters($request);
        $rows = $this->reports->csvRows($startDate, $endDate, $roomId, $status);
        $filename = 'laporan-'.$startDate->format('Y-m-d').'_'.$endDate->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fputs($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Bagian 12: unduh PDF laporan (view sama dengan web). */
    public function exportReportPdf(Request $request): Response
    {
        Gate::authorize('export', Report::class);

        [$startDate, $endDate, $roomId, $status] = $this->reports->filters($request);
        $data = $this->reports->pdfData($startDate, $endDate, $roomId, $status);

        return Pdf::loadView('admin.reports.pdf', $data)
            ->download('laporan-'.$startDate->format('Y-m-d').'_'.$endDate->format('Y-m-d').'.pdf');
    }

    public function operatingHours(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', OperatingHour::class);

        $hours = $this->branch->scope(OperatingHour::query())->orderBy('day_of_week')->get();

        // `array_values` penting: tanpa itu PHP men-serialisasi kunci 0..6 menjadi
        // JSON array, dan klien yang mengharapkan objek gagal mem-parse.
        return response()->json([
            'data' => $hours->map(fn (OperatingHour $hour) => $this->hoursPayload($hour))->values(),
            'day_names' => array_values(OperatingHourActions::DAY_NAMES),
        ]);
    }

    /** Bagian 11: tambah jam operasional (paritas dengan form web). */
    public function storeOperatingHour(Request $request): JsonResponse
    {
        Gate::authorize('create', OperatingHour::class);

        $branchId = $this->writableBranchId();

        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'open_time' => ['nullable', 'date_format:H:i', 'required_if:is_open,true'],
            'close_time' => ['nullable', 'date_format:H:i', 'required_if:is_open,true', 'after:open_time'],
            'is_open' => ['nullable', 'boolean'],
        ]);

        if ($this->hours->duplicateExists((int) $validated['day_of_week'], $branchId)) {
            return response()->json([
                'message' => 'Jam operasional untuk hari itu sudah ada.',
                'errors' => ['day_of_week' => ['Jam operasional untuk hari itu sudah ada.']],
            ], 422);
        }

        $hour = OperatingHour::create(
            $this->hours->normalize($validated, $request->boolean('is_open')) + ['branch_id' => $branchId]
        );

        $dayName = $this->hours->dayName((int) $hour->day_of_week);

        return response()->json([
            'data' => $this->hoursPayload($hour->fresh()),
            'message' => "Operating hours for {$dayName} added.",
        ], 201);
    }

    /** Bentuk payload jam operasional: waktu dipangkas ke `H:i`. */
    private function hoursPayload(OperatingHour $hour): array
    {
        return array_merge($hour->toArray(), [
            'open_time' => $hour->open_time ? substr((string) $hour->open_time, 0, 5) : null,
            'close_time' => $hour->close_time ? substr((string) $hour->close_time, 0, 5) : null,
        ]);
    }

    /** Bagian 11: hapus jam operasional — booking pada hari itu ditolak sampai diatur lagi. */
    public function deleteOperatingHour(Request $request, OperatingHour $operatingHour): JsonResponse
    {
        Gate::authorize('delete', $operatingHour);

        return response()->json([
            'message' => $this->hours->delete($operatingHour),
        ]);
    }

    public function updateOperatingHour(Request $request, OperatingHour $operatingHour): JsonResponse
    {
        Gate::authorize('update', $operatingHour);

        $validated = $request->validate([
            'open_time' => ['nullable', 'date_format:H:i', 'required_if:is_open,true'],
            'close_time' => ['nullable', 'date_format:H:i', 'required_if:is_open,true', 'after:open_time'],
            'is_open' => ['nullable', 'boolean'],
        ]);

        $operatingHour->update($this->hours->normalize($validated, $request->boolean('is_open')));

        return response()->json(['data' => $this->hoursPayload($operatingHour->fresh())]);
    }

    /** Bagian 21: pengaturan aplikasi (super admin) — paritas halaman web Settings. */
    public function settings(): JsonResponse
    {
        abort_unless(request()->user()?->isSuperAdmin(), 403);

        return response()->json(['data' => $this->appSettings->all()]);
    }

    /** Bagian 21: simpan pengaturan aplikasi (nama usaha, kontak CS, kebijakan). */
    public function updateSettings(UpdateAppSettingsRequest $request): JsonResponse
    {
        $this->appSettings->put($request->validated());

        return response()->json([
            'data' => $this->appSettings->all(),
            'message' => 'Pengaturan aplikasi disimpan.',
        ]);
    }

    /** Bagian 11b: tanggal tutup cabang/room — paritas halaman web Closures. */
    public function closures(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Closure::class);

        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $closures = $this->branch->scope(Closure::query())
            ->with(['room', 'branch'])
            ->when($validated['month'] ?? null, function ($query, string $month): void {
                [$year, $monthNumber] = array_map('intval', explode('-', $month));
                $start = Carbon::create($year, $monthNumber, 1)->startOfMonth()->toDateString();
                $end = Carbon::create($year, $monthNumber, 1)->endOfMonth()->toDateString();
                $query->whereBetween('date', [$start, $end]);
            })
            ->orderBy('date')
            ->get();

        return response()->json([
            'data' => $closures->map(fn (Closure $closure) => $this->closures->payload($closure))->values(),
        ]);
    }

    /** Bagian 11b: tambah tanggal tutup (paritas halaman web). */
    public function storeClosure(StoreClosureRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $roomId = $validated['room_id'] ?? null;
        $branchIds = $this->closureBranchIds($validated['branch_id'] ?? null);

        // Penutupan satu room hanya masuk akal untuk satu cabang.
        if ($roomId !== null && count($branchIds) > 1) {
            $message = 'Pilih satu cabang bila hanya menutup satu ruangan.';

            return response()->json(['message' => $message, 'errors' => ['branch_id' => [$message]]], 422);
        }

        if ($roomId !== null && ! Room::query()->whereKey($roomId)->where('branch_id', $branchIds[0])->exists()) {
            $message = 'Ruangan itu bukan milik cabang yang dipilih.';

            return response()->json([
                'message' => $message,
                'errors' => ['room_id' => [$message]],
            ], 422);
        }

        $created = [];
        $skipped = 0;

        foreach ($branchIds as $branchId) {
            if ($this->closures->duplicateExists($branchId, (string) $validated['date'], $roomId)) {
                $skipped++;

                continue;
            }

            $created[] = $this->closures->create($branchId, array_merge($validated, ['room_id' => $roomId]));
        }

        if ($created === []) {
            $message = 'Tanggal ini sudah ditandai tutup.';

            return response()->json([
                'message' => $message,
                'errors' => ['date' => [$message]],
            ], 422);
        }

        $message = count($created) > 1
            ? 'Tanggal tutup ditambahkan untuk '.count($created).' cabang.'
            : 'Tanggal tutup ditambahkan.';

        if ($skipped > 0) {
            $message .= " {$skipped} cabang dilewati karena tanggalnya sudah tutup.";
        }

        return response()->json([
            'data' => $this->closures->payload($created[0]->fresh(['room', 'branch'])),
            'created_count' => count($created),
            'skipped_count' => $skipped,
            'message' => $message,
        ], 201);
    }

    /**
     * Cabang tujuan penambahan tanggal tutup.
     *
     * - `branch_id` kosong : cabang aktif (perilaku lama, termasuk admin cabang).
     * - `branch_id` = 0    : semua cabang aktif — hanya super admin.
     * - `branch_id` = N    : cabang itu — super admin, atau cabangnya sendiri.
     *
     * @return list<int>
     */
    private function closureBranchIds(int|string|null $requested): array
    {
        if ($requested === null) {
            return [$this->writableBranchId()];
        }

        $requested = (int) $requested;

        if ($requested === 0) {
            if (! $this->branch->isSuperAdmin()) {
                return [$this->writableBranchId()];
            }

            $ids = Branch::query()->where('is_active', true)->orderBy('name')->pluck('id')->all();

            if ($ids === []) {
                throw new HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'Belum ada cabang aktif.',
                ], 422));
            }

            return $ids;
        }

        if (! Branch::query()->whereKey($requested)->exists()) {
            $message = 'Cabang tidak ditemukan.';

            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => $message,
                'errors' => ['branch_id' => [$message]],
            ], 422));
        }

        if (! $this->branch->isSuperAdmin() && $requested !== $this->branch->id()) {
            $message = 'Anda hanya bisa mengatur cabang sendiri.';

            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => $message,
                'errors' => ['branch_id' => [$message]],
            ], 422));
        }

        return [$requested];
    }

    /** Bagian 11b: hapus tanggal tutup. */
    public function deleteClosure(Closure $closure): JsonResponse
    {
        Gate::authorize('delete', $closure);

        $this->closures->delete($closure);

        return response()->json(['message' => 'Tanggal tutup dihapus.']);
    }

    public function bookings(Request $request): JsonResponse    {
        Gate::authorize('viewAny', Booking::class);

        $validated = $request->validate([
            'status' => ['nullable', 'in:pending,confirmed,completed,cancelled'],
            'payment_status' => ['nullable', 'in:pending,paid,failed,refunded,expired'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $bookings = $this->branch->scope(Booking::query())
            ->with(['user', 'room', 'bundle', 'items', 'transaction', 'ticket', 'branch'])
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->when(isset($validated['date_from']), fn ($query) => $query->whereDate('booking_date', '>=', $validated['date_from']))
            ->when(isset($validated['date_to']), fn ($query) => $query->whereDate('booking_date', '<=', $validated['date_to']))
            ->when(isset($validated['q']), function ($query) use ($validated): void {
                $search = (string) $validated['q'];
                $query->where(function ($query) use ($search): void {
                    $query->where('booking_code', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%"));
                });
            })
            ->when(isset($validated['payment_status']), fn ($query) => $query->whereHas(
                'transaction',
                fn ($transaction) => $transaction->where('payment_status', $validated['payment_status'])
            ))
            ->latest()
            ->paginate($validated['per_page'] ?? 20);

        $bookings->getCollection()->transform(fn (Booking $booking) => $this->bookingPayload($booking));

        return response()->json(['data' => $bookings]);
    }

    public function booking(Request $request, Booking $booking): JsonResponse
    {
        Gate::authorize('view', $booking);

        $booking->load(['user', 'room', 'bundle', 'items.fnbItem', 'transaction', 'ticket', 'scanOverrideBy', 'branch']);

        return response()->json(['data' => $this->bookingPayload($booking)]);
    }

    public function updateBookingStatus(UpdateBookingStatusRequest $request, Booking $booking): JsonResponse
    {
        Gate::authorize('update', $booking);

        $booking = $this->bookingActions->updateStatus($booking, (string) $request->validated('status'));

        return response()->json([
            'success' => true,
            'message' => 'Status booking diperbarui.',
            'data' => $this->bookingPayload($booking),
        ]);
    }

    public function updateBookingPayment(UpdateBookingPaymentRequest $request, Booking $booking): JsonResponse
    {
        Gate::authorize('update', $booking);

        $booking = $this->bookingActions->updatePayment($booking, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran diperbarui.',
            'data' => $this->bookingPayload($booking),
        ]);
    }

    /** Ubah jadwal booking (durasi tetap) — dipakai layar Booking aplikasi admin. */
    public function rescheduleBooking(RescheduleBookingRequest $request, Booking $booking): JsonResponse
    {
        Gate::authorize('update', $booking);

        try {
            $booking = $this->bookingActions->reschedule($booking, $request->validated(), (int) $request->user()->id);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Jadwal tidak bisa diubah.',
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Jadwal booking diperbarui.',
            'data' => $this->bookingPayload($booking),
        ]);
    }

    /** B3: booking walk-in dibuat admin dari aplikasi/kasir. */
    public function storeWalkInBooking(StoreWalkInBookingRequest $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $branchId = $this->branch->id();
        if ($branchId === null) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih cabang tertentu sebelum membuat booking walk-in.',
            ], 422);
        }

        $payload = $request->validated();
        $payload['branch_id'] = $branchId;
        $payload['check_in_now'] = $request->boolean('check_in_now');

        try {
            $booking = app(\App\Services\WalkInBooking::class)->create($payload, (int) $request->user()->id);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Booking walk-in ditolak.',
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Booking walk-in '.$booking->booking_code.' dibuat.',
            'data' => $this->bookingPayload($booking->fresh(['user', 'room', 'bundle', 'items', 'transaction', 'ticket', 'branch'])),
        ], 201);
    }

    /** Ubah daftar F&B booking — `quantity` 0 menghapus item. */
    public function updateBookingItems(UpdateBookingItemsRequest $request, Booking $booking): JsonResponse
    {
        Gate::authorize('update', $booking);

        $items = collect($request->validated('items') ?? [])
            ->map(fn ($row) => ['fnb_item_id' => (int) $row['fnb_item_id'], 'quantity' => (int) $row['quantity']])
            ->all();

        try {
            $booking = $this->bookingActions->updateItems($booking, $items, (int) $request->user()->id);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Pesanan F&B tidak bisa diubah.',
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pesanan F&B diperbarui.',
            'data' => $this->bookingPayload($booking),
        ]);
    }

    public function cancelBooking(Request $request, Booking $booking): JsonResponse
    {
        Gate::authorize('update', $booking);

        if (! $this->bookingActions->canCancel($booking)) {
            return response()->json([
                'success' => false,
                'message' => 'Booking ini tidak dapat dibatalkan.',
            ], 422);
        }

        $booking = $this->bookingActions->cancel($booking);

        return response()->json([
            'success' => true,
            'message' => 'Booking dibatalkan.',
            'data' => $this->bookingPayload($booking),
        ]);
    }

    public function resendBookingReceipt(Request $request, Booking $booking): JsonResponse
    {
        Gate::authorize('update', $booking);

        try {
            $this->bookingActions->resendReceipt($booking);
        } catch (\Throwable $e) {
            Log::error('Failed to resend booking receipt from mobile.', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim invoice: '.$e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Invoice dikirim ulang ke email customer.',
        ]);
    }

    /** Bagian 5: daftar tiket cabang aktif. */
    public function tickets(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Ticket::class);

        // Sesi yang jamnya habis ditutup dulu supaya daftar tidak menampilkan
        // tiket yang sebenarnya sudah selesai.
        app(\App\Services\AutoCheckOut::class)->run($this->branch);

        $validated = $request->validate([
            'status' => ['nullable', 'in:unpaid,paid,used'],
            'stage' => ['nullable', 'in:ready,playing,done,all'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $stage = (string) ($validated['stage'] ?? 'all');

        $tickets = $this->branch->scopeRelation(Ticket::query(), 'booking')
            ->with(['booking.user', 'booking.room', 'booking.branch', 'booking.transaction'])
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->when($stage === 'ready', fn ($query) => $query->whereNull('checked_in_at'))
            ->when($stage === 'playing', fn ($query) => $query->whereNotNull('checked_in_at')->whereNull('checked_out_at'))
            ->when($stage === 'done', fn ($query) => $query->whereNotNull('checked_out_at'))
            ->when(isset($validated['date_from']), fn ($query) => $query->whereHas(
                'booking',
                fn ($booking) => $booking->whereDate('booking_date', '>=', $validated['date_from'])
            ))
            ->when(isset($validated['date_to']), fn ($query) => $query->whereHas(
                'booking',
                fn ($booking) => $booking->whereDate('booking_date', '<=', $validated['date_to'])
            ))
            ->when(isset($validated['q']), function ($query) use ($validated): void {
                $search = (string) $validated['q'];
                $query->where(function ($query) use ($search): void {
                    $query->where('ticket_code', 'like', "%{$search}%")
                        ->orWhereHas('booking', function ($booking) use ($search): void {
                            $booking->where('booking_code', 'like', "%{$search}%")
                                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%"));
                        });
                });
            })
            ->latest()
            ->paginate($validated['per_page'] ?? 20)
            ->withQueryString();

        $tickets->getCollection()->transform(fn (Ticket $ticket) => $this->ticketPayload($ticket));

        return response()->json(['data' => $tickets]);
    }

    /** Bagian 5: detail tiket (kode QR dibuat sekali saat pertama dibuka). */
    public function ticket(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        if ($ticket->ticket_code === null) {
            $ticket->update(['ticket_code' => 'BOOKPLAY:'.$ticket->booking->booking_code]);
            $ticket->refresh();
        }

        $ticket->load(['booking.user', 'booking.room', 'booking.branch', 'booking.transaction']);

        return response()->json(['data' => $this->ticketPayload($ticket)]);
    }

    /** Bentuk payload tiket untuk aplikasi mobile (docs/api-admin.md bagian 5). */
    private function ticketPayload(Ticket $ticket): array
    {
        $booking = $ticket->booking;
        $transaction = $booking?->transaction;
        $branch = $booking?->branch;

        return [
            'id' => $ticket->id,
            'ticket_code' => $ticket->ticket_code,
            'status' => $ticket->status,
            'checked_in_at' => optional($ticket->checked_in_at)->toIso8601String(),
            'checked_out_at' => optional($ticket->checked_out_at)->toIso8601String(),
            'can_check_out' => $ticket->checked_in_at !== null && $ticket->checked_out_at === null,
            'booking' => $booking === null ? null : [
                'id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'customer' => $booking->user?->name,
                'customer_email' => $booking->user?->email,
                'room' => $booking->room?->name,
                'branch' => $branch === null ? null : [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'code' => $branch->code,
                ],
                'booking_date' => optional($booking->booking_date)->toDateString(),
                'start_time' => substr((string) $booking->start_time, 0, 5),
                'end_time' => substr((string) $booking->end_time, 0, 5),
                'duration_hours' => $booking->duration_hours,
                'status' => $booking->status,
                'total_amount' => (int) $booking->total_amount,
                'payment_status' => $transaction?->payment_status,
                'payment_method' => $transaction?->payment_method,
            ],
        ];
    }

    /** Bagian 6: daftar transaksi cabang aktif. */
    public function transactions(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Transaction::class);

        $request->validate([
            'payment_status' => ['nullable', 'in:pending,paid,failed,refunded,expired'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $transactions = $this->transactionActions->filteredQuery($request)
            ->with(['booking.user', 'booking.room', 'booking.branch'])
            ->latest()
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        $transactions->getCollection()->transform(fn (Transaction $transaction) => $this->transactionPayload($transaction));

        return response()->json(['data' => $transactions]);
    }

    /** Bagian 6: detail transaksi. */
    public function transaction(Request $request, Transaction $transaction): JsonResponse
    {
        Gate::authorize('view', $transaction);

        $transaction->load(['booking.user', 'booking.room', 'booking.branch', 'booking.items.fnbItem', 'booking.ticket']);

        return response()->json(['data' => $this->transactionPayload($transaction, detail: true)]);
    }

    /** Bagian 6: ubah status pembayaran (efek samping sama dengan web). */
    public function updateTransactionStatus(Request $request, Transaction $transaction): JsonResponse
    {
        Gate::authorize('update', $transaction);

        $validated = $request->validate([
            'payment_status' => ['required', 'in:pending,paid,failed,refunded,expired'],
            'payment_method' => ['required', 'string', 'max:50'],
        ]);

        $transaction = $this->transactionActions->reconcile($transaction, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Status pembayaran diperbarui.',
            'data' => $this->transactionPayload($transaction, detail: true),
        ]);
    }

    /** Bentuk payload transaksi untuk aplikasi mobile (docs/api-admin.md bagian 6). */
    private function transactionPayload(Transaction $transaction, bool $detail = false): array
    {
        $booking = $transaction->booking;
        $branch = $booking?->branch;

        $payload = [
            'id' => $transaction->id,
            'amount' => (int) $transaction->amount,
            'payment_status' => $transaction->payment_status,
            'payment_method' => $transaction->payment_method,
            'paid_at' => optional($transaction->paid_at)->toIso8601String(),
            'receipt_sent_at' => optional($transaction->receipt_sent_at)->toIso8601String(),
            'amount_matches' => $booking === null || (int) $transaction->amount === (int) $booking->total_amount,
            'booking' => $booking === null ? null : [
                'id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'customer' => $booking->user?->name,
                'customer_email' => $booking->user?->email,
                'room' => $booking->room?->name,
                'branch' => $branch === null ? null : [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'code' => $branch->code,
                ],
                'booking_date' => optional($booking->booking_date)->toDateString(),
                'start_time' => substr((string) $booking->start_time, 0, 5),
                'end_time' => substr((string) $booking->end_time, 0, 5),
                'duration_hours' => $booking->duration_hours,
                'status' => $booking->status,
                'total_amount' => (int) $booking->total_amount,
                'ticket_status' => $booking->ticket?->status,
            ],
        ];

        if ($detail && $booking !== null) {
            $payload['booking']['items'] = $booking->items->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->fnbItem?->name,
                'quantity' => $item->quantity,
                'price' => (int) $item->price,
            ])->values();
        }

        return $payload;
    }

    /** Bentuk payload booking untuk aplikasi mobile (docs/api-admin.md bagian 3). */
    private function bookingPayload(Booking $booking): array
    {
        $transaction = $booking->transaction;
        $ticket = $booking->ticket;

        return [
            'id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'customer' => $booking->user?->name,
            'customer_email' => $booking->user?->email,
            'customer_phone' => $booking->user?->phone,
            'room' => $booking->room?->name,
            'room_type' => $booking->room?->type,
            'branch' => $booking->branch === null ? null : [
                'id' => $booking->branch->id,
                'name' => $booking->branch->name,
                'code' => $booking->branch->code,
            ],
            'booking_date' => optional($booking->booking_date)->toDateString(),
            'start_time' => substr((string) $booking->start_time, 0, 5),
            'end_time' => substr((string) $booking->end_time, 0, 5),
            'duration_hours' => $booking->duration_hours,
            'status' => $booking->status,
            'total_amount' => (int) $booking->total_amount,
            'payment_status' => $transaction?->payment_status,
            'payment_method' => $transaction?->payment_method,
            'paid_at' => optional($transaction?->paid_at)->toIso8601String(),
            'ticket_status' => $ticket?->status,
            'checked_in_at' => optional($ticket?->checked_in_at)->toIso8601String(),
            'checked_out_at' => optional($ticket?->checked_out_at)->toIso8601String(),
            'bundle' => $booking->bundle?->name,
            'items' => $booking->items->map(fn ($item) => [
                'id' => $item->id,
                'fnb_item_id' => $item->fnb_item_id,
                'name' => $item->fnbItem?->name ?? $item->item_name,
                'quantity' => $item->quantity,
                'price' => (int) $item->unit_price,
                'subtotal' => (int) $item->subtotal,
            ])->values(),
            'can_cancel' => $this->bookingActions->canCancel($booking),
            'created_at' => optional($booking->created_at)->toIso8601String(),
        ];
    }

    public function users(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) ($request->query('q') ?? $request->query('search') ?? ''));

        $users = User::query()
            // Direktori pelanggan bersifat global, tetapi admin cabang tidak perlu
            // melihat daftar akun staf (sama seperti halaman web Pengguna).
            ->when(! $request->user()->isSuperAdmin(), fn ($query) => $query->where('role', 'user'))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->withCount('bookings')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $users]);
    }

    /** Bagian 13: detail pengguna + riwayat booking (admin cabang: cabangnya saja). */
    public function user(Request $request, User $user): JsonResponse
    {
        Gate::authorize('view', $user);

        $user->loadCount('bookings');
        $user->setRelation('bookings', $user->bookings()
            ->with(['room', 'transaction', 'branch'])
            ->when(! $request->user()->isSuperAdmin(), fn ($query) => $query->where('branch_id', $this->branch->id()))
            ->latest('booking_date')
            ->get());

        return response()->json(['data' => $user]);
    }

    /** Bagian 13: ubah peran — tidak boleh mengubah peran sendiri (sama dengan web). */
    public function updateUserRole(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            return response()->json(['message' => 'You cannot change your own role.'], 422);
        }

        Gate::authorize('update', $user);

        $validated = $request->validate(['role' => ['required', 'in:user,admin']]);

        $user->update(['role' => $validated['role']]);

        return response()->json(['data' => $user->fresh(), 'message' => 'User role updated.']);
    }

    /** Bagian 13: ubah status — tidak boleh menonaktifkan diri sendiri. */
    public function updateUserStatus(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            return response()->json(['message' => 'You cannot deactivate yourself.'], 422);
        }

        Gate::authorize('update', $user);

        $validated = $request->validate(['status' => ['required', 'in:active,inactive']]);

        $user->update(['status' => $validated['status']]);

        return response()->json(['data' => $user->fresh(), 'message' => 'User status updated.']);
    }

    /** Bagian 13: hapus pengguna beserta booking-nya (sama dengan web). */
    public function deleteUser(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            return response()->json(['message' => 'You cannot delete yourself.'], 422);
        }

        Gate::authorize('delete', $user);

        DB::transaction(function () use ($user): void {
            $user->bookings()->delete();
            $user->delete();
        });

        return response()->json(['message' => 'User deleted.']);
    }

    /**
     * Ringkasan dashboard untuk aplikasi mobile.
     *
     * Bentuk payload dikunci di docs/api-admin.md bagian 2. Angka dihitung oleh
     * [DashboardSummary] yang sama dengan web admin.
     */
    public function dashboardSummary(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Booking::class);

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = isset($validated['date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['date'])->startOfDay()
            : today();

        $metrics = $this->summary->metrics($date);
        $branch = $this->branch->branch();

        return response()->json([
            'success' => true,
            'data' => [
                'branch' => $branch === null ? null : [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'code' => $branch->code,
                ],
                'today' => [
                    'date' => $metrics['date'],
                    'bookings' => $metrics['bookings'],
                    'pending_bookings' => $metrics['pending_bookings'],
                    'occupied_rooms' => $metrics['occupied_rooms'],
                    'rooms_count' => $metrics['rooms_count'],
                    'active_rooms' => $metrics['active_rooms_count'],
                    'revenue' => $metrics['revenue'],
                    'bookings_delta' => $metrics['bookings_delta'],
                    'revenue_delta' => $metrics['revenue_delta'],
                ],
                'branch_stats' => $this->branch->isSuperAdmin()
                    ? $this->summary->branchStats($date)->map(fn (array $row): array => [
                        'branch_id' => $row['branch']->id,
                        'name' => $row['branch']->name,
                        'code' => $row['branch']->code,
                        'rooms' => $row['rooms'],
                        'bookings_today' => $row['bookings_today'],
                        'active_bookings' => $row['active_bookings'],
                        'revenue' => $row['revenue_today'],
                    ])->values()
                    : [],
            ],
        ]);
    }

    /**
     * Cabang tujuan untuk endpoint tulis.
     *
     * Super admin mode "semua cabang" hanya memantau; ia harus memilih satu
     * cabang dulu (lewat token atau `branch_id` di request).
     */
    private function writableBranchId(): int
    {
        if ($this->branch->isAllBranches()) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Pilih salah satu cabang di menu atas.',
            ], 422));
        }

        $id = $this->branch->id();

        if ($id === null) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Akun admin ini belum punya cabang. Hubungi super admin.',
            ], 422));
        }

        return $id;
    }

    // Cabang & staf — docs/api-admin.md bagian 15 (super admin).

    public function adminBranches(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Branch::class);

        $branches = Branch::query()
            ->withCount(['rooms', 'staff', 'bookings'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $branches,
            'active_branch_id' => $this->branch->isAllBranches() ? 0 : $this->branch->id(),
        ]);
    }

    public function adminBranch(Request $request, Branch $branch): JsonResponse
    {
        Gate::authorize('view', $branch);

        return response()->json([
            'data' => $branch->loadCount(['rooms', 'staff', 'bookings']),
        ]);
    }

    public function storeBranch(Request $request): JsonResponse
    {
        Gate::authorize('create', Branch::class);

        $branch = Branch::create($this->branchActions->payload(
            $this->validatedBranch($request),
            $request->boolean('is_active', true)
        ));

        ActivityLogger::log('branch.create', "Cabang {$branch->name} dibuat.", $branch);

        return response()->json([
            'data' => $branch->fresh(),
            'message' => "Cabang {$branch->name} dibuat. Lengkapi alamat dan telepon agar tampil di aplikasi.",
        ], 201);
    }

    public function updateBranch(Request $request, Branch $branch): JsonResponse
    {
        Gate::authorize('update', $branch);

        $branch->update($this->branchActions->payload(
            $this->validatedBranch($request, $branch),
            $request->boolean('is_active')
        ));

        ActivityLogger::log('branch.update', "Cabang {$branch->name} diperbarui.", $branch);

        return response()->json([
            'data' => $branch->fresh(),
            'message' => "Cabang {$branch->name} diperbarui.",
        ]);
    }

    public function deleteBranch(Request $request, Branch $branch): JsonResponse
    {
        Gate::authorize('delete', $branch);

        $result = $this->branchActions->destroy($branch);

        return response()->json([
            'message' => $result['message'],
            'deactivated' => $result['deactivated'],
        ]);
    }

    /** Kirim email percobaan ke alamat notifikasi cabang. */
    public function testEmailBranch(Request $request, Branch $branch): JsonResponse
    {
        Gate::authorize('update', $branch);

        try {
            $message = $this->branchActions->sendTestEmail($branch);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first(),
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json(['message' => $message]);
    }

    /** Ganti cabang aktif (`0` = semua cabang) — super admin saja. */
    /**
     * Ganti cabang aktif (super admin, mobile).
     *
     * Wajib menyertakan kata sandi + kode Google Authenticator: mengganti
     * cabang diperlakukan sebagai login ulang, bukan sekadar pilihan menu.
     */
    public function switchBranch(Request $request, AdminReauth $reauth): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'branch_id' => ['required', 'integer'],
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:32'],
        ], [], [
            'branch_id' => 'cabang',
            'password' => 'kata sandi',
            'code' => 'kode 2FA',
        ]);

        $user = $request->user();
        $failure = $reauth->failure($user, $validated['password'], $validated['code']);

        if ($failure !== null) {
            return response()->json([
                'success' => false,
                'message' => $failure,
                'error' => 'reauth_required',
            ], 422);
        }

        // API tidak memakai session: klien mengirim `branch_id` di tiap permintaan
        // (super admin) atau memakai cabang dari token (admin cabang).
        $result = $this->branchActions->switch($user, (int) $validated['branch_id']);

        ActivityLogger::log(
            'branch.switch',
            "Cabang aktif diganti menjadi {$result['branch']?->name} setelah verifikasi ulang 2FA (mobile).",
            $result['branch']
        );

        return response()->json([
            'data' => $result['branch'],
            'active_branch_id' => $result['branch']?->id ?? 0,
            'message' => $result['message'],
        ]);
    }

    public function staff(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Branch::class);

        $staff = User::query()
            ->whereIn('role', ['admin', 'super_admin'])
            ->with('branch')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $staff]);
    }

    /** Bagian 15: tambah akun staf baru (super admin). */
    public function storeStaff(StoreStaffRequest $request, StaffActions $actions): JsonResponse
    {
        $result = $actions->create($request->validated());

        return response()->json([
            'data' => $result['user'],
            'temporary_password' => $result['password'],
            'message' => "Akun {$result['user']->email} dibuat. Kata sandi sementara hanya tampil sekali — minta pemilik akun segera menggantinya dan memindai QR Google Authenticator saat login pertama.",
        ], 201);
    }

    public function updateStaff(Request $request, User $user, AdminReauth $reauth): JsonResponse    {
        Gate::authorize('viewAny', Branch::class);

        if ($user->is($request->user())) {
            return response()->json([
                'message' => 'Tidak bisa mengubah peran akun sendiri.',
                'errors' => ['staff' => ['Tidak bisa mengubah peran akun sendiri.']],
            ], 422);
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in(['admin', 'super_admin'])],
            'branch_id' => [
                Rule::requiredIf($request->input('role') === 'admin'),
                'nullable', 'integer', Rule::exists('branches', 'id'),
            ],
        ], [], ['role' => 'peran', 'branch_id' => 'cabang']);

        if ($user->role === 'super_admin' && $validated['role'] !== 'super_admin') {
            $otherSuperAdmins = User::query()
                ->where('role', 'super_admin')
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherSuperAdmins === 0) {
                return response()->json([
                    'message' => 'Minimal harus ada satu super admin aktif.',
                    'errors' => ['staff' => ['Minimal harus ada satu super admin aktif.']],
                ], 422);
            }
        }

        // Naik/turun peran super admin = pindah tingkat akses: wajib kata sandi + 2FA.
        $touchesSuperAdmin = $validated['role'] !== $user->role
            && ($user->role === 'super_admin' || $validated['role'] === 'super_admin');

        if ($touchesSuperAdmin) {
            $failure = $reauth->failure(
                $request->user(),
                $request->input('password'),
                $request->input('code')
            );

            if ($failure !== null) {
                return response()->json([
                    'success' => false,
                    'message' => $failure,
                    'error' => 'reauth_required',
                ], 422);
            }
        }

        $user->update([
            'role' => $validated['role'],
            'branch_id' => $validated['role'] === 'super_admin' ? null : (int) $validated['branch_id'],
        ]);

        ActivityLogger::log('staff.update', "Peran {$user->email} diubah menjadi {$validated['role']}.", $user);

        return response()->json([
            'data' => $user->fresh('branch'),
            'message' => "Akun {$user->email} diperbarui.",
        ]);
    }

    /** Reset 2FA akun staf (super admin). */
    public function resetStaffTwoFactor(Request $request, User $user): JsonResponse
    {
        Gate::authorize('viewAny', Branch::class);

        if (! $request->user()->isSuperAdmin()) {
            abort(403, 'Hanya super admin yang boleh mereset 2FA.');
        }

        if ($user->is($request->user())) {
            return response()->json([
                'message' => 'Tidak bisa mereset 2FA akun sendiri dari halaman ini.',
                'errors' => ['staff' => ['Tidak bisa mereset 2FA akun sendiri dari halaman ini.']],
            ], 422);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_used_at' => null,
        ])->save();

        $user->twoFactorRecoveryCodes()->delete();

        ActivityLogger::log('staff.reset-2fa', "2FA akun {$user->email} direset.", $user);

        return response()->json(['message' => "2FA akun {$user->email} direset. Pemilik akun wajib memindai QR baru."]);
    }

    /** @return array<string, mixed> */
    private function validatedBranch(Request $request, ?Branch $branch = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('branches', 'code')->ignore($branch?->id)],
            'name' => ['required', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
        ], [], [
            'code' => 'kode cabang',
            'name' => 'nama cabang',
            'city' => 'kota',
            'address' => 'alamat',
            'phone' => 'telepon',
            'email' => 'email cabang',
        ]);
    }
}
