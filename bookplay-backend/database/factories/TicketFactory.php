<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ticket> */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'status' => 'unpaid',
            'checked_in_at' => null,
            'checked_out_at' => null,
        ];
    }

    public function checkedIn(): static
    {
        return $this->state(['status' => 'checked_in', 'checked_in_at' => now()]);
    }
}
