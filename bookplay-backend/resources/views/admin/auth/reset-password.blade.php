@php
    $input = 'w-full rounded-md border bg-surface px-3 py-2.5 text-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-2 focus:ring-primary/15';
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur ulang kata sandi — PlayBook Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background text-text-primary antialiased">
    <div id="toast-root" class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"></div>

    <div class="flex min-h-screen items-center justify-center p-6">
        <div class="w-full max-w-sm">
            <h1 class="text-xl font-semibold">Buat kata sandi baru</h1>
            <p class="mt-1 text-sm text-text-secondary">Minimal 8 karakter. Gunakan kombinasi yang tidak dipakai di layanan lain.</p>

            <form method="post" action="{{ route('admin.password.store') }}" class="mt-7 space-y-4" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <x-field name="email" label="Email" required>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                           class="{{ $input }} {{ $errors->has('email') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                </x-field>

                <x-field name="password" label="Kata sandi baru" required hint="Minimal 8 karakter.">
                    <input id="password" name="password" type="password" autocomplete="new-password" required autofocus
                           @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                           class="{{ $input }} {{ $errors->has('password') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                </x-field>

                <x-field name="password_confirmation" label="Ulangi kata sandi" required>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                           class="{{ $input }} border-border-strong focus:border-primary">
                </x-field>

                <x-app-button type="submit" class="w-full">
                    Simpan kata sandi
                </x-app-button>
            </form>

            <p class="mt-6 text-xs text-text-muted">
                Setelah tersimpan, kamu diarahkan ke halaman masuk untuk login dengan kata sandi baru.
            </p>
        </div>
    </div>
</body>
</html>
