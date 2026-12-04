@extends('layouts.admin')
@section('title', 'Staf')
@section('breadcrumb_eyebrow', 'Cabang · Staf')

@section('content')
    <x-page-header
        title="Staf"
        subtitle="Satu super admin untuk semua cabang, satu admin untuk tiap cabang."
        :breadcrumb="['Cabang' => route('admin.branches.index'), 'Staf' => null]"
    />

    <x-card class="mb-4">
        <form method="post" action="{{ route('admin.staff.store') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="min-w-[180px] flex-1">
                <label for="staff-name" class="mb-1.5 block text-xs font-medium text-text-secondary">Nama</label>
                <input id="staff-name" name="name" value="{{ old('name') }}" required
                       class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
            </div>
            <div class="min-w-[220px] flex-1">
                <label for="staff-email" class="mb-1.5 block text-xs font-medium text-text-secondary">Email</label>
                <input id="staff-email" name="email" type="email" value="{{ old('email') }}" required
                       class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
            </div>
            <div class="w-40">
                <label for="staff-role" class="mb-1.5 block text-xs font-medium text-text-secondary">Peran</label>
                <select id="staff-role" name="role"
                        class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    <option value="admin" @selected(old('role') === 'admin')>Admin cabang</option>
                    <option value="super_admin" @selected(old('role') === 'super_admin')>Super admin</option>
                </select>
            </div>
            <div class="w-48">
                <label for="staff-branch" class="mb-1.5 block text-xs font-medium text-text-secondary">Cabang</label>
                <select id="staff-branch" name="branch_id"
                        class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    <option value="">— Tanpa cabang —</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((int) old('branch_id') === $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <x-app-button type="submit">
                <x-icon name="plus" class="size-4" />
                Tambah staf
            </x-app-button>
        </form>
        <p class="mt-2 text-xs text-text-muted">
            Kata sandi sementara dibuat server dan hanya ditampilkan sekali di pesan sukses.
            Pemilik akun wajib memindai QR Google Authenticator saat login pertama.
        </p>
    </x-card>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Akun</th>
                        <th class="px-3 py-2.5 font-medium">Peran &amp; cabang</th>
                        <th class="px-3 py-2.5 font-medium">Status</th>
                        <th class="px-3 py-2.5 font-medium">2FA</th>
                        <th class="px-5 py-2.5 text-right font-medium">Simpan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($staff as $user)
                        @php $isSelf = auth()->id() === $user->id; @endphp
                        <tr class="align-middle">
                            <td class="px-5 py-3">
                                <p class="font-medium text-text-primary">{{ $user->name }}</p>
                                <p class="mt-0.5 text-xs text-text-muted">{{ $user->email }}</p>
                            </td>
                            <td class="px-3 py-3">
                                <form id="staff-{{ $user->id }}" method="post" action="{{ route('admin.staff.update', $user) }}"
                                      class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" aria-label="Peran {{ $user->name }}"
                                            class="rounded-md border border-border-strong bg-surface px-2.5 py-1.5 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                                        <option value="admin" @selected($user->role === 'admin')>Admin cabang</option>
                                        <option value="super_admin" @selected($user->role === 'super_admin')>Super admin</option>
                                    </select>
                                    <select name="branch_id" aria-label="Cabang {{ $user->name }}"
                                            class="rounded-md border border-border-strong bg-surface px-2.5 py-1.5 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                                        <option value="">— Tanpa cabang —</option>
                                        @foreach ($branches as $branch)
                                            <option value="{{ $branch->id }}" @selected($user->branch_id === $branch->id)>{{ $branch->name }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td class="px-3 py-3">
                                <x-badge :variant="$user->status === 'active' ? 'success' : 'neutral'">
                                    {{ $user->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                </x-badge>
                            </td>
                            <td class="px-3 py-3">
                                @if ($user->hasTwoFactorEnabled())
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-badge variant="success">Aktif</x-badge>
                                        @if (auth()->user()?->isSuperAdmin() && ! $isSelf)
                                            <form method="post" action="{{ route('admin.staff.reset-two-factor', $user) }}"
                                                  onsubmit="return confirm('Reset 2FA {{ $user->email }}? Akun wajib memindai QR Google Authenticator baru saat login berikutnya.')">
                                                @csrf
                                                <x-app-button type="submit" size="sm" variant="secondary">Reset</x-app-button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <x-badge variant="warning">Belum aktif</x-badge>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <x-app-button type="submit" form="staff-{{ $user->id }}" size="sm" :disabled="$isSelf">
                                    <x-icon name="save" class="size-3.5" />
                                    Simpan
                                </x-app-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10">
                                <x-empty-state
                                    title="Belum ada staf"
                                    description="Jalankan seeder akun atau tambahkan admin cabang."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <p class="mt-3 text-xs text-text-muted">
        Super admin bisa berpindah cabang lewat pemilih cabang di header. Admin cabang hanya melihat data cabangnya.
    </p>
@endsection
