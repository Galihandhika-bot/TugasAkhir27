<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\User;
use App\Support\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * B3: booking walk-in yang dibuat admin di kasir.
 *
 * Pelanggan datang langsung tanpa memesan lewat aplikasi. Aturan ketersediaan
 * sama dengan jalur pelanggan (jam operasional, hari libur, unit room, stok
 * F&B); bedanya admin boleh langsung menandai lunas dan check-in.
 */
class WalkInBooking
{
    /**
     * @param array{
     *   branch_id: int,
     *   room_id: int,
     *   booking_date: string,
     *   start_time: string,
     *   duration_hours: int,
     *   customer_name: string,
     *   customer_phone?: string|null,
     *   customer_email?: string|null,
     *   payment_status?: string,
     *   payment_method?: string|null,
     *   check_in_now?: bool,
     *   items?: array<int, array{fnb_item_id: int, quantity: int}>
     * } $data
     */
    public function create(array $data, int $adminId): Booking
    {
        return DB::transaction(function () use ($data, $adminId): Booking {
            $date = $data['booking_date'];
            $startTime = substr($data['start_time'], 0, 5);
            $duration = (int) $data['duration_hours'];

            $startAt = Carbon::createFromFormat('Y-m-d H:i', $date.' '.$startTime);
            $endAt = $startAt->copy()->addHours($duration);

            if ($endAt->toDateString() !== $startAt->toDateString()) {
                throw ValidationException::withMessages(['duration_hours' => 'Booking tidak boleh melewati tengah malam.']);
            }

            $endTime = $endAt->format('H:i');

            $operatingHour = OperatingHour::query()
                ->where(fn ($query) => $query->where('branch_id', $data['branch_id'])->orWhereNull('branch_id'))
                ->where('day_of_week', $startAt->dayOfWeek)
                ->first();

            if ($operatingHour === null || ! $operatingHour->is_open) {
                throw ValidationException::withMessages(['booking_date' => 'Tempat tutup pada tanggal yang dipilih.']);
            }

            $openTime = substr((string) $operatingHour->open_time, 0, 5);
            $closeTime = substr((string) $operatingHour->close_time, 0, 5);
            if ($startTime < $openTime || $endTime > $closeTime) {
                throw ValidationException::withMessages(['booking_date' => "Jam harus di antara {$openTime} dan {$closeTime}."]);
            }

            $room = Room::query()->lockForUpdate()->findOrFail($data['room_id']);
            if ((int) $room->branch_id !== (int) $data['branch_id']) {
                throw ValidationException::withMessages(['room_id' => 'Ruangan bukan milik cabang aktif.']);
            }
            if ($room->is_closed || $room->status !== 'Available') {
                throw ValidationException::withMessages(['room_id' => 'Ruangan sedang tidak tersedia.']);
            }

            $closureReason = app(ClosureService::class)
                ->blockReason((int) $data['branch_id'], (int) $room->id, $date);
            if ($closureReason !== null) {
                throw ValidationException::withMessages(['booking_date' => $closureReason]);
            }

            $booked = Booking::query()
                ->where('room_id', $room->id)
                ->where('booking_date', $date)
                ->whereNotIn('status', ['cancelled', 'completed'])
                ->where('start_time', '<', $endTime)
                ->where('end_time', '>', $startTime)
                ->count();

            $running = Ticket::query()
                ->join('bookings', 'bookings.id', '=', 'tickets.booking_id')
                ->where('bookings.room_id', $room->id)
                ->whereNotNull('tickets.checked_in_at')
                ->whereNull('tickets.checked_out_at')
                ->whereNotIn('bookings.status', ['cancelled', 'completed'])
                ->count();

            if (($booked + $running) >= $room->quantity) {
                throw ValidationException::withMessages(['room_id' => 'Semua unit ruangan sudah terpakai pada jam tersebut.']);
            }

            $customer = $this->resolveCustomer($data);
            $items = $this->applyStock($data['items'] ?? [], (int) $data['branch_id']);

            $fnbSubtotal = $items->sum(fn (array $row) => $row['subtotal']);
            $roomTotal = (int) $room->price_per_hour * $duration;
            $total = $roomTotal + $fnbSubtotal;

            $paid = ($data['payment_status'] ?? 'paid') === 'paid';

            $booking = Booking::query()->create([
                'booking_code' => 'BK-'.strtoupper(Str::random(10)),
                'user_id' => $customer->id,
                'branch_id' => $data['branch_id'],
                'room_id' => $room->id,
                'bundle_id' => null,
                'booking_date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'duration_hours' => $duration,
                'room_price_per_hour' => $room->price_per_hour,
                'fnb_subtotal' => $fnbSubtotal,
                'bundle_price' => 0,
                'total_amount' => $total,
                'status' => $paid ? 'confirmed' : 'pending',
            ]);

            foreach ($items as $row) {
                $booking->items()->create([
                    'fnb_item_id' => $row['fnb_item_id'],
                    'item_name' => $row['item_name'],
                    'unit_price' => $row['unit_price'],
                    'quantity' => $row['quantity'],
                    'subtotal' => $row['subtotal'],
                ]);
            }

            $booking->transaction()->create([
                'payment_status' => $paid ? 'paid' : 'pending',
                'payment_method' => $data['payment_method'] ?? 'cash_at_counter',
                'amount' => $total,
                'paid_at' => $paid ? now() : null,
            ]);

            $booking->ticket()->create([
                'status' => $paid ? 'paid' : 'unpaid',
                'checked_in_at' => $paid && ($data['check_in_now'] ?? false) ? now() : null,
            ]);

            ActivityLogger::log(
                'booking.walkin',
                "Booking walk-in {$booking->booking_code} dibuat admin (".($paid ? 'lunas' : 'belum dibayar').').',
                $booking
            );

            return $booking;
        });
    }

    /**
     * Pakai akun yang sudah ada bila email/telepon cocok; kalau tidak, buat akun
     * tamu supaya booking tetap punya pemilik dan bisa muncul di riwayat.
     *
     * @param array<string, mixed> $data
     */
    private function resolveCustomer(array $data): User
    {
        $email = isset($data['customer_email']) ? strtolower(trim((string) $data['customer_email'])) : '';
        $phone = isset($data['customer_phone']) ? trim((string) $data['customer_phone']) : '';

        $existing = null;
        if ($email !== '') {
            $existing = User::query()->where('email', $email)->first();
        }
        if ($existing === null && $phone !== '') {
            $existing = User::query()->where('phone', $phone)->first();
        }

        if ($existing !== null) {
            $updates = [];
            if ($phone !== '' && blank($existing->phone)) {
                $updates['phone'] = $phone;
            }
            if ($updates !== []) {
                $existing->update($updates);
            }

            return $existing;
        }

        return User::query()->create([
            'name' => trim((string) $data['customer_name']),
            'email' => $email !== '' ? $email : 'walkin+'.strtolower(Str::random(10)).'@walkin.playbook.local',
            'phone' => $phone !== '' ? $phone : null,
            'password' => Str::password(16),
            'role' => 'user',
            'status' => 'active',
            'branch_id' => $data['branch_id'],
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Validasi item F&B cabang, kurangi stok, dan kembalikan baris siap simpan.
     *
     * @param array<int, array{fnb_item_id: int, quantity: int}> $rows
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function applyStock(array $rows, int $branchId)
    {
        return collect($rows)
            ->filter(fn ($row) => (int) ($row['quantity'] ?? 0) > 0)
            ->map(function (array $row) use ($branchId): array {
                $item = FnbItem::query()->lockForUpdate()->find($row['fnb_item_id']);

                if ($item === null || ($item->branch_id !== null && (int) $item->branch_id !== $branchId)) {
                    throw ValidationException::withMessages(['items' => 'Item F&B bukan milik cabang ini.']);
                }
                if (! $item->is_available) {
                    throw ValidationException::withMessages(["items.{$item->id}" => "Item {$item->name} sedang tidak tersedia."]);
                }

                $quantity = (int) $row['quantity'];
                if ($item->quantity < $quantity) {
                    throw ValidationException::withMessages([
                        "items.{$item->id}" => "Stok {$item->name} tidak cukup (sisa {$item->quantity}).",
                    ]);
                }

                $item->decrement('quantity', $quantity);

                return [
                    'fnb_item_id' => $item->id,
                    'item_name' => $item->name,
                    'unit_price' => (int) $item->price,
                    'quantity' => $quantity,
                    'subtotal' => (int) $item->price * $quantity,
                ];
            })
            ->values();
    }
}
