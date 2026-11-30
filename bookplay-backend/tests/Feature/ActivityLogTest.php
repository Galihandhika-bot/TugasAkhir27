<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'code' => 'PSB-LOG', 'name' => 'PlayBook Log', 'city' => 'Sidoarjo', 'is_active' => true,
        ]);
    }

    private function admin(?int $branchId = null): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active', 'branch_id' => $branchId ?? $this->branch->id]);
    }

    private function booking(string $code = 'BK-LOG-1'): Booking
    {
        $room = Room::factory()->create(['branch_id' => $this->branch->id, 'quantity' => 2]);
        $booking = Booking::factory()->for(User::factory()->create(['role' => 'user']))->for($room)->create([
            'branch_id' => $this->branch->id,
            'booking_code' => $code,
            'status' => 'confirmed',
            'booking_date' => now()->toDateString(),
            'start_time' => now()->addMinutes(10)->format('H:i'),
            'end_time' => now()->addMinutes(70)->format('H:i'),
            'duration_hours' => 1,
        ]);
        Transaction::factory()->for($booking)->create(['payment_status' => 'paid', 'payment_method' => 'cash_at_counter']);
        $booking->ticket()->create(['status' => 'paid']);

        return $booking->fresh(['transaction', 'ticket']);
    }

    public function test_check_in_writes_activity_log(): void
    {
        $booking = $this->booking();
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('admin.bookings.check-in', $booking))->assertOk();

        $log = ActivityLog::query()->where('action', 'checkin')->first();
        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($this->branch->id, $log->branch_id);
        $this->assertStringContainsString($booking->booking_code, $log->description);
    }

    public function test_payment_update_writes_log_with_previous_and_new_status(): void
    {
        $booking = $this->booking('BK-LOG-2');
        $booking->transaction->update(['payment_status' => 'pending', 'paid_at' => null]);

        $this->actingAs($this->admin())->patch(route('admin.transactions.status', $booking->transaction), [
            'payment_status' => 'paid',
            'payment_method' => 'cash_at_counter',
        ])->assertRedirect();

        $log = ActivityLog::query()->where('action', 'payment.update')->first();
        $this->assertNotNull($log);
        $this->assertSame('pending', $log->meta['previous'] ?? null);
        $this->assertSame('paid', $log->meta['new'] ?? null);
    }

    public function test_branch_admin_only_sees_logs_from_their_branch(): void
    {
        $other = Branch::create(['code' => 'PSB-OTH', 'name' => 'PlayBook Lain', 'city' => 'Sidoarjo', 'is_active' => true]);

        ActivityLog::create([
            'branch_id' => $this->branch->id, 'action' => 'checkin',
            'description' => 'Log cabang sendiri ' . $this->branch->code,
        ]);
        ActivityLog::create([
            'branch_id' => $other->id, 'action' => 'checkin',
            'description' => 'Log cabang lain ' . $other->code,
        ]);

        $this->actingAs($this->admin())->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('Log cabang sendiri')
            ->assertDontSee('Log cabang lain');

        $super = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'branch_id' => null]);
        $this->actingAs($super)->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('Log cabang sendiri')
            ->assertSee('Log cabang lain');
    }
}
