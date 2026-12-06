<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchScopingTest extends TestCase
{
    use RefreshDatabase;

    private function gedangan(): Branch
    {
        return Branch::query()->where('code', Branch::GEDANGAN)->firstOrFail();
    }

    private function sedati(): Branch
    {
        return Branch::query()->where('code', Branch::BUDURAN)->firstOrFail();
    }

    private function branchAdmin(Branch $branch): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $branch->id,
        ]);
    }

    private function superAdmin(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
            'status' => 'active',
            'branch_id' => null,
        ]);
    }

    private function paidBooking(Branch $branch, string $code): Booking
    {
        $room = Room::factory()->create([
            'branch_id' => $branch->id,
            'name' => 'Room '.$code,
        ]);

        $start = now()->addMinutes(10);

        $booking = Booking::factory()->for(User::factory()->create(['role' => 'user']))->for($room)->create([
            'branch_id' => $branch->id,
            'booking_code' => $code,
            'status' => 'confirmed',
            'booking_date' => $start->toDateString(),
            'start_time' => $start->format('H:i'),
            'end_time' => $start->copy()->addHours(2)->format('H:i'),
            'duration_hours' => 2,
        ]);

        Transaction::factory()->for($booking)->create(['payment_status' => 'paid']);
        Ticket::factory()->for($booking)->create(['status' => 'paid']);

        return $booking->fresh(['transaction', 'ticket']);
    }

    public function test_branch_admin_only_sees_its_own_catalog(): void
    {
        $admin = $this->branchAdmin($this->gedangan());
        $ownRoom = Room::factory()->create(['branch_id' => $this->gedangan()->id, 'name' => 'Gedangan Room']);
        $otherRoom = Room::factory()->create(['branch_id' => $this->sedati()->id, 'name' => 'Sedati Room']);

        $this->actingAs($admin)->get(route('admin.rooms.index'))
            ->assertOk()
            ->assertSee('Gedangan Room')
            ->assertDontSee('Sedati Room');

        $this->actingAs($admin)->get(route('admin.rooms.edit', $otherRoom))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.rooms.edit', $ownRoom))->assertOk();
    }

    public function test_branch_admin_cannot_open_other_branch_booking_ticket_or_transaction(): void
    {
        $admin = $this->branchAdmin($this->gedangan());
        $booking = $this->paidBooking($this->sedati(), 'BK-BDR-001');

        $this->actingAs($admin)->get(route('admin.bookings.show', $booking))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.tickets.show', $booking->ticket))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.transactions.show', $booking->transaction))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertDontSee('BK-BDR-001');
    }

    public function test_super_admin_can_switch_branch_and_sees_that_branch(): void
    {
        $super = $this->superAdmin();
        Room::factory()->create(['branch_id' => $this->gedangan()->id, 'name' => 'Gedangan Room']);
        Room::factory()->create(['branch_id' => $this->sedati()->id, 'name' => 'Sedati Room']);

        // Default super admin: gabungan semua cabang.
        $this->actingAs($super)->get(route('admin.rooms.index'))
            ->assertOk()
            ->assertSee('Gedangan Room')
            ->assertSee('Sedati Room')
            ->assertSee('Semua cabang');

        $this->actingAs($super)
            ->post(route('admin.branch.switch'), [
                'branch_id' => $this->sedati()->id,
                'password' => 'password',
                'code' => app(\App\Services\TotpService::class)->code((string) $super->two_factor_secret),
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_active_branch_id', $this->sedati()->id);

        $this->actingAs($super)->get(route('admin.rooms.index'))
            ->assertOk()
            ->assertSee('Sedati Room')
            ->assertDontSee('Gedangan Room');
    }

    public function test_branch_admin_cannot_manage_branches_or_switch(): void
    {
        $admin = $this->branchAdmin($this->gedangan());

        $this->actingAs($admin)->get(route('admin.branches.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.staff.index'))->assertForbidden();
        $this->actingAs($admin)
            ->post(route('admin.branch.switch'), ['branch_id' => $this->sedati()->id])
            ->assertForbidden();
    }

    public function test_check_in_rejects_a_ticket_from_another_branch(): void
    {
        $admin = $this->branchAdmin($this->gedangan());
        $booking = $this->paidBooking($this->sedati(), 'BK-BDR-002');

        $this->actingAs($admin)
            ->postJson(route('admin.check-in.lookup'), ['code' => $booking->booking_code])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tiket ini milik PlayBook Sedati. Scan di cabang tersebut.');

        $this->actingAs($admin)
            ->postJson(route('admin.bookings.check-in', $booking))
            ->assertStatus(422);

        $this->assertNull($booking->ticket->fresh()->checked_in_at);
    }

    public function test_check_in_still_works_for_own_branch(): void
    {
        $admin = $this->branchAdmin($this->gedangan());
        $booking = $this->paidBooking($this->gedangan(), 'BK-GDG-001');

        $this->actingAs($admin)
            ->postJson(route('admin.bookings.check-in', $booking))
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_staff_page_requires_super_admin_and_updates_staff_branch(): void
    {
        $super = $this->superAdmin();
        $staff = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan()->id,
        ]);

        $this->actingAs($super)->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee($staff->email);

        $this->actingAs($super)
            ->patch(route('admin.staff.update', $staff), [
                'role' => 'admin',
                'branch_id' => $this->sedati()->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'role' => 'admin',
            'branch_id' => $this->sedati()->id,
        ]);
    }

    public function test_reports_and_csv_export_are_scoped_to_the_active_branch(): void
    {
        $admin = $this->branchAdmin($this->gedangan());
        $own = $this->paidBooking($this->gedangan(), 'BK-GDG-REPORT');
        $other = $this->paidBooking($this->sedati(), 'BK-BDR-REPORT');

        $response = $this->actingAs($admin)->get(route('admin.reports.export-csv', [
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
        ]));

        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString($own->booking_code, $csv);
        $this->assertStringNotContainsString($other->booking_code, $csv);
        $this->assertStringContainsString('PlayBook Gedangan', $csv);
    }

    public function test_room_created_from_admin_gets_the_active_branch(): void
    {
        $admin = $this->branchAdmin($this->sedati());

        $this->actingAs($admin)->post(route('admin.rooms.store'), [
            'name' => 'Sedati Baru',
            'type' => 'Standard',
            'price_per_hour' => 50000,
            'quantity' => 1,
            'status' => 'Available',
        ])->assertRedirect(route('admin.rooms.index'));

        $this->assertDatabaseHas('rooms', [
            'name' => 'Sedati Baru',
            'branch_id' => $this->sedati()->id,
        ]);
    }
}
