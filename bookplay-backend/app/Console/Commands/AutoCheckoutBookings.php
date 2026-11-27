<?php

namespace App\Console\Commands;

use App\Events\TicketCheckedOut;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AutoCheckoutBookings extends Command
{
    protected $signature = 'bookings:auto-checkout';
    protected $description = 'Auto check-out expired bookings that have passed their play time';

    public function handle(): int
    {
        $running = Booking::query()
            ->with(['ticket'])
            ->whereHas('ticket', function ($query): void {
                $query->whereNotNull('checked_in_at')->whereNull('checked_out_at');
            })
            ->where('status', 'confirmed')
            ->get();

        $now = now();
        $checkedOutCount = 0;

        foreach ($running as $booking) {
            $ticket = $booking->ticket;
            if ($ticket === null) {
                continue;
            }

            $startAt = Carbon::createFromFormat('Y-m-d H:i',
                $booking->booking_date->toDateString().' '.substr((string) $booking->start_time, 0, 5));
            $expiresAt = $startAt->copy()->addHours((int) $booking->duration_hours);

            if ($now->greaterThanOrEqualTo($expiresAt)) {
                DB::transaction(function () use ($booking, $ticket): void {
                    $ticket->update(['checked_out_at' => $expiresAt]);
                    $booking->update(['status' => 'completed']);
                });

                $ticket->refresh();

                Log::info('Auto check-out completed', [
                    'booking_id' => $booking->id,
                    'booking_code' => $booking->booking_code,
                    'ticket_id' => $ticket->id,
                    'checked_out_at' => $ticket->checked_out_at?->toIso8601String(),
                ]);

                try {
                    broadcast(new TicketCheckedOut($ticket))->toOthers();
                } catch (\Throwable $e) {
                    Log::warning('Auto check-out broadcast skipped: '.$e->getMessage());
                }

                $checkedOutCount++;
            }
        }

        $this->info("Auto check-out completed. {$checkedOutCount} booking(s) checked out.");

        return Command::SUCCESS;
    }
}