@php
    $formatRupiah = fn ($value) => 'Rp ' . number_format((int) $value, 0, ',', '.');
    $transaction = $booking->transaction;
    $date = $booking->booking_date
        ? \Illuminate\Support\Carbon::parse($booking->booking_date)->locale('id')->translatedFormat('j M Y')
        : '-';
@endphp
PlayBook - Invoice {{ $booking->booking_code }}

Hai {{ $booking->user?->name ?? 'Player' }},

Pembayaran booking {{ $booking->booking_code }} sudah kami terima.

Status     : LUNAS ({{ strtoupper((string) ($transaction?->payment_method ?? '-')) }})
Cabang     : {{ $booking->branch?->name ?? '-' }}
@if ($booking->branch?->address)
Alamat     : {{ $booking->branch->address }}
@endif
@if ($booking->branch?->phone)
Telepon    : {{ $booking->branch->phone }}
@endif
Ruangan    : {{ $booking->room?->name ?? '-' }}
Tanggal    : {{ $date }}
Jam        : {{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }} ({{ $booking->duration_hours }} jam)

Rincian biaya:
@if ($booking->bundlePrice > 0)
- Paket {{ $booking->bundle?->name }}: {{ $formatRupiah($booking->bundle_price) }}
@else
- Sewa ruangan ({{ $booking->duration_hours }} jam): {{ $formatRupiah($booking->room_price_per_hour * $booking->duration_hours) }}
@endif
@foreach ($booking->items as $item)
- {{ $item->item_name }} x {{ $item->quantity }}: {{ $formatRupiah($item->subtotal) }}
@endforeach

Total dibayar: {{ $formatRupiah($transaction?->amount ?? $booking->total_amount) }}

Invoice resmi (PDF) kami lampirkan di email ini. Simpan email ini sebagai bukti pembayaran.
Tunjukkan QR tiket di aplikasi saat datang ke kasir.

Email ini dikirim otomatis oleh sistem PlayBook.
