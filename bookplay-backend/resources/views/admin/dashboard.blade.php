@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<div class="mb-6">
    <p class="text-sm text-text-muted">Overview of your PlayBook operation</p>
    <h2 class="text-2xl font-bold sm:text-3xl">Dashboard</h2>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm transition-shadow duration-200 hover:shadow-md">
        <p class="text-sm text-text-muted">Total users</p>
        <p class="mt-2 text-2xl font-bold">{{ number_format($usersCount) }}</p>
        <p class="mt-1 text-xs text-text-muted">Registered accounts</p>
    </div>
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm transition-shadow duration-200 hover:shadow-md">
        <p class="text-sm text-text-muted">Total rooms</p>
        <p class="mt-2 text-2xl font-bold">{{ number_format($roomsCount) }}</p>
        <p class="mt-1 text-xs text-text-muted">Configured rooms</p>
    </div>
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm transition-shadow duration-200 hover:shadow-md">
        <p class="text-sm text-text-muted">Active rooms</p>
        <p class="mt-2 text-2xl font-bold">{{ number_format($activeRoomsCount) }}</p>
        <p class="mt-1 text-xs text-text-muted">Available and open</p>
    </div>
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm transition-shadow duration-200 hover:shadow-md">
        <p class="text-sm text-text-muted">Today bookings</p>
        <p class="mt-2 text-2xl font-bold">{{ number_format($todayBookings) }}</p>
        <p class="mt-1 text-xs text-text-muted">Bookings for today</p>
    </div>
</div>

<div class="mt-4 grid gap-4 sm:grid-cols-3">
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm transition-shadow duration-200 hover:shadow-md">
        <p class="text-sm text-text-muted">Pending bookings</p>
        <p class="mt-2 text-2xl font-bold">{{ number_format($pendingBookings) }}</p>
        <p class="mt-1 text-xs text-text-muted">Awaiting confirmation</p>
    </div>
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm transition-shadow duration-200 hover:shadow-md">
        <p class="text-sm text-text-muted">Completed bookings</p>
        <p class="mt-2 text-2xl font-bold">{{ number_format($completedBookings) }}</p>
        <p class="mt-1 text-xs text-text-muted">Finished sessions</p>
    </div>
    <div class="rounded-xl border border-border bg-surface p-5 shadow-sm transition-shadow duration-200 hover:shadow-md">
        <p class="text-sm text-text-muted">Paid revenue</p>
        <p class="mt-2 text-2xl font-bold">Rp{{ number_format($totalPayments, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-text-muted">Settled payments</p>
    </div>
</div>

<div class="mt-8 grid gap-6 xl:grid-cols-3">
    <section class="rounded-xl border border-border bg-surface p-5 shadow-sm xl:col-span-2">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-semibold">Latest bookings</h3>
            <x-app-button href="{{ route('admin.bookings.index') }}" variant="secondary" size="sm">
                View all
                <x-icon name="chevron-right" class="size-4" />
            </x-app-button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="text-xs uppercase text-text-muted">
                    <tr>
                        <th class="p-3">Code</th>
                        <th class="p-3">User</th>
                        <th class="p-3">Room</th>
                        <th class="p-3">Date</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Payment</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($latestBookings as $booking)
                        <tr class="border-t border-border transition-colors hover:bg-surface-variant">
                            <td class="p-3 font-medium">{{ $booking->booking_code }}</td>
                            <td class="p-3">{{ $booking->user?->email ?? '-' }}</td>
                            <td class="p-3">{{ $booking->room?->name ?? '-' }}</td>
                            <td class="p-3">{{ $booking->booking_date?->format('Y-m-d') }}</td>
                            <td class="p-3">{{ $booking->status }}</td>
                            <td class="p-3">{{ $booking->transaction?->payment_status ?? 'pending' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-3 text-center text-text-muted">No bookings yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $latestBookings->links() }}</div>
    </section>

    <section class="rounded-xl border border-border bg-surface p-5 shadow-sm">
        <h3 class="mb-4 text-lg font-semibold">Room status</h3>

        <div class="mb-4 grid grid-cols-2 gap-2">
            @forelse ($roomStatusCounts as $label => $total)
                <div class="rounded-lg bg-surface-variant p-3">
                    <p class="text-xs uppercase text-text-muted">{{ $label }}</p>
                    <p class="text-xl font-bold">{{ number_format($total) }}</p>
                </div>
            @empty
                <p class="col-span-2 text-sm text-text-muted">No rooms configured.</p>
            @endforelse
        </div>

        <div class="space-y-3">
            @forelse ($rooms as $room)
                <div class="flex items-center justify-between border-b border-border pb-3 last:border-0">
                    <div>
                        <p class="font-medium">{{ $room->name }}</p>
                        <p class="text-xs text-text-muted">{{ $room->type }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $room->is_closed || $room->status !== 'Available' ? 'bg-error/10 text-error' : 'bg-success/10 text-success' }}">
                        {{ $room->is_closed ? 'Closed' : $room->status }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-text-muted">No rooms configured.</p>
            @endforelse
        </div>
    </section>
</div>

<script>
    if (window.BookPlayEcho) {
        window.BookPlayEcho.private('channel.admin.bookings')
            .listen('.booking.created', () => {
                window.location.reload();
            })
            .listen('.booking.updated', () => {
                window.location.reload();
            });
        window.BookPlayEcho.private('channel.admin.transactions')
            .listen('.transaction.updated', () => {
                window.location.reload();
            });
    }
</script>
@endsection