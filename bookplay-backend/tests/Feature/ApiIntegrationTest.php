<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Tests\TestCase;

class ApiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_verify_login_and_protected_catalog_work(): void
    {
        Mail::fake();

        $this->getJson('/api/v1/rooms')->assertUnauthorized();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Mobile User',
            'email' => 'mobile@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()->assertJsonPath('data.email', 'mobile@example.test');

        $code = '';
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return $mail->hasTo('mobile@example.test');
        });

        $verified = $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'mobile@example.test',
            'code' => $code,
        ]);

        $verified->assertOk()->assertJsonPath('data.user.email', 'mobile@example.test');
        $token = $verified->json('data.token');

        $this->withToken($token)->getJson('/api/v1/rooms')->assertOk();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@example.test',
            'password' => Hash::make('password123'),
            'status' => 'inactive',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@example.test',
            'password' => 'password123',
        ])->assertUnprocessable();
    }

    public function test_booking_validates_time_hours_and_duplicate_booking(): void
    {
        $user = User::factory()->create();
        $room = Room::create([
            'name' => 'Test Room',
            'type' => 'Standard',
            'price_per_hour' => 50000,
            'status' => 'Available',
            'is_closed' => false,
        ]);
        OperatingHour::create([
            'day_of_week' => now()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
        OperatingHour::create([
            'day_of_week' => now()->addDay()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
        $payload = [
            'room_id' => $room->id,
            'booking_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
            'payment_method' => 'cash',
            'items' => [],
        ];

        $first = $this->actingAs($user, 'sanctum')->postJson('/api/v1/bookings', $payload);
        $first->assertCreated();
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/bookings', $payload)->assertUnprocessable();

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/bookings', [
            ...$payload,
            'start_time' => '21:00',
            'end_time' => '01:00',
            'duration_hours' => 4,
        ])->assertUnprocessable()->assertJsonValidationErrors('end_time');
    }

    public function test_transactions_and_tickets_are_exposed_only_for_the_authenticated_users_bookings(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $room = Room::create([
            'name' => 'Ticket Room',
            'type' => 'Standard',
            'price_per_hour' => 50000,
            'status' => 'Available',
            'is_closed' => false,
        ]);
        OperatingHour::create([
            'day_of_week' => now()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
        OperatingHour::create([
            'day_of_week' => now()->addDay()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);

        $booking = $this->actingAs($owner, 'sanctum')->postJson('/api/v1/bookings', [
            'room_id' => $room->id,
            'booking_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_hours' => 1,
            'payment_method' => 'cash',
            'items' => [],
        ])->assertCreated()->json('data');

        $this->actingAs($owner, 'sanctum')->getJson('/api/v1/transactions')
            ->assertOk()->assertJsonPath('data.data.0.amount', 50000);
        $this->actingAs($owner, 'sanctum')->getJson('/api/v1/tickets')
            ->assertOk()->assertJsonPath('data.data.0.status', 'unpaid');
        $this->actingAs($owner, 'sanctum')->getJson('/api/v1/bookings/'.$booking['id'].'/transaction')
            ->assertOk()->assertJsonPath('data.payment_status', 'pending');
        $this->actingAs($owner, 'sanctum')->getJson('/api/v1/bookings/'.$booking['id'].'/ticket')
            ->assertOk()->assertJsonPath('data.booking.id', $booking['id']);

        $this->actingAs($other, 'sanctum')->getJson('/api/v1/tickets/'.$booking['ticket']['id'])->assertNotFound();
        $this->actingAs($other, 'sanctum')->getJson('/api/v1/bookings/'.$booking['id'].'/transaction')->assertNotFound();
        $this->actingAs($other, 'sanctum')->getJson('/api/v1/bookings/'.$booking['id'].'/ticket')->assertNotFound();
    }

    public function test_user_can_cancel_own_booking_but_not_another_users_booking(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $room = Room::create([
            'name' => 'Cancel Room',
            'type' => 'Standard',
            'price_per_hour' => 50000,
            'status' => 'Available',
            'is_closed' => false,
        ]);
        OperatingHour::create([
            'day_of_week' => now()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
        OperatingHour::create([
            'day_of_week' => now()->addDay()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
        $booking = $this->actingAs($owner, 'sanctum')->postJson('/api/v1/bookings', [
            'room_id' => $room->id,
            'booking_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_hours' => 1,
            'payment_method' => 'cash',
            'items' => [],
        ])->json('data');

        $this->actingAs($other, 'sanctum')
            ->postJson('/api/v1/bookings/'.$booking['id'].'/cancel')
            ->assertNotFound();
        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/bookings/'.$booking['id'].'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_idempotency_key_replays_booking_without_duplicating(): void
    {
        $user = User::factory()->create();
        $room = Room::create([
            'name' => 'Idempotent Room',
            'type' => 'Standard',
            'price_per_hour' => 50000,
            'status' => 'Available',
            'is_closed' => false,
        ]);
        OperatingHour::create([
            'day_of_week' => now()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
        OperatingHour::create([
            'day_of_week' => now()->addDay()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
        $payload = [
            'room_id' => $room->id,
            'booking_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
            'payment_method' => 'cash',
            'items' => [],
        ];

        $first = $this->actingAs($user, 'sanctum')
            ->withHeaders(['Idempotency-Key' => 'android-op-123'])
            ->postJson('/api/v1/bookings', $payload)
            ->assertCreated();

        $second = $this->actingAs($user, 'sanctum')
            ->withHeaders(['Idempotency-Key' => 'android-op-123'])
            ->postJson('/api/v1/bookings', $payload)
            ->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('idempotency_keys', 1);
    }

    public function test_idempotency_key_replays_cancellation_without_conflict(): void
    {
        $owner = User::factory()->create();
        $room = Room::create([
            'name' => 'Idempotent Cancel Room',
            'type' => 'Standard',
            'price_per_hour' => 50000,
            'status' => 'Available',
            'is_closed' => false,
        ]);
        OperatingHour::create([
            'day_of_week' => now()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
        OperatingHour::create([
            'day_of_week' => now()->addDay()->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
        $booking = $this->actingAs($owner, 'sanctum')->postJson('/api/v1/bookings', [
            'room_id' => $room->id,
            'booking_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_hours' => 1,
            'payment_method' => 'cash',
            'items' => [],
        ])->json('data');

        $headers = ['Idempotency-Key' => 'android-cancel-123'];
        $this->actingAs($owner, 'sanctum')->withHeaders($headers)
            ->postJson('/api/v1/bookings/'.$booking['id'].'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->actingAs($owner, 'sanctum')->withHeaders($headers)
            ->postJson('/api/v1/bookings/'.$booking['id'].'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseCount('idempotency_keys', 1);
    }
}
