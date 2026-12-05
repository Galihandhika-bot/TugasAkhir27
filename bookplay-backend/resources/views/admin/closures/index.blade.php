@extends('layouts.admin')
@section('title', 'Hari libur')
@section('breadcrumb_eyebrow', 'Operasional · Hari libur')

@section('content')
    <x-page-header
        title="Hari libur"
        subtitle="Tandai tanggal ketika cabang atau satu ruangan tutup. Booking pada tanggal itu ditolak otomatis, termasuk ubah jadwal."
        :breadcrumb="['Operasional' => null, 'Hari libur' => null]"
    >
        <x-slot:actions>
            <x-badge variant="info">{{ $closures->count() }} tanggal</x-badge>
        </x-slot:actions>
    </x-page-header>

    @if ($branchId === null)
        <x-card class="mb-5" title="Pilih cabang dulu">
            <p class="text-sm text-text-secondary">
                Mode “Semua cabang” tidak bisa menambah hari libur karena penutupan berlaku per cabang.
                Pilih satu cabang di menu atas.
            </p>
        </x-card>
    @else
        <x-card title="Tambah tanggal tutup" class="mb-5">
            <form method="post" action="{{ route('admin.closures.store') }}"
                  class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                @csrf

                <div class="lg:col-span-3">
                    <x-field name="date" label="Tanggal" required>
                        <input id="date" type="date" name="date" value="{{ old('date', now()->toDateString()) }}"
                               class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    </x-field>
                </div>

                <div class="lg:col-span-4">
                    <x-field name="room_id" label="Berlaku untuk" hint="Kosongkan untuk menutup seluruh cabang.">
                        <select id="room_id" name="room_id"
                                class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                            <option value="">Seluruh cabang</option>
                            @foreach ($rooms as $room)
                                <option value="{{ $room->id }}" @selected((string) old('room_id') === (string) $room->id)>{{ $room->name }}</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>

                <div class="lg:col-span-3">
                    <x-field name="reason" label="Alasan" hint="Contoh: libur Idul Fitri, perbaikan AC.">
                        <input id="reason" type="text" name="reason" maxlength="120" value="{{ old('reason') }}"
                               class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    </x-field>
                </div>

                <div class="lg:col-span-2 lg:text-right">
                    <x-app-button type="submit" class="w-full lg:w-auto">
                        <x-icon name="plus" class="size-4" />
                        Tambah
                    </x-app-button>
                </div>
            </form>
        </x-card>
    @endif

    <x-card title="Daftar tanggal tutup" :padding="false">
        @if ($closures->isEmpty())
            <div class="p-5">
                <x-empty-state icon="calendar-check" title="Belum ada tanggal tutup"
                               description="Cabang beroperasi normal setiap hari sesuai jam operasional." />
            </div>
        @else
            <ul class="divide-y divide-border-subtle">
                @foreach ($closures as $closure)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="tnum font-medium text-text-primary">{{ $closure->date?->format('d M Y') }}</p>
                            <p class="truncate text-xs text-text-muted">
                                {{ $closure->room?->name ?? 'Seluruh cabang' }}
                                @if (request()->user()->isSuperAdmin()) · {{ $closure->branch?->name }} @endif
                                @if ($closure->reason) · {{ $closure->reason }} @endif
                            </p>
                        </div>

                        <form method="post" action="{{ route('admin.closures.destroy', $closure) }}">
                            @csrf
                            @method('delete')
                            <x-app-button type="submit" variant="secondary" class="!px-3 !py-1.5">
                                <x-icon name="trash" class="size-4" />
                                Hapus
                            </x-app-button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
@endsection
