@extends('emails.layouts.base', [
    'mailTitle' => 'Invoice ' . $booking->booking_code,
    'eyebrow' => 'Invoice pembayaran',
    'preheader' => 'Pembayaran ' . $booking->booking_code . ' di ' . ($booking->branch?->name ?? 'PlayBook') . ' sudah diterima. Invoice PDF terlampir.',
    'footerNote' => 'Invoice ini dikirim otomatis setelah pembayaran diterima. Simpan email ini sebagai bukti pembayaran yang sah.',
    'helpNote' => 'Ada yang perlu dikoreksi? Balas email ini dengan menyebutkan kode booking ' . $booking->booking_code . '.',
])

@php
    $formatRupiah = fn ($value) => 'Rp ' . number_format((int) $value, 0, ',', '.');
    $transaction = $booking->transaction;
    $date = $booking->booking_date
        ? \Illuminate\Support\Carbon::parse($booking->booking_date)->locale('id')->translatedFormat('j M Y')
        : '-';
    $start = substr((string) $booking->start_time, 0, 5);
    $end = substr((string) $booking->end_time, 0, 5);
@endphp

@section('content')
    <p style="margin:0;font-family:'Segoe UI',Arial,sans-serif;font-size:11px;letter-spacing:1.4px;text-transform:uppercase;color:#7B8794;">
        Pembayaran diterima
    </p>
    <p class="pb-title" style="margin:6px 0 0;font-family:'Segoe UI',Arial,sans-serif;font-size:24px;font-weight:600;color:#102A43;">
        {{ $formatRupiah($transaction?->amount ?? $booking->total_amount) }}
    </p>
    <p style="margin:6px 0 0;font-family:'Segoe UI',Arial,sans-serif;font-size:13px;line-height:1.6;color:#4A5568;">
        Hai {{ $booking->user?->name ?? 'Player' }}, pembayaran booking <strong style="color:#102A43;">{{ $booking->booking_code }}</strong>
        sudah kami terima. Tunjukkan QR tiket di aplikasi saat datang ke kasir.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0 0;">
        <tr>
            <td style="background-color:#F0F8F5;border:1px solid #D6EDE3;border-radius:8px;padding:12px 14px;">
                <p style="margin:0;font-family:'Segoe UI',Arial,sans-serif;font-size:12px;line-height:1.6;color:#1F6B4F;">
                    <strong>Lunas</strong> &middot; {{ strtoupper((string) ($transaction?->payment_method ?? '-')) }}
                    @if ($transaction?->paid_at)
                        &middot; {{ $transaction->paid_at->format('d M Y, H:i') }}
                    @endif
                </p>
            </td>
        </tr>
    </table>

    <p style="margin:22px 0 8px;font-family:'Segoe UI',Arial,sans-serif;font-size:12px;font-weight:600;letter-spacing:0.6px;text-transform:uppercase;color:#7B8794;">
        Jadwal bermain
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-family:'Segoe UI',Arial,sans-serif;font-size:13px;color:#102A43;">
        @foreach (array_values(array_filter([
            ['Cabang', $booking->branch?->name ?? '-'],
            ['Alamat', $booking->branch?->address],
            ['Telepon', $booking->branch?->phone],
            ['Ruangan', $booking->room?->name ?? '-'],
            ['Tanggal', $date],
            ['Jam', $start . ' – ' . $end . ' (' . $booking->duration_hours . ' jam)'],
            ['Kode booking', $booking->booking_code],
        ], fn ($row) => filled($row[1]))) as [$label, $value])
            <tr>
                <td style="padding:7px 0;border-bottom:1px solid #EEF1F6;color:#7B8794;width:38%;">{{ $label }}</td>
                <td style="padding:7px 0;border-bottom:1px solid #EEF1F6;font-weight:600;">{{ $value }}</td>
            </tr>
        @endforeach
    </table>

    <p style="margin:22px 0 8px;font-family:'Segoe UI',Arial,sans-serif;font-size:12px;font-weight:600;letter-spacing:0.6px;text-transform:uppercase;color:#7B8794;">
        Rincian biaya
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-family:'Segoe UI',Arial,sans-serif;font-size:13px;color:#102A43;">
        @if ($booking->bundlePrice > 0)
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #EEF1F6;color:#4A5568;">Paket {{ $booking->bundle?->name }}</td>
                <td style="padding:8px 0;border-bottom:1px solid #EEF1F6;text-align:right;">{{ $formatRupiah($booking->bundle_price) }}</td>
            </tr>
        @else
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #EEF1F6;color:#4A5568;">Sewa ruangan ({{ $booking->duration_hours }} jam)</td>
                <td style="padding:8px 0;border-bottom:1px solid #EEF1F6;text-align:right;">{{ $formatRupiah($booking->room_price_per_hour * $booking->duration_hours) }}</td>
            </tr>
        @endif
        @foreach ($booking->items as $item)
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #EEF1F6;color:#4A5568;">{{ $item->item_name }} × {{ $item->quantity }}</td>
                <td style="padding:8px 0;border-bottom:1px solid #EEF1F6;text-align:right;">{{ $formatRupiah($item->subtotal) }}</td>
            </tr>
        @endforeach
        <tr>
            <td style="padding:12px 0 0;font-weight:600;">Total dibayar</td>
            <td style="padding:12px 0 0;text-align:right;font-size:16px;font-weight:700;">{{ $formatRupiah($transaction?->amount ?? $booking->total_amount) }}</td>
        </tr>
    </table>

    <p style="margin:22px 0 0;font-family:'Segoe UI',Arial,sans-serif;font-size:12px;line-height:1.65;color:#7B8794;">
        Invoice resmi dalam format PDF kami lampirkan di email ini.
        @if ($transaction?->midtrans_transaction_id)
            Referensi pembayaran: <span style="color:#4A5568;">{{ $transaction->midtrans_transaction_id }}</span>.
        @endif
    </p>
@endsection
