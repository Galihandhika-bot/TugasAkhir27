<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses ditolak — PlayBook</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-background px-6 text-text-primary">
    <div class="w-full max-w-md rounded-lg border border-border-subtle bg-surface p-8 text-center shadow-sm">
        <span class="mx-auto grid size-12 place-items-center rounded-full bg-error-light text-error">
            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
        </span>

        <h1 class="mt-4 text-lg font-semibold">Akses ditolak</h1>
        <p class="mt-1.5 text-sm text-text-secondary">
            Akun ini tidak memiliki izin untuk membuka halaman tersebut. Hubungi admin lain bila akses memang dibutuhkan.
        </p>

        <a href="{{ route('admin.dashboard') }}"
           class="mt-6 inline-flex items-center justify-center rounded-md bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90">
            Kembali ke dashboard
        </a>
    </div>
</body>
</html>
