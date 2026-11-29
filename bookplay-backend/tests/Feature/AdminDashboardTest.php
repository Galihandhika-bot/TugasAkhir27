<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_routes_are_available(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    }

    public function test_dashboard_renders_database_summary_and_room_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $user = User::factory()->create();
        $activeRoom = Room::factory()->create(['name' => 'Dashboard Active', 'status' => 'Available', 'is_closed' => false]);
        $closedRoom = Room::factory()->closed()->create(['name' => 'Dashboard Closed']);
        $booking = Booking::factory()->for($user)->for($activeRoom)->completed()->create([
            'booking_date' => today(),
        ]);
        Transaction::factory()->for($booking)->paid()->create(['amount' => 75000]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Active')
            ->assertSee('Dashboard Closed')
            ->assertSee('Sesi selesai')
            ->assertSee('75.000');
    }

    public function test_dashboard_shows_empty_states_without_domain_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Belum ada booking')
            ->assertSee('Belum ada room yang dikonfigurasi');
    }

    public function test_dashboard_shows_room_status_counts_and_paginates_latest_bookings(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        Room::factory()->create(['status' => 'Available', 'is_closed' => false]);
        Room::factory()->maintenance()->create();
        Room::factory()->closed()->create();
        Booking::factory()->count(11)->create();

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Available')
            ->assertSee('Maintenance')
            ->assertSee('Ditutup')
            ->assertSee('bookings_page=2');
    }
}
