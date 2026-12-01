@extends('layouts.admin')
@section('title', 'Room')
@section('breadcrumb_eyebrow', 'Katalog · Room')

@section('content')
    <x-page-header
        title="Room"
        subtitle="Kelola unit ruangan, harga per jam, ketersediaan, dan foto. Status Tersedia tampil di aplikasi; Perbaikan dan Tidak tersedia disembunyikan dari pencarian."
        :breadcrumb="['Katalog' => null, 'Room' => null]"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.room-categories.index') }}" variant="secondary" size="sm">
                <x-icon name="layers" class="size-4" />
                Kategori
            </x-app-button>
            <x-app-button href="{{ route('admin.rooms.create') }}">
                <x-icon name="plus" class="size-4" />
                Tambah room
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <form method="get" class="mb-4 flex flex-wrap items-end gap-2">
        <div class="min-w-[220px] flex-1">
            <label for="filter-search" class="mb-1.5 block text-xs font-medium text-text-secondary">Cari room</label>
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-text-tertiary" />
                <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Nama atau tipe room"
                       class="w-full rounded-md border border-border-strong bg-surface py-2 pl-9 pr-3 text-sm placeholder:text-text-tertiary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
            </div>
        </div>

        <div class="w-40">
            <label for="filter-status" class="mb-1.5 block text-xs font-medium text-text-secondary">Status</label>
            <select id="filter-status" name="status"
                    class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                <option value="">Semua status</option>
                @foreach (['Available' => 'Tersedia', 'Maintenance' => 'Perbaikan', 'Unavailable' => 'Tidak tersedia'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <x-app-button type="submit" variant="secondary" size="md">
            <x-icon name="filter" class="size-4" />
            Terapkan
        </x-app-button>

        @if (request()->hasAny(['search', 'status']))
            <x-app-button href="{{ route('admin.rooms.index') }}" variant="ghost" size="md">Reset</x-app-button>
        @endif
    </form>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Ruangan</th>
                        <th class="px-3 py-2.5 font-medium">Kategori</th>
                        <th class="px-3 py-2.5 text-right font-medium">Harga / jam</th>
                        <th class="px-3 py-2.5 text-right font-medium">Unit</th>
                        <th class="px-3 py-2.5 font-medium">Status</th>
                        <th class="px-3 py-2.5 text-right font-medium">Booking</th>
                        <th class="px-5 py-2.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($rooms as $room)
                        @php $cover = $room->photos->firstWhere('is_cover', true) ?? $room->photos->first(); @endphp
                        <tr class="transition-colors duration-150 hover:bg-surface-sunken/60">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="relative size-12 shrink-0 overflow-hidden rounded-md border border-border-subtle bg-surface-sunken">
                                        @if ($cover)
                                            <img src="{{ $cover->relativeUrl() }}" alt="" loading="lazy" class="size-full object-cover">
                                        @else
                                            <span class="grid size-full place-items-center text-text-tertiary">
                                                <x-icon name="image" class="size-4" />
                                            </span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.rooms.edit', $room) }}" class="block truncate font-medium text-text-primary hover:text-secondary hover:underline">{{ $room->name }}</a>
                                        <p class="mt-0.5 text-xs text-text-muted">
                                            @if ($room->photos->isEmpty())
                                                Belum ada foto
                                            @else
                                                {{ $room->photos->count() }} foto
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-text-secondary">{{ $room->category?->name ?? $room->type }}</td>
                            <td class="tnum whitespace-nowrap px-3 py-3 text-right font-medium">Rp{{ number_format($room->price_per_hour, 0, ',', '.') }}</td>
                            <td class="tnum px-3 py-3 text-right {{ $room->quantity > 0 ? 'text-text-secondary' : 'text-error' }}">{{ $room->quantity }}</td>
                            <td class="px-3 py-3">
                                @if ($room->is_closed)
                                    <x-badge variant="danger">Ditutup</x-badge>
                                @elseif ($room->status === 'Available')
                                    <x-badge variant="success">Tersedia</x-badge>
                                @elseif ($room->status === 'Maintenance')
                                    <x-badge variant="warning">Perbaikan</x-badge>
                                @else
                                    <x-badge variant="neutral">{{ $room->status }}</x-badge>
                                @endif
                            </td>
                            <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $room->bookings_count }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <x-app-button href="{{ route('admin.rooms.edit', $room) }}" variant="ghost" size="sm">
                                        <x-icon name="pencil" class="size-4" />
                                        Edit
                                    </x-app-button>
                                    <form method="post" action="{{ route('admin.rooms.destroy', $room) }}" onsubmit="return confirm('Hapus room {{ $room->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded p-1.5 text-text-muted transition-colors hover:bg-error-light hover:text-error" aria-label="Hapus {{ $room->name }}">
                                            <x-icon name="trash" class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10">
                                <x-empty-state
                                    icon="monitor"
                                    title="{{ request()->hasAny(['search', 'status']) ? 'Tidak ada room yang cocok' : 'Belum ada room' }}"
                                    description="{{ request()->hasAny(['search', 'status']) ? 'Coba ubah kata kunci atau hapus filter status.' : 'Tambahkan room pertama agar pelanggan bisa mulai booking.' }}"
                                >
                                    <x-slot:action>
                                        @if (request()->hasAny(['search', 'status']))
                                            <x-app-button href="{{ route('admin.rooms.index') }}" variant="secondary" size="sm">Reset filter</x-app-button>
                                        @else
                                            <x-app-button href="{{ route('admin.rooms.create') }}" size="sm">Tambah room</x-app-button>
                                        @endif
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($rooms->hasPages())
            <div class="border-t border-border-subtle px-5 py-3">{{ $rooms->links() }}</div>
        @endif
    </x-card>
@endsection
