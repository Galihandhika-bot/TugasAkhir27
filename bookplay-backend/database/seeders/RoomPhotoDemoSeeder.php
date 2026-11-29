<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Development helper: gives every room without photos a few generated sample images
 * so the gallery, cover badge and Android carousel can be tested with realistic data.
 *
 * Run with: php artisan db:seed --class=RoomPhotoDemoSeeder
 */
class RoomPhotoDemoSeeder extends Seeder
{
    private const PALETTES = [
        ['#102A43', '#FF725E'],
        ['#1F2937', '#38BDF8'],
        ['#0F172A', '#22C55E'],
        ['#312E81', '#F472B6'],
    ];

    public function run(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->command?->warn('Ekstensi GD tidak aktif, seeder foto dilewati.');

            return;
        }

        Storage::disk('public')->makeDirectory('rooms');

        Room::query()
            ->whereDoesntHave('photos')
            ->orderBy('id')
            ->each(function (Room $room, int $index): void {
                foreach (range(1, 3) as $shot) {
                    $path = $this->render($room, $shot, $index);
                    if ($path === null) {
                        continue;
                    }

                    RoomPhoto::create([
                        'room_id' => $room->id,
                        'path' => $path,
                        'disk' => 'public',
                        'alt_text' => $room->name.' — contoh foto '.$shot,
                        'sort_order' => $shot,
                        'is_cover' => $shot === 1,
                    ]);
                }

                $this->command?->info("3 foto contoh dibuat untuk {$room->name}.");
            });
    }

    private function render(Room $room, int $shot, int $index): ?string
    {
        [$background, $accent] = self::PALETTES[($index + $shot) % count(self::PALETTES)];

        $width = 1280;
        $height = 720;
        $image = imagecreatetruecolor($width, $height);

        $bg = $this->allocate($image, $background);
        $accentColor = $this->allocate($image, $accent);
        $white = imagecolorallocate($image, 255, 255, 255);
        $muted = imagecolorallocate($image, 226, 232, 240);

        imagefilledrectangle($image, 0, 0, $width, $height, $bg);

        // Simple layered shapes so the placeholder reads as a photo, not a flat colour.
        imagefilledellipse($image, (int) ($width * (0.25 + 0.15 * $shot)), (int) ($height * 0.72), 620, 620, $accentColor);
        imagefilledrectangle($image, 0, (int) ($height * 0.78), $width, $height, $this->allocate($image, '#0B1220'));
        imagefilledrectangle($image, 90, (int) ($height * 0.72), 520, (int) ($height * 0.72) + 8, $accentColor);

        $title = mb_strimwidth($room->name, 0, 26, '…');
        imagestring($image, 5, 90, (int) ($height * 0.52), $title, $white);
        imagestring($image, 4, 90, (int) ($height * 0.62), $room->type ?: 'PlayBook room', $muted);
        imagestring($image, 3, 90, (int) ($height * 0.82), 'Contoh foto '.$shot.' — aman untuk dihapus', $muted);

        $path = "rooms/{$room->id}/demo-{$shot}.jpg";
        ob_start();
        imagejpeg($image, null, 86);
        $contents = (string) ob_get_clean();
        imagedestroy($image);

        if ($contents === '') {
            return null;
        }

        Storage::disk('public')->put($path, $contents);

        return $path;
    }

    private function allocate(\GdImage $image, string $hex): int
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return (int) imagecolorallocate($image, (int) $r, (int) $g, (int) $b);
    }
}
