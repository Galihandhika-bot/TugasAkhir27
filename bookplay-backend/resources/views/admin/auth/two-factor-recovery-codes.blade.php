<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode pemulihan — PlayBook Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('favicon.ico?v=2') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/playbook-logo-32.png?v=2') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png?v=2') }}">
</head>
<body class="min-h-screen bg-background text-text-primary antialiased">
    <div id="toast-root" class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"></div>

    <main class="flex min-h-screen items-center justify-center px-5 py-10 sm:py-14">
      <div class="w-full max-w-[520px]">
        <header class="flex items-center gap-2.5">
            <img src="{{ asset('brand/playbook-logo-32.png?v=2') }}" alt="PlayBook" width="32" height="32" class="size-8 rounded-md">
            <span class="text-sm font-semibold tracking-tight">PlayBook</span>
            <span class="ml-1 rounded-full border border-border-strong px-2 py-0.5 text-[10px] font-medium uppercase tracking-[0.12em] text-text-muted">
                Console staf
            </span>
        </header>

        <h1 class="mt-8 text-[22px] font-semibold leading-8 tracking-tight">Simpan kode pemulihan</h1>
        <p class="mt-1.5 text-sm text-text-secondary">
            Google Authenticator sudah aktif. Kode di bawah adalah satu-satunya cara masuk kalau kamu
            kehilangan akses aplikasi. Setiap kode hanya bisa dipakai <span class="font-medium text-text-primary">satu kali</span>.
        </p>

        <div class="mt-6 rounded-sm border border-warning/30 bg-warning-light px-3.5 py-3">
            <p class="text-[13px] leading-5 text-text-primary">
                Kode ini ditampilkan sekali dan tidak bisa dilihat lagi. Simpan di pengelola kata sandi
                atau cetak dan simpan di tempat aman.
            </p>
        </div>

        <ul id="codes" class="mt-5 grid grid-cols-1 gap-2 sm:grid-cols-2">
            @foreach ($codes as $code)
                <li class="rounded-sm border border-border-strong bg-surface-sunken px-3 py-2 font-mono text-sm tracking-[0.1em] text-text-primary">
                    {{ $code }}
                </li>
            @endforeach
        </ul>

        <button type="button" id="copy-codes"
                class="mt-3 rounded-sm border border-border-strong bg-surface px-3 py-2 text-xs font-medium text-text-secondary transition-colors hover:bg-surface-sunken">
            Salin semua kode
        </button>

        <form method="post" action="{{ route('admin.two-factor.recovery-codes.done') }}" class="mt-6">
            @csrf
            <x-app-button type="submit" size="lg" class="w-full" data-loading-button>
                Saya sudah menyimpan, lanjut ke dasbor
            </x-app-button>
        </form>

        <footer class="mt-8 border-t border-border-subtle pt-4 text-xs text-text-muted">
            &copy; {{ date('Y') }} PlayBook · Akses khusus staf
        </footer>
      </div>
    </main>

    <script>
        (function () {
            var button = document.getElementById('copy-codes');
            var codes = Array.prototype.map.call(
                document.querySelectorAll('#codes li'),
                function (item) { return item.textContent.trim(); }
            ).join('\n');

            if (!button) return;

            button.addEventListener('click', function () {
                var done = function () {
                    button.textContent = 'Tersalin';
                    setTimeout(function () { button.textContent = 'Salin semua kode'; }, 1600);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(codes).then(done).catch(done);
                } else {
                    var area = document.createElement('textarea');
                    area.value = codes;
                    document.body.appendChild(area);
                    area.select();
                    try { document.execCommand('copy'); } catch (e) {}
                    document.body.removeChild(area);
                    done();
                }
            });
        })();
    </script>
</body>
</html>
