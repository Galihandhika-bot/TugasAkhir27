@extends('layouts.admin')
@section('title', 'Tiket ' . $ticket->booking->booking_code)
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Detail tiket digital dan status check-in</p>
        <h2 class="text-2xl font-bold sm:text-3xl">{{ $ticket->ticket_code }}</h2>
    </div>
    <x-app-button href="{{ route('admin.tickets.index') }}" variant="secondary">
        <x-icon name="chevron-right" class="size-4 rotate-180" />
        Kembali ke tiket
    </x-app-button>
</div>

<div class="grid gap-6 lg:grid-cols-2">
    <section class="rounded-xl border border-border bg-surface p-6 shadow-sm">
        <h3 class="mb-4 text-lg font-semibold">Detail tiket</h3>
        <dl class="space-y-2 text-sm">
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Kode tiket</dt>
                <dd class="text-right font-medium">{{ $ticket->ticket_code }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Kode booking</dt>
                <dd class="text-right font-medium">{{ $ticket->booking->booking_code }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Pelanggan</dt>
                <dd class="text-right font-medium">{{ $ticket->booking->user?->name ?? '-' }} ({{ $ticket->booking->user?->email ?? '-' }})</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Ruangan</dt>
                <dd class="text-right font-medium">{{ $ticket->booking->room?->name ?? '-' }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Tanggal</dt>
                <dd class="text-right font-medium">{{ $ticket->booking->booking_date?->format('Y-m-d') }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Waktu</dt>
                <dd class="text-right font-medium">{{ substr((string) $ticket->booking->start_time, 0, 5) }} - {{ substr((string) $ticket->booking->end_time, 0, 5) }} ({{ $ticket->booking->duration_hours }}h)</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Status tiket</dt>
                <dd class="text-right font-medium">
                    <span class="rounded-full px-2.5 py-1 text-xs font-medium
                        {{ $ticket->status === 'paid' ? 'bg-success/10 text-success' : 'bg-surface-variant text-text-secondary' }}">
                        {{ ucfirst($ticket->status) }}
                    </span>
                </dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Pembayaran</dt>
                <dd class="text-right font-medium">{{ $ticket->booking->transaction?->payment_status ?? 'pending' }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Metode</dt>
                <dd class="text-right font-medium">{{ ucfirst($ticket->booking->transaction?->payment_method ?? '-') }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Total</dt>
                <dd class="text-right font-medium">Rp{{ number_format($ticket->booking->total_amount, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Check-in</dt>
                <dd class="text-right font-medium">{{ $ticket->checked_in_at?->format('Y-m-d H:i') ?? 'Belum check-in' }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Check-out</dt>
                <dd class="text-right font-medium">{{ $ticket->checked_out_at?->format('Y-m-d H:i') ?? 'Belum check-out' }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-t border-border pt-2">
                <dt class="text-text-muted">Dibuat</dt>
                <dd class="text-right">{{ $ticket->created_at?->format('Y-m-d H:i') }}</dd>
            </div>
        </dl>
    </section>

    <section class="space-y-4 rounded-xl border border-border bg-surface p-6 shadow-sm">
        <h3 class="text-lg font-semibold">Aksi check-in / check-out</h3>

        @if (!$ticket->checked_in_at)
            <form method="post" action="{{ url('/admin/bookings/' . $ticket->booking->id . '/check-in') }}" onsubmit="return confirm('Lakukan check-in untuk booking ini?')" class="space-y-3 border-t border-border pt-4">
                @csrf
                <x-app-button type="submit" variant="success">
                    <x-icon name="log-in" class="size-4" />
                    Check-in pelanggan
                </x-app-button>
            </form>
        @elseif (!$ticket->checked_out_at)
            <form id="checkOutForm" action="{{ route('admin.tickets.check-out', $ticket) }}" method="post" class="space-y-3 border-t border-border pt-4">
                @csrf
                <x-app-button type="submit" variant="danger">
                    <x-icon name="log-out" class="size-4" />
                    Check-out pelanggan
                </x-app-button>
            </form>
        @else
            <div class="border-t border-border pt-4">
                <p class="text-sm text-success">Sesi selesai. Pelanggan sudah check-in dan check-out.</p>
            </div>
        @endif
    </section>
</div>

@if (!$ticket->checked_out_at)
<script>
    document.getElementById('checkOutForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.textContent = 'Memproses...';
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });
            const data = await res.json();
            if (!res.ok) {
                window.PlayBookToast?.show(data.message || 'Check-out gagal.', 'error');
                btn.disabled = false;
                btn.textContent = 'Check-out pelanggan';
                return;
            }
            window.PlayBookToast?.show(data.message || 'Check-out berhasil.', 'success');
            window.location.reload();
        } catch (err) {
            window.PlayBookToast?.show('Gagal melakukan check-out.', 'error');
            btn.disabled = false;
            btn.textContent = 'Check-out pelanggan';
        }
    });
</script>
@endif

<script>
    if (window.BookPlayEcho) {
        window.BookPlayEcho.private('channel.admin.tickets')
            .listen('.ticket.checked-in', (event) => {
                if (event.ticket_code === '{{ $ticket->ticket_code }}') {
                    window.location.reload();
                }
            })
            .listen('.ticket.checked-out', (event) => {
                if (event.ticket_code === '{{ $ticket->ticket_code }}') {
                    window.location.reload();
                }
            });
    }
</script>
@endsection
