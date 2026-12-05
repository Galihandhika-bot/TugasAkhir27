<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingReschedule;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B1 (ubah jadwal oleh admin) dan B2 (ubah F&B pada booking yang sudah ada).
 */
class AdminBookingEditTest extends TestCase
{
    use RefreshDatabase;

    /** Room + jam operasional untuk tanggal target supaya reschedule lolos validasi. */
    private function bookableRoom(string $date, string $open = '08:00', string $close = '23:00'): Room
    {
        $room = Room::factory()->create(['status' => 'Available', 'is_closed' => false, 'quantity' => 1]);

        OperatingHour::query()->create([
            'branch_id' => $room->branch_id,
            'day_of_week' => \Carbon\Carbon::parse($date)->dayOfWeek,
            'open_time' => $open,
            'close_time' => $close,
            'is_open' => true,
        ]);

        return $room;
    }

    public function test_admin_can_move_a_booking_to_a_new_slot(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $date = now()->addDays(2)->toDateString();
        $room = $this->bookableRoom($date);
        $booking = Booking::factory()->for($room)->create([
            'booking_date' => $date,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'branch_id' => $room->branch_id,
        ]);
        Ticket::query()->create(['booking_id' => $booking->id, 'status' => 'unpaid']);

        $this->actingAs($admin)
            ->post(route('admin.bookings.reschedule', $booking), [
                'booking_date' => $date,
                'start_time' => '15:00',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'start_time' => '15:00',
            'end_time' => '17:00',
        ]);
        $this->assertDatabaseHas('booking_reschedules', [
            'booking_id' => $booking->id,
            'old_start_time' => '10:00',
            'new_start_time' => '15:00',
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'booking.reschedule']);
    }

    public function test_reschedule_is_rejected_after_check_in_and_outside_operating_hours(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $date = now()->addDays(2)->toDateString();
        $room = $this->bookableRoom($date, '10:00', '18:00');
        $booking = Booking::factory()->for($room)->create([
            'booking_date' => $date,
            'branch_id' => $room->branch_id,
        ]);

        // Di luar jam operasional.
        $this->actingAs($admin)
            ->post(route('admin.bookings.reschedule', $booking), [
                'booking_date' => $date,
                'start_time' => '21:00',
            ])
            ->assertSessionHasErrors('booking_date');

        // Setelah check-in.
        Ticket::query()->create([
            'booking_id' => $booking->id,
            'status' => 'paid',
            'checked_in_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.bookings.reschedule', $booking), [
                'booking_date' => $date,
                'start_time' => '12:00',
            ])
            ->assertSessionHasErrors('booking_date');

        $this->assertSame(0, BookingReschedule::query()->count());
    }

    public function test_reschedule_rejects_a_fully_booked_slot(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $date = now()->addDays(3)->toDateString();
        $room = $this->bookableRoom($date);

        $mine = Booking::factory()->for($room)->create(['booking_date' => $date, 'start_time' => '10:00', 'end_time' => '12:00', 'branch_id' => $room->branch_id]);
        Booking::factory()->for($room)->confirmed()->create(['booking_date' => $date, 'start_time' => '14:00', 'end_time' => '16:00', 'branch_id' => $room->branch_id]);

        $this->actingAs($admin)
            ->post(route('admin.bookings.reschedule', $mine), [
                'booking_date' => $date,
                'start_time' => '15:00',
            ])
            ->assertSessionHasErrors('start_time');
    }

