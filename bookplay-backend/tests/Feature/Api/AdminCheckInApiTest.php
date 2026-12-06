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
 * Check-in / scan tiket dari aplikasi Android.
 *
 * Kontrak: docs/api-admin.md bagian 4. Endpoint memakai CheckInController web
 * yang sama, jadi yang diuji di sini adalah pembungkus API-nya: autentikasi token,
 * scope cabang, dan bentuk respons JSON.
 */
class AdminCheckInApiTest extends TestCase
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

    /** Token mobile sungguhan: ability `admin` + cabang aktif dari kolom branch_id. */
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
            'email' => 'admin.checkin@example.test',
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
            'email' => 'super.checkin@example.test',
            'role' => 'super_admin',
            'branch_id' => null,
        ]);
    }

    private function booking(
        Branch $branch,
        string $code,
        string $status = 'confirmed',
        string $paymentStatus = 'paid',
    ): Booking {
        $customer = User::factory()->create([
            'role' => 'user', 'status' => 'active', 'branch_id' => $branch->id,
        ]);
        $room = Room::factory()->create([
            'quantity' => 5, 'status' => 'Available', 'branch_id' => $branch->id,
        ]);
        // Check-in hanya dibuka 30 menit sebelum jam mulai.
        $start = now()->addMinutes(10);

        $booking = Booking::factory()->for($customer)->for($room)->create([
            'branch_id' => $branch->id,
            'booking_code' => $code,
            'status' => $status,
            'booking_date' => $start->toDateString(),
            'start_time' => $start->format('H:i'),
            'end_time' => $start->copy()->addHours(2)->format('H:i'),
            'duration_hours' => 2,
        ]);

        Transaction::factory()->for($booking)->create([
            'payment_status' => $paymentStatus,
            'payment_method' => 'cash_at_counter',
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

    public function test_ready_list_contains_bookings_without_ticket(): void
    {
        $booking = $this->booking($this->gedangan, 'BK-READY-1');
        // Booking yang belum punya baris ticket sama sekali (mis. baru lunas) tetap
        // harus muncul, sama seperti daftar "Menunggu check-in" di web.
        $booking->ticket()->delete();
        $this->booking($this->sedati, 'BK-READY-OTHERCABANG');

        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/check-in/ready')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.booking_code', 'BK-READY-1')
            ->assertJsonMissing(['booking_code' => 'BK-READY-OTHERCABANG']);
    }

    public function test_ready_list_is_empty_in_all_branches_mode(): void
    {
        $this->booking($this->gedangan, 'BK-READY-2');
        $token = $this->token($this->superAdmin(), null);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/check-in/ready')
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_lookup_returns_booking_for_own_branch(): void
    {
        $booking = $this->booking($this->gedangan, 'BK-API-1');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/check-in/lookup', ['code' => 'BOOKPLAY:'.$booking->booking_code])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('booking.id', $booking->id)
            ->assertJsonPath('booking.booking_code', 'BK-API-1')
            ->assertJsonPath('booking.can_check_in', true)
            ->assertJsonPath('booking.already_used', false);
    }

    public function test_lookup_rejects_unknown_code_with_404(): void
    {
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/check-in/lookup', ['code' => 'BK-TIDAK-ADA'])
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Booking tidak ditemukan.');
    }

    public function test_lookup_requires_a_code(): void
    {
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/check-in/lookup', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }

    public function test_lookup_booking_from_other_branch_is_rejected_422(): void
    {
        $booking = $this->booking($this->sedati, 'BK-API-2');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/check-in/lookup', ['code' => $booking->booking_code])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Tiket ini milik '.$this->sedati->name.'. Scan di cabang tersebut.');
    }

    public function test_check_in_marks_ticket_used_and_booking_confirmed(): void
    {
        $booking = $this->booking($this->gedangan, 'BK-API-3', status: 'pending');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/check-in")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Check-in berhasil.')
            ->assertJsonPath('booking.status', 'confirmed')
            ->assertJsonPath('booking.already_used', true);

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);
        $this->assertNotNull($booking->fresh()->ticket->checked_in_at);
    }

    public function test_ticket_cannot_be_checked_in_twice(): void
    {
        $booking = $this->booking($this->gedangan, 'BK-API-4');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/check-in")
            ->assertOk();

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/check-in")
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Tiket sudah terpakai.');
    }

    public function test_unpaid_booking_is_rejected_unless_admin_allows_scan(): void
    {
        $booking = $this->booking($this->gedangan, 'BK-API-5', status: 'pending', paymentStatus: 'pending');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/check-in")
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Booking belum dibayar. Konfirmasi pembayaran atau minta admin mengizinkan scan.');

        $this->assertNull($booking->fresh()->ticket->checked_in_at);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/check-in", ['allow_unpaid' => true])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('booking.can_scan_unpaid', true);

        $this->assertNotNull($booking->fresh()->scan_override_at);
        $this->assertNotNull($booking->fresh()->ticket->checked_in_at);
    }

    public function test_admin_can_allow_and_revoke_scan_before_check_in(): void
    {
        $booking = $this->booking($this->gedangan, 'BK-API-6', status: 'pending', paymentStatus: 'pending');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/allow-scan")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull($booking->fresh()->scan_override_at);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/revoke-scan")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNull($booking->fresh()->scan_override_at);
    }

    public function test_scan_permission_cannot_be_revoked_after_check_in(): void
    {
        $booking = $this->booking($this->gedangan, 'BK-API-7');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/check-in")
            ->assertOk();

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/revoke-scan")
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Tiket sudah dipindai, izin tidak bisa dicabut.');
    }

    public function test_check_in_rejects_booking_from_other_branch(): void
    {
        $booking = $this->booking($this->sedati, 'BK-API-8');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/check-in")
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertNull($booking->fresh()->ticket->checked_in_at);
    }

    public function test_super_admin_in_all_branches_mode_cannot_scan(): void
    {
        $booking = $this->booking($this->sedati, 'BK-API-9');
        $token = $this->token($this->superAdmin(), null);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/check-in/lookup', ['code' => $booking->booking_code])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Pilih salah satu cabang di menu atas sebelum melakukan check-in.');
    }

    public function test_super_admin_can_scan_after_choosing_a_branch(): void
    {
        $booking = $this->booking($this->sedati, 'BK-API-10');
        $token = $this->token($this->superAdmin(), $this->sedati->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/check-in/lookup', ['code' => $booking->booking_code])
            ->assertOk()
            ->assertJsonPath('booking.id', $booking->id);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/check-in")
            ->assertOk();

        $this->assertNotNull($booking->fresh()->ticket->checked_in_at);
    }

    public function test_customer_token_cannot_scan(): void
    {
        $booking = $this->booking($this->gedangan, 'BK-API-11');
        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/check-in/lookup', ['code' => $booking->booking_code])
            ->assertStatus(403);

        $this->asAdmin($token)
            ->postJson("/api/v1/admin/bookings/{$booking->id}/check-in")
            ->assertStatus(403);

        $this->assertNull($booking->fresh()->ticket->checked_in_at);
    }

    public function test_guest_cannot_scan(): void
    {
        $booking = $this->booking($this->gedangan, 'BK-API-12');

        $this->app['auth']->forgetGuards();

        $this->postJson('/api/v1/admin/check-in/lookup', ['code' => $booking->booking_code])
            ->assertStatus(401);
    }
}
