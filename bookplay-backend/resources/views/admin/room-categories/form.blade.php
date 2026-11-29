@extends('layouts.admin')
@section('title', $category->exists ? 'Edit kategori' : 'Tambah kategori')
@section('breadcrumb_eyebrow', 'Katalog · Kategori room')

@section('content')
    @php
        $input = 'w-full rounded-md border bg-surface px-3 py-2.5 text-sm text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-2 focus:ring-primary/15';
        $border = fn (string $field) => $errors->has($field) ? 'border-error' : 'border-border-strong focus:border-primary';
    @endphp

    <x-page-header
        :title="$category->exists ? 'Edit kategori' : 'Tambah kategori room'"
        :subtitle="$category->exists ? 'Perbarui spesifikasi dan fasilitas yang tampil di aplikasi.' : 'Kategori baru bisa langsung dipakai saat menambah room.'"
        :breadcrumb="['Kategori room' => route('admin.room-categories.index'), $category->exists ? $category->name : 'Baru' => null]"
        :back="route('admin.room-categories.index')"
    />

    <form method="post" action="{{ $category->exists ? route('admin.room-categories.update', $category) : route('admin.room-categories.store') }}" class="pb-24">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <div class="grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <div class="space-y-5">
                <x-card title="Identitas" subtitle="Nama kategori muncul sebagai tipe room di aplikasi.">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-field name="name" label="Nama kategori" required hint="Contoh: Regular, Deluxe, VVIP.">
                            <input id="name" name="name" value="{{ old('name', $category->name) }}" placeholder="Nama kategori" required
                                   class="{{ $input }} {{ $border('name') }}">
                        </x-field>

                        <x-field name="price_per_hour" label="Harga per jam" hint="Angka tanpa titik. Contoh: 45000.">
                            <div class="relative">
                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-text-muted">Rp</span>
                                <input id="price_per_hour" name="price_per_hour" type="number" min="0" step="500" value="{{ old('price_per_hour', $category->price_per_hour ?? 0) }}"
                                       class="{{ $input }} tnum pl-9 {{ $border('price_per_hour') }}">
                            </div>
                        </x-field>
                    </div>
                </x-card>

                <x-card title="Spesifikasi ruangan" subtitle="Informasi ini membantu pelanggan memilih room.">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-field name="tv_size_inch" label="Ukuran TV (inch)">
                            <input id="tv_size_inch" name="tv_size_inch" type="number" min="0" max="255" value="{{ old('tv_size_inch', $category->tv_size_inch) }}" placeholder="32 / 43 / 55"
                                   class="{{ $input }} tnum {{ $border('tv_size_inch') }}">
                        </x-field>

                        <x-field name="playstation_count" label="Jumlah PlayStation">
                            <input id="playstation_count" name="playstation_count" type="number" min="0" max="255" value="{{ old('playstation_count', $category->playstation_count) }}" placeholder="1"
                                   class="{{ $input }} tnum {{ $border('playstation_count') }}">
                        </x-field>

                        <x-field name="controller_count" label="Jumlah controller">
                            <input id="controller_count" name="controller_count" type="number" min="0" max="255" value="{{ old('controller_count', $category->controller_count) }}" placeholder="2"
                                   class="{{ $input }} tnum {{ $border('controller_count') }}">
                        </x-field>

                        <x-field name="seat_type" label="Jenis tempat duduk">
                            <input id="seat_type" name="seat_type" value="{{ old('seat_type', $category->seat_type) }}" placeholder="Sofa premium"
                                   class="{{ $input }} {{ $border('seat_type') }}">
                        </x-field>

                        <div class="sm:col-span-2">
                            <x-field name="description" label="Deskripsi" hint="Maksimal 2–3 kalimat. Tampil di halaman detail room.">
                                <textarea id="description" name="description" rows="3" placeholder="Ruangan kedap suara dengan TV 55 inci dan sofa untuk empat orang."
                                          class="{{ $input }} {{ $border('description') }}">{{ old('description', $category->description) }}</textarea>
                            </x-field>
                        </div>

                        <div class="sm:col-span-2">
                            <x-field name="additional_facilities" label="Fasilitas tambahan" hint="Teks bebas, satu fasilitas per baris.">
                                <textarea id="additional_facilities" name="additional_facilities" rows="3" placeholder="AC&#10;RGB lighting&#10;Sound system"
                                          class="{{ $input }} {{ $border('additional_facilities') }}">{{ old('additional_facilities', $category->additional_facilities) }}</textarea>
                            </x-field>
                        </div>
                    </div>
                </x-card>
            </div>

            <div class="space-y-5">
                <x-card title="Tipe & status">
                    <x-field name="privacy_type" label="Tingkat privasi">
                        <select id="privacy_type" name="privacy_type" class="{{ $input }} {{ $border('privacy_type') }}">
                            <option value="shared" @selected(old('privacy_type', $category->privacy_type ?? 'shared') === 'shared')>Area bersama</option>
                            <option value="private" @selected(old('privacy_type', $category->privacy_type ?? 'shared') === 'private')>Private room</option>
                        </select>
                    </x-field>

                    <label class="mt-4 flex cursor-pointer items-start gap-2.5 rounded-md border border-border-subtle bg-surface-sunken/50 p-3">
                        <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $category->is_active ?? true)) class="mt-0.5 size-4 rounded border-border-strong text-primary focus:ring-primary/30">
                        <span>
                            <span class="block text-sm font-medium text-text-primary">Aktif</span>
                            <span class="mt-0.5 block text-xs text-text-muted">Kategori nonaktif tidak muncul saat menambah room baru.</span>
                        </span>
                    </label>
                </x-card>

                @if ($category->exists)
                    <x-card title="Ringkasan">
                        <dl class="space-y-2.5 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-text-muted">Room</dt>
                                <dd class="tnum text-text-primary">{{ $category->rooms_count ?? 0 }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-text-muted">Fasilitas</dt>
                                <dd class="tnum text-text-primary">{{ $category->facilities_count ?? 0 }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-text-muted">Terakhir diubah</dt>
                                <dd class="text-text-primary">{{ $category->updated_at?->format('d M Y, H:i') ?? '—' }}</dd>
                            </div>
                        </dl>
                        <x-app-button href="{{ route('admin.room-categories.show', $category) }}" variant="secondary" size="sm" class="mt-4 w-full">
                            <x-icon name="image" class="size-4" />
                            Kelola foto room
                        </x-app-button>
                    </x-card>
                @endif
            </div>
        </div>

        <div class="sticky bottom-0 z-10 mt-6 -mx-4 border-t border-border-subtle bg-surface/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
            <div class="mx-auto flex max-w-[1400px] flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-text-muted">Perubahan berlaku untuk semua room dalam kategori ini.</p>
                <div class="flex items-center gap-2">
                    <x-app-button href="{{ route('admin.room-categories.index') }}" variant="secondary">Batal</x-app-button>
                    <x-app-button type="submit">
                        <x-icon name="save" class="size-4" />
                        Simpan
                    </x-app-button>
                </div>
            </div>
        </div>
    </form>
@endsection
