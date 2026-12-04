<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Events\TicketCheckedOut;
use App\Models\Ticket;
use App\Support\ActivityLogger;
use App\Support\BranchContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(private readonly BranchContext $branch)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ticket::class);

        // Sesi yang waktunya habis langsung ditutup, jadi daftar tiket tidak
        // menampilkan ruangan yang sebenarnya sudah selesai.
        app(\App\Services\AutoCheckOut::class)->run($this->branch);

        $tickets = $this->branch->scopeRelation(Ticket::query(), 'booking')
            ->with(['booking.user', 'booking.room', 'booking.transaction', 'booking.bundle', 'booking.branch'])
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
            // Default: hanya tiket yang belum check-in, agar tiket yang sudah
            // discan tidak muncul lagi dan tidak terpakai dua kali.
            ->when(! $request->filled('checked_in'), function ($query) use ($request): void {
                match ((string) $request->string('stage', 'ready')) {
                    'all' => null,
                    'playing' => $query->whereNotNull('checked_in_at')->whereNull('checked_out_at'),
                    'done' => $query->whereNotNull('checked_out_at'),
                    default => $query->whereNull('checked_in_at'),
                };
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

    /**
     * Check-out dipanggil dari form biasa di halaman check-in maupun dari fetch/AJAX.
     * Form biasa harus diarahkan balik; hanya pemanggil JSON yang menerima JSON.
     */
    public function checkOut(Request $request, Ticket $ticket): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $ticket);

        // Klien API mengirim `Accept: application/json` tanpa body JSON (POST kosong
        // seperti check-out), jadi `expectsJson()` wajib ikut dicek. Tanpa ini Laravel
        // menjawab 302 ke halaman web dan klien gagal mem-parse HTML sebagai JSON.
        $wantsJson = $request->isJson() || $request->ajax() || $request->expectsJson();
        $error = null;

        DB::transaction(function () use ($ticket, &$error): void {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            if ($locked->checked_in_at === null) {
                $error = 'Tiket belum check-in.';

                return;
            }

            if ($locked->checked_out_at !== null) {
                $error = 'Tiket sudah check-out.';

                return;
            }

            $booking = $locked->booking;
            $endAt = Carbon::createFromFormat('Y-m-d H:i',
                $booking->booking_date->toDateString().' '.substr((string) $booking->end_time, 0, 5));
            $locked->update(['checked_out_at' => $endAt]);
        });

        $bookingCode = $ticket->booking?->booking_code;

        if ($error !== null) {
            if ($wantsJson) {
                return response()->json(['success' => false, 'message' => $error], 422);
            }

            return back()->with('error', $error);
        }

        $ticket->refresh();
        ActivityLogger::log('checkout', "Check-out tiket {$bookingCode}.", $ticket);

        Log::info('Ticket checked out by admin', [
            'ticket_id' => $ticket->id,
            'booking_code' => $bookingCode,
            'admin_id' => auth()->id(),
        ]);

        try {
            broadcast(new TicketCheckedOut($ticket))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Ticket check-out broadcast skipped: '.$e->getMessage());
        }

        if ($wantsJson) {
            return response()->json([
                'success' => true,
                'message' => 'Check-out berhasil.',
                'checked_out_at' => $ticket->checked_out_at?->toIso8601String(),
            ]);
        }

        return redirect()
            ->route('admin.check-in.index')
            ->with('success', 'Check-out berhasil untuk '.($bookingCode ?? 'tiket ini').'. Ruangan siap dipakai booking berikutnya.');
    }
}
