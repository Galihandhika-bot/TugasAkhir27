<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — PlayBook Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('favicon.ico?v=2') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/playbook-logo-32.png?v=2') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png?v=2') }}">
</head>
<body class="min-h-screen bg-background text-text-primary antialiased">
    <div id="toast-root" class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"></div>

    {{-- Satu kolom, mengalir ke bawah: formulir dulu supaya langsung bisa dipakai,
         ringkasan operasional di bawahnya sebagai konteks tambahan. --}}
    <main class="flex min-h-screen items-center justify-center px-5 py-10 sm:py-14">
      <div class="w-full max-w-[440px]">
        <header class="flex items-center gap-2.5">
            <img src="{{ asset('brand/playbook-logo-32.png?v=2') }}" alt="PlayBook" width="32" height="32" class="size-8 rounded-md">
            <span class="text-sm font-semibold tracking-tight">PlayBook</span>
            <span class="ml-1 rounded-full border border-border-strong px-2 py-0.5 text-[10px] font-medium uppercase tracking-[0.12em] text-text-muted">
                Console staf
            </span>
        </header>

        <h1 class="mt-8 text-[22px] font-semibold leading-8 tracking-tight">Masuk ke dasbor</h1>
        <p class="mt-1.5 text-sm text-text-secondary">Masuk dengan email dan kata sandi akun admin, lalu masukkan kode 6 digit dari <span class="font-medium text-text-primary">Google Authenticator</span>.</p>

        @if (session('success'))
            <div role="status" class="mt-6 flex items-start gap-2.5 rounded-sm border border-success/25 bg-success-light px-3.5 py-3">
                <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-success" />
                <p class="text-[13px] leading-5 text-text-primary">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mt-6 flex items-start gap-2.5 rounded-sm border border-error/25 bg-error-light px-3.5 py-3">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-error" />
                <p class="text-[13px] leading-5 text-text-primary">{{ $errors->first() }}</p>
            </div>
        @endif

        <form method="post" action="{{ route('admin.login.store') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-xs font-medium text-text-secondary">Email akun</label>
                <input id="email" name="email" type="email" value="{{ old('email', session('registered_email')) }}"
                       autocomplete="username" inputmode="email" required autofocus
                       aria-describedby="email-error"
                       @error('email') aria-invalid="true" @enderror
                       class="h-10 w-full rounded-sm border bg-surface px-3 text-sm text-text-primary placeholder:text-text-tertiary transition-colors focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 {{ $errors->has('email') ? 'border-error' : 'border-border-strong' }}"
                       placeholder="email yang terdaftar">
                @error('email')
                    <p id="email-error" class="mt-1.5 flex items-start gap-1 text-xs text-error">
                        <x-icon name="alert" class="mt-0.5 size-3.5 shrink-0" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div>
                <div class="mb-1.5 flex items-baseline justify-between gap-3">
                    <label for="password" class="block text-xs font-medium text-text-secondary">Kata sandi</label>
                    <a href="{{ route('admin.password.request') }}" class="text-xs font-medium text-secondary hover:underline">Lupa sandi?</a>
                </div>
                <div class="relative">
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                           aria-describedby="password-error"
                           @error('password') aria-invalid="true" @enderror
                           class="h-10 w-full rounded-sm border bg-surface pl-3 pr-11 text-sm text-text-primary placeholder:text-text-tertiary transition-colors focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 {{ $errors->has('password') ? 'border-error' : 'border-border-strong' }}"
                           placeholder="Kata sandi akun">
                    <button type="button" data-toggle-password
                            class="absolute inset-y-0 right-0 grid w-10 place-items-center rounded-r-sm text-text-tertiary transition-colors hover:text-text-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
                            aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <x-icon name="eye" class="size-4" data-icon-show />
                        <x-icon name="eye-off" class="hidden size-4" data-icon-hide />
                    </button>
                </div>
                @error('password')
                    <p id="password-error" class="mt-1.5 flex items-start gap-1 text-xs text-error">
                        <x-icon name="alert" class="mt-0.5 size-3.5 shrink-0" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <label class="flex items-center gap-2 pt-1 text-[13px] text-text-secondary">
                <input name="remember" type="checkbox" value="1"
                       class="size-4 rounded-sm border-border-strong text-primary focus:ring-2 focus:ring-primary/20">
                Ingat perangkat ini
            </label>

            <x-app-button type="submit" size="lg" class="w-full" data-loading-button>
                Masuk
            </x-app-button>
        </form>

        <p class="mt-4 text-xs leading-relaxed text-text-muted">
            Belum punya akun? <a href="{{ route('admin.register') }}" class="font-medium text-secondary hover:underline">Daftar akun admin</a>
            lebih dulu, lalu masuk dengan email tersebut dan aktifkan Google Authenticator pada langkah berikutnya.
            Lupa kata sandi? Gunakan tautan “Lupa sandi?” di atas — verifikasi 2FA tetap diminta setelahnya.
        </p>

        <footer class="mt-8 border-t border-border-subtle pt-4 text-xs text-text-muted">
            &copy; {{ date('Y') }} PlayBook · Akses khusus staf
        </footer>
      </div>
    </main>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = button.parentElement.querySelector('input');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(show));
                button.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                button.querySelector('[data-icon-show]')?.classList.toggle('hidden', show);
                button.querySelector('[data-icon-hide]')?.classList.toggle('hidden', !show);
            });
        });

        document.querySelectorAll('form').forEach((form) => {
            form.addEventListener('submit', () => {
                const btn = form.querySelector('[data-loading-button]');
                if (!btn) return;
                btn.setAttribute('aria-busy', 'true');
                btn.disabled = true;
                const label = btn.querySelector('[data-btn-label]');
                const spinner = btn.querySelector('[data-btn-spinner]');
                if (label) label.textContent = 'Memproses…';
                if (spinner) spinner.classList.remove('hidden');
            });
        });
    </script>
</body>
</html>
