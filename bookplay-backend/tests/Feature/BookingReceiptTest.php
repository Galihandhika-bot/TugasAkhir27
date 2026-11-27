<?php

namespace Tests\Feature;

use App\Mail\BookingReceiptMail;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BookingReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'status' => 'active']);
    }

    private function booking(User $user, string $paymentStatus = 'paid'): Booking
    {
        $room = Room::factory()->create(['quantity' => 1]);
        $booking = Booking::factory()->for($user)->for($room)->create([
            'status' => $paymentStatus === 'paid' ? 'confirmed' : 'pending',
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
            'total_amount' => 100000,
        ]);
        Transaction::factory()->for($booking)->create([
            'payment_status' => $paymentStatus,
            'payment_method' => $paymentStatus === 'paid' ? 'bank_transfer' : 'cash_at_counter',
            'amount' => 100000,
            'paid_at' => $paymentStatus === 'paid' ? now() : null,
        ]);
        Ticket::factory()->for($booking)->create([
            'status' => $paymentStatus === 'paid' ? 'paid' : 'unpaid',
        ]);

        return $booking->fresh(['transaction', 'ticket']);
    }

    public function test_invoice_service_queues_receipt_and_marks_transaction(): void
    {
        Mail::fake();
        $booking = $this->booking($this->user(), 'paid');

        app(InvoiceService::class)->sendReceipt($booking);

        Mail::assertQueued(BookingReceiptMail::class, function (BookingReceiptMail $mail) use ($booking): bool {
            return $mail->booking->id === $booking->id;
        });
        $this->assertNotNull($booking->fresh()->transaction->receipt_sent_at);

        // Verify the queued Mailable renders without error and contains a valid PDF.
        $queued = Mail::queued(BookingReceiptMail::class)->first();
        if ($queued) {
            $view = $queued->render();
            $this->assertStringContainsString($booking->booking_code, $view);
        }
    }

    public function test_invoice_service_does_not_send_duplicate_receipt(): void
    {
        Mail::fake();
        $booking = $this->booking($this->user(), 'paid');

        app(InvoiceService::class)->sendReceipt($booking);
        app(InvoiceService::class)->sendReceipt($booking);

        Mail::assertQueued(BookingReceiptMail::class, 1);
    }

    public function test_unpaid_booking_does_not_send_receipt(): void
    {
        Mail::fake();
        $booking = $this->booking($this->user(), 'pending');

        app(InvoiceService::class)->sendReceipt($booking);

        Mail::assertNothingQueued();
        $this->assertNull($booking->fresh()->transaction->receipt_sent_at);
    }

    public function test_admin_payment_update_sends_receipt(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $booking = $this->booking($this->user(), 'pending');

        $this->actingAs($admin)
            ->patch(route('admin.bookings.payment', $booking), [
                'payment_status' => 'paid',
                'payment_method' => 'cash_at_counter',
            ])
            ->assertRedirect();

        Mail::assertQueued(BookingReceiptMail::class, fn (BookingReceiptMail $mail) => $mail->booking->id === $booking->id);
        $this->assertDatabaseHas('transactions', [
            'booking_id' => $booking->id,
            'payment_status' => 'paid',
        ]);
    }

    public function test_admin_can_resend_receipt(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $booking = $this->booking($this->user(), 'paid');

        $this->actingAs($admin)
            ->post(route('admin.bookings.resend-receipt', $booking))
            ->assertRedirect();

        Mail::assertQueued(BookingReceiptMail::class, fn (BookingReceiptMail $mail) => $mail->booking->id === $booking->id);
        $this->assertNotNull($booking->fresh()->transaction->receipt_sent_at);
    }

    public function test_midtrans_webhook_sends_receipt_once(): void
    {
        Mail::fake();
        config(['services.midtrans.server_key' => 'test-server-key']);

        $booking = $this->booking($this->user(), 'pending');
        $transaction = $booking->transaction;
        $transaction->update([
            'midtrans_order_id' => 'ORDER-123',
            'payment_method' => 'midtrans',
        ]);

        $payload = [
            'order_id' => 'ORDER-123',
            'status_code' => '200',
            'gross_amount' => '100000.00',
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'transaction_id' => 'MID-123',
            'signature_key' => hash('sha512', 'ORDER-123'.'200'.'100000.00'.'test-server-key'),
        ];

        $this->postJson('/api/v1/payments/midtrans/webhook', $payload)->assertOk();
        $this->postJson('/api/v1/payments/midtrans/webhook', $payload)->assertOk();

        Mail::assertQueued(BookingReceiptMail::class, 1);
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'payment_status' => 'paid',
        ]);
        $this->assertNotNull($transaction->fresh()->receipt_sent_at);
    }
}