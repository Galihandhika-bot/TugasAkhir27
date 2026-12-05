<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Closure;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * B4: hari libur / penutupan per tanggal.
 */
class AdminClosureTest extends TestCase
{
    use RefreshDatabase;

    private function branchAdmin(?int $branchId = null): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active', 'branch_id' => $branchId]);
    }


    private function makeBranch(): Branch
    {
        static $n = 0;
        $n++;

        return Branch::create([
            'code' => 'PSB-T' . $n,
            'name' => 'PlayBook Test ' . $n,
            'city' => 'Sidoarjo',
            'is_active' => true,
        ]);
    }

    private function openHour(string $date, int $branchId): void
    {
        OperatingHour::query()->create([
            'branch_id' => $branchId,
            'day_of_week' => Carbon::parse($date)->dayOfWeek,
            'open_time' => '08:00',
            'close_time' => '23:00',
            'is_open' => true,
        ]);
    }

    public function test_admin_can_add_and_delete_a_branch_holiday(): void
    {
        $branch = $this->makeBranch();
        $admin = $this->branchAdmin($branch->id);
        $date = now()->addDays(3)->toDateString();

        $this->actingAs($admin)
            ->get(route('admin.closures.index'))
            ->assertOk()
            ->assertSee('Hari libur');

        $this->actingAs($admin)
            ->post(route('admin.closures.store'), ['date' => $date, 'reason' => 'Libur nasional'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $closure = Closure::query()->firstOrFail();
        $this->assertSame($branch->id, $closure->branch_id);
        $this->assertNull($closure->room_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'closure.create']);

        $this->actingAs($admin)
            ->get(route('admin.closures.index'))
            ->assertOk()
            ->assertSee('Libur nasional');

        $this->actingAs($admin)
            ->delete(route('admin.closures.destroy', $closure))
            ->assertRedirect();

        $this->assertDatabaseCount('closures', 0);
    }

    public function test_duplicate_holiday_on_same_date_is_rejected(): void
    {
        $branch = $this->makeBranch();
        $admin = $this->branchAdmin($branch->id);
        $date = now()->addDays(2)->toDateString();

        Closure::query()->create(['branch_id' => $branch->id, 'date' => $date, 'reason' => 'Perbaikan']);

        $this->actingAs($admin)
            ->post(route('admin.closures.store'), ['date' => $date])
            ->assertSessionHasErrors('date');

        $this->assertDatabaseCount('closures', 1);
    }

    public function test_branch_admin_cannot_delete_another_branch_holiday(): void
    {
        $ownBranch = $this->makeBranch();
        $otherBranch = $this->makeBranch();
        $admin = $this->branchAdmin($ownBranch->id);
        $foreign = Closure::query()->create(['branch_id' => $otherBranch->id, 'date' => now()->addDay()->toDateString()]);

        $this->actingAs($admin)
            ->delete(route('admin.closures.destroy', $foreign))
            ->assertForbidden();

        $this->assertDatabaseHas('closures', ['id' => $foreign->id]);
    }

    public function test_branch_holiday_blocks_customer_availability_and_booking(): void
    {
        $branch = $this->makeBranch();
        $room = Room::factory()->create(['branch_id' => $branch->id, 'status' => 'Available', 'is_closed' => false]);
        $date = now()->addDays(2)->toDateString();
        $this->openHour($date, $branch->id);
        Closure::query()->create(['branch_id' => $branch->id, 'date' => $date, 'reason' => 'Libur nasional']);

        Sanctum::actingAs(User::factory()->create(['branch_id' => $branch->id]));

        $this->getJson('/api/v1/rooms/available?booking_date='.$date.'&start_time=10:00&duration_hours=1&branch_id='.$branch->id)
            ->assertStatus(422)
            ->assertJsonPath('errors.booking_date.0', 'Libur nasional');

        $this->postJson('/api/v1/bookings?branch_id='.$branch->id, [
            'room_id' => $room->id,
            'booking_date' => $date,
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_hours' => 1,
            'payment_method' => 'cash_at_counter',
        ])->assertStatus(422)->assertJsonPath('errors.booking_date.0', 'Libur nasional');
    }

    public function test_room_holiday_hides_only_that_room(): void
    {
        $branch = $this->makeBranch();
        $closed = Room::factory()->create(['branch_id' => $branch->id, 'status' => 'Available', 'is_closed' => false, 'quantity' => 1]);
        $open = Room::factory()->create(['branch_id' => $branch->id, 'status' => 'Available', 'is_closed' => false, 'quantity' => 1]);
        $date = now()->addDays(2)->toDateString();
        $this->openHour($date, $branch->id);
        Closure::query()->create(['branch_id' => $branch->id, 'room_id' => $closed->id, 'date' => $date, 'reason' => 'AC rusak']);

        Sanctum::actingAs(User::factory()->create(['branch_id' => $branch->id]));

        $this->getJson('/api/v1/rooms/available?booking_date='.$date.'&start_time=10:00&duration_hours=1&branch_id='.$branch->id)
            ->assertOk()
            ->assertJsonFragment(['id' => $open->id])
            ->assertJsonMissing(['id' => $closed->id]);
    }

    public function test_holiday_blocks_admin_reschedule(): void
    {
        $branch = $this->makeBranch();
        $admin = $this->branchAdmin($branch->id);
        $room = Room::factory()->create(['branch_id' => $branch->id, 'status' => 'Available', 'is_closed' => false]);
        $date = now()->addDays(4)->toDateString();
        $this->openHour($date, $branch->id);

        $booking = Booking::factory()->for($room)->create([
            'branch_id' => $branch->id,
            'booking_date' => $date,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);
        Ticket::query()->create(['booking_id' => $booking->id, 'status' => 'unpaid']);

        Closure::query()->create(['branch_id' => $branch->id, 'date' => $date, 'reason' => 'Libur']);

        $this->actingAs($admin)
            ->post(route('admin.bookings.reschedule', $booking), [
                'booking_date' => $date,
                'start_time' => '15:00',
            ])
            ->assertSessionHasErrors('booking_date');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'start_time' => '10:00']);
    }
}
