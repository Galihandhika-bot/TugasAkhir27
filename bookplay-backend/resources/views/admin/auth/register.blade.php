<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar admin — PlayBook Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('favicon.ico?v=2') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/playbook-logo-32.png?v=2') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png?v=2') }}">
</head>
<body class="min-h-screen bg-background text-text-primary antialiased">
    <main class="flex min-h-screen items-center justify-center px-5 py-10 sm:py-14">
        <div class="w-full max-w-[440px]">
            <header class="flex items-center gap-2.5">
                <img src="{{ asset('brand/playbook-logo-32.png?v=2') }}" alt="PlayBook" width="32" height="32" class="size-8 rounded-md">
                <span class="text-sm font-semibold tracking-tight">PlayBook</span>
                <span class="ml-1 rounded-full border border-border-strong px-2 py-0.5 text-[10px] font-medium uppercase tracking-[0.12em] text-text-muted">
                    Daftar staf
                </span>
            </header>

            <h1 class="mt-8 text-[22px] font-semibold leading-8 tracking-tight">Buat akun admin</h1>
            <p class="mt-1.5 text-sm text-text-secondary">Daftarkan email, lalu masuk dengan email dan kata sandi tersebut. Kode OTP dikirim saat login.</p>

            @if ($errors->any())
                <div role="alert" class="mt-6 flex items-start gap-2.5 rounded-sm border border-error/25 bg-error-light px-3.5 py-3">
                    <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-error" />
                    <div class="text-[13px] leading-5 text-text-primary">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="post" action="{{ route('admin.register.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="name" class="mb-1.5 block text-xs font-medium text-text-secondary">Nama lengkap</label>
                    <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name"
                           class="h-10 w-full rounded-sm border border-border-strong bg-surface px-3 text-sm text-text-primary placeholder:text-text-tertiary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 @error('name') border-error @enderror"
                           placeholder="Nama staf">
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-medium text-text-secondary">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" inputmode="email"
                           class="h-10 w-full rounded-sm border border-border-strong bg-surface px-3 text-sm text-text-primary placeholder:text-text-tertiary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 @error('email') border-error @enderror"
                           placeholder="email yang akan dipakai login">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-medium text-text-secondary">Kata sandi</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password" minlength="8"
                               class="h-10 w-full rounded-sm border border-border-strong bg-surface px-3 text-sm text-text-primary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 @error('password') border-error @enderror"
                               placeholder="Minimal 8 karakter">
                    </div>
                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-text-secondary">Ulangi kata sandi</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                               class="h-10 w-full rounded-sm border border-border-strong bg-surface px-3 text-sm text-text-primary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10"
                               placeholder="Ulangi kata sandi">
                    </div>
                </div>

                <div>
                    <label for="access" class="mb-1.5 block text-xs font-medium text-text-secondary">Akses</label>
                    <select id="access" name="access" required data-access-select
                            class="h-10 w-full rounded-sm border border-border-strong bg-surface px-3 text-sm text-text-primary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10">
                        <option value="branch" @selected(old('access', 'branch') === 'branch')>Admin cabang</option>
                        <option value="super_admin" @selected(old('access') === 'super_admin')>Super admin — semua cabang</option>
                    </select>
                </div>

                <div data-branch-field>
                    <label for="branch_id" class="mb-1.5 block text-xs font-medium text-text-secondary">Cabang</label>
                    <select id="branch_id" name="branch_id"
                            class="h-10 w-full rounded-sm border border-border-strong bg-surface px-3 text-sm text-text-primary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/10 @error('branch_id') border-error @enderror">
                        <option value="">Pilih cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <x-app-button type="submit" size="lg" class="w-full">Daftar akun admin</x-app-button>
            </form>

            <p class="mt-4 text-xs leading-relaxed text-text-muted">
                Sudah punya akun? <a href="{{ route('admin.login') }}" class="font-medium text-secondary hover:underline">Masuk di sini</a>.
                Satu email boleh didaftarkan ke cabang lain: masukkan kata sandi akun yang sama, lalu pilih cabang barunya. Kode OTP dikirim ke email tersebut.
            </p>

            <footer class="mt-8 border-t border-border-subtle pt-4 text-xs text-text-muted">
                &copy; {{ date('Y') }} PlayBook · Akses khusus staf
            </footer>
        </div>
    </main>

    <script>
        const accessSelect = document.querySelector('[data-access-select]');
        const branchField = document.querySelector('[data-branch-field]');
        const branchInput = document.getElementById('branch_id');

        function syncAccess() {
            const isBranch = accessSelect.value === 'branch';
            branchField.classList.toggle('hidden', !isBranch);
            branchInput.required = isBranch;
            if (!isBranch) branchInput.value = '';
        }

        accessSelect.addEventListener('change', syncAccess);
        syncAccess();
    </script>
</body>
</html>
