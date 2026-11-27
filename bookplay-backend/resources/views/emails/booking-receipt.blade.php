<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $booking->booking_code }}</title>
</head>
<body style="margin:0;padding:0;background:#f6f7fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
@php
    $formatRupiah = fn ($value) => 'Rp '.number_format((int) $value, 0, ',', '.');
    $transaction = $booking->transaction;
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f7fb;padding:24px 0;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 18px rgba(15,23,42,0.08);">
                <tr>
                    <td style="background:#111827;color:#ffffff;padding:24px 28px;">
                        <h1 style="margin:0;font-size:20px;">{{ config('app.name', 'BookPlay') }}</h1>
                        <p style="margin:6px 0 0;font-size:13px;color:#d1d5db;">Invoice pembayaran booking</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 28px;">
                        <p style="margin:0 0 4px;font-size:13px;color:#6b7280;">Nomor invoice</p>
                        <h2 style="margin:0 0 16px;font-size:22px;color:#111827;">{{ $booking->booking_code }}</h2>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.6;">
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;width:40%;">Nama</td>
                                <td style="padding:4px 0;font-weight:bold;">{{ $booking->user?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;">Email</td>
                                <td style="padding:4px 0;">{{ $booking->user?->email ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;">Ruangan</td>
                                <td style="padding:4px 0;">{{ $booking->room?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;">Tanggal</td>
                                <td style="padding:4px 0;">{{ $booking->booking_date?->format('d M Y') ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;">Jam</td>
                                <td style="padding:4px 0;">{{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }}</td>
                            </tr>
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;">Durasi</td>
                                <td style="padding:4px 0;">{{ $booking->duration_hours }} jam</td>
                            </tr>
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;">Status</td>
                                <td style="padding:4px 0;font-weight:bold;color:#047857;">{{ ucfirst($transaction?->payment_status ?? 'paid') }}</td>
                            </tr>
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;">Metode pembayaran</td>
                                <td style="padding:4px 0;">{{ strtoupper((string) ($transaction?->payment_method ?? '-')) }}</td>
                            </tr>
                            @if($transaction?->paid_at)
                                <tr>
                                    <td style="padding:4px 0;color:#6b7280;">Waktu pembayaran</td>
                                    <td style="padding:4px 0;">{{ $transaction->paid_at->format('d M Y H:i') }}</td>
                                </tr>
                            @endif
                            @if($transaction?->midtrans_transaction_id)
                                <tr>
                                    <td style="padding:4px 0;color:#6b7280;">Referensi transaksi</td>
                                    <td style="padding:4px 0;">{{ $transaction->midtrans_transaction_id }}</td>
                                </tr>
                            @endif
                        </table>

                        <h3 style="margin:24px 0 8px;font-size:15px;color:#111827;">Rincian biaya</h3>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse;">
                            <tr>
                                <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Sewa ruangan ({{ $booking->duration_hours }} jam)</td>
                                <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;text-align:right;">{{ $formatRupiah($booking->room_price_per_hour * $booking->duration_hours) }}</td>
                            </tr>
                            @foreach($booking->items as $item)
                                <tr>
                                    <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">{{ $item->item_name }} × {{ $item->quantity }}</td>
                                    <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;text-align:right;">{{ $formatRupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                            @if($booking->bundle)
                                <tr>
                                    <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Paket {{ $booking->bundle->name }}</td>
                                    <td style="padding:8px 0;border-bottom:1px solid #e5e7eb;text-align:right;">{{ $formatRupiah($booking->bundle_price) }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td style="padding:12px 0;font-size:16px;font-weight:bold;color:#111827;">Total bayar</td>
                                <td style="padding:12px 0;text-align:right;font-size:18px;font-weight:bold;color:#111827;">{{ $formatRupiah($transaction?->amount ?? $booking->total_amount) }}</td>
                            </tr>
                        </table>

                        <p style="margin:24px 0 0;font-size:12px;color:#6b7280;">
                            Invoice ini dikirim otomatis setelah pembayaran berhasil. Simpan email ini sebagai bukti pembayaran.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="background:#f9fafb;padding:16px 28px;font-size:12px;color:#6b7280;">
                        {{ config('app.name', 'BookPlay') }} &middot; Invoice {{ $booking->booking_code }}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>