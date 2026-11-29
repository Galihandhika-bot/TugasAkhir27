<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Transaction;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $todayStart = today();
        $yesterdayStart = today()->subDay();

        // Revenue today vs yesterday so the KPI card shows a real delta instead of decoration.
        $revenueToday = (int) Transaction::where('payment_status', 'paid')->whereDate('paid_at', $todayStart)->sum('amount');
        $revenueYesterday = (int) Transaction::where('payment_status', 'paid')->whereDate('paid_at', $yesterdayStart)->sum('amount');

        $bookingsToday = Booking::whereDate('booking_date', $todayStart)->count();
        $bookingsYesterday = Booking::whereDate('booking_date', $yesterdayStart)->count();

        $roomsCount = Room::count();        $occupiedRooms = Room::query()->whereIn('id', Ticket::query()
            ->whereNotNull('checked_in_at')
            ->whereNull('checked_out_at')
            ->join('bookings', 'bookings.id', '=', 'tickets.booking_id')
            ->select('bookings.room_id'))->count();

        $roomStatusCounts = Room::query()
            ->selectRaw("CASE WHEN is_closed = 1 THEN 'Closed' ELSE status END as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderBy('label')
            ->pluck('total', 'label');

        return view('admin.dashboard', [
            'usersCount' => User::count(),
            'roomsCount' => $roomsCount,
            'activeRoomsCount' => Room::where('status', 'Available')->where('is_closed', false)->count(),
            'occupiedRooms' => $occupiedRooms,
            'todayBookings' => $bookingsToday,
            'bookingsDelta' => $this->delta($bookingsToday, $bookingsYesterday),
            'pendingBookings' => Booking::where('status', 'pending')->count(),
            'completedBookings' => Booking::where('status', 'completed')->count(),
            'totalPayments' => (int) Transaction::where('payment_status', 'paid')->sum('amount'),
            'revenueToday' => $revenueToday,
            'revenueDelta' => $this->delta($revenueToday, $revenueYesterday),
            'roomStatusCounts' => $roomStatusCounts,
            'rooms' => Room::query()->orderBy('name')->take(6)->get(),
            'latestBookings' => Booking::with(['user', 'room', 'transaction'])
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
