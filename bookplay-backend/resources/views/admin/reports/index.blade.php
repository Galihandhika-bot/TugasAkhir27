@extends('layouts.admin')
@section('title', 'Laporan')
@section('breadcrumb_eyebrow', 'Pengaturan · Laporan')

@section('content')
    @php
        $hasFilter = request()->hasAny(['start_date', 'end_date', 'room_id', 'status']);
        $occupancyRate = isset($occupancy[0]) ? $occupancy[0]['occupancy_rate'] : 0;
        $statusLabels = ['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
    @endphp

    <x-page-header
        title="Laporan"
        subtitle="Angka dihitung dari transaksi lunas dan sesi yang sudah check-in pada rentang tanggal. Ganti cabang di menu atas untuk laporan per cabang."
        :breadcrumb="['Pengaturan' => null, 'Laporan' => null]"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.reports.export-csv', request()->query()) }}" variant="secondary" size="sm">
                <x-icon name="download" class="size-4" />
                CSV
            </x-app-button>
            <x-app-button href="{{ route('admin.reports.export-pdf', request()->query()) }}" variant="secondary" size="sm">
                <x-icon name="printer" class="size-4" />
                PDF
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <form method="get" class="mb-5 flex flex-wrap items-end gap-2">
        <div class="w-40">
            <label for="filter-start" class="mb-1.5 block text-xs font-medium text-text-secondary">Tanggal mulai</label>
            <input id="filter-start" type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}"
                   class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
        </div>
        <div class="w-40">
            <label for="filter-end" class="mb-1.5 block text-xs font-medium text-text-secondary">Tanggal akhir</label>
            <input id="filter-end" type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}"
                   class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
        </div>
        <div class="w-44">
            <label for="filter-room" class="mb-1.5 block text-xs font-medium text-text-secondary">Ruangan</label>
            <select id="filter-room" name="room_id" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                <option value="">Semua room</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected($roomId == $room->id)>{{ $room->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-40">
            <label for="filter-status" class="mb-1.5 block text-xs font-medium text-text-secondary">Status</label>
            <select id="filter-status" name="status" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                <option value="">Semua</option>
                @foreach ($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <x-app-button type="submit" variant="secondary">
            <x-icon name="filter" class="size-4" />
            Terapkan
        </x-app-button>
        @if ($hasFilter)
            <x-app-button href="{{ route('admin.reports.index') }}" variant="ghost">Reset</x-app-button>
        @endif
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Total pendapatan" value="Rp{{ number_format($revenueTotal, 0, ',', '.') }}" hint="Transaksi lunas" icon="wallet" />
        <x-stat label="Total booking" :value="number_format($bookingsCount)" hint="Semua status dalam rentang" icon="calendar-check" />
        <x-stat label="Okupansi rata-rata" :value="$occupancyRate.'%'" hint="Semua room terpilih" icon="monitor" />
        <x-stat label="Pendapatan F&B" value="Rp{{ number_format($fnbTotal, 0, ',', '.') }}" hint="Makanan & minuman" icon="utensils" />
    </div>

    @if (($isSuperAdmin ?? false) && ($branchSummary ?? collect())->isNotEmpty())
        <x-card class="mt-5" title="Laporan keuangan per cabang" subtitle="Mengikuti filter tanggal, room, dan status di atas" :padding="false">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                        <tr>
                            <th class="px-5 py-2.5 font-medium">Cabang</th>
                            <th class="px-3 py-2.5 text-right font-medium">Booking</th>
                            <th class="px-3 py-2.5 text-right font-medium">Lunas</th>
                            <th class="px-3 py-2.5 text-right font-medium">Pendapatan room</th>
                            <th class="px-3 py-2.5 text-right font-medium">F&amp;B</th>
                            <th class="px-5 py-2.5 text-right font-medium">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @foreach ($branchSummary as $row)
                            <tr class="align-middle hover:bg-surface-sunken/40">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-text-primary">{{ $row['branch']->name }}</p>
                                    <p class="mt-0.5 text-xs text-text-muted">{{ $row['branch']->code }}</p>
                                </td>
                                <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $row['bookings'] }}</td>
                                <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $row['paid'] }}</td>
                                <td class="tnum px-3 py-3 text-right text-text-secondary">Rp{{ number_format($row['revenue'], 0, ',', '.') }}</td>
                                <td class="tnum px-3 py-3 text-right text-text-secondary">Rp{{ number_format($row['fnb'], 0, ',', '.') }}</td>
                                <td class="tnum px-5 py-3 text-right font-medium text-text-primary">Rp{{ number_format($row['revenue'] + $row['fnb'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-border-strong bg-surface-sunken/60">
                        <tr>
                            <td class="px-5 py-3 font-semibold text-text-primary">Total keseluruhan</td>
                            <td class="tnum px-3 py-3 text-right font-semibold">{{ $branchSummary->sum('bookings') }}</td>
                            <td class="tnum px-3 py-3 text-right font-semibold">{{ $branchSummary->sum('paid') }}</td>
                            <td class="tnum px-3 py-3 text-right font-semibold">Rp{{ number_format($branchSummary->sum('revenue'), 0, ',', '.') }}</td>
                            <td class="tnum px-3 py-3 text-right font-semibold">Rp{{ number_format($branchSummary->sum('fnb'), 0, ',', '.') }}</td>
                            <td class="tnum px-5 py-3 text-right font-semibold">Rp{{ number_format($branchSummary->sum('revenue') + $branchSummary->sum('fnb'), 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>
    @endif

    @php
        $hasRevenue = array_sum($revenueByDate) > 0;
        $hasOccupancy = collect($occupancy)->sum('occupancy_rate') > 0;
        $hasFnb = $fnbTop->isNotEmpty();
    @endphp

    <div class="mt-5 grid gap-5 xl:grid-cols-3">
        <x-card title="Pendapatan per tanggal" subtitle="Transaksi lunas" class="xl:col-span-2">
            @if ($hasRevenue)
                <div class="h-[280px]"><canvas id="revenueChart"></canvas></div>
            @else
                <x-empty-state icon="wallet" title="Belum ada pendapatan"
                    description="Tidak ada transaksi lunas pada rentang tanggal ini. Coba perluas rentangnya." />
            @endif
        </x-card>

        <x-card title="Okupansi room" subtitle="Persentase pemakaian">
            @if ($hasOccupancy)
                <div class="h-[280px]"><canvas id="occupancyChart"></canvas></div>
            @else
                <x-empty-state icon="monitor" title="Ruangan belum terpakai"
                    description="Belum ada sesi bermain yang tercatat pada rentang ini." />
            @endif
        </x-card>

        <x-card title="Item F&B terlaris" subtitle="Berdasarkan jumlah terjual" class="xl:col-span-3">
            @if ($hasFnb)
                <div class="h-[260px]"><canvas id="fnbChart"></canvas></div>
            @else
                <x-empty-state icon="utensils" title="Belum ada penjualan F&B"
                    description="Item makanan atau minuman yang terjual akan muncul di sini." />
            @endif
        </x-card>
    </div>

    <x-card title="Transaksi dalam rentang" :padding="false" class="mt-5">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Tanggal</th>
                        <th class="px-3 py-2.5 font-medium">Kode booking</th>
                        <th class="px-3 py-2.5 font-medium">Pelanggan</th>
                        <th class="px-3 py-2.5 font-medium">Ruangan</th>
                        <th class="px-3 py-2.5 text-right font-medium">Jumlah</th>
                        <th class="px-5 py-2.5 text-right font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($bookings as $booking)
                        @php $paid = $booking->transaction?->payment_status === 'paid'; @endphp
                        <tr class="transition-colors duration-150 hover:bg-surface-sunken/60">
                            <td class="tnum whitespace-nowrap px-5 py-3 text-text-secondary">{{ $booking->booking_date->format('d M Y') }}</td>
                            <td class="px-3 py-3">
                                <a href="{{ route('admin.bookings.show', $booking) }}" class="font-medium text-text-primary hover:text-secondary hover:underline">{{ $booking->booking_code }}</a>
                            </td>
                            <td class="max-w-[180px] truncate px-3 py-3 text-text-secondary">{{ $booking->user?->name ?? '—' }}</td>
                            <td class="px-3 py-3 text-text-secondary">{{ $booking->room?->name ?? '—' }}</td>
                            <td class="tnum whitespace-nowrap px-3 py-3 text-right font-medium">Rp{{ number_format($booking->transaction?->amount ?? 0, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-right">
                                <x-badge :variant="$paid ? 'success' : 'warning'">{{ $paid ? 'Lunas' : 'Belum dibayar' }}</x-badge>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10">
                                <x-empty-state icon="bar-chart" title="Belum ada transaksi" description="Tidak ada transaksi pada rentang tanggal ini. Coba perluas rentangnya." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const money = (value) => 'Rp' + Number(value).toLocaleString('id-ID');
        // Warna diambil dari token desain supaya grafik ikut berubah bersama tema.
        const token = (name, fallback) => {
            const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
            return value || fallback;
        };
        const accent = token('--color-secondary', '#FF725E');
        const navy = token('--color-primary', '#102A43');
        const muted = token('--color-text-tertiary', '#64748B');
        const gridLine = token('--color-border-subtle', '#E2E8F0');
        const grid = { color: gridLine };

        const revenueEl = document.getElementById('revenueChart');
        if (revenueEl) new Chart(revenueEl, {
            type: 'line',
            data: {
                labels: @json(array_keys($revenueByDate)),
                datasets: [{
                    data: @json(array_values($revenueByDate)),
                    borderColor: accent,
                    backgroundColor: accent + '1a',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 2.5,
                    pointBackgroundColor: accent,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { grid: { display: false }, ticks: { color: muted, font: { size: 11 } } },
                    y: { beginAtZero: true, grid, ticks: { color: muted, font: { size: 11 }, callback: (v) => 'Rp' + v.toLocaleString('id-ID') } },
                },
                plugins: { legend: { display: false } },
            },
        });

        const occupancyEl = document.getElementById('occupancyChart');
        if (occupancyEl) new Chart(occupancyEl, {
            type: 'bar',
            data: {
                labels: @json(array_column($occupancy, 'room_name')),
                datasets: [{ data: @json(array_column($occupancy, 'occupancy_rate')), backgroundColor: navy, borderRadius: 4, maxBarThickness: 28 }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { grid: { display: false }, ticks: { color: muted, font: { size: 11 } } },
                    y: { beginAtZero: true, max: 100, grid, ticks: { color: muted, font: { size: 11 }, callback: (v) => v + '%' } },
                },
                plugins: { legend: { display: false } },
            },
        });

        const fnbEl = document.getElementById('fnbChart');
        if (fnbEl) new Chart(fnbEl, {
            type: 'bar',
            data: {
                labels: @json($fnbTop->map(fn ($i) => $i->item_name)),
                datasets: [{ data: @json($fnbTop->map(fn ($i) => (int) $i->total_qty)), backgroundColor: token('--color-success', '#16A34A'), borderRadius: 4, maxBarThickness: 24 }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                scales: {
                    x: { beginAtZero: true, grid, ticks: { color: muted, font: { size: 11 } } },
                    y: { grid: { display: false }, ticks: { color: muted, font: { size: 11 } } },
                },
                plugins: { legend: { display: false } },
            },
        });

        if (window.BookPlayEcho) {
            window.BookPlayEcho.private('channel.admin.bookings')
                .listen('.booking.created', () => window.location.reload())
                .listen('.booking.updated', () => window.location.reload());
            window.BookPlayEcho.private('channel.admin.transactions')
                .listen('.transaction.updated', () => window.location.reload());
        }
    </script>
    @endpush
@endsection
