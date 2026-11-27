<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingRescheduleTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-12-01';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'status' => 'active']);
    }

    private function openVenue(): OperatingHour
    {
        return OperatingHour::create([
            'day_of_week' => Carbon::parse(self::DATE)->dayOfWeek,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_open' => true,
        ]);
    }

    private function bookingFor(User $user, Room $room, string $start = '10:00', string $end = '12:00'): Booking
    {
        return Booking::factory()->for($user)->for($room)->create([
            'booking_date' => self::DATE,
            'start_time' => $start,
            'end_time' => $end,
            'duration_hours' => 2,
        ]);
    }

    public function test_customer_can_reschedule_up_to_three_hours_before_start(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->openVenue();
        $room = Room::factory()->create(['quantity' => 1]);
        $booking = $this->bookingFor($user, $room);

        Carbon::setTestNow(Carbon::parse(self::DATE.' 06:00'));

        $this->postJson("/api/v1/bookings/{$booking->id}/reschedule", [
            'booking_date' => self::DATE,
            'start_time' => '14:00',
        ], ['Idempotency-Key' => 'reschedule-success'])
            ->assertOk()
            ->assertJsonPath('data.id', $booking->id);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'booking_date' => self::DATE,
            'start_time' => '14:00',
            'end_time' => '16:00',
            'duration_hours' => 2,
        ]);
        $this->assertDatabaseHas('booking_reschedules', [
            'booking_id' => $booking->id,
            'old_start_time' => '10:00',
            'new_start_time' => '14:00',
        ]);
    }

    public function test_reschedule_is_rejected_less_than_three_hours_before_start(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->openVenue();
        $room = Room::factory()->create(['quantity' => 1]);
        $booking = $this->bookingFor($user, $room);

        Carbon::setTestNow(Carbon::parse(self::DATE.' 08:00'));

        $this->postJson("/api/v1/bookings/{$booking->id}/reschedule", [
            'booking_date' => self::DATE,
            'start_time' => '14:00',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('start_time');
    }

    public function test_reschedule_to_overlapping_slot_is_rejected(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->openVenue();
        $room = Room::factory()->create(['quantity' => 1]);
        $booking = $this->bookingFor($user, $room, '10:00', '12:00');
        $this->bookingFor($this->user(), $room, '14:00', '16:00');

        Carbon::setTestNow(Carbon::parse(self::DATE.' 06:00'));

        $this->postJson("/api/v1/bookings/{$booking->id}/reschedule", [
            'booking_date' => self::DATE,
            'start_time' => '14:00',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('room_id');
    }

    public function test_other_user_cannot_reschedule_booking(): void
    {
        $this->openVenue();
        $room = Room::factory()->create(['quantity' => 1]);
        $booking = $this->bookingFor($this->user(), $room);

        Carbon::setTestNow(Carbon::parse(self::DATE.' 06:00'));

        Sanctum::actingAs($this->user());

        $this->postJson("/api/v1/bookings/{$booking->id}/reschedule", [
            'booking_date' => self::DATE,
            'start_time' => '14:00',
        ])->assertNotFound();
    }

    public function test_completed_or_cancelled_booking_cannot_be_rescheduled(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->openVenue();
        $room = Room::factory()->create(['quantity' => 1]);
        $completed = $this->bookingFor($user, $room);
        $completed->update(['status' => 'completed']);
        $cancelled = $this->bookingFor($user, $room);
        $cancelled->update(['status' => 'cancelled']);

        Carbon::setTestNow(Carbon::parse(self::DATE.' 06:00'));

        foreach ([$completed, $cancelled] as $booking) {
            $this->postJson("/api/v1/bookings/{$booking->id}/reschedule", [
                'booking_date' => self::DATE,
                'start_time' => '14:00',
            ])
                ->assertStatus(422)
                ->assertJsonValidationErrors('booking');
        }
    }

    public function test_refunded_booking_cannot_be_rescheduled(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->openVenue();
        $room = Room::factory()->create(['quantity' => 1]);
        $booking = $this->bookingFor($user, $room);
        Transaction::factory()->for($booking)->create(['payment_status' => 'refunded']);

        Carbon::setTestNow(Carbon::parse(self::DATE.' 06:00'));

        $this->postJson("/api/v1/bookings/{$booking->id}/reschedule", [
            'booking_date' => self::DATE,
            'start_time' => '14:00',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('booking');
    }

    public function test_idempotency_key_prevents_duplicate_reschedule(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->openVenue();
        $room = Room::factory()->create(['quantity' => 1]);
        $booking = $this->bookingFor($user, $room);

        Carbon::setTestNow(Carbon::parse(self::DATE.' 06:00'));

        $payload = [
            'booking_date' => self::DATE,
            'start_time' => '14:00',
        ];
        $headers = ['Idempotency-Key' => 'reschedule-idempotent'];

        $first = $this->postJson("/api/v1/bookings/{$booking->id}/reschedule", $payload, $headers);
        $second = $this->postJson("/api/v1/bookings/{$booking->id}/reschedule", $payload, $headers);

        $first->assertOk();
        $second->assertOk();
        $this->assertSame($first->getContent(), $second->getContent());
        $this->assertDatabaseCount('booking_reschedules', 1);
    }
}