<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AutoCheckoutBookings extends Command
{
    protected $signature = 'bookings:auto-checkout';
    protected $description = 'Auto check-out expired bookings that have passed their play time';

    public function handle(): int
    {
        $count = app(\App\Services\AutoCheckOut::class)->run(app(\App\Support\BranchContext::class));

        $this->info("Auto check-out completed. {$count} booking(s) checked out.");

        return Command::SUCCESS;
    }
}