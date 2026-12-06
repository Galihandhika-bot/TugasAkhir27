<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Events\BookingUpdated;
use App\Events\TicketCheckedIn;
use App\Events\TicketCheckedOut;
use App\Models\Booking;
use App\Support\ActivityLogger;
use App\Support\BranchContext;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CheckInController extends Controller
{
    public function __construct(private readonly BranchContext $branch)
    {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', Booking::class);

        $this->autoCheckOutExpired();

        $runningBookings = $this->runningQuery()->get();

        // Tiket yang masih menunggu scan: dipakai sebagai pintasan di kartu input manual.
        $readyBookings = $this->readyQuery()->get();

        return view('admin.check-in.index', [
            'runningBookings' => $runningBookings,
            'readyBookings' => $readyBookings,
            // Super admin mode "semua cabang" hanya memantau; scan wajib pilih cabang.
            'canScan' => ! $this->branch->isAllBranches(),
        ]);
    }

    /**
     * Daftar booking yang menunggu scan (maks 5), dipakai halaman Check-in dan
     * aplikasi mobile sebagai pintasan input manual.
     *
     * Query disimpan di satu tempat supaya daftar di web dan mobile tidak
     * berbeda: booking hari ini/ke depan, sudah lunas atau sudah diizinkan,
     * dan tiketnya belum pernah dipindai (termasuk booking yang belum punya
     * baris ticket sama sekali).
     */
    private function readyQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return $this->branch->scope(Booking::query())
            ->with(['room', 'user', 'ticket', 'transaction'])
            ->where('booking_date', '>=', now()->toDateString())
            ->whereIn('status', ['pending', 'confirmed'])
            ->where(function ($query): void {
                $query->whereHas('transaction', fn ($inner) => $inner->where('payment_status', 'paid'))
                    ->orWhereNotNull('scan_override_at');
            })
            ->where(function ($query): void {
                $query->whereDoesntHave('ticket')
                    ->orWhereHas('ticket', fn ($ticket) => $ticket->whereNull('checked_in_at'));
            })
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(5);
    }

    /**
     * Booking yang tiketnya sudah check-in dan belum check-out. Dipakai tabel
     * "Ruangan sedang berjalan" di halaman Check-in web **dan** endpoint mobile,
     * supaya isi keduanya tidak mungkin berbeda.
     */
    private function runningQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return $this->branch->scope(Booking::query())
            ->with(['room', 'user', 'ticket'])
            ->whereHas('ticket', function ($query): void {
                $query->whereNotNull('checked_in_at')->whereNull('checked_out_at');
            })
            ->orderByDesc('booking_date')
            ->orderBy('start_time');
    }

    /** Endpoint mobile: ruangan yang sedang berjalan (kolom sama dengan tabel web). */
    public function running(): JsonResponse
    {
        Gate::authorize('viewAny', Booking::class);

        return response()->json([
            'success' => true,
            'data' => $this->runningQuery()->get()->map(fn (Booking $booking) => [
                'ticket_id' => $booking->ticket?->id,
                'booking_code' => $booking->booking_code,
                'customer' => $booking->user?->name,
                'room' => $booking->room?->name,
                'booking_date' => $booking->booking_date?->toDateString(),
                'start_time' => substr((string) $booking->start_time, 0, 5),
                'end_time' => substr((string) $booking->end_time, 0, 5),
                'checked_in_at' => optional($booking->ticket?->checked_in_at)->format('H:i'),
            ])->values(),
        ]);
    }

    /** Endpoint mobile: daftar booking yang menunggu scan. */
    public function ready(): JsonResponse
    {
        Gate::authorize('viewAny', Booking::class);

        if ($this->branch->isAllBranches()) {
            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'Pilih cabang untuk melihat tiket yang menunggu check-in.',
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $this->readyQuery()->get()->map(fn (Booking $booking) => [
                'id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'customer' => $booking->user?->name,
                'room' => $booking->room?->name,
                'booking_date' => $booking->booking_date?->toDateString(),
                'start_time' => substr((string) $booking->start_time, 0, 5),
                'payment_status' => $booking->transaction?->payment_status,
            ])->values(),
        ]);
    }

    private function autoCheckOutExpired(): void
    {
        app(\App\Services\AutoCheckOut::class)->run($this->branch);
    }

    public function lookup(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Booking::class);

        if ($this->branch->isAllBranches()) {
            return $this->allBranchesScanResponse();
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100'],
        ]);

        $code = $this->normalizeCode($validated['code']);
        $booking = Booking::query()
            ->with(['user', 'room', 'transaction', 'ticket'])
            ->where('booking_code', $code)
            ->first();

        if ($booking !== null && ! $this->branch->allows($booking->branch_id)) {
            return response()->json([
                'success' => false,
                'message' => $this->otherBranchMessage($booking),
            ], 422);
        }

        if ($booking === null) {
            return response()->json([
                'success' => false,
                'message' => 'Booking tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'booking' => $this->bookingPayload($booking),
        ]);
    }

    public function checkIn(Request $request, Booking $booking): JsonResponse
    {
        if ($this->branch->isAllBranches()) {
            return $this->allBranchesScanResponse();
        }

        if (! $this->branch->allows($booking->branch_id)) {
            return response()->json([
                'success' => false,
                'message' => $this->otherBranchMessage($booking),
            ], 422);
        }

        Gate::authorize('update', $booking);

        $opensAt = $this->checkInOpensAt($booking);
        if ($opensAt !== null && now()->lessThan($opensAt)) {
            return response()->json([
                'success' => false,
                'message' => $this->tooEarlyMessage($opensAt),
            ], 422);
        }

        DB::transaction(function () use ($booking, $request): void {
            $locked = Booking::query()
                ->lockForUpdate()
                ->with(['transaction', 'ticket'])
                ->findOrFail($booking->id);

            // Tiket yang belum lunas tidak boleh dipindai, kecuali admin sudah
            // memberikan izin khusus (mis. pelanggan membayar tunai di kasir).
            if ($locked->transaction?->payment_status !== 'paid' && $locked->scan_override_at === null) {
                if (! $request->boolean('allow_unpaid')) {
                    throw new HttpResponseException(response()->json([
                        'success' => false,
                        'message' => 'Booking belum dibayar. Konfirmasi pembayaran atau minta admin mengizinkan scan.',
                    ], 422));
                }

                // Satu permintaan: izin scan + check-in sekaligus agar tidak menunggu dua request.
                $locked->update([
                    'scan_override_at' => now(),
                    'scan_override_by' => auth()->id(),
                ]);
                ActivityLogger::log('scan.allow', "Izin scan diberikan untuk {$locked->booking_code}.", $locked);
            }

            // Cek "sudah terpakai" lebih dulu: tiket yang sudah dipindai bisa saja
            // bookingnya sudah berstatus completed (auto check-out), dan tetap harus
            // dijawab "Tiket sudah terpakai", bukan "tidak dapat check-in".
            if ($locked->ticket?->checked_in_at !== null) {
                throw new HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'Tiket sudah terpakai.',
                ], 422));
            }

            if (!in_array($locked->status, ['pending', 'confirmed'], true)) {
                throw new HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'Booking tidak dapat check-in (status tidak aktif).',
                ], 422));
            }

            if ($locked->ticket === null) {
                $locked->ticket()->create([
                    'status' => 'paid',
                    'checked_in_at' => now(),
                ]);
            } else {
                $locked->ticket->update(['checked_in_at' => now()]);
            }

            if ($locked->status === 'pending') {
                $locked->update(['status' => 'confirmed']);
            }

            Log::info('Booking checked in by admin', [
                'booking_id' => $locked->id,
                'booking_code' => $locked->booking_code,
                'admin_id' => auth()->id(),
            ]);
        });

        ActivityLogger::log('checkin', "Check-in {$booking->booking_code} ({$booking->room?->name}).", $booking);

        // refresh() supaya status booking dan izin scan yang baru diubah di dalam
        // transaksi ikut tampil di respons (aplikasi mobile memakai payload ini
        // untuk memperbarui layar).
        $booking = $booking->refresh()->load(['user', 'room', 'transaction', 'ticket']);
        try {
            broadcast(new BookingUpdated($booking))->toOthers();
            broadcast(new TicketCheckedIn($booking->ticket))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Check-in broadcast skipped: '.$e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Check-in berhasil.',
            'booking' => $this->bookingPayload($booking),
        ]);
    }

    /** Check-in baru boleh dilakukan sekian menit sebelum jam mulai. */
    private function checkInOpensAt(Booking $booking): ?Carbon
    {
        if ($booking->booking_date === null) {
            return null;
        }

        $startTime = substr((string) $booking->start_time, 0, 5);
        if ($startTime === '') {
            return null;
        }

        return Carbon::createFromFormat(
            'Y-m-d H:i',
            $booking->booking_date->toDateString().' '.$startTime
        )->subMinutes((int) config('booking.check_in_lead_minutes', 30));
    }

    private function tooEarlyMessage(Carbon $opensAt): string
    {
        return 'Check-in dibuka '.config('booking.check_in_lead_minutes', 30)
            .' menit sebelum jam mulai, yaitu '.$opensAt->format('H:i').'.';
    }

    private function otherBranchMessage(Booking $booking): string
    {
        $name = $booking->branch?->name ?? 'cabang lain';

        return 'Tiket ini milik '.$name.'. Scan di cabang tersebut.';
    }

    private function normalizeCode(string $code): string
    {
        $code = trim($code);
        if (str_starts_with($code, 'BOOKPLAY:')) {
            $code = trim(substr($code, strlen('BOOKPLAY:')));
        }

        return $code;
    }

    /** Admin mengizinkan scan untuk booking yang belum lunas (mis. bayar di kasir). */
    public function allowScan(Booking $booking): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        Gate::authorize('update', $booking);

        if ($this->branch->isAllBranches()) {
            return $this->allBranchesScanResponse();
        }

        if (! $this->branch->allows($booking->branch_id)) {
            return $this->scanPermissionResponse($booking, false, $this->otherBranchMessage($booking), 422);
        }

        $booking->update([
            'scan_override_at' => now(),
            'scan_override_by' => auth()->id(),
        ]);

        Log::info('Admin allowed unpaid ticket scan', [
            'booking_id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'admin_id' => auth()->id(),
        ]);

        ActivityLogger::log('scan.allow', "Izin scan diberikan untuk {$booking->booking_code}.", $booking);

        return $this->scanPermissionResponse($booking, true, 'Scan diizinkan. Tiket bisa langsung dipindai.', 200);
    }

    /** Cabut izin scan sebelum tiket benar-benar dipindai. */
    public function revokeScan(Booking $booking): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        Gate::authorize('update', $booking);

        if ($this->branch->isAllBranches()) {
            return $this->allBranchesScanResponse();
        }

        if (! $this->branch->allows($booking->branch_id)) {
            return $this->scanPermissionResponse($booking, false, $this->otherBranchMessage($booking), 422);
        }

        if ($booking->ticket?->checked_in_at !== null) {
            return $this->scanPermissionResponse($booking, false, 'Tiket sudah dipindai, izin tidak bisa dicabut.', 422);
        }

        $booking->update(['scan_override_at' => null, 'scan_override_by' => null]);
        ActivityLogger::log('scan.revoke', "Izin scan dicabut untuk {$booking->booking_code}.", $booking);

        return $this->scanPermissionResponse($booking, true, 'Izin scan dicabut. Tiket kembali menunggu pembayaran.', 200);
    }

    private function allBranchesScanResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Pilih salah satu cabang di menu atas sebelum melakukan check-in.',
        ], 422);
    }

    private function scanPermissionResponse(Booking $booking, bool $ok, string $message, int $status): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        if (request()->isJson() || request()->ajax() || request()->expectsJson()) {
            return response()->json(['success' => $ok, 'message' => $message], $status);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }

    private function bookingPayload(Booking $booking): array
    {
        $ticket = $booking->ticket;
        $opensAt = $this->checkInOpensAt($booking);
        $isEarly = $opensAt !== null && now()->lessThan($opensAt);

        return [
            'id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'customer' => $booking->user?->name,
            'room' => $booking->room?->name,
            'booking_date' => $booking->booking_date?->toDateString(),
            'start_time' => substr((string) $booking->start_time, 0, 5),
            'end_time' => substr((string) $booking->end_time, 0, 5),
            'duration_hours' => $booking->duration_hours,
            'status' => $booking->status,
            'payment_status' => $booking->transaction?->payment_status,
            'can_scan_unpaid' => $booking->scan_override_at !== null,
            'scan_override_at' => optional($booking->scan_override_at)->toIso8601String(),
            'ticket_id' => $ticket?->id,
            'checked_in_at' => optional($ticket?->checked_in_at)->toIso8601String(),
            'already_used' => $ticket?->checked_in_at !== null,
            'used_message' => $ticket?->checked_in_at !== null ? 'Tiket sudah terpakai.' : null,
            'can_check_in' => ($booking->transaction?->payment_status === 'paid' || $booking->scan_override_at !== null)
                && in_array($booking->status, ['pending', 'confirmed'], true)
                && $ticket?->checked_in_at === null
                && ! $isEarly,
            'check_in_opens_at' => $opensAt?->toIso8601String(),
            'check_in_too_early' => $isEarly,
            'check_in_message' => $isEarly && $opensAt !== null ? $this->tooEarlyMessage($opensAt) : null,
        ];
    }
}