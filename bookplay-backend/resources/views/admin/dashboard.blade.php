@extends('layouts.admin')
@section('title', 'Dashboard')
@section('breadcrumb_eyebrow', 'Ringkasan operasional')

@section('content')
    @php
        $occupancy = $roomsCount > 0 ? round(($occupiedRooms / $roomsCount) * 100) : 0;
        $statusMap = [
            'success' => ['Available', 'Open'],
            'warning' => ['Maintenance'],
            'neutral' => ['Unavailable', 'Closed'],
        ];
        $bookingTone = fn (?string $status) => match ($status) {
            'confirmed', 'completed', 'active' => 'success',
            'pending' => 'warning',
            'cancelled', 'expired', 'failed' => 'danger',
            default => 'neutral',
        };
    @endphp

    <x-page-header
        title="Dashboard"
        subtitle="Kondisi operasional hari ini, {{ now()->locale('id')->translatedFormat('l, d F Y') }}."
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.bookings.index') }}" variant="secondary" size="sm">
                <x-icon name="calendar-check" class="size-4" />
                Semua booking
            </x-app-button>
            <x-app-button href="{{ route('admin.check-in.index') }}" size="sm">
                <x-icon name="qr-code" class="size-4" />
                Check-in
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Primary metrics: money and volume first, catalog counts last --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat
            label="Pendapatan hari ini"
            value="Rp{{ number_format($revenueToday, 0, ',', '.') }}"
            :delta="$revenueDelta"
            delta-label="vs kemarin"
            icon="wallet"
        />
        <x-stat
            label="Booking hari ini"
            :value="number_format($todayBookings)"
            :delta="$bookingsDelta"
            icon="calendar-check"
        />
        <x-stat
            label="Menunggu pembayaran"
            :value="number_format($pendingBookings)"
            hint="Belum lunas, perlu ditindaklanjuti"
            icon="clock"
            :attention="$pendingBookings > 0"
            :href="$pendingBookings > 0 ? route('admin.bookings.index', ['payment_status' => 'unpaid']) : null"
        />
        <x-stat
            label="Ruangan terpakai"
            :value="$occupiedRooms.' / '.$roomsCount"
            :hint="$occupancy.'% okupansi saat ini'"
            icon="monitor"
        />
    </div>

    @if ($isSuperAdmin ?? false)
        <x-card class="mt-6" title="Ringkasan per cabang" subtitle="Angka hari ini untuk setiap cabang" :padding="false">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                        <tr>
                            <th class="px-5 py-2.5 font-medium">Cabang</th>
                            <th class="px-3 py-2.5 text-right font-medium">Ruangan</th>
                            <th class="px-3 py-2.5 text-right font-medium">Booking hari ini</th>
                            <th class="px-3 py-2.5 text-right font-medium">Booking aktif</th>
                            <th class="px-5 py-2.5 text-right font-medium">Pendapatan hari ini</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($branchStats as $row)
                            <tr class="align-middle hover:bg-surface-sunken/40">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-text-primary">{{ $row['branch']->name }}</p>
                                    <p class="mt-0.5 text-xs text-text-muted">{{ $row['branch']->code }}</p>
                                </td>
                                <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $row['rooms'] }}</td>
                                <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $row['bookings_today'] }}</td>
                                <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $row['active_bookings'] }}</td>
                                <td class="tnum px-5 py-3 text-right font-medium text-text-primary">
                                    Rp{{ number_format($row['revenue_today'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-border-strong bg-surface-sunken/60">
                        <tr>
                            <td class="px-5 py-3 font-semibold text-text-primary">Total keseluruhan</td>
                            <td class="tnum px-3 py-3 text-right font-semibold">{{ $branchStats->sum('rooms') }}</td>
                            <td class="tnum px-3 py-3 text-right font-semibold">{{ $branchStats->sum('bookings_today') }}</td>
                            <td class="tnum px-3 py-3 text-right font-semibold">{{ $branchStats->sum('active_bookings') }}</td>
                            <td class="tnum px-5 py-3 text-right font-semibold">Rp{{ number_format($branchStats->sum('revenue_today'), 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <x-card title="Booking terbaru" subtitle="8 aktivitas terakhir" :padding="false">
            <x-slot:actions>
                <x-app-button href="{{ route('admin.bookings.index') }}" variant="ghost" size="sm">
                    Lihat semua
                    <x-icon name="chevron-right" class="size-3.5" />
                </x-app-button>
            </x-slot:actions>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[660px] text-left text-sm">
                    <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                        <tr>
                            <th class="px-5 py-2.5 font-medium">Kode</th>
                            <th class="px-3 py-2.5 font-medium">Pelanggan</th>
                            <th class="px-3 py-2.5 font-medium">Ruangan</th>
                            <th class="px-3 py-2.5 font-medium">Jadwal</th>
                            <th class="px-3 py-2.5 text-right font-medium">Total</th>
                            <th class="px-5 py-2.5 text-right font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @forelse ($latestBookings as $booking)
                            <tr class="transition-colors duration-150 hover:bg-surface-sunken/60">
                                <td class="whitespace-nowrap px-5 py-3">
                                    <a href="{{ route('admin.bookings.show', $booking) }}" class="tap-target font-medium text-text-primary hover:text-secondary hover:underline">
                                        {{ $booking->booking_code }}
                                    </a>
                                </td>
                                <td class="max-w-[180px] truncate px-3 py-3 text-text-secondary">{{ $booking->user?->name ?? $booking->user?->email ?? '—' }}</td>
                                <td class="px-3 py-3 text-text-secondary">{{ $booking->room?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-text-secondary">
                                    <span class="tnum">{{ $booking->booking_date?->format('d M') ?? '—' }}</span>
                                    <span class="text-text-tertiary">·</span>
                                    <span class="tnum">{{ $booking->start_time ? \Illuminate\Support\Str::substr($booking->start_time, 0, 5) : '—' }}</span>
                                </td>
                                <td class="tnum whitespace-nowrap px-3 py-3 text-right font-medium">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <x-badge :variant="$bookingTone($booking->transaction?->payment_status === 'paid' ? 'completed' : $booking->status)">
                                        {{ ucfirst($booking->transaction?->payment_status === 'paid' ? 'Lunas' : $booking->status) }}
                                    </x-badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10">
                                    <x-empty-state
                                        icon="calendar-check"
                                        title="Belum ada booking"
                                        description="Booking yang masuk dari aplikasi akan tampil di sini secara otomatis."
                                    >
                                        <x-slot:action>
                                            <x-app-button href="{{ route('admin.rooms.index') }}" variant="secondary" size="sm">Atur room dulu</x-app-button>
                                        </x-slot:action>
                                    </x-empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($latestBookings->hasPages())
                <div class="border-t border-border-subtle px-5 py-3">{{ $latestBookings->links() }}</div>
            @endif
        </x-card>

        <div class="space-y-6">
            <x-card title="Status room" subtitle="Distribusi seluruh room">
                @php
                    $statusTotal = max(1, (int) $roomStatusCounts->sum());
                    $tones = ['Available' => 'bg-success', 'Maintenance' => 'bg-warning', 'Unavailable' => 'bg-border-strong', 'Closed' => 'bg-error'];
                @endphp

                @forelse ($roomStatusCounts as $label => $total)
                    @php $pct = round(($total / $statusTotal) * 100); @endphp
                    <div class="{{ $loop->first ? '' : 'mt-3' }}">
                        <div class="mb-1 flex items-center justify-between text-xs">
                            <span class="font-medium text-text-secondary">{{ $label === 'Closed' ? 'Ditutup' : $label }}</span>
                            <span class="tnum text-text-muted">{{ $total }} room · {{ $pct }}%</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-surface-sunken">
                            <div class="h-full rounded-full {{ $tones[$label] ?? 'bg-primary' }}" style="width: {{ max(2, $pct) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-text-muted">Belum ada room yang dikonfigurasi.</p>
                @endforelse

                <div class="mt-5 grid grid-cols-2 gap-3 border-t border-border-subtle pt-4">
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-text-muted">Total room</p>
                        <p class="tnum text-lg font-semibold">{{ number_format($roomsCount) }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-text-muted">Siap dipakai</p>
                        <p class="tnum text-lg font-semibold">{{ number_format($activeRoomsCount) }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-text-muted">Pengguna</p>
                        <p class="tnum text-lg font-semibold">{{ number_format($usersCount) }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-text-muted">Sesi selesai</p>
                        <p class="tnum text-lg font-semibold">{{ number_format($completedBookings) }}</p>
                    </div>
                </div>

                @if ($rooms->isNotEmpty())
                    <ul class="mt-5 space-y-1.5 border-t border-border-subtle pt-4">
                        @foreach ($rooms as $room)
                            <li class="flex items-center justify-between gap-3">
                                <a href="{{ route('admin.rooms.edit', $room) }}" class="tap-target min-w-0 truncate text-sm text-text-secondary hover:text-text-primary hover:underline">{{ $room->name }}</a>
                                <x-badge :variant="$room->is_closed ? 'danger' : ($room->status === 'Available' ? 'success' : 'warning')">
                                    {{ $room->is_closed ? 'Ditutup' : ($room->status === 'Available' ? 'Tersedia' : $room->status) }}
                                </x-badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card title="Akses cepat">
                <div class="grid gap-1">
                    @foreach ([
                        ['Tambah room', 'monitor', route('admin.rooms.create')],
                        ['Kelola bundling', 'package', route('admin.bundles.index')],
                        ['Jam operasional', 'clock', route('admin.operating-hours.index')],
                        ['Lihat laporan', 'bar-chart', route('admin.reports.index')],
                    ] as [$label, $icon, $url])
                        <a href="{{ $url }}" class="group flex items-center gap-2.5 rounded-md px-2 py-2 text-sm text-text-secondary transition-colors duration-150 hover:bg-surface-sunken hover:text-text-primary">
                            <x-icon name="{{ $icon }}" class="size-4 text-text-tertiary group-hover:text-secondary" />
                            {{ $label }}
                            <x-icon name="chevron-right" class="ml-auto size-3.5 text-text-tertiary" />
                        </a>
                    @endforeach
                </div>
            </x-card>
        </div>
    </div>

    <p class="mt-6 flex items-center gap-1.5 text-xs text-text-muted">
        <x-icon name="info" class="size-3.5" />
        Halaman ini menyegarkan data otomatis saat ada booking atau pembayaran baru.
    </p>

    <script>
        if (window.BookPlayEcho) {
            window.BookPlayEcho.private('channel.admin.bookings')
                .listen('.booking.created', () => window.location.reload())
                .listen('.booking.updated', () => window.location.reload());
            window.BookPlayEcho.private('channel.admin.transactions')
                .listen('.transaction.updated', () => window.location.reload());
        }
    </script>
@endsection
