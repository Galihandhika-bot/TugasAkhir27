@extends('layouts.admin')
@section('title', 'Kategori F&B')
@section('breadcrumb_eyebrow', 'Katalog · Kategori F&B')

@section('content')
    <x-page-header
        title="Kategori F&B"
        subtitle="Kelompokkan menu makanan dan minuman agar mudah dipilih pelanggan."
        :breadcrumb="['Katalog' => null, 'Kategori F&B' => null]"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.fnb.categories.create') }}">
                <x-icon name="plus" class="size-4" />
                Tambah kategori
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[620px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Kategori</th>
                        <th class="px-3 py-2.5 text-right font-medium">Item</th>
                        <th class="px-3 py-2.5 font-medium">Status</th>
                        <th class="px-5 py-2.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($categories as $category)
                        <tr class="transition-colors duration-150 hover:bg-surface-sunken/60">
                            <td class="px-5 py-3 font-medium text-text-primary">{{ $category->name }}</td>
                            <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $category->items_count }}</td>
                            <td class="px-3 py-3">
                                <x-badge :variant="$category->is_active ? 'success' : 'neutral'">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <x-app-button href="{{ route('admin.fnb.categories.edit', $category) }}" variant="ghost" size="sm">
                                        <x-icon name="pencil" class="size-4" />
                                        Edit
                                    </x-app-button>
                                    @if ($category->is_active)
                                        <form method="post" action="{{ route('admin.fnb.categories.destroy', $category) }}" onsubmit="return confirm('Nonaktifkan kategori {{ $category->name }} beserta itemnya? Data tetap tersimpan dan bisa diaktifkan kembali.')">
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
                            <td colspan="4" class="px-5 py-10">
                                <x-empty-state icon="tags" title="Belum ada kategori F&B" description="Buat kategori seperti Makanan, Minuman, atau Snack terlebih dahulu.">
                                    <x-slot:action>
                                        <x-app-button href="{{ route('admin.fnb.categories.create') }}" size="sm">Tambah kategori</x-app-button>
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
