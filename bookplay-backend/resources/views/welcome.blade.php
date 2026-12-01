<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'PlayBook') }}</title>
    @vite(['resources/css/app.css'])
    <link rel="icon" href="{{ asset('favicon.ico?v=2') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/playbook-logo-32.png?v=2') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png?v=2') }}">
</head>
<body class="flex min-h-screen flex-col bg-background text-text-primary antialiased">
    <header class="border-b border-border-subtle bg-surface">
        <div class="mx-auto flex h-16 w-full max-w-5xl items-center justify-between px-6">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('brand/playbook-logo-32.png?v=2') }}" alt="PlayBook" width="32" height="32" class="size-8 rounded-md">
                <span class="text-sm font-semibold">PlayBook</span>
            </div>
            <a href="{{ route('admin.login') }}" class="text-sm font-medium text-text-secondary hover:text-text-primary">Masuk admin</a>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center px-6 py-16">
        <div class="grid items-center gap-12 lg:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-secondary">Booking ruang PlayStation</p>
                <h1 class="mt-3 text-4xl font-semibold leading-tight sm:text-5xl">Pesan room, tambah F&amp;B, main tanpa antre.</h1>
                <p class="mt-4 max-w-md text-base leading-relaxed text-text-secondary">
                    PlayBook membantu pelanggan melihat ketersediaan room secara langsung, membayar online, dan check-in dengan QR code.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.login') }}"
                       class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90">
                        Buka dasbor admin
                    </a>
                    <a href="https://play.google.com/store" rel="noopener"
                       class="inline-flex items-center gap-2 rounded-md border border-border-strong bg-surface px-4 py-2.5 text-sm font-medium text-text-primary transition-colors hover:bg-surface-sunken">
                        Unduh aplikasi Android
                    </a>
                </div>
            </div>

            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach ([
                    ['Ketersediaan langsung', 'Slot yang sudah terisi langsung tertutup untuk pelanggan lain.'],
                    ['Pembayaran Midtrans', 'QRIS, virtual account, dan e-wallet dalam satu alur.'],
                    ['Check-in QR', 'Staf memindai tiket, sesi mulai tercatat otomatis.'],
                    ['Laporan harian', 'Pendapatan, okupansi, dan F&amp;B terlaris dalam satu halaman.'],
                ] as [$title, $body])
                    <div class="rounded-lg border border-border-subtle bg-surface p-4 shadow-sm">
                        <dt class="text-sm font-semibold text-text-primary">{{ $title }}</dt>
                        <dd class="mt-1 text-sm leading-relaxed text-text-secondary">{{ $body }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </main>

    <footer class="border-t border-border-subtle bg-surface">
        <div class="mx-auto flex w-full max-w-5xl flex-col items-center justify-between gap-2 px-6 py-5 text-xs text-text-muted sm:flex-row">
            <p>&copy; {{ date('Y') }} PlayBook. Semua hak dilindungi.</p>
            <p>Bandung, Indonesia</p>
        </div>
    </footer>
</body>
</html>
