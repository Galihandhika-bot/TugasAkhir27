@extends('layouts.admin')
@section('title', 'Item F&B')
@section('breadcrumb_eyebrow', 'Katalog · Item F&B')

@section('content')
    <x-page-header
        title="Item F&B"
        subtitle="Menu yang bisa ditambahkan pelanggan saat booking, dikelompokkan per kategori."
        :breadcrumb="['Katalog' => null, 'Item F&B' => null]"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.fnb.categories.index') }}" variant="secondary" size="sm">
                <x-icon name="tags" class="size-4" />
                Kategori
            </x-app-button>
            <x-app-button href="{{ route('admin.fnb.items.create') }}">
                <x-icon name="plus" class="size-4" />
                Tambah item
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Item</th>
                        <th class="px-3 py-2.5 text-right font-medium">Harga</th>
                        <th class="px-3 py-2.5 text-right font-medium">Stok</th>
                        <th class="px-3 py-2.5 font-medium">Status</th>
                        <th class="px-5 py-2.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($groups as $categoryName => $items)
                        <tr class="bg-surface-sunken/70" data-category="{{ $categoryName }}">
                            <td colspan="5" class="px-5 py-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-text-primary">
                                        <x-icon name="tags" class="size-3.5 text-text-muted" />
                                        {{ $categoryName }}
                                    </span>
                                    <span class="text-xs text-text-muted">{{ $items->count() }} item</span>
                                </div>
                            </td>
                        </tr>
                        @foreach ($items as $item)
                            <tr class="transition-colors duration-150 hover:bg-surface-sunken/60">
                                <td class="px-5 py-3 font-medium text-text-primary">{{ $item->name }}</td>
                                <td class="tnum whitespace-nowrap px-3 py-3 text-right font-medium">Rp{{ number_format($item->price, 0, ',', '.') }}</td>
                                <td class="tnum px-3 py-3 text-right {{ $item->quantity > 0 ? 'text-text-secondary' : 'text-error' }}">{{ $item->quantity }}</td>
                                <td class="px-3 py-3">
                                    @if (! $item->is_available)
                                        <x-badge variant="neutral">Nonaktif</x-badge>
                                    @elseif ($item->quantity > 0)
                                        <x-badge variant="success">Tersedia</x-badge>
                                    @else
                                        <x-badge variant="danger">Habis</x-badge>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-app-button href="{{ route('admin.fnb.items.edit', $item) }}" variant="ghost" size="sm">
                                            <x-icon name="pencil" class="size-4" />
                                            Edit
                                        </x-app-button>
                                        <form method="post" action="{{ route('admin.fnb.items.destroy', $item) }}" onsubmit="return confirm('Hapus item {{ $item->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded p-1.5 text-text-muted transition-colors hover:bg-error-light hover:text-error" aria-label="Hapus {{ $item->name }}">
                                                <x-icon name="trash" class="size-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10">
                                <x-empty-state icon="utensils" title="Belum ada item F&B" description="Tambahkan menu pertama agar pelanggan bisa memesan makanan atau minuman.">
                                    <x-slot:action>
                                        <x-app-button href="{{ route('admin.fnb.items.create') }}" size="sm">Tambah item</x-app-button>
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (($itemCount ?? 0) > 0)
            <div class="border-t border-border-subtle px-5 py-3 text-xs text-text-muted">
                {{ $itemCount }} item dalam {{ $groups->count() }} kategori.
            </div>
        @endif
    </x-card>
@endsection
