@extends('layouts.admin')
@section('title', 'Fasilitas — '.$roomCategory->name)
@section('breadcrumb_eyebrow', 'Katalog · Fasilitas')

@section('content')
    <x-page-header
        title="Fasilitas"
        subtitle="Fasilitas {{ $roomCategory->name }} yang ditampilkan di halaman detail room."
        :breadcrumb="['Kategori room' => route('admin.room-categories.index'), $roomCategory->name => route('admin.room-categories.show', $roomCategory), 'Fasilitas' => null]"
        :back="route('admin.room-categories.show', $roomCategory)"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.room-facilities.create', $roomCategory) }}">
                <x-icon name="plus" class="size-4" />
                Tambah fasilitas
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <form method="get" class="mb-4 flex flex-wrap items-end gap-2">
        <div class="min-w-[240px] flex-1">
            <label for="filter-search" class="mb-1.5 block text-xs font-medium text-text-secondary">Cari fasilitas</label>
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-text-tertiary" />
                <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Nama fasilitas"
                       class="w-full rounded-md border border-border-strong bg-surface py-2 pl-9 pr-3 text-sm placeholder:text-text-tertiary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
            </div>
        </div>
        <x-app-button type="submit" variant="secondary">
            <x-icon name="search" class="size-4" />
            Cari
        </x-app-button>
        @if (request()->filled('search'))
            <x-app-button href="{{ route('admin.room-facilities.index', $roomCategory) }}" variant="ghost">Reset</x-app-button>
        @endif
    </form>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="w-16 px-5 py-2.5 font-medium">Urutan</th>
                        <th class="px-3 py-2.5 font-medium">Nama</th>
                        <th class="px-3 py-2.5 font-medium">Deskripsi</th>
                        <th class="px-3 py-2.5 font-medium">Status</th>
                        <th class="px-5 py-2.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($facilities as $facility)
                        <tr class="transition-colors duration-150 hover:bg-surface-sunken/60">
                            <td class="px-5 py-3">
                                <span class="tnum inline-flex size-6 items-center justify-center rounded bg-surface-sunken text-xs font-medium text-text-secondary">{{ $facility->sort_order }}</span>
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2">
                                    @if ($facility->icon)
                                        <i class="{{ $facility->icon }} text-base text-text-secondary" aria-hidden="true"></i>
                                    @else
                                        <x-icon name="package" class="size-4 text-text-tertiary" />
                                    @endif
                                    <span class="font-medium text-text-primary">{{ $facility->name }}</span>
                                </div>
                            </td>
                            <td class="max-w-xs truncate px-3 py-3 text-text-secondary">{{ $facility->description ?? '—' }}</td>
                            <td class="px-3 py-3">
                                <x-badge :variant="$facility->is_active ? 'success' : 'neutral'">{{ $facility->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <x-app-button href="{{ route('admin.room-facilities.edit', [$roomCategory, $facility]) }}" variant="ghost" size="sm">
                                        <x-icon name="pencil" class="size-4" />
                                        Edit
                                    </x-app-button>
                                    <form method="post" action="{{ route('admin.room-facilities.destroy', [$roomCategory, $facility]) }}" onsubmit="return confirm('Hapus fasilitas {{ $facility->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded p-1.5 text-text-muted transition-colors hover:bg-error-light hover:text-error" aria-label="Hapus {{ $facility->name }}">
                                            <x-icon name="trash" class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10">
                                <x-empty-state
                                    icon="package"
                                    title="{{ request()->filled('search') ? 'Tidak ada fasilitas yang cocok' : 'Belum ada fasilitas' }}"
                                    description="Fasilitas membantu pelanggan memahami apa yang mereka dapatkan."
                                >
                                    <x-slot:action>
                                        <x-app-button href="{{ route('admin.room-facilities.create', $roomCategory) }}" size="sm">Tambah fasilitas</x-app-button>
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($facilities->hasPages())
            <div class="border-t border-border-subtle px-5 py-3">{{ $facilities->links() }}</div>
        @endif
    </x-card>

    @if ($facilities->count() > 1)
        <x-card title="Atur urutan tampilan" subtitle="Seret baris, lalu simpan. Urutan atas tampil lebih dulu di aplikasi." class="mt-5">
            <form method="post" action="{{ route('admin.room-facilities.reorder', $roomCategory) }}" id="reorder-form">
                @csrf
                <input type="hidden" name="order" id="reorder-input">

                <ul class="space-y-1.5" id="sortable-list">
                    @foreach ($facilities as $facility)
                        <li class="sortable-item flex cursor-grab items-center gap-3 rounded-md border border-border-subtle bg-surface px-3 py-2.5" data-id="{{ $facility->id }}">
                            <x-icon name="grip" class="size-4 shrink-0 text-text-tertiary" />
                            @if ($facility->icon)
                                <i class="{{ $facility->icon }} text-base text-text-secondary" aria-hidden="true"></i>
                            @endif
                            <span class="min-w-0 flex-1 truncate text-sm font-medium text-text-primary">{{ $facility->name }}</span>
                            <x-badge :variant="$facility->is_active ? 'success' : 'neutral'">{{ $facility->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4 flex justify-end">
                    <x-app-button type="submit" variant="secondary">
                        <x-icon name="save" class="size-4" />
                        Simpan urutan
                    </x-app-button>
                </div>
            </form>
        </x-card>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const list = document.getElementById('sortable-list');
        if (!list) return;

        let dragged = null;

        const afterElement = (y) => {
            const items = [...list.querySelectorAll('.sortable-item:not(.opacity-40)')];
            return items.reduce((closest, child) => {
                const box = child.getBoundingClientRect();
                const offset = y - box.top - box.height / 2;
                return offset < 0 && offset > closest.offset ? { offset, element: child } : closest;
            }, { offset: Number.NEGATIVE_INFINITY }).element;
        };

        list.querySelectorAll('.sortable-item').forEach((item) => {
            item.setAttribute('draggable', 'true');

            item.addEventListener('dragstart', () => {
                dragged = item;
                item.classList.add('opacity-40');
                item.classList.add('ring-2', 'ring-secondary/40');
            });

            item.addEventListener('dragend', () => {
                item.classList.remove('opacity-40');
                item.classList.remove('ring-2', 'ring-secondary/40');
                dragged = null;
            });

            item.addEventListener('dragover', (event) => {
                event.preventDefault();
                if (!dragged) return;
                const target = afterElement(event.clientY);
                target ? list.insertBefore(dragged, target) : list.appendChild(dragged);
            });
        });

        document.getElementById('reorder-form')?.addEventListener('submit', () => {
            const order = [...list.querySelectorAll('.sortable-item')].map((item) => item.dataset.id);
            document.getElementById('reorder-input').value = JSON.stringify(order);
        });
    });
</script>
@endpush
