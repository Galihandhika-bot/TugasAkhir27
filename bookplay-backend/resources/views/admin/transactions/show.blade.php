@extends('layouts.admin')
@section('title', 'Transaksi '.$transaction->booking->booking_code)
@section('breadcrumb_eyebrow', 'Operasional · Transaksi')

@section('content')
    @php
        $booking = $transaction->booking;
        $ticket = $booking->ticket;
        $mismatch = $transaction->amount !== $booking->total_amount;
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
        :title="$booking->booking_code"
        subtitle="Transaksi {{ $transaction->payment_method === 'cash_at_counter' ? 'tunai di tempat' : 'Midtrans' }}"
        :breadcrumb="['Transaksi' => route('admin.transactions.index'), $booking->booking_code => null]"
        :back="route('admin.transactions.index')"
    >
        <x-slot:actions>
            <x-badge :variant="$tone($transaction->payment_status)">{{ $labels[$transaction->payment_status] ?? $transaction->payment_status }}</x-badge>
            <x-app-button href="{{ route('admin.bookings.show', $booking) }}" variant="secondary" size="sm">
                <x-icon name="calendar-check" class="size-4" />
                Lihat booking
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    @if ($mismatch)
        <div class="mb-4 flex items-start gap-2 rounded-md border border-error/25 bg-error-light px-4 py-3 text-sm text-error" role="alert">
            <x-icon name="alert" class="mt-0.5 size-4 shrink-0" />
            <p>
                Nominal transaksi <span class="tnum font-semibold">Rp{{ number_format($transaction->amount, 0, ',', '.') }}</span>
                berbeda dengan total booking <span class="tnum font-semibold">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</span>.
                Konfirmasi ke kasir sebelum mengubah status.
            </p>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="space-y-5">
            <x-card title="Rincian transaksi">
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    @foreach ([
                        ['Pelanggan', $booking->user?->name ?? '—'],
                        ['Email', $booking->user?->email ?? '—'],
                        ['Room', $booking->room?->name ?? '—'],
                        ['Jadwal', ($booking->booking_date?->format('d M Y') ?? '—').' · '.substr((string) $booking->start_time, 0, 5).'–'.substr((string) $booking->end_time, 0, 5)],
                        ['Metode', $transaction->payment_method === 'cash_at_counter' ? 'Tunai di tempat' : ucfirst($transaction->payment_method)],
                        ['Dibayar pada', $transaction->paid_at?->format('d M Y, H:i') ?? 'Belum dibayar'],
                        ['Dibuat', $transaction->created_at?->format('d M Y, H:i') ?? '—'],
                        ['Struk terkirim', $transaction->receipt_sent_at?->format('d M Y, H:i') ?? 'Belum dikirim'],
                    ] as [$label, $value])
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-text-muted">{{ $label }}</dt>
                            <dd class="mt-1 font-medium text-text-primary">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="mt-5 grid gap-3 border-t border-border-subtle pt-4 sm:grid-cols-3">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-text-muted">Total booking</p>
                        <p class="tnum mt-1 text-lg font-semibold">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-text-muted">Nominal transaksi</p>
                        <p class="tnum mt-1 text-lg font-semibold {{ $mismatch ? 'text-error' : '' }}">Rp{{ number_format($transaction->amount, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-text-muted">Selisih</p>
                        <p class="tnum mt-1 text-lg font-semibold {{ $mismatch ? 'text-error' : 'text-success' }}">Rp{{ number_format($transaction->amount - $booking->total_amount, 0, ',', '.') }}</p>
                    </div>
                </div>
            </x-card>

            <x-card title="Item F&B" :padding="false">
                @if ($booking->items->isEmpty())
                    <p class="px-5 py-4 text-sm text-text-muted">Booking ini hanya berisi sewa room.</p>
                @else
                    <ul class="divide-y divide-border-subtle">
                        @foreach ($booking->items as $item)
                            <li class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate text-text-primary">{{ $item->item_name }}</p>
                                    <p class="tnum text-xs text-text-muted">{{ $item->quantity }} × Rp{{ number_format($item->unit_price, 0, ',', '.') }}</p>
                                </div>
                                <span class="tnum font-medium">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        <div class="space-y-5">
            <x-card title="Verifikasi pembayaran">
                <form method="post" action="{{ route('admin.transactions.status', $transaction) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')

                    <x-field name="payment_status" label="Status pembayaran" required>
                        <select id="payment_status" name="payment_status" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                            @foreach ($labels as $value => $label)
                                <option value="{{ $value }}" @selected($transaction->payment_status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-field>

                    <x-field name="payment_method" label="Metode pembayaran" required>
                        <input id="payment_method" name="payment_method" value="{{ $transaction->payment_method }}"
                               class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    </x-field>

                    <x-app-button type="submit" class="w-full">
                        <x-icon name="save" class="size-4" />
                        Simpan perubahan
                    </x-app-button>
                </form>
            </x-card>

            <x-card title="Tiket terkait">
                @if (! $ticket)
                    <p class="text-sm text-text-muted">Tiket dibuat setelah pembayaran lunas.</p>
                @else
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-text-muted">Kode tiket</dt>
                            <dd class="tnum text-text-primary">{{ $ticket->ticket_code ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-text-muted">Status</dt>
                            <dd><x-badge :variant="$tone($ticket->status === 'paid' ? 'paid' : $ticket->status)">{{ ucfirst($ticket->status) }}</x-badge></dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-text-muted">Check-in</dt>
                            <dd class="tnum text-text-primary">{{ $ticket->checked_in_at?->format('d M, H:i') ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-text-muted">Check-out</dt>
                            <dd class="tnum text-text-primary">{{ $ticket->checked_out_at?->format('d M, H:i') ?? '—' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 space-y-2 border-t border-border-subtle pt-4">
                        <x-app-button href="{{ route('admin.tickets.show', $ticket) }}" variant="secondary" class="w-full justify-start">
                            <x-icon name="ticket" class="size-4" />
                            Buka tiket
                        </x-app-button>

                        @if ($ticket->checked_in_at && ! $ticket->checked_out_at)
                            <form id="checkOutForm" action="{{ route('admin.tickets.check-out', $ticket) }}" method="post">
                                @csrf
                                <x-app-button type="submit" variant="danger" class="w-full justify-start">
                                    <x-icon name="logout" class="size-4" />
                                    Check-out pelanggan
                                </x-app-button>
                            </form>
                        @endif
                    </div>
                @endif
            </x-card>
        </div>
    </div>

    @push('scripts')
    <script>
        document.getElementById('checkOutForm')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.target;
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            button.textContent = 'Memproses…';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                });
                const data = await response.json();

                if (!response.ok) {
                    window.PlayBookToast?.show(data.message || 'Check-out gagal.', 'error');
                    button.disabled = false;
                    button.textContent = 'Check-out pelanggan';
                    return;
                }

                window.PlayBookToast?.show(data.message || 'Check-out berhasil.', 'success');
                window.location.reload();
            } catch (error) {
                window.PlayBookToast?.show('Gagal melakukan check-out.', 'error');
                button.disabled = false;
                button.textContent = 'Check-out pelanggan';
            }
        });

        if (window.BookPlayEcho) {
            window.BookPlayEcho.private('channel.admin.transactions')
                .listen('.transaction.updated', (event) => {
                    if (event.booking_code === '{{ $booking->booking_code }}') window.location.reload();
                });
        }
    </script>
    @endpush
@endsection
