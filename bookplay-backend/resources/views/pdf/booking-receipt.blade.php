<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $booking->booking_code }}</title>
    <style>
        @page { margin: 18mm 16mm; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #102A43; font-size: 11px; line-height: 1.5; margin: 0; }
        .header { border-bottom: 3px solid #102A43; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 18px; font-weight: bold; margin: 0; }
        .muted { color: #6b7280; }
        .invoice-title { margin-top: 6px; font-size: 12px; color: #6b7280; }
        .invoice-number { font-size: 20px; font-weight: bold; margin: 4px 0 0; }
        .section-title { font-size: 12px; font-weight: bold; margin: 18px 0 8px; color: #102A43; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 7px 6px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        th { text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: 0.04em; color: #6b7280; }
        .label { width: 40%; color: #6b7280; }
        .value { font-weight: bold; }
        .right { text-align: right; }
        .total-row td { border-top: 2px solid #102A43; border-bottom: none; padding-top: 12px; font-size: 14px; font-weight: bold; }
        .paid { color: #047857; font-weight: bold; }
        .footer { margin-top: 28px; padding-top: 10px; border-top: 1px solid #e5e7eb; color: #6b7280; font-size: 9px; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 999px; background: #ecfdf5; color: #047857; font-size: 9px; font-weight: bold; text-transform: uppercase; }
    </style>
</head>
<body>
@php
    $formatRupiah = fn ($value) => 'Rp '.number_format((int) $value, 0, ',', '.');
    $transaction = $transaction ?? $booking->transaction;
@endphp

<div class="header">
    <div class="brand">{{ config('app.name', 'PlayBook') }}</div>
    <div class="muted">{{ $booking->branch?->name ?? 'PlayBook' }}@if ($booking->branch?->address) &middot; {{ $booking->branch->address }}@endif @if ($booking->branch?->phone) &middot; {{ $booking->branch->phone }}@endif</div>
    <div class="invoice-title">INVOICE PEMBAYARAN</div>
    <div class="invoice-number">{{ $booking->booking_code }}</div>
</div>

<table>
    <tr>
        <td class="label">Nama customer</td>
        <td class="value">{{ $booking->user?->name ?? '-' }}</td>
    </tr>
    <tr>
        <td class="label">Email</td>
        <td>{{ $booking->user?->email ?? '-' }}</td>
    </tr>
    <tr>
        <td class="label">Cabang</td>
        <td class="value">{{ $booking->branch?->name ?? '-' }}</td>
    </tr>
    @if ($booking->branch?->address)
        <tr>
            <td class="label">Alamat cabang</td>
            <td>{{ $booking->branch->address }}</td>
        </tr>
    @endif
    @if ($booking->branch?->phone)
        <tr>
            <td class="label">Telepon cabang</td>
            <td>{{ $booking->branch->phone }}</td>
        </tr>
    @endif
    <tr>
        <td class="label">Ruangan</td>
        <td>{{ $booking->room?->name ?? '-' }}</td>
    </tr>
    <tr>
        <td class="label">Tanggal</td>
        <td>{{ $booking->booking_date?->format('d M Y') ?? '-' }}</td>
    </tr>
    <tr>
        <td class="label">Jam</td>
        <td>{{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }}</td>
    </tr>
    <tr>
        <td class="label">Durasi</td>
        <td>{{ $booking->duration_hours }} jam</td>
    </tr>
    <tr>
        <td class="label">Status pembayaran</td>
        <td><span class="badge">{{ strtoupper($transaction?->payment_status ?? 'paid') }}</span></td>
    </tr>
    <tr>
        <td class="label">Metode pembayaran</td>
        <td>{{ strtoupper((string) ($transaction?->payment_method ?? '-')) }}</td>
    </tr>
    @if($transaction?->paid_at)
        <tr>
            <td class="label">Waktu pembayaran</td>
            <td>{{ $transaction->paid_at->format('d M Y H:i') }}</td>
        </tr>
    @endif
    @if($transaction?->midtrans_transaction_id)
        <tr>
            <td class="label">Referensi transaksi</td>
            <td>{{ $transaction->midtrans_transaction_id }}</td>
        </tr>
    @endif
    @if($transaction?->midtrans_order_id)
        <tr>
            <td class="label">Order ID</td>
            <td>{{ $transaction->midtrans_order_id }}</td>
        </tr>
    @endif
</table>

<div class="section-title">Rincian biaya</div>
<table>
    <thead>
        <tr>
            <th>Deskripsi</th>
            <th class="right">Jumlah</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Sewa ruangan {{ $booking->duration_hours }} jam</td>
            <td class="right">{{ $formatRupiah($booking->room_price_per_hour * $booking->duration_hours) }}</td>
        </tr>
        @foreach($booking->items as $item)
            <tr>
                <td>{{ $item->item_name }} &times; {{ $item->quantity }}</td>
                <td class="right">{{ $formatRupiah($item->subtotal) }}</td>
            </tr>
        @endforeach
        @if($booking->bundle)
            <tr>
                <td>Paket {{ $booking->bundle->name }}</td>
                <td class="right">{{ $formatRupiah($booking->bundle_price) }}</td>
            </tr>
        @endif
        <tr class="total-row">
            <td>Total bayar</td>
            <td class="right">{{ $formatRupiah($transaction?->amount ?? $booking->total_amount) }}</td>
        </tr>
    </tbody>
</table>

<div class="footer">
    Invoice ini dibuat otomatis setelah pembayaran berhasil. Simpan dokumen ini sebagai bukti pembayaran.<br>
    {{ config('app.name', 'PlayBook') }} &middot; {{ $booking->booking_code }}
</div>
</body>
</html>