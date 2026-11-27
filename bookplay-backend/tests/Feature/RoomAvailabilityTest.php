<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoomAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-12-01';

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'status' => 'active']);
    }

    private function openVenue(bool $isOpen = true): OperatingHour
    {
        return OperatingHour::create([
            'day_of_week' => \Carbon\Carbon::parse(self::DATE)->dayOfWeek,
            'open_time' => $isOpen ? '10:00' : null,
            'close_time' => $isOpen ? '22:00' : null,
            'is_open' => $isOpen,
        ]);
    }

    public function test_only_available_and_unbooked_rooms_are_returned(): void
    {
        Sanctum::actingAs($this->user());
        $this->openVenue();

        $available = Room::factory()->create(['name' => 'Free Room', 'quantity' => 3]);
        $closed = Room::factory()->closed()->create(['name' => 'Closed Room']);
        $maintenance = Room::factory()->maintenance()->create(['name' => 'Fixing Room']);
        $soldOut = Room::factory()->create(['name' => 'Sold Out Room', 'quantity' => 0]);
        $booked = Room::factory()->create(['name' => 'Booked Room', 'quantity' => 1]);
        Booking::factory()->for($booked)->create([
            'booking_date' => self::DATE,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        $this->getJson('/api/v1/rooms/available?booking_date='.self::DATE.'&start_time=10:00&duration_hours=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $available->id)
            ->assertJsonPath('data.0.quantity', 3)
            ->assertJsonPath('data.0.remaining', 3)
            ->assertJsonPath('meta.start_time', '10:00')
            ->assertJsonPath('meta.end_time', '12:00')
            ->assertJsonMissing(['id' => $closed->id])
            ->assertJsonMissing(['id' => $maintenance->id])
            ->assertJsonMissing(['id' => $soldOut->id])
            ->assertJsonMissing(['id' => $booked->id]);
    }

    public function test_remaining_quantity_reflects_existing_bookings(): void
    {
        Sanctum::actingAs($this->user());
        $this->openVenue();

        $room = Room::factory()->create(['name' => 'Two Units', 'quantity' => 2]);
        Booking::factory()->for($room)->create([
            'booking_date' => self::DATE,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        $this->getJson('/api/v1/rooms/available?booking_date='.self::DATE.'&start_time=10:00&duration_hours=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $room->id)
            ->assertJsonPath('data.0.quantity', 2)
            ->assertJsonPath('data.0.remaining', 1);
    }

    public function test_room_with_cancelled_or_completed_booking_stays_available(): void
    {
        Sanctum::actingAs($this->user());
        $this->openVenue();

        $cancelled = Room::factory()->create();
        $completed = Room::factory()->create();
        Booking::factory()->for($cancelled)->cancelled()->create([
            'booking_date' => self::DATE,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);
        Booking::factory()->for($completed)->completed()->create([
            'booking_date' => self::DATE,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        $this->getJson('/api/v1/rooms/available?booking_date='.self::DATE.'&start_time=10:00&duration_hours=2')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_closed_day_is_rejected(): void
    {
        Sanctum::actingAs($this->user());
        $this->openVenue(false);

        $this->getJson('/api/v1/rooms/available?booking_date='.self::DATE.'&start_time=10:00&duration_hours=2')
            ->assertStatus(422)
            ->assertJsonValidationErrors('booking_date');
    }

    public function test_day_without_operating_hours_is_rejected(): void
    {
        Sanctum::actingAs($this->user());

        $this->getJson('/api/v1/rooms/available?booking_date='.self::DATE.'&start_time=10:00&duration_hours=2')
            ->assertStatus(422)
            ->assertJsonValidationErrors('booking_date');
    }

    public function test_start_time_outside_operating_hours_is_rejected(): void
    {
        Sanctum::actingAs($this->user());
        $this->openVenue();

        $this->getJson('/api/v1/rooms/available?booking_date='.self::DATE.'&start_time=08:00&duration_hours=2')
            ->assertStatus(422)
            ->assertJsonValidationErrors('start_time');
    }

    public function test_duration_crossing_midnight_is_rejected(): void
    {
        Sanctum::actingAs($this->user());
        $this->openVenue();

        $this->getJson('/api/v1/rooms/available?booking_date='.self::DATE.'&start_time=23:00&duration_hours=2')
            ->assertStatus(422)
            ->assertJsonValidationErrors('start_time');
    }

    public function test_guests_cannot_query_availability(): void
    {
        $this->getJson('/api/v1/rooms/available?booking_date='.self::DATE.'&start_time=10:00&duration_hours=2')
            ->assertUnauthorized();
    }
}