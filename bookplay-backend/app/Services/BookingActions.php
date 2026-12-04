<?php

namespace App\Services;

use App\Events\BookingUpdated;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Aksi admin terhadap booking: ubah status, tandai pembayaran, batalkan,
 * kirim ulang struk.
 *
 * Dipakai web admin dan API mobile supaya efek sampingnya identik — termasuk
 * aturan "pembayaran paid membuat booking confirmed dan tiket paid" dan
 * broadcast realtime. Validasi transisi tetap di FormRequest masing-masing.
 */
class BookingActions
{
    /** Status yang boleh dibatalkan admin (completed/cancelled tidak bisa). */
    public function canCancel(Booking $booking): bool
    {
        return in_array($booking->status, ['pending', 'confirmed'], true);
    }

    public function updateStatus(Booking $booking, string $status): Booking
    {
        DB::transaction(function () use ($booking, $status): void {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $locked->update(['status' => $status]);
        });

        return $this->fresh($booking);
    }

    /**
     * @param array{payment_status: string, payment_method: string} $data
     */
    public function updatePayment(Booking $booking, array $data): Booking
    {
        DB::transaction(function () use ($booking, $data): void {
            $locked = Booking::query()->lockForUpdate()->with('transaction')->findOrFail($booking->id);
            $locked->transaction()->updateOrCreate(
                [],
                $data + [
                    'amount' => $locked->total_amount,
                    'paid_at' => $data['payment_status'] === 'paid' ? now() : null,
                ],
            );
            $locked->ticket()->updateOrCreate([], [
                'status' => $data['payment_status'] === 'paid' ? 'paid' : 'unpaid',
            ]);
        });

        $booking = $this->fresh($booking);

        if ($data['payment_status'] === 'paid') {
            try {
                app(InvoiceService::class)->sendReceipt($booking);
            } catch (\Throwable $e) {
                Log::error('Failed to send booking receipt after admin payment update.', [
                    'booking_id' => $booking->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $booking;
    }

    public function cancel(Booking $booking): Booking
    {
        DB::transaction(function () use ($booking): void {
            Booking::query()->lockForUpdate()->findOrFail($booking->id)->update(['status' => 'cancelled']);
        });

        return $this->fresh($booking);
    }

    public function resendReceipt(Booking $booking): void
    {
        app(InvoiceService::class)->sendReceipt($booking, force: true);
    }

    /** Muat ulang relasi standar lalu siarkan perubahan ke klien lain. */
    private function fresh(Booking $booking): Booking
    {
        $booking = $booking->fresh(['user', 'room', 'bundle', 'items', 'transaction', 'ticket']);

        try {
            broadcast(new BookingUpdated($booking))->toOthers();
        } catch (\Throwable $e) {
            Log::warning('Booking broadcast skipped: '.$e->getMessage());
        }

        return $booking;
    }
}
