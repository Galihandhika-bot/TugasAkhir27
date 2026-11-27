@extends('layouts.admin')
@section('title', $item->exists ? 'Edit item' : 'Add item')
@section('content')
<div class="mb-6">
    <p class="text-sm text-text-muted">{{ $item->exists ? 'Update menu item details' : 'Create a menu item' }}</p>
    <h2 class="text-2xl font-bold sm:text-3xl">{{ $item->exists ? 'Edit item' : 'Add item' }}</h2>
</div>

@if ($categories->isEmpty())
    <div class="mb-4 rounded-lg border border-warning/30 bg-warning-light p-4 text-sm text-warning">
        No F&B categories yet. Create a category first before adding an item.
        <a class="ml-1 font-semibold text-primary underline" href="{{ route('admin.fnb.categories.create') }}">Add category</a>
    </div>
@endif

<form method="post" action="{{ $item->exists ? route('admin.fnb.items.update', $item) : route('admin.fnb.items.store') }}" class="max-w-xl space-y-4 rounded-xl border border-border bg-surface p-6 shadow-sm">
    @csrf
    @if ($item->exists) @method('PUT') @endif

    <div class="space-y-1">
        <label for="item-category" class="block text-sm font-medium text-text-primary">Category</label>
        <select id="item-category" name="fnb_category_id" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">-- Select category --</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('fnb_category_id', $item->fnb_category_id) == $category->id)>{{ $category->name }}@unless($category->is_active) (Inactive) @endunless</option>
            @endforeach
        </select>
    </div>

    <div class="space-y-1">
        <label for="item-name" class="block text-sm font-medium text-text-primary">Name</label>
        <input id="item-name" name="name" value="{{ old('name', $item->name) }}" placeholder="Name" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>

    <div class="space-y-1">
        <label for="item-price" class="block text-sm font-medium text-text-primary">Price</label>
        <input id="item-price" name="price" type="number" min="0" value="{{ old('price', $item->price) }}" placeholder="Price" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>

    <div class="space-y-1">
        <label for="item-quantity" class="block text-sm font-medium text-text-primary">Stok</label>
        <input id="item-quantity" name="quantity" type="number" min="0" max="9999" value="{{ old('quantity', $item->quantity ?? 0) }}" placeholder="Stok" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        <p class="text-xs text-text-muted">Stok berkurang setiap item dipesan dan kembali saat booking dibatalkan. 0 berarti item tidak dapat dipesan.</p>
    </div>

    <label class="inline-flex items-center gap-2 text-sm">
        <input name="is_available" type="checkbox" value="1" @checked(old('is_available', $item->is_available ?? true)) class="size-4 rounded border-border text-primary focus:ring-primary">
        Available
    </label>

    <div class="flex items-center gap-2 border-t border-border pt-4">
        <x-app-button type="submit">
            <x-icon name="save" class="size-4" />
            Save
        </x-app-button>
        <x-app-button href="{{ route('admin.fnb.items.index') }}" variant="secondary">Cancel</x-app-button>
    </div>
</form>
@endsection