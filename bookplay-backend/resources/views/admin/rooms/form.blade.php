@extends('layouts.admin')
@section('title', $room->exists ? 'Edit room' : 'Add room')
@section('content')
@php
    $selectedCategory = old('room_category_id', $room->room_category_id ?: \App\Models\RoomCategory::query()->where('name', $room->type)->value('id'));
@endphp

<div class="mb-6">
    <p class="text-sm text-text-muted">{{ $room->exists ? 'Update room details and availability' : 'Create a new bookable room' }}</p>
    <h2 class="text-2xl font-bold sm:text-3xl">{{ $room->exists ? 'Edit room' : 'Add room' }}</h2>
</div>

@if ($categories->isEmpty())
    <div class="mb-4 rounded-lg border border-warning/30 bg-warning-light p-4 text-sm text-warning">
        No room categories yet. Create a category first before adding a room.
        <a class="ml-1 font-semibold text-primary underline" href="{{ route('admin.room-categories.create') }}">Add room category</a>
    </div>
@endif

<form method="post" action="{{ $room->exists ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}" class="max-w-xl space-y-4 rounded-xl border border-border bg-surface p-6 shadow-sm">
    @csrf
    @if ($room->exists) @method('PUT') @endif

    <div class="space-y-1">
        <label for="room-name" class="block text-sm font-medium text-text-primary">Name</label>
        <input id="room-name" name="name" value="{{ old('name', $room->name) }}" placeholder="Name" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>

    <div class="space-y-1">
        <label for="room-category" class="block text-sm font-medium text-text-primary">Category</label>
        <select id="room-category" name="room_category_id" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">-- Select category --</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>{{ $category->name }}@unless($category->is_active) (Inactive) @endunless</option>
            @endforeach
        </select>
        <p class="text-xs text-text-muted">The category name is saved as the room type and is used to match bundles.</p>
    </div>

    <div class="space-y-1">
        <label for="room-price" class="block text-sm font-medium text-text-primary">Price per hour</label>
        <input id="room-price" name="price_per_hour" type="number" min="0" value="{{ old('price_per_hour', $room->price_per_hour) }}" placeholder="Price per hour" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>

    <div class="space-y-1">
        <label for="room-quantity" class="block text-sm font-medium text-text-primary">Jumlah tersedia</label>
        <input id="room-quantity" name="quantity" type="number" min="0" max="999" value="{{ old('quantity', $room->quantity ?? 1) }}" placeholder="Jumlah tersedia" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        <p class="text-xs text-text-muted">Number of units that can be booked in the same time slot. 0 means the room cannot be booked.</p>
    </div>

    <div class="space-y-1">
        <label for="room-status" class="block text-sm font-medium text-text-primary">Availability</label>
        <select id="room-status" name="status" class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            @foreach (['Available', 'Maintenance', 'Unavailable'] as $status)
                <option value="{{ $status }}" @selected(old('status', $room->status ?: 'Available') === $status)>{{ $status }}</option>
            @endforeach
        </select>
    </div>

    <label class="inline-flex items-center gap-2 text-sm">
        <input name="is_closed" type="checkbox" value="1" @checked(old('is_closed', $room->is_closed)) class="size-4 rounded border-border text-primary focus:ring-primary">
        Closed (not bookable)
    </label>

    <div class="flex items-center gap-2 border-t border-border pt-4">
        <x-app-button type="submit">
            <x-icon name="save" class="size-4" />
            Save
        </x-app-button>
        <x-app-button href="{{ route('admin.rooms.index') }}" variant="secondary">Cancel</x-app-button>
    </div>
</form>
@endsection