@extends('layouts.admin')
@section('title', 'Facilities - ' . $roomCategory->name)
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Manage facilities for {{ $roomCategory->name }}</p>
        <h2 class="text-2xl font-bold sm:text-3xl">Facilities <span class="text-primary font-normal">/</span> {{ $roomCategory->name }}</h2>
    </div>
    <x-app-button href="{{ route('admin.room-facilities.create', $roomCategory) }}">
        <x-icon name="plus" class="size-4" />
        Tambah Fasilitas
    </x-app-button>
</div>

<form method="get" class="mb-4 flex flex-wrap items-end gap-2 rounded-xl border border-border bg-surface p-4 shadow-sm">
    <div class="min-w-[240px] flex-1">
        <label for="filter-search" class="mb-1 block text-xs font-medium uppercase text-text-muted">Search</label>
        <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Nama fasilitas" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <x-app-button type="submit" variant="secondary">
        <x-icon name="search" class="size-4" />
        Search
    </x-app-button>
    @if (request()->filled('search'))
        <x-app-button href="{{ route('admin.room-facilities.index', $roomCategory) }}" variant="ghost">Reset</x-app-button>
    @endif
</div>

<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
    <table class="w-full min-w-[640px] text-left text-sm">
        <thead class="bg-surface-variant text-xs uppercase text-text-muted">
            <tr>
                <th class="p-3">Urutan</th>
                <th class="p-3">Ikon</th>
                <th class="p-3">Nama Fasilitas</th>
                <th class="p-3">Deskripsi</th>
                <th class="p-3">Status</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($facilities as $facility)
                <tr class="border-t border-border transition-colors hover:bg-surface-variant">
                    <td class="p-3 font-mono text-text-secondary">{{ $facility->sort_order }}</td>
                    <td class="p-3">
                        @if ($facility->icon)
                            <i class="{{ $facility->icon }} text-2xl text-primary" aria-hidden="true"></i>
                        @else
                            <span class="text-text-muted">-</span>
                        @endif
                    </td>
                    <td class="p-3 font-medium">{{ $facility->name }}</td>
                    <td class="p-3 text-text-secondary max-w-xs truncate">{{ $facility->description ?? '-' }}</td>
                    <td class="p-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $facility->is_active ? 'bg-success/10 text-success' : 'bg-border-medium/10 text-text-muted' }}">
                            {{ $facility->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="p-3">
                        <div class="flex items-center justify-end gap-2">
                            <x-app-button href="{{ route('admin.room-facilities.edit', [$roomCategory, $facility]) }}" variant="secondary" size="sm">
                                <x-icon name="pencil" class="size-4" />
                                Edit
                            </x-app-button>
                            <form method="post" action="{{ route('admin.room-facilities.destroy', [$roomCategory, $facility]) }}" onsubmit="return confirm('Hapus fasilitas ini?')">
                                @csrf
                                @method('DELETE')
                                <x-app-button type="submit" variant="danger" size="sm">
                                    <x-icon name="trash" class="size-4" />
                                    Hapus
                                </x-app-button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-3 text-center text-text-muted">Belum ada fasilitas untuk kategori ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-border p-4">{{ $facilities->links() }}</div>
</div>

@if ($facilities->count() > 1)
<div class="mt-6 rounded-xl border border-border bg-surface p-6 shadow-sm">
    <h3 class="mb-4 text-lg font-semibold">Atur Urutan Tampilan</h3>
    <p class="mb-4 text-sm text-text-muted">Seret baris untuk mengubah urutan. Urutan ditampilkan dari atas ke bawah.</p>
    <form method="post" action="{{ route('admin.room-facilities.reorder', $roomCategory) }}" id="reorder-form">
        @csrf
        <input type="hidden" name="order" id="reorder-input">
        <table class="w-full min-w-[640px] text-left text-sm" id="sortable-table">
            <thead class="bg-surface-variant text-xs uppercase text-text-muted">
                <tr>
                    <th class="p-3 w-12">Drag</th>
                    <th class="p-3">Ikon</th>
                    <th class="p-3">Nama Fasilitas</th>
                    <th class="p-3">Status</th>
                </tr>
            </thead>
            <tbody class="sortable-body">
                @foreach ($facilities as $facility)
                    <tr class="border-t border-border transition-colors hover:bg-surface-variant sortable-item" data-id="{{ $facility->id }}">
                        <td class="p-3 cursor-grab text-text-muted">
                            <x-icon name="grip-vertical" class="size-5" />
                        </td>
                        <td class="p-3">
                            @if ($facility->icon)
                                <i class="{{ $facility->icon }} text-xl text-primary" aria-hidden="true"></i>
                            @else
                                <span class="text-text-muted">-</span>
                            @endif
                        </td>
                        <td class="p-3 font-medium">{{ $facility->name }}</td>
                        <td class="p-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $facility->is_active ? 'bg-success/10 text-success' : 'bg-border-medium/10 text-text-muted' }}">
                                {{ $facility->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4 flex justify-end">
            <x-app-button type="submit" form="reorder-form" variant="secondary">
                <x-icon name="save" class="size-4" />
                Simpan Urutan
            </x-app-button>
        </div>
    </form>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tbody = document.querySelector('.sortable-body');
    if (!tbody) return;

    let draggedItem = null;

    tbody.querySelectorAll('.sortable-item').forEach(item => {
        item.setAttribute('draggable', 'true');

        item.addEventListener('dragstart', e => {
            draggedItem = item;
            item.classList.add('opacity-50');
            e.dataTransfer.effectAllowed = 'move';
        });

        item.addEventListener('dragend', () => {
            item.classList.remove('opacity-50');
            draggedItem = null;
        });

        item.addEventListener('dragover', e => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            const afterElement = getDragAfterElement(tbody, e.clientY);
            if (afterElement == null) {
                tbody.appendChild(draggedItem);
            } else {
                tbody.insertBefore(draggedItem, afterElement);
            }
        });
    });

    function getDragAfterElement(container, y) {
        const draggableElements = [...container.querySelectorAll('.sortable-item:not(.opacity-50)')];

        return draggableElements.reduce((closest, child) => {
            const box = child.getBoundingClientRect();
            const offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset: offset, element: child };
            } else {
                return closest;
            }
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }

    document.getElementById('reorder-form').addEventListener('submit', function(e) {
        const order = [...tbody.querySelectorAll('.sortable-item')].map(item => item.dataset.id);
        document.getElementById('reorder-input').value = JSON.stringify(order);
    });
});
</script>
@endpush