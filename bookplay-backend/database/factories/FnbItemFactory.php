<?php

namespace Database\Factories;

use App\Models\FnbCategory;
use App\Models\FnbItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FnbItem> */
class FnbItemFactory extends Factory
{
    protected $model = FnbItem::class;

    public function definition(): array
    {
        return [
            'fnb_category_id' => FnbCategory::factory(),
            'name' => fake()->unique()->words(2, true),
            'price' => fake()->numberBetween(5000, 100000),
            'quantity' => 20,
            'is_available' => true,
        ];
    }
}
