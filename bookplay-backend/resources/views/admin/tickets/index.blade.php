@extends('layouts.admin')
@section('title', 'Tiket')
@section('content')
<div class="mb-6">
    <p class="text-sm text-text-muted">Kelola tiket digital dan check-in/check-out pelanggan</p>
    <h2 class="text-2xl font-bold sm:text-3xl">Tiket</h2>
</div>

<form method="get" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-border bg-surface p-4 shadow-sm">
    <div class="min-w-[200px] flex-1">
        <label for="filter-search" class="mb-1 block text-xs font-medium uppercase text-text-muted">Cari</label>
        <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Kode booking atau nama pelanggan" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <div class="min-w-[180px] flex-1">
        <label for="filter-status" class="mb-1 block text-xs font-medium uppercase text-text-muted">Status tiket</label>
        <select id="filter-status" name="status" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">Semua status</option>
            @foreach (['unpaid', 'paid', 'used', 'expired', 'cancelled'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>
    <div class="min-w-[180px] flex-1">
        <label for="filter-checked-in" class="mb-1 block text-xs font-medium uppercase text-text-muted">Status check-in</label>
        <select id="filter-checked-in" name="checked_in" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">Semua</option>
            <option value="true" @selected(request('checked_in') === 'true')">Sudah check-in</option>
            <option value="false" @selected(request('checked_in') === 'false')">Belum check-in</option>
        </select>
    </div>
    <div class="min-w-[180px] flex-1">
        <label for="filter-date" class="mb-1 block text-xs font-medium uppercase text-text-muted">Tanggal booking</label>
        <input id="filter-date" type="date" name="booking_date" value="{{ request('booking_date') }}" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <x-app-button type="submit">
        <x-icon name="filter" class="size-4" />
        Filter
    </x-app-button>
    @if (request()->hasAny(['search', 'status', 'checked_in', 'booking_date']))
        <x-app-button href="{{ route('admin.tickets.index') }}" variant="ghost">Reset</x-app-button>
    @endif
</form>

<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
    <table class="w-full min-w-[900px] text-left text-sm">
        <thead class="bg-surface-variant text-xs uppercase text-text-muted">
            <tr>
                <th class="p-3">Kode tiket</th>
                <th class="p-3">Kode booking</th>
                <th class="p-3">Pelanggan</th>
                <th class="p-3">Ruangan</th>
                <th class="p-3">Tanggal</th>
                <th class="p-3">Waktu</th>
                <th class="p-3">Status tiket</th>
                <th class="p-3">Pembayaran</th>
                <th class="p-3">Check-in</th>
                <th class="p-3">Check-out</th>
                <th class="p-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tickets as $ticket)
                <tr id="ticket-{{ $ticket->ticket_code ?? $ticket->id }}" class="border-t border-border transition-colors hover:bg-surface-variant">
                    <td class="p-3 font-medium">{{ $ticket->ticket_code ?? '-' }}</td>
                    <td class="p-3">{{ $ticket->booking->booking_code }}</td>
                    <td class="p-3">{{ $ticket->booking->user?->name ?? '-' }}</td>
                    <td class="p-3">{{ $ticket->booking->room?->name ?? '-' }}</td>
                    <td class="p-3">{{ $ticket->booking->booking_date?->format('Y-m-d') }}</td>
                    <td class="p-3">{{ substr((string) $ticket->booking->start_time, 0, 5) }} - {{ substr((string) $ticket->booking->end_time, 0, 5) }}</td>
                    <td class="p-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium
                            {{ $ticket->status === 'paid' ? 'bg-success/10 text-success' : 'bg-surface-variant text-text-secondary' }}">
                            {{ ucfirst($ticket->status) }}
                        </span>
                    </td>
                    <td class="p-3">{{ $ticket->booking->transaction?->payment_status ?? 'pending' }}</td>
                    <td class="p-3">{{ $ticket->checked_in_at?->format('Y-m-d H:i') ?? '-' }}</td>
                    <td class="p-3">{{ $ticket->checked_out_at?->format('Y-m-d H:i') ?? '-' }}</td>
                    <td class="p-3 text-right">
                        <x-app-button href="{{ route('admin.tickets.show', $ticket) }}" variant="secondary" size="sm">
                            <x-icon name="eye" class="size-4" />
                            Detail
                        </x-app-button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="p-3 text-center text-text-muted">Tidak ada tiket yang cocok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-border p-4">{{ $tickets->links() }}</div>
</div>

<script>
    if (window.BookPlayEcho) {
        window.BookPlayEcho.private('channel.admin.tickets')
            .listen('.ticket.checked-in', (event) => {
                const row = document.getElementById('ticket-' + event.ticket_code);
                if (row) {
                    row.querySelector('td:nth-child(7)').innerHTML = `
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium bg-success/10 text-success">
                            ${event.action.charAt(0).toUpperCase() + event.action.slice(1)}
                        </span>
                    `;
                    row.querySelector('td:nth-child(10)').textContent = event.checked_in_at;
                }
                window.PlayBookToast?.show('Tiket ${event.ticket_code} check-in', 'success');
            })
            .listen('.ticket.checked-out', (event) => {
                const row = document.getElementById('ticket-' + event.ticket_code);
                if (row) {
                    row.querySelector('td:nth-child(11)').textContent = event.checked_out_at;
                }
                window.PlayBookToast?.show('Tiket ${event.ticket_code} check-out', 'info');
            });
        window.BookPlayEcho.private('channel.admin.bookings')
            .listen('.booking.created', () => {
                window.location.reload();
            });
    }
</script>
@endsection
