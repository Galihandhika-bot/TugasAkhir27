<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentFinishPageTest extends TestCase
{
    use RefreshDatabase;

    private function paidBooking(int $amount = 27000): Booking
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $room = Room::factory()->create(['quantity' => 1, 'name' => 'Regular 01']);
        $booking = Booking::factory()->for($customer)->for($room)->create([
            'status' => 'confirmed',
            'booking_code' => 'BK-FINISH1',
            'booking_date' => '2026-11-29',
            'start_time' => '19:00',
            'end_time' => '21:00',
            'duration_hours' => 2,
            'total_amount' => $amount,
        ]);
        Transaction::factory()->for($booking)->create([
            'payment_status' => 'paid',
            'amount' => $amount,
            'midtrans_order_id' => 'BP-79-79-NEPRQ5',
        ]);

        return $booking->fresh(['room', 'transaction']);
    }

    public function test_success_page_shows_receipt_details_from_the_matching_order(): void
    {
        $this->paidBooking();

        $response = $this->get('/payment/finish?order_id=BP-79-79-NEPRQ5&status_code=200&transaction_status=settlement');

        $response->assertOk()
            ->assertSee('Pembayaran diterima')
            ->assertSee('Rp27.000')
            ->assertSee('Regular 01')
            ->assertSee('BK-FINISH1')
            ->assertSee('29 Nov 2026')
            ->assertSee('19:00–21:00')
            ->assertSee('ukomp://payment/finish', false);
    }

    public function test_pending_page_without_matching_order_still_renders(): void
    {
        $response = $this->get('/payment/finish?order_id=BP-UNKNOWN&status_code=201&transaction_status=pending');

        $response->assertOk()
            ->assertSee('Menunggu pembayaran')
            ->assertSee('BP-UNKNOWN')
            ->assertDontSee('Rp', false);
    }

    public function test_failed_page_uses_neutral_copy(): void
    {
        $response = $this->get('/payment/finish?order_id=BP-79-79-NEPRQ5&status_code=202&transaction_status=deny');

        $response->assertOk()
            ->assertSee('Pembayaran tidak selesai')
            ->assertSee('Gagal');
    }
}
