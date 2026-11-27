<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Events\TransactionUpdated;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Transaction::class);

        $transactions = Transaction::query()
            ->with(['booking.user', 'booking.room'])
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
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('paid_at', '<=', $request->string('end_date')))
            ->latest()->paginate(20)->withQueryString();

        $mismatchCount = $transactions->getCollection()->filter(function ($t): bool {
            return $t->amount !== ($t->booking->total_amount ?? 0);
        })->count();

        return view('admin.transactions.index', compact('transactions', 'mismatchCount'));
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
                'paid_at' => $validated['payment_status'] === 'paid' && $previousStatus !== 'paid' ? now() : null,
            ]);

            if ($validated['payment_status'] === 'paid') {
                $locked->booking()->updateOrCreate([], ['status' => 'confirmed']);
                $locked->booking()->ticket()->updateOrCreate([], ['status' => 'paid']);
            }

            Log::info('Transaction payment status reconciled by admin', [
                'transaction_id' => $locked->id,
                'booking_code' => $locked->booking->booking_code,
                'previous_status' => $previousStatus,
                'new_status' => $validated['payment_status'],
                'admin_id' => auth()->id(),
            ]);
        });

        $locked->load(['booking.user', 'booking.room']);
        try {
            broadcast(new TransactionUpdated($locked))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Transaction broadcast skipped: '.$e->getMessage());
        }

        return back()->with('success', 'Status pembayaran diperbarui.');
    }
}
