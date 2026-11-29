@extends('layouts.admin')
@section('title', $category->exists ? 'Edit kategori F&B' : 'Tambah kategori F&B')
@section('breadcrumb_eyebrow', 'Katalog · Kategori F&B')

@section('content')
    <x-page-header
        :title="$category->exists ? 'Edit kategori F&B' : 'Tambah kategori F&B'"
        subtitle="Nama kategori tampil sebagai filter di aplikasi."
        :breadcrumb="['Kategori F&B' => route('admin.fnb.categories.index'), $category->exists ? $category->name : 'Baru' => null]"
        :back="route('admin.fnb.categories.index')"
    />

    <form method="post" action="{{ $category->exists ? route('admin.fnb.categories.update', $category) : route('admin.fnb.categories.store') }}" class="max-w-xl">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <x-card title="Detail kategori">
            <div class="space-y-4">
                <x-field name="name" label="Nama kategori" required hint="Contoh: Makanan, Minuman, Snack.">
                    <input id="name" name="name" value="{{ old('name', $category->name) }}" placeholder="Nama kategori" required
                           class="w-full rounded-md border bg-surface px-3 py-2.5 text-sm placeholder:text-text-tertiary focus:outline-none focus:ring-2 focus:ring-primary/15 {{ $errors->has('name') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                </x-field>

                <label class="flex cursor-pointer items-start gap-2.5 rounded-md border border-border-subtle bg-surface-sunken/50 p-3">
                    <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $category->is_active ?? true)) class="mt-0.5 size-4 rounded border-border-strong text-primary focus:ring-primary/30">
                    <span>
                        <span class="block text-sm font-medium text-text-primary">Aktif</span>
                        <span class="mt-0.5 block text-xs text-text-muted">Kategori nonaktif disembunyikan dari aplikasi.</span>
                    </span>
                </label>
            </div>

            <div class="mt-5 flex items-center gap-2 border-t border-border-subtle pt-4">
                <x-app-button type="submit">
                    <x-icon name="save" class="size-4" />
                    Simpan
                </x-app-button>
                <x-app-button href="{{ route('admin.fnb.categories.index') }}" variant="secondary">Batal</x-app-button>
            </div>
        </x-card>
    </form>
@endsection
