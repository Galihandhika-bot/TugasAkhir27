@extends('layouts.admin')
@section('title', 'Laporan PDF')
@section('content')
<div class="mb-6">
    <p class="text-sm text-text-muted">Laporan pendapatan dari {{ $startDate->format('d M Y') }} hingga {{ $endDate->format('d M Y') }}</p>
    <h2 class="text-2xl font-bold sm:text-3xl">Laporan PDF</h2>
</div>

<div class="rounded-xl border border-border bg-surface p-6 shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-surface-variant text-xs uppercase text-text-muted">
            <tr>
                <th class="p-3">Tanggal</th>
                <th class="p-3">Kode booking</th>
                <th class="p-3">Pelanggan</th>
                <th class="p-3">Ruangan</th>
                <th class="p-3 text-right">Jumlah</th>
                <th class="p-3">Status pembayaran</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr class="border-t border-border">
                    <td class="p-3">{{ $booking->booking_date->format('Y-m-d') }}</td>
                    <td class="p-3 font-medium">{{ $booking->booking_code }}</td>
                    <td class="p-3">{{ $booking->user?->name ?? '-' }}</td>
                    <td class="p-3">{{ $booking->room?->name ?? '-' }}</td>
                    <td class="p-3 text-right">Rp{{ number_format($booking->transaction?->amount ?? 0, 0, ',', '.') }}</td>
                    <td class="p-3">{{ $booking->transaction?->payment_status ?? 'pending' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-3 text-center text-text-muted">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="border-t border-border font-bold">
                <td colspan="5" class="p-3 text-right">Total pendapatan:</td>
                <td class="p-3 text-right">Rp{{ number_format($revenueTotal, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
</div>
@endsection
