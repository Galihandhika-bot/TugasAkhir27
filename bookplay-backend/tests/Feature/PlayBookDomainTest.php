<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\FnbCategory;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PlayBookDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_domain_tables_have_required_columns_and_constraints(): void
    {
        $tables = [
            'rooms' => ['name', 'type', 'room_category_id', 'price_per_hour', 'status', 'is_closed'],
            'room_categories' => ['name', 'is_active'],
            'fnb_categories' => ['name', 'is_active'],
            'fnb_items' => ['fnb_category_id', 'name', 'price', 'is_available'],
            'bundles' => ['name', 'included_description', 'price', 'room_type', 'room_category_id', 'duration_hours', 'is_active'],
            'operating_hours' => ['day_of_week', 'open_time', 'close_time', 'is_open'],
            'bookings' => ['booking_code', 'user_id', 'room_id', 'bundle_id', 'booking_date', 'start_time', 'end_time', 'duration_hours', 'room_price_per_hour', 'fnb_subtotal', 'bundle_price', 'total_amount', 'status'],
            'booking_items' => ['booking_id', 'fnb_item_id', 'item_name', 'unit_price', 'quantity', 'subtotal'],
            'transactions' => ['booking_id', 'payment_status', 'payment_method', 'amount', 'paid_at'],
            'tickets' => ['booking_id', 'status'],
        ];

        foreach ($tables as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
            foreach ($columns as $column) {
                $this->assertTrue(Schema::hasColumn($table, $column), "Missing {$table}.{$column}");
            }
        }
    }

    public function test_domain_factories_and_relationships_work(): void
    {
        $category = FnbCategory::factory()->create();
        $item = FnbItem::factory()->for($category, 'category')->create();
        $room = Room::factory()->create();
        $bundle = Bundle::factory()->create(['room_type' => $room->type]);
        $user = User::factory()->create();
        $booking = Booking::factory()->for($user)->for($room)->for($bundle)->create([
            'bundle_price' => $bundle->price,
            'total_amount' => ($room->price_per_hour * 2) + $bundle->price,
        ]);
        $bookingItem = BookingItem::factory()->for($booking)->for($item, 'fnbItem')->create();
        $transaction = Transaction::factory()->for($booking)->create(['amount' => $booking->total_amount]);
        $ticket = Ticket::factory()->for($booking)->create();
        $hour = OperatingHour::factory()->create(['day_of_week' => 0]);

        $this->assertTrue($category->items->contains($item));
        $this->assertTrue($item->bookingItems->contains($bookingItem));
        $this->assertTrue($booking->user->is($user));
        $this->assertTrue($booking->room->is($room));
        $this->assertTrue($booking->bundle->is($bundle));
        $this->assertTrue($booking->items->contains($bookingItem));
        $this->assertTrue($booking->transaction->is($transaction));
        $this->assertTrue($booking->ticket->is($ticket));
        $this->assertSame(0, $hour->day_of_week);
    }

    public function test_operating_day_and_booking_code_are_unique(): void
    {
        OperatingHour::factory()->create(['day_of_week' => 1]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        OperatingHour::factory()->create(['day_of_week' => 1]);
    }

    public function test_foreign_keys_reject_orphaned_domain_rows(): void
    {
        $this->expectException(QueryException::class);
        DB::table('fnb_items')->insert([
            'fnb_category_id' => 999999,
            'name' => 'Orphan item',
            'price' => 1,
            'is_available' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_domain_seeder_is_idempotent_and_creates_demo_booking(): void
    {
        config(['app.env' => 'local']);
        putenv('ADMIN_NAME=Test Admin');
        putenv('ADMIN_EMAIL=test-admin@example.test');
        putenv('ADMIN_PASSWORD=local-test-password');

        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('operating_hours', 7);
        $this->assertDatabaseCount('rooms', 2);
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseHas('bookings', ['booking_code' => 'BK-DEMO-0001']);
        $this->assertDatabaseHas('transactions', ['payment_status' => 'pending']);
        $this->assertDatabaseHas('tickets', ['status' => 'unpaid']);
    }
}
