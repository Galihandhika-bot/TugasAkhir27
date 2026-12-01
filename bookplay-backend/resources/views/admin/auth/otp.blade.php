<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi kode — PlayBook Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('favicon.ico?v=2') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/playbook-logo-32.png?v=2') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png?v=2') }}">
</head>
<body class="min-h-screen bg-background text-text-primary antialiased">
    <div id="toast-root" class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"></div>

    <main class="flex min-h-screen items-center justify-center px-5 py-10 sm:py-14">
      <div class="w-full max-w-[440px]">
        <header class="flex items-center gap-2.5">
            <img src="{{ asset('brand/playbook-logo-32.png?v=2') }}" alt="PlayBook" width="32" height="32" class="size-8 rounded-md">
            <span class="text-sm font-semibold tracking-tight">PlayBook</span>
            <span class="ml-1 rounded-full border border-border-strong px-2 py-0.5 text-[10px] font-medium uppercase tracking-[0.12em] text-text-muted">
                Console staf
            </span>
        </header>

        <h1 class="mt-8 text-[22px] font-semibold leading-8 tracking-tight">Verifikasi kode</h1>
        <p class="mt-1.5 text-sm text-text-secondary">
            Kami mengirim kode 6 digit ke <span class="font-medium text-text-primary">{{ $email }}</span>.
            Kode berlaku {{ $expiresIn }} menit dan hanya untuk satu kali masuk.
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

        <form method="post" action="{{ route('admin.otp.verify') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            <div>
                <label for="code" class="mb-1.5 block text-xs font-medium text-text-secondary">Kode verifikasi</label>
                <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6"
                       autocomplete="one-time-code" required autofocus
                       @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
                       class="tnum h-12 w-full rounded-sm border bg-surface px-3 text-center text-lg font-semibold tracking-[0.4em] text-text-primary placeholder:tracking-normal placeholder:text-text-tertiary transition-colors focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 {{ $errors->has('code') ? 'border-error' : 'border-border-strong' }}"
                       placeholder="000000">
                @error('code')
                    <p id="code-error" class="mt-1.5 flex items-start gap-1 text-xs text-error">
                        <x-icon name="alert" class="mt-0.5 size-3.5 shrink-0" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <x-app-button type="submit" size="lg" class="w-full" data-loading-button>
                Verifikasi dan masuk
            </x-app-button>
        </form>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <form method="post" action="{{ route('admin.otp.resend') }}">
                @csrf
                <button type="submit" @disabled($resendIn > 0)
                        class="text-xs font-medium {{ $resendIn > 0 ? 'cursor-not-allowed text-text-tertiary' : 'text-secondary hover:underline' }}">
                    {{ $resendIn > 0 ? "Kirim ulang dalam {$resendIn} detik" : 'Kirim ulang kode' }}
                </button>
            </form>

            <form method="post" action="{{ route('admin.otp.cancel') }}">
                @csrf
                <button type="submit" class="text-xs font-medium text-text-muted hover:text-text-primary">
                    Batal, kembali ke masuk
                </button>
            </form>
        </div>

        <p class="mt-6 text-xs leading-relaxed text-text-muted">
            Tidak menerima kode? Periksa folder spam, atau kirim ulang setelah hitungan selesai.
            Kode hanya berlaku untuk satu kali masuk.
        </p>

        <footer class="mt-8 border-t border-border-subtle pt-4 text-xs text-text-muted">
            &copy; {{ date('Y') }} PlayBook · Akses khusus staf
        </footer>
      </div>
    </main>
</body>
</html>
