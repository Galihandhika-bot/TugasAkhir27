<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Support\BranchContext;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Angka ringkasan dashboard.
 *
 * Dipakai web admin dan API mobile sekaligus supaya KPI di dua klien tidak
 * pernah berbeda. Semua query lewat [BranchContext] — cabang diambil dari
 * sesi/token, bukan dari body request.
 */
class DashboardSummary
{
    public function __construct(private readonly BranchContext $branch)
    {
    }

    /**
     * KPI satu hari (default hari ini) untuk cabang aktif.
     *
     * @return array<string, int|float|string|null>
     */
    public function metrics(?CarbonInterface $date = null): array
    {
        $date ??= today();
        $previous = $date->copy()->subDay();

        $revenue = $this->revenueOn($date);
        $revenuePrevious = $this->revenueOn($previous);

        $bookings = $this->bookingsOn($date);
        $bookingsPrevious = $this->bookingsOn($previous);

        return [
            'date' => $date->toDateString(),
            'revenue' => $revenue,
            'revenue_delta' => $this->delta($revenue, $revenuePrevious),
            'bookings' => $bookings,
            'bookings_delta' => $this->delta($bookings, $bookingsPrevious),
            'pending_bookings' => $this->branch->scope(Booking::query())
                ->where('status', 'pending')->count(),
            'completed_bookings' => $this->branch->scope(Booking::query())
                ->where('status', 'completed')->count(),
            'occupied_rooms' => $this->branch->scopeRelation(Ticket::query(), 'booking')
                ->whereNotNull('checked_in_at')
                ->whereNull('checked_out_at')
                ->count(),
            'rooms_count' => $this->branch->scope(Room::query())->count(),
            'active_rooms_count' => $this->branch->scope(Room::query())
                ->where('status', 'Available')->where('is_closed', false)->count(),
            'total_payments' => (int) $this->branch->scopeRelation(Transaction::query(), 'booking')
                ->where('payment_status', 'paid')->sum('amount'),
        ];
    }

    /** Sebaran status room untuk kartu dashboard web. */
    public function roomStatusCounts(): Collection
    {
        return $this->branch->scope(Room::query())
            ->selectRaw("CASE WHEN is_closed = 1 THEN 'Closed' ELSE status END as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderBy('label')
            ->pluck('total', 'label');
    }

    /**
     * Ringkasan per cabang. Hanya dipakai super_admin; admin cabang mendapat
     * daftar kosong dari pemanggil.
     */
    public function branchStats(?CarbonInterface $date = null): Collection
    {
        $date ??= today();

        return Branch::query()->orderBy('name')->get()->map(function (Branch $branch) use ($date): array {
            return [
                'branch' => $branch,
                'rooms' => Room::query()->where('branch_id', $branch->id)->count(),
                'bookings_today' => Booking::query()
                    ->where('branch_id', $branch->id)
                    ->whereDate('booking_date', $date)
                    ->count(),
                'active_bookings' => Booking::query()
                    ->where('branch_id', $branch->id)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->count(),
                'revenue_today' => (int) Transaction::query()
                    ->whereHas('booking', fn ($query) => $query->where('branch_id', $branch->id))
                    ->where('payment_status', 'paid')
                    ->whereDate('paid_at', $date)
                    ->sum('amount'),
            ];
        });
    }

    private function revenueOn(CarbonInterface $date): int
    {
        return (int) $this->branch->scopeRelation(Transaction::query(), 'booking')
            ->where('payment_status', 'paid')
            ->whereDate('paid_at', $date)
            ->sum('amount');
    }

    private function bookingsOn(CarbonInterface $date): int
    {
        return $this->branch->scope(Booking::query())
            ->whereDate('booking_date', $date)
            ->count();
    }

    /** null = tidak ada pembanding yang masuk akal (mis. kemarin nol). */
    private function delta(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current === 0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
