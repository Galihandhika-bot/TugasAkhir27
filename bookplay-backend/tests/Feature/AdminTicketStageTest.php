<?php

namespace Tests\Feature;

use App\Http\Middleware\RunAutoCheckOut;
use App\Models\Booking;
use App\Models\Bundle;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTicketStageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Booking uji memakai jam tetap 10:00–12:00; auto check-out tidak boleh mendahului
        // aksi manual yang sedang diuji (dulu gagal saat jam nyata melewati 12:00).
        $this->withoutMiddleware(RunAutoCheckOut::class);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active']);
    }

    private function booking(string $code, ?string $checkedInAt = null, ?string $checkedOutAt = null): Booking
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $room = Room::factory()->create(['quantity' => 1]);
        $booking = Booking::factory()->for($customer)->for($room)->create([
            'status' => 'confirmed',
            'booking_date' => now()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
            'booking_code' => $code,
        ]);
        Transaction::factory()->for($booking)->create(['payment_status' => 'paid']);
        Ticket::factory()->for($booking)->create([
            'status' => 'paid',
            'checked_in_at' => $checkedInAt,
            'checked_out_at' => $checkedOutAt,
        ]);

        return $booking->fresh(['ticket', 'transaction']);
    }

    public function test_scanned_tickets_are_hidden_from_the_default_list(): void
    {
        $admin = $this->admin();
        $ready = $this->booking('BK-READY01');
        $scanned = $this->booking('BK-SCAN01', now()->subMinutes(10));

        $response = $this->actingAs($admin)->get(route('admin.tickets.index'));

        $response->assertOk();
        $response->assertSee($ready->booking_code);
        $response->assertDontSee($scanned->booking_code);
    }

    public function test_stage_all_shows_scanned_tickets_again(): void
    {
        $admin = $this->admin();
        $scanned = $this->booking('BK-SCAN02', now()->subMinutes(10));

        $this->actingAs($admin)
            ->get(route('admin.tickets.index', ['stage' => 'all']))
            ->assertOk()
            ->assertSee($scanned->booking_code);
    }

    public function test_check_out_from_a_plain_form_redirects_with_a_message(): void
    {
        $admin = $this->admin();
        $booking = $this->booking('BK-PLAY01', now()->subMinutes(30));
        $ticket = $booking->ticket;

        $response = $this->actingAs($admin)
            ->from(route('admin.check-in.index'))
            ->withHeaders(['Accept' => 'text/html'])
            ->post(route('admin.tickets.check-out', $ticket));

        $response->assertRedirect(route('admin.check-in.index'));
        $response->assertSessionHas('success');
        $this->assertNotNull($ticket->fresh()->checked_out_at);
    }

    public function test_check_out_twice_redirects_with_an_error_instead_of_json(): void
    {
        $admin = $this->admin();
        $booking = $this->booking('BK-PLAY02', now()->subMinutes(30));
        $ticket = $booking->ticket;

        $this->actingAs($admin)
            ->withHeaders(['Accept' => 'text/html'])
            ->post(route('admin.tickets.check-out', $ticket));

        $response = $this->actingAs($admin)
            ->from(route('admin.check-in.index'))
            ->withHeaders(['Accept' => 'text/html'])
            ->post(route('admin.tickets.check-out', $ticket));

        $response->assertRedirect(route('admin.check-in.index'));
        $response->assertSessionHas('error');
    }

    public function test_bundle_booking_shows_package_name_on_ticket_pages(): void
    {
        $admin = $this->admin();
        $booking = $this->booking('BK-BUNDLE01');
        $bundle = Bundle::factory()->create(['name' => 'Squad Feast']);
        $booking->update(['bundle_id' => $bundle->id]);

        $this->actingAs($admin)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee('Ruangan / Paket')
            ->assertSee('Squad Feast');

        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $booking->ticket))
            ->assertOk()
            ->assertSee('Paket')
            ->assertSee('Squad Feast');
    }

    public function test_check_out_by_ajax_still_returns_json(): void
    {
        $admin = $this->admin();
        $booking = $this->booking('BK-PLAY03', now()->subMinutes(30));

        $this->actingAs($admin)
            ->postJson(route('admin.tickets.check-out', $booking->ticket))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Check-out berhasil.');
    }
}
