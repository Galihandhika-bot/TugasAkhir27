<?php

namespace Tests\Feature;

use App\Mail\BookingReceiptMail;
use App\Mail\OtpCodeMail;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\FnbItem;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_email_is_branded_and_has_a_plain_text_version(): void
    {
        $html = view('emails.otp-code', [
            'recipientName' => 'Galih',
            'code' => '482913',
            'expiresInMinutes' => 10,
            'purpose' => 'register',
        ])->render();

        $this->assertStringContainsString('PlayBook', $html);
        $this->assertStringContainsString('482913', $html);
        $this->assertStringContainsString('Berlaku 10 menit', $html);
        $this->assertStringContainsString('Jangan bagikan kode ini', $html);

        $text = view('emails.otp-code-text', [
            'recipientName' => 'Galih',
            'code' => '482913',
            'expiresInMinutes' => 10,
            'purpose' => 'register',
        ])->render();

        $this->assertStringContainsString('PlayBook', $text);
        $this->assertStringContainsString('482913', $text);
    }

    public function test_otp_mailable_uses_professional_subject_and_text_alternative(): void
    {
        $mail = new OtpCodeMail('Galih', '482913', 10);
        $this->assertSame('Kode verifikasi PlayBook: 482913', $mail->envelope()->subject);

        $content = $mail->content();
        $this->assertSame('emails.otp-code', $content->view);
        $this->assertSame('emails.otp-code-text', $content->text);

        $reset = new OtpCodeMail('Galih', '112233', 10, 'reset_password');
        $this->assertSame('Kode atur ulang kata sandi PlayBook: 112233', $reset->envelope()->subject);
    }

    public function test_invoice_email_shows_schedule_items_and_total(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active', 'name' => 'Galih']);
        $branch = Branch::query()->where('code', Branch::GEDANGAN)->firstOrFail();
        $branch->update([
            'address' => 'Jl. Raya Gedangan No. 12',
            'phone' => '0812-3456-7890',
        ]);

        $room = Room::factory()->create(['quantity' => 1, 'name' => 'VVIP 01', 'price_per_hour' => 35000]);
        $booking = Booking::factory()->for($user)->for($room)->create([
            'branch_id' => $branch->id,
            'status' => 'confirmed',
            'booking_code' => 'BK-EMAIL01',
            'booking_date' => '2026-11-30',
            'start_time' => '19:00',
            'end_time' => '21:00',
            'duration_hours' => 2,
            'room_price_per_hour' => 35000,
            'fnb_subtotal' => 30000,
            'bundle_price' => 0,
            'total_amount' => 100000,
        ]);
        $gorengan = FnbItem::factory()->create(['name' => 'Nasi Goreng', 'price' => 15000]);
        $booking->items()->create([
            'fnb_item_id' => $gorengan->id,
            'item_name' => 'Nasi Goreng',
            'unit_price' => 15000,
            'quantity' => 2,
            'subtotal' => 30000,
        ]);
        Transaction::factory()->for($booking)->create([
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'amount' => 100000,
            'paid_at' => now(),
        ]);

        $booking = $booking->fresh(['user', 'room', 'bundle', 'items', 'transaction']);
        $html = view('emails.booking-receipt', ['booking' => $booking])->render();

        $this->assertStringContainsString('PlayBook', $html);
        $this->assertStringContainsString('Rp 100.000', $html);
        $this->assertStringContainsString('VVIP 01', $html);
        $this->assertStringContainsString('Nasi Goreng × 2', $html);
        $this->assertStringContainsString('19:00 – 21:00', $html);
        $this->assertStringContainsString('BK-EMAIL01', $html);
        $this->assertStringContainsString('PlayBook Gedangan', $html);
        $this->assertStringContainsString('Jl. Raya Gedangan No. 12', $html);
        $this->assertStringContainsString('0812-3456-7890', $html);

        $text = view('emails.booking-receipt-text', ['booking' => $booking])->render();
        $this->assertStringContainsString('Nasi Goreng x 2', $text);
        $this->assertStringContainsString('Total dibayar: Rp 100.000', $text);
        $this->assertStringContainsString('Cabang     : PlayBook Gedangan', $text);
        $this->assertStringContainsString('Jl. Raya Gedangan No. 12', $text);

        $pdf = view('pdf.booking-receipt', [
            'booking' => $booking->load('branch'),
            'transaction' => $booking->transaction,
        ])->render();
        $this->assertStringContainsString('PlayBook Gedangan', $pdf);
        $this->assertStringContainsString('Jl. Raya Gedangan No. 12', $pdf);

        $mail = new BookingReceiptMail($booking);
        $mail->build();
        $this->assertStringContainsString('Invoice BK-EMAIL01', $mail->subject);
    }

    public function test_admin_reset_email_has_cta_and_fallback_link(): void
    {
        $html = view('emails.admin-reset-password', [
            'name' => 'Galih',
            'email' => 'admin@playbook.test',
            'url' => 'https://playbook.test/admin/password/reset/token123',
            'expiresInMinutes' => 60,
        ])->render();

        $this->assertStringContainsString('Buat kata sandi baru', $html);
        $this->assertStringContainsString('https://playbook.test/admin/password/reset/token123', $html);
        $this->assertStringContainsString('PlayBook Admin', $html);

        $text = view('emails.admin-reset-password-text', [
            'name' => 'Galih',
            'email' => 'admin@playbook.test',
            'url' => 'https://playbook.test/admin/password/reset/token123',
            'expiresInMinutes' => 60,
        ])->render();

        $this->assertStringContainsString('https://playbook.test/admin/password/reset/token123', $text);
    }
}
