@extends('layouts.admin')
@section('title', ($facility->exists ? 'Edit' : 'Tambah').' fasilitas — '.$roomCategory->name)
@section('breadcrumb_eyebrow', 'Katalog · Fasilitas')

@section('content')
    @php
        $input = 'w-full rounded-md border bg-surface px-3 py-2.5 text-sm placeholder:text-text-tertiary focus:outline-none focus:ring-2 focus:ring-primary/15';
        $border = fn (string $field) => $errors->has($field) ? 'border-error' : 'border-border-strong focus:border-primary';
        $iconPreview = old('icon', $facility->icon) ?: 'package';
    @endphp

    <x-page-header
        :title="$facility->exists ? 'Edit fasilitas' : 'Tambah fasilitas'"
        :subtitle="$roomCategory->name"
        :breadcrumb="[
            'Kategori room' => route('admin.room-categories.index'),
            $roomCategory->name => route('admin.room-categories.show', $roomCategory),
            'Fasilitas' => route('admin.room-facilities.index', $roomCategory),
        ]"
        :back="route('admin.room-facilities.index', $roomCategory)"
    />

    <form method="post"
          action="{{ $facility->exists ? route('admin.room-facilities.update', [$roomCategory, $facility]) : route('admin.room-facilities.store', $roomCategory) }}"
          class="max-w-2xl">
        @csrf
        @if ($facility->exists) @method('PUT') @endif
        <input type="hidden" name="room_category_id" value="{{ $roomCategory->id }}">

        <x-card title="Detail fasilitas">
            <div class="space-y-4">
                <x-field name="name" label="Nama fasilitas" required hint="Contoh: TV LED 32 inci, 2 controller, AC.">
                    <input id="name" name="name" value="{{ old('name', $facility->name) }}" required
                           class="{{ $input }} {{ $border('name') }}">
                </x-field>

                <x-field name="description" label="Deskripsi" hint="Opsional, satu baris penjelasan.">
                    <textarea id="description" name="description" rows="2"
                              class="{{ $input }} {{ $border('description') }}">{{ old('description', $facility->description) }}</textarea>
                </x-field>

                <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_120px]">
                    <x-field name="icon" label="Ikon (class FontAwesome)" hint="Contoh: fa-tv, fa-gamepad, fa-snowflake, fa-couch, fa-wifi.">
                        <input id="icon" name="icon" value="{{ old('icon', $facility->icon) }}" placeholder="fa-gamepad"
                               class="{{ $input }} {{ $border('icon') }}">
                    </x-field>

                    <div>
                        <p class="mb-1.5 text-xs font-medium text-text-secondary">Pratinjau</p>
                        <div class="flex h-[42px] items-center justify-center gap-2 rounded-md border border-border-subtle bg-surface-sunken">
                            @if (old('icon', $facility->icon))
                                <i class="{{ old('icon', $facility->icon) }} text-lg text-text-primary" aria-hidden="true"></i>
                            @else
                                <x-icon name="package" class="size-5 text-text-tertiary" />
                            @endif
                        </div>
                    </div>
                </div>

                <label class="flex cursor-pointer items-start gap-2.5 rounded-md border border-border-subtle bg-surface-sunken/50 p-3">
                    <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $facility->is_active ?? true)) class="mt-0.5 size-4 rounded border-border-strong text-primary focus:ring-primary/30">
                    <span>
                        <span class="block text-sm font-medium text-text-primary">Aktif</span>
                        <span class="mt-0.5 block text-xs text-text-muted">Fasilitas nonaktif disembunyikan dari aplikasi.</span>
                    </span>
                </label>
            </div>

            <div class="mt-5 flex items-center gap-2 border-t border-border-subtle pt-4">
                <x-app-button type="submit">
                    <x-icon name="save" class="size-4" />
                    Simpan
                </x-app-button>
                <x-app-button href="{{ route('admin.room-facilities.index', $roomCategory) }}" variant="secondary">Batal</x-app-button>
            </div>
        </x-card>
    </form>
@endsection
