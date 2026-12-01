@extends('layouts.admin')
@section('title', $room->exists ? 'Edit room' : 'Tambah room')
@section('breadcrumb_eyebrow', 'Katalog · Room')

@section('content')
@php
    $selectedCategory = old('room_category_id', $room->room_category_id ?: \App\Models\RoomCategory::query()->where('name', $room->type)->value('id'));
    $inputClass = 'w-full rounded-md border bg-surface px-3 py-2.5 text-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-2 focus:ring-primary/15';
    $isPublished = $room->exists && ! $room->is_closed && $room->status === 'Available';
@endphp

<x-page-header
    :title="$room->exists ? 'Edit room' : 'Tambah room'"
    :subtitle="$room->exists ? 'Perbarui detail, harga, ketersediaan, dan foto room.' : 'Room baru akan tampil di aplikasi setelah statusnya tersedia.'"
    :breadcrumb="['Room' => route('admin.rooms.index'), $room->exists ? $room->name : 'Baru' => null]"
    :back="route('admin.rooms.index')"
>
    <x-slot:actions>
        @if ($room->exists)
            <x-badge :variant="$isPublished ? 'success' : 'warning'">
                {{ $isPublished ? 'Tayang di aplikasi' : ($room->is_closed ? 'Ditutup' : $room->status) }}
            </x-badge>
        @endif
    </x-slot:actions>
</x-page-header>

@if ($categories->isEmpty())
    <div class="mb-5 flex flex-wrap items-center gap-2 rounded-lg border border-warning/25 bg-warning-light px-4 py-3 text-sm text-warning">
        <x-icon name="alert" class="size-4" />
        <span>Belum ada kategori room. Buat kategori terlebih dahulu.</span>
        <a class="font-semibold underline" href="{{ route('admin.room-categories.create') }}">Tambah kategori room</a>
    </div>
@endif

<form method="post" enctype="multipart/form-data" action="{{ $room->exists ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}" class="pb-24">
    @csrf
    @if ($room->exists) @method('PUT') @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="space-y-5">
            <x-card title="Informasi dasar" subtitle="Nama dan kategori menentukan cara room tampil di aplikasi.">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="name" label="Nama ruangan" required hint="Contoh: Ruangan 1, VIP A, PS5 Corner.">
                        <input id="name" name="name" value="{{ old('name', $room->name) }}" placeholder="Nama room" required
                               class="{{ $inputClass }} {{ $errors->has('name') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                    </x-field>

                    <x-field name="room_category_id" label="Kategori room" required hint="Nama kategori dipakai sebagai tipe room.">
                        <select id="room_category_id" name="room_category_id" required
                                class="{{ $inputClass }} {{ $errors->has('room_category_id') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>
                                    {{ $category->name }}@unless($category->is_active) (nonaktif) @endunless
                                </option>
                            @endforeach
                        </select>
                    </x-field>
                </div>
            </x-card>

            <x-card title="Harga & kapasitas">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="price_per_hour" label="Harga per jam" required hint="Masukkan angka tanpa titik. Contoh: 35000.">
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-text-muted">Rp</span>
                            <input id="price_per_hour" name="price_per_hour" type="number" min="0" step="1" value="{{ old('price_per_hour', $room->price_per_hour) }}" required
                                   class="{{ $inputClass }} tnum pl-9 {{ $errors->has('price_per_hour') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                        </div>
                    </x-field>

                    <x-field name="quantity" label="Jumlah unit" required hint="Unit yang bisa dibooking pada jam yang sama. 0 = tidak bisa dibooking.">
                        <input id="quantity" name="quantity" type="number" min="0" max="999" value="{{ old('quantity', $room->quantity ?? 1) }}" required
                               class="{{ $inputClass }} tnum {{ $errors->has('quantity') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                    </x-field>
                </div>
            </x-card>

            @include('admin.rooms.partials.photos', ['room' => $room])
        </div>

        <div class="space-y-5">
            <x-card title="Ketersediaan">
                <div class="space-y-4">
                    <x-field name="status" label="Status teknis" hint="Maintenance menyembunyikan room dari pencarian.">
                        <select id="status" name="status" class="{{ $inputClass }} border-border-strong focus:border-primary">
                            @foreach (['Available' => 'Tersedia', 'Maintenance' => 'Perbaikan', 'Unavailable' => 'Tidak tersedia'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $room->status ?: 'Available') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-field>

                    <label class="flex cursor-pointer items-start gap-2.5 rounded-md border border-border-subtle bg-surface-sunken/50 p-3">
                        <input name="is_closed" type="checkbox" value="1" @checked(old('is_closed', $room->is_closed)) class="mt-0.5 size-4 rounded border-border-strong text-primary focus:ring-primary/30">
                        <span>
                            <span class="block text-sm font-medium text-text-primary">Tutup untuk booking</span>
                            <span class="mt-0.5 block text-xs text-text-muted">Room tetap tersimpan, tetapi pelanggan tidak bisa memesan.</span>
                        </span>
                    </label>
                </div>
            </x-card>

            @if ($room->exists)
                <x-card title="Ringkasan">
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-text-muted">Tipe</dt>
                            <dd class="text-text-primary">{{ $room->type ?: '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-text-muted">Foto</dt>
                            <dd class="tnum text-text-primary">{{ $room->photos->count() }} / 8</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-text-muted">Total booking</dt>
                            <dd class="tnum text-text-primary">{{ $room->bookings()->count() }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-text-muted">Terakhir diubah</dt>
                            <dd class="text-text-primary">{{ $room->updated_at?->format('d M Y, H:i') ?? '—' }}</dd>
                        </div>
                    </dl>
                </x-card>

                <x-card title="Zona berbahaya">
                    <p class="text-sm text-text-secondary">
                        Room dengan riwayat booking tidak dihapus, hanya dinonaktifkan agar data transaksi tetap utuh.
                    </p>
                    {{-- Tombol hapus di luar form edit (lihat form tersembunyi di bawah)
                         agar tidak membuat <form> bersarang. --}}
                    <x-app-button type="button" variant="danger" size="sm" class="mt-3" data-room-delete>
                        <x-icon name="trash" class="size-4" />
                        Hapus room
                    </x-app-button>
                </x-card>
            @endif
        </div>
    </div>

    <div class="sticky bottom-0 z-10 mt-6 -mx-4 border-t border-border-subtle bg-surface/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
        <div class="mx-auto flex max-w-[1400px] flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-text-muted">Perubahan langsung berlaku setelah disimpan.</p>
            <div class="flex items-center gap-2">
                <x-app-button href="{{ route('admin.rooms.index') }}" variant="secondary">Batal</x-app-button>
                <x-app-button type="submit">
                    <x-icon name="save" class="size-4" />
                    {{ $room->exists ? 'Simpan perubahan' : 'Simpan room' }}
                </x-app-button>
            </div>
        </div>
    </div>
</form>

@if ($room->exists)
    <form id="room-delete-form" method="post" action="{{ route('admin.rooms.destroy', $room) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>
    @push('scripts')
        <script>
            document.querySelector('[data-room-delete]')?.addEventListener('click', function () {
                if (window.confirm('Hapus room {{ $room->name }}?')) {
                    document.getElementById('room-delete-form').submit();
                }
            });
        </script>
    @endpush
@endif
@endsection
