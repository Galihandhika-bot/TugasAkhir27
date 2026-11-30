<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCheckInTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active']);
    }

    private function booking(User $user, string $status = 'pending', string $paymentStatus = 'paid'): Booking
    {
        $room = Room::factory()->create(['quantity' => 1]);
        // Check-in hanya terbuka 30 menit sebelum jam mulai, jadi pakai sesi yang
        // dimulai sebentar lagi agar bisa diuji.
        $start = now()->addMinutes(10);
        $booking = Booking::factory()->for($user)->for($room)->create([
            'status' => $status,
            'booking_date' => $start->toDateString(),
            'start_time' => $start->format('H:i'),
            'end_time' => $start->copy()->addHours(2)->format('H:i'),
            'duration_hours' => 2,
        ]);
        Transaction::factory()->for($booking)->create(['payment_status' => $paymentStatus]);
        Ticket::factory()->for($booking)->create([
            'status' => $paymentStatus === 'paid' ? 'paid' : 'unpaid',
        ]);

        return $booking->fresh(['transaction', 'ticket']);
    }

    public function test_admin_can_lookup_and_check_in_paid_booking(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $booking = $this->booking($user);

        $this->actingAs($admin)
            ->postJson(route('admin.check-in.lookup'), ['code' => 'BOOKPLAY:'.$booking->booking_code])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('booking.id', $booking->id)
            ->assertJsonPath('booking.can_check_in', true);

        $this->actingAs($admin)
            ->postJson(route('admin.bookings.check-in', $booking))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Check-in berhasil.');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'confirmed',
        ]);
        $this->assertNotNull($booking->fresh()->ticket->checked_in_at);
    }

    public function test_check_in_is_rejected_more_than_thirty_minutes_early(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $room = Room::factory()->create(['quantity' => 1]);
        $start = now()->addHours(3)->startOfHour();
        $booking = Booking::factory()->for($user)->for($room)->create([
            'status' => 'confirmed',
            'booking_date' => $start->toDateString(),
            'start_time' => $start->format('H:i'),
            'end_time' => $start->copy()->addHours(2)->format('H:i'),
            'duration_hours' => 2,
        ]);
        Transaction::factory()->for($booking)->create(['payment_status' => 'paid']);
        Ticket::factory()->for($booking)->create(['status' => 'paid']);

        $this->actingAs($admin)
            ->postJson(route('admin.check-in.lookup'), ['code' => $booking->booking_code])
            ->assertOk()
            ->assertJsonPath('booking.can_check_in', false)
            ->assertJsonPath('booking.check_in_too_early', true)
            ->assertJsonPath('booking.check_in_opens_at', $start->copy()->subMinutes(30)->toIso8601String());

        $this->actingAs($admin)
            ->postJson(route('admin.bookings.check-in', $booking))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Check-in dibuka 30 menit sebelum jam mulai, yaitu '.$start->copy()->subMinutes(30)->format('H:i').'.');

        $this->assertNull($booking->fresh()->ticket->checked_in_at);
    }

    public function test_check_in_is_allowed_inside_the_thirty_minute_window(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $room = Room::factory()->create(['quantity' => 1]);
        $start = now()->addMinutes(20);
        $booking = Booking::factory()->for($user)->for($room)->create([
            'status' => 'confirmed',
            'booking_date' => $start->toDateString(),
            'start_time' => $start->format('H:i'),
            'end_time' => $start->copy()->addHours(2)->format('H:i'),
            'duration_hours' => 2,
        ]);
        Transaction::factory()->for($booking)->create(['payment_status' => 'paid']);
        Ticket::factory()->for($booking)->create(['status' => 'paid']);

        $this->actingAs($admin)
            ->postJson(route('admin.bookings.check-in', $booking))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull($booking->fresh()->ticket->checked_in_at);
    }

    public function test_unpaid_booking_cannot_be_checked_in(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $booking = $this->booking($user, 'pending', 'pending');

        $this->actingAs($admin)
            ->postJson(route('admin.bookings.check-in', $booking))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Booking belum dibayar. Konfirmasi pembayaran atau minta admin mengizinkan scan.');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'pending',
        ]);
        $this->assertNull($booking->fresh()->ticket->checked_in_at);
    }

    public function test_cancelled_booking_cannot_be_checked_in(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $booking = $this->booking($user, 'cancelled', 'paid');

        $this->actingAs($admin)
            ->postJson(route('admin.bookings.check-in', $booking))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Booking tidak dapat check-in (status tidak aktif).');
    }

    public function test_booking_that_is_already_checked_in_cannot_be_checked_in_again(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $booking = $this->booking($user, 'confirmed', 'paid');
        $booking->ticket->update(['checked_in_at' => now()]);

        $this->actingAs($admin)
            ->postJson(route('admin.bookings.check-in', $booking))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tiket sudah terpakai.');
    }

    public function test_lookup_with_invalid_code_returns_not_found(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson(route('admin.check-in.lookup'), ['code' => 'BOOKPLAY:BK-NOT-EXIST'])
            ->assertStatus(404)
            ->assertJsonPath('message', 'Booking tidak ditemukan.');
    }

    public function test_check_in_page_renders_scanner_enhancements(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.check-in.index'));

        $response->assertOk();
        $response->assertSee('scanner-shell', false);
        $response->assertSee('id="scan-frame"', false);
        $response->assertSee('scan-line', false);
        $response->assertSee('id="flash-toggle"', false);
        $response->assertSee('vendor/html5-qrcode/html5-qrcode.min.js', false);
        $response->assertSee('id="running-bookings-tbody"', false);
        $response->assertSee('id="manual-form"', false);
        $response->assertSee('Arahkan QR Code ke dalam kotak', false);

        $this->assertSame(4, substr_count($response->getContent(), 'class="scan-corner scan-corner--'));
    }

    public function test_check_in_payload_exposes_ticket_id_for_running_list_updates(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $booking = $this->booking($user);

        $this->actingAs($admin)
            ->postJson(route('admin.bookings.check-in', $booking))
            ->assertOk()
            ->assertJsonPath('booking.ticket_id', $booking->ticket->id);
    }
}