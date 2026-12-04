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
 * Tiket admin dari aplikasi mobile.
 *
 * Kontrak: docs/api-admin.md bagian 5. Check-out memakai TicketController web
 * yang sama (satu sumber aturan, termasuk auto check-out).
 */
class AdminTicketApiTest extends TestCase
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

    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin.ticket@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->gedangan->id,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ], $attributes));
    }

    private function ticket(
        Branch $branch,
        string $code,
        string $ticketStatus = 'paid',
        ?string $checkedInAt = null,
        ?string $checkedOutAt = null,
    ): Ticket {
        $customer = User::factory()->create([
            'name' => 'Pelanggan Tiket',
            'email' => 'tiket.'.strtolower($code).'@example.test',
            'role' => 'user',
            'status' => 'active',
            'branch_id' => $branch->id,
        ]);
        $room = Room::factory()->create([
            'quantity' => 2, 'status' => 'Available', 'branch_id' => $branch->id,
        ]);

        $start = now();
        $booking = Booking::factory()->for($customer)->for($room)->create([
            'branch_id' => $branch->id,
            'booking_code' => $code,
            'status' => 'confirmed',
            'booking_date' => $start->toDateString(),
            'start_time' => $start->format('H:i'),
            'end_time' => $start->copy()->addHours(2)->format('H:i'),
            'duration_hours' => 2,
            'total_amount' => 90_000,
        ]);
        Transaction::factory()->for($booking)->paid()->create(['amount' => 90_000]);

        $ticket = Ticket::factory()->for($booking)->create([
            'status' => $ticketStatus,
            'checked_in_at' => $checkedInAt,
            'checked_out_at' => $checkedOutAt,
            'ticket_code' => 'BOOKPLAY:'.$code,
        ]);

        return $ticket->fresh(['booking.user', 'booking.room', 'booking.branch', 'booking.transaction']);
    }

    private function asAdmin(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_list_is_scoped_to_own_branch(): void
    {
        $this->ticket($this->gedangan, 'BK-TKT-A');
        $this->ticket($this->sedati, 'BK-TKT-B');

        $token = $this->token($this->admin(), $this->gedangan->id);

        $codes = collect($this->asAdmin($token)->getJson('/api/v1/admin/tickets')->assertOk()->json('data.data'))
            ->pluck('booking.booking_code');

        $this->assertTrue($codes->contains('BK-TKT-A'));
        $this->assertFalse($codes->contains('BK-TKT-B'));
    }

    public function test_list_can_be_filtered_by_stage(): void
    {
        $this->ticket($this->gedangan, 'BK-TKT-C');
        $this->ticket($this->gedangan, 'BK-TKT-D', 'paid', now()->subHour()->toDateTimeString());

        $token = $this->token($this->admin(), $this->gedangan->id);

        $ready = collect($this->asAdmin($token)->getJson('/api/v1/admin/tickets?stage=ready')->assertOk()->json('data.data'))
            ->pluck('booking.booking_code');
        $playing = collect($this->asAdmin($token)->getJson('/api/v1/admin/tickets?stage=playing')->assertOk()->json('data.data'))
            ->pluck('booking.booking_code');

        $this->assertTrue($ready->contains('BK-TKT-C'));
        $this->assertFalse($ready->contains('BK-TKT-D'));
        $this->assertTrue($playing->contains('BK-TKT-D'));
    }

    public function test_detail_payload_is_complete(): void
    {
        $ticket = $this->ticket($this->gedangan, 'BK-TKT-E', 'paid', now()->subMinutes(5)->toDateTimeString());
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->getJson('/api/v1/admin/tickets/'.$ticket->id)
            ->assertOk()
            ->assertJsonPath('data.ticket_code', 'BOOKPLAY:BK-TKT-E')
            ->assertJsonPath('data.can_check_out', true)
            ->assertJsonPath('data.booking.customer', 'Pelanggan Tiket')
            ->assertJsonPath('data.booking.branch.id', $this->gedangan->id)
            ->assertJsonStructure(['data' => [
                'id', 'ticket_code', 'status', 'checked_in_at', 'checked_out_at', 'can_check_out',
                'booking' => [
                    'id', 'booking_code', 'customer', 'customer_email', 'room', 'branch',
                    'booking_date', 'start_time', 'end_time', 'duration_hours', 'status',
                    'total_amount', 'payment_status', 'payment_method',
                ],
            ]]);
    }

    public function test_check_out_with_accept_json_header_returns_json_not_redirect(): void
    {
        // App Android mengirim POST kosong dengan `Accept: application/json`
        // (bukan `postJson`), jadi server wajib membalas JSON, bukan 302 ke web.
        $ticket = $this->ticket($this->gedangan, 'BK-TKT-H', 'paid', now()->subHour()->toDateTimeString());
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->post(
                '/api/v1/admin/tickets/'.$ticket->id.'/check-out',
                [],
                ['Accept' => 'application/json']
            )
            ->assertOk()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Check-out berhasil.');

        $this->assertNotNull($ticket->fresh()->checked_out_at);
    }

    public function test_check_out_marks_ticket_and_blocks_second_check_out(): void
    {
        $ticket = $this->ticket($this->gedangan, 'BK-TKT-F', 'paid', now()->subHour()->toDateTimeString());
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/tickets/'.$ticket->id.'/check-out')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Check-out berhasil.');

        $this->assertNotNull($ticket->fresh()->checked_out_at);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/tickets/'.$ticket->id.'/check-out')
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Tiket sudah check-out.');
    }

    public function test_check_out_without_check_in_is_rejected(): void
    {
        $ticket = $this->ticket($this->gedangan, 'BK-TKT-G');
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)
            ->postJson('/api/v1/admin/tickets/'.$ticket->id.'/check-out')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tiket belum check-in.');
    }

    public function test_admin_cannot_open_ticket_from_other_branch(): void
    {
        $ticket = $this->ticket($this->sedati, 'BK-TKT-H', 'paid', now()->subMinutes(5)->toDateTimeString());
        $token = $this->token($this->admin(), $this->gedangan->id);

        $this->asAdmin($token)->getJson('/api/v1/admin/tickets/'.$ticket->id)->assertStatus(403);
        $this->asAdmin($token)
            ->postJson('/api/v1/admin/tickets/'.$ticket->id.'/check-out')
            ->assertStatus(403);

        $this->assertNull($ticket->fresh()->checked_out_at);
    }

    public function test_super_admin_in_all_branches_sees_tickets_from_every_branch(): void
    {
        $this->ticket($this->gedangan, 'BK-TKT-I');
        $this->ticket($this->sedati, 'BK-TKT-J');

        $token = $this->token($this->admin([
            'email' => 'super.ticket@example.test',
            'role' => 'super_admin',
            'branch_id' => null,
        ]), null);

        $codes = collect($this->asAdmin($token)->getJson('/api/v1/admin/tickets')->assertOk()->json('data.data'))
            ->pluck('booking.booking_code');

        $this->assertTrue($codes->contains('BK-TKT-I'));
        $this->assertTrue($codes->contains('BK-TKT-J'));
    }

    public function test_customer_cannot_open_ticket_endpoints(): void
    {
        $ticket = $this->ticket($this->gedangan, 'BK-TKT-K');

        $customer = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $token = $this->token($customer, null);

        // Header Bearer menempel sampai akhir test, jadi kasus tamu diuji terpisah.
        $this->asAdmin($token)->getJson('/api/v1/admin/tickets')->assertStatus(403);
        $this->asAdmin($token)->getJson('/api/v1/admin/tickets/'.$ticket->id)->assertStatus(403);
    }

    public function test_guest_cannot_open_ticket_endpoints(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/admin/tickets')->assertStatus(401);
    }
}
