@extends('layouts.admin')
@section('title', 'Log Aktivitas')
@section('breadcrumb_eyebrow', 'Pengaturan · Log Aktivitas')

@section('content')
    <x-page-header
        title="Log Aktivitas"
        subtitle="Catatan aksi admin: login, pembayaran, izin scan, check-in/out, dan perubahan cabang/staf."
        :breadcrumb="['Pengaturan' => null, 'Log Aktivitas' => null]"
    />

    <form method="get" class="mb-5 flex flex-wrap items-end gap-2">
        <div class="w-56">
            <label for="filter-action" class="mb-1.5 block text-xs font-medium text-text-secondary">Aksi</label>
            <select id="filter-action" name="action" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                <option value="">Semua aksi</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-44">
            <label for="filter-date" class="mb-1.5 block text-xs font-medium text-text-secondary">Tanggal</label>
            <input id="filter-date" type="date" name="date" value="{{ request('date') }}"
                   class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
        </div>
        <div class="w-64">
            <label for="filter-search" class="mb-1.5 block text-xs font-medium text-text-secondary">Cari</label>
            <input id="filter-search" type="search" name="search" value="{{ request('search') }}" placeholder="Admin atau deskripsi"
                   class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
        </div>
        <x-app-button type="submit" variant="secondary">
            <x-icon name="filter" class="size-4" />
            Terapkan
        </x-app-button>
        @if (request()->hasAny(['action', 'date', 'search']))
            <x-app-button href="{{ route('admin.activity-logs.index') }}" variant="ghost">Reset</x-app-button>
        @endif
    </form>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Waktu</th>
                        <th class="px-3 py-2.5 font-medium">Admin</th>
                        @if ($isSuperAdmin ?? false)
                            <th class="px-3 py-2.5 font-medium">Cabang</th>
                        @endif
                        <th class="px-3 py-2.5 font-medium">Aksi</th>
                        <th class="px-3 py-2.5 font-medium">Deskripsi</th>
                        <th class="px-5 py-2.5 font-medium">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($logs as $log)
                        <tr class="align-top hover:bg-surface-sunken/40">
                            <td class="whitespace-nowrap px-5 py-3 text-text-secondary">{{ $log->created_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td class="px-3 py-3">
                                <p class="text-text-primary">{{ $log->user?->name ?? 'Sistem' }}</p>
                                <p class="text-xs text-text-muted">{{ $log->user?->email ?? '—' }}</p>
                            </td>
                            @if ($isSuperAdmin ?? false)
                                <td class="whitespace-nowrap px-3 py-3 text-text-secondary">{{ $log->branch?->name ?? '—' }}</td>
                            @endif
                            <td class="px-3 py-3">
                                <x-badge variant="neutral">{{ $log->action }}</x-badge>
                            </td>
                            <td class="max-w-[360px] px-3 py-3 text-text-secondary">{{ $log->description }}</td>
                            <td class="tnum whitespace-nowrap px-5 py-3 text-xs text-text-muted">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($isSuperAdmin ?? false) ? 6 : 5 }}" class="px-5 py-10">
                                <x-empty-state icon="clock" title="Belum ada aktivitas"
                                    description="Aksi admin seperti login, pembayaran, dan check-in akan tercatat di sini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="border-t border-border-subtle px-5 py-4">{{ $logs->links() }}</div>
        @endif
    </x-card>
@endsection
