<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\FnbItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BookingItem> */
class BookingItemFactory extends Factory
{
    protected $model = BookingItem::class;

    public function definition(): array
    {
        $unitPrice = 20000;

        return [
            'booking_id' => Booking::factory(),
            'fnb_item_id' => FnbItem::factory(),
            'item_name' => fake()->words(2, true),
            'unit_price' => $unitPrice,
            'quantity' => 1,
            'subtotal' => $unitPrice,
        ];
    }
}
