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
                                @php
                                    // Baris super admin: peran apa pun yang dipilih berpotensi
                                    // menurunkan akses, jadi field verifikasi langsung tampil.
                                    $needsReauth = $user->role === 'super_admin';
                                @endphp
                                <form id="staff-{{ $user->id }}" method="post" action="{{ route('admin.staff.update', $user) }}"
                                      class="space-y-2" data-staff-form data-current-role="{{ $user->role }}">
                                    @csrf
                                    @method('PATCH')

                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label for="staff-role-{{ $user->id }}" class="field-label">Peran</label>
                                            <select id="staff-role-{{ $user->id }}" name="role" data-staff-role @disabled($isSelf)
                                                    class="w-full rounded-md border border-border-strong bg-surface px-2.5 py-1.5 text-sm disabled:cursor-not-allowed disabled:bg-surface-sunken disabled:text-text-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                                                <option value="admin" @selected($user->role === 'admin')>Admin cabang</option>
                                                <option value="super_admin" @selected($user->role === 'super_admin')>Super admin</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="staff-branch-{{ $user->id }}" class="field-label">Cabang</label>
                                            <select id="staff-branch-{{ $user->id }}" name="branch_id" @disabled($isSelf)
                                                    class="w-full rounded-md border border-border-strong bg-surface px-2.5 py-1.5 text-sm disabled:cursor-not-allowed disabled:bg-surface-sunken disabled:text-text-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                                                <option value="">— Tanpa cabang —</option>
                                                @foreach ($branches as $branch)
                                                    <option value="{{ $branch->id }}" @selected($user->branch_id === $branch->id)>{{ $branch->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    {{-- Naik/turun peran super admin = login ulang: server menolak
                                         perubahan itu tanpa kata sandi + kode 2FA admin ini.
                                         Field disembunyikan selama peran tidak berubah. --}}
                                    <div class="grid grid-cols-2 gap-2 {{ $needsReauth ? '' : 'hidden' }}" data-staff-reauth>
                                        <div>
                                            <label for="staff-password-{{ $user->id }}" class="field-label">Kata sandi Anda</label>
                                            <input id="staff-password-{{ $user->id }}" type="password" name="password"
                                                   autocomplete="current-password"
                                                   class="w-full rounded-md border border-border-strong bg-surface px-2.5 py-1.5 text-sm placeholder:text-text-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                                        </div>
                                        <div>
                                            <label for="staff-code-{{ $user->id }}" class="field-label">Kode 2FA Anda</label>
                                            <input id="staff-code-{{ $user->id }}" type="text" name="code" inputmode="numeric"
                                                   autocomplete="one-time-code" maxlength="32" placeholder="123456"
                                                   class="w-full rounded-md border border-border-strong bg-surface px-2.5 py-1.5 text-sm tracking-widest placeholder:tracking-normal placeholder:text-text-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                                        </div>
                                    </div>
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
                                        <x-badge variant="info">Terpasang</x-badge>
                                        @if (auth()->user()?->isSuperAdmin() && ! $isSelf)
                                            <form method="post" action="{{ route('admin.staff.reset-two-factor', $user) }}"
                                                  onsubmit="return confirm('Reset 2FA {{ $user->email }}? Akun wajib memindai QR Google Authenticator baru saat login berikutnya.')">
                                                @csrf
                                                <x-app-button type="submit" size="sm" variant="secondary">Reset 2FA</x-app-button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <x-badge variant="warning">Belum</x-badge>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                @if ($isSelf)
                                    <span class="text-xs text-text-muted" title="Akun yang sedang dipakai tidak bisa mengubah perannya sendiri">Akun Anda</span>
                                @else
                                    <x-app-button type="submit" form="staff-{{ $user->id }}" size="sm">
                                        <x-icon name="save" class="size-3.5" />
                                        Simpan
                                    </x-app-button>
                                @endif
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

@push('scripts')
    <script>
        // Field verifikasi hanya perlu diisi bila perubahan menyentuh super admin:
        // naik ke super admin, atau menurunkan super admin yang ada.
        document.querySelectorAll('[data-staff-form]').forEach((form) => {
            const role = form.querySelector('[data-staff-role]');
            const box = form.querySelector('[data-staff-reauth]');
            if (!role || !box) return;

            const current = form.dataset.currentRole;
            const sync = () => {
                const next = role.value;
                const touches = next !== current && (next === 'super_admin' || current === 'super_admin');
                box.classList.toggle('hidden', !touches);
                box.querySelectorAll('input').forEach((input) => { input.disabled = !touches; });
            };

            role.addEventListener('change', sync);
            sync();
        });
    </script>
@endpush
