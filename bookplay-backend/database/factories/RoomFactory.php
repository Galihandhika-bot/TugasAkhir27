<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\RoomCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Room> */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        return [
            'room_category_id' => RoomCategory::factory(),
            'type' => fn (array $attributes) => RoomCategory::query()->find($attributes['room_category_id'])?->name ?? 'Standard',
            'name' => fake()->unique()->words(2, true),
            'price_per_hour' => fake()->numberBetween(25000, 200000),
            'quantity' => 1,
            'status' => 'Available',
            'is_closed' => false,
        ];
    }

    public function closed(): static { return $this->state(['is_closed' => true, 'status' => 'Unavailable']); }
    public function maintenance(): static { return $this->state(['status' => 'Maintenance']); }
}