<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
    <meta name="reverb-host" content="{{ config('broadcasting.connections.reverb.options.host') }}">
    <meta name="reverb-port" content="{{ config('broadcasting.connections.reverb.options.port') }}">
    <meta name="reverb-scheme" content="{{ config('broadcasting.connections.reverb.options.scheme') }}">
    @if (session('sanctum_token'))
        <meta name="sanctum-token" content="{{ session('sanctum_token') }}">
    @endif
</head>
<body class="min-h-screen bg-background text-text-primary">
    @php
        $navItems = [
            ['label' => 'Dashboard', 'url' => route('admin.dashboard'), 'icon' => 'dashboard', 'active' => 'admin.dashboard*'],
            ['label' => 'Rooms', 'url' => route('admin.rooms.index'), 'icon' => 'monitor', 'active' => 'admin.rooms.*'],
            ['label' => 'Room Categories', 'url' => route('admin.room-categories.index'), 'icon' => 'layers', 'active' => 'admin.room-categories.*'],
            ['label' => 'F&B Categories', 'url' => route('admin.fnb.categories.index'), 'icon' => 'tags', 'active' => 'admin.fnb.categories.*'],
            ['label' => 'F&B Items', 'url' => route('admin.fnb.items.index'), 'icon' => 'utensils', 'active' => 'admin.fnb.items.*'],
            ['label' => 'Bundles', 'url' => route('admin.bundles.index'), 'icon' => 'package', 'active' => 'admin.bundles.*'],
            ['label' => 'Operating Hours', 'url' => route('admin.operating-hours.index'), 'icon' => 'clock', 'active' => 'admin.operating-hours.*'],
            ['label' => 'Bookings', 'url' => route('admin.bookings.index'), 'icon' => 'calendar-check', 'active' => 'admin.bookings.*'],
            ['label' => 'Check-in', 'url' => route('admin.check-in.index'), 'icon' => 'calendar-check', 'active' => 'admin.check-in.*'],
            ['label' => 'Tiket', 'url' => route('admin.tickets.index'), 'icon' => 'ticket', 'active' => 'admin.tickets.*'],
            ['label' => 'Transaksi', 'url' => route('admin.transactions.index'), 'icon' => 'credit-card', 'active' => 'admin.transactions.*'],
            ['label' => 'Laporan', 'url' => route('admin.reports.index'), 'icon' => 'bar-chart', 'active' => 'admin.reports.*'],
            ['label' => 'Users', 'url' => route('admin.users.index'), 'icon' => 'users', 'active' => 'admin.users.*'],
        ];
    @endphp

    <div class="min-h-screen lg:flex">
        <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-ink/50 lg:hidden" data-sidebar-close></div>

        <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full transform flex-col overflow-y-auto bg-ink text-white transition-transform duration-300 ease-out lg:static lg:min-h-screen lg:shrink-0 lg:translate-x-0">
            <div class="flex items-center justify-between p-5 lg:block lg:p-6">
                <a href="{{ route('admin.dashboard') }}" class="text-xl font-bold text-coral">PlayBook Admin</a>
                <button type="button" class="rounded p-2 transition-colors hover:bg-navy focus:outline-none focus-visible:ring-2 focus-visible:ring-coral lg:hidden" data-sidebar-close aria-label="Close menu">
                    <x-icon name="x" class="size-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 px-3 pb-4">
                @foreach ($navItems as $item)
                    @php $isActive = request()->routeIs($item['active']); @endphp
                    <a href="{{ $item['url'] }}"
                       @if ($isActive) aria-current="page" @endif
                       class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral {{ $isActive ? 'bg-navy text-white shadow-sm' : 'text-slate-300 hover:bg-navy hover:text-white' }}">
                        <x-icon name="{{ $item['icon'] }}" class="size-5 shrink-0 transition-colors {{ $isActive ? 'text-coral' : 'text-slate-400 group-hover:text-coral' }}" />
                        <span class="whitespace-nowrap">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-navy p-4">
                <p class="truncate text-xs text-slate-400">{{ auth()->user()->name }}</p>
                <p class="truncate text-[11px] text-slate-500">{{ auth()->user()->email }}</p>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 flex items-center justify-between border-b border-border bg-surface px-4 py-4 shadow-sm sm:px-8">
                <div class="flex items-center gap-3">
                    <button type="button" class="rounded p-2 transition-colors hover:bg-surface-variant focus:outline-none focus-visible:ring-2 focus-visible:ring-coral lg:hidden" data-sidebar-open aria-label="Open menu">
                        <x-icon name="menu" class="size-5" />
                    </button>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-text-muted">Administration</p>
                        <h1 class="text-lg font-semibold">@yield('title', 'Admin')</h1>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-sm text-text-secondary sm:inline">{{ auth()->user()->name }}</span>
                    <span id="live-clock" class="hidden sm:inline text-xs font-mono text-text-secondary"></span>
                    <form method="post" action="{{ route('admin.logout') }}">
                        @csrf
                        <x-app-button type="submit" variant="secondary" size="sm">
                            <x-icon name="logout" class="size-4" />
                            Logout
                        </x-app-button>
                    </form>
                </div>
            </header>

            <main class="p-4 sm:p-8">
                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-error/30 bg-error-light p-3 text-sm text-error" role="alert">
                        <p class="font-semibold">Please correct the following:</p>
                        <ul class="mt-1 list-inside list-disc">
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
        function updateLiveClock() {
            const el = document.getElementById('live-clock');
            if (!el) return;
            const now = new Date();
            el.textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }
        setInterval(updateLiveClock, 1000);
        updateLiveClock();
    </script>
</body>
</html>