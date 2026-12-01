@extends('layouts.admin')
@section('title', 'Tiket')
@section('breadcrumb_eyebrow', 'Operasional · Tiket')

@section('content')
    @php
        $hasFilter = request()->hasAny(['search', 'status', 'stage', 'checked_in', 'booking_date']);
        $stage = (string) request('stage', 'ready');
        $tone = fn (?string $status) => match ($status) {
            'paid', 'used' => 'success',
            'unpaid' => 'warning',
            'expired', 'cancelled' => 'danger',
            default => 'neutral',
        };
    @endphp

    <x-page-header
        title="Tiket"
        subtitle="Daftar tiket yang belum discan. Tiket yang sudah check-in otomatis keluar dari daftar ini agar tidak terpakai dua kali."
        :breadcrumb="['Operasional' => null, 'Tiket' => null]"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.check-in.index') }}" size="sm">
                <x-icon name="qr-code" class="size-4" />
                Check-in
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <form method="get" class="mb-4 flex flex-wrap items-end gap-2">
        <div class="min-w-[220px] flex-1">
            <label for="filter-search" class="mb-1.5 block text-xs font-medium text-text-secondary">Cari</label>
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-text-tertiary" />
                <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Kode tiket, booking, atau nama"
                       class="w-full rounded-md border border-border-strong bg-surface py-2 pl-9 pr-3 text-sm placeholder:text-text-tertiary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
            </div>
        </div>

        <div class="w-40">
            <label for="filter-status" class="mb-1.5 block text-xs font-medium text-text-secondary">Status tiket</label>
            <select id="filter-status" name="status" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                <option value="">Semua</option>
                @foreach (['unpaid' => 'Belum bayar', 'paid' => 'Lunas', 'used' => 'Terpakai', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-44">
            <label for="filter-stage" class="mb-1.5 block text-xs font-medium text-text-secondary">Tahap</label>
            <select id="filter-stage" name="stage" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                @foreach (['ready' => 'Siap check-in', 'playing' => 'Sedang bermain', 'done' => 'Selesai', 'all' => 'Semua tahap'] as $value => $label)
                    <option value="{{ $value }}" @selected($stage === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-40">
            <label for="filter-date" class="mb-1.5 block text-xs font-medium text-text-secondary">Tanggal</label>
            <input id="filter-date" type="date" name="booking_date" value="{{ request('booking_date') }}"
                   class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
        </div>

        <x-app-button type="submit" variant="secondary">
            <x-icon name="filter" class="size-4" />
            Terapkan
        </x-app-button>

        @if ($hasFilter)
            <x-app-button href="{{ route('admin.tickets.index') }}" variant="ghost">Reset</x-app-button>
        @endif
    </form>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Tiket</th>
                        @if ($isSuperAdmin ?? false)
                            <th class="px-3 py-2.5 font-medium">Cabang</th>
                        @endif
                        <th class="px-3 py-2.5 font-medium">Pelanggan</th>
                        <th class="px-3 py-2.5 font-medium">Ruangan / Paket</th>
                        <th class="px-3 py-2.5 font-medium">Jadwal</th>
                        <th class="px-3 py-2.5 font-medium">Status</th>
                        <th class="px-3 py-2.5 font-medium">Sesi</th>
                        <th class="px-5 py-2.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($tickets as $ticket)
                        @php
                            $booking = $ticket->booking;
                            $isLive = $ticket->checked_in_at && ! $ticket->checked_out_at;
                        @endphp
                        <tr id="ticket-{{ $ticket->ticket_code ?? $ticket->id }}" class="transition-colors duration-150 hover:bg-surface-sunken/60">
                            <td class="px-5 py-3">
                                <p class="tnum font-medium text-text-primary">{{ $ticket->ticket_code ?? '—' }}</p>
                                <p class="text-xs text-text-muted">{{ $booking->booking_code }}</p>
                            </td>
                            @if ($isSuperAdmin ?? false)
                                <td class="whitespace-nowrap px-3 py-3 text-text-secondary">{{ $booking->branch?->name ?? '—' }}</td>
                            @endif
                            <td class="max-w-[180px] px-3 py-3">
                                <p class="truncate text-text-primary">{{ $booking->user?->name ?? '—' }}</p>
                                <p class="truncate text-xs text-text-muted">{{ $booking->user?->email ?? '—' }}</p>
                            </td>
                            <td class="px-3 py-3">
                                @if ($booking->bundle)
                                    <p class="text-text-primary">{{ $booking->bundle->name }}</p>
                                    <p class="text-xs text-text-muted">Ruangan {{ $booking->room?->name ?? '—' }}</p>
                                @else
                                    <p class="text-text-secondary">{{ $booking->room?->name ?? '—' }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">
                                <p class="tnum text-text-primary">{{ $booking->booking_date?->format('d M Y') ?? '—' }}</p>
                                <p class="tnum text-xs text-text-muted">{{ substr((string) $booking->start_time, 0, 5) }}–{{ substr((string) $booking->end_time, 0, 5) }}</p>
                            </td>
                            <td class="px-3 py-3">
                                <x-badge :variant="$ticket->checked_in_at ? 'success' : $tone($ticket->status)">{{ $ticket->checked_in_at ? 'Terpakai' : ucfirst($ticket->status) }}</x-badge>
                                <p class="mt-1 text-xs text-text-muted">{{ $booking->transaction?->payment_status === 'paid' ? 'Lunas' : 'Belum dibayar' }}</p>
                            </td>
                            <td class="px-3 py-3 text-xs">
                                @if ($isLive)
                                    <x-badge variant="success">Terpakai · berjalan</x-badge>
                                    <p class="tnum mt-1 text-text-muted">Masuk {{ $ticket->checked_in_at?->format('H:i') }}</p>
                                @elseif ($ticket->checked_out_at)
                                    <x-badge variant="neutral">Selesai</x-badge>
                                    <p class="tnum mt-1 text-text-muted">{{ $ticket->checked_out_at?->format('d M, H:i') }}</p>
                                @else
                                    <x-badge variant="warning">Belum masuk</x-badge>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <x-app-button href="{{ route('admin.tickets.show', $ticket) }}" variant="ghost" size="sm">
                                    <x-icon name="eye" class="size-4" />
                                    Detail
                                </x-app-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($isSuperAdmin ?? false) ? 8 : 7 }}" class="px-5 py-10">
                                <x-empty-state
                                    icon="ticket"
                                    title="{{ $hasFilter ? 'Tidak ada tiket yang cocok' : 'Tidak ada tiket yang menunggu check-in' }}"
                                    description="{{ $hasFilter ? 'Ubah filter atau reset untuk melihat tiket lain.' : 'Semua tiket lunas sudah discan. Pilih tahap \'Semua tahap\' untuk melihat riwayat check-in.' }}"
                                >
                                    <x-slot:action>
                                        @if ($hasFilter)
                                            <x-app-button href="{{ route('admin.tickets.index') }}" variant="secondary" size="sm">Reset filter</x-app-button>
                                        @endif
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tickets->hasPages())
            <div class="border-t border-border-subtle px-5 py-3">{{ $tickets->links() }}</div>
        @endif
    </x-card>

    @push('scripts')
    <script>
        if (window.BookPlayEcho) {
            window.BookPlayEcho.private('channel.admin.tickets')
                .listen('.ticket.checked-in', (event) => window.PlayBookToast?.show('Tiket ' + event.ticket_code + ' check-in', 'success'))
                .listen('.ticket.checked-out', (event) => window.PlayBookToast?.show('Tiket ' + event.ticket_code + ' check-out', 'info'));

            window.BookPlayEcho.private('channel.admin.bookings')
                .listen('.booking.created', () => window.location.reload());
        }
    </script>
    @endpush
@endsection
