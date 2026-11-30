<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminScanPermissionTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'code' => 'PSB-OWN', 'name' => 'PlayBook Own', 'city' => 'Sidoarjo', 'is_active' => true,
        ]);
    }

    private function admin(?int $branchId = null): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $branchId ?? $this->branch->id,
        ]);
    }

    private function branch(string $code, string $name): Branch
    {
        return Branch::create([
            'code' => $code, 'name' => $name, 'city' => 'Sidoarjo', 'is_active' => true,
        ]);
    }

    private function unpaidBooking(string $code = 'BK-SCAN-1'): Booking
    {
        $room = Room::factory()->create(['quantity' => 5, 'status' => 'Available', 'branch_id' => $this->branch->id]);
        $booking = Booking::factory()->for(User::factory()->create(['role' => 'user']))->for($room)->create([
            'status' => 'confirmed',
            'booking_code' => $code,
            'branch_id' => $this->branch->id,
            'booking_date' => now()->toDateString(),
            'start_time' => now()->addMinutes(10)->format('H:i'),
            'end_time' => now()->addMinutes(70)->format('H:i'),
            'duration_hours' => 1,
        ]);

        Transaction::factory()->for($booking)->create([
            'payment_status' => 'pending',
            'payment_method' => 'cash_at_counter',
            'paid_at' => null,
        ]);

        $booking->ticket()->create(['status' => 'unpaid']);

        return $booking->fresh(['transaction', 'ticket']);
    }

    public function test_unpaid_ticket_cannot_be_scanned(): void
    {
        $booking = $this->unpaidBooking();

        $this->actingAs($this->admin())->postJson(route('admin.bookings.check-in', $booking))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonFragment(['message' => 'Booking belum dibayar. Konfirmasi pembayaran atau minta admin mengizinkan scan.']);

        $this->assertNull($booking->fresh()->ticket->checked_in_at);

        $this->actingAs($this->admin())->postJson(route('admin.check-in.lookup'), ['code' => 'BOOKPLAY:'.$booking->booking_code])
            ->assertOk()
            ->assertJsonPath('booking.can_check_in', false)
            ->assertJsonPath('booking.can_scan_unpaid', false)
            ->assertJsonPath('booking.payment_status', 'pending');
    }

    public function test_admin_can_allow_scan_and_then_check_in_unpaid_booking(): void
    {
        $booking = $this->unpaidBooking();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.bookings.allow-scan', $booking))
            ->assertRedirect();

        $booking->refresh();
        $this->assertNotNull($booking->scan_override_at);

        $this->actingAs($admin)->postJson(route('admin.check-in.lookup'), ['code' => $booking->booking_code])
            ->assertOk()
            ->assertJsonPath('booking.can_scan_unpaid', true)
            ->assertJsonPath('booking.can_check_in', true);
        $this->assertSame($admin->id, $booking->scan_override_by);

        $this->actingAs($admin)->postJson(route('admin.bookings.check-in', $booking))
            ->assertOk()
            ->assertJsonPath('success', true);

        $booking->refresh();
        $this->assertNotNull($booking->ticket->checked_in_at);
        // Pembayaran tetap belum lunas: izin scan bukan pengganti pembayaran.
        $this->assertSame('pending', $booking->transaction->payment_status);
    }

    public function test_permission_can_be_revoked_before_scan_but_not_after(): void
    {
        $booking = $this->unpaidBooking();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.bookings.allow-scan', $booking));
        $this->actingAs($admin)->post(route('admin.bookings.revoke-scan', $booking))->assertRedirect();
        $this->assertNull($booking->fresh()->scan_override_at);

        $this->actingAs($admin)->post(route('admin.bookings.allow-scan', $booking));
        $this->actingAs($admin)->postJson(route('admin.bookings.check-in', $booking))->assertOk();

        $this->actingAs($admin)->postJson(route('admin.bookings.revoke-scan', $booking))->assertStatus(422);
        $this->assertNotNull($booking->fresh()->scan_override_at);
    }

    public function test_admin_from_another_branch_cannot_allow_scan(): void
    {
        $booking = $this->unpaidBooking();
        $other = $this->branch('PSB-TEST', 'PlayBook Test');
        $otherAdmin = $this->admin($other->id);

        $this->actingAs($otherAdmin)->postJson(route('admin.bookings.allow-scan', $booking))
            ->assertStatus(403);

        $this->assertNull($booking->fresh()->scan_override_at);
    }

    public function test_booking_page_shows_scan_permission_controls(): void
    {
        $booking = $this->unpaidBooking();

        $this->actingAs($this->admin())->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Izinkan scan sebelum bayar');

        $this->actingAs($this->admin())->post(route('admin.bookings.allow-scan', $booking));

        $this->actingAs($this->admin())->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Cabut izin scan');
    }

    public function test_check_in_page_offers_inline_permission_action(): void
    {
        $this->actingAs($this->admin())->get(route('admin.check-in.index'))
            ->assertOk()
            ->assertSee('Izinkan & check-in', false)
            ->assertSee('/allow-scan')
            ->assertSee('used-dialog')
            ->assertSee('Tiket sudah terpakai');
    }

    public function test_check_in_can_allow_unpaid_in_a_single_request(): void
    {
        $booking = $this->unpaidBooking('BK-SCAN-ONE');
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('admin.bookings.check-in', $booking), ['allow_unpaid' => true])
            ->assertOk()
            ->assertJsonPath('success', true);

        $booking->refresh();
        $this->assertNotNull($booking->scan_override_at);
        $this->assertSame($admin->id, $booking->scan_override_by);
        $this->assertNotNull($booking->ticket->checked_in_at);
        $this->assertSame('pending', $booking->transaction->payment_status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'scan.allow']);
    }

    public function test_used_ticket_cannot_be_scanned_again_and_is_labelled_terpakai(): void
    {
        $booking = $this->unpaidBooking('BK-SCAN-USED');
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('admin.bookings.check-in', $booking), ['allow_unpaid' => true])
            ->assertOk();

        $this->actingAs($admin)->postJson(route('admin.bookings.check-in', $booking))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tiket sudah terpakai.');

        $this->actingAs($admin)->postJson(route('admin.check-in.lookup'), ['code' => $booking->booking_code])
            ->assertOk()
            ->assertJsonPath('booking.already_used', true)
            ->assertJsonPath('booking.used_message', 'Tiket sudah terpakai.');

        $this->actingAs($admin)->get(route('admin.tickets.index', ['stage' => 'all']))
            ->assertOk()
            ->assertSee('Terpakai');
    }

    public function test_completed_booking_with_used_ticket_still_reports_already_used(): void
    {
        $booking = $this->unpaidBooking('BK-SCAN-DONE');
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('admin.bookings.check-in', $booking), ['allow_unpaid' => true])
            ->assertOk();

        // Sesi selesai (mis. auto check-out) tidak boleh mengubah pesan menjadi "tidak dapat check-in".
        $booking->update(['status' => 'completed']);

        $this->actingAs($admin)->postJson(route('admin.bookings.check-in', $booking))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tiket sudah terpakai.');
    }
}
