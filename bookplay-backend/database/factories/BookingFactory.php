<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $roomPrice = 50000;

        return [
            'booking_code' => 'BK-'.fake()->unique()->bothify('##########'),
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'bundle_id' => null,
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'duration_hours' => 2,
            'room_price_per_hour' => $roomPrice,
            'fnb_subtotal' => 0,
            'bundle_price' => 0,
            'total_amount' => $roomPrice * 2,
            'status' => 'pending',
        ];
    }

    public function confirmed(): static { return $this->state(['status' => 'confirmed']); }
    public function completed(): static { return $this->state(['status' => 'completed']); }
    public function cancelled(): static { return $this->state(['status' => 'cancelled']); }
}
