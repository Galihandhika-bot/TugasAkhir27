<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Bundle;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\RoomFacility;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards the promise that no admin page is left behind: every GET screen must
 * render with real data (200) and not only with empty states.
 */
class AdminPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_page_renders_with_seeded_data(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $customer = User::factory()->create(['name' => 'Smoke Customer']);
        $category = RoomCategory::factory()->create(['name' => 'Smoke Type']);
        $room = Room::factory()->for($category, 'category')->create(['name' => 'Smoke Room']);
        RoomFacility::query()->create(["room_category_id" => $category->id, "name" => "Smoke Facility", "icon" => "tv", "sort_order" => 1, "is_active" => true]);
        $fnbCategory = FnbCategory::factory()->create(['name' => 'Smoke Drinks']);
        $fnbItem = FnbItem::factory()->create(['fnb_category_id' => $fnbCategory->id]);
        $bundle = Bundle::factory()->create(['name' => 'Smoke Bundle']);
        OperatingHour::query()->create(['day_of_week' => 1, 'open_time' => '10:00', 'close_time' => '22:00', 'is_open' => true]);
        $booking = Booking::factory()->for($customer)->for($room)->create(['booking_date' => today()]);
        $transaction = Transaction::factory()->for($booking)->create();
        $ticket = Ticket::factory()->for($booking)->create();

        $urls = [
            route('admin.dashboard'),
            route('admin.rooms.index'),
            route('admin.rooms.create'),
            route('admin.rooms.edit', $room),
            route('admin.room-categories.index'),
            route('admin.room-categories.create'),
            route('admin.room-categories.edit', $category),
            route('admin.room-categories.show', $category),
            route('admin.room-facilities.index', $category),
            route('admin.room-facilities.create', $category),
            route('admin.fnb.categories.index'),
            route('admin.fnb.categories.create'),
            route('admin.fnb.categories.edit', $fnbCategory),
            route('admin.fnb.items.index'),
            route('admin.fnb.items.create'),
            route('admin.fnb.items.edit', $fnbItem),
            route('admin.bundles.index'),
            route('admin.bundles.create'),
            route('admin.bundles.edit', $bundle),
            route('admin.operating-hours.index'),
            route('admin.bookings.index'),
            route('admin.bookings.show', $booking),
            route('admin.check-in.index'),
            route('admin.tickets.index'),
            route('admin.tickets.show', $ticket),
            route('admin.transactions.index'),
            route('admin.transactions.show', $transaction),
            route('admin.reports.index'),
            route('admin.users.index'),
            route('admin.users.show', $customer),
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('PlayBook');
        }
    }

    public function test_report_exports_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $room = Room::factory()->create();
        $booking = Booking::factory()->for($room)->create(['booking_date' => today()]);
        Transaction::factory()->for($booking)->create(['payment_status' => 'paid', 'amount' => 75000]);

        $this->actingAs($admin)
            ->get(route('admin.reports.export-csv'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $pdf = $this->actingAs($admin)->get(route('admin.reports.export-pdf'));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
    }
}
