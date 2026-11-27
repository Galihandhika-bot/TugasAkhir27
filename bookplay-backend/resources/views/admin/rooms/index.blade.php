@extends('layouts.admin')
@section('title', 'Rooms')
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Manage rooms, pricing and availability</p>
        <h2 class="text-2xl font-bold sm:text-3xl">Rooms</h2>
    </div>
    <x-app-button href="{{ route('admin.rooms.create') }}">
        <x-icon name="plus" class="size-4" />
        Add room
    </x-app-button>
</div>

<form method="get" class="mb-4 flex flex-wrap items-end gap-2 rounded-xl border border-border bg-surface p-4 shadow-sm">
    <div class="min-w-[220px] flex-1">
        <label for="filter-search" class="mb-1 block text-xs font-medium uppercase text-text-muted">Search</label>
        <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Name or type" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <div class="w-44">
        <label for="filter-status" class="mb-1 block text-xs font-medium uppercase text-text-muted">Availability</label>
        <select id="filter-status" name="status" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">All statuses</option>
            @foreach (['Available', 'Maintenance', 'Unavailable'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
            @endforeach
        </select>
    </div>
    <x-app-button type="submit" variant="secondary">
        <x-icon name="filter" class="size-4" />
        Filter
    </x-app-button>
    @if (request()->hasAny(['search', 'status']))
        <x-app-button href="{{ route('admin.rooms.index') }}" variant="ghost">Reset</x-app-button>
    @endif
</form>

<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
    <table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-surface-variant text-xs uppercase text-text-muted">
            <tr>
                <th class="p-3">Name</th>
                <th class="p-3">Type</th>
                <th class="p-3">Price/hour</th>
                <th class="p-3">Qty</th>
                <th class="p-3">Status</th>
                <th class="p-3">Availability</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rooms as $room)
                <tr class="border-t border-border transition-colors hover:bg-surface-variant">
                    <td class="p-3 font-medium">{{ $room->name }}</td>
                    <td class="p-3">{{ $room->category?->name ?? $room->type }}</td>
                    <td class="p-3">Rp{{ number_format($room->price_per_hour, 0, ',', '.') }}</td>
                    <td class="p-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $room->quantity > 0 ? 'bg-success/10 text-success' : 'bg-error/10 text-error' }}">
                            {{ $room->quantity > 0 ? $room->quantity.' tersedia' : 'Habis' }}
                        </span>
                    </td>
                    <td class="p-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $room->is_closed ? 'bg-error/10 text-error' : 'bg-success/10 text-success' }}">
                            {{ $room->is_closed ? 'Closed' : 'Open' }}
                        </span>
                    </td>
                    <td class="p-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $room->status === 'Available' ? 'bg-success/10 text-success' : ($room->status === 'Maintenance' ? 'bg-warning/10 text-warning' : 'bg-border-medium/10 text-text-muted') }}">
                            {{ $room->status }}
                        </span>
                    </td>
                    <td class="p-3">
                        <div class="flex items-center justify-end gap-2">
                            <x-app-button href="{{ route('admin.rooms.edit', $room) }}" variant="secondary" size="sm">
                                <x-icon name="pencil" class="size-4" />
                                Edit
                            </x-app-button>
                            <form method="post" action="{{ route('admin.rooms.destroy', $room) }}" onsubmit="return confirm('Delete this room?')">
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
                    <td colspan="7" class="p-3 text-center text-text-muted">No rooms match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-border p-4">{{ $rooms->links() }}</div>
</div>
@endsection