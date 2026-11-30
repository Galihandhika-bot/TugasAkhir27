<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tiket untuk pembayaran di kasir harus tetap terbit (punya QR di aplikasi),
 * walau pemindaiannya menunggu izin admin.
 */
class ApiUnpaidTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_unpaid_cash_booking_still_exposes_a_ticket_to_the_customer(): void
    {
        $branch = Branch::create([
            'code' => 'PSB-QR', 'name' => 'PlayBook QR', 'city' => 'Sidoarjo', 'is_active' => true,
        ]);
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $room = Room::factory()->create(['branch_id' => $branch->id, 'quantity' => 2]);

        $booking = Booking::factory()->for($customer)->for($room)->create([
            'branch_id' => $branch->id,
            'status' => 'confirmed',
            'booking_date' => now()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_hours' => 1,
        ]);
        Transaction::factory()->for($booking)->create([
            'payment_status' => 'pending',
            'payment_method' => 'cash_at_counter',
            'paid_at' => null,
        ]);
        $ticket = $booking->ticket()->create(['status' => 'unpaid']);

        Sanctum::actingAs($customer);

        $this->getJson('/api/v1/tickets')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $ticket->id)
            ->assertJsonPath('data.data.0.status', 'unpaid');

        $this->getJson('/api/v1/tickets/'.$ticket->id)
            ->assertOk()
            ->assertJsonPath('data.id', $ticket->id)
            ->assertJsonPath('data.booking.transaction.payment_status', 'pending');

        $this->assertSame('unpaid', Ticket::find($ticket->id)->status);
    }
}
