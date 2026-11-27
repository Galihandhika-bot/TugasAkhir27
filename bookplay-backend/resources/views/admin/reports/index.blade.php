@extends('layouts.admin')
@section('title', 'Laporan')
@section('content')
<div class="mb-6">
    <p class="text-sm text-text-muted">Pantau kinerja bisnis, pendapatan, okupansi, dan F&B</p>
    <h2 class="text-2xl font-bold sm:text-3xl">Laporan</h2>
</div>

<form method="get" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-border bg-surface p-4 shadow-sm">
    <div class="min-w-[180px] flex-1">
        <label for="filter-start" class="mb-1 block text-xs font-medium uppercase text-text-muted">Tanggal awal</label>
        <input id="filter-start" type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <div class="min-w-[180px] flex-1">
        <label for="filter-end" class="mb-1 block text-xs font-medium uppercase text-text-muted">Tanggal akhir</label>
        <input id="filter-end" type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <div class="min-w-[200px] flex-1">
        <label for="filter-room" class="mb-1 block text-xs font-medium uppercase text-text-muted">Ruangan</label>
        <select id="filter-room" name="room_id" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">Semua ruangan</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" @selected($roomId == $room->id)>{{ $room->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="min-w-[160px] flex-1">
        <label for="filter-status" class="mb-1 block text-xs font-medium uppercase text-text-muted">Status booking</label>
        <select id="filter-status" name="status" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">Semua status</option>
            @foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>
    <x-app-button type="submit">
        <x-icon name="filter" class="size-4" />
        Filter
    </x-app-button>
    @if (request()->hasAny(['start_date', 'end_date', 'room_id', 'status']))
        <x-app-button href="{{ route('admin.reports.index') }}" variant="ghost">Reset</x-app-button>
    @endif
    <div class="flex-1 flex justify-end gap-2">
        <a href="{{ route('admin.reports.export-csv', request()->query()) }}" class="x-app-button rounded-lg border border-border bg-surface px-4 py-2 text-sm font-medium text-text-primary hover:bg-surface-variant">
            <x-icon name="download" class="size-4" />
            Export CSV
        </a>
        <a href="{{ route('admin.reports.export-pdf', request()->query()) }}" class="x-app-button rounded-lg border border-border bg-surface px-4 py-2 text-sm font-medium text-text-primary hover:bg-surface-variant">
            <x-icon name="file-text" class="size-4" />
            Export PDF
        </a>
    </div>
</form>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm">
        <p class="text-sm text-text-muted">Total pendapatan</p>
        <p class="mt-2 text-2xl font-bold">Rp{{ number_format($revenueTotal, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-text-muted">Transaksi yang sudah lunas</p>
    </div>
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm">
        <p class="text-sm text-text-muted">Total booking</p>
        <p class="mt-2 text-2xl font-bold">{{ number_format($bookingsCount) }}</p>
        <p class="mt-1 text-xs text-text-muted">Semua booking dalam rentang</p>
    </div>
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm">
        <p class="text-sm text-text-muted">Tingkat okupansi</p>
        <p class="mt-2 text-2xl font-bold">{{ isset($occupancy[0]) ? $occupancy[0]['occupancy_rate'] : 0 }}%</p>
        <p class="mt-1 text-xs text-text-muted">Rata-rata semua ruangan</p>
    </div>
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm">
        <p class="text-sm text-text-muted">Total F&B</p>
        <p class="mt-2 text-2xl font-bold">Rp{{ number_format($fnbTotal, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-text-muted">Pendapatan makanan &amp; minuman</p>
    </div>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <section class="rounded-xl border border-border bg-surface p-5 shadow-sm xl:col-span-2">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-semibold">Pendapatan per tanggal</h3>
        </div>
        <div class="h-[300px]">
            <canvas id="revenueChart"></canvas>
        </div>
    </section>

    <section class="rounded-xl border border-border bg-surface p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-semibold">Okupansi ruangan</h3>
        </div>
        <div class="h-[300px]">
            <canvas id="occupancyChart"></canvas>
        </div>
    </section>

    <section class="rounded-xl border border-border bg-surface p-5 shadow-sm xl:col-span-2">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-semibold">Top item F&B</h3>
        </div>
        <div class="h-[300px]">
            <canvas id="fnbChart"></canvas>
        </div>
    </section>
</div>

<section class="mt-6 rounded-xl border border-border bg-surface p-5 shadow-sm">
    <div class="mb-4 flex items-center justify-between">
        <h3 class="text-lg font-semibold">Transaksi pendapatan</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="bg-surface-variant text-xs uppercase text-text-muted">
                <tr>
                    <th class="p-3">Tanggal</th>
                    <th class="p-3">Kode booking</th>
                    <th class="p-3">Pelanggan</th>
                    <th class="p-3">Ruangan</th>
                    <th class="p-3 text-right">Jumlah</th>
                    <th class="p-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr class="border-t border-border transition-colors hover:bg-surface-variant">
                        <td class="p-3">{{ $booking->booking_date->format('Y-m-d') }}</td>
                        <td class="p-3 font-medium">{{ $booking->booking_code }}</td>
                        <td class="p-3">{{ $booking->user?->name ?? '-' }}</td>
                        <td class="p-3">{{ $booking->room?->name ?? '-' }}</td>
                        <td class="p-3 text-right font-medium">Rp{{ number_format($booking->transaction?->amount ?? 0, 0, ',', '.') }}</td>
                        <td class="p-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium
                                {{ $booking->transaction?->payment_status === 'paid' ? 'bg-success/10 text-success' : 'bg-surface-variant text-text-secondary' }}">
                                {{ $booking->transaction?->payment_status ?? 'pending' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-3 text-center text-text-muted">Tidak ada transaksi dalam rentang yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const revenueLabels = @json(array_keys($revenueByDate));
    const revenueData = @json(array_values($revenueByDate));

    new Chart(document.getElementById('revenueChart'), {
        type: 'line',
        data: {
            labels: revenueLabels,
            datasets: [{
                label: 'Pendapatan',
                data: revenueData,
                borderColor: '#0ea5e9',
                backgroundColor: 'rgba(14, 165, 233, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 3,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => 'Rp' + v } }
            },
            plugins: { legend: { display: false } }
        }
    });

    const occLabels = @json(array_column($occupancy, 'room_name'));
    const occData = @json(array_column($occupancy, 'occupancy_rate'));

    new Chart(document.getElementById('occupancyChart'), {
        type: 'bar',
        data: {
            labels: occLabels,
            datasets: [{
                label: 'Tingkat okupansi (%)',
                data: occData,
                backgroundColor: '#f59e0b',
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } }
            },
            plugins: { legend: { display: false } }
        }
    });

    const fnbLabels = @json($fnbTop->map(fn($i) => $i->item_name));
    const fnbData = @json($fnbTop->map(fn($i) => (int) $i->total_qty));

    new Chart(document.getElementById('fnbChart'), {
        type: 'bar',
        data: {
            labels: fnbLabels,
            datasets: [{
                label: 'Terjual (pcs)',
                data: fnbData,
                backgroundColor: '#10b981',
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            },
            plugins: { legend: { display: false } }
        }
    });

    /* ------------------------------------------------------------------
     | Real-time updates via Reverb
     |------------------------------------------------------------------ */
    if (window.BookPlayEcho) {
        window.BookPlayEcho.private('channel.admin.bookings')
            .listen('.booking.created', (event) => {
                window.location.reload();
            })
            .listen('.booking.updated', (event) => {
                window.location.reload();
            });
        window.BookPlayEcho.private('channel.admin.transactions')
            .listen('.transaction.updated', (event) => {
                window.location.reload();
            });
    }
</script>
@endsection
