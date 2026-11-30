<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCheckInBranchGateTest extends TestCase
{
    use RefreshDatabase;

    private Branch $gedangan;

    private Branch $buduran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gedangan = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
        $this->buduran = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();
    }

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'branch_id' => null]);
    }

    private function paidBooking(Branch $branch, string $code): Booking
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active', 'branch_id' => $branch->id]);
        $room = Room::factory()->create([
            'quantity' => 5, 'status' => 'Available', 'branch_id' => $branch->id,
        ]);
        $booking = Booking::factory()->for($customer)->for($room)->create([
            'branch_id' => $branch->id,
            'booking_code' => $code,
            'status' => 'confirmed',
            'booking_date' => now()->toDateString(),
            'start_time' => now()->subMinutes(5)->format('H:i'),
            'end_time' => now()->addHour()->format('H:i'),
            'duration_hours' => 1,
        ]);
        Transaction::factory()->for($booking)->create([
            'payment_status' => 'paid',
            'payment_method' => 'cash_at_counter',
            'paid_at' => now(),
        ]);

        return $booking;
    }

    public function test_super_admin_in_all_branches_mode_cannot_scan(): void
    {
        $booking = $this->paidBooking($this->buduran, 'BK-GATE-1');

        $page = $this->actingAs($this->superAdmin())
            ->withSession(['admin_active_branch_id' => 0])
            ->get(route('admin.check-in.index'))
            ->assertOk();

        $page->assertSee('Pilih cabang untuk melakukan check-in')
            ->assertSee('id="scan-area" class="hidden"', false);

        $this->actingAs($this->superAdmin())
            ->withSession(['admin_active_branch_id' => 0])
            ->postJson(route('admin.check-in.lookup'), ['code' => $booking->booking_code])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pilih salah satu cabang di menu atas sebelum melakukan check-in.');
    }

    public function test_super_admin_can_scan_after_choosing_a_branch(): void
    {
        $booking = $this->paidBooking($this->buduran, 'BK-GATE-2');

        $page = $this->actingAs($this->superAdmin())
            ->withSession(['admin_active_branch_id' => $this->buduran->id])
            ->get(route('admin.check-in.index'))
            ->assertOk();

        $page->assertDontSee('Pilih cabang untuk melakukan check-in')
            ->assertSee('id="scan-area" class="grid gap-5 lg:grid-cols-2"', false);

        $this->actingAs($this->superAdmin())
            ->withSession(['admin_active_branch_id' => $this->buduran->id])
            ->postJson(route('admin.check-in.lookup'), ['code' => $booking->booking_code])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_branch_admin_still_scans_normally(): void
    {
        $booking = $this->paidBooking($this->gedangan, 'BK-GATE-3');

        $admin = User::factory()->create([
            'role' => 'admin', 'status' => 'active', 'branch_id' => $this->gedangan->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.check-in.index'))
            ->assertOk()
            ->assertSee('id="scan-area" class="grid gap-5 lg:grid-cols-2"', false);

        $this->actingAs($admin)
            ->postJson(route('admin.check-in.lookup'), ['code' => $booking->booking_code])
            ->assertOk();
    }
}
