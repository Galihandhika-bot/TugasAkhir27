<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        // Tab browser menunjukkan cabang yang sedang dibuka agar staf tidak tertukar
        // saat membuka dua admin cabang di jendela berbeda.
        $tabBranch = app(\App\Support\BranchContext::class)->name();
        $tabScope = $tabBranch ?: (auth()->user()?->isSuperAdmin() ? 'Semua cabang' : null);
    @endphp
    <title>@yield('title', 'Admin') · PlayBook{{ $tabScope ? ' — '.$tabScope : '' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
    <meta name="reverb-host" content="{{ config('broadcasting.connections.reverb.options.host') }}">
    <meta name="reverb-port" content="{{ config('broadcasting.connections.reverb.options.port') }}">
    <meta name="reverb-scheme" content="{{ config('broadcasting.connections.reverb.options.scheme') }}">
    @if (session('sanctum_token'))
        <meta name="sanctum-token" content="{{ session('sanctum_token') }}">
    @endif
    <link rel="icon" href="{{ asset('favicon.ico?v=2') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('brand/playbook-logo-32.png?v=2') }}">
    <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon.png?v=2') }}">
</head>
<body class="min-h-screen bg-background text-text-primary antialiased">
    @php
        // Grouped so 13 items stop reading as one long list.
        $navGroups = [
            'Ringkasan' => [
                ['label' => 'Dashboard', 'url' => route('admin.dashboard'), 'icon' => 'dashboard', 'active' => 'admin.dashboard*'],
            ],
            'Operasional' => [
                ['label' => 'Booking', 'url' => route('admin.bookings.index'), 'icon' => 'calendar-check', 'active' => 'admin.bookings.*'],
                ['label' => 'Check-in', 'url' => route('admin.check-in.index'), 'icon' => 'qr-code', 'active' => 'admin.check-in.*'],
                ['label' => 'Tiket', 'url' => route('admin.tickets.index'), 'icon' => 'ticket', 'active' => 'admin.tickets.*'],
                ['label' => 'Transaksi', 'url' => route('admin.transactions.index'), 'icon' => 'credit-card', 'active' => 'admin.transactions.*'],
                ['label' => 'Hari libur', 'url' => route('admin.closures.index'), 'icon' => 'calendar-check', 'active' => 'admin.closures.*'],
            ],
            'Katalog' => [
                ['label' => 'Ruangan', 'url' => route('admin.rooms.index'), 'icon' => 'monitor', 'active' => 'admin.rooms.*'],
                ['label' => 'Kategori Ruangan', 'url' => route('admin.room-categories.index'), 'icon' => 'layers', 'active' => 'admin.room-categories.*'],
                ['label' => 'Kategori F&B', 'url' => route('admin.fnb.categories.index'), 'icon' => 'tags', 'active' => 'admin.fnb.categories.*'],
                ['label' => 'Item F&B', 'url' => route('admin.fnb.items.index'), 'icon' => 'utensils', 'active' => 'admin.fnb.items.*'],
                ['label' => 'Bundling', 'url' => route('admin.bundles.index'), 'icon' => 'package', 'active' => 'admin.bundles.*'],
            ],
            'Pengaturan' => [
                ['label' => 'Jam Operasional', 'url' => route('admin.operating-hours.index'), 'icon' => 'clock', 'active' => 'admin.operating-hours.*'],
                ['label' => 'Laporan', 'url' => route('admin.reports.index'), 'icon' => 'bar-chart', 'active' => 'admin.reports.*'],
                ['label' => 'Pengguna', 'url' => route('admin.users.index'), 'icon' => 'users', 'active' => 'admin.users.*'],
                ['label' => 'Log Aktivitas', 'url' => route('admin.activity-logs.index'), 'icon' => 'clock', 'active' => 'admin.activity-logs.*'],
            ],
        ];

        if (auth()->user()->isSuperAdmin()) {
            $navGroups['Cabang'] = [
                ['label' => 'Cabang', 'url' => route('admin.branches.index'), 'icon' => 'layers', 'active' => 'admin.branches.*'],
                ['label' => 'Staf', 'url' => route('admin.staff.index'), 'icon' => 'users', 'active' => 'admin.staff.*'],
                ['label' => 'Pengaturan aplikasi', 'url' => route('admin.settings.edit'), 'icon' => 'settings', 'active' => 'admin.settings.*'],
            ];
        }
        $initials = collect(explode(' ', trim(auth()->user()->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'A';
    @endphp

    <div class="min-h-screen lg:flex">
        <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-ink/40 backdrop-blur-[1px] lg:hidden" data-sidebar-close></div>

        <aside id="admin-sidebar"
               class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full transform flex-col border-r border-border-subtle bg-surface transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
            <div class="flex h-16 items-center justify-between gap-2 border-b border-border-subtle px-4">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('brand/playbook-logo-32.png?v=2') }}" alt="PlayBook" width="32" height="32" class="size-8 rounded-md">
                    <span class="leading-tight">
                        <span class="block text-sm font-semibold text-text-primary">PlayBook</span>
                        <span class="block text-[11px] text-text-muted">Admin console</span>
                    </span>
                </a>
                <button type="button" class="rounded-md p-1.5 text-text-muted hover:bg-surface-sunken focus:outline-none lg:hidden" data-sidebar-close aria-label="Tutup menu">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>

            <nav class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-3 py-4" aria-label="Navigasi utama">
                @foreach ($navGroups as $group => $items)
                    <p class="px-2 pb-1.5 pt-3 text-[10px] font-semibold uppercase tracking-[0.08em] text-text-tertiary first:pt-0">{{ $group }}</p>
                    <ul class="space-y-0.5">
                        @foreach ($items as $item)
                            @php $isActive = request()->routeIs($item['active']); @endphp
                            <li>
                                <a href="{{ $item['url'] }}"
                                   @if ($isActive) aria-current="page" @endif
                                   class="group flex items-center gap-2.5 rounded-md px-2.5 py-2 text-sm transition-colors duration-150 {{ $isActive ? 'bg-brand-soft font-medium text-text-primary' : 'text-text-secondary hover:bg-surface-sunken hover:text-text-primary' }}">
                                    <x-icon name="{{ $item['icon'] }}" class="size-4 shrink-0 {{ $isActive ? 'text-secondary' : 'text-text-tertiary group-hover:text-text-secondary' }}" />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                    @if ($isActive)
                                        <span class="ml-auto size-1.5 rounded-full bg-secondary" aria-hidden="true"></span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </nav>

            <div class="border-t border-border-subtle p-3">
                <div class="flex items-center gap-2.5 rounded-md px-1.5 py-1.5">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary text-xs font-semibold text-primary-foreground">{{ $initials }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-text-primary">{{ auth()->user()->name }}</p>
                        <p class="truncate text-[11px] text-text-muted">{{ auth()->user()->email }}</p>
                    </div>
                </div>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-border-subtle bg-surface/95 px-4 backdrop-blur sm:px-6">
                <div class="flex min-w-0 items-center gap-2">
                    <button type="button" class="rounded-md p-1.5 text-text-secondary hover:bg-surface-sunken focus:outline-none lg:hidden" data-sidebar-open aria-label="Buka menu">
                        <x-icon name="menu" class="size-5" />
                    </button>
                    <div class="min-w-0">
                        <p class="hidden text-[11px] text-text-muted sm:block">@yield('breadcrumb_eyebrow', 'Administrasi')</p>
                        <h1 class="truncate text-sm font-semibold text-text-primary">@yield('title', 'Admin')</h1>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    @if ($isSuperAdmin ?? false)
                        {{-- Mengganti cabang = login ulang (kata sandi + 2FA), jadi pilihan
                             ini membuka dialog verifikasi, bukan langsung submit. --}}
                        <form method="post" action="{{ route('admin.branch.switch') }}" id="branch-switch-form" class="flex items-center">
                            @csrf
                            <label for="branch-switcher" class="sr-only">Cabang aktif</label>
                            <select id="branch-switcher" name="branch_id" data-current="{{ ($allBranches ?? false) ? 0 : ($currentBranch?->id ?? 0) }}"
                                    class="max-w-[150px] rounded-md border border-border-strong bg-surface px-2 py-1.5 text-xs font-medium text-text-secondary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15 sm:max-w-none">
                                <option value="0" @selected($allBranches ?? false)>Semua cabang</option>
                                @foreach (($branchOptions ?? collect()) as $branch)
                                    <option value="{{ $branch->id }}" @selected(! ($allBranches ?? false) && ($currentBranch?->id ?? null) === $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="password" id="branch-switch-password">
                            <input type="hidden" name="code" id="branch-switch-code">
                        </form>
                    @else
                        <span class="hidden items-center gap-1.5 rounded-md bg-surface-sunken px-2 py-1 text-xs font-medium text-text-secondary sm:inline-flex">
                            <x-icon name="layers" class="size-3.5 text-text-tertiary" />
                            {{ $currentBranch?->name ?? 'Belum ada cabang' }}
                        </span>
                    @endif
                    <span id="live-clock" class="tnum hidden text-xs text-text-muted sm:inline" aria-live="off"></span>
                    <span class="hidden h-6 w-px bg-border-subtle sm:block" aria-hidden="true"></span>
                    <form method="post" action="{{ route('admin.logout') }}">
                        @csrf
                        <x-app-button type="submit" variant="ghost" size="sm">
                            <x-icon name="logout" class="size-4" />
                            <span class="hidden sm:inline">Keluar</span>
                        </x-app-button>
                    </form>
                </div>
            </header>

            <main class="mx-auto w-full max-w-[1400px] p-4 sm:p-6 lg:p-8">
                @if ($errors->any())
                    <div class="mb-5 rounded-lg border border-error/25 bg-error-light px-4 py-3 text-sm text-error" role="alert">
                        <p class="flex items-center gap-1.5 font-semibold">
                            <x-icon name="alert" class="size-4" />
                            Periksa kembali isian berikut
                        </p>
                        <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-[13px]">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <div id="branch-switch-dialog" class="fixed inset-0 z-50 hidden items-center justify-center bg-ink/40 p-4" role="dialog" aria-modal="true" aria-labelledby="branch-switch-title">
        <div class="w-full max-w-sm rounded-lg border border-border-subtle bg-surface p-5 shadow-lg">
            <h2 id="branch-switch-title" class="text-base font-semibold text-text-primary">Ganti cabang perlu login ulang</h2>
            <p class="mt-1 text-sm text-text-secondary">
                Demi keamanan, konfirmasi kata sandi dan kode Google Authenticator sebelum pindah ke
                <strong id="branch-switch-target" class="text-text-primary">cabang lain</strong>.
            </p>

            <form id="branch-switch-auth" class="mt-4 space-y-3">
                <div>
                    <label for="branch-switch-password-input" class="mb-1 block text-xs font-medium text-text-secondary">Kata sandi</label>
                    <input id="branch-switch-password-input" type="password" autocomplete="current-password" required
                           class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <div>
                    <label for="branch-switch-code-input" class="mb-1 block text-xs font-medium text-text-secondary">Kode Google Authenticator</label>
                    <input id="branch-switch-code-input" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="32" required
                           placeholder="123456"
                           class="w-full rounded-lg border border-border p-2 text-sm tracking-[0.3em] focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <p class="mt-1 text-[11px] text-text-muted">Kode pemulihan juga diterima bila ponsel hilang.</p>
                </div>
                <p id="branch-switch-error" class="hidden rounded-md border border-error/30 bg-error/5 px-3 py-2 text-xs text-error" role="alert"></p>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" id="branch-switch-cancel" class="rounded-md border border-border bg-surface px-3 py-2 text-sm font-medium text-text-secondary">Batal</button>
                    <button type="submit" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">Verifikasi &amp; ganti</button>
                </div>
            </form>
        </div>
    </div>

    <div id="toast-root" class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"></div>

    <script>
        window.__playbookFlash = @json(
            session('success')
                ? ['type' => 'success', 'message' => session('success')]
                : (session('error') ? ['type' => 'error', 'message' => session('error')] : null)
        );
    </script>
    @stack('scripts')

    <script>
        // Ganti cabang = login ulang: pilihan cabang tidak langsung dikirim,
        // melainkan membuka dialog kata sandi + kode 2FA dulu.
        (function () {
            const select = document.getElementById('branch-switcher');
            const dialog = document.getElementById('branch-switch-dialog');
            if (!select || !dialog) return;

            const form = document.getElementById('branch-switch-form');
            const authForm = document.getElementById('branch-switch-auth');
            const passwordInput = document.getElementById('branch-switch-password-input');
            const codeInput = document.getElementById('branch-switch-code-input');
            const errorBox = document.getElementById('branch-switch-error');
            const target = document.getElementById('branch-switch-target');
            let previous = select.dataset.current || '0';

            function open() {
                target.textContent = select.options[select.selectedIndex]?.text || 'cabang lain';
                dialog.classList.remove('hidden');
                dialog.classList.add('flex');
                errorBox.classList.add('hidden');
                passwordInput.value = '';
                codeInput.value = '';
                passwordInput.focus();
            }

            function close() {
                dialog.classList.add('hidden');
                dialog.classList.remove('flex');
                select.value = previous;
            }

            select.addEventListener('change', open);
            document.getElementById('branch-switch-cancel').addEventListener('click', close);
            dialog.addEventListener('click', function (event) { if (event.target === dialog) close(); });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !dialog.classList.contains('hidden')) close();
            });

            authForm.addEventListener('submit', function (event) {
                event.preventDefault();
                if (!passwordInput.value || !codeInput.value) {
                    errorBox.textContent = 'Kata sandi dan kode 2FA wajib diisi.';
                    errorBox.classList.remove('hidden');
                    return;
                }
                document.getElementById('branch-switch-password').value = passwordInput.value;
                document.getElementById('branch-switch-code').value = codeInput.value;
                form.submit();
            });
        })();
    </script>

    <script>
        function updateLiveClock() {
            const el = document.getElementById('live-clock');
            if (!el) return;
            el.textContent = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        }
        setInterval(updateLiveClock, 30000);
        updateLiveClock();
    </script>
</body>
</html>
