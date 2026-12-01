<?php

namespace App\Services;

use App\Events\TicketCheckedOut;
use App\Models\Booking;
use App\Support\BranchContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menutup sesi yang jam mainnya sudah lewat tanpa admin menekan check-out.
 * Dipakai halaman Check-in, daftar Tiket, dan scheduler.
 */
class AutoCheckOut
{
    public function run(BranchContext $branch): int
    {
        $running = $branch->scope(Booking::query())
            ->with(['ticket'])
            ->whereHas('ticket', function ($query): void {
                $query->whereNotNull('checked_in_at')->whereNull('checked_out_at');
            })
            ->get();

        $now = now();
        $checkedOut = 0;

        foreach ($running as $booking) {
            $ticket = $booking->ticket;
            if ($ticket === null || $booking->booking_date === null) {
                continue;
            }

            $startTime = substr((string) $booking->start_time, 0, 5);
            if ($startTime === '') {
                continue;
            }

            $startAt = Carbon::createFromFormat('Y-m-d H:i', $booking->booking_date->toDateString().' '.$startTime);
            $expiresAt = $startAt->copy()->addHours((int) $booking->duration_hours);

            if ($now->greaterThanOrEqualTo($expiresAt)) {
                DB::transaction(function () use ($booking, $ticket, $expiresAt): void {
                    $ticket->update(['checked_out_at' => $expiresAt]);
                    $booking->update(['status' => 'completed']);
                });

                $ticket->refresh();
                try {
                    broadcast(new TicketCheckedOut($ticket))->toOthers();
                } catch (\Throwable $e) {
                    \Log::warning('Auto check-out broadcast skipped: '.$e->getMessage());
                }

                $checkedOut++;
            }
        }

        return $checkedOut;
    }
}
