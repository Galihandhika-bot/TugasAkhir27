@extends('layouts.admin')
@section('title', 'Room Categories')
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Room types used when adding rooms and bundles</p>
        <h2 class="text-2xl font-bold sm:text-3xl">Room Categories</h2>
    </div>
    <x-app-button href="{{ route('admin.room-categories.create') }}">
        <x-icon name="plus" class="size-4" />
        Add category
    </x-app-button>
</div>

<form method="get" class="mb-4 flex flex-wrap items-end gap-2 rounded-xl border border-border bg-surface p-4 shadow-sm">
    <div class="min-w-[240px] flex-1">
        <label for="filter-search" class="mb-1 block text-xs font-medium uppercase text-text-muted">Search</label>
        <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Category name" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <x-app-button type="submit" variant="secondary">
        <x-icon name="search" class="size-4" />
        Search
    </x-app-button>
    @if (request()->filled('search'))
        <x-app-button href="{{ route('admin.room-categories.index') }}" variant="ghost">Reset</x-app-button>
    @endif
</form>

<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
    <table class="w-full min-w-[640px] text-left text-sm">
        <thead class="bg-surface-variant text-xs uppercase text-text-muted">
            <tr>
                <th class="p-3">Name</th>
                <th class="p-3">Rooms</th>
                <th class="p-3">Bundles</th>
                <th class="p-3">Facilities</th>
                <th class="p-3">Active</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($categories as $category)
                <tr class="border-t border-border transition-colors hover:bg-surface-variant">
                    <td class="p-3 font-medium">{{ $category->name }}</td>
                    <td class="p-3">{{ $category->rooms_count }}</td>
                    <td class="p-3">{{ $category->bundles_count }}</td>
                    <td class="p-3">{{ $category->facilities_count }}</td>
                    <td class="p-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $category->is_active ? 'bg-success/10 text-success' : 'bg-border-medium/10 text-text-muted' }}">
                            {{ $category->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="p-3">
                        <div class="flex items-center justify-end gap-2">
                            <x-app-button href="{{ route('admin.room-categories.show', $category) }}" variant="secondary" size="sm">
                                <x-icon name="eye" class="size-4" />
                                Detail
                            </x-app-button>
                            <x-app-button href="{{ route('admin.room-categories.edit', $category) }}" variant="secondary" size="sm">
                                <x-icon name="pencil" class="size-4" />
                                Edit
                            </x-app-button>
                            @if ($category->is_active)
                                <form method="post" action="{{ route('admin.room-categories.destroy', $category) }}" onsubmit="return confirm('Deactivate this room category? Rooms and bundles keep their category.')">
                                    @csrf
                                    @method('DELETE')
                                    <x-app-button type="submit" variant="danger" size="sm">
                                        <x-icon name="x" class="size-4" />
                                        Deactivate
                                    </x-app-button>
                                </form>
                            @else
                                <x-app-button href="{{ route('admin.room-categories.edit', $category) }}" variant="secondary" size="sm">
                                    <x-icon name="check" class="size-4" />
                                    Reactivate
                                </x-app-button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-3 text-center text-text-muted">No room categories yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-border p-4">{{ $categories->links() }}</div>
</div>
@endsection