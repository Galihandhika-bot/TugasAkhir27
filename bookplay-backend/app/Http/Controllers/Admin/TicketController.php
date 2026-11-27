<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Events\TicketCheckedOut;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ticket::class);

        $tickets = Ticket::query()
            ->with(['booking.user', 'booking.room', 'booking.transaction'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->string('search');
                $query->where(function ($q) use ($search): void {
                    $q->whereHas('booking', function ($bq) use ($search): void {
                        $bq->where('booking_code', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($uq) use ($search): void {
                                $uq->where('name', 'like', "%{$search}%");
                            });
                    });
                    $q->orWhere('ticket_code', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('checked_in'), function ($query) use ($request): void {
                $checkedIn = filter_var($request->string('checked_in'), FILTER_VALIDATE_BOOLEAN);
                if ($checkedIn) {
                    $query->whereNotNull('checked_in_at')->whereNull('checked_out_at');
                } else {
                    $query->whereNull('checked_in_at');
                }
            })
            ->when($request->filled('booking_date'), fn ($q) => $q->whereHas('booking', function ($bq) use ($request): void {
                $bq->whereDate('booking_date', $request->string('booking_date'));
            }))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.tickets.index', compact('tickets'));
    }

    public function show(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        if ($ticket->ticket_code === null) {
            $ticket->update(['ticket_code' => 'BOOKPLAY:' . $ticket->booking->booking_code]);
            $ticket->refresh();
        }

        return view('admin.tickets.show', compact('ticket'));
    }

    public function checkOut(Ticket $ticket): JsonResponse
    {
        Gate::authorize('update', $ticket);

        DB::transaction(function () use ($ticket): void {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            if ($locked->checked_in_at === null) {
                throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'Tiket belum check-in.',
                ], 422));
            }

            if ($locked->checked_out_at !== null) {
                throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'Tiket sudah check-out.',
                ], 422));
            }

            $booking = $locked->booking;
            $endAt = Carbon::createFromFormat('Y-m-d H:i',
                $booking->booking_date->toDateString().' '.substr((string) $booking->end_time, 0, 5));
            $locked->update(['checked_out_at' => $endAt]);
        });

        $ticket->refresh();

        Log::info('Ticket checked out by admin', [
            'ticket_id' => $ticket->id,
            'booking_code' => $ticket->booking->booking_code,
            'admin_id' => auth()->id(),
        ]);

        try {
            broadcast(new TicketCheckedOut($ticket))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Ticket check-out broadcast skipped: '.$e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Check-out berhasil.',
            'checked_out_at' => $ticket->checked_out_at?->toIso8601String(),
        ]);
    }
}
