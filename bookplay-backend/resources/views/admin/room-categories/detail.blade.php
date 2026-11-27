@extends('layouts.admin')
@section('title', 'Detail & Fasilitas - ' . $roomCategory->name)
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Detail dan fasilitas untuk kategori ruangan</p>
        <h2 class="text-2xl font-bold sm:text-3xl">Detail & Fasilitas <span class="text-primary font-normal">/</span> {{ $roomCategory->name }}</h2>
    </div>
    <div class="flex flex-wrap gap-2">
        <x-app-button href="{{ route('admin.room-facilities.create', $roomCategory) }}">
            <x-icon name="plus" class="size-4" />
            Tambah Fasilitas
        </x-app-button>
        <x-app-button href="{{ route('admin.room-categories.edit', $roomCategory) }}" variant="secondary">
            <x-icon name="pencil" class="size-4" />
            Edit Kategori
        </x-app-button>
        <x-app-button href="{{ route('admin.room-categories.index') }}" variant="ghost">
            <x-icon name="arrow-left" class="size-4" />
            Kembali
        </x-app-button>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="rounded-xl border border-border bg-surface p-6 shadow-sm">
            <h3 class="mb-4 text-lg font-semibold flex items-center gap-2">
                <x-icon name="info" class="size-5 text-primary" />
                Detail Ruangan
            </h3>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-text-muted">Nama Kategori</dt>
                    <dd class="font-medium">{{ $roomCategory->name }}</dd>
                </div>
                <div>
                    <dt class="text-text-muted">Harga per Jam</dt>
                    <dd class="font-medium">Rp{{ number_format($roomCategory->price_per_hour ?? 0, 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt class="text-text-muted">Ukuran TV</dt>
                    <dd class="font-medium">{{ $roomCategory->tv_size_inch ? $roomCategory->tv_size_inch . ' inch' : '-' }}</dd>
                </div>
                <div>
                    <dt class="text-text-muted">PlayStation</dt>
                    <dd class="font-medium">{{ $roomCategory->playstation_count ?? '-' }} unit</dd>
                </div>
                <div>
                    <dt class="text-text-muted">Controller</dt>
                    <dd class="font-medium">{{ $roomCategory->controller_count ?? '-' }} pcs</dd>
                </div>
                <div>
                    <dt class="text-text-muted">Tempat Duduk</dt>
                    <dd class="font-medium">{{ $roomCategory->seat_type ?? '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-text-muted">Deskripsi</dt>
                    <dd class="font-medium whitespace-pre-line">{{ $roomCategory->description ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-text-muted">Tipe Ruangan</dt>
                    <dd class="font-medium">
                        @if ($roomCategory->privacy_type === 'private')
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium bg-emerald/10 text-emerald">
                                <x-icon name="lock" class="size-3" />
                                Private Room
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium bg-slate/10 text-slate-600 dark:text-slate-400">
                                <x-icon name="users" class="size-3" />
                                Shared Area
                            </span>
                        @endif
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-text-muted">Fasilitas Tambahan</dt>
                    <dd class="font-medium whitespace-pre-line">{{ $roomCategory->additional_facilities ?? '-' }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-xl border border-border bg-surface p-6 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold flex items-center gap-2">
                    <x-icon name="list" class="size-5 text-primary" />
                    Daftar Fasilitas ({{ $facilities->count() }})
                </h3>
                <x-app-button href="{{ route('admin.room-facilities.create', $roomCategory) }}" size="sm">
                    <x-icon name="plus" class="size-4" />
                    Tambah
                </x-app-button>
            </div>
            @if ($facilities->isEmpty())
                <p class="text-center text-text-muted py-8">Belum ada fasilitas. Klik "Tambah" untuk menambah fasilitas baru.</p>
            @else
                <div class="space-y-3">
                    @foreach ($facilities as $facility)
                        <div class="flex items-center gap-4 p-4 rounded-lg border border-border bg-surface-variant/50">
                            @if ($facility->icon)
                                <i class="{{ $facility->icon }} text-2xl text-primary" aria-hidden="true"></i>
                            @else
                                <div class="w-10 h-10 rounded-lg bg-border flex items-center justify-center">
                                    <x-icon name="package" class="size-5 text-text-muted" />
                                </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="font-medium truncate">{{ $facility->name }}</p>
                                @if ($facility->description)
                                    <p class="text-sm text-text-muted truncate">{{ $facility->description }}</p>
                                @endif
                            </div>
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $facility->is_active ? 'bg-success/10 text-success' : 'bg-border-medium/10 text-text-muted' }}">
                                {{ $facility->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <div class="flex items-center gap-1">
                                <x-app-button href="{{ route('admin.room-facilities.edit', [$roomCategory, $facility]) }}" variant="ghost" size="sm">
                                    <x-icon name="pencil" class="size-4" />
                                </x-app-button>
                                <form method="post" action="{{ route('admin.room-facilities.destroy', [$roomCategory, $facility]) }}" onsubmit="return confirm('Hapus fasilitas ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <x-app-button type="submit" variant="ghost" size="sm" class="text-error hover:bg-error/10">
                                        <x-icon name="trash" class="size-4" />
                                    </x-app-button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="space-y-6">
        <div class="rounded-xl border border-border bg-surface p-6 shadow-sm">
            <h3 class="mb-4 text-lg font-semibold flex items-center gap-2">
                <x-icon name="settings" class="size-5 text-primary" />
                Quick Actions
            </h3>
            <div class="space-y-2">
                <x-app-button href="{{ route('admin.room-facilities.index', $roomCategory) }}" variant="secondary" class="w-full justify-start">
                    <x-icon name="list" class="size-4" />
                    Kelola Fasilitas (Drag & Drop Urutan)
                </x-app-button>
                <x-app-button href="{{ route('admin.rooms.create') }}" variant="secondary" class="w-full justify-start">
                    <x-icon name="plus" class="size-4" />
                    Tambah Ruangan untuk Kategori Ini
                </x-app-button>
                <x-app-button href="{{ route('admin.bundles.create') }}" variant="secondary" class="w-full justify-start">
                    <x-icon name="package" class="size-4" />
                    Tambah Bundle untuk Kategori Ini
                </x-app-button>
            </div>
        </div>

        <div class="rounded-xl border border-border bg-surface p-6 shadow-sm">
            <h3 class="mb-4 text-lg font-semibold flex items-center gap-2">
                <x-icon name="shield" class="size-5 text-primary" />
                Status Privasi
            </h3>
            <div class="space-y-3">
                @if ($roomCategory->privacy_type === 'private')
                    <div class="p-4 rounded-lg bg-emerald/5 border border-emerald/20">
                        <p class="font-medium text-emerald">Private Room</p>
                        <p class="text-sm text-text-muted mt-1">Ruangan ini bersifat privat. Hanya tamu yang booking yang bisa masuk.</p>
                    </div>
                @else
                    <div class="p-4 rounded-lg bg-slate/5 border border-slate/20">
                        <p class="font-medium text-slate-600 dark:text-slate-400">Shared Area</p>
                        <p class="text-sm text-text-muted mt-1">Ruangan ini area bersama. Bisa digunakan oleh beberapa grup secara bergantian.</p>
                    </div>
                @endif
                <x-app-button href="{{ route('admin.room-categories.edit', $roomCategory) }}" variant="secondary" size="sm" class="w-full">
                    <x-icon name="pencil" class="size-4" />
                    Ubah Tipe Ruangan
                </x-app-button>
            </div>
        </div>
    </div>
</div>
@endsection