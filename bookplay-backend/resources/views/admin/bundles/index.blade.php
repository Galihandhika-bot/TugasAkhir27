@extends('layouts.admin')
@section('title', 'Bundles')
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Packages combining rooms with add-ons</p>
        <h2 class="text-2xl font-bold sm:text-3xl">Bundles</h2>
    </div>
    <x-app-button href="{{ route('admin.bundles.create') }}">
        <x-icon name="plus" class="size-4" />
        Add bundle
    </x-app-button>
</div>

<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
    <table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-surface-variant text-xs uppercase text-text-muted">
            <tr>
                <th class="p-3">Name</th>
                <th class="p-3">Room type</th>
                <th class="p-3">Duration</th>
                <th class="p-3">Price</th>
                <th class="p-3">Active</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bundles as $bundle)
                <tr class="border-t border-border transition-colors hover:bg-surface-variant">
                    <td class="p-3 font-medium">{{ $bundle->name }}</td>
                    <td class="p-3">{{ $bundle->category?->name ?? $bundle->room_type }}</td>
                    <td class="p-3">{{ $bundle->duration_hours }}h</td>
                    <td class="p-3">Rp{{ number_format($bundle->price, 0, ',', '.') }}</td>
                    <td class="p-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $bundle->is_active ? 'bg-success/10 text-success' : 'bg-border-medium/10 text-text-muted' }}">
                            {{ $bundle->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="p-3">
                        <div class="flex items-center justify-end gap-2">
                            <x-app-button href="{{ route('admin.bundles.edit', $bundle) }}" variant="secondary" size="sm">
                                <x-icon name="pencil" class="size-4" />
                                Edit
                            </x-app-button>
                            <form method="post" action="{{ route('admin.bundles.destroy', $bundle) }}" onsubmit="return confirm('Delete this bundle?')">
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
                    <td colspan="6" class="p-3 text-center text-text-muted">No bundles yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-border p-4">{{ $bundles->links() }}</div>
</div>
@endsection