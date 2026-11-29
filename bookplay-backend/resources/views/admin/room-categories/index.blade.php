@extends('layouts.admin')
@section('title', 'Kategori room')
@section('breadcrumb_eyebrow', 'Katalog · Kategori room')

@section('content')
    <x-page-header
        title="Kategori room"
        subtitle="Tipe room yang dipakai saat menambah room dan bundling."
        :breadcrumb="['Katalog' => null, 'Kategori room' => null]"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.room-categories.create') }}">
                <x-icon name="plus" class="size-4" />
                Tambah kategori
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <form method="get" class="mb-4 flex flex-wrap items-end gap-2">
        <div class="min-w-[240px] flex-1">
            <label for="filter-search" class="mb-1.5 block text-xs font-medium text-text-secondary">Cari kategori</label>
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-text-tertiary" />
                <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Nama kategori"
                       class="w-full rounded-md border border-border-strong bg-surface py-2 pl-9 pr-3 text-sm placeholder:text-text-tertiary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
            </div>
        </div>
        <x-app-button type="submit" variant="secondary">
            <x-icon name="search" class="size-4" />
            Cari
        </x-app-button>
        @if (request()->filled('search'))
            <x-app-button href="{{ route('admin.room-categories.index') }}" variant="ghost">Reset</x-app-button>
        @endif
    </form>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Kategori</th>
                        <th class="px-3 py-2.5 text-right font-medium">Harga / jam</th>
                        <th class="px-3 py-2.5 text-right font-medium">Room</th>
                        <th class="px-3 py-2.5 text-right font-medium">Bundling</th>
                        <th class="px-3 py-2.5 text-right font-medium">Fasilitas</th>
                        <th class="px-3 py-2.5 font-medium">Status</th>
                        <th class="px-5 py-2.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($categories as $category)
                        <tr class="transition-colors duration-150 hover:bg-surface-sunken/60">
                            <td class="px-5 py-3">
                                <a href="{{ route('admin.room-categories.show', $category) }}" class="font-medium text-text-primary hover:text-secondary hover:underline">{{ $category->name }}</a>
                                <p class="mt-0.5 text-xs text-text-muted">
                                    {{ $category->privacy_type === 'private' ? 'Private room' : 'Shared area' }}
                                    @if ($category->tv_size_inch)
                                        · TV {{ $category->tv_size_inch }}"
                                    @endif
                                </p>
                            </td>
                            <td class="tnum whitespace-nowrap px-3 py-3 text-right font-medium">Rp{{ number_format($category->price_per_hour ?? 0, 0, ',', '.') }}</td>
                            <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $category->rooms_count }}</td>
                            <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $category->bundles_count }}</td>
                            <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $category->facilities_count }}</td>
                            <td class="px-3 py-3">
                                <x-badge :variant="$category->is_active ? 'success' : 'neutral'">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <x-app-button href="{{ route('admin.room-categories.show', $category) }}" variant="ghost" size="sm">
                                        <x-icon name="eye" class="size-4" />
                                        Detail
                                    </x-app-button>
                                    <x-app-button href="{{ route('admin.room-categories.edit', $category) }}" variant="ghost" size="sm">
                                        <x-icon name="pencil" class="size-4" />
                                        Edit
                                    </x-app-button>
                                    @if ($category->is_active)
                                        <form method="post" action="{{ route('admin.room-categories.destroy', $category) }}" onsubmit="return confirm('Nonaktifkan kategori {{ $category->name }}? Room dan bundling tetap menyimpan kategorinya.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded p-1.5 text-text-muted transition-colors hover:bg-warning-light hover:text-warning" aria-label="Nonaktifkan {{ $category->name }}">
                                                <x-icon name="x" class="size-4" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10">
                                <x-empty-state
                                    icon="layers"
                                    title="{{ request()->filled('search') ? 'Tidak ada kategori yang cocok' : 'Belum ada kategori room' }}"
                                    description="Kategori menentukan harga dasar, spesifikasi, dan fasilitas room."
                                >
                                    <x-slot:action>
                                        <x-app-button href="{{ route('admin.room-categories.create') }}" size="sm">Tambah kategori</x-app-button>
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="border-t border-border-subtle px-5 py-3">{{ $categories->links() }}</div>
        @endif
    </x-card>
@endsection
