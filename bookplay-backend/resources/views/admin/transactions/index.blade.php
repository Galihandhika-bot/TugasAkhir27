@extends('layouts.admin')
@section('title', 'Transaksi')
@section('content')
<div class="mb-6">
    <p class="text-sm text-text-muted">Rekonsiliasi pembayaran dan verifikasi transaksi</p>
    <h2 class="text-2xl font-bold sm:text-3xl">Transaksi</h2>
</div>

@if ($mismatchCount > 0)
    <div class="mb-4 rounded-lg border border-error/30 bg-error/5 p-3 text-sm text-error" role="alert">
        <p class="font-semibold">{{ $mismatchCount }} transaksi memiliki selisih nominal antara transaksi dan booking.</p>
    </div>
@endif

<form method="get" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-border bg-surface p-4 shadow-sm">
    <div class="min-w-[200px] flex-1">
        <label for="filter-search" class="mb-1 block text-xs font-medium uppercase text-text-muted">Cari</label>
        <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Kode booking atau nama pelanggan" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <div class="min-w-[180px] flex-1">
        <label for="filter-payment-status" class="mb-1 block text-xs font-medium uppercase text-text-muted">Status pembayaran</label>
        <select id="filter-payment-status" name="payment_status" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">Semua</option>
            @foreach (['pending', 'paid', 'failed', 'refunded', 'expired'] as $s)
                <option value="{{ $s }}" @selected(request('payment_status') === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>
    <div class="min-w-[180px] flex-1">
        <label for="filter-payment-method" class="mb-1 block text-xs font-medium uppercase text-text-muted">Metode</label>
        <select id="filter-payment-method" name="payment_method" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">Semua metode</option>
            <option value="cash_at_counter" @selected(request('payment_method') === 'cash_at_counter')">Cash di tempat</option>
            <option value="midtrans" @selected(request('payment_method') === 'midtrans')">Midtrans</option>
        </select>
    </div>
    <div class="min-w-[180px] flex-1">
        <label for="filter-start" class="mb-1 block text-xs font-medium uppercase text-text-muted">Tanggal bayar awal</label>
        <input id="filter-start" type="date" name="start_date" value="{{ request('start_date') }}" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <div class="min-w-[180px] flex-1">
        <label for="filter-end" class="mb-1 block text-xs font-medium uppercase text-text-muted">Tanggal bayar akhir</label>
        <input id="filter-end" type="date" name="end_date" value="{{ request('end_date') }}" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <x-app-button type="submit">
        <x-icon name="filter" class="size-4" />
        Filter
    </x-app-button>
    @if (request()->hasAny(['search', 'payment_status', 'payment_method', 'start_date', 'end_date']))
        <x-app-button href="{{ route('admin.transactions.index') }}" variant="ghost">Reset</x-app-button>
    @endif
</form>

<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
    <table class="w-full min-w-[900px] text-left text-sm">
        <thead class="bg-surface-variant text-xs uppercase text-text-muted">
            <tr>
                <th class="p-3">Kode booking</th>
                <th class="p-3">Pelanggan</th>
                <th class="p-3">Ruangan</th>
                <th class="p-3">Tanggal booking</th>
                <th class="p-3 text-right">Jumlah booking</th>
                <th class="p-3 text-right">Jumlah transaksi</th>
                <th class="p-3">Metode</th>
                <th class="p-3">Status</th>
                <th class="p-3">Tanggal bayar</th>
                <th class="p-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody id="transactions-table-body">
            @forelse ($transactions as $transaction)
                <?php $mismatch = $transaction->amount !== ($transaction->booking->total_amount ?? 0); ?>
                <tr id="transaction-{{ $transaction->booking->booking_code }}" class="border-t border-border transition-colors hover:bg-surface-variant {{ $mismatch ? 'border-l-4 border-error' : '' }}">
                    <td class="p-3 font-medium">{{ $transaction->booking->booking_code }}</td>
                    <td class="p-3">
                        {{ $transaction->booking->user?->name ?? '-' }}<br>
                        <span class="text-xs text-text-muted">{{ $transaction->booking->user?->email ?? '-' }}</span>
                    </td>
                    <td class="p-3">{{ $transaction->booking->room?->name ?? '-' }}</td>
                    <td class="p-3">{{ $transaction->booking->booking_date?->format('Y-m-d') }}</td>
                    <td class="p-3 text-right">Rp{{ number_format($transaction->booking->total_amount, 0, ',', '.') }}</td>
                    <td class="p-3 text-right font-medium {{ $mismatch ? 'text-error' : '' }}">Rp{{ number_format($transaction->amount, 0, ',', '.') }}</td>
                    <td class="p-3">{{ ucfirst($transaction->payment_method) }}</td>
                    <td class="p-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium
                            {{ $transaction->payment_status === 'paid' ? 'bg-success/10 text-success' : ($transaction->payment_status === 'pending' ? 'bg-warning/10 text-warning' : 'bg-error/10 text-error') }}">
                            {{ ucfirst($transaction->payment_status) }}
                        </span>
                    </td>
                    <td class="p-3">{{ $transaction->paid_at?->format('Y-m-d H:i') ?? '-' }}</td>
                    <td class="p-3 text-right">
                        <x-app-button href="{{ route('admin.transactions.show', $transaction) }}" variant="secondary" size="sm">
                            <x-icon name="eye" class="size-4" />
                            Detail
                        </x-app-button>
                        @if ($transaction->payment_status === 'pending')
                            <form method="post" action="{{ route('admin.transactions.status', $transaction) }}" class="inline" onsubmit="return confirm('Tandai sebagai lunas?')">
                                @csrf
                                @method('PATCH')
                                <input name="payment_status" value="paid">
                                <input name="payment_method" value="{{ $transaction->payment_method }}">
                                <x-app-button type="submit" variant="success" size="sm" class="ml-1">
                                    <x-icon name="check" class="size-4" />
                                    Lunas
                                </x-app-button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="p-3 text-center text-text-muted">Tidak ada transaksi yang cocok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-border p-4">{{ $transactions->links() }}</div>
</div>

<script>
    if (window.BookPlayEcho) {
        window.BookPlayEcho.private('channel.admin.transactions')
            .listen('.transaction.updated', (event) => {
                const rowId = 'transaction-' + event.booking_code;
                const row = document.getElementById(rowId);
                if (row) {
                    const statusCell = row.querySelector('td:nth-child(8)');
                    if (statusCell) {
                        statusCell.innerHTML = `
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium
                                ${event.payment_status === 'paid' ? 'bg-success/10 text-success' : (event.payment_status === 'pending' ? 'bg-warning/10 text-warning' : 'bg-error/10 text-error')}">
                                ${event.payment_status.charAt(0).toUpperCase() + event.payment_status.slice(1)}
                            </span>
                        `;
                    }
                }
                window.PlayBookToast?.show('Transaksi ${event.booking_code} diupdate: ${event.payment_status}', 'info');
            });
        window.BookPlayEcho.private('channel.admin.bookings')
            .listen('.booking.created', () => {
                window.location.reload();
            });
    }
</script>
@endsection
