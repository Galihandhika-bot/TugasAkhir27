<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Google Authenticator — PlayBook Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('favicon.ico?v=2') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/playbook-logo-32.png?v=2') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png?v=2') }}">
</head>
<body class="min-h-screen bg-background text-text-primary antialiased">
    <div id="toast-root" class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"></div>

    <main class="flex min-h-screen items-center justify-center px-5 py-10 sm:py-14">
      <div class="w-full max-w-[440px]">
        <div class="rounded-lg border border-border-subtle bg-surface p-6 shadow-sm sm:p-8">
        <header class="flex items-center gap-2.5">
            <img src="{{ asset('brand/playbook-logo-32.png?v=2') }}" alt="PlayBook" width="32" height="32" class="size-8 rounded-md">
            <span class="text-sm font-semibold tracking-tight">PlayBook</span>
            <span class="ml-1 rounded-full border border-border-strong px-2 py-0.5 text-[10px] font-medium uppercase tracking-[0.12em] text-text-secondary">
                Console staf
            </span>
        </header>

        <h1 class="mt-6 text-2xl font-semibold leading-9 tracking-tight">Kode Google Authenticator</h1>
        <p class="mt-1.5 text-sm text-text-secondary">
            Buka aplikasi <span class="font-medium text-text-primary">Google Authenticator</span> di ponsel,
            lalu masukkan kode 6 digit untuk akun
            <span class="font-medium text-text-primary">{{ $email }}</span>.
        </p>

        @if ($errors->any())
            <div role="alert" class="mt-6 flex items-start gap-2.5 rounded-sm border border-error/25 bg-error-light px-3.5 py-3">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-error" />
                <p class="text-[13px] leading-5 text-text-primary">{{ $errors->first() }}</p>
            </div>
        @endif

        <form method="post" action="{{ route('admin.two-factor.verify') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            <div>
                <div class="mb-1.5 flex items-baseline justify-between gap-3">
                    <label for="code" class="block text-xs font-medium text-text-secondary">Kode 6 digit</label>
                    <span class="flex items-center gap-1.5 text-[11px] text-text-muted" aria-hidden="true">
                        <span id="totp-bar" class="h-1 w-16 overflow-hidden rounded-full bg-surface-variant">
                            <span id="totp-bar-fill" class="block h-full rounded-full bg-primary" style="width:100%"></span>
                        </span>
                        <span id="totp-seconds" class="tnum">{{ $secondsRemaining }}s</span>
                    </span>
                </div>
                <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6"
                       autocomplete="one-time-code" required autofocus
                       aria-describedby="code-hint"
                       @error('code') aria-invalid="true" @enderror
                       class="tnum h-12 w-full rounded-sm border bg-surface px-3 text-center text-lg font-semibold tracking-[0.4em] text-text-primary placeholder:tracking-normal placeholder:text-text-tertiary transition-colors focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 {{ $errors->has('code') ? 'border-error' : 'border-border-strong' }}"
                       placeholder="000000">
                <p id="code-hint" class="mt-1.5 text-xs text-text-muted">
                    Kode berganti setiap 30 detik. Pastikan jam ponsel memakai waktu otomatis.
                </p>
            </div>

            <x-app-button type="submit" size="lg" class="w-full" data-loading-button>
                Verifikasi dan masuk
            </x-app-button>
        </form>

        <details class="mt-5 rounded-sm border border-border-subtle bg-surface-sunken/60 px-3.5 py-3">
            <summary class="cursor-pointer text-xs font-medium text-secondary">Kehilangan akses Google Authenticator?</summary>
            <p class="mt-2 text-xs leading-relaxed text-text-muted">
                Gunakan salah satu kode pemulihan yang kamu simpan saat aktivasi. Setiap kode hanya bisa dipakai sekali.
            </p>
            <form method="post" action="{{ route('admin.two-factor.recovery') }}" class="mt-2.5 flex flex-wrap items-center gap-2">
                @csrf
                <label class="sr-only" for="recovery_code">Kode pemulihan</label>
                <input id="recovery_code" name="recovery_code" type="text" maxlength="32" required
                       autocomplete="off" spellcheck="false"
                       @error('recovery_code') aria-invalid="true" @enderror
                       class="h-9 w-full min-w-0 flex-1 rounded-sm border bg-surface px-2.5 font-mono text-sm uppercase tracking-wider text-text-primary placeholder:normal-case placeholder:tracking-normal placeholder:text-text-tertiary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 sm:w-auto {{ $errors->has('recovery_code') ? 'border-error' : 'border-border-strong' }}"
                       placeholder="ABCD-EFGH">
                <x-app-button type="submit" size="sm" variant="secondary">Pakai kode</x-app-button>
            </form>
            <p class="mt-2 text-[11px] text-text-muted">
                Tidak punya kode pemulihan? Minta super admin mereset 2FA akunmu lewat menu Staf.
            </p>
        </details>

        <form method="post" action="{{ route('admin.two-factor.cancel') }}" class="mt-4">
            @csrf
            <button type="submit" class="tap-target text-xs font-medium text-text-muted hover:text-text-primary">
                Batal, kembali ke halaman masuk
            </button>
        </form>

        </div>

        <footer class="mt-6 text-center text-xs text-text-muted">
            &copy; {{ date('Y') }} PlayBook · Akses khusus staf
        </footer>
      </div>
    </main>

    <script>
        // Indikator waktu: sisa detik pada jendela TOTP 30 detik berjalan.
        (function () {
            var period = {{ (int) $period }};
            var remaining = {{ (int) $secondsRemaining }};
            var fill = document.getElementById('totp-bar-fill');
            var label = document.getElementById('totp-seconds');
            var startedAt = Date.now();

            function tick() {
                var elapsed = Math.floor((Date.now() - startedAt) / 1000);
                var left = ((remaining - elapsed) % period + period) % period;
                if (fill) fill.style.width = Math.round((left / period) * 100) + '%';
                if (label) label.textContent = (left === 0 ? period : left) + 's';
            }

            tick();
            setInterval(tick, 1000);
        })();
    </script>
</body>
</html>
