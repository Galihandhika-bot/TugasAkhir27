<?php

namespace App\Services;

use App\Mail\BookingReceiptMail;
use App\Models\Booking;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class InvoiceService
{
    public function sendReceipt(Booking $booking, bool $force = false): void
    {
        $booking->loadMissing(['user', 'room', 'bundle', 'items', 'transaction', 'branch']);
        $transaction = $booking->transaction;

        if ($transaction === null || $transaction->payment_status !== 'paid') {
            return;
        }

        if (!$force && $transaction->receipt_sent_at !== null) {
            return;
        }

        $email = $booking->user?->email;
        if ($email === null || $email === '') {
            Log::error('Invoice receipt not sent: customer email is empty.', [
                'booking_id' => $booking->id,
                'booking_code' => $booking->booking_code,
            ]);

            return;
        }

        DB::transaction(function () use ($booking, $transaction, $force, $email): void {
            $locked = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);

            if (!$force && $locked->receipt_sent_at !== null) {
                return;
            }

            Mail::to($email)->queue(new BookingReceiptMail($booking));

            $locked->update(['receipt_sent_at' => now()]);
        });
    }
}