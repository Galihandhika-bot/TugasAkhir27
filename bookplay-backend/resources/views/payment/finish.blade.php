<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Status pembayaran · PlayBook</title>
    @vite(['resources/css/app.css'])
    <link rel="icon" href="{{ asset('favicon.ico?v=2') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/playbook-logo-32.png?v=2') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png?v=2') }}">
</head>
<body class="min-h-screen bg-background text-text-primary">
@php
    use Illuminate\Support\Carbon;

    $success = in_array($transactionStatus, ['settlement', 'capture'], true);
    $pending = in_array($transactionStatus, ['pending'], true);
    $deepLink = 'ukomp://payment/finish' . ($query ? '?' . $query : '');

    $booking = $transaction?->booking;
    $amount = $transaction?->amount ?: $booking?->total_amount;
    $roomName = $booking?->room?->name;

    [$title, $note] = match (true) {
        $success => ['Pembayaran diterima', 'Tiket sudah aktif. Halaman ini boleh ditutup, tiket tetap ada di menu Tiket aplikasi.'],
        $pending => ['Menunggu pembayaran', 'Selesaikan pembayaran di aplikasi. Status di halaman ini ikut berubah setelah pembayaran masuk.'],
        default => ['Pembayaran tidak selesai', 'Pembayaran dibatalkan atau kedaluwarsa. Buka aplikasi untuk mencoba lagi.'],
    };

    $statusLabel = $success ? 'Lunas' : ($pending ? 'Menunggu' : 'Gagal');
    $statusTone = $success ? 'bg-mint text-success' : ($pending ? 'bg-warning-light text-warning' : 'bg-error-light text-error');

    $schedule = null;
    if ($booking?->booking_date) {
        $date = Carbon::parse($booking->booking_date)->locale('id')->translatedFormat('j M Y');
        $start = substr((string) $booking->start_time, 0, 5);
        $end = substr((string) $booking->end_time, 0, 5);
        $schedule = $date . ' · ' . $start . '–' . $end;
    }

    $rows = array_values(array_filter([
        $roomName ? ['Ruangan', $roomName] : null,
        $schedule ? ['Jadwal', $schedule] : null,
        $booking?->booking_code ? ['Kode booking', $booking->booking_code] : null,
    ]));
@endphp

<main class="mx-auto w-full max-w-[420px] px-5 py-9">
    <div class="flex items-center gap-2">
        <img src="{{ asset('brand/playbook-logo-32.png?v=2') }}" alt="PlayBook" width="28" height="28" class="size-7 rounded-sm">
        <span class="text-sm font-semibold tracking-tight">PlayBook</span>
    </div>

    <p class="mt-9 text-[11px] font-medium uppercase tracking-[0.14em] text-text-tertiary">Status pembayaran</p>
    <h1 class="mt-1.5 text-[22px] font-semibold leading-7">{{ $title }}</h1>

    @if ($amount)
        <p class="tnum mt-3 text-[30px] font-semibold leading-9">Rp{{ number_format((int) $amount, 0, ',', '.') }}</p>
    @endif

    @if ($orderId !== '')
        <p class="mt-1 text-[13px] text-text-tertiary">Order <span class="tnum">{{ $orderId }}</span></p>
    @endif

    <dl class="mt-8 border-t border-border-subtle text-sm">
        <div class="flex items-center justify-between gap-3 border-b border-border-subtle py-2.5">
            <dt class="text-text-secondary">Status</dt>
            <dd>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $statusTone }}">
                    <span class="size-1.5 rounded-full bg-current"></span>{{ $statusLabel }}
                </span>
            </dd>
        </div>
        @foreach ($rows as [$label, $value])
            <div class="flex items-baseline justify-between gap-4 border-b border-border-subtle py-2.5">
                <dt class="shrink-0 text-text-secondary">{{ $label }}</dt>
                <dd class="min-w-0 text-right font-medium">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <a href="{{ $deepLink }}"
       class="mt-8 flex h-11 w-full items-center justify-center gap-2 rounded-sm bg-primary text-sm font-semibold text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
        Buka aplikasi
        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M13 6l6 6-6 6" />
        </svg>
    </a>

    <p class="mt-3 text-[13px] leading-relaxed text-text-secondary">{{ $note }}</p>
</main>

<footer class="mx-auto w-full max-w-[420px] px-5 pb-9">
    <p class="border-t border-border-subtle pt-4 text-xs leading-relaxed text-text-tertiary">
        Ada yang tidak cocok? Tunjukkan order di atas ke kasir PlayBook.
    </p>
</footer>

<script>
    (function () {
        var link = @json($deepLink);
        if (link.indexOf('://') > -1) {
            setTimeout(function () { window.location.href = link; }, 1400);
        }
    })();
</script>
</body>
</html>
