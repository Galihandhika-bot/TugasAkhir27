@extends('layouts.admin')
@section('title', 'Pengguna — '.$user->name)
@section('breadcrumb_eyebrow', 'Pengaturan · Pengguna')

@section('content')
    @php
        $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?';
        $tone = fn (?string $status) => match ($status) {
            'paid', 'completed', 'confirmed', 'active' => 'success',
            'pending' => 'warning',
            'cancelled', 'failed' => 'danger',
            default => 'neutral',
        };
    @endphp

    <x-page-header
        :title="$user->name"
        :subtitle="$user->email"
        :breadcrumb="['Pengguna' => route('admin.users.index'), $user->name => null]"
        :back="route('admin.users.index')"
    >
        <x-slot:actions>
            <x-badge :variant="$user->role === 'admin' ? 'brand' : 'neutral'">{{ $user->role === 'admin' ? 'Admin' : 'Pelanggan' }}</x-badge>
            <x-badge :variant="$user->status === 'active' ? 'success' : 'danger'">{{ $user->status === 'active' ? 'Aktif' : 'Nonaktif' }}</x-badge>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
        <div class="space-y-5">
            <x-card title="Profil">
                <div class="flex items-center gap-3">
                    <span class="grid size-11 place-items-center rounded-full bg-primary text-sm font-semibold text-primary-foreground">{{ $initials }}</span>
                    <div class="min-w-0">
                        <p class="truncate font-medium text-text-primary">{{ $user->name }}</p>
                        <p class="truncate text-xs text-text-muted">{{ $user->email }}</p>
                    </div>
                </div>

                <dl class="mt-5 space-y-2.5 border-t border-border-subtle pt-4 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-text-muted">Terdaftar</dt>
                        <dd class="tnum text-text-primary">{{ $user->created_at?->format('d M Y, H:i') ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-text-muted">Total booking</dt>
                        <dd class="tnum text-text-primary">{{ $user->bookings_count }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-text-muted">Login Google</dt>
                        <dd class="text-text-primary">{{ $user->google_id ? 'Terhubung' : 'Tidak' }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>

        <x-card title="Riwayat booking" subtitle="10 booking terakhir" :padding="false">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-left text-sm">
                    <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                        <tr>
                            <th class="px-5 py-2.5 font-medium">Kode</th>
                            <th class="px-3 py-2.5 font-medium">Ruangan</th>
                            <th class="px-3 py-2.5 font-medium">Jadwal</th>
                            <th class="px-3 py-2.5 text-right font-medium">Total</th>
                            <th class="px-5 py-2.5 text-right font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        @forelse ($user->bookings as $booking)
                            <tr class="transition-colors duration-150 hover:bg-surface-sunken/60">
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.bookings.show', $booking) }}" class="font-medium text-text-primary hover:text-secondary hover:underline">{{ $booking->booking_code }}</a>
                                </td>
                                <td class="px-3 py-3 text-text-secondary">{{ $booking->room?->name ?? '—' }}</td>
                                <td class="tnum whitespace-nowrap px-3 py-3 text-text-secondary">
                                    {{ $booking->booking_date?->format('d M Y') ?? '—' }}
                                    <span class="text-text-tertiary">·</span>
                                    {{ substr((string) $booking->start_time, 0, 5) }}
                                </td>
                                <td class="tnum whitespace-nowrap px-3 py-3 text-right text-text-secondary">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right">
                                    <x-badge :variant="$tone($booking->status)">{{ ucfirst($booking->status) }}</x-badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10">
                                    <x-empty-state icon="calendar-check" title="Belum ada booking" description="Pengguna ini belum pernah melakukan booking." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
