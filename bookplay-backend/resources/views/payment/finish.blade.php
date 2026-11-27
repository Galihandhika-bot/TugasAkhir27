<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Status Pembayaran - PlayBook</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-background p-6">
@php
    $success = in_array($transactionStatus, ['settlement', 'capture'], true);
    $pending = in_array($transactionStatus, ['pending'], true);
    $deepLink = 'ukomp://payment/finish' . ($query ? '?' . $query : '');
@endphp
<div class="w-full max-w-md rounded-xl bg-surface p-8 shadow-lg text-center">
    <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full {{ $success ? 'bg-mint text-success' : ($pending ? 'bg-warning-light text-warning' : 'bg-error-light text-error') }}">
        <svg class="size-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            @if ($success)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
            @elseif ($pending)
                <circle cx="12" cy="12" r="10" stroke-width="2.5" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 16v-4M12 8h.01" />
            @else
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M18 6 6 18M6 6l12 12" />
            @endif
        </svg>
    </div>
    <h1 class="mb-2 text-lg font-semibold">
        @if ($success)
            Pembayaran berhasil
        @elseif ($pending)
            Pembayaran sedang diproses
        @else
            Pembayaran belum selesai
        @endif
    </h1>
    <p class="mb-4 text-sm text-text-muted">
        @if ($success)
            Pembayaran sudah diterima. Kembali ke aplikasi PlayBook untuk melihat tiket dan status booking.
        @elseif ($pending)
            Selesaikan pembayaran sesuai instruksi. Status akan diperbarui otomatis di aplikasi.
        @else
            Pembayaran dibatalkan atau gagal. Kembali ke aplikasi untuk mencoba lagi.
        @endif
    </p>
    @if ($orderId !== '')
        <div class="mb-5 text-xs text-text-muted">Order ID: {{ $orderId }}</div>
    @endif
    <a class="block rounded-lg bg-primary px-5 py-3 text-base font-medium text-white hover:bg-primary/90" href="{{ $deepLink }}">Kembali ke aplikasi</a>
    <p class="mt-4 text-xs text-text-muted">Jika aplikasi tidak terbuka otomatis, tekan tombol di atas.</p>
</div>
<script>
    (function () {
        var link = @json($deepLink);
        setTimeout(function () { window.location.href = link; }, 800);
    })();
</script>
</body>
</html>