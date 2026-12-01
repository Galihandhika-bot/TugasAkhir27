@extends('layouts.admin')
@section('title', 'Pengguna')
@section('breadcrumb_eyebrow', 'Pengaturan · Pengguna')

@section('content')
    <x-page-header
        title="Pengguna"
        subtitle="Pelanggan tampil untuk semua cabang; status Akun menentukan bisa masuk atau tidak. Peran hanya untuk akun staf."
        :breadcrumb="['Pengaturan' => null, 'Pengguna' => null]"
    />

    <form method="get" class="mb-4 flex flex-wrap items-end gap-2">
        <div class="min-w-[240px] flex-1">
            <label for="filter-search" class="mb-1.5 block text-xs font-medium text-text-secondary">Cari pengguna</label>
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-text-tertiary" />
                <input id="filter-search" name="search" value="{{ request('search') }}" placeholder="Nama atau email"
                       class="w-full rounded-md border border-border-strong bg-surface py-2 pl-9 pr-3 text-sm placeholder:text-text-tertiary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
            </div>
        </div>
        <x-app-button type="submit" variant="secondary">
            <x-icon name="search" class="size-4" />
            Cari
        </x-app-button>
        @if (request()->filled('search'))
            <x-app-button href="{{ route('admin.users.index') }}" variant="ghost">Reset</x-app-button>
        @endif
    </form>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[880px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Pengguna</th>
                        <th class="px-3 py-2.5 font-medium">Peran</th>
                        <th class="px-3 py-2.5 font-medium">Status</th>
                        <th class="px-3 py-2.5 text-right font-medium">Booking</th>
                        <th class="px-5 py-2.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($users as $user)
                        @php
                            $isSelf = $user->is(auth()->user());
                            $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?';
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-surface-sunken/60">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-surface-sunken text-xs font-semibold text-text-secondary">{{ $initials }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-text-primary">
                                            {{ $user->name }}
                                            @if ($isSelf)
                                                <span class="ml-1 rounded bg-brand-soft px-1.5 py-0.5 text-[10px] font-semibold uppercase text-secondary">Anda</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-xs text-text-muted">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3">
                                @if ($isSelf)
                                    <x-badge variant="brand">{{ $user->role === 'admin' ? 'Admin' : 'Pelanggan' }}</x-badge>
                                @else
                                    <form method="post" action="{{ route('admin.users.role', $user) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="rounded-md border border-border-strong bg-surface px-2 py-1 text-xs focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                                            @foreach (['user' => 'Pelanggan', 'admin' => 'Admin'] as $value => $label)
                                                <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="rounded p-1 text-text-muted hover:bg-surface-sunken hover:text-text-primary" aria-label="Simpan peran {{ $user->name }}">
                                            <x-icon name="save" class="size-3.5" />
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if ($isSelf)
                                    <x-badge :variant="$user->status === 'active' ? 'success' : 'neutral'">{{ $user->status === 'active' ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                @else
                                    <form method="post" action="{{ route('admin.users.status', $user) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="rounded-md border border-border-strong bg-surface px-2 py-1 text-xs focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                                            @foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif'] as $value => $label)
                                                <option value="{{ $value }}" @selected($user->status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="rounded p-1 text-text-muted hover:bg-surface-sunken hover:text-text-primary" aria-label="Simpan status {{ $user->name }}">
                                            <x-icon name="save" class="size-3.5" />
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $user->bookings_count }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <x-app-button href="{{ route('admin.users.show', $user) }}" variant="ghost" size="sm">
                                        <x-icon name="eye" class="size-4" />
                                        Detail
                                    </x-app-button>
                                    @unless ($isSelf)
                                        <form method="post" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Hapus akun {{ $user->name }}? Data booking yang sudah ada tetap tersimpan.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded p-1.5 text-text-muted transition-colors hover:bg-error-light hover:text-error" aria-label="Hapus {{ $user->name }}">
                                                <x-icon name="trash" class="size-4" />
                                            </button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10">
                                <x-empty-state icon="users" title="Tidak ada pengguna" description="Coba kata kunci lain atau kosongkan pencarian.">
                                    <x-slot:action>
                                        @if (request()->filled('search'))
                                            <x-app-button href="{{ route('admin.users.index') }}" variant="secondary" size="sm">Reset pencarian</x-app-button>
                                        @endif
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-border-subtle px-5 py-3">{{ $users->links() }}</div>
        @endif
    </x-card>
@endsection
