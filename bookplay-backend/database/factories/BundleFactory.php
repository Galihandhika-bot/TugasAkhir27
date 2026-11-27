<?php

namespace Database\Factories;

use App\Models\Bundle;
use App\Models\RoomCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Bundle> */
class BundleFactory extends Factory
{
    protected $model = Bundle::class;

    public function definition(): array
    {
        return [
            'room_category_id' => RoomCategory::factory(),
            'room_type' => fn (array $attributes) => RoomCategory::query()->find($attributes['room_category_id'])?->name ?? 'Standard',
            'name' => fake()->unique()->words(2, true),
            'included_description' => fake()->sentence(),
            'price' => fake()->numberBetween(50000, 500000),
            'duration_hours' => fake()->numberBetween(1, 8),
            'is_active' => true,
        ];
    }

    public function inactive(): static { return $this->state(['is_active' => false]); }
}