@extends('layouts.admin')
@section('title', 'User details')
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Account profile and booking history</p>
        <h2 class="text-2xl font-bold sm:text-3xl">{{ $user->name }}</h2>
    </div>
    <x-app-button href="{{ route('admin.users.index') }}" variant="secondary">
        <x-icon name="chevron-right" class="size-4 rotate-180" />
        Back to users
    </x-app-button>
</div>
<div class="grid gap-6 lg:grid-cols-2">
    <section class="rounded-xl border border-border bg-surface p-6 shadow-sm">
        <h3 class="mb-4 text-lg font-semibold">Profile</h3>
        <dl class="space-y-2 text-sm">
            <div class="flex justify-between gap-4 border-b border-border pb-2"><dt class="text-text-muted">Name</dt><dd class="font-medium">{{ $user->name }}</dd></div>
            <div class="flex justify-between gap-4 border-b border-border pb-2"><dt class="text-text-muted">Email</dt><dd class="font-medium">{{ $user->email }}</dd></div>
            <div class="flex justify-between gap-4 border-b border-border pb-2"><dt class="text-text-muted">Role</dt><dd class="font-medium">{{ $user->role }}</dd></div>
            <div class="flex justify-between gap-4 border-b border-border pb-2"><dt class="text-text-muted">Status</dt><dd class="font-medium">{{ $user->status }}</dd></div>
            <div class="flex justify-between gap-4 border-b border-border pb-2"><dt class="text-text-muted">Bookings</dt><dd class="font-medium">{{ $user->bookings_count }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-text-muted">Created</dt><dd class="font-medium">{{ $user->created_at?->format('Y-m-d H:i') }}</dd></div>
        </dl>
    </section>
    <section class="rounded-xl border border-border bg-surface p-6 shadow-sm">
        <h3 class="mb-4 text-lg font-semibold">Booking history</h3>
        <div class="space-y-2">
            @forelse ($user->bookings as $booking)
                <div class="flex items-center justify-between gap-3 border-b border-border py-2 last:border-0">
                    <x-app-button href="{{ route('admin.bookings.show', $booking) }}" variant="ghost" size="sm">
                        <x-icon name="calendar-check" class="size-4" />
                        {{ $booking->booking_code }}
                    </x-app-button>
                    <span class="text-xs text-text-muted">{{ $booking->booking_date?->format('Y-m-d') }} &middot; {{ $booking->status }}</span>
                </div>
            @empty
                <p class="text-sm text-text-muted">No bookings.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection