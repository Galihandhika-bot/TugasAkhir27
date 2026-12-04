<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\OperatingHour;
use App\Models\Room;
use App\Models\Transaction;
use App\Support\BranchContext;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan laporan — dipakai web (`Admin\ReportController`) dan API
 * (`Api\AdminController`), supaya angka pendapatan, okupansi, dan isi CSV/PDF
 * tidak pernah berbeda antara dua kanal (A1/A6).
 */
class ReportSummary
{
    public function __construct(private readonly BranchContext $branch)
    {
    }

    /**
     * Filter dari request: rentang tanggal (default bulan berjalan), room, status.
     *
     * @return array{0: Carbon, 1: Carbon, 2: ?int, 3: ?string}
     */
    public function filters(Request $request): array
    {
        $startDate = $request->filled('start_date')
            ? Carbon::parse((string) $request->string('start_date'))->startOfDay()
            : now()->startOfMonth();

        $endDate = $request->filled('end_date')
            ? Carbon::parse((string) $request->string('end_date'))->endOfDay()
            : now()->endOfMonth();

        $roomId = $request->filled('room_id') ? (int) $request->string('room_id') : null;
        $status = $request->filled('status') ? (string) $request->string('status') : null;

        return [$startDate, $endDate, $roomId, $status];
    }

    /**
     * Rentang siap pakai untuk query.
     *
     * `bookings.booking_date` bertipe **datetime**, jadi membandingkannya dengan
     * string tanggal (`2026-12-04`) membuat baris hari itu terbuang. Pakai
     * `Y-m-d H:i:s` di kedua ujung rentang.
     *
     * @return array{0: string, 1: string}
     */
    private function range(Carbon $startDate, Carbon $endDate): array
    {
        return [$startDate->copy()->startOfDay()->toDateTimeString(), $endDate->copy()->endOfDay()->toDateTimeString()];
    }

    /**
     * Semua angka yang ditampilkan layar laporan.
     *
     * @return array<string, mixed>
     */
    public function data(Carbon $startDate, Carbon $endDate, ?int $roomId = null, ?string $status = null): array
    {
        $bookings = $this->bookingsQuery($startDate, $endDate, $roomId, $status)
            ->with(['transaction', 'ticket', 'branch', 'room', 'user', 'items'])
            ->get();

        $revenueTotal = $this->branch->scopeRelation(Transaction::query(), 'booking')
            ->where('payment_status', 'paid')
            ->whereHas('booking', function ($q) use ($startDate, $endDate, $roomId): void {
                $q->whereBetween('booking_date', $this->range($startDate, $endDate));
                if ($roomId) {
                    $q->where('room_id', $roomId);
                }
            })->sum('amount');

        $revenueByDate = [];
        $period = CarbonPeriod::create($startDate->copy()->startOfDay(), $endDate->copy()->endOfDay(), '1 day');
        foreach ($period as $date) {
            $revenueByDate[$date->format('Y-m-d')] = 0;
        }
        foreach ($bookings->where('transaction.payment_status', 'paid') as $booking) {
            $key = $booking->booking_date->format('Y-m-d');
            $revenueByDate[$key] = ($revenueByDate[$key] ?? 0) + $booking->transaction->amount;
        }

        $fnbTotal = $this->branch->scopeRelation(BookingItem::query(), 'booking')
            ->whereHas('booking', function ($q) use ($startDate, $endDate, $roomId): void {
                $q->whereBetween('booking_date', $this->range($startDate, $endDate));
                if ($roomId) {
                    $q->where('room_id', $roomId);
                }
            })->sum('subtotal');

        $fnbTop = $this->branch->scopeRelation(BookingItem::query(), 'booking')
            ->select('fnb_item_id', 'item_name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_subtotal'))
            ->whereHas('booking', function ($q) use ($startDate, $endDate, $roomId): void {
                $q->whereBetween('booking_date', $this->range($startDate, $endDate));
                if ($roomId) {
                    $q->where('room_id', $roomId);
                }
            })
            ->groupBy('fnb_item_id', 'item_name')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        return [
            'bookings' => $bookings,
            'revenueTotal' => $revenueTotal,
            'revenueByDate' => $revenueByDate,
            'fnbTop' => $fnbTop,
            'fnbTotal' => $fnbTotal,
            'bookingsCount' => $bookings->count(),
            'paidCount' => $bookings->where('transaction.payment_status', 'paid')->count(),
            'pendingCount' => $bookings->where('transaction.payment_status', 'pending')->count(),
            'occupancy' => $this->occupancy($bookings, $startDate, $endDate),
            'branchSummary' => $this->branchSummary($startDate, $endDate, $roomId, $status),
        ];
    }

    /** Baris CSV: header + satu baris per booking (format sama dengan web). */
    public function csvRows(Carbon $startDate, Carbon $endDate, ?int $roomId = null, ?string $status = null): array
    {
        $bookings = $this->bookingsQuery($startDate, $endDate, $roomId, $status)
            ->with(['transaction', 'branch'])
            ->get();

        $branchName = $this->branch->name() ?? '-';

        $rows = [['Tanggal', 'Cabang', 'Jenis', 'Keterangan', 'Jumlah']];

        foreach ($bookings as $booking) {
            $rows[] = [
                $booking->booking_date->format('Y-m-d'),
                $booking->branch?->name ?? $branchName,
                'pendapatan',
                'Booking '.$booking->booking_code.' - '.($booking->room?->name ?? '-'),
                $booking->transaction?->amount ?? 0,
            ];
        }

        return $rows;
    }

    /**
     * Bahan view PDF: total pendapatan + ringkasan per cabang.
     *
     * @return array<string, mixed>
     */
    public function pdfData(Carbon $startDate, Carbon $endDate, ?int $roomId = null, ?string $status = null): array
    {
        $bookings = $this->bookingsQuery($startDate, $endDate, $roomId, $status)
            ->with(['transaction', 'user', 'room', 'branch', 'items'])
            ->get();

        $revenueTotal = $bookings->where('transaction.payment_status', 'paid')->sum(fn ($b) => $b->transaction->amount);

        $branchRows = $bookings
            ->groupBy(fn (Booking $booking) => $booking->branch?->name ?? 'Tanpa cabang')
            ->map(function ($group, string $name): array {
                $paid = $group->filter(fn (Booking $booking) => $booking->transaction?->payment_status === 'paid');
                $fnb = (int) $group->sum(fn (Booking $booking) => (int) $booking->items->sum('subtotal'));

                return [
                    'name' => $name,
                    'bookings' => $group->count(),
                    'paid' => $paid->count(),
                    'revenue' => (int) $paid->sum(fn (Booking $booking) => (int) $booking->transaction->amount),
                    'fnb' => $fnb,
                ];
            })
            ->sortKeys()
            ->values();

        return [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'bookings' => $bookings,
            'revenueTotal' => $revenueTotal,
            'branchRows' => $branchRows,
            'branchName' => $this->branch->name() ?? 'Semua cabang',
        ];
    }

    private function bookingsQuery(Carbon $startDate, Carbon $endDate, ?int $roomId, ?string $status)
    {
        return $this->branch->scope(Booking::query())
            ->whereBetween('booking_date', $this->range($startDate, $endDate))
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->when($status, fn ($q) => $q->where('status', $status));
    }

    /** @return array<int, array<string, mixed>> */
    private function occupancy(Collection $bookings, Carbon $startDate, Carbon $endDate): array
    {
        $rooms = $this->branch->scope(Room::query())->orderBy('name')->get();
        $operatingHours = $this->branch->scope(OperatingHour::query())->where('is_open', true)->get();

        $totalOperatingMinutes = 0;
        foreach ($operatingHours as $oh) {
            $open = Carbon::parse($oh->open_time);
            $close = Carbon::parse($oh->close_time);

            // Carbon 3 mengembalikan selisih bertanda: open 00:00, close 23:00
            // menghasilkan -1.380 menit. Hitung dari jam buka ke jam tutup, dan
            // tambahkan sehari bila sesi melewati tengah malam (mis. 18:00–02:00).
            $minutes = (int) $open->diffInMinutes($close);
            if ($minutes < 0) {
                $minutes += 24 * 60;
            }

            $totalOperatingMinutes += $minutes;
        }

        $daysInRange = (int) $startDate->copy()->startOfDay()->diffInDays($endDate->copy()->endOfDay()) + 1;
        $capacityHours = ($totalOperatingMinutes / 60) * $daysInRange;

        $rows = [];
        foreach ($rooms as $room) {
            $roomBookings = $bookings->where('room_id', $room->id);
            $bookedHours = $roomBookings->sum('duration_hours');

            $rows[] = [
                'room_id' => $room->id,
                'room_name' => $room->name,
                'bookings' => $roomBookings->count(),
                'booked_hours' => (int) $bookedHours,
                'capacity_hours' => (int) $capacityHours,
                'occupancy_rate' => $capacityHours > 0 ? round(($bookedHours / $capacityHours) * 100, 1) : 0,
            ];
        }

        usort($rows, fn ($a, $b) => $b['occupancy_rate'] <=> $a['occupancy_rate']);

        return $rows;
    }

    private function branchSummary(Carbon $startDate, Carbon $endDate, ?int $roomId, ?string $status): Collection
    {
        return Branch::query()->orderBy('name')->get()->map(function (Branch $branch) use ($startDate, $endDate, $roomId, $status): array {
            $branchBookings = Booking::query()
                ->where('branch_id', $branch->id)
                ->whereBetween('booking_date', $this->range($startDate, $endDate))
                ->when($roomId, fn ($query) => $query->where('room_id', $roomId))
                ->when($status, fn ($query) => $query->where('status', $status))
                ->with('transaction')
                ->get();

            $paid = $branchBookings->filter(fn (Booking $booking) => $booking->transaction?->payment_status === 'paid');

            $fnbTotal = BookingItem::query()
                ->whereHas('booking', function ($query) use ($branch, $startDate, $endDate, $roomId, $status): void {
                    $query->where('branch_id', $branch->id)
                        ->whereBetween('booking_date', $this->range($startDate, $endDate))
                        ->when($roomId, fn ($inner) => $inner->where('room_id', $roomId))
                        ->when($status, fn ($inner) => $inner->where('status', $status));
                })
                ->sum('subtotal');

            return [
                'branch' => $branch,
                'bookings' => $branchBookings->count(),
                'paid' => $paid->count(),
                'revenue' => (int) $paid->sum(fn (Booking $booking) => (int) $booking->transaction->amount),
                'fnb' => (int) $fnbTotal,
            ];
        });
    }
}
