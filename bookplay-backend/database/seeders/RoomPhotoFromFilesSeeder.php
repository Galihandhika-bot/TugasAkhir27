<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Memasang foto room asli dari berkas di database/seeders/photos.
 * Jalankan: php artisan db:seed --class=RoomPhotoFromFilesSeeder
 *
 * Foto lama pada room yang sama diganti supaya tidak ada duplikat.
 */
class RoomPhotoFromFilesSeeder extends Seeder
{
    private const SOURCES = [
        'REGULAR' => 'regular.jpg',
        'DELUXE' => 'deluxe.jpg',
        'VVIP' => 'vvip.webp',
    ];

    public function run(): void
    {
        $disk = Storage::disk('public');
        $base = database_path('seeders/photos');

        foreach (self::SOURCES as $type => $file) {
            $source = $base.DIRECTORY_SEPARATOR.$file;

            if (! is_file($source)) {
                $this->command?->warn("Lewati {$type}: berkas {$file} tidak ditemukan.");
                continue;
            }

            $rooms = Room::query()
                ->where('type', $type)
                ->orWhere('name', $type)
                ->get();

            foreach ($rooms as $room) {
                // Bersihkan foto lama (record + berkas) supaya tidak dobel.
                foreach ($room->photos()->get() as $existing) {
                    $disk->delete($existing->path);
                    $existing->delete();
                }

                $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $path = "rooms/{$room->id}/".strtolower($type).'-'.now()->format('YmdHis').'.'.$extension;
                $disk->put($path, file_get_contents($source));

                RoomPhoto::create([
                    'room_id' => $room->id,
                    'path' => $path,
                    'alt_text' => "{$room->name} — foto ruangan",
                    'is_cover' => true,
                    'sort_order' => 1,
                ]);

                $this->command?->info("Foto {$type} dipasang untuk room #{$room->id} ({$path}).");
            }
        }
    }
}
