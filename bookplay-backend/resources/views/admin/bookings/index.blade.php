@extends('layouts.admin')
@section('title', 'Bookings')
@section('content')
<div class="mb-6">
    <p class="text-sm text-text-muted">Track reservations, payments and tickets</p>
    <h2 class="text-2xl font-bold sm:text-3xl">Bookings</h2>
</div>

<div id="booking-live-notification" class="mb-4 hidden rounded-lg border border-primary/30 bg-primary/5 p-3 text-sm text-primary" role="status"></div>

<form method="get" class="mb-4 flex flex-wrap items-end gap-2 rounded-xl border border-border bg-surface p-4 shadow-sm">
    <div class="min-w-[200px] flex-1">
        <label for="filter-search" class="mb-1 block text-xs font-medium uppercase text-text-muted">Search</label>
        <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Code or email" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <div>
        <label for="filter-date" class="mb-1 block text-xs font-medium uppercase text-text-muted">Date</label>
        <input id="filter-date" type="date" name="booking_date" value="{{ request('booking_date') }}" class="rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <div>
        <label for="filter-status" class="mb-1 block text-xs font-medium uppercase text-text-muted">Status</label>
        <select id="filter-status" name="status" class="rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">All statuses</option>
            @foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="filter-payment-status" class="mb-1 block text-xs font-medium uppercase text-text-muted">Payment</label>
        <select id="filter-payment-status" name="payment_status" class="rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">All payments</option>
            @foreach (['pending', 'paid', 'failed', 'refunded'] as $status)
                <option value="{{ $status }}" @selected(request('payment_status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="filter-payment-method" class="mb-1 block text-xs font-medium uppercase text-text-muted">Method</label>
        <input id="filter-payment-method" name="payment_method" value="{{ request('payment_method') }}" placeholder="Payment method" class="rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </div>
    <x-app-button type="submit" variant="secondary">
        <x-icon name="filter" class="size-4" />
        Filter
    </x-app-button>
    @if (request()->hasAny(['search', 'booking_date', 'status', 'payment_status', 'payment_method']))
        <x-app-button href="{{ route('admin.bookings.index') }}" variant="ghost">Reset</x-app-button>
    @endif
</form>

<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
    <table class="w-full min-w-[900px] text-left text-sm">
        <thead class="bg-surface-variant text-xs uppercase text-text-muted">
            <tr>
                <th class="p-3">Code</th>
                <th class="p-3">User / email</th>
                <th class="p-3">Room</th>
                <th class="p-3">Schedule</th>
                <th class="p-3">Amount</th>
                <th class="p-3">Booking</th>
                <th class="p-3">Payment</th>
                <th class="p-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody id="bookings-table-body">
            @forelse ($bookings as $booking)
                <tr class="border-t border-border transition-colors hover:bg-surface-variant">
                    <td class="p-3 font-medium">{{ $booking->booking_code }}</td>
                    <td class="p-3">
                        {{ $booking->user?->name ?? '-' }}<br>
                        <span class="text-xs text-text-muted">{{ $booking->user?->email ?? '-' }}</span>
                    </td>
                    <td class="p-3">{{ $booking->room?->name ?? '-' }}</td>
                    <td class="p-3">
                        {{ $booking->booking_date?->format('Y-m-d') }}<br>
                        <span class="text-xs text-text-muted">{{ substr((string) $booking->start_time, 0, 5) }}-{{ substr((string) $booking->end_time, 0, 5) }} ({{ $booking->duration_hours }}h)</span>
                    </td>
                    <td class="p-3">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                    <td class="p-3">
                        <span class="rounded-full bg-surface-variant px-2.5 py-1 text-xs font-medium text-text-secondary">{{ $booking->status }}</span>
                    </td>
                    <td class="p-3">
                        {{ $booking->transaction?->payment_status ?? 'pending' }}<br>
                        <span class="text-xs text-text-muted">{{ $booking->transaction?->payment_method ?? '-' }}</span>
                    </td>
                    <td class="p-3 text-right">
                        <x-app-button href="{{ route('admin.bookings.show', $booking) }}" variant="secondary" size="sm">
                            <x-icon name="eye" class="size-4" />
                            View
                        </x-app-button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="p-3 text-center text-text-muted">No bookings match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-border p-4">{{ $bookings->links() }}</div>
</div>

<script>
function subscribeToBookingEvents() {
    if (!window.BookPlayEcho) return;

    window.BookPlayEcho.private('channel.admin.bookings')
        .listen('.booking.created', (event) => {
            const booking = event.booking;
            const notification = document.getElementById('booking-live-notification');
            notification.textContent = `Booking baru ${booking.booking_code} diterima dari ${booking.user?.email || 'customer'}.`;
            notification.classList.remove('hidden');

            const tbody = document.getElementById('bookings-table-body');
            if (!tbody || !booking) return;
            const row = document.createElement('tr');
            row.className = 'border-t border-border';
            row.innerHTML = `
                <td class="p-3 font-medium">${booking.booking_code ?? '-'}</td>
                <td class="p-3">${booking.user?.name ?? '-'}<br><span class="text-xs text-text-muted">${booking.user?.email ?? '-'}</span></td>
                <td class="p-3">${booking.room?.name ?? '-'}</td>
                <td class="p-3">${booking.booking_date ?? '-'}</td>
                <td class="p-3">${booking.total_amount ?? 0}</td>
                <td class="p-3">${booking.status ?? '-'}</td>
                <td class="p-3">${booking.transaction?.payment_status ?? 'pending'}</td>
                <td class="p-3 text-right"><a class="text-primary" href="/admin/bookings/${booking.id}">View</a></td>
            `;
            tbody.prepend(row);
        });
}

document.addEventListener('DOMContentLoaded', subscribeToBookingEvents);
</script>
@endsection