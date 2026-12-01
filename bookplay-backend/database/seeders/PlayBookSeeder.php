<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\Booking;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\RoomFacility;
use App\Models\Transaction;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class PlayBookSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('ADMIN_PASSWORD');
        $email = env('ADMIN_EMAIL');
        $name = env('ADMIN_NAME');
        if (!$password || !$email || !$name) {
            throw new RuntimeException('ADMIN_NAME, ADMIN_EMAIL, and ADMIN_PASSWORD must be configured before seeding an admin.');
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => 'admin',
                'status' => 'active',
            ],
        );

        // Create Room Categories with detail fields and facilities
        $categories = [
            [
                'name' => 'REGULAR',
                'price_per_hour' => 10000,
                'tv_size_inch' => 32,
                'playstation_count' => 1,
                'controller_count' => 2,
                'seat_type' => 'Tempat duduk standar',
                'description' => 'Ruangan standar dengan fasilitas dasar untuk bermain game.',
                'privacy_type' => 'shared',
                'additional_facilities' => 'Koleksi game standar\nShared Area',
                'is_active' => true,
                'facilities' => [
                    ['name' => 'TV LED 32 inch', 'description' => 'Televisi LED ukuran 32 inci', 'icon' => 'fa-tv', 'sort_order' => 0],
                    ['name' => '1 unit PlayStation', 'description' => 'Konsol PlayStation siap main', 'icon' => 'fa-gamepad', 'sort_order' => 1],
                    ['name' => '2 Controller', 'description' => 'Dua buah controller untuk bermain bareng', 'icon' => 'fa-gamepad', 'sort_order' => 2],
                    ['name' => 'Tempat duduk standar', 'description' => 'Kursi nyaman untuk bermain', 'icon' => 'fa-chair', 'sort_order' => 3],
                    ['name' => 'Koleksi game standar', 'description' => 'Berbagai pilihan game populer', 'icon' => 'fa-compact-disc', 'sort_order' => 4],
                    ['name' => 'Shared Area', 'description' => 'Area bersama dengan ruangan lain', 'icon' => 'fa-users', 'sort_order' => 5],
                ],
            ],
            [
                'name' => 'DELUXE',
                'price_per_hour' => 16000,
                'tv_size_inch' => 43,
                'playstation_count' => 1,
                'controller_count' => 2,
                'seat_type' => 'Sofa nyaman',
                'description' => 'Ruangan deluxe dengan fasilitas lebih lengkap dan nyaman.',
                'privacy_type' => 'shared',
                'additional_facilities' => 'Koleksi game lebih lengkap\nAC\nShared Area',
                'is_active' => true,
                'facilities' => [
                    ['name' => 'TV LED 43 inch', 'description' => 'Televisi LED ukuran 43 inci', 'icon' => 'fa-tv', 'sort_order' => 0],
                    ['name' => '1 unit PlayStation', 'description' => 'Konsol PlayStation siap main', 'icon' => 'fa-gamepad', 'sort_order' => 1],
                    ['name' => '2 Controller', 'description' => 'Dua buah controller untuk bermain bareng', 'icon' => 'fa-gamepad', 'sort_order' => 2],
                    ['name' => 'Sofa nyaman', 'description' => 'Sofa empuk untuk kenyamanan maksimal', 'icon' => 'fa-couch', 'sort_order' => 3],
                    ['name' => 'Koleksi game lebih lengkap', 'description' => 'Pilihan game lebih banyak dan terbaru', 'icon' => 'fa-compact-disc', 'sort_order' => 4],
                    ['name' => 'AC', 'description' => 'Pendingin ruangan untuk kenyamanan', 'icon' => 'fa-snowflake', 'sort_order' => 5],
                    ['name' => 'Shared Area', 'description' => 'Area bersama dengan ruangan lain', 'icon' => 'fa-users', 'sort_order' => 6],
                ],
            ],
            [
                'name' => 'VVIP',
                'price_per_hour' => 35000,
                'tv_size_inch' => 55,
                'playstation_count' => 1,
                'controller_count' => 4,
                'seat_type' => 'Sofa premium',
                'description' => 'Ruangan premium dengan fasilitas terlengkap dan ruangan privat.',
                'privacy_type' => 'private',
                'additional_facilities' => 'Koleksi game premium\nAC\nRGB lighting\nSound system\nMeja makanan dan minuman\nPrivate Room',
                'is_active' => true,
                'facilities' => [
                    ['name' => 'TV LED 55 inch', 'description' => 'Televisi LED ukuran 55 inci', 'icon' => 'fa-tv', 'sort_order' => 0],
                    ['name' => '1 unit PlayStation', 'description' => 'Konsol PlayStation siap main', 'icon' => 'fa-gamepad', 'sort_order' => 1],
                    ['name' => '4 Controller', 'description' => 'Empat buah controller untuk multiplayer', 'icon' => 'fa-gamepad', 'sort_order' => 2],
                    ['name' => 'Sofa premium', 'description' => 'Sofa premium mewah dan nyaman', 'icon' => 'fa-couch', 'sort_order' => 3],
                    ['name' => 'Koleksi game premium', 'description' => 'Semua game terbaru dan premium', 'icon' => 'fa-compact-disc', 'sort_order' => 4],
                    ['name' => 'AC', 'description' => 'Pendingin ruangan untuk kenyamanan', 'icon' => 'fa-snowflake', 'sort_order' => 5],
                    ['name' => 'RGB Lighting', 'description' => 'Pencahayaan RGB estetik', 'icon' => 'fa-lightbulb', 'sort_order' => 6],
                    ['name' => 'Sound System', 'description' => 'Sistem audio surround', 'icon' => 'fa-music', 'sort_order' => 7],
                    ['name' => 'Meja makanan dan minuman', 'description' => 'Meja untuk snacks dan minuman', 'icon' => 'fa-utensils', 'sort_order' => 8],
                    ['name' => 'Private Room', 'description' => 'Ruangan privat dengan akses terbatas', 'icon' => 'fa-lock', 'sort_order' => 9],
                ],
            ],
        ];

        foreach ($categories as $catData) {
            $facilities = $catData['facilities'] ?? [];
            unset($catData['facilities']);

            $category = RoomCategory::updateOrCreate(
                ['name' => $catData['name']],
                $catData
            );

            foreach ($facilities as $index => $facility) {
                RoomFacility::updateOrCreate(
                    ['room_category_id' => $category->id, 'name' => $facility['name']],
                    array_merge($facility, ['room_category_id' => $category->id])
                );
            }
        }

        $rooms = [
            ['name' => 'Room Alpha', 'type' => 'Standard', 'price_per_hour' => 50000],
            ['name' => 'Room Beta', 'type' => 'VIP', 'price_per_hour' => 100000],
        ];
        foreach ($rooms as $room) {
            Room::updateOrCreate(['name' => $room['name']], $room + ['status' => 'Available', 'is_closed' => false, 'quantity' => 1]);
        }

        $category = FnbCategory::updateOrCreate(['name' => 'Snacks'], ['is_active' => true]);
        FnbItem::updateOrCreate(
            ['name' => 'French Fries'],
            ['fnb_category_id' => $category->id, 'price' => 20000, 'quantity' => 20, 'is_available' => true],
        );
        FnbItem::updateOrCreate(
            ['name' => 'Iced Tea'],
            ['fnb_category_id' => $category->id, 'price' => 10000, 'quantity' => 20, 'is_available' => true],
        );

        Bundle::updateOrCreate(
            ['name' => 'Standard Starter'],
            [
                'included_description' => 'Two hours of room use and snacks.',
                'price' => 120000,
                'room_type' => 'Standard',
                'duration_hours' => 2,
                'is_active' => true,
            ],
        );

        $demoUser = User::updateOrCreate(
            ['email' => 'demo.user@example.test'],
            [
                'name' => 'Demo User',
                'password' => Hash::make(env('DEMO_CUSTOMER_PASSWORD') ?: \Illuminate\Support\Str::random(24)),
                'role' => 'user',
                'status' => 'active',
            ],
        );
        $demoRoom = Room::where('name', 'Room Alpha')->firstOrFail();
        $demoBundle = Bundle::where('name', 'Standard Starter')->firstOrFail();
        $demoBooking = Booking::updateOrCreate(
            ['booking_code' => 'BK-DEMO-0001'],
            [
                'user_id' => $demoUser->id,
                'room_id' => $demoRoom->id,
                'bundle_id' => $demoBundle->id,
                'booking_date' => now()->addDay()->toDateString(),
                'start_time' => '10:00',
                'end_time' => '12:00',
                'duration_hours' => 2,
                'room_price_per_hour' => $demoRoom->price_per_hour,
                'fnb_subtotal' => 0,
                'bundle_price' => $demoBundle->price,
                'total_amount' => ($demoRoom->price_per_hour * 2) + $demoBundle->price,
                'status' => 'pending',
            ],
        );
        Transaction::updateOrCreate(
            ['booking_id' => $demoBooking->id],
            ['payment_status' => 'pending', 'payment_method' => 'cash_at_counter', 'amount' => $demoBooking->total_amount, 'paid_at' => null],
        );
        Ticket::updateOrCreate(
            ['booking_id' => $demoBooking->id],
            ['status' => 'unpaid', 'checked_in_at' => null, 'checked_out_at' => null],
        );

        for ($day = 0; $day <= 6; $day++) {
            OperatingHour::updateOrCreate(
                ['day_of_week' => $day],
                ['open_time' => '00:00:00', 'close_time' => '23:59:59', 'is_open' => true],
            );
        }
    }
}
