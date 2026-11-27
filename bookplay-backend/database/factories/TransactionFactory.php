<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Transaction> */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'payment_status' => 'pending',
            'payment_method' => 'cash_at_counter',
            'amount' => 100000,
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(['payment_status' => 'paid', 'paid_at' => now()]);
    }
}
