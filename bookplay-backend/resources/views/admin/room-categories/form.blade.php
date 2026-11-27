@extends('layouts.admin')
@section('title', $category->exists ? 'Edit room category' : 'Add room category')
@section('content')
<div class="mb-6">
    <p class="text-sm text-text-muted">{{ $category->exists ? 'Update room category details' : 'Create a room type for rooms and bundles' }}</p>
    <h2 class="text-2xl font-bold sm:text-3xl">{{ $category->exists ? 'Edit room category' : 'Add room category' }}</h2>
</div>

<form method="post" action="{{ $category->exists ? route('admin.room-categories.update', $category) : route('admin.room-categories.store') }}" class="max-w-2xl space-y-4 rounded-xl border border-border bg-surface p-6 shadow-sm">
    @csrf
    @if ($category->exists) @method('PUT') @endif

    <div class="space-y-1">
        <label for="category-name" class="block text-sm font-medium text-text-primary">Name</label>
        <input id="category-name" name="name" value="{{ old('name', $category->name) }}" placeholder="e.g. Regular, Deluxe, VVIP" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>

    <div class="space-y-1">
        <label for="category-price" class="block text-sm font-medium text-text-primary">Harga per Jam (Rp)</label>
        <input id="category-price" name="price_per_hour" type="number" min="0" value="{{ old('price_per_hour', $category->price_per_hour ?? 0) }}" placeholder="Harga per jam" class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="space-y-1">
            <label for="category-tv-size" class="block text-sm font-medium text-text-primary">Ukuran TV (inch)</label>
            <input id="category-tv-size" name="tv_size_inch" type="number" min="0" max="255" value="{{ old('tv_size_inch', $category->tv_size_inch) }}" placeholder="Contoh: 32, 43, 55" class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>

        <div class="space-y-1">
            <label for="category-ps-count" class="block text-sm font-medium text-text-primary">Jumlah PlayStation</label>
            <input id="category-ps-count" name="playstation_count" type="number" min="0" max="255" value="{{ old('playstation_count', $category->playstation_count) }}" placeholder="Contoh: 1" class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>

        <div class="space-y-1">
            <label for="category-controller-count" class="block text-sm font-medium text-text-primary">Jumlah Controller</label>
            <input id="category-controller-count" name="controller_count" type="number" min="0" max="255" value="{{ old('controller_count', $category->controller_count) }}" placeholder="Contoh: 2, 4" class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>

        <div class="space-y-1">
            <label for="category-seat-type" class="block text-sm font-medium text-text-primary">Jenis Tempat Duduk</label>
            <input id="category-seat-type" name="seat_type" value="{{ old('seat_type', $category->seat_type) }}" placeholder="Contoh: Tempat duduk standar, Sofa nyaman, Sofa premium" class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>
    </div>

    <div class="space-y-1">
        <label for="category-description" class="block text-sm font-medium text-text-primary">Deskripsi Ruangan</label>
        <textarea id="category-description" name="description" rows="3" placeholder="Deskripsi singkat ruangan" class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">{{ old('description', $category->description) }}</textarea>
    </div>

    <div class="space-y-1">
        <label for="category-privacy" class="block text-sm font-medium text-text-primary">Tipe Ruangan (Privasi)</label>
        <select id="category-privacy" name="privacy_type" class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="shared" @selected(old('privacy_type', $category->privacy_type ?? 'shared') === 'shared')>Shared Area</option>
            <option value="private" @selected(old('privacy_type', $category->privacy_type ?? 'shared') === 'private')>Private Room</option>
        </select>
        <p class="text-xs text-text-muted">Shared Area: area bersama. Private Room: ruangan pribadi dengan akses terbatas.</p>
    </div>

    <div class="space-y-1">
        <label for="category-additional" class="block text-sm font-medium text-text-primary">Fasilitas Tambahan (teks bebas)</label>
        <textarea id="category-additional" name="additional_facilities" rows="3" placeholder="Fasilitas tambahan seperti: AC, RGB lighting, Sound system, Meja makanan dan minuman" class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">{{ old('additional_facilities', $category->additional_facilities) }}</textarea>
        <p class="text-xs text-text-muted">Teks bebas untuk fasilitas tambahan yang ditampilkan di aplikasi.</p>
    </div>

    <label class="inline-flex items-center gap-2 text-sm">
        <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $category->is_active ?? true)) class="size-4 rounded border-border text-primary focus:ring-primary">
        Aktif
    </label>

    <div class="flex items-center gap-2 border-t border-border pt-4">
        <x-app-button type="submit">
            <x-icon name="save" class="size-4" />
            Simpan
        </x-app-button>
        <x-app-button href="{{ route('admin.room-categories.index') }}" variant="secondary">Batal</x-app-button>
    </div>
</form>
@endsection