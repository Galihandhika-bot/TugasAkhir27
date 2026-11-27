<?php

namespace Database\Factories;

use App\Models\OperatingHour;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OperatingHour> */
class OperatingHourFactory extends Factory
{
    protected $model = OperatingHour::class;

    public function definition(): array
    {
        return [
            'day_of_week' => fake()->unique()->numberBetween(0, 6),
            'open_time' => '00:00',
            'close_time' => '23:59',
            'is_open' => true,
        ];
    }
}
