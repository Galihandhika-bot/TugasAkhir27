<?php

namespace App\Services;

use App\Events\TransactionUpdated;
use App\Mail\BranchNotificationMail;
use App\Models\Transaction;
use App\Support\ActivityLogger;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Query & aksi transaksi yang dipakai web admin dan API mobile.
 *
 * Aturan yang dijaga di satu tempat: saat status menjadi `paid`, booking
 * menjadi `confirmed` dan tiket menjadi `paid`; email notifikasi cabang
 * dikirim hanya pada transisi pertama ke `paid`.
 */
class TransactionActions
{
    public function __construct(private readonly BranchContext $branch)
    {
    }

    /** Filter daftar transaksi cabang aktif (query string mengikuti web admin). */
    public function filteredQuery(Request $request): Builder
    {
        // Web memakai `search`, aplikasi mobile mengirim `q` — keduanya harus jalan.
        $search = trim((string) ($request->query('q') ?? $request->query('search') ?? ''));

        return $this->branch->scopeRelation(Transaction::query(), 'booking')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->whereHas('booking', function ($bq) use ($search): void {
                        $bq->where('booking_code', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($uq) use ($search): void {
                                $uq->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                    });
                });
            })
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->string('payment_method')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('paid_at', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('paid_at', '<=', $request->string('date_to')))
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('paid_at', '>=', $request->string('start_date')))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('paid_at', '<=', $request->string('end_date')));
    }

    /**
     * @param array{payment_status: string, payment_method: string} $data
     */
    public function reconcile(Transaction $transaction, array $data): Transaction
    {
        $previousStatus = $transaction->payment_status;

        DB::transaction(function () use ($transaction, $data, $previousStatus): void {
            $locked = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);
            $locked->update([
                'payment_status' => $data['payment_status'],
                'payment_method' => $data['payment_method'],
                // Jangan hapus waktu bayar saat admin menyimpan ulang status yang sama.
                'paid_at' => $data['payment_status'] !== 'paid'
                    ? null
                    : ($previousStatus !== 'paid' ? now() : $locked->paid_at),
            ]);

            if ($data['payment_status'] === 'paid') {
                $booking = $locked->booking()->first();
                $booking?->update(['status' => 'confirmed']);
                $booking?->ticket()->updateOrCreate([], ['status' => 'paid']);
            }

            Log::info('Transaction payment status reconciled by admin', [
                'transaction_id' => $locked->id,
                'booking_code' => $locked->booking?->booking_code,
                'previous_status' => $previousStatus,
                'new_status' => $data['payment_status'],
                'admin_id' => auth()->id(),
            ]);
        });

        ActivityLogger::log('payment.update', "Status pembayaran {$transaction->booking?->booking_code} diubah menjadi {$data['payment_status']}.", $transaction, [
            'previous' => $previousStatus,
            'new' => $data['payment_status'],
        ]);

        $transaction = $transaction->fresh(['booking.user', 'booking.room', 'booking.branch', 'booking.ticket']);

        if ($data['payment_status'] === 'paid' && $previousStatus !== 'paid') {
            $this->notifyBranchEmail($transaction);
        }

        try {
            broadcast(new TransactionUpdated($transaction))->toOthers();
        } catch (\Throwable $e) {
            Log::warning('Transaction broadcast skipped: '.$e->getMessage());
        }

        return $transaction;
    }

    /**
     * Pemberitahuan booking lunas ke email notifikasi cabang (bila diisi).
     */
    private function notifyBranchEmail(Transaction $transaction): void
    {
        $booking = $transaction->booking;
        $to = trim((string) $booking?->branch?->email);

        if ($to === '') {
            return;
        }

        try {
            Mail::to($to)->send(new BranchNotificationMail(
                "PlayBook — Booking lunas {$booking->booking_code}",
                "Booking baru sudah lunas di {$booking->branch->name}.\n\n".
                "Kode booking : {$booking->booking_code}\n".
                "Pelanggan    : ".($booking->user?->name ?? '-')."\n".
                "Ruangan      : ".($booking->room?->name ?? '-')."\n".
                'Jadwal       : '.$booking->booking_date?->format('d M Y').' '.substr((string) $booking->start_time, 0, 5).' - '.substr((string) $booking->end_time, 0, 5)."\n".
                'Metode bayar : '.$transaction->payment_method."\n".
                'Total        : Rp'.number_format((int) $booking->total_amount, 0, ',', '.')."\n\n".
                'Buka admin PlayBook untuk detail dan check-in.',
                $to
            ));
        } catch (\Throwable $e) {
            Log::warning('Branch notification email skipped: '.$e->getMessage());
        }
    }
}
