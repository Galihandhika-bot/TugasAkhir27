<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomPhoto;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Aksi atas foto room yang sudah tersimpan: jadikan cover, geser urutan, hapus.
 *
 * Dipakai web admin dan API mobile supaya urutan & cover tidak pernah berbeda
 * antar klien. Unggah foto tetap di [RoomPhotoUploader].
 */
class RoomPhotoActions
{
    public function setCover(Room $room, RoomPhoto $photo): RoomPhoto
    {
        $room->photos()->update(['is_cover' => false]);
        $photo->update(['is_cover' => true]);

        return $photo->fresh();
    }

    /** @return array{room: Room, moved: bool} */
    public function move(Room $room, RoomPhoto $photo, string $direction): array
    {
        $direction = $direction === 'up' ? 'up' : 'down';
        $photos = $room->photos()->get();
        $index = $photos->search(fn (RoomPhoto $item) => $item->id === $photo->id);
        $target = $index === false ? false : ($direction === 'up' ? $index - 1 : $index + 1);
        $moved = false;

        if ($index !== false && isset($photos[$target])) {
            $a = $photos[$index];
            $b = $photos[$target];
            $aOrder = $a->sort_order;
            $a->update(['sort_order' => $b->sort_order]);
            $b->update(['sort_order' => $aOrder]);
            $moved = true;
        }

        return ['room' => $room->fresh(['photos', 'category']), 'moved' => $moved];
    }

    public function delete(Room $room, RoomPhoto $photo): Room
    {
        if ($photo->is_cover) {
            // Cover harus selalu ada selama masih ada foto: pindah ke foto terdekat.
            $next = $room->photos()->where('id', '!=', $photo->id)->first();
            $next?->update(['is_cover' => true]);
        }

        $this->deleteFile($photo);
        $photo->delete();

        return $room->fresh(['photos', 'category']);
    }

    private function deleteFile(RoomPhoto $photo): void
    {
        try {
            Storage::disk($photo->disk)->delete($photo->path);
        } catch (RuntimeException) {
            // Berkas sudah hilang di storage: baris database tetap dibersihkan.
        }
    }
}
