@php
    $input = 'w-full rounded-md border bg-surface px-3 py-2.5 text-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-2 focus:ring-primary/15';
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa kata sandi — PlayBook Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background text-text-primary antialiased">
    <div id="toast-root" class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"></div>

    <div class="flex min-h-screen items-center justify-center p-6">
        <div class="w-full max-w-sm">
            <a href="{{ route('admin.login') }}" class="mb-6 inline-flex items-center gap-2 text-sm text-text-secondary hover:text-text-primary">
                <x-icon name="arrow-left" class="size-4" />
                Kembali ke halaman masuk
            </a>

            <h1 class="text-xl font-semibold">Lupa kata sandi?</h1>
            <p class="mt-1 text-sm text-text-secondary">
                Masukkan email admin. Kami kirim tautan untuk membuat kata sandi baru.
            </p>

            <form method="post" action="{{ route('admin.password.email') }}" class="mt-7 space-y-4" novalidate>
                @csrf

                <x-field name="email" label="Email" required>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                           class="{{ $input }} {{ $errors->has('email') ? 'border-error' : 'border-border-strong focus:border-primary' }}"
                           placeholder="nama@playbook.id">
                </x-field>

                <x-app-button type="submit" class="w-full">
                    Kirim tautan reset
                </x-app-button>
            </form>

            <p class="mt-6 text-xs leading-relaxed text-text-muted">
                Hanya akun admin aktif yang menerima tautan. Tautan berlaku 60 menit dan bisa dipakai satu kali.
            </p>
        </div>
    </div>
</body>
</html>
