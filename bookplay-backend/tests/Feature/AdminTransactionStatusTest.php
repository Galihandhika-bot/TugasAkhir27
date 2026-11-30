<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTransactionStatusTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active']);
    }

    private function cashBooking(): Booking
    {
        $room = Room::factory()->create(['quantity' => 1]);
        $booking = Booking::factory()->for(User::factory()->create(['role' => 'user']))->for($room)->create([
            'status' => 'pending',
            'booking_date' => now()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
        ]);

        Transaction::factory()->for($booking)->create([
            'payment_status' => 'pending',
            'payment_method' => 'cash_at_counter',
            'paid_at' => null,
        ]);

        return $booking->fresh(['transaction']);
    }

    public function test_marking_cash_booking_paid_confirms_booking_and_issues_ticket(): void
    {
        $booking = $this->cashBooking();

        $response = $this->actingAs($this->admin())->patch(route('admin.transactions.status', $booking->transaction), [
            'payment_status' => 'paid',
            'payment_method' => 'cash_at_counter',
        ]);

        $response->assertRedirect();
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame('paid', $booking->fresh()->transaction->payment_status);
        $this->assertNotNull($booking->fresh()->transaction->paid_at);
        $this->assertSame('paid', $booking->fresh()->ticket?->status);
    }

    public function test_re_saving_paid_status_keeps_payment_timestamp(): void
    {
        $booking = $this->cashBooking();
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.transactions.status', $booking->transaction), [
            'payment_status' => 'paid',
            'payment_method' => 'cash_at_counter',
        ]);

        $paidAt = $booking->fresh()->transaction->paid_at;
        $this->assertNotNull($paidAt);

        $this->actingAs($admin)->patch(route('admin.transactions.status', $booking->transaction), [
            'payment_status' => 'paid',
            'payment_method' => 'cash_at_counter',
        ])->assertRedirect();

        $this->assertEquals($paidAt, $booking->fresh()->transaction->paid_at);
        $this->assertSame(1, Ticket::query()->where('booking_id', $booking->id)->count());
    }
}
