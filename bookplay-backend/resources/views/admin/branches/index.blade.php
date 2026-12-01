@extends('layouts.admin')
@section('title', 'Cabang')
@section('breadcrumb_eyebrow', 'Cabang · Daftar')

@section('content')
    <x-page-header
        title="Cabang"
        subtitle="Dua cabang aktif: Gedangan dan Sedati. Data room, F&B, jadwal, dan laporan dipisah per cabang."
        :breadcrumb="['Cabang' => null]"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.branches.create') }}">
                <x-icon name="plus" class="size-4" />
                Tambah cabang
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Cabang</th>
                        <th class="px-3 py-2.5 font-medium">Kode</th>
                        <th class="px-3 py-2.5 font-medium">Kota</th>
                        <th class="px-3 py-2.5 text-right font-medium">Ruangan</th>
                        <th class="px-3 py-2.5 text-right font-medium">Booking</th>
                        <th class="px-3 py-2.5 text-right font-medium">Staf</th>
                        <th class="px-3 py-2.5 font-medium">Status</th>
                        <th class="px-5 py-2.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($branches as $branch)
                        <tr class="align-middle hover:bg-surface-sunken/40">
                            <td class="px-5 py-3">
                                <p class="font-medium text-text-primary">{{ $branch->name }}</p>
                                <p class="mt-0.5 text-xs text-text-muted">
                                    {{ $branch->address ?: 'Alamat belum diisi' }}
                                </p>
                                <p class="mt-0.5 text-xs {{ $branch->email ? 'text-text-secondary' : 'text-text-muted' }}">
                                    {{ $branch->email ?: 'Email notifikasi belum diisi' }}
                                </p>
                            </td>
                            <td class="px-3 py-3">
                                <span class="font-mono text-xs text-text-secondary">{{ $branch->code }}</span>
                            </td>
                            <td class="px-3 py-3 text-text-secondary">{{ $branch->city ?: '—' }}</td>
                            <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $branch->rooms_count }}</td>
                            <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $branch->bookings_count }}</td>
                            <td class="tnum px-3 py-3 text-right text-text-secondary">{{ $branch->staff_count }}</td>
                            <td class="px-3 py-3">
                                <x-badge :variant="$branch->is_active ? 'success' : 'neutral'">
                                    {{ $branch->statusLabel() }}
                                </x-badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if ($branch->email)
                                        <form method="post" action="{{ route('admin.branches.test-email', $branch) }}">
                                            @csrf
                                            <x-app-button type="submit" variant="ghost" size="sm"
                                                          title="Kirim email tes ke {{ $branch->email }}">
                                                <x-icon name="check" class="size-3.5" />
                                                Tes email
                                            </x-app-button>
                                        </form>
                                    @endif
                                    <x-app-button href="{{ route('admin.branches.edit', $branch) }}" variant="ghost" size="sm">
                                        <x-icon name="pencil" class="size-3.5" />
                                        Ubah
                                    </x-app-button>
                                    <form method="post" action="{{ route('admin.branches.destroy', $branch) }}"
                                          onsubmit="return confirm('{{ $branch->is_active ? 'Nonaktifkan' : 'Hapus' }} cabang {{ $branch->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-app-button type="submit" variant="ghost" size="sm">
                                            <x-icon name="trash" class="size-3.5" />
                                            {{ $branch->is_active ? 'Nonaktifkan' : 'Hapus' }}
                                        </x-app-button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10">
                                <x-empty-state
                                    title="Belum ada cabang"
                                    description="Tambahkan cabang pertama untuk mulai menerima booking."
                                >
                                    <x-slot:action>
                                        <x-app-button href="{{ route('admin.branches.create') }}">Tambah cabang</x-app-button>
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
@endsection
