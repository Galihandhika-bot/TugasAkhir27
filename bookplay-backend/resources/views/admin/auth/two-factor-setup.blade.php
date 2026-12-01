<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aktifkan Google Authenticator — PlayBook Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('favicon.ico?v=2') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/playbook-logo-32.png?v=2') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png?v=2') }}">
</head>
<body class="min-h-screen bg-background text-text-primary antialiased">
    <div id="toast-root" class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"></div>

    <main class="flex min-h-screen items-center justify-center px-5 py-10 sm:py-14">
      <div class="w-full max-w-[480px]">
        <header class="flex items-center gap-2.5">
            <img src="{{ asset('brand/playbook-logo-32.png?v=2') }}" alt="PlayBook" width="32" height="32" class="size-8 rounded-md">
            <span class="text-sm font-semibold tracking-tight">PlayBook</span>
            <span class="ml-1 rounded-full border border-border-strong px-2 py-0.5 text-[10px] font-medium uppercase tracking-[0.12em] text-text-muted">
                Console staf
            </span>
        </header>

        <h1 class="mt-8 text-[22px] font-semibold leading-8 tracking-tight">Aktifkan Google Authenticator</h1>
        <p class="mt-1.5 text-sm text-text-secondary">
            Akun administrator wajib memakai kode 6 digit dari Google Authenticator setiap kali masuk.
            Aktifkan sekarang untuk <span class="font-medium text-text-primary">{{ $email }}</span>.
        </p>

        @if (session('status'))
            <div role="status" class="mt-6 flex items-start gap-2.5 rounded-sm border border-success/25 bg-success-light px-3.5 py-3">
                <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-success" />
                <p class="text-[13px] leading-5 text-text-primary">{{ session('status') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mt-6 flex items-start gap-2.5 rounded-sm border border-error/25 bg-error-light px-3.5 py-3">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-error" />
                <p class="text-[13px] leading-5 text-text-primary">{{ $errors->first() }}</p>
            </div>
        @endif

        <ol class="mt-6 space-y-1 text-xs text-text-muted">
            <li>1. Pasang <span class="font-medium text-text-secondary">Google Authenticator</span> (Android/iOS).</li>
            <li>2. Pindai QR di bawah, atau ketik kunci manual.</li>
            <li>3. Masukkan kode 6 digit yang muncul untuk mengonfirmasi.</li>
        </ol>

        <div class="mt-4 flex flex-col items-center rounded-sm border border-border-strong bg-white p-4">
            <div id="qr" class="grid size-[196px] place-items-center bg-white" aria-label="QR Google Authenticator"></div>
            <p id="qr-fallback" class="mt-2 hidden text-center text-xs text-error">
                QR gagal dimuat. Gunakan kunci manual di bawah.
            </p>
        </div>

        <div class="mt-4">
            <p class="text-xs font-medium text-text-secondary">Kunci manual (masukkan manual di aplikasi)</p>
            <div class="mt-1.5 flex items-center gap-2">
                <code id="totp-secret"
                      class="min-w-0 flex-1 break-all rounded-sm border border-border-strong bg-surface-sunken px-2.5 py-2 font-mono text-[13px] tracking-[0.08em] text-text-primary">{{ $secret }}</code>
                <button type="button" id="copy-secret"
                        class="shrink-0 rounded-sm border border-border-strong bg-surface px-2.5 py-2 text-xs font-medium text-text-secondary transition-colors hover:bg-surface-sunken">
                    Salin
                </button>
            </div>
            <p class="mt-1.5 text-[11px] text-text-muted">
                Akun: <span class="font-medium text-text-secondary">{{ $email }}</span> · Penerbit: PlayBook · SHA1 · 6 digit · 30 detik
            </p>
        </div>

        <form method="post" action="{{ route('admin.two-factor.confirm') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            <div>
                <label for="code" class="mb-1.5 block text-xs font-medium text-text-secondary">Kode 6 digit dari aplikasi</label>
                <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6"
                       autocomplete="one-time-code" required autofocus
                       aria-describedby="code-hint"
                       @error('code') aria-invalid="true" @enderror
                       class="tnum h-12 w-full rounded-sm border bg-surface px-3 text-center text-lg font-semibold tracking-[0.4em] text-text-primary placeholder:tracking-normal placeholder:text-text-tertiary transition-colors focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 {{ $errors->has('code') ? 'border-error' : 'border-border-strong' }}"
                       placeholder="000000">
                <p id="code-hint" class="mt-1.5 text-xs text-text-muted">
                    Kunci rahasia tidak akan ditampilkan lagi setelah aktivasi selesai.
                </p>
            </div>

            <x-app-button type="submit" size="lg" class="w-full" data-loading-button>
                Aktifkan dan masuk
            </x-app-button>
        </form>

        @guest
            <form method="post" action="{{ route('admin.two-factor.cancel') }}" class="mt-4">
                @csrf
                <button type="submit" class="text-xs font-medium text-text-muted hover:text-text-primary">
                    Batal, kembali ke halaman masuk
                </button>
            </form>
        @endguest

        <footer class="mt-8 border-t border-border-subtle pt-4 text-xs text-text-muted">
            &copy; {{ date('Y') }} PlayBook · Akses khusus staf
        </footer>
      </div>
    </main>

    <script src="{{ asset('vendor/qrcodejs/qrcode.min.js') }}"></script>
    <script>
        (function () {
            var uri = @json($otpauthUri);
            var holder = document.getElementById('qr');
            var fallback = document.getElementById('qr-fallback');
            var secret = document.getElementById('totp-secret');
            var copy = document.getElementById('copy-secret');

            try {
                new QRCode(holder, {
                    text: uri,
                    width: 196,
                    height: 196,
                    colorDark: '#102A43',
                    colorLight: '#FFFFFF',
                    correctLevel: QRCode.CorrectLevel.M
                });
            } catch (error) {
                if (fallback) fallback.classList.remove('hidden');
            }

            if (copy && secret) {
                copy.addEventListener('click', function () {
                    var text = secret.textContent.replace(/\s+/g, '').trim();
                    var done = function () {
                        copy.textContent = 'Tersalin';
                        setTimeout(function () { copy.textContent = 'Salin'; }, 1600);
                    };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(text).then(done).catch(done);
                    } else {
                        var area = document.createElement('textarea');
                        area.value = text;
                        document.body.appendChild(area);
                        area.select();
                        try { document.execCommand('copy'); } catch (e) {}
                        document.body.removeChild(area);
                        done();
                    }
                });
            }
        })();
    </script>
</body>
</html>
