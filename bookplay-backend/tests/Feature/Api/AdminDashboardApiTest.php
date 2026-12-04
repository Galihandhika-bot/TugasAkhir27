<?php

namespace Tests\Feature\Api;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Ringkasan dashboard untuk aplikasi mobile.
 *
 * Kontrak: docs/api-admin.md bagian 2. Angka wajib sama dengan web admin
 * (satu sumber: App\Services\DashboardSummary).
 */
class AdminDashboardApiTest extends TestCase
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
            'name' => 'Admin Gedangan',
            'email' => 'admin.dashboard@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan->id,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    private function superAdmin(): User
    {
        return $this->admin([
            'name' => 'Super Admin',
            'email' => 'super.dashboard@example.test',
            'role' => 'super_admin',
            'branch_id' => null,
        ]);
    }

    private function paidBooking(Branch $branch, int $amount = 100_000, ?string $date = null): Booking
    {
        $date ??= now()->toDateString();

        $customer = User::factory()->create([
            'role' => 'user', 'status' => 'active', 'branch_id' => $branch->id,
        ]);
        $room = Room::factory()->create([
            'quantity' => 3, 'status' => 'Available', 'branch_id' => $branch->id,
        ]);

        $booking = Booking::factory()->for($customer)->for($room)->create([
            'branch_id' => $branch->id,
            'status' => 'confirmed',
            'booking_date' => $date,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
        ]);

        Transaction::factory()->for($booking)->paid()->create([
            'amount' => $amount,
            'paid_at' => $date.' 10:15:00',
        ]);

        Ticket::factory()->for($booking)->create(['status' => 'paid']);

        return $booking;
    }

    private function asAdmin(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_admin_sees_only_own_branch_numbers(): void
    {
        $this->paidBooking($this->gedangan, 100_000);
        $this->paidBooking($this->sedati, 250_000);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.branch.id', $this->gedangan->id)
            ->assertJsonPath('data.today.bookings', 1)
            ->assertJsonPath('data.today.revenue', 100_000)
            ->assertJsonCount(0, 'data.branch_stats');
    }

    public function test_date_query_returns_that_day(): void
    {
        $yesterday = now()->subDay()->toDateString();
        $this->paidBooking($this->gedangan, 75_000, $yesterday);

        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/dashboard/summary?date='.$yesterday)
            ->assertOk()
            ->assertJsonPath('data.today.date', $yesterday)
            ->assertJsonPath('data.today.bookings', 1)
            ->assertJsonPath('data.today.revenue', 75_000);
    }

    public function test_invalid_date_is_rejected(): void
    {
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/dashboard/summary?date=03-12-2026')
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');
    }

    public function test_super_admin_all_branches_sees_aggregate_and_branch_stats(): void
    {
        $this->paidBooking($this->gedangan, 100_000);
        $this->paidBooking($this->sedati, 250_000);

        $token = $this->token($this->superAdmin(), null);

        $response = $this->asAdmin($token)
            ->getJson('/api/v1/admin/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.branch', null)
            ->assertJsonPath('data.today.bookings', 2)
            ->assertJsonPath('data.today.revenue', 350_000);

        $stats = collect($response->json('data.branch_stats'))->keyBy('branch_id');

        $this->assertSame(100_000, $stats[$this->gedangan->id]['revenue']);
        $this->assertSame(250_000, $stats[$this->sedati->id]['revenue']);
        $this->assertCount(2, $stats);
    }

    public function test_super_admin_can_pick_one_branch_with_branch_id(): void
    {
        $this->paidBooking($this->gedangan, 100_000);
        $this->paidBooking($this->sedati, 250_000);

        $token = $this->token($this->superAdmin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/dashboard/summary?branch_id='.$this->sedati->id)
            ->assertOk()
            ->assertJsonPath('data.branch.id', $this->sedati->id)
            ->assertJsonPath('data.today.bookings', 1)
            ->assertJsonPath('data.today.revenue', 250_000);
    }

    public function test_branch_admin_branch_id_in_query_is_ignored(): void
    {
        $this->paidBooking($this->gedangan, 100_000);
        $this->paidBooking($this->sedati, 250_000);

        $token = $this->token($this->admin(), $this->gedangan->id);

        // Cabang admin biasa tidak boleh dipindah dari request (A2 aturan 3).
        $this->asAdmin($token)
            ->getJson('/api/v1/admin/dashboard/summary?branch_id='.$this->sedati->id)
            ->assertOk()
            ->assertJsonPath('data.branch.id', $this->gedangan->id)
            ->assertJsonPath('data.today.revenue', 100_000);
    }

    public function test_unknown_branch_id_is_rejected(): void
    {
        $token = $this->token($this->superAdmin(), null);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/dashboard/summary?branch_id=999999')
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Cabang tidak ditemukan.');
    }

    public function test_customer_token_cannot_open_dashboard(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/dashboard/summary')
            ->assertStatus(403);
    }

    public function test_guest_cannot_open_dashboard(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/dashboard/summary')->assertStatus(401);
    }
}
