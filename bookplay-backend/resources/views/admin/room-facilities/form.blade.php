@extends('layouts.admin')
@section('title', $facility->exists ? 'Edit Facility' : 'Add Facility')
@section('content')
<div class="mb-6">
    <p class="text-sm text-text-muted">{{ $facility->exists ? 'Update facility details' : 'Add a new facility for ' . $roomCategory->name }}</p>
    <h2 class="text-2xl font-bold sm:text-3xl">{{ $facility->exists ? 'Edit Facility' : 'Add Facility' }} <span class="text-primary font-normal">/</span> {{ $roomCategory->name }}</h2>
</div>

<form method="post" action="{{ $facility->exists ? route('admin.room-facilities.update', [$roomCategory, $facility]) : route('admin.room-facilities.store', $roomCategory) }}" class="max-w-2xl space-y-4 rounded-xl border border-border bg-surface p-6 shadow-sm">
    @csrf
    @if ($facility->exists) @method('PUT') @endif

    <input type="hidden" name="room_category_id" value="{{ $roomCategory->id }}">

    <div class="space-y-1">
        <label for="facility-name" class="block text-sm font-medium text-text-primary">Nama Fasilitas</label>
        <input id="facility-name" name="name" value="{{ old('name', $facility->name) }}" placeholder="Contoh: TV LED 32 inch, 2 Controller, AC" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>

    <div class="space-y-1">
        <label for="facility-description" class="block text-sm font-medium text-text-primary">Deskripsi (Opsional)</label>
        <textarea id="facility-description" name="description" rows="3" placeholder="Deskripsi singkat fasilitas" class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">{{ old('description', $facility->description) }}</textarea>
    </div>

    <div class="space-y-1">
        <label for="facility-icon" class="block text-sm font-medium text-text-primary">Ikon (FontAwesome class)</label>
        <input id="facility-icon" name="icon" value="{{ old('icon', $facility->icon) }}" placeholder="Contoh: fa-tv, fa-gamepad, fa-snowflake, fa-couch, fa-music" class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        <p class="text-xs text-text-muted">Gunakan class FontAwesome 6 (contoh: fa-tv, fa-gamepad, fa-snowflake, fa-couch, fa-music, fa-wifi, fa-lock, fa-user-shield)</p>
    </div>

    <label class="inline-flex items-center gap-2 text-sm">
        <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $facility->is_active ?? true)) class="size-4 rounded border-border text-primary focus:ring-primary">
        Aktif
    </label>

    <div class="flex items-center gap-2 border-t border-border pt-4">
        <x-app-button type="submit">
            <x-icon name="save" class="size-4" />
            Simpan
        </x-app-button>
        <x-app-button href="{{ route('admin.room-facilities.index', $roomCategory) }}" variant="secondary">Batal</x-app-button>
    </div>
</form>
@endsection