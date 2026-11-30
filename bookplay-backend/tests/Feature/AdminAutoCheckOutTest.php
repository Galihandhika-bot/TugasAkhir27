<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAutoCheckOutTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_running_session_is_checked_out_when_page_is_opened(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $room = Room::factory()->create(['quantity' => 1]);

        $booking = Booking::factory()->for($room)->create([
            'status' => 'confirmed',
            'booking_date' => now()->subDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
        ]);
        Transaction::factory()->for($booking)->create(['payment_status' => 'paid']);
        $ticket = Ticket::factory()->for($booking)->create([
            'status' => 'paid',
            'checked_in_at' => now()->subDay()->setTime(10, 0),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.check-in.index'));

        $response->assertOk();
        $this->assertNotNull($ticket->fresh()->checked_out_at, 'Ticket should be checked out automatically.');
        $this->assertSame('completed', $booking->fresh()->status);
        // Ruangan yang waktunya sudah habis tidak boleh tampil di daftar "sedang berjalan".
        $response->assertDontSee($booking->room->name . '</p>', false);
    }

    public function test_running_session_that_has_not_expired_stays_open(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $room = Room::factory()->create(['quantity' => 1]);

        $booking = Booking::factory()->for($room)->create([
            'status' => 'confirmed',
            'booking_date' => now()->toDateString(),
            'start_time' => now()->subMinutes(30)->format('H:i'),
            'end_time' => now()->addMinutes(90)->format('H:i'),
            'duration_hours' => 2,
        ]);
        Transaction::factory()->for($booking)->create(['payment_status' => 'paid']);
        $ticket = Ticket::factory()->for($booking)->create([
            'status' => 'paid',
            'checked_in_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($admin)->get(route('admin.check-in.index'))->assertOk();

        $this->assertNull($ticket->fresh()->checked_out_at);
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_ticket_list_also_closes_expired_sessions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $room = Room::factory()->create(['quantity' => 1]);

        $booking = Booking::factory()->for($room)->create([
            'status' => 'confirmed',
            'booking_date' => now()->subDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_hours' => 1,
        ]);
        Transaction::factory()->for($booking)->create(['payment_status' => 'paid']);
        $ticket = Ticket::factory()->for($booking)->create([
            'status' => 'paid',
            'checked_in_at' => now()->subDay()->setTime(10, 0),
        ]);

        $this->actingAs($admin)->get(route('admin.tickets.index', ['stage' => 'all']))->assertOk();

        $this->assertNotNull($ticket->fresh()->checked_out_at);
        $this->assertSame('completed', $booking->fresh()->status);
    }
}
