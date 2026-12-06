<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminBranchTest extends TestCase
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

    /** Muatan ganti cabang: kata sandi + kode 2FA (aksi ini diperlakukan login ulang). */
    private function reauthPayload(User $user, int $branchId): array
    {
        return [
            'branch_id' => $branchId,
            'password' => 'password',
            'code' => app(\App\Services\TotpService::class)->code((string) $user->two_factor_secret),
        ];
    }

    private function superAdmin(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
            'status' => 'active',
            'branch_id' => null,
        ]);
    }

    public function test_super_admin_defaults_to_all_branches_on_first_visit(): void
    {
        $super = $this->superAdmin();
        Room::factory()->create(['branch_id' => $this->gedangan()->id, 'name' => 'Gedangan Room']);
        Room::factory()->create(['branch_id' => $this->sedati()->id, 'name' => 'Sedati Room']);

        $this->actingAs($super)->get(route('admin.rooms.index'))
            ->assertOk()
            ->assertSee('Gedangan Room')
            ->assertSee('Sedati Room')
            ->assertSee('Semua cabang');
    }

    public function test_super_admin_can_switch_to_all_branches_and_sees_both_catalogs(): void
    {
        $super = $this->superAdmin();
        Room::factory()->create(['branch_id' => $this->gedangan()->id, 'name' => 'Gedangan Room']);
        Room::factory()->create(['branch_id' => $this->sedati()->id, 'name' => 'Sedati Room']);

        $this->actingAs($super)
            ->post(route('admin.branch.switch'), $this->reauthPayload($super, 0))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_active_branch_id', 0);

        $this->actingAs($super)->get(route('admin.rooms.index'))
            ->assertOk()
            ->assertSee('Gedangan Room')
            ->assertSee('Sedati Room')
            ->assertSee('Semua cabang');
    }

    public function test_all_branches_mode_requires_a_specific_branch_when_creating_catalog(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)
            ->post(route('admin.branch.switch'), $this->reauthPayload($super, 0))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($super)->post(route('admin.rooms.store'), [
            'name' => 'Room Tanpa Cabang',
            'type' => 'Standard',
            'price_per_hour' => 50000,
            'quantity' => 1,
            'status' => 'Available',
        ])->assertSessionHasErrors('branch_id');

        $this->assertDatabaseMissing('rooms', ['name' => 'Room Tanpa Cabang']);
    }

    public function test_switch_rejects_an_inactive_branch(): void
    {
        $super = $this->superAdmin();
        $inactive = Branch::query()->create([
            'code' => 'PSB-OFF',
            'name' => 'PlayBook Tutup',
            'is_active' => false,
        ]);

        $this->actingAs($super)
            ->post(route('admin.branch.switch'), $this->reauthPayload($super, $inactive->id))
            ->assertSessionHasErrors('branch_id');

        $this->assertNotSame($inactive->id, session('admin_active_branch_id'));
    }

    public function test_branch_with_upcoming_booking_cannot_be_deactivated(): void
    {
        $super = $this->superAdmin();
        $branch = $this->sedati();

        $room = Room::factory()->create(['branch_id' => $branch->id]);
        Booking::factory()->for(User::factory()->create(['role' => 'user']))->for($room)->create([
            'branch_id' => $branch->id,
            'status' => 'confirmed',
            'booking_date' => now()->addDay()->toDateString(),
        ]);

        $this->actingAs($super)
            ->delete(route('admin.branches.destroy', $branch))
            ->assertSessionHasErrors('branch');

        $this->assertTrue($branch->fresh()->is_active);
    }

    public function test_dashboard_shows_per_branch_summary_only_for_super_admin(): void
    {
        $super = $this->superAdmin();
        $branchAdmin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan()->id,
        ]);

        $this->actingAs($super)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan per cabang')
            ->assertSee('PlayBook Gedangan')
            ->assertSee('PlayBook Sedati');

        $this->actingAs($branchAdmin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Ringkasan per cabang');
    }


    public function test_bookings_and_tickets_index_show_branch_identity(): void
    {
        $super = $this->superAdmin();

        foreach ([[$this->gedangan(), 'BK-GDG-ID'], [$this->sedati(), 'BK-BDR-ID']] as [$branch, $code]) {
            $room = Room::factory()->create(['branch_id' => $branch->id]);
            $booking = Booking::factory()->for(User::factory()->create(['role' => 'user']))->for($room)->create([
                'branch_id' => $branch->id,
                'booking_code' => $code,
                'booking_date' => now()->toDateString(),
            ]);
            Transaction::factory()->for($booking)->create(['payment_status' => 'paid']);
            $booking->ticket()->create(['status' => 'paid', 'ticket_code' => 'BOOKPLAY:'.$code]);
        }

        $this->actingAs($super)->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('Cabang')
            ->assertSee('PlayBook Gedangan')
            ->assertSee('PlayBook Sedati');

        $this->actingAs($super)->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee('Cabang')
            ->assertSee('PlayBook Gedangan')
            ->assertSee('PlayBook Sedati');
    }


    public function test_transactions_index_shows_per_branch_finance_and_grand_total(): void
    {
        $super = $this->superAdmin();

        foreach ([[$this->gedangan(), 'BK-GDG-FIN', 150000, 'paid'], [$this->sedati(), 'BK-BDR-FIN', 90000, 'paid']] as [$branch, $code, $amount, $status]) {
            $room = Room::factory()->create(['branch_id' => $branch->id]);
            $booking = Booking::factory()->for(User::factory()->create(['role' => 'user']))->for($room)->create([
                'branch_id' => $branch->id,
                'booking_code' => $code,
                'booking_date' => now()->toDateString(),
            ]);
            Transaction::factory()->for($booking)->create(['payment_status' => $status, 'amount' => $amount, 'paid_at' => now()]);
        }

        $this->actingAs($super)->get(route('admin.transactions.index'))
            ->assertOk()
            ->assertSee('Laporan keuangan per cabang')
            ->assertSee('Total keseluruhan')
            ->assertSee('Rp150.000')
            ->assertSee('Rp90.000')
            ->assertSee('Rp240.000');
    }

    public function test_reports_show_per_branch_revenue_with_grand_total(): void
    {
        $super = $this->superAdmin();

        foreach ([[$this->gedangan(), 'BK-GDG-REV', 50000], [$this->sedati(), 'BK-BDR-REV', 70000]] as [$branch, $code, $amount]) {
            $room = Room::factory()->create(['branch_id' => $branch->id]);
            $booking = Booking::factory()->for(User::factory()->create(['role' => 'user']))->for($room)->create([
                'branch_id' => $branch->id,
                'booking_code' => $code,
                'booking_date' => now()->toDateString(),
            ]);
            Transaction::factory()->for($booking)->create(['payment_status' => 'paid', 'amount' => $amount]);
        }

        $this->actingAs($super)->get(route('admin.reports.index', [
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Laporan keuangan per cabang')
            ->assertSee('PlayBook Gedangan')
            ->assertSee('PlayBook Sedati')
            ->assertSee('Total keseluruhan')
            ->assertSee('Rp50.000')
            ->assertSee('Rp70.000')
            ->assertSee('Rp120.000');

        $pdf = $this->actingAs($super)->get(route('admin.reports.export-pdf', [
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
        ]));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
    }

    public function test_dashboard_branch_summary_has_a_total_row(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total keseluruhan');
    }

    public function test_csv_in_all_branches_mode_names_each_booking_branch(): void
    {
        $super = $this->superAdmin();

        foreach ([[$this->gedangan(), 'BK-GDG-SUPER'], [$this->sedati(), 'BK-BDR-SUPER']] as [$branch, $code]) {
            $room = Room::factory()->create(['branch_id' => $branch->id]);
            $booking = Booking::factory()->for(User::factory()->create(['role' => 'user']))->for($room)->create([
                'branch_id' => $branch->id,
                'booking_code' => $code,
                'booking_date' => now()->toDateString(),
            ]);
            Transaction::factory()->for($booking)->create(['payment_status' => 'paid', 'amount' => 50000]);
        }

        $this->actingAs($super)
            ->post(route('admin.branch.switch'), $this->reauthPayload($super, 0))
            ->assertRedirect(route('admin.dashboard'));

        $response = $this->actingAs($super)->get(route('admin.reports.export-csv', [
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
        ]));

        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('BK-GDG-SUPER', $csv);
        $this->assertStringContainsString('BK-BDR-SUPER', $csv);
        $this->assertStringContainsString('PlayBook Gedangan', $csv);
        $this->assertStringContainsString('PlayBook Sedati', $csv);
    }
}
