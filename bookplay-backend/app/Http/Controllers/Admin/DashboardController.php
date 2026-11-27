<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Models\Transaction;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'usersCount' => User::count(),
            'roomsCount' => Room::count(),
            'activeRoomsCount' => Room::where('status', 'Available')->where('is_closed', false)->count(),
            'todayBookings' => Booking::whereDate('booking_date', today())->count(),
            'pendingBookings' => Booking::where('status', 'pending')->count(),
            'completedBookings' => Booking::where('status', 'completed')->count(),
            'totalPayments' => Transaction::where('payment_status', 'paid')->sum('amount'),
            'latestBookings' => Booking::with(['user', 'room', 'transaction'])->latest()->paginate(10, ['*'], 'bookings_page')->withQueryString(),
            'rooms' => Room::query()->orderBy('name')->get(),
            'roomStatusCounts' => Room::query()
                ->selectRaw("CASE WHEN is_closed = 1 THEN 'Closed' ELSE status END as label, COUNT(*) as total")
                ->groupBy('label')
                ->orderBy('label')
                ->pluck('total', 'label'),
        ]);
    }
}
