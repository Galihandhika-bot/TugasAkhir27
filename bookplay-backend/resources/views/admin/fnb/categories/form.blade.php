@extends('layouts.admin')
@section('title', $category->exists ? 'Edit category' : 'Add category')
@section('content')
<div class="mb-6">
    <p class="text-sm text-text-muted">{{ $category->exists ? 'Update category details' : 'Create a menu category' }}</p>
    <h2 class="text-2xl font-bold sm:text-3xl">{{ $category->exists ? 'Edit category' : 'Add category' }}</h2>
</div>

<form method="post" action="{{ $category->exists ? route('admin.fnb.categories.update', $category) : route('admin.fnb.categories.store') }}" class="max-w-xl space-y-4 rounded-xl border border-border bg-surface p-6 shadow-sm">
    @csrf
    @if ($category->exists) @method('PUT') @endif

    <div class="space-y-1">
        <label for="category-name" class="block text-sm font-medium text-text-primary">Name</label>
        <input id="category-name" name="name" value="{{ old('name', $category->name) }}" placeholder="Name" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>

    <label class="inline-flex items-center gap-2 text-sm">
        <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $category->is_active ?? true)) class="size-4 rounded border-border text-primary focus:ring-primary">
        Active
    </label>

    <div class="flex items-center gap-2 border-t border-border pt-4">
        <x-app-button type="submit">
            <x-icon name="save" class="size-4" />
            Save
        </x-app-button>
        <x-app-button href="{{ route('admin.fnb.categories.index') }}" variant="secondary">Cancel</x-app-button>
    </div>
</form>
@endsection