<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Services\DashboardSummary;
use App\Support\BranchContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly BranchContext $branch,
        private readonly DashboardSummary $summary,
    ) {
    }

    public function __invoke(): View
    {
        $metrics = $this->summary->metrics();

        // Super admin melihat semua pengguna; admin cabang hanya pelanggan yang
        // pernah booking di cabangnya.
        $usersCount = $this->branch->isSuperAdmin()
            ? User::count()
            : User::query()
                ->where('role', 'user')
                ->whereHas('bookings', fn ($query) => $query->where('branch_id', $this->branch->id()))
                ->count();

        return view('admin.dashboard', [
            'usersCount' => $usersCount,
            'roomsCount' => $metrics['rooms_count'],
            'activeRoomsCount' => $metrics['active_rooms_count'],
            'occupiedRooms' => $metrics['occupied_rooms'],
            'todayBookings' => $metrics['bookings'],
            'bookingsDelta' => $metrics['bookings_delta'],
            'pendingBookings' => $metrics['pending_bookings'],
            'completedBookings' => $metrics['completed_bookings'],
            'totalPayments' => $metrics['total_payments'],
            'revenueToday' => $metrics['revenue'],
            'revenueDelta' => $metrics['revenue_delta'],
            'roomStatusCounts' => $this->summary->roomStatusCounts(),
            'rooms' => $this->branch->scope(Room::query())->orderBy('name')->take(6)->get(),
            'branchStats' => $this->summary->branchStats(),
            'latestBookings' => $this->branch->scope(Booking::with(['user', 'room', 'transaction']))
                ->latest()
                ->paginate(8, ['*'], 'bookings_page')
                ->withQueryString(),
        ]);
    }
}
