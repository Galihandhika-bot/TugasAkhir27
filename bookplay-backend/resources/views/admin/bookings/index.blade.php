@extends('layouts.admin')
@section('title', 'Booking')
@section('breadcrumb_eyebrow', 'Operasional · Booking')

@section('content')
    @php
        $tone = fn (?string $status) => match ($status) {
            'confirmed', 'paid', 'completed', 'active' => 'success',
            'pending' => 'warning',
            'cancelled', 'failed', 'expired' => 'danger',
            default => 'neutral',
        };
        $statusLabels = ['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
        $paymentLabels = ['pending' => 'Belum dibayar', 'paid' => 'Lunas', 'failed' => 'Gagal', 'refunded' => 'Dikembalikan'];
        $hasFilter = request()->hasAny(['search', 'booking_date', 'status', 'payment_status', 'payment_method']);
    @endphp

    <x-page-header
        title="Booking"
        subtitle="Pantau reservasi, status pembayaran, dan tiket pelanggan."
        :breadcrumb="['Operasional' => null, 'Booking' => null]"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.bookings.walk-in.create') }}" variant="secondary" size="sm">
                <x-icon name="plus" class="size-4" />
                Booking walk-in
            </x-app-button>
            <x-app-button href="{{ route('admin.check-in.index') }}" variant="secondary" size="sm">
                <x-icon name="qr-code" class="size-4" />
                Check-in
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <div id="booking-live-notification" class="mb-4 hidden items-center gap-2 rounded-md border border-info/25 bg-info-light px-4 py-2.5 text-sm text-info" role="status">
        <x-icon name="flashlight" class="size-4" />
        <span data-live-text></span>
    </div>

    <form method="get" class="mb-4 flex flex-wrap items-end gap-2">
        <div class="min-w-[220px] flex-1">
            <label for="filter-search" class="mb-1.5 block text-xs font-medium text-text-secondary">Cari</label>
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-text-tertiary" />
                <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Kode booking atau email"
                       class="w-full rounded-md border border-border-strong bg-surface py-2 pl-9 pr-3 text-sm placeholder:text-text-tertiary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
            </div>
        </div>

        @foreach ([
            ['booking_date', 'Tanggal bermain', 'date'],
            ['status', 'Status booking', 'select-booking'],
            ['payment_status', 'Status pembayaran', 'select-payment'],
        ] as [$name, $label, $type])
            <div class="w-40">
                <label for="filter-{{ $name }}" class="mb-1.5 block text-xs font-medium text-text-secondary">{{ $label }}</label>
                @if ($type === 'date')
                    <input id="filter-{{ $name }}" type="date" name="{{ $name }}" value="{{ request($name) }}"
                           class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                @elseif ($type === 'select-booking')
                    <select id="filter-{{ $name }}" name="{{ $name }}"
                            class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                        <option value="">Semua status</option>
                        @foreach ($statusLabels as $value => $text)
                            <option value="{{ $value }}" @selected(request($name) === $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                @else
                    <select id="filter-{{ $name }}" name="{{ $name }}"
                            class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                        <option value="">Semua pembayaran</option>
                        @foreach ($paymentLabels as $value => $text)
                            <option value="{{ $value }}" @selected(request($name) === $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
        @endforeach

        <x-app-button type="submit" variant="secondary">
            <x-icon name="filter" class="size-4" />
            Terapkan filter
        </x-app-button>

        @if ($hasFilter)
            <x-app-button href="{{ route('admin.bookings.index') }}" variant="ghost">Reset</x-app-button>
        @endif
    </form>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Kode booking</th>
                        @if ($isSuperAdmin ?? false)
                            <th class="px-3 py-2.5 font-medium">Cabang</th>
                        @endif
                        <th class="px-3 py-2.5 font-medium">Pelanggan</th>
                        <th class="px-3 py-2.5 font-medium">Ruangan</th>
                        <th class="px-3 py-2.5 font-medium">Jadwal</th>
                        <th class="px-3 py-2.5 text-right font-medium">Total bayar</th>
                        <th class="px-3 py-2.5 font-medium">Status booking</th>
                        <th class="px-3 py-2.5 font-medium">Pembayaran</th>
                        <th class="px-5 py-2.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody id="bookings-table-body" class="divide-y divide-border-subtle">
                    @forelse ($bookings as $booking)
                        <tr class="transition-colors duration-150 hover:bg-surface-sunken/60">
                            <td class="whitespace-nowrap px-5 py-3">
                                <a href="{{ route('admin.bookings.show', $booking) }}" class="tap-target font-medium text-text-primary hover:text-secondary hover:underline">{{ $booking->booking_code }}</a>
                            </td>
                            @if ($isSuperAdmin ?? false)
                                <td class="whitespace-nowrap px-3 py-3 text-text-secondary">{{ $booking->branch?->name ?? '—' }}</td>
                            @endif
                            <td class="max-w-[200px] px-3 py-3">
                                <p class="truncate text-text-primary">{{ $booking->user?->name ?? '—' }}</p>
                                <p class="truncate text-xs text-text-muted" title="{{ $booking->user?->email }}">{{ $booking->user?->email ?? '—' }}</p>
                            </td>
                            <td class="px-3 py-3 text-text-secondary">{{ $booking->room?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-3 py-3">
                                <p class="tnum text-text-primary">{{ $booking->booking_date?->format('d M Y') ?? '—' }}</p>
                                <p class="tnum text-xs text-text-muted">
                                    {{ substr((string) $booking->start_time, 0, 5) }}–{{ substr((string) $booking->end_time, 0, 5) }}
                                    · {{ $booking->duration_hours }} jam
                                </p>
                            </td>
                            <td class="tnum whitespace-nowrap px-3 py-3 text-right font-medium">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                            <td class="px-3 py-3">
                                <x-badge :variant="$tone($booking->status)">{{ $statusLabels[$booking->status] ?? $booking->status }}</x-badge>
                            </td>
                            <td class="px-3 py-3">
                                @php $payment = $booking->transaction?->payment_status ?? 'pending'; @endphp
                                <x-badge :variant="$tone($payment)">{{ $paymentLabels[$payment] ?? $payment }}</x-badge>
                                <p class="mt-1 truncate text-xs text-text-muted">{{ $booking->transaction?->payment_method ?? 'Belum dipilih' }}</p>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <x-app-button href="{{ route('admin.bookings.show', $booking) }}" variant="ghost" size="sm">
                                    <x-icon name="eye" class="size-4" />
                                    Detail
                                </x-app-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($isSuperAdmin ?? false) ? 9 : 8 }}" class="px-5 py-10">
                                <x-empty-state
                                    icon="calendar-check"
                                    title="{{ $hasFilter ? 'Tidak ada booking yang cocok' : 'Belum ada booking' }}"
                                    description="{{ $hasFilter ? 'Ubah kata kunci atau kosongkan filter untuk melihat semua booking.' : 'Booking dari aplikasi akan muncul di sini secara otomatis.' }}"
                                >
                                    <x-slot:action>
                                        @if ($hasFilter)
                                            <x-app-button href="{{ route('admin.bookings.index') }}" variant="secondary" size="sm">Reset filter</x-app-button>
                                        @endif
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($bookings->hasPages())
            <div class="border-t border-border-subtle px-5 py-3">{{ $bookings->links() }}</div>
        @endif
    </x-card>

    @push('scripts')
    <script>
        const showBranchColumn = {{ ($isSuperAdmin ?? false) ? 'true' : 'false' }};

        function subscribeToBookingEvents() {
            if (!window.BookPlayEcho) return;

            window.BookPlayEcho.private('channel.admin.bookings')
                .listen('.booking.created', (event) => {
                    const booking = event.booking;
                    const box = document.getElementById('booking-live-notification');
                    if (box && booking) {
                        box.querySelector('[data-live-text]').textContent =
                            `Booking baru ${booking.booking_code} dari ${booking.user?.email ?? 'pelanggan'}. Muat ulang untuk melihat.`;
                        box.classList.remove('hidden');
                        box.classList.add('flex');
                    }

                    const tbody = document.getElementById('bookings-table-body');
                    if (!tbody || !booking) return;

                    const row = document.createElement('tr');
                    row.className = 'bg-brand-soft/40';
                    row.innerHTML = `
                        <td class="px-5 py-3 font-medium">${booking.booking_code ?? '—'}</td>
                        ${showBranchColumn ? `<td class="px-3 py-3 text-text-secondary">${booking.branch?.name ?? '—'}</td>` : ''}
                        <td class="px-3 py-3"><p class="truncate">${booking.user?.name ?? '—'}</p><p class="text-xs text-text-muted">${booking.user?.email ?? '—'}</p></td>
                        <td class="px-3 py-3">${booking.room?.name ?? '—'}</td>
                        <td class="px-3 py-3 tnum">${booking.booking_date ?? '—'}</td>
                        <td class="px-3 py-3 text-right tnum">Rp${Number(booking.total_amount ?? 0).toLocaleString('id-ID')}</td>
                        <td class="px-3 py-3"><span class="inline-flex items-center gap-1.5 rounded-full bg-warning-light px-2 py-0.5 text-xs font-medium text-warning ring-1 ring-inset ring-warning/20">Baru</span></td>
                        <td class="px-3 py-3">—</td>
                        <td class="px-5 py-3 text-right"><a class="text-xs font-medium text-secondary hover:underline" href="/admin/bookings/${booking.id}">Detail</a></td>
                    `;
                    tbody.prepend(row);
                });
        }

        document.addEventListener('DOMContentLoaded', subscribeToBookingEvents);
    </script>
    @endpush
@endsection
