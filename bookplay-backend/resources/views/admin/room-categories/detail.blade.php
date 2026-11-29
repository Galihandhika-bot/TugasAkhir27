@extends('layouts.admin')
@section('title', 'Detail kategori — '.$roomCategory->name)
@section('breadcrumb_eyebrow', 'Katalog · Kategori room')

@section('content')
    <x-page-header
        :title="$roomCategory->name"
        subtitle="Detail teknis, fasilitas, dan foto room pada kategori ini."
        :breadcrumb="['Kategori room' => route('admin.room-categories.index'), $roomCategory->name => null]"
        :back="route('admin.room-categories.index')"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.room-facilities.create', $roomCategory) }}" variant="secondary" size="sm">
                <x-icon name="plus" class="size-4" />
                Fasilitas
            </x-app-button>
            <x-app-button href="{{ route('admin.room-categories.edit', $roomCategory) }}">
                <x-icon name="pencil" class="size-4" />
                Edit kategori
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="space-y-5">
            <x-card title="Spesifikasi" subtitle="Data yang dipakai aplikasi pada halaman detail room.">
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    @foreach ([
                        ['Harga per jam', 'Rp'.number_format($roomCategory->price_per_hour ?? 0, 0, ',', '.')],
                        ['Ukuran TV', $roomCategory->tv_size_inch ? $roomCategory->tv_size_inch.' inch' : '—'],
                        ['PlayStation', ($roomCategory->playstation_count ?? '—').' unit'],
                        ['Controller', ($roomCategory->controller_count ?? '—').' pcs'],
                        ['Tempat duduk', $roomCategory->seat_type ?? '—'],
                        ['Tipe ruangan', $roomCategory->privacy_type === 'private' ? 'Private room' : 'Shared area'],
                    ] as [$label, $value])
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-text-muted">{{ $label }}</dt>
                            <dd class="mt-1 font-medium text-text-primary">{{ $value }}</dd>
                        </div>
                    @endforeach

                    <div class="sm:col-span-2">
                        <dt class="text-xs uppercase tracking-wide text-text-muted">Deskripsi</dt>
                        <dd class="mt-1 whitespace-pre-line text-text-secondary">{{ $roomCategory->description ?: 'Belum ada deskripsi.' }}</dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-xs uppercase tracking-wide text-text-muted">Fasilitas tambahan</dt>
                        <dd class="mt-1 whitespace-pre-line text-text-secondary">{{ $roomCategory->additional_facilities ?: '—' }}</dd>
                    </div>
                </dl>
            </x-card>

            {{-- Gallery entry point: photos live on the room, so this page shows what is already uploaded --}}
            <x-card title="Galeri foto room" subtitle="Foto dikelola per room agar bisa dibedakan antar unit." :padding="false">
                <x-slot:actions>
                    <x-app-button href="{{ route('admin.rooms.create') }}" variant="ghost" size="sm">
                        <x-icon name="plus" class="size-4" />
                        Room baru
                    </x-app-button>
                </x-slot:actions>

                <div class="p-5">
                    @if ($rooms->isEmpty())
                        <x-empty-state
                            icon="image"
                            title="Belum ada room di kategori ini"
                            description="Tambahkan room terlebih dahulu, lalu unggah fotonya dari halaman edit room."
                        >
                            <x-slot:action>
                                <x-app-button href="{{ route('admin.rooms.create') }}" size="sm">Tambah room</x-app-button>
                            </x-slot:action>
                        </x-empty-state>
                    @else
                        <ul class="grid gap-3 sm:grid-cols-2">
                            @foreach ($rooms as $room)
                                @php $cover = $room->photos->firstWhere('is_cover', true) ?? $room->photos->first(); @endphp
                                <li class="overflow-hidden rounded-md border border-border-subtle">
                                    <div class="relative aspect-[16/10] bg-surface-sunken">
                                        @if ($cover)
                                            <img src="{{ $cover->relativeUrl() }}" alt="Foto {{ $room->name }}" loading="lazy" class="size-full object-cover">
                                        @else
                                            <div class="grid size-full place-items-center text-center">
                                                <div>
                                                    <x-icon name="image" class="mx-auto size-5 text-text-tertiary" />
                                                    <p class="mt-1 text-xs text-text-muted">Belum ada foto</p>
                                                </div>
                                            </div>
                                        @endif
                                        <x-badge variant="neutral" :dot="false" class="absolute right-2 top-2 bg-surface/95">{{ $room->photos->count() }} foto</x-badge>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 border-t border-border-subtle px-3 py-2.5">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-text-primary">{{ $room->name }}</p>
                                            <p class="tnum text-xs text-text-muted">Rp{{ number_format($room->price_per_hour, 0, ',', '.') }} / jam</p>
                                        </div>
                                        <x-app-button href="{{ route('admin.rooms.edit', $room) }}#room-media" variant="secondary" size="sm">
                                            <x-icon name="image" class="size-4" />
                                            Kelola foto
                                        </x-app-button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </x-card>
        </div>

        <div class="space-y-5">
            <x-card title="Fasilitas ({{ $facilities->count() }})" :padding="false">
                <x-slot:actions>
                    <x-app-button href="{{ route('admin.room-facilities.index', $roomCategory) }}" variant="ghost" size="sm">Kelola</x-app-button>
                </x-slot:actions>

                @if ($facilities->isEmpty())
                    <div class="p-5">
                        <x-empty-state icon="package" title="Belum ada fasilitas" description="Fasilitas membantu pelanggan memilih room." />
                    </div>
                @else
                    <ul class="divide-y divide-border-subtle">
                        @foreach ($facilities as $facility)
                            <li class="flex items-start gap-3 px-5 py-3">
                                <span class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-md bg-surface-sunken text-text-secondary">
                                    <x-icon name="package" class="size-3.5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-text-primary">{{ $facility->name }}</p>
                                    @if ($facility->description)
                                        <p class="truncate text-xs text-text-muted">{{ $facility->description }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1">
                                    <x-app-button href="{{ route('admin.room-facilities.edit', [$roomCategory, $facility]) }}" variant="ghost" size="sm" aria-label="Edit {{ $facility->name }}">
                                        <x-icon name="pencil" class="size-3.5" />
                                    </x-app-button>
                                    <form method="post" action="{{ route('admin.room-facilities.destroy', [$roomCategory, $facility]) }}" onsubmit="return confirm('Hapus fasilitas {{ $facility->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded p-1.5 text-text-muted transition-colors hover:bg-error-light hover:text-error" aria-label="Hapus {{ $facility->name }}">
                                            <x-icon name="trash" class="size-3.5" />
                                        </button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card title="Status kategori">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-text-secondary">Tampil di aplikasi</p>
                    <x-badge :variant="$roomCategory->is_active ? 'success' : 'neutral'">{{ $roomCategory->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                </div>
                <div class="mt-3 flex items-center justify-between gap-3">
                    <p class="text-sm text-text-secondary">Jumlah room</p>
                    <p class="tnum text-sm font-medium">{{ $rooms->count() }}</p>
                </div>
                <p class="mt-4 text-xs text-text-muted">
                    Mengubah foto atau spesifikasi di sini akan terlihat di aplikasi pada halaman detail room.
                </p>
            </x-card>
        </div>
    </div>
@endsection
