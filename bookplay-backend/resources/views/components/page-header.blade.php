@props([
    'title',
    'subtitle' => null,
    'breadcrumb' => null,
    'back' => null,
])

{{-- One header pattern for every admin page: breadcrumb, title, optional actions. --}}
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0">
        @if ($breadcrumb)
            <nav class="mb-1 flex items-center gap-1.5 text-xs text-text-muted" aria-label="Breadcrumb">
                @foreach ((array) $breadcrumb as $label => $url)
                    @if (!is_string($label))
                        <span aria-current="page" class="text-text-secondary">{{ $url }}</span>
                    @else
                        <a href="{{ $url }}" class="tap-target hover:text-text-primary hover:underline">{{ $label }}</a>
                        <span class="text-border-strong">/</span>
                    @endif
                @endforeach
            </nav>
        @endif

        <div class="flex items-center gap-2">
            @if ($back)
                <a href="{{ $back }}" class="rounded-md p-1.5 text-text-muted transition-colors duration-150 hover:bg-surface-sunken hover:text-text-primary" aria-label="Kembali">
                    <x-icon name="arrow-left" class="size-4" />
                </a>
            @endif
            <h2 class="truncate text-xl font-semibold text-text-primary sm:text-2xl">{{ $title }}</h2>
            @if (auth()->check() && auth()->user()->isAdmin())
                {{-- Cakupan cabang adalah konteks, bukan peringatan: warna netral
                     supaya tidak terbaca sebagai alert di samping judul. --}}
                <x-badge variant="neutral" :dot="false">
                    <x-icon :name="($allBranches ?? false) ? 'layers' : 'dashboard'" class="size-3 text-text-tertiary" />
                    {{ ($allBranches ?? false) ? 'Semua cabang' : ($currentBranch?->name ?? 'Cabang belum diatur') }}
                </x-badge>
            @endif
        </div>

        @if ($subtitle)
            <p class="mt-1 max-w-2xl text-sm text-text-secondary">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
