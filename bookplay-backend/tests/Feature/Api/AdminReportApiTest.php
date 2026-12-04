<?php

namespace Tests\Feature\Api;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Bundle;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Laporan + export CSV/PDF dari aplikasi mobile (G5).
 *
 * Kontrak: docs/api-admin.md bagian 12. Angka & isi export memakai
 * `App\Services\ReportSummary` — sama dengan web.
 */
class AdminReportApiTest extends TestCase
{
    use RefreshDatabase;

    private Branch $gedangan;

    private Branch $sedati;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gedangan = Branch::query()->where('code', 'PSB-GDG')->firstOrFail();
        $this->sedati = Branch::query()->where('code', 'PSB-BDR')->firstOrFail();
    }

    private function token(User $user, ?int $branchId = null): string
    {
        $token = $user->createToken('admin-mobile', ['admin'], now()->addDays(30));

        DB::table('personal_access_tokens')
            ->where('id', $token->accessToken->id)
            ->update(['branch_id' => $branchId]);

        return $token->plainTextToken;
    }

    /** @param array<string, mixed> $attributes */
    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin.report@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan->id,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    private function asAdmin(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    /** Booking lunas hari ini di cabang tertentu, plus satu item F&B. */
    private function paidBooking(Branch $branch, int $amount, int $fnbSubtotal = 10_000, int $durationHours = 2): Booking
    {
        $room = Room::factory()->create(['branch_id' => $branch->id]);
        $bundle = Bundle::factory()->create(['branch_id' => $branch->id]);
        $customer = User::factory()->create([
            'role' => 'user', 'status' => 'active', 'branch_id' => $branch->id,
        ]);
        $booking = Booking::factory()->for($customer)->for($room)->for($bundle)->create([
            'branch_id' => $branch->id,
            'booking_date' => today(),
            'duration_hours' => $durationHours,
            'status' => 'confirmed',
        ]);
        Transaction::factory()->for($booking)->create([
            'payment_status' => 'paid', 'amount' => $amount,
        ]);
        $fnb = FnbItem::factory()->create(['branch_id' => $branch->id, 'name' => 'Es Teh']);
        BookingItem::factory()->for($booking)->create([
            'fnb_item_id' => $fnb->id, 'item_name' => 'Es Teh',
            'unit_price' => $fnbSubtotal, 'quantity' => 1, 'subtotal' => $fnbSubtotal,
        ]);

        return $booking;
    }

    public function test_summary_is_scoped_to_branch_and_reports_totals(): void
    {
        $booking = $this->paidBooking($this->gedangan, 75_000, 10_000);
        $this->paidBooking($this->sedati, 200_000, 50_000);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->getJson('/api/v1/admin/reports?start_date='.today()->toDateString().'&end_date='.today()->toDateString())
            ->assertOk()
            ->assertJsonPath('data.revenue_total', 75_000)
            ->assertJsonPath('data.fnb_total', 10_000)
            ->assertJsonPath('data.bookings_count', 1)
            ->assertJsonPath('data.paid_count', 1)
            ->assertJsonPath('data.pending_count', 0);

        // Okupansi & top F&B ikut ter-scope.
        $occupancy = collect($response->json('data.occupancy'));
        $this->assertTrue($occupancy->contains(fn ($row) => $row['room_name'] === $booking->room->name));

        $top = collect($response->json('data.fnb_top'));
        $this->assertSame('Es Teh', $top->first()['item_name']);
        $this->assertSame(1, $top->first()['total_qty']);
    }

    public function test_occupancy_capacity_is_positive_and_rate_is_sane(): void
    {
        // Regresi: `Carbon::diffInMinutes` bertanda membuat kapasitas negatif
        // (mis. -1.284 jam untuk 7 hari × 00:00–23:00), sehingga layar laporan
        // menampilkan "0/-1284 jam" dan okupansi 0%.
        foreach (range(0, 6) as $day) {
            OperatingHour::factory()->create([
                'branch_id' => $this->gedangan->id,
                'day_of_week' => $day,
                'open_time' => '00:00',
                'close_time' => '23:00',
                'is_open' => true,
            ]);
        }

        $this->paidBooking($this->gedangan, 60_000);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->getJson('/api/v1/admin/reports?start_date='.today()->toDateString().'&end_date='.today()->toDateString())
            ->assertOk();

        $occupancy = collect($response->json('data.occupancy'));
        $this->assertTrue($occupancy->isNotEmpty());

        foreach ($occupancy as $row) {
            // 7 hari × 23 jam = 161 jam kapasitas untuk rentang satu hari.
            $this->assertSame(161, $row['capacity_hours']);
            $this->assertGreaterThanOrEqual(0, $row['occupancy_rate']);
            $this->assertLessThanOrEqual(100, $row['occupancy_rate']);
        }
    }

    public function test_summary_includes_revenue_by_date_and_branch_summary(): void
    {
        $this->paidBooking($this->gedangan, 60_000);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->getJson('/api/v1/admin/reports?start_date='.today()->toDateString().'&end_date='.today()->toDateString())
            ->assertOk();

        $byDate = collect($response->json('data.revenue_by_date'));
        $this->assertSame(today()->toDateString(), $byDate->first()['date']);
        $this->assertSame(60_000, $byDate->first()['amount']);

        $branches = collect($response->json('data.branch_summary'));
        $gedangan = $branches->firstWhere('branch_id', $this->gedangan->id);
        $this->assertSame(60_000, $gedangan['revenue']);
        $this->assertSame(1, $gedangan['bookings']);
    }

    public function test_status_filter_only_counts_matching_bookings(): void
    {
        $booking = $this->paidBooking($this->gedangan, 40_000);
        $booking->update(['status' => 'pending']);
        $this->paidBooking($this->gedangan, 90_000);

        $token = $this->token($this->admin(), $this->gedangan->id);

        // Filter status hanya memengaruhi hitungan booking/okupansi; pendapatan
        // tetap dihitung dari transaksi `paid` di rentang yang sama (sama dengan web).
        $this->asAdmin($token)
            ->getJson('/api/v1/admin/reports?status=pending&start_date='.today()->toDateString().'&end_date='.today()->toDateString())
            ->assertOk()
            ->assertJsonPath('data.bookings_count', 1)
            ->assertJsonPath('data.paid_count', 1)
            ->assertJsonPath('data.revenue_total', 130_000);
    }

    public function test_csv_export_has_header_and_rows(): void
    {
        $this->paidBooking($this->gedangan, 75_000);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->get('/api/v1/admin/reports/export-csv?start_date='.today()->toDateString().'&end_date='.today()->toDateString())
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $body = $response->streamedContent();

        $this->assertStringContainsString('Tanggal,Cabang,Jenis,Keterangan,Jumlah', $body);
        $this->assertStringContainsString($this->gedangan->name, $body);
        $this->assertStringContainsString('75000', $body);
    }

    public function test_csv_is_scoped_to_branch(): void
    {
        $this->paidBooking($this->gedangan, 75_000);
        $other = $this->paidBooking($this->sedati, 200_000);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $body = $this->asAdmin($token)
            ->get('/api/v1/admin/reports/export-csv?start_date='.today()->toDateString().'&end_date='.today()->toDateString())
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('75000', $body);
        $this->assertStringNotContainsString($other->booking_code, $body);
    }

    public function test_pdf_export_downloads_pdf(): void
    {
        $this->paidBooking($this->gedangan, 75_000);
        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->get('/api/v1/admin/reports/export-pdf?start_date='.today()->toDateString().'&end_date='.today()->toDateString())
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('laporan-', (string) $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_super_admin_in_all_branches_sees_all_branch_rows(): void
    {
        $this->paidBooking($this->gedangan, 75_000);
        $this->paidBooking($this->sedati, 200_000);

        $super = User::factory()->create([
            'role' => 'super_admin', 'status' => 'active', 'branch_id' => null,
            'email' => 'super.report@example.test',
        ]);
        $token = $this->token($super, null);

        $response = $this->asAdmin($token)
            ->getJson('/api/v1/admin/reports?start_date='.today()->toDateString().'&end_date='.today()->toDateString())
            ->assertOk();

        $this->assertSame(275_000, $response->json('data.revenue_total'));
        $this->assertCount(2, $response->json('data.branch_summary'));
    }

    public function test_customer_is_rejected(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/reports')->assertStatus(403);
        $this->asAdmin($token)->get('/api/v1/admin/reports/export-csv')->assertStatus(403);
    }

    public function test_guest_is_rejected(): void
    {
        // Bearer header dari tes lain ikut terbawa, jadi guest diuji di tes sendiri.
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/reports')->assertStatus(401);
    }
}
