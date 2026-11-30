<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\BookingItem;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Report;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Support\BranchContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly BranchContext $branch)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Report::class);

        $startDate = $request->filled('start_date') ? \Carbon\Carbon::parse($request->string('start_date'))->startOfDay() : now()->startOfMonth();
        $endDate = $request->filled('end_date') ? \Carbon\Carbon::parse($request->string('end_date'))->endOfDay() : now()->endOfMonth();
        $roomId = $request->filled('room_id') ? (int) $request->string('room_id') : null;
        $status = $request->filled('status') ? $request->string('status') : null;

        $bookingsQuery = $this->branch->scope(Booking::query())
            ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($roomId) {
            $bookingsQuery->where('room_id', $roomId);
        }
        if ($status) {
            $bookingsQuery->where('status', $status);
        }

        $bookings = $bookingsQuery->with(['transaction', 'ticket'])->get();

        $revenueTotal = $this->branch->scopeRelation(Transaction::query(), 'booking')
            ->where('payment_status', 'paid')
            ->whereHas('booking', function ($q) use ($startDate, $endDate, $roomId): void {
                $q->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()]);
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
            if (!isset($revenueByDate[$key])) {
                $revenueByDate[$key] = 0;
            }
            $revenueByDate[$key] += $booking->transaction->amount;
        }

        $bookingsCount = $bookings->count();
        $paidCount = $bookings->where('transaction.payment_status', 'paid')->count();
        $pendingCount = $bookings->where('transaction.payment_status', 'pending')->count();

        $fnbTotal = $this->branch->scopeRelation(BookingItem::query(), 'booking')
            ->whereHas('booking', function ($q) use ($startDate, $endDate, $roomId): void {
                $q->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()]);
                if ($roomId) {
                    $q->where('room_id', $roomId);
                }
            })->sum('subtotal');

        $fnbTop = $this->branch->scopeRelation(BookingItem::query(), 'booking')
            ->select('fnb_item_id', 'item_name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_subtotal'))
            ->whereHas('booking', function ($q) use ($startDate, $endDate, $roomId): void {
                $q->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()]);
                if ($roomId) {
                    $q->where('room_id', $roomId);
                }
            })
            ->groupBy('fnb_item_id', 'item_name')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        $rooms = $this->branch->scope(Room::query())->orderBy('name')->get();

        $occupancy = [];
        $operatingHours = $this->branch->scope(OperatingHour::query())->where('is_open', true)->get();
        foreach ($rooms as $room) {
            $roomBookings = $bookings->where('room_id', $room->id);
            $bookedHours = $roomBookings->sum('duration_hours');

            $totalOperatingMinutes = 0;
            foreach ($operatingHours as $oh) {
                $open = \Carbon\Carbon::parse($oh->open_time);
                $close = \Carbon\Carbon::parse($oh->close_time);
                $totalOperatingMinutes += (int) $close->diffInMinutes($open);
            }

            $daysInRange = (int) $startDate->copy()->startOfDay()->diffInDays($endDate->copy()->endOfDay()) + 1;
            $capacityHours = ($totalOperatingMinutes / 60) * $daysInRange;

            $occupancy[] = [
                'room_id' => $room->id,
                'room_name' => $room->name,
                'bookings' => $roomBookings->count(),
                'booked_hours' => (int) $bookedHours,
                'capacity_hours' => (int) $capacityHours,
                'occupancy_rate' => $capacityHours > 0 ? round(($bookedHours / $capacityHours) * 100, 1) : 0,
            ];
        }

        usort($occupancy, fn ($a, $b) => $b['occupancy_rate'] <=> $a['occupancy_rate']);

        $branchSummary = $this->branchSummary($startDate, $endDate, $roomId, $status);

        return view('admin.reports.index', compact(
            'startDate', 'endDate', 'roomId', 'status',
            'revenueTotal', 'revenueByDate', 'occupancy', 'fnbTop', 'fnbTotal',
            'bookingsCount', 'paidCount', 'pendingCount', 'rooms', 'bookings', 'branchSummary'
        ));
    }

    /** Ringkasan pendapatan/booking per cabang untuk rentang & filter yang sama. */
    private function branchSummary(\Carbon\Carbon $startDate, \Carbon\Carbon $endDate, ?int $roomId, ?string $status): \Illuminate\Support\Collection
    {
        return Branch::query()->orderBy('name')->get()->map(function (Branch $branch) use ($startDate, $endDate, $roomId, $status): array {
            $branchBookings = Booking::query()
                ->where('branch_id', $branch->id)
                ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->when($roomId, fn ($query) => $query->where('room_id', $roomId))
                ->when($status, fn ($query) => $query->where('status', $status))
                ->with('transaction')
                ->get();

            $paid = $branchBookings->filter(fn (Booking $booking) => $booking->transaction?->payment_status === 'paid');

            $fnbTotal = BookingItem::query()
                ->whereHas('booking', function ($query) use ($branch, $startDate, $endDate, $roomId, $status): void {
                    $query->where('branch_id', $branch->id)
                        ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()])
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

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('export', \App\Models\Report::class);

        $startDate = $request->filled('start_date') ? \Carbon\Carbon::parse($request->string('start_date'))->startOfDay() : now()->startOfMonth();
        $endDate = $request->filled('end_date') ? \Carbon\Carbon::parse($request->string('end_date'))->endOfDay() : now()->endOfMonth();
        $roomId = $request->filled('room_id') ? (int) $request->string('room_id') : null;
        $status = $request->filled('status') ? $request->string('status') : null;

        $bookings = $this->branch->scope(Booking::query())
            ->with(['transaction', 'branch'])
            ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->get();

        $filename = 'laporan-' . $startDate->format('Y-m-d') . '_' . $endDate->format('Y-m-d') . '.csv';

        $branchName = $this->branch->name() ?? '-';

        return new StreamedResponse(function () use ($bookings, $branchName): void {
            $handle = fopen('php://output', 'w');
            fputs($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, ['Tanggal', 'Cabang', 'Jenis', 'Keterangan', 'Jumlah']);

            foreach ($bookings as $booking) {
                fputcsv($handle, [
                    $booking->booking_date->format('Y-m-d'),
                    $booking->branch?->name ?? $branchName,
                    'pendapatan',
                    'Booking ' . $booking->booking_code . ' - ' . ($booking->room?->name ?? '-'),
                    $booking->transaction?->amount ?? 0,
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        Gate::authorize('export', Report::class);

        $startDate = $request->filled('start_date') ? \Carbon\Carbon::parse($request->string('start_date'))->startOfDay() : now()->startOfMonth();
        $endDate = $request->filled('end_date') ? \Carbon\Carbon::parse($request->string('end_date'))->endOfDay() : now()->endOfMonth();
        $roomId = $request->filled('room_id') ? (int) $request->string('room_id') : null;
        $status = $request->filled('status') ? $request->string('status') : null;

        $bookings = $this->branch->scope(Booking::query())
            ->with(['transaction', 'user', 'room', 'branch', 'items'])
            ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->when($status, fn ($q) => $q->where('status', $status))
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

        $pdf = Pdf::loadView('admin.reports.pdf', compact(
            'startDate', 'endDate', 'bookings', 'revenueTotal', 'branchRows'
        ) + ['branchName' => $this->branch->name() ?? 'Semua cabang']);

        return $pdf->download('laporan-' . $startDate->format('Y-m-d') . '_' . $endDate->format('Y-m-d') . '.pdf');
    }
}
