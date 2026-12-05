@extends('layouts.admin')
@section('title', 'Booking '.$booking->booking_code)
@section('breadcrumb_eyebrow', 'Operasional · Booking')

@section('content')
@php
    $bookingTransitions = [
        'pending' => ['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'cancelled' => 'Dibatalkan'],
        'confirmed' => ['confirmed' => 'Dikonfirmasi', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'],
        'completed' => ['completed' => 'Selesai'],
        'cancelled' => ['cancelled' => 'Dibatalkan'],
    ];
    $paymentTransitions = [
        'pending' => ['pending' => 'Belum dibayar', 'paid' => 'Lunas', 'failed' => 'Gagal'],
        'failed' => ['failed' => 'Gagal', 'pending' => 'Belum dibayar', 'paid' => 'Lunas'],
        'paid' => ['paid' => 'Lunas', 'refunded' => 'Dikembalikan'],
        'refunded' => ['refunded' => 'Dikembalikan'],
    ];
    $currentPayment = $booking->transaction?->payment_status ?? 'pending';
    $tone = fn (?string $status) => match ($status) {
        'confirmed', 'paid', 'completed', 'active' => 'success',
        'pending' => 'warning',
        'cancelled', 'failed', 'refunded' => 'danger',
        default => 'neutral',
    };
    $bookingLabel = $bookingTransitions[$booking->status][$booking->status] ?? $booking->status;
    $paymentLabel = $paymentTransitions[$currentPayment][$currentPayment] ?? $currentPayment;
@endphp

<x-page-header
    :title="$booking->booking_code"
    subtitle="Dibuat {{ $booking->created_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '—' }} · {{ $booking->user?->email ?? 'tanpa email' }}"
    :breadcrumb="['Booking' => route('admin.bookings.index'), $booking->booking_code => null]"
    :back="route('admin.bookings.index')"
>
    <x-slot:actions>
        <x-badge :variant="$tone($booking->status)">{{ $bookingLabel }}</x-badge>
        <x-badge :variant="$tone($currentPayment)">{{ $paymentLabel }}</x-badge>
    </x-slot:actions>
</x-page-header>

<div class="grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <div class="space-y-5">
        <x-card title="Rincian booking">
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs uppercase tracking-wide text-text-muted">Pelanggan</dt>
                    <dd class="mt-1 font-medium text-text-primary">{{ $booking->user?->name ?? '—' }}</dd>
                    <dd class="text-xs text-text-muted">{{ $booking->user?->email ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-text-muted">Cabang</dt>
                    <dd class="mt-1 font-medium text-text-primary">{{ $booking->branch?->name ?? '—' }}</dd>
                    <dd class="text-xs text-text-muted">{{ $booking->branch?->city ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-text-muted">Ruangan</dt>
                    <dd class="mt-1 font-medium text-text-primary">{{ $booking->room?->name ?? '—' }}</dd>
                    <dd class="text-xs text-text-muted">{{ $booking->room?->type ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-text-muted">Tanggal</dt>
                    <dd class="tnum mt-1 font-medium text-text-primary">{{ $booking->booking_date?->locale('id')->translatedFormat('d F Y') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-text-muted">Jam</dt>
                    <dd class="tnum mt-1 font-medium text-text-primary">
                        {{ substr((string) $booking->start_time, 0, 5) }}–{{ substr((string) $booking->end_time, 0, 5) }}
                        <span class="text-text-muted">· {{ $booking->duration_hours }} jam</span>
                    </dd>
                </div>
            </dl>

            <div class="mt-5 border-t border-border-subtle pt-4">
                <h4 class="mb-2 text-xs font-semibold uppercase tracking-wide text-text-muted">Timeline status</h4>
                <ol class="space-y-2.5">
                    @foreach ([
                        ['Booking dibuat', $booking->created_at, true],
                        ['Pembayaran ' . strtolower($paymentLabel), $booking->transaction?->paid_at, $currentPayment === 'paid'],
                        ['Check-in', $booking->ticket?->checked_in_at, (bool) $booking->ticket?->checked_in_at],
                        ['Check-out', $booking->ticket?->checked_out_at, (bool) $booking->ticket?->checked_out_at],
                    ] as [$label, $time, $done])
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full {{ $done ? 'bg-success-light text-success' : 'bg-surface-sunken text-text-tertiary' }}">
                                <x-icon :name="$done ? 'check' : 'clock'" class="size-3" />
                            </span>
                            <div class="min-w-0 text-sm">
                                <p class="{{ $done ? 'text-text-primary' : 'text-text-muted' }}">{{ $label }}</p>
                                <p class="tnum text-xs text-text-muted">{{ $time?->format('d M Y, H:i') ?? 'Belum terjadi' }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </x-card>

        <x-card title="Item F&B" :padding="false">
            @if ($booking->items->isEmpty())
                <div class="p-5">
                    <x-empty-state icon="utensils" title="Tidak ada item F&B" description="Booking ini hanya berisi sewa room." />
                </div>
            @else
                <ul class="divide-y divide-border-subtle">
                    @foreach ($booking->items as $item)
                        <li class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm">
                            <div class="min-w-0">
                                <p class="truncate text-text-primary">{{ $item->item_name }}</p>
                                <p class="tnum text-xs text-text-muted">{{ $item->quantity }} × Rp{{ number_format($item->unit_price, 0, ',', '.') }}</p>
                            </div>
                            <p class="tnum font-medium">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
        <x-card title="Ubah jadwal" subtitle="Untuk permintaan geser jam lewat telepon/CS. Durasi dan harga tidak berubah.">
            @if ($booking->ticket?->checked_in_at)
                <p class="text-sm text-text-muted">Tiket sudah check-in, jadwal tidak bisa diubah lagi.</p>
            @else
                <form method="post" action="{{ route('admin.bookings.reschedule', $booking) }}" class="grid gap-3 sm:grid-cols-3 sm:items-end">
                    @csrf

                    <x-field name="booking_date" label="Tanggal baru" required>
                        <input id="booking_date" type="date" name="booking_date"
                               value="{{ old('booking_date', $booking->booking_date?->toDateString()) }}"
                               class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    </x-field>

                    <x-field name="start_time" label="Jam mulai" required>
                        <input id="start_time" type="time" name="start_time"
                               value="{{ old('start_time', substr((string) $booking->start_time, 0, 5)) }}"
                               class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    </x-field>

                    <div class="sm:pb-0.5">
                        <x-app-button type="submit" class="w-full">
                            <x-icon name="calendar-check" class="size-4" />
                            Pindahkan jadwal
                        </x-app-button>
                    </div>
                </form>

                <p class="mt-2 text-xs text-text-muted">
                    Durasi {{ $booking->duration_hours }} jam tetap. Jadwal harus di dalam jam operasional,
                    tidak melewati tengah malam, dan unit room masih tersedia.
                </p>
            @endif
        </x-card>

        <x-card title="Ubah F&amp;B" subtitle="Isi 0 untuk menghapus item. Stok dan total menyesuaikan otomatis.">
            @if ($fnbItems->isEmpty())
                <p class="text-sm text-text-muted">Belum ada item F&amp;B aktif di cabang ini.</p>
            @else
                <form method="post" action="{{ route('admin.bookings.items', $booking) }}" class="space-y-2.5">
                    @csrf
                    @method('put')

                    @foreach ($fnbItems as $index => $item)
                        <div class="flex items-center justify-between gap-3">
                            <input type="hidden" name="items[{{ $index }}][fnb_item_id]" value="{{ $item->id }}">
                            <div class="min-w-0">
                                <p class="truncate text-sm text-text-primary">{{ $item->name }}</p>
                                <p class="tnum text-xs text-text-muted">
                                    Rp{{ number_format($item->price, 0, ',', '.') }} · stok {{ $item->quantity }}
                                    @if (! $item->is_available) · <span class="text-warning">tidak tersedia</span>@endif
                                </p>
                            </div>
                            <input type="number" min="0" max="100" inputmode="numeric"
                                   name="items[{{ $index }}][quantity]"
                                   aria-label="Jumlah {{ $item->name }}"
                                   value="{{ old("items.$index.quantity", $itemQuantities[$item->id] ?? 0) }}"
                                   class="tnum w-20 rounded-md border border-border-strong bg-surface px-2 py-1.5 text-right text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                        </div>
                    @endforeach

                    <x-app-button type="submit" class="mt-1">
                        <x-icon name="save" class="size-4" />
                        Simpan F&amp;B
                    </x-app-button>
                </form>
            @endif
        </x-card>
    </div>

    <div class="space-y-5">
        <x-card title="Rincian pembayaran">
            <dl class="space-y-2.5 text-sm">
                @foreach ([
                    ['Harga room / jam', 'Rp'.number_format($booking->room_price_per_hour, 0, ',', '.')],
                    ['Subtotal room', 'Rp'.number_format($booking->room_price_per_hour * $booking->duration_hours, 0, ',', '.')],
                    ['Bundling', ($booking->bundle?->name ?? 'Tidak ada').' · Rp'.number_format($booking->bundle_price, 0, ',', '.')],
                    ['Subtotal F&B', 'Rp'.number_format($booking->fnb_subtotal, 0, ',', '.')],
                ] as [$label, $value])
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-text-muted">{{ $label }}</dt>
                        <dd class="tnum text-right text-text-primary">{{ $value }}</dd>
                    </div>
                @endforeach

                <div class="flex items-center justify-between gap-3 border-t border-border-subtle pt-3">
                    <dt class="font-medium text-text-primary">Total</dt>
                    <dd class="tnum text-lg font-semibold text-text-primary">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</dd>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <dt class="text-text-muted">Metode</dt>
                    <dd class="text-text-primary">{{ $booking->transaction?->payment_method ?? 'Belum dipilih' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-text-muted">Dibayar pada</dt>
                    <dd class="tnum text-text-primary">{{ $booking->transaction?->paid_at?->format('d M Y, H:i') ?? '—' }}</dd>
                </div>
            </dl>
        </x-card>

        <x-card title="Ubah status">
            <form method="post" action="{{ route('admin.bookings.status', $booking) }}" class="space-y-2">
                @csrf
                @method('PATCH')
                <label for="status" class="block text-xs font-medium text-text-secondary">Status booking</label>
                <select id="status" name="status" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    @foreach ($bookingTransitions[$booking->status] ?? [$booking->status => $booking->status] as $value => $label)
                        <option value="{{ $value }}" @selected($booking->status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-app-button type="submit" class="w-full">
                    <x-icon name="save" class="size-4" />
                    Simpan status
                </x-app-button>
            </form>

            <form method="post" action="{{ route('admin.bookings.payment', $booking) }}" class="mt-4 space-y-2 border-t border-border-subtle pt-4">
                @csrf
                @method('PATCH')
                <label for="payment_status" class="block text-xs font-medium text-text-secondary">Status pembayaran</label>
                <select id="payment_status" name="payment_status" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    @foreach ($paymentTransitions[$currentPayment] ?? [$currentPayment => $currentPayment] as $value => $label)
                        <option value="{{ $value }}" @selected($currentPayment === $value)>{{ $label }}</option>
                    @endforeach
                </select>

                <label for="payment_method" class="block pt-1 text-xs font-medium text-text-secondary">Metode</label>
                <input id="payment_method" name="payment_method" value="{{ $booking->transaction?->payment_method ?? 'cash_at_counter' }}"
                       class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">

                <x-app-button type="submit" variant="secondary" class="w-full">
                    <x-icon name="save" class="size-4" />
                    Simpan pembayaran
                </x-app-button>
            </form>
        </x-card>

        <x-card title="Tindakan">
            <div class="space-y-2">
                @if ($currentPayment === 'paid')
                    <form method="post" action="{{ route('admin.bookings.resend-receipt', $booking) }}">
                        @csrf
                        <x-app-button type="submit" variant="secondary" class="w-full justify-start">
                            <x-icon name="download" class="size-4" />
                            Kirim ulang invoice
                        </x-app-button>
                    </form>
                @endif

                @if ($currentPayment !== 'paid')
                    <div class="rounded-md border border-border-subtle bg-surface-sunken/60 p-3">
                        <p class="text-xs font-medium text-text-primary">Izin scan tiket</p>
                        @if ($booking->scan_override_at === null)
                            <p class="mt-1 text-xs text-text-secondary">Booking belum dibayar, jadi tiket belum bisa dipindai. Izinkan scan hanya bila pelanggan membayar tunai di kasir.</p>
                            <form method="post" action="{{ route('admin.bookings.allow-scan', $booking) }}" class="mt-2">
                                @csrf
                                <x-app-button type="submit" variant="secondary" class="w-full justify-start">
                                    <x-icon name="qr-code" class="size-4" />
                                    Izinkan scan sebelum bayar
                                </x-app-button>
                            </form>
                        @else
                            <p class="mt-1 text-xs text-text-secondary">
                                Diizinkan {{ $booking->scan_override_at->format('d M Y H:i') }}@if ($booking->scanOverrideBy) oleh {{ $booking->scanOverrideBy->name }}@endif.
                                Pembayaran tetap belum lunas.
                            </p>
                            @if ($booking->ticket?->checked_in_at === null)
                                <form method="post" action="{{ route('admin.bookings.revoke-scan', $booking) }}" class="mt-2">
                                    @csrf
                                    <x-app-button type="submit" variant="ghost" class="w-full justify-start">
                                        <x-icon name="x" class="size-4" />
                                        Cabut izin scan
                                    </x-app-button>
                                </form>
                            @endif
                        @endif
                    </div>
                @endif

                @if ($booking->ticket)
                    <x-app-button href="{{ route('admin.tickets.show', $booking->ticket) }}" variant="secondary" class="w-full justify-start">
                        <x-icon name="ticket" class="size-4" />
                        Lihat tiket
                    </x-app-button>
                @endif

                @if (in_array($booking->status, ['pending', 'confirmed'], true))
                    <form method="post" action="{{ route('admin.bookings.cancel', $booking) }}" onsubmit="return confirm('Batalkan booking {{ $booking->booking_code }}? Tindakan ini tidak bisa dibatalkan.')">
                        @csrf
                        <x-app-button type="submit" variant="danger" class="w-full justify-start">
                            <x-icon name="x" class="size-4" />
                            Batalkan booking
                        </x-app-button>
                    </form>
                @endif
            </div>
        </x-card>
    </div>
</div>
@endsection
