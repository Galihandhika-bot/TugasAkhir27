<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomPhoto;
use App\Services\RoomPhotoUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RoomPhotoController extends Controller
{
    public function __construct(private readonly RoomPhotoUploader $uploader)
    {
    }

    public function store(Request $request, Room $room): RedirectResponse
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

        $result = $this->uploader->store($room, $request->file('photos', []));

        if ($result['error'] !== null) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', $result['uploaded'].' foto berhasil diunggah.');
    }

    public function cover(Room $room, RoomPhoto $photo): RedirectResponse
    {
        Gate::authorize('update', $room);
        abort_unless($photo->room_id === $room->id, 404);

        $room->photos()->update(['is_cover' => false]);
        $photo->update(['is_cover' => true]);

        return back()->with('success', 'Foto utama diperbarui.');
    }

    public function move(Request $request, Room $room, RoomPhoto $photo): RedirectResponse
    {
        Gate::authorize('update', $room);
        abort_unless($photo->room_id === $room->id, 404);

        $direction = $request->string('direction')->toString() === 'up' ? 'up' : 'down';
        $photos = $room->photos()->get();
        $index = $photos->search(fn (RoomPhoto $item) => $item->id === $photo->id);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index !== false && isset($photos[$target])) {
            $a = $photos[$index];
            $b = $photos[$target];
            $aOrder = $a->sort_order;
            $a->update(['sort_order' => $b->sort_order]);
            $b->update(['sort_order' => $aOrder]);
        }

        return back()->with('success', 'Urutan foto diperbarui.');
    }

    public function destroy(Room $room, RoomPhoto $photo): RedirectResponse
    {
        Gate::authorize('update', $room);
        abort_unless($photo->room_id === $room->id, 404);

        $wasCover = $photo->is_cover;
        $photo->delete();

        if ($wasCover) {
            $room->photos()->orderBy('sort_order')->first()?->update(['is_cover' => true]);
        }

        return back()->with('success', 'Foto dihapus.');
    }
}