    public function test_admin_can_add_and_remove_fnb_with_stock_and_total_updates(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $room = Room::factory()->create(['status' => 'Available', 'is_closed' => false]);
        $booking = Booking::factory()->for($room)->create([
            'branch_id' => $room->branch_id,
            'room_price_per_hour' => 50000,
            'duration_hours' => 2,
            'fnb_subtotal' => 0,
            'total_amount' => 100000,
        ]);
        Transaction::factory()->for($booking)->create(['payment_status' => 'pending', 'amount' => 100000]);
        Ticket::query()->create(['booking_id' => $booking->id, 'status' => 'unpaid']);

        $item = FnbItem::factory()->create([
            'branch_id' => $room->branch_id,
            'price' => 15000,
            'quantity' => 10,
            'is_available' => true,
        ]);

        // Tambah 2 item.
        $this->actingAs($admin)
            ->put(route('admin.bookings.items', $booking), [
                'items' => [['fnb_item_id' => $item->id, 'quantity' => 2]],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('booking_items', ['booking_id' => $booking->id, 'fnb_item_id' => $item->id, 'quantity' => 2]);
        $this->assertDatabaseHas('fnb_items', ['id' => $item->id, 'quantity' => 8]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'fnb_subtotal' => 30000, 'total_amount' => 130000]);
        $this->assertDatabaseHas('transactions', ['booking_id' => $booking->id, 'amount' => 130000]);

        // Kurangi menjadi 1 (stok kembali 1).
        $this->actingAs($admin)
            ->put(route('admin.bookings.items', $booking), [
                'items' => [['fnb_item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('fnb_items', ['id' => $item->id, 'quantity' => 9]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'total_amount' => 115000]);

        // Hapus item (quantity 0).
        $this->actingAs($admin)
            ->put(route('admin.bookings.items', $booking), [
                'items' => [['fnb_item_id' => $item->id, 'quantity' => 0]],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('booking_items', ['booking_id' => $booking->id]);
        $this->assertDatabaseHas('fnb_items', ['id' => $item->id, 'quantity' => 10]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'total_amount' => 100000]);
    }

    public function test_adding_fnb_beyond_stock_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $room = Room::factory()->create(['status' => 'Available', 'is_closed' => false]);
        $booking = Booking::factory()->for($room)->create(['branch_id' => $room->branch_id]);
        $item = FnbItem::factory()->create([
            'branch_id' => $room->branch_id,
            'quantity' => 1,
            'is_available' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.bookings.items', $booking), [
                'items' => [['fnb_item_id' => $item->id, 'quantity' => 3]],
            ])
            ->assertSessionHasErrors('items.'.$item->id);

        $this->assertDatabaseHas('fnb_items', ['id' => $item->id, 'quantity' => 1]);
        $this->assertDatabaseMissing('booking_items', ['booking_id' => $booking->id]);
    }

    public function test_extra_charge_on_paid_booking_reopens_payment(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $room = Room::factory()->create(['status' => 'Available', 'is_closed' => false]);
        $booking = Booking::factory()->for($room)->create([
            'branch_id' => $room->branch_id,
            'room_price_per_hour' => 50000,
            'duration_hours' => 2,
            'total_amount' => 100000,
        ]);
        Transaction::factory()->for($booking)->create([
            'payment_status' => 'paid',
            'amount' => 100000,
            'paid_at' => now(),
        ]);
        Ticket::query()->create(['booking_id' => $booking->id, 'status' => 'paid']);
        $item = FnbItem::factory()->create([
            'branch_id' => $room->branch_id,
            'price' => 10000,
            'quantity' => 5,
            'is_available' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.bookings.items', $booking), [
                'items' => [['fnb_item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'booking_id' => $booking->id,
            'payment_status' => 'pending',
            'amount' => 110000,
        ]);
        $this->assertDatabaseHas('tickets', ['booking_id' => $booking->id, 'status' => 'unpaid']);
    }

    public function test_fnb_cannot_be_changed_after_check_in(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $room = Room::factory()->create(['status' => 'Available', 'is_closed' => false]);
        $booking = Booking::factory()->for($room)->create(['branch_id' => $room->branch_id]);
        Ticket::query()->create(['booking_id' => $booking->id, 'status' => 'paid', 'checked_in_at' => now()]);
        $item = FnbItem::factory()->create(['branch_id' => $room->branch_id, 'quantity' => 5, 'is_available' => true]);

        $this->actingAs($admin)
            ->put(route('admin.bookings.items', $booking), [
                'items' => [['fnb_item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertSessionHasErrors('items');
    }
}
