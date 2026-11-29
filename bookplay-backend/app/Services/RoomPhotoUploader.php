<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Single place that validates, downsizes and stores room photos, so the room form,
 * the "create room" flow and the dedicated photo endpoint behave identically.
 */
class RoomPhotoUploader
{
    /** @return array{uploaded:int, error:?string} */
    public function store(Room $room, array $files): array
    {
        $files = array_values(array_filter($files));
        $max = (int) config('room_photos.max_per_room', 8);
        $existing = $room->photos()->count();

        if ($files === []) {
            return ['uploaded' => 0, 'error' => 'Pilih minimal satu foto untuk diunggah.'];
        }

        if ($existing + count($files) > $max) {
            return [
                'uploaded' => 0,
                'error' => "Room ini sudah memiliki {$existing} foto. Maksimal {$max} foto per room.",
            ];
        }

        $disk = (string) config('room_photos.disk', 'public');
        $sort = (int) $room->photos()->max('sort_order');
        $uploaded = 0;

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            try {
                $path = $this->persist($room, $file, $disk);
            } catch (RuntimeException $exception) {
                return ['uploaded' => $uploaded, 'error' => $exception->getMessage()];
            }

            RoomPhoto::create([
                'room_id' => $room->id,
                'path' => $path,
                'disk' => $disk,
                'alt_text' => Str::limit($room->name.' — foto '.($existing + $uploaded + 1), 120, ''),
                'sort_order' => ++$sort,
                // The first photo of an empty gallery becomes the cover automatically.
                'is_cover' => $existing === 0 && $uploaded === 0,
            ]);

            $uploaded++;
        }

        return ['uploaded' => $uploaded, 'error' => null];
    }

    /** Resize to a sane width and re-encode so a 4 MB phone photo becomes ~200 KB. */
    private function persist(Room $room, UploadedFile $file, string $disk): string
    {
        $directory = "rooms/{$room->id}";
        $original = $file->getRealPath();

        $contents = $this->shrink($original);
        $extension = $contents === null ? strtolower($file->getClientOriginalExtension() ?: 'jpg') : 'jpg';
        $path = $directory.'/'.Str::uuid().'.'.$extension;

        if ($contents === null) {
            Storage::disk($disk)->put($path, (string) file_get_contents($original));

            return $path;
        }

        Storage::disk($disk)->put($path, $contents);

        return $path;
    }

    private function shrink(?string $path): ?string
    {
        if ($path === null || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $maxWidth = (int) config('room_photos.max_width', 1600);

        if ($width > $maxWidth) {
            $scaled = imagescale($image, $maxWidth, (int) round($height * ($maxWidth / $width)));
            if ($scaled !== false) {
                imagedestroy($image);
                $image = $scaled;
            }
        }

        ob_start();
        imagejpeg($image, null, (int) config('room_photos.quality', 82));
        $contents = (string) ob_get_clean();
        imagedestroy($image);

        return $contents === '' ? null : $contents;
    }
}
