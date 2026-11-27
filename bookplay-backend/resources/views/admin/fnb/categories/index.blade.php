@extends('layouts.admin')
@section('title', 'F&B Categories')
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Group menu items into categories</p>
        <h2 class="text-2xl font-bold sm:text-3xl">F&B Categories</h2>
    </div>
    <x-app-button href="{{ route('admin.fnb.categories.create') }}">
        <x-icon name="plus" class="size-4" />
        Add category
    </x-app-button>
</div>

<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
    <table class="w-full min-w-[600px] text-left text-sm">
        <thead class="bg-surface-variant text-xs uppercase text-text-muted">
            <tr>
                <th class="p-3">Name</th>
                <th class="p-3">Items</th>
                <th class="p-3">Active</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($categories as $category)
                <tr class="border-t border-border transition-colors hover:bg-surface-variant">
                    <td class="p-3 font-medium">{{ $category->name }}</td>
                    <td class="p-3">{{ $category->items_count }}</td>
                    <td class="p-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $category->is_active ? 'bg-success/10 text-success' : 'bg-border-medium/10 text-text-muted' }}">
                            {{ $category->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="p-3">
                        <div class="flex items-center justify-end gap-2">
                            <x-app-button href="{{ route('admin.fnb.categories.edit', $category) }}" variant="secondary" size="sm">
                                <x-icon name="pencil" class="size-4" />
                                Edit
                            </x-app-button>
                            @if ($category->is_active)
                                <form method="post" action="{{ route('admin.fnb.categories.destroy', $category) }}" onsubmit="return confirm('Deactivate this category and its menu items? They stay in the list and can be activated again.')">
                                    @csrf
                                    @method('DELETE')
                                    <x-app-button type="submit" variant="danger" size="sm">
                                        <x-icon name="x" class="size-4" />
                                        Deactivate
                                    </x-app-button>
                                </form>
                            @else
                                <x-app-button href="{{ route('admin.fnb.categories.edit', $category) }}" variant="secondary" size="sm">
                                    <x-icon name="check" class="size-4" />
                                    Reactivate
                                </x-app-button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="p-3 text-center text-text-muted">No categories yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-border p-4">{{ $categories->links() }}</div>
</div>
@endsection