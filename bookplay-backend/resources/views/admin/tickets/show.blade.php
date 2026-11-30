@extends('layouts.admin')
@section('title', 'Tiket '.$ticket->ticket_code)
@section('breadcrumb_eyebrow', 'Operasional · Tiket')

@section('content')
    @php
        $booking = $ticket->booking;
        $isLive = $ticket->checked_in_at && ! $ticket->checked_out_at;
        $tone = fn (?string $status) => match ($status) {
            'paid', 'used' => 'success',
            'unpaid' => 'warning',
            'expired', 'cancelled' => 'danger',
            default => 'neutral',
        };
        $qrContent = $ticket->ticket_code ?? $booking->booking_code;
    @endphp

    <x-page-header
        :title="$ticket->ticket_code ?? $booking->booking_code"
        subtitle="Tiket untuk {{ $booking->user?->name ?? 'pelanggan' }} · {{ $booking->room?->name ?? 'room' }}"
        :breadcrumb="['Tiket' => route('admin.tickets.index'), $ticket->ticket_code ?? $booking->booking_code => null]"
        :back="route('admin.tickets.index')"
    >
        <x-slot:actions>
            <x-badge :variant="$tone($ticket->status)">{{ ucfirst($ticket->status) }}</x-badge>
            @if ($isLive)
                <x-badge variant="success">Sesi berjalan</x-badge>
            @endif
            <x-app-button href="{{ route('admin.bookings.show', $booking) }}" variant="secondary" size="sm">
                <x-icon name="calendar-check" class="size-4" />
                Booking
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
        <x-card title="Kode tiket" subtitle="Kode ini dipakai saat check-in.">
                class="print:border-0 print:shadow-none">
            <div class="flex flex-col items-center gap-3 rounded-md border border-border-subtle bg-surface-sunken/50 p-6">
                <span class="grid size-14 place-items-center rounded-full bg-surface text-primary ring-1 ring-border-subtle">
                    <x-icon name="qr-code" class="size-7" />
                </span>
                <p class="tnum text-lg font-semibold tracking-[0.08em] text-text-primary">{{ $qrContent }}</p>
                <p class="text-xs text-text-muted">Pelanggan memindai kode ini di aplikasi.</p>
                <p class="text-[11px] text-text-tertiary">Booking {{ $booking->booking_code }}</p>
            </div>

            <div class="mt-4 grid gap-2 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-text-muted">Jadwal</span>
                    <span class="tnum text-text-primary">{{ $booking->booking_date?->format('d M Y') }} · {{ substr((string) $booking->start_time, 0, 5) }}–{{ substr((string) $booking->end_time, 0, 5) }}</span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-text-muted">Durasi</span>
                    <span class="tnum text-text-primary">{{ $booking->duration_hours }} jam</span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-text-muted">Total</span>
                    <span class="tnum font-medium text-text-primary">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="mt-4 border-t border-border-subtle pt-4 no-print">
                <button type="button" onclick="window.print()"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-md border border-border-strong bg-surface px-3 py-2 text-sm font-medium text-text-primary transition-colors duration-150 hover:bg-surface-sunken focus:outline-none">
                    <x-icon name="printer" class="size-4" />
                    Cetak tiket
                </button>
            </div>
        </x-card>

        <div class="space-y-5">
            <x-card title="Detail tiket">
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    @foreach ([
                        ['Pelanggan', $booking->user?->name ?? '—'],
                        ['Email', $booking->user?->email ?? '—'],
                        ['Cabang', $booking->branch?->name ?? '—'],
                        ['Paket', $booking->bundle?->name ?? '—'],
                        ['Room', $booking->room?->name ?? '—'],
                        ['Pembayaran', ucfirst($booking->transaction?->payment_status ?? 'pending')],
                        ['Metode', ucfirst($booking->transaction?->payment_method ?? '—')],
                        ['Dibayar pada', $booking->transaction?->paid_at?->format('d M Y, H:i') ?? '—'],
                        ['Check-in', $ticket->checked_in_at?->format('d M Y, H:i') ?? 'Belum check-in'],
                        ['Check-out', $ticket->checked_out_at?->format('d M Y, H:i') ?? 'Belum check-out'],
                    ] as [$label, $value])
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-text-muted">{{ $label }}</dt>
                            <dd class="mt-1 font-medium text-text-primary">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-card>

            <x-card title="Tindakan sesi" subtitle="Check-in dan check-out tercatat otomatis ke laporan.">
                @if (! $ticket->checked_in_at)
                    <form method="post" action="{{ url('/admin/bookings/'.$booking->id.'/check-in') }}" onsubmit="return confirm('Lakukan check-in untuk booking ini?')">
                        @csrf
                        <x-app-button type="submit" variant="success">
                            <x-icon name="check" class="size-4" />
                            Check-in pelanggan
                        </x-app-button>
                    </form>
                @elseif (! $ticket->checked_out_at)
                    <form id="checkOutForm" action="{{ route('admin.tickets.check-out', $ticket) }}" method="post">
                        @csrf
                        <x-app-button type="submit" variant="danger">
                            <x-icon name="logout" class="size-4" />
                            Check-out pelanggan
                        </x-app-button>
                    </form>
                @else
                    <p class="flex items-center gap-2 text-sm text-success">
                        <x-icon name="check" class="size-4" />
                        Sesi selesai. Pelanggan sudah check-in dan check-out.
                    </p>
                @endif
            </x-card>

            <x-card title="Item F&B" :padding="false">
                @if ($booking->items->isEmpty())
                    <p class="px-5 py-4 text-sm text-text-muted">Tidak ada item F&B pada booking ini.</p>
                @else
                    <ul class="divide-y divide-border-subtle">
                        @foreach ($booking->items as $item)
                            <li class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm">
                                <span class="text-text-primary">{{ $item->item_name }} <span class="tnum text-text-muted">×{{ $item->quantity }}</span></span>
                                <span class="tnum font-medium">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>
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
            window.BookPlayEcho.private('channel.admin.tickets')
                .listen('.ticket.checked-in', (event) => {
                    if (event.ticket_code === '{{ $ticket->ticket_code }}') window.location.reload();
                })
                .listen('.ticket.checked-out', (event) => {
                    if (event.ticket_code === '{{ $ticket->ticket_code }}') window.location.reload();
                });
        }
    </script>
    @endpush
@endsection
