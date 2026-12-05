<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Closure;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * B3: booking walk-in oleh admin (web + API).
 */
class AdminWalkInBookingTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'code' => 'PSB-WI',
            'name' => 'PlayBook Walk-in',
            'city' => 'Sidoarjo',
            'is_active' => true,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'branch_id' => $this->branch->id,
        ]);
    }

    private function openDay(string $date): void
    {
        OperatingHour::query()->create([
            'branch_id' => $this->branch->id,
            'day_of_week' => Carbon::parse($date)->dayOfWeek,
            'open_time' => '08:00',
            'close_time' => '23:00',
            'is_open' => true,
        ]);
    }

    private function room(int $quantity = 1): Room
    {
        return Room::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'Available',
            'is_closed' => false,
            'quantity' => $quantity,
            'price_per_hour' => 50000,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Tamu Walk In',
            'customer_phone' => '0812-1111-2222',
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'duration_hours' => 2,
            'payment_status' => 'paid',
            'payment_method' => 'cash_at_counter',
        ], $overrides);
    }

    public function test_admin_can_create_a_paid_walk_in_booking_with_new_customer(): void
    {
        $admin = $this->admin();
        $room = $this->room();
        $date = now()->addDay()->toDateString();
        $this->openDay($date);
        $item = FnbItem::factory()->create([
            'branch_id' => $this->branch->id,
            'price' => 10000,
            'quantity' => 5,
            'is_available' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.bookings.walk-in.create'))
            ->assertOk()
            ->assertSee('Booking walk-in');

        $this->actingAs($admin)
            ->post(route('admin.bookings.walk-in.store'), $this->payload([
                'room_id' => $room->id,
                'booking_date' => $date,
                'items' => [['fnb_item_id' => $item->id, 'quantity' => 2]],
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame($this->branch->id, $booking->branch_id);
        $this->assertSame(100000 + 20000, (int) $booking->total_amount);
        $this->assertSame(1, $booking->items()->count());
        $this->assertDatabaseHas('fnb_items', ['id' => $item->id, 'quantity' => 3]);
        $this->assertDatabaseHas('transactions', ['booking_id' => $booking->id, 'payment_status' => 'paid', 'amount' => 120000]);
        $this->assertDatabaseHas('tickets', ['booking_id' => $booking->id, 'status' => 'paid']);
        $this->assertDatabaseHas('users', ['name' => 'Tamu Walk In', 'phone' => '0812-1111-2222']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'booking.walkin']);
    }

    public function test_pending_walk_in_has_unpaid_ticket_and_no_check_in(): void
    {
        $admin = $this->admin();
        $room = $this->room();
        $date = now()->addDay()->toDateString();
        $this->openDay($date);

        $this->actingAs($admin)
            ->post(route('admin.bookings.walk-in.store'), $this->payload([
                'room_id' => $room->id,
                'booking_date' => $date,
                'payment_status' => 'pending',
                'check_in_now' => true,
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame('pending', $booking->status);
        $this->assertDatabaseHas('transactions', ['booking_id' => $booking->id, 'payment_status' => 'pending']);
        $this->assertDatabaseHas('tickets', ['booking_id' => $booking->id, 'status' => 'unpaid', 'checked_in_at' => null]);
    }

    public function test_paid_walk_in_can_check_in_immediately(): void
    {
        $admin = $this->admin();
        $room = $this->room();
        $date = now()->addDay()->toDateString();
        $this->openDay($date);

        $this->actingAs($admin)
            ->post(route('admin.bookings.walk-in.store'), $this->payload([
                'room_id' => $room->id,
                'booking_date' => $date,
                'check_in_now' => true,
            ]))
            ->assertRedirect();

        $ticket = Ticket::query()->firstOrFail();
        $this->assertNotNull($ticket->checked_in_at);
    }

    public function test_existing_customer_is_reused_by_email(): void
    {
        $admin = $this->admin();
        $room = $this->room();
        $date = now()->addDay()->toDateString();
        $this->openDay($date);
        $customer = User::factory()->create(['email' => 'langganan@example.test', 'phone' => null]);

        $this->actingAs($admin)
            ->post(route('admin.bookings.walk-in.store'), $this->payload([
                'room_id' => $room->id,
                'booking_date' => $date,
                'customer_email' => 'langganan@example.test',
                'customer_phone' => '0813-3333-4444',
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, User::query()->where('email', 'langganan@example.test')->count());
        $this->assertSame(0, User::query()->where('email', 'like', 'walkin+%')->count());
        $this->assertDatabaseHas('bookings', ['user_id' => $customer->id]);
        $this->assertDatabaseHas('users', ['id' => $customer->id, 'phone' => '0813-3333-4444']);
    }

    public function test_full_slot_and_holiday_are_rejected(): void
    {
        $admin = $this->admin();
        $room = $this->room(quantity: 1);
        $date = now()->addDay()->toDateString();
        $this->openDay($date);

        Booking::factory()->for($room)->confirmed()->create([
            'branch_id' => $this->branch->id,
            'booking_date' => $date,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.bookings.walk-in.store'), $this->payload([
                'room_id' => $room->id,
                'booking_date' => $date,
            ]))
            ->assertSessionHasErrors('room_id');

        Closure::query()->create(['branch_id' => $this->branch->id, 'date' => $date, 'reason' => 'Libur']);

        $this->actingAs($admin)
            ->post(route('admin.bookings.walk-in.store'), $this->payload([
                'room_id' => $this->room()->id,
                'booking_date' => $date,
            ]))
            ->assertSessionHasErrors('booking_date');

        $this->assertSame(1, Booking::query()->count());
    }

    public function test_api_creates_walk_in_booking_for_admin_token(): void
    {
        $admin = $this->admin();
        $room = $this->room();
        $date = now()->addDay()->toDateString();
        $this->openDay($date);

        $token = $admin->createToken('admin-mobile', ['admin'], now()->addDays(30));
        DB::table('personal_access_tokens')
            ->where('id', $token->accessToken->id)
            ->update(['branch_id' => $this->branch->id]);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->postJson('/api/v1/admin/bookings', $this->payload(['room_id' => $room->id, 'booking_date' => $date]))
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.booking_code', fn ($code) => is_string($code) && str_starts_with($code, 'BK-'));

        $this->assertDatabaseCount('bookings', 1);
    }
}
