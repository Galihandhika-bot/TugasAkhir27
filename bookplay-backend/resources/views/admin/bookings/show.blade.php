@extends('layouts.admin')
@section('title', 'Booking ' . $booking->booking_code)
@section('content')
@php
    $bookingTransitions = [
        'pending' => ['pending', 'confirmed', 'cancelled'],
        'confirmed' => ['confirmed', 'completed', 'cancelled'],
        'completed' => ['completed'],
        'cancelled' => ['cancelled'],
    ];
    $paymentTransitions = [
        'pending' => ['pending', 'paid', 'failed'],
        'failed' => ['failed', 'pending', 'paid'],
        'paid' => ['paid', 'refunded'],
        'refunded' => ['refunded'],
    ];
    $currentPayment = $booking->transaction?->payment_status ?? 'pending';
@endphp

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Reservation detail</p>
        <h2 class="text-2xl font-bold sm:text-3xl">{{ $booking->booking_code }}</h2>
    </div>
    <x-app-button href="{{ route('admin.bookings.index') }}" variant="secondary">
        <x-icon name="chevron-right" class="size-4 rotate-180" />
        Back to bookings
    </x-app-button>
</div>

<div class="grid gap-6 lg:grid-cols-2">
    <section class="rounded-xl border border-border bg-surface p-6 shadow-sm">
        <h3 class="mb-4 text-lg font-semibold">Booking details</h3>
        <dl class="space-y-2 text-sm">
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">User</dt>
                <dd class="text-right font-medium">{{ $booking->user?->name ?? '-' }} ({{ $booking->user?->email ?? '-' }})</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Room</dt>
                <dd class="text-right font-medium">{{ $booking->room?->name ?? '-' }} ({{ $booking->room?->type ?? '-' }})</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Date</dt>
                <dd class="text-right font-medium">{{ $booking->booking_date?->format('Y-m-d') ?? '-' }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Time</dt>
                <dd class="text-right font-medium">{{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }} ({{ $booking->duration_hours }}h)</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Room price / hour</dt>
                <dd class="text-right font-medium">Rp{{ number_format($booking->room_price_per_hour, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Room subtotal</dt>
                <dd class="text-right font-medium">Rp{{ number_format($booking->room_price_per_hour * $booking->duration_hours, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">Bundle</dt>
                <dd class="text-right font-medium">{{ $booking->bundle?->name ?? 'None' }} (Rp{{ number_format($booking->bundle_price, 0, ',', '.') }})</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-border pb-2">
                <dt class="text-text-muted">F&B subtotal</dt>
                <dd class="text-right font-medium">Rp{{ number_format($booking->fnb_subtotal, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="font-semibold">Total</dt>
                <dd class="text-right text-lg font-bold">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-t border-border pt-2">
                <dt class="text-text-muted">Created</dt>
                <dd class="text-right">{{ $booking->created_at?->format('Y-m-d H:i') }}</dd>
            </div>
        </dl>
    </section>

    <section class="space-y-5 rounded-xl border border-border bg-surface p-6 shadow-sm">
        <h3 class="text-lg font-semibold">Status and payment</h3>

        <div class="grid gap-2 text-sm sm:grid-cols-2">
            <p>Booking: <span class="rounded-full bg-surface-variant px-2.5 py-1 text-xs font-medium text-text-secondary">{{ $booking->status }}</span></p>
            <p>Payment: <span class="rounded-full bg-surface-variant px-2.5 py-1 text-xs font-medium text-text-secondary">{{ $currentPayment }}</span></p>
            <p>Method: <span class="font-medium">{{ $booking->transaction?->payment_method ?? 'not set' }}</span></p>
            <p>Paid at: <span class="font-medium">{{ $booking->transaction?->paid_at?->format('Y-m-d H:i') ?? 'Not paid' }}</span></p>
            <p>Ticket: <span class="font-medium">{{ $booking->ticket?->status ?? 'unpaid' }}</span></p>
        </div>

        <form method="post" action="{{ route('admin.bookings.status', $booking) }}" class="space-y-2 border-t border-border pt-4">
            @csrf
            @method('PATCH')
            <label class="block text-xs font-medium uppercase text-text-muted">Booking status</label>
            <div class="flex flex-wrap items-center gap-2">
                <select name="status" class="rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    @foreach ($bookingTransitions[$booking->status] ?? [$booking->status] as $status)
                        <option value="{{ $status }}" @selected($booking->status === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
                <x-app-button type="submit">
                    <x-icon name="save" class="size-4" />
                    Update status
                </x-app-button>
            </div>
        </form>

        <form method="post" action="{{ route('admin.bookings.payment', $booking) }}" class="space-y-2 border-t border-border pt-4">
            @csrf
            @method('PATCH')
            <label class="block text-xs font-medium uppercase text-text-muted">Payment</label>
            <div class="flex flex-wrap items-center gap-2">
                <select name="payment_status" class="rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    @foreach ($paymentTransitions[$currentPayment] ?? [$currentPayment] as $status)
                        <option value="{{ $status }}" @selected($currentPayment === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
                <input name="payment_method" value="{{ $booking->transaction?->payment_method ?? 'cash_at_counter' }}" class="w-44 rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                <x-app-button type="submit" variant="success">
                    <x-icon name="save" class="size-4" />
                    Update payment
                </x-app-button>
            </div>
        </form>

        @if ($currentPayment === 'paid')
            <form method="post" action="{{ route('admin.bookings.resend-receipt', $booking) }}" class="border-t border-border pt-4">
                @csrf
                <x-app-button type="submit" variant="secondary">
                    <x-icon name="save" class="size-4" />
                    Kirim ulang invoice
                </x-app-button>
            </form>
        @endif

        @if (in_array($booking->status, ['pending', 'confirmed'], true))
            <form method="post" action="{{ route('admin.bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking?')" class="border-t border-border pt-4">
                @csrf
                <x-app-button type="submit" variant="danger">
                    <x-icon name="x" class="size-4" />
                    Cancel booking
                </x-app-button>
            </form>
        @endif
    </section>
</div>

<section class="mt-6 rounded-xl border border-border bg-surface p-6 shadow-sm">
    <h3 class="mb-3 text-lg font-semibold">F&B items</h3>
    @forelse ($booking->items as $item)
        <div class="flex justify-between border-b border-border py-2 text-sm">
            <span>{{ $item->item_name }} &times; {{ $item->quantity }} @ Rp{{ number_format($item->unit_price, 0, ',', '.') }}</span>
            <strong>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</strong>
        </div>
    @empty
        <p class="text-sm text-text-muted">No F&B items.</p>
    @endforelse
</section>
@endsection