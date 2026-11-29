@extends('layouts.admin')
@section('title', $item->exists ? 'Edit item F&B' : 'Tambah item F&B')
@section('breadcrumb_eyebrow', 'Katalog · Item F&B')

@section('content')
    @php
        $input = 'w-full rounded-md border bg-surface px-3 py-2.5 text-sm placeholder:text-text-tertiary focus:outline-none focus:ring-2 focus:ring-primary/15';
        $border = fn (string $field) => $errors->has($field) ? 'border-error' : 'border-border-strong focus:border-primary';
    @endphp

    <x-page-header
        :title="$item->exists ? 'Edit item F&B' : 'Tambah item F&B'"
        subtitle="Harga dan stok dipakai langsung saat pelanggan memesan."
        :breadcrumb="['Item F&B' => route('admin.fnb.items.index'), $item->exists ? $item->name : 'Baru' => null]"
        :back="route('admin.fnb.items.index')"
    />

    @if ($categories->isEmpty())
        <div class="mb-4 flex flex-wrap items-center gap-2 rounded-md border border-warning/25 bg-warning-light px-4 py-3 text-sm text-warning">
            <x-icon name="alert" class="size-4" />
            <span>Belum ada kategori F&B.</span>
            <a href="{{ route('admin.fnb.categories.create') }}" class="font-semibold underline">Tambah kategori dulu</a>
        </div>
    @endif

    <form method="post" action="{{ $item->exists ? route('admin.fnb.items.update', $item) : route('admin.fnb.items.store') }}" class="max-w-2xl">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <x-card title="Detail item">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-field name="name" label="Nama item" required>
                        <input id="name" name="name" value="{{ old('name', $item->name) }}" placeholder="Contoh: Es Teh Manis" required
                               class="{{ $input }} {{ $border('name') }}">
                    </x-field>
                </div>

                <x-field name="fnb_category_id" label="Kategori" required>
                    <select id="fnb_category_id" name="fnb_category_id" required class="{{ $input }} {{ $border('fnb_category_id') }}">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('fnb_category_id', $item->fnb_category_id) == $category->id)>
                                {{ $category->name }}@unless($category->is_active) (nonaktif) @endunless
                            </option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="price" label="Harga" required hint="Angka tanpa titik.">
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-text-muted">Rp</span>
                        <input id="price" name="price" type="number" min="0" step="500" value="{{ old('price', $item->price) }}" required
                               class="{{ $input }} tnum pl-9 {{ $border('price') }}">
                    </div>
                </x-field>

                <x-field name="quantity" label="Stok" required hint="Berkurang otomatis saat dipesan, kembali saat booking dibatalkan. 0 = tidak bisa dipesan.">
                    <input id="quantity" name="quantity" type="number" min="0" max="9999" value="{{ old('quantity', $item->quantity ?? 0) }}" required
                           class="{{ $input }} tnum {{ $border('quantity') }}">
                </x-field>
            </div>

            <label class="mt-4 flex cursor-pointer items-start gap-2.5 rounded-md border border-border-subtle bg-surface-sunken/50 p-3">
                <input name="is_available" type="checkbox" value="1" @checked(old('is_available', $item->is_available ?? true)) class="mt-0.5 size-4 rounded border-border-strong text-primary focus:ring-primary/30">
                <span>
                    <span class="block text-sm font-medium text-text-primary">Tersedia untuk dipesan</span>
                    <span class="mt-0.5 block text-xs text-text-muted">Matikan sementara tanpa menghapus item dari daftar.</span>
                </span>
            </label>

            <div class="mt-5 flex items-center gap-2 border-t border-border-subtle pt-4">
                <x-app-button type="submit">
                    <x-icon name="save" class="size-4" />
                    Simpan
                </x-app-button>
                <x-app-button href="{{ route('admin.fnb.items.index') }}" variant="secondary">Batal</x-app-button>
            </div>
        </x-card>
    </form>
@endsection
