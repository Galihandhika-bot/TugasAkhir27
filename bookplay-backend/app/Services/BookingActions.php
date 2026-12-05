<?php

namespace App\Services;

use App\Events\BookingUpdated;
use App\Models\Booking;
use App\Models\BookingReschedule;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Support\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Aksi admin terhadap booking: ubah status, tandai pembayaran, batalkan,
 * kirim ulang struk, ubah jadwal (reschedule), dan ubah F&B.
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

    /**
     * Ubah jadwal oleh admin (telepon/CS). Berbeda dengan aturan pelanggan:
     * tidak ada batas 3 jam, tetapi tetap harus sebelum check-in, di dalam jam
     * operasional cabang, tidak melewati tengah malam, dan unit room tersedia.
     *
     * Durasi tidak diubah supaya harga paket/room tidak perlu dihitung ulang.
     *
     * @param array{booking_date: string, start_time: string} $data
     */
    public function reschedule(Booking $booking, array $data, int $adminId): Booking
    {
        DB::transaction(function () use ($booking, $data, $adminId): void {
            $locked = Booking::query()->lockForUpdate()->with('ticket')->findOrFail($booking->id);

            if (! in_array($locked->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'booking_date' => 'Booking dengan status ini tidak bisa dijadwalkan ulang.',
                ]);
            }
            if ($locked->ticket?->checked_in_at !== null) {
                throw ValidationException::withMessages([
                    'booking_date' => 'Tiket sudah check-in; jadwal tidak bisa diubah lagi.',
                ]);
            }

            $startAt = Carbon::createFromFormat('Y-m-d H:i', $data['booking_date'].' '.$data['start_time']);
            if ($startAt->lessThanOrEqualTo(Carbon::now())) {
                throw ValidationException::withMessages(['booking_date' => 'Jadwal baru tidak boleh di masa lalu.']);
            }

            $endAt = $startAt->copy()->addHours((int) $locked->duration_hours);
            if ($endAt->toDateString() !== $startAt->toDateString()) {
                throw ValidationException::withMessages(['start_time' => 'Booking tidak boleh melewati tengah malam.']);
            }
            $endTime = $endAt->format('H:i');

            $operatingHour = OperatingHour::query()
                ->where(fn ($query) => $query->where('branch_id', $locked->branch_id)->orWhereNull('branch_id'))
                ->where('day_of_week', $startAt->dayOfWeek)
                ->first();

            if ($operatingHour === null || ! $operatingHour->is_open) {
                throw ValidationException::withMessages(['booking_date' => 'Tempat tutup pada tanggal yang dipilih.']);
            }

            $openTime = substr((string) $operatingHour->open_time, 0, 5);
            $closeTime = substr((string) $operatingHour->close_time, 0, 5);
            if ($data['start_time'] < $openTime || $endTime > $closeTime) {
                throw ValidationException::withMessages(['booking_date' => 'Jam yang dipilih di luar jam operasional.']);
            }

            $room = Room::query()->lockForUpdate()->findOrFail($locked->room_id);
            if ($room->is_closed || $room->status !== 'Available') {
                throw ValidationException::withMessages(['room_id' => 'Ruangan sedang tidak tersedia.']);
            }

            // B4: tanggal yang ditutup (libur/perbaikan) tidak bisa dipakai.
            $closureReason = app(ClosureService::class)
                ->blockReason((int) $locked->branch_id, (int) $room->id, $data['booking_date']);
            if ($closureReason !== null) {
                throw ValidationException::withMessages(['booking_date' => $closureReason]);
            }

            $overlap = Booking::query()
                ->where('room_id', $room->id)
                ->where('booking_date', $data['booking_date'])
                ->where('id', '!=', $locked->id)
                ->whereNotIn('status', ['cancelled', 'completed'])
                ->where('start_time', '<', $endTime)
                ->where('end_time', '>', $data['start_time'])
                ->count();

            if ($overlap >= $room->quantity) {
                throw ValidationException::withMessages(['start_time' => 'Semua unit ruangan sudah dibooking pada jam tersebut.']);
            }

            BookingReschedule::query()->create([
                'booking_id' => $locked->id,
                'old_booking_date' => $locked->booking_date->toDateString(),
                'old_start_time' => substr((string) $locked->start_time, 0, 5),
                'old_end_time' => substr((string) $locked->end_time, 0, 5),
                'new_booking_date' => $data['booking_date'],
                'new_start_time' => $data['start_time'],
                'new_end_time' => $endTime,
                'created_by' => $adminId,
            ]);

            $locked->update([
                'booking_date' => $data['booking_date'],
                'start_time' => $data['start_time'],
                'end_time' => $endTime,
            ]);

            ActivityLogger::log(
                'booking.reschedule',
                "Jadwal {$locked->booking_code} dipindah ke {$data['booking_date']} {$data['start_time']}–{$endTime}.",
                $locked
            );
        });

        return $this->fresh($booking);
    }

    /**
     * Ubah daftar F&B pada booking yang sudah ada (tambah/kurangi/hapus).
     *
     * Aturan:
     * - stok dikembalikan untuk item yang dikurangi, dicek untuk yang ditambah;
     * - total booking dihitung ulang (room/paket + F&B);
     * - bila pembayaran sudah `paid` dan total **naik**, transaksi kembali
     *   `pending` dan tiket `unpaid` karena selisihnya harus ditagih dulu
     *   (fitur refund belum ada, jadi penurunan total tidak mengubah status);
     * - item yang sudah check-in tidak bisa diubah.
     *
     * @param array<int, array{fnb_item_id: int, quantity: int}> $items
     */
    public function updateItems(Booking $booking, array $items, int $adminId): Booking
    {
        DB::transaction(function () use ($booking, $items, $adminId): void {
            $locked = Booking::query()->lockForUpdate()->with(['items', 'ticket', 'transaction'])->findOrFail($booking->id);

            if (! in_array($locked->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages(['items' => 'Booking dengan status ini tidak bisa diubah.']);
            }
            if ($locked->ticket?->checked_in_at !== null) {
                throw ValidationException::withMessages(['items' => 'Tiket sudah check-in; pesanan F&B tidak bisa diubah.']);
            }

            $requested = [];
            foreach ($items as $row) {
                $requested[(int) $row['fnb_item_id']] = (int) $row['quantity'];
            }

            $existing = $locked->items->keyBy('fnb_item_id');
            $oldTotal = (int) $locked->total_amount;

            $fnbSubtotal = 0;
            foreach ($requested as $itemId => $quantity) {
                $bookingItem = $existing->get($itemId);
                $fnbItem = FnbItem::query()->lockForUpdate()->find($itemId);

                if ($fnbItem === null || (int) $fnbItem->branch_id !== (int) $locked->branch_id) {
                    throw ValidationException::withMessages(['items' => 'Item F&B bukan milik cabang booking ini.']);
                }

                $oldQuantity = $bookingItem?->quantity ?? 0;
                $delta = $quantity - $oldQuantity;

                if ($delta > 0) {
                    if (! $fnbItem->is_available) {
                        throw ValidationException::withMessages([
                            "items.{$itemId}" => "Item {$fnbItem->name} sedang tidak tersedia.",
                        ]);
                    }
                    if ($fnbItem->quantity < $delta) {
                        throw ValidationException::withMessages([
                            "items.{$itemId}" => "Stok {$fnbItem->name} tidak cukup (sisa {$fnbItem->quantity}).",
                        ]);
                    }
                    $fnbItem->decrement('quantity', $delta);
                } elseif ($delta < 0) {
                    $fnbItem->increment('quantity', -$delta);
                }

                $unitPrice = (int) ($bookingItem?->unit_price ?? $fnbItem->price);
                $subtotal = $unitPrice * $quantity;

                if ($quantity === 0) {
                    $bookingItem?->delete();
                    continue;
                }

                $locked->items()->updateOrCreate(
                    ['fnb_item_id' => $itemId],
                    [
                        'item_name' => $bookingItem?->item_name ?? $fnbItem->name,
                        'unit_price' => $unitPrice,
                        'quantity' => $quantity,
                        'subtotal' => $subtotal,
                    ]
                );

                $fnbSubtotal += $subtotal;
            }

            $base = ((int) $locked->room_price_per_hour * (int) $locked->duration_hours) + (int) $locked->bundle_price;
            $newTotal = $base + $fnbSubtotal;

            $locked->update(['fnb_subtotal' => $fnbSubtotal, 'total_amount' => $newTotal]);

            if ($locked->transaction !== null) {
                $needsCollection = $locked->transaction->payment_status === 'paid' && $newTotal > $oldTotal;

                $locked->transaction->update([
                    'amount' => $newTotal,
                    'payment_status' => $needsCollection ? 'pending' : $locked->transaction->payment_status,
                    'paid_at' => $needsCollection ? null : $locked->transaction->paid_at,
                ]);

                if ($needsCollection) {
                    $locked->ticket()->updateOrCreate([], ['status' => 'unpaid']);
                }
            }

            ActivityLogger::log(
                'booking.items',
                "F&B {$locked->booking_code} diubah: total Rp{$oldTotal} → Rp{$newTotal}.",
                $locked
            );
        });

        return $this->fresh($booking);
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
