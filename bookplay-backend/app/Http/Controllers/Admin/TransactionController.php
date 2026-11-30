<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Events\TransactionUpdated;
use App\Mail\BranchNotificationMail;
use App\Models\Transaction;
use App\Support\ActivityLogger;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private readonly BranchContext $branch)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Transaction::class);

        $transactions = $this->filteredQuery($request)
            ->with(['booking.user', 'booking.room', 'booking.branch'])
            ->latest()->paginate(20)->withQueryString();

        $mismatchCount = $transactions->getCollection()->filter(function ($t): bool {
            return $t->amount !== ($t->booking->total_amount ?? 0);
        })->count();

        // Ringkasan uang per cabang untuk super admin (mengikuti filter yang aktif).
        $branchFinance = $this->branch->isSuperAdmin()
            ? $this->branchFinance($request)
            : collect();

        return view('admin.transactions.index', compact('transactions', 'mismatchCount', 'branchFinance'));
    }

    /** Filter daftar transaksi yang dipakai baik oleh tabel maupun ringkasan per cabang. */
    private function filteredQuery(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return $this->branch->scopeRelation(Transaction::query(), 'booking')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->string('search');
                $query->where(function ($q) use ($search): void {
                    $q->whereHas('booking', function ($bq) use ($search): void {
                        $bq->where('booking_code', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($uq) use ($search): void {
                                $uq->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                    });
                });
            })
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->string('payment_method')))
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('paid_at', '>=', $request->string('start_date')))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('paid_at', '<=', $request->string('end_date')));
    }

    /** @return \Illuminate\Support\Collection<int, array{branch: \App\Models\Branch, count: int, paid: int, pending: int}> */
    private function branchFinance(Request $request): \Illuminate\Support\Collection
    {
        $rows = $this->filteredQuery($request)
            ->join('bookings', 'bookings.id', '=', 'transactions.booking_id')
            ->groupBy('bookings.branch_id')
            ->selectRaw('bookings.branch_id as branch_id, count(*) as total, sum(case when transactions.payment_status = ? then transactions.amount else 0 end) as paid, sum(case when transactions.payment_status = ? then transactions.amount else 0 end) as pending', ['paid', 'pending'])
            ->get()
            ->keyBy('branch_id');

        return \App\Models\Branch::query()->orderBy('name')->get()->map(fn ($branch): array => [
            'branch' => $branch,
            'count' => (int) ($rows[$branch->id]->total ?? 0),
            'paid' => (int) ($rows[$branch->id]->paid ?? 0),
            'pending' => (int) ($rows[$branch->id]->pending ?? 0),
        ]);
    }

    public function show(Transaction $transaction): View
    {
        Gate::authorize('view', $transaction);

        $transaction->load(['booking.user', 'booking.room', 'booking.items', 'booking.transaction', 'booking.ticket']);

        return view('admin.transactions.show', compact('transaction'));
    }

    public function updateStatus(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        $validated = $request->validate([
            'payment_status' => ['required', 'in:pending,paid,failed,refunded,expired'],
            'payment_method' => ['required', 'string', 'max:50'],
        ]);

        $previousStatus = $transaction->payment_status;

        DB::transaction(function () use ($transaction, $validated, $previousStatus): void {
            $locked = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);
            $locked->update([
                'payment_status' => $validated['payment_status'],
                'payment_method' => $validated['payment_method'],
                // Jangan hapus waktu bayar saat admin menyimpan ulang status yang sama.
                'paid_at' => $validated['payment_status'] !== 'paid'
                    ? null
                    : ($previousStatus !== 'paid' ? now() : $locked->paid_at),
            ]);

            if ($validated['payment_status'] === 'paid') {
                $booking = $locked->booking()->first();
                $booking?->update(['status' => 'confirmed']);
                $booking?->ticket()->updateOrCreate([], ['status' => 'paid']);
            }

            Log::info('Transaction payment status reconciled by admin', [
                'transaction_id' => $locked->id,
                'booking_code' => $locked->booking->booking_code,
                'previous_status' => $previousStatus,
                'new_status' => $validated['payment_status'],
                'admin_id' => auth()->id(),
            ]);
        });

        ActivityLogger::log('payment.update', "Status pembayaran {$transaction->booking?->booking_code} diubah menjadi {$validated['payment_status']}.", $transaction, [
            'previous' => $previousStatus,
            'new' => $validated['payment_status'],
        ]);

        $transaction->refresh()->load(['booking.user', 'booking.room', 'booking.branch']);

        if ($validated['payment_status'] === 'paid' && $previousStatus !== 'paid') {
            $this->notifyBranchEmail($transaction);
        }

        try {
            broadcast(new TransactionUpdated($transaction))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Transaction broadcast skipped: '.$e->getMessage());
        }

        return back()->with('success', 'Status pembayaran diperbarui.');
    }

    /**
     * Pemberitahuan booking lunas ke email notifikasi cabang (bila diisi).
     */
    private function notifyBranchEmail(Transaction $transaction): void
    {
        $booking = $transaction->booking;
        $to = trim((string) $booking?->branch?->email);

        if ($to === '') {
            return;
        }

        try {
            Mail::to($to)->send(new BranchNotificationMail(
                "PlayBook — Booking lunas {$booking->booking_code}",
                "Booking baru sudah lunas di {$booking->branch->name}.\n\n".
                "Kode booking : {$booking->booking_code}\n".
                "Pelanggan    : ".($booking->user?->name ?? '-')."\n".
                "Ruangan      : ".($booking->room?->name ?? '-')."\n".
                'Jadwal       : '.$booking->booking_date?->format('d M Y').' '.substr((string) $booking->start_time, 0, 5).' - '.substr((string) $booking->end_time, 0, 5)."\n".
                'Metode bayar : '.$transaction->payment_method."\n".
                'Total        : Rp'.number_format((int) $booking->total_amount, 0, ',', '.')."\n\n".
                'Buka admin PlayBook untuk detail dan check-in.',
                $to
            ));
        } catch (\Throwable $e) {
            Log::warning('Branch notification email skipped: '.$e->getMessage());
        }
    }
}
