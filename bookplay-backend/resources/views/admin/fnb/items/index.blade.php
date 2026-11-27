@extends('layouts.admin')
@section('title', 'F&B Items')
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Menu items available for add-ons</p>
        <h2 class="text-2xl font-bold sm:text-3xl">F&B Items</h2>
    </div>
    <x-app-button href="{{ route('admin.fnb.items.create') }}">
        <x-icon name="plus" class="size-4" />
        Add item
    </x-app-button>
</div>

<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
    <table class="w-full min-w-[700px] text-left text-sm">
        <thead class="bg-surface-variant text-xs uppercase text-text-muted">
            <tr>
                <th class="p-3">Name</th>
                <th class="p-3">Category</th>
                <th class="p-3">Price</th>
                <th class="p-3">Stok</th>
                <th class="p-3">Available</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
                <tr class="border-t border-border transition-colors hover:bg-surface-variant">
                    <td class="p-3 font-medium">{{ $item->name }}</td>
                    <td class="p-3">{{ $item->category?->name ?? '-' }}</td>
                    <td class="p-3">Rp{{ number_format($item->price, 0, ',', '.') }}</td>
                    <td class="p-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $item->quantity > 0 ? 'bg-success/10 text-success' : 'bg-error/10 text-error' }}">
                            {{ $item->quantity > 0 ? $item->quantity.' stok' : 'Habis' }}
                        </span>
                    </td>
                    <td class="p-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $item->is_available ? 'bg-success/10 text-success' : 'bg-border-medium/10 text-text-muted' }}">
                            {{ $item->is_available ? 'Available' : 'Unavailable' }}
                        </span>
                    </td>
                    <td class="p-3">
                        <div class="flex items-center justify-end gap-2">
                            <x-app-button href="{{ route('admin.fnb.items.edit', $item) }}" variant="secondary" size="sm">
                                <x-icon name="pencil" class="size-4" />
                                Edit
                            </x-app-button>
                            <form method="post" action="{{ route('admin.fnb.items.destroy', $item) }}" onsubmit="return confirm('Delete this item?')">
                                @csrf
                                @method('DELETE')
                                <x-app-button type="submit" variant="danger" size="sm">
                                    <x-icon name="trash" class="size-4" />
                                    Delete
                                </x-app-button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-3 text-center text-text-muted">No items yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-border p-4">{{ $items->links() }}</div>
</div>
@endsection