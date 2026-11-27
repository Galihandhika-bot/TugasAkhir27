<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBookingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_and_view_booking_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $user = User::factory()->create(['email' => 'booking@example.test']);
        $booking = Booking::factory()->for($user)->create(['booking_code' => 'BK-FILTER-001']);
        Transaction::factory()->for($booking)->create(['payment_status' => 'paid', 'payment_method' => 'cash']);

        $this->actingAs($admin)
            ->get(route('admin.bookings.index', ['search' => 'booking@example.test', 'payment_status' => 'paid']))
            ->assertOk()
            ->assertSee('BK-FILTER-001');
        $this->actingAs($admin)->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee($booking->user->email)
            ->assertSee('BK-FILTER-001');
    }

    public function test_admin_status_transitions_are_enforced_and_cancel_cannot_cancel_completed(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $booking = Booking::factory()->create(['status' => 'pending']);

        $this->actingAs($admin)
            ->patch(route('admin.bookings.status', $booking), ['status' => 'completed'])
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)
            ->patch(route('admin.bookings.status', $booking), ['status' => 'confirmed'])
            ->assertRedirect();
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);

        $booking->update(['status' => 'completed']);
        $this->actingAs($admin)
            ->post(route('admin.bookings.cancel', $booking))
            ->assertSessionHasErrors('booking');
    }

    public function test_admin_payment_updates_use_server_total_and_valid_transitions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $booking = Booking::factory()->create(['total_amount' => 123456]);
        $transaction = Transaction::factory()->for($booking)->create([
            'payment_status' => 'pending',
            'amount' => 1,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.bookings.payment', $booking), [
                'payment_status' => 'paid',
                'payment_method' => 'cash',
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'amount' => 123456,
            'payment_status' => 'paid',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.bookings.payment', $booking), [
                'payment_status' => 'pending',
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('payment_status');
    }

    public function test_regular_user_cannot_manage_bookings(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $booking = Booking::factory()->create();

        $this->actingAs($user)->get(route('admin.bookings.index'))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.bookings.status', $booking), ['status' => 'confirmed'])->assertForbidden();
    }
}
