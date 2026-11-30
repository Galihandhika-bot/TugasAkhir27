<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomRequest;
use App\Http\Requests\Admin\UpdateRoomRequest;
use App\Http\Requests\Admin\RoomIndexRequest;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Services\RoomPhotoUploader;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(
        private readonly RoomPhotoUploader $photoUploader,
        private readonly BranchContext $branch,
    )
    {
    }
    public function index(RoomIndexRequest $request): View
    {
        Gate::authorize('viewAny', Room::class);
        $rooms = $this->branch->scope(Room::query())->with(['category', 'photos'])->withCount('bookings')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->string('search');
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('type', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.rooms.index', compact('rooms'));
    }

    public function create(): View
    {
        Gate::authorize('create', Room::class);

        return view('admin.rooms.form', ['room' => new Room(), 'categories' => RoomCategory::query()->orderBy('name')->get()]);
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        Gate::authorize('create', Room::class);

        if ($this->branch->id() === null) {
            return back()->withErrors(['branch_id' => 'Pilih cabang tertentu di menu atas sebelum menambah room.'])->withInput();
        }

        $maxFiles = (int) config('room_photos.max_per_room', 8);
        $maxKb = (int) config('room_photos.max_kilobytes', 4096);
        $request->validate([
            'photos' => ['nullable', 'array', 'max:'.$maxFiles],
            'photos.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
        ]);

        $room = Room::create($this->withCategory($request->validated()) + [
            'branch_id' => $this->branch->id(),
            'is_closed' => $request->boolean('is_closed'),
        ]);

        $files = $request->file('photos', []);
        if (! empty($files)) {
            $result = $this->photoUploader->store($room, $files);

            return redirect()->route('admin.rooms.edit', $room)
                ->with('success', $result['error'] ?? "Room {$room->name} dibuat dengan {$result['uploaded']} foto.");
        }

        return redirect()->route('admin.rooms.index')
            ->with('success', "Room {$room->name} dibuat. Buka Edit untuk menambahkan foto.");
    }

    public function edit(Room $room): View
    {
        Gate::authorize('view', $room);

        $room->load('photos');

        return view('admin.rooms.form', [
            'room' => $room,
            'categories' => RoomCategory::query()
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(UpdateRoomRequest $request, Room $room): RedirectResponse
    {
        Gate::authorize('update', $room);

        $room->update($this->withCategory($request->validated()) + ['is_closed' => $request->boolean('is_closed')]);

        return redirect()->route('admin.rooms.index')->with('success', "Room {$room->name} diperbarui.");
    }

    public function destroy(Room $room): RedirectResponse
    {
        Gate::authorize('delete', $room);

        if ($room->bookings()->exists()) {
            $room->update(['status' => 'Unavailable', 'is_closed' => true]);

            return back()->with('success', "Room {$room->name} dinonaktifkan karena sudah memiliki riwayat booking.");
        }
        $room->delete();

        return redirect()->route('admin.rooms.index')->with('success', 'Room dihapus.');
    }

    private function withCategory(array $data): array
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
}
