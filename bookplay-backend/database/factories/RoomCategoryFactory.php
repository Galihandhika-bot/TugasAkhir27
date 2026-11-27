<?php

namespace Database\Factories;

use App\Models\RoomCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RoomCategory> */
class RoomCategoryFactory extends Factory
{
    protected $model = RoomCategory::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->words(2, true), 'is_active' => true];
    }
}