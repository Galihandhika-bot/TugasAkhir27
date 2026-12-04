<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\TransactionActions;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly BranchContext $branch,
        private readonly TransactionActions $actions,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Transaction::class);

        $transactions = $this->actions->filteredQuery($request)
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
        return $this->actions->filteredQuery($request);
    }

    /** @return \Illuminate\Support\Collection<int, array{branch: \App\Models\Branch, count: int, paid: int, pending: int}> */
    private function branchFinance(Request $request): \Illuminate\Support\Collection
    {
        $rows = $this->actions->filteredQuery($request)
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

        $this->actions->reconcile($transaction, $validated);

        return back()->with('success', 'Status pembayaran diperbarui.');
    }
}
