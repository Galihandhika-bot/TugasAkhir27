@extends('layouts.admin')
@section('title', 'Booking walk-in')
@section('breadcrumb_eyebrow', 'Operasional · Booking walk-in')

@section('content')
    <x-page-header
        title="Booking walk-in"
        subtitle="Untuk pelanggan yang datang langsung ke kasir. Aturan ketersediaan sama dengan aplikasi: jam operasional, hari libur, unit room, dan stok F&B."
        :breadcrumb="['Booking' => route('admin.bookings.index'), 'Walk-in' => null]"
    >
        <x-slot:actions>
            <a href="{{ route('admin.bookings.index') }}" class="text-sm text-text-secondary underline">Kembali ke daftar booking</a>
        </x-slot:actions>
    </x-page-header>

    @if ($branchId === null)
        <x-card title="Pilih cabang dulu" class="mb-5">
            <p class="text-sm text-text-secondary">
                Booking walk-in dibuat untuk satu cabang. Pilih cabang tertentu di menu atas, lalu buka halaman ini lagi.
            </p>
        </x-card>
    @else
        <form method="post" action="{{ route('admin.bookings.walk-in.store') }}">
            @csrf

            <div class="grid gap-5 lg:grid-cols-2">
                <x-card title="Pelanggan">
                    <div class="grid gap-4">
                        <x-field name="customer_name" label="Nama pelanggan" required>
                            <input id="customer_name" name="customer_name" type="text" maxlength="60"
                                   value="{{ old('customer_name') }}"
                                   class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                        </x-field>

                        <x-field name="customer_phone" label="Telepon / WhatsApp" hint="Dicocokkan dengan pelanggan lama bila sama.">
                            <input id="customer_phone" name="customer_phone" type="text" maxlength="30"
                                   value="{{ old('customer_phone') }}"
                                   class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                        </x-field>

                        <x-field name="customer_email" label="Email" hint="Kosongkan bila tamu tidak mau dihubungi lewat email.">
                            <input id="customer_email" name="customer_email" type="email" maxlength="120"
                                   value="{{ old('customer_email') }}"
                                   class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                        </x-field>
                    </div>
                </x-card>

                <x-card title="Jadwal &amp; pembayaran">
                    <div class="grid gap-4">
                        <x-field name="room_id" label="Ruangan" required>
                            <select id="room_id" name="room_id" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->id }}" @selected((string) old('room_id') === (string) $room->id)>
                                        {{ $room->name }} · Rp{{ number_format($room->price_per_hour, 0, ',', '.') }}/jam
                                    </option>
                                @endforeach
                            </select>
                        </x-field>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-field name="booking_date" label="Tanggal" required>
                                <input id="booking_date" name="booking_date" type="date"
                                       value="{{ old('booking_date', now()->toDateString()) }}"
                                       class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                            </x-field>

                            <x-field name="start_time" label="Jam mulai" required>
                                <input id="start_time" name="start_time" type="time"
                                       value="{{ old('start_time', now()->format('H:i')) }}"
                                       class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                            </x-field>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-field name="duration_hours" label="Durasi (jam)" required>
                                <input id="duration_hours" name="duration_hours" type="number" min="1" max="12"
                                       value="{{ old('duration_hours', 1) }}"
                                       class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                            </x-field>

                            <x-field name="payment_status" label="Pembayaran" required>
                                <select id="payment_status" name="payment_status" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                                    <option value="paid" @selected(old('payment_status', 'paid') === 'paid')>Lunas di kasir</option>
                                    <option value="pending" @selected(old('payment_status') === 'pending')>Belum dibayar</option>
                                </select>
                            </x-field>
                        </div>

                        <x-field name="payment_method" label="Metode (opsional)">
                            <input id="payment_method" name="payment_method" type="text" maxlength="50"
                                   value="{{ old('payment_method', 'cash_at_counter') }}"
                                   class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                        </x-field>

                        <label class="flex items-center gap-2 text-sm text-text-secondary">
                            <input type="checkbox" name="check_in_now" value="1" @checked(old('check_in_now'))
                                   class="size-4 rounded border-border-strong text-primary focus:ring-primary/30">
                            Langsung check-in (hanya bila lunas)
                        </label>
                    </div>
                </x-card>
            </div>

            <x-card title="F&amp;B (opsional)" class="mt-5">
                @if ($fnbItems->isEmpty())
                    <p class="text-sm text-text-muted">Belum ada item F&amp;B aktif di cabang ini.</p>
                @else
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($fnbItems as $index => $item)
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm text-text-primary">{{ $item->name }}</p>
                                    <p class="tnum text-xs text-text-muted">Rp{{ number_format($item->price, 0, ',', '.') }} · stok {{ $item->quantity }}</p>
                                </div>
                                <input type="hidden" name="items[{{ $index }}][fnb_item_id]" value="{{ $item->id }}">
                                <input type="number" min="0" max="100" inputmode="numeric"
                                       name="items[{{ $index }}][quantity]"
                                       aria-label="Jumlah {{ $item->name }}"
                                       value="{{ old("items.$index.quantity", 0) }}"
                                       class="tnum w-20 rounded-md border border-border-strong bg-surface px-2 py-1.5 text-right text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <div class="mt-5">
                <x-app-button type="submit">
                    <x-icon name="plus" class="size-4" />
                    Simpan booking walk-in
                </x-app-button>
            </div>
        </form>
    @endif
@endsection
