<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\FnbItem;
use App\Models\OperatingHour;
use App\Models\Report;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\Transaction;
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
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Report::class);

        $startDate = $request->filled('start_date') ? \Carbon\Carbon::parse($request->string('start_date'))->startOfDay() : now()->startOfMonth();
        $endDate = $request->filled('end_date') ? \Carbon\Carbon::parse($request->string('end_date'))->endOfDay() : now()->endOfMonth();
        $roomId = $request->filled('room_id') ? (int) $request->string('room_id') : null;
        $status = $request->filled('status') ? $request->string('status') : null;

        $bookingsQuery = Booking::query()
            ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($roomId) {
            $bookingsQuery->where('room_id', $roomId);
        }
        if ($status) {
            $bookingsQuery->where('status', $status);
        }

        $bookings = $bookingsQuery->with(['transaction', 'ticket'])->get();

        $revenueTotal = Transaction::query()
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

        $fnbTotal = BookingItem::query()
            ->whereHas('booking', function ($q) use ($startDate, $endDate, $roomId): void {
                $q->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()]);
                if ($roomId) {
                    $q->where('room_id', $roomId);
                }
            })->sum('subtotal');

        $fnbTop = BookingItem::query()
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

        $rooms = Room::query()->orderBy('name')->get();

        $occupancy = [];
        $operatingHours = OperatingHour::query()->where('is_open', true)->get();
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

        return view('admin.reports.index', compact(
            'startDate', 'endDate', 'roomId', 'status',
            'revenueTotal', 'revenueByDate', 'occupancy', 'fnbTop', 'fnbTotal',
            'bookingsCount', 'paidCount', 'pendingCount', 'rooms', 'bookings'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('export', \App\Models\Report::class);

        $startDate = $request->filled('start_date') ? \Carbon\Carbon::parse($request->string('start_date'))->startOfDay() : now()->startOfMonth();
        $endDate = $request->filled('end_date') ? \Carbon\Carbon::parse($request->string('end_date'))->endOfDay() : now()->endOfMonth();
        $roomId = $request->filled('room_id') ? (int) $request->string('room_id') : null;
        $status = $request->filled('status') ? $request->string('status') : null;

        $bookings = Booking::query()
            ->with(['transaction'])
            ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->get();

        $filename = 'laporan-' . $startDate->format('Y-m-d') . '_' . $endDate->format('Y-m-d') . '.csv';

        return new StreamedResponse(function () use ($bookings): void {
            $handle = fopen('php://output', 'w');
            fputs($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, ['Tanggal', 'Jenis', 'Keterangan', 'Jumlah']);

            foreach ($bookings as $booking) {
                fputcsv($handle, [
                    $booking->booking_date->format('Y-m-d'),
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

        $bookings = Booking::query()
            ->with(['transaction', 'user', 'room'])
            ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->get();

        $revenueTotal = $bookings->where('transaction.payment_status', 'paid')->sum(fn ($b) => $b->transaction->amount);

        $pdf = Pdf::loadView('admin.reports.pdf', compact(
            'startDate', 'endDate', 'bookings', 'revenueTotal'
        ));

        return $pdf->download('laporan-' . $startDate->format('Y-m-d') . '_' . $endDate->format('Y-m-d') . '.pdf');
    }
}
