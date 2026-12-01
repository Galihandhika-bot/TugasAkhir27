@extends('layouts.admin')
@section('title', 'Transaksi')
@section('breadcrumb_eyebrow', 'Operasional · Transaksi')

@section('content')
    @php
        $hasFilter = request()->hasAny(['search', 'payment_status', 'payment_method', 'start_date', 'end_date']);
        $tone = fn (?string $status) => match ($status) {
            'paid' => 'success',
            'pending' => 'warning',
            'failed', 'expired' => 'danger',
            'refunded' => 'info',
            default => 'neutral',
        };
        $labels = ['pending' => 'Belum dibayar', 'paid' => 'Lunas', 'failed' => 'Gagal', 'refunded' => 'Dikembalikan', 'expired' => 'Kedaluwarsa'];
    @endphp

    <x-page-header
        title="Transaksi"
        subtitle="Rekonsiliasi pembayaran Midtrans dan pembayaran tunai di tempat."
        :breadcrumb="['Operasional' => null, 'Transaksi' => null]"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.reports.index') }}" variant="secondary" size="sm">
                <x-icon name="bar-chart" class="size-4" />
                Laporan
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    @if ($mismatchCount > 0)
        <div class="mb-4 flex items-start gap-2 rounded-md border border-error/25 bg-error-light px-4 py-3 text-sm text-error" role="alert">
            <x-icon name="alert" class="mt-0.5 size-4 shrink-0" />
            <p>
                <span class="font-semibold">{{ $mismatchCount }} transaksi</span> memiliki selisih nominal antara transaksi dan booking.
                Periksa baris yang ditandai sebelum menutup laporan harian.
            </p>
        </div>
    @endif

    <form method="get" class="mb-4 flex flex-wrap items-end gap-2">
        <div class="min-w-[220px] flex-1">
            <label for="filter-search" class="mb-1.5 block text-xs font-medium text-text-secondary">Cari</label>
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-text-tertiary" />
                <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Kode booking atau nama pelanggan"
                       class="w-full rounded-md border border-border-strong bg-surface py-2 pl-9 pr-3 text-sm placeholder:text-text-tertiary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
            </div>
        </div>

        <div class="w-40">
            <label for="filter-payment-status" class="mb-1.5 block text-xs font-medium text-text-secondary">Status pembayaran</label>
            <select id="filter-payment-status" name="payment_status" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                <option value="">Semua</option>
                @foreach ($labels as $value => $label)
                    <option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-40">
            <label for="filter-payment-method" class="mb-1.5 block text-xs font-medium text-text-secondary">Metode bayar</label>
            <select id="filter-payment-method" name="payment_method" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                <option value="">Semua</option>
                <option value="cash_at_counter" @selected(request('payment_method') === 'cash_at_counter')>Tunai di tempat</option>
                <option value="midtrans" @selected(request('payment_method') === 'midtrans')>Midtrans</option>
            </select>
        </div>

        <div class="w-40">
            <label for="filter-start" class="mb-1.5 block text-xs font-medium text-text-secondary">Dari tanggal</label>
            <input id="filter-start" type="date" name="start_date" value="{{ request('start_date') }}"
                   class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
        </div>

        <div class="w-40">
            <label for="filter-end" class="mb-1.5 block text-xs font-medium text-text-secondary">Sampai</label>
            <input id="filter-end" type="date" name="end_date" value="{{ request('end_date') }}"
                   class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
        </div>

        <x-app-button type="submit" variant="secondary">
            <x-icon name="filter" class="size-4" />
            Terapkan filter
        </x-app-button>

        @if ($hasFilter)
            <x-app-button href="{{ route('admin.transactions.index') }}" variant="ghost">Reset</x-app-button>
        @endif
    </form>

    @if (($isSuperAdmin ?? false) && ($branchFinance ?? collect())->isNotEmpty())
        <x-card class="mb-5" title="Laporan keuangan per cabang" subtitle="Mengikuti pencarian dan filter di atas" :padding="false">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                        <tr>
                            <th class="px-5 py-2.5 font-medium">Cabang</th>
                            <th class="px-3 py-2.5 text-right font-medium">Transaksi</th>
                            <th class="px-3 py-2.5 text-right font-medium">Lunas</th>
                            <th class="px-3 py-2.5 text-right font-medium">Menunggu</th>
                            <th class="px-5 py-2.5 text-right font-medium">Total lunas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($branchFinance as $row)
                            <tr class="hover:bg-surface-sunken/40">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-text-primary">{{ $row['branch']->name }}</p>
                                    <p class="mt-0.5 text-xs text-text-muted">{{ $row['branch']->code }}</p>
                                </td>
                                <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $row['count'] }}</td>
                                <td class="tnum px-3 py-3 text-right text-text-secondary">Rp{{ number_format($row['paid'], 0, ',', '.') }}</td>
                                <td class="tnum px-3 py-3 text-right text-text-secondary">Rp{{ number_format($row['pending'], 0, ',', '.') }}</td>
                                <td class="tnum px-5 py-3 text-right font-medium text-text-primary">Rp{{ number_format($row['paid'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-border-strong bg-surface-sunken/60">
                        <tr>
                            <td class="px-5 py-3 font-semibold text-text-primary">Total keseluruhan</td>
                            <td class="tnum px-3 py-3 text-right font-semibold">{{ $branchFinance->sum('count') }}</td>
                            <td class="tnum px-3 py-3 text-right font-semibold">Rp{{ number_format($branchFinance->sum('paid'), 0, ',', '.') }}</td>
                            <td class="tnum px-3 py-3 text-right font-semibold">Rp{{ number_format($branchFinance->sum('pending'), 0, ',', '.') }}</td>
                            <td class="tnum px-5 py-3 text-right font-semibold">Rp{{ number_format($branchFinance->sum('paid'), 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>
    @endif

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Booking</th>
                        @if ($isSuperAdmin ?? false)
                            <th class="px-3 py-2.5 font-medium">Cabang</th>
                        @endif
                        <th class="px-3 py-2.5 font-medium">Pelanggan</th>
                        <th class="px-3 py-2.5 font-medium">Ruangan</th>
                        <th class="px-3 py-2.5 text-right font-medium">Nilai booking</th>
                        <th class="px-3 py-2.5 text-right font-medium">Dibayar</th>
                        <th class="px-3 py-2.5 font-medium">Metode</th>
                        <th class="px-3 py-2.5 font-medium">Status</th>
                        <th class="px-3 py-2.5 font-medium">Tanggal bayar</th>
                        <th class="px-5 py-2.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody id="transactions-table-body" class="divide-y divide-border-subtle">
                    @forelse ($transactions as $transaction)
                        @php
                            $mismatch = $transaction->amount !== ($transaction->booking->total_amount ?? 0);
                        @endphp
                        <tr id="transaction-{{ $transaction->booking->booking_code }}"
                            class="transition-colors duration-150 hover:bg-surface-sunken/60 {{ $mismatch ? 'bg-error-light/40' : '' }}">
                            <td class="px-5 py-3">
                                <a href="{{ route('admin.transactions.show', $transaction) }}" class="font-medium text-text-primary hover:text-secondary hover:underline">
                                    {{ $transaction->booking->booking_code }}
                                </a>
                                <p class="tnum text-xs text-text-muted">{{ $transaction->booking->booking_date?->format('d M Y') ?? '—' }}</p>
                            </td>
                            @if ($isSuperAdmin ?? false)
                                <td class="whitespace-nowrap px-3 py-3 text-text-secondary">{{ $transaction->booking->branch?->name ?? '—' }}</td>
                            @endif
                            <td class="max-w-[180px] px-3 py-3">
                                <p class="truncate text-text-primary">{{ $transaction->booking->user?->name ?? '—' }}</p>
                                <p class="truncate text-xs text-text-muted">{{ $transaction->booking->user?->email ?? '—' }}</p>
                            </td>
                            <td class="px-3 py-3 text-text-secondary">{{ $transaction->booking->room?->name ?? '—' }}</td>
                            <td class="tnum whitespace-nowrap px-3 py-3 text-right text-text-secondary">Rp{{ number_format($transaction->booking->total_amount, 0, ',', '.') }}</td>
                            <td class="tnum whitespace-nowrap px-3 py-3 text-right font-medium {{ $mismatch ? 'text-error' : 'text-text-primary' }}">
                                Rp{{ number_format($transaction->amount, 0, ',', '.') }}
                                @if ($mismatch)
                                    <span class="block text-[11px] font-normal">selisih Rp{{ number_format(abs($transaction->amount - $transaction->booking->total_amount), 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-text-secondary">{{ $transaction->payment_method === 'cash_at_counter' ? 'Tunai' : ucfirst($transaction->payment_method) }}</td>
                            <td class="px-3 py-3">
                                <x-badge :variant="$tone($transaction->payment_status)">{{ $labels[$transaction->payment_status] ?? $transaction->payment_status }}</x-badge>
                            </td>
                            <td class="tnum whitespace-nowrap px-3 py-3 text-text-secondary">{{ $transaction->paid_at?->format('d M Y, H:i') ?? '—' }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($transaction->payment_status === 'pending')
                                        <form method="post" action="{{ route('admin.transactions.status', $transaction) }}" onsubmit="return confirm('Tandai transaksi {{ $transaction->booking->booking_code }} sebagai lunas?')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="payment_status" value="paid">
                                            <input type="hidden" name="payment_method" value="{{ $transaction->payment_method }}">
                                            <button type="submit" class="rounded-md border border-success/30 bg-success-light px-2 py-1 text-xs font-medium text-success transition-colors hover:bg-success hover:text-white">
                                                Tandai lunas
                                            </button>
                                        </form>
                                    @endif
                                    <x-app-button href="{{ route('admin.transactions.show', $transaction) }}" variant="ghost" size="sm">
                                        <x-icon name="eye" class="size-4" />
                                        Detail
                                    </x-app-button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($isSuperAdmin ?? false) ? 10 : 9 }}" class="px-5 py-10">
                                <x-empty-state
                                    icon="wallet"
                                    title="{{ $hasFilter ? 'Tidak ada transaksi yang cocok' : 'Belum ada transaksi' }}"
                                    description="{{ $hasFilter ? 'Ubah rentang tanggal atau status pembayaran.' : 'Transaksi muncul setelah pelanggan menyelesaikan pembayaran.' }}"
                                >
                                    <x-slot:action>
                                        @if ($hasFilter)
                                            <x-app-button href="{{ route('admin.transactions.index') }}" variant="secondary" size="sm">Reset filter</x-app-button>
                                        @endif
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="border-t border-border-subtle px-5 py-3">{{ $transactions->links() }}</div>
        @endif
    </x-card>

    @push('scripts')
    <script>
        if (window.BookPlayEcho) {
            window.BookPlayEcho.private('channel.admin.transactions')
                .listen('.transaction.updated', (event) => {
                    window.PlayBookToast?.show('Transaksi ' + event.booking_code + ' diperbarui: ' + event.payment_status, 'info');
                    window.location.reload();
                });

            window.BookPlayEcho.private('channel.admin.bookings')
                .listen('.booking.created', () => window.location.reload());
        }
    </script>
    @endpush
@endsection
