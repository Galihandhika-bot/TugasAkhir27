<?php

namespace Database\Factories;

use App\Models\FnbCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FnbCategory> */
class FnbCategoryFactory extends Factory
{
    protected $model = FnbCategory::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->words(2, true), 'is_active' => true];
    }
}
