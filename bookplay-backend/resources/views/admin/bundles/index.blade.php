@extends('layouts.admin')
@section('title', 'Bundling')
@section('breadcrumb_eyebrow', 'Katalog · Bundling')

@section('content')
    <x-page-header
        title="Bundling"
        subtitle="Paket yang menggabungkan sewa room dengan item F&B."
        :breadcrumb="['Katalog' => null, 'Bundling' => null]"
    >
        <x-slot:actions>
            <x-app-button href="{{ route('admin.bundles.create') }}">
                <x-icon name="plus" class="size-4" />
                Tambah bundling
            </x-app-button>
        </x-slot:actions>
    </x-page-header>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[800px] text-left text-sm">
                <thead class="bg-surface-sunken text-[11px] uppercase tracking-wide text-text-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Paket</th>
                        <th class="px-3 py-2.5 font-medium">Tipe room</th>
                        <th class="px-3 py-2.5 font-medium">Durasi</th>
                        <th class="px-3 py-2.5 text-right font-medium">Harga paket</th>
                        <th class="px-3 py-2.5 font-medium">Status</th>
                        <th class="px-5 py-2.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($bundles as $bundle)
                        <tr class="transition-colors duration-150 hover:bg-surface-sunken/60">
                            <td class="px-5 py-3">
                                <p class="font-medium text-text-primary">{{ $bundle->name }}</p>
                                @if ($bundle->fnbItems->isNotEmpty())
                                    <p class="mt-0.5 truncate text-xs text-text-muted">
                                        {{ $bundle->fnbItems->pluck('item_name')->take(3)->implode(' · ') }}@if ($bundle->fnbItems->count() > 3) +{{ $bundle->fnbItems->count() - 3 }} lainnya @endif
                                    </p>
                                @else
                                    <p class="mt-0.5 text-xs text-text-muted">Tanpa item F&B</p>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-text-secondary">{{ $bundle->category?->name ?? $bundle->room_type }}</td>
                            <td class="tnum px-3 py-3 text-text-secondary">{{ $bundle->duration_hours }} jam</td>
                            <td class="tnum whitespace-nowrap px-3 py-3 text-right font-medium">Rp{{ number_format($bundle->price, 0, ',', '.') }}</td>
                            <td class="px-3 py-3">
                                <x-badge :variant="$bundle->is_active ? 'success' : 'neutral'">{{ $bundle->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <x-app-button href="{{ route('admin.bundles.edit', $bundle) }}" variant="ghost" size="sm">
                                        <x-icon name="pencil" class="size-4" />
                                        Edit
                                    </x-app-button>
                                    <form method="post" action="{{ route('admin.bundles.destroy', $bundle) }}" onsubmit="return confirm('Hapus bundling {{ $bundle->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded p-1.5 text-text-muted transition-colors hover:bg-error-light hover:text-error" aria-label="Hapus {{ $bundle->name }}">
                                            <x-icon name="trash" class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10">
                                <x-empty-state icon="package" title="Belum ada bundling" description="Paket bundling membantu pelanggan memesan room dan F&B sekaligus dengan harga lebih hemat.">
                                    <x-slot:action>
                                        <x-app-button href="{{ route('admin.bundles.create') }}" size="sm">Tambah bundling</x-app-button>
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($bundles->hasPages())
            <div class="border-t border-border-subtle px-5 py-3">{{ $bundles->links() }}</div>
        @endif
    </x-card>
@endsection
