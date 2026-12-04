<?php

namespace Tests\Feature\Api;

use App\Mail\BookingReceiptMail;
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
 * Booking admin dari aplikasi mobile.
 *
 * Kontrak: docs/api-admin.md bagian 3. Aksi memakai BookingActions yang sama
 * dengan web admin, jadi efek samping (tiket, invoice, broadcast) identik.
 */
class AdminBookingApiTest extends TestCase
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
        $accessToken = $user->createToken('admin-mobile', ['admin'], now()->addDays(30));

        DB::table('personal_access_tokens')
            ->where('id', $accessToken->accessToken->id)
            ->update(['branch_id' => $branchId]);

        return $accessToken->plainTextToken;
    }

    /** @param array<string, mixed> $attributes */
    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin.booking@example.test',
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
            'email' => 'super.booking@example.test',
            'role' => 'super_admin',
            'branch_id' => null,
        ]);
    }

    private function booking(
        Branch $branch = null,
        string $status = 'pending',
        string $paymentStatus = 'pending',
        string $code = 'BK-API-BOOK-1',
    ): Booking {
        $branch ??= $this->gedangan;

        $customer = User::factory()->create([
            'name' => 'Pelanggan Uji',
            'email' => 'pelanggan.'.strtolower(str_replace('_', '-', $code)).'@example.test',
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
            'status' => $status,
            'booking_date' => now()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
            'total_amount' => 123_456,
        ]);

        Transaction::factory()->for($booking)->create([
            'payment_status' => $paymentStatus,
            'payment_method' => 'cash_at_counter',
            'amount' => 1,
            'paid_at' => $paymentStatus === 'paid' ? now() : null,
        ]);
        Ticket::factory()->for($booking)->create([
            'status' => $paymentStatus === 'paid' ? 'paid' : 'unpaid',
        ]);

        return $booking->fresh(['transaction', 'ticket']);
    }

    private function asAdmin(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_list_is_scoped_and_can_be_filtered(): void
    {
        $this->booking($this->gedangan, 'pending', 'pending', 'BK-API-A');
        $this->booking($this->sedati, 'confirmed', 'paid', 'BK-API-B');

        $token = $this->token($this->admin(), $this->gedangan->id);

        $response = $this->asAdmin($token)
            ->getJson('/api/v1/admin/bookings')
            ->assertOk();

        $codes = collect($response->json('data.data'))->pluck('booking_code');

        $this->assertTrue($codes->contains('BK-API-A'));
        $this->assertFalse($codes->contains('BK-API-B'));

        $filtered = $this->asAdmin($token)
            ->getJson('/api/v1/admin/bookings?status=confirmed')
            ->assertOk()
            ->json('data.data');

        $this->assertCount(0, $filtered);
    }

    public function test_booking_detail_payload_is_complete(): void
    {
        $booking = $this->booking();
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/bookings/'.$booking->id)
            ->assertOk()
            ->assertJsonPath('data.booking_code', 'BK-API-BOOK-1')
            ->assertJsonPath('data.customer', 'Pelanggan Uji')
            ->assertJsonPath('data.branch.id', $this->gedangan->id)
            ->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.can_cancel', true)
            ->assertJsonStructure([
                'data' => [
                    'id', 'booking_code', 'customer', 'customer_email', 'room', 'booking_date',
                    'start_time', 'end_time', 'status', 'total_amount', 'payment_status',
                    'ticket_status', 'items', 'can_cancel',
                ],
            ]);
    }

    public function test_status_transition_is_applied_and_invalid_one_rejected(): void
    {
        $booking = $this->booking();
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/bookings/'.$booking->id.'/status', ['status' => 'completed'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/bookings/'.$booking->id.'/status', ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);
    }

    public function test_payment_update_marks_booking_and_ticket_as_paid(): void
    {
        $booking = $this->booking();
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/bookings/'.$booking->id.'/payment', [
                'payment_status' => 'paid',
                'payment_method' => 'cash',
            ])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.ticket_status', 'paid');

        // Amount diambil dari total booking di server, bukan dari client.
        $this->assertDatabaseHas('transactions', [
            'booking_id' => $booking->id,
            'payment_status' => 'paid',
            'amount' => 123_456,
        ]);
        $this->assertDatabaseHas('tickets', ['booking_id' => $booking->id, 'status' => 'paid']);
    }

    public function test_cancel_marks_booking_cancelled_and_blocks_completed(): void
    {
        $booking = $this->booking();
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/bookings/'.$booking->id.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);

        $completed = $this->booking($this->gedangan, 'completed', 'paid', 'BK-API-BOOK-2');

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/bookings/'.$completed->id.'/cancel')
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Booking ini tidak dapat dibatalkan.');
    }

    public function test_resend_receipt_queues_the_invoice_again(): void
    {
        Mail::fake();

        $booking = $this->booking($this->gedangan, 'confirmed', 'paid', 'BK-API-BOOK-3');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/bookings/'.$booking->id.'/resend-receipt')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Invoice dikirim ulang ke email customer.');

        Mail::assertQueued(
            BookingReceiptMail::class,
            fn (BookingReceiptMail $mail) => $mail->hasTo($booking->user->email),
        );
    }

    public function test_admin_cannot_open_booking_from_other_branch(): void
    {
        $booking = $this->booking($this->sedati, 'pending', 'pending', 'BK-API-BOOK-4');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/bookings/'.$booking->id)
            ->assertStatus(403);

        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/bookings/'.$booking->id.'/status', ['status' => 'confirmed'])
            ->assertStatus(403);
    }

    public function test_super_admin_in_all_branches_sees_bookings_from_every_branch(): void
    {
        $this->booking($this->gedangan, 'pending', 'pending', 'BK-API-C');
        $this->booking($this->sedati, 'pending', 'pending', 'BK-API-D');

        $token = $this->token($this->superAdmin(), null);

        $codes = collect(
            $this->asAdmin($token)->getJson('/api/v1/admin/bookings')->assertOk()->json('data.data')
        )->pluck('booking_code');

        $this->assertTrue($codes->contains('BK-API-C'));
        $this->assertTrue($codes->contains('BK-API-D'));
    }

    public function test_customer_cannot_use_booking_admin_endpoints(): void
    {
        $booking = $this->booking();
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)->getJson('/api/v1/admin/bookings/'.$booking->id)->assertStatus(403);
        $this->asAdmin($token)
            ->patchJson('/api/v1/admin/bookings/'.$booking->id.'/status', ['status' => 'confirmed'])
            ->assertStatus(403);
    }
}
