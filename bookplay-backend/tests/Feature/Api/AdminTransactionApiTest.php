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
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Transaksi admin dari aplikasi mobile.
 *
 * Kontrak: docs/api-admin.md bagian 6. Efek samping status `paid` (booking
 * confirmed, tiket paid, notifikasi cabang) wajib sama dengan web admin.
 */
class AdminTransactionApiTest extends TestCase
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
            'email' => 'admin.transaction@example.test',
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
            'email' => 'super.transaction@example.test',
            'role' => 'super_admin',
            'branch_id' => null,
        ]);
    }

    private function transaction(Branch $branch, string $code, string $paymentStatus = 'pending'): Transaction
    {
        $customer = User::factory()->create([
            'name' => 'Pelanggan Transaksi',
            'email' => 'transaksi.'.strtolower(str_replace('_', '-', $code)).'@example.test',
            'role' => 'user',
            'status' => 'active',
            'branch_id' => $branch->id,
        ]);
        $room = Room::factory()->create([
            'quantity' => 3, 'status' => 'Available', 'branch_id' => $branch->id,
        ]);

        $booking = Booking::factory()->for($customer)->for($room)->create([
            'branch_id' => $branch->id,
            'booking_code' => $code,
            'status' => 'pending',
            'booking_date' => now()->toDateString(),
            'duration_hours' => 2,
            'total_amount' => 150_000,
        ]);

        $transaction = Transaction::factory()->for($booking)->create([
            'payment_status' => $paymentStatus,
            'payment_method' => 'cash_at_counter',
            'amount' => 150_000,
            'paid_at' => $paymentStatus === 'paid' ? now() : null,
        ]);
        Ticket::factory()->for($booking)->create([
            'status' => $paymentStatus === 'paid' ? 'paid' : 'unpaid',
        ]);

        return $transaction->fresh(['booking.user', 'booking.room', 'booking.branch', 'booking.ticket']);
    }

    private function asAdmin(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_list_is_scoped_to_own_branch_and_filterable(): void
    {
        $this->transaction($this->gedangan, 'BK-TRX-A', 'pending');
        $this->transaction($this->sedati, 'BK-TRX-B', 'paid');

        $token = $this->token($this->admin(), $this->gedangan->id);

        $codes = collect($this->asAdmin($token)->getJson('/api/v1/admin/transactions')->assertOk()->json('data.data'))
            ->pluck('booking.booking_code');

        $this->assertTrue($codes->contains('BK-TRX-A'));
        $this->assertFalse($codes->contains('BK-TRX-B'));

        $paid = collect($this->asAdmin($token)->getJson('/api/v1/admin/transactions?payment_status=paid')->assertOk()->json('data.data'));

        $this->assertCount(0, $paid);
    }

    public function test_search_parameter_q_filters_transactions(): void
    {
        $this->transaction($this->gedangan, 'BK-CARI-1', 'paid');
        $this->transaction($this->gedangan, 'BK-LAIN-2', 'paid');

        $token = $this->token($this->admin(), $this->gedangan->id);

        $codes = collect(
            $this->asAdmin($token)->getJson('/api/v1/admin/transactions?q=CARI')->assertOk()->json('data.data')
        )->pluck('booking.booking_code');

        // Aplikasi mengirim `q`; web mengirim `search` — keduanya harus menyaring.
        $this->assertSame(['BK-CARI-1'], $codes->all());

        $codesWeb = collect(
            $this->asAdmin($token)->getJson('/api/v1/admin/transactions?search=LAIN')->assertOk()->json('data.data')
        )->pluck('booking.booking_code');

        $this->assertSame(['BK-LAIN-2'], $codesWeb->all());
    }

    public function test_detail_payload_is_complete(): void
    {
        $transaction = $this->transaction($this->gedangan, 'BK-TRX-C', 'paid');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/transactions/'.$transaction->id)
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.amount', 150_000)
            ->assertJsonPath('data.amount_matches', true)
            ->assertJsonPath('data.booking.booking_code', 'BK-TRX-C')
            ->assertJsonPath('data.booking.branch.id', $this->gedangan->id)
            ->assertJsonStructure(['data' => [
                'id', 'amount', 'payment_status', 'payment_method', 'paid_at',
                'receipt_sent_at', 'amount_matches', 'booking' => [
                    'id', 'booking_code', 'customer', 'customer_email', 'room', 'branch',
                    'booking_date', 'start_time', 'end_time', 'duration_hours', 'status',
                    'total_amount', 'ticket_status', 'items',
                ],
            ]]);
    }

    public function test_marking_paid_confirms_booking_and_issues_paid_ticket(): void
    {
        Mail::fake();

        $transaction = $this->transaction($this->gedangan, 'BK-TRX-D', 'pending');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/transactions/'.$transaction->id.'/status', [
                'payment_status' => 'paid',
                'payment_method' => 'cash',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Status pembayaran diperbarui.')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.booking.status', 'confirmed')
            ->assertJsonPath('data.booking.ticket_status', 'paid');

        $this->assertNotNull($transaction->fresh()->paid_at);
        $this->assertDatabaseHas('bookings', ['id' => $transaction->booking_id, 'status' => 'confirmed']);
        $this->assertDatabaseHas('tickets', ['booking_id' => $transaction->booking_id, 'status' => 'paid']);
    }

    public function test_invalid_payment_status_is_rejected(): void
    {
        $transaction = $this->transaction($this->gedangan, 'BK-TRX-E', 'pending');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/transactions/'.$transaction->id.'/status', [
                'payment_status' => 'lunas',
                'payment_method' => 'cash',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('payment_status');

        $this->assertSame('pending', $transaction->fresh()->payment_status);
    }

    public function test_admin_cannot_open_transaction_from_other_branch(): void
    {
        $transaction = $this->transaction($this->sedati, 'BK-TRX-F', 'pending');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/transactions/'.$transaction->id)
            ->assertStatus(403);

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/transactions/'.$transaction->id.'/status', [
                'payment_status' => 'paid',
                'payment_method' => 'cash',
            ])
            ->assertStatus(403);

        $this->assertSame('pending', $transaction->fresh()->payment_status);
    }

    public function test_super_admin_in_all_branches_sees_every_transaction(): void
    {
        $this->transaction($this->gedangan, 'BK-TRX-G', 'paid');
        $this->transaction($this->sedati, 'BK-TRX-H', 'paid');

        $token = $this->token($this->superAdmin(), null);

        $codes = collect($this->asAdmin($token)->getJson('/api/v1/admin/transactions')->assertOk()->json('data.data'))
            ->pluck('booking.booking_code');

        $this->assertTrue($codes->contains('BK-TRX-G'));
        $this->assertTrue($codes->contains('BK-TRX-H'));
    }

    public function test_customer_cannot_open_transaction_endpoints(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/transactions')->assertStatus(403);
    }

    public function test_guest_cannot_open_transaction_endpoints(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/transactions')->assertStatus(401);
    }
}
