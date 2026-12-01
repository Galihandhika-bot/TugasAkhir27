<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AutoCheckOutMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_expired_session_is_closed_by_a_normal_request(): void
    {
        $branch = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active', 'branch_id' => $branch->id]);
        $room = Room::factory()->create(['quantity' => 5, 'status' => 'Available', 'branch_id' => $branch->id]);

        $booking = Booking::factory()->for($customer)->for($room)->create([
            'branch_id' => $branch->id,
            'booking_code' => 'BK-AUTO-MIDDLEWARE',
            'status' => 'confirmed',
            'booking_date' => now()->subDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
        ]);

        $ticket = Ticket::create([
            'booking_id' => $booking->id,
            'status' => 'paid',
            'checked_in_at' => now()->subDay()->setTime(10, 0),
            'checked_out_at' => null,
        ]);

        // Request biasa (bukan halaman Check-in/Tiket) tetap menutup sesi.
        $this->get('/admin/login')->assertOk();

        $ticket->refresh();
        $booking->refresh();

        $this->assertNotNull($ticket->checked_out_at);
        $this->assertSame('completed', $booking->status);
    }
}
