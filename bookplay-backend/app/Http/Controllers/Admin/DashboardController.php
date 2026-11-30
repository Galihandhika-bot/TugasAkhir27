<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Transaction;
use App\Support\BranchContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly BranchContext $branch)
    {
    }

    public function __invoke(): View
    {
        $todayStart = today();
        $yesterdayStart = today()->subDay();

        // Revenue today vs yesterday so the KPI card shows a real delta instead of decoration.
        $revenueToday = (int) $this->branch->scopeRelation(Transaction::query(), 'booking')
            ->where('payment_status', 'paid')->whereDate('paid_at', $todayStart)->sum('amount');
        $revenueYesterday = (int) $this->branch->scopeRelation(Transaction::query(), 'booking')
            ->where('payment_status', 'paid')->whereDate('paid_at', $yesterdayStart)->sum('amount');

        $bookingsToday = $this->branch->scope(Booking::query())->whereDate('booking_date', $todayStart)->count();
        $bookingsYesterday = $this->branch->scope(Booking::query())->whereDate('booking_date', $yesterdayStart)->count();

        $roomsCount = $this->branch->scope(Room::query())->count();
        $occupiedRooms = $this->branch->scopeRelation(Ticket::query(), 'booking')
            ->whereNotNull('checked_in_at')
            ->whereNull('checked_out_at')
            ->count();

        $roomStatusCounts = $this->branch->scope(Room::query())
            ->selectRaw("CASE WHEN is_closed = 1 THEN 'Closed' ELSE status END as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderBy('label')
            ->pluck('total', 'label');

        $usersCount = $this->branch->isSuperAdmin()
            ? User::count()
            : User::query()
                ->where('role', 'user')
                ->whereHas('bookings', fn ($query) => $query->where('branch_id', $this->branch->id()))
                ->count();

        return view('admin.dashboard', [
            'usersCount' => $usersCount,
            'roomsCount' => $roomsCount,
            'activeRoomsCount' => $this->branch->scope(Room::query())->where('status', 'Available')->where('is_closed', false)->count(),
            'occupiedRooms' => $occupiedRooms,
            'todayBookings' => $bookingsToday,
            'bookingsDelta' => $this->delta($bookingsToday, $bookingsYesterday),
            'pendingBookings' => $this->branch->scope(Booking::query())->where('status', 'pending')->count(),
            'completedBookings' => $this->branch->scope(Booking::query())->where('status', 'completed')->count(),
            'totalPayments' => (int) $this->branch->scopeRelation(Transaction::query(), 'booking')->where('payment_status', 'paid')->sum('amount'),
            'revenueToday' => $revenueToday,
            'revenueDelta' => $this->delta($revenueToday, $revenueYesterday),
            'roomStatusCounts' => $roomStatusCounts,
            'rooms' => $this->branch->scope(Room::query())->orderBy('name')->take(6)->get(),
            'branchStats' => Branch::query()->orderBy('name')->get()->map(function (Branch $branch) use ($todayStart): array {
                return [
                    'branch' => $branch,
                    'rooms' => Room::query()->where('branch_id', $branch->id)->count(),
                    'bookings_today' => Booking::query()->where('branch_id', $branch->id)->whereDate('booking_date', $todayStart)->count(),
                    'active_bookings' => Booking::query()->where('branch_id', $branch->id)->whereIn('status', ['pending', 'confirmed'])->count(),
                    'revenue_today' => (int) Transaction::query()
                        ->whereHas('booking', fn ($query) => $query->where('branch_id', $branch->id))
                        ->where('payment_status', 'paid')
                        ->whereDate('paid_at', $todayStart)
                        ->sum('amount'),
                ];
            }),
            'latestBookings' => $this->branch->scope(Booking::with(['user', 'room', 'transaction']))
                ->latest()
                ->paginate(8, ['*'], 'bookings_page')
                ->withQueryString(),
        ]);
    }

    private function delta(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current === 0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
