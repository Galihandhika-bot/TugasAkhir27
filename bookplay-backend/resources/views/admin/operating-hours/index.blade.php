@extends('layouts.admin')
@section('title', 'Jam operasional')
@section('breadcrumb_eyebrow', 'Pengaturan · Jam operasional')

@section('content')
    @php
        $dayLabels = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $todayLabel = $dayLabels[now()->dayOfWeek] ?? null;
        $configured = $hours->count();
    @endphp

    <x-page-header
        title="Jam operasional"
        subtitle="Atur jam buka dan tutup tiap hari. Booking hanya bisa dibuat di dalam jam ini. Jam tutup harus lebih besar dari jam buka (sesi lewat tengah malam dipecah per hari)."
        :breadcrumb="['Pengaturan' => null, 'Jam operasional' => null]"
    >
        <x-slot:actions>
            <x-badge :variant="$configured === 7 ? 'success' : 'warning'">{{ $configured }} / 7 hari diatur</x-badge>
        </x-slot:actions>
    </x-page-header>

    @if ($missingDays->isNotEmpty())
        <x-card title="Tambah hari" subtitle="Hari yang belum diatur akan menolak booking." class="mb-5">
            <form method="post" action="{{ route('admin.operating-hours.store') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                @csrf

                <div class="lg:col-span-3">
                    <x-field name="day_of_week" label="Hari" required>
                        <select id="day_of_week" name="day_of_week" class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                            @foreach ($missingDays as $day)
                                <option value="{{ $day }}">{{ $dayNames[$day] }}</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>

                <div class="lg:col-span-2">
                    <x-field name="open_time" label="Buka" required>
                        <input id="open_time" type="time" name="open_time" value="10:00"
                               class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    </x-field>
                </div>

                <div class="lg:col-span-2">
                    <x-field name="close_time" label="Tutup" required>
                        <input id="close_time" type="time" name="close_time" value="22:00"
                               class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    </x-field>
                </div>

                <label class="flex items-center gap-2 text-sm text-text-secondary lg:col-span-3">
                    <input type="checkbox" name="is_open" value="1" checked class="size-4 rounded border-border-strong text-primary focus:ring-primary/30">
                    Buka pada hari ini
                </label>

                <div class="lg:col-span-2 lg:text-right">
                    <x-app-button type="submit" class="w-full lg:w-auto">
                        <x-icon name="plus" class="size-4" />
                        Tambah
                    </x-app-button>
                </div>
            </form>
        </x-card>
    @endif

    <x-card :padding="false">
        <div class="divide-y divide-border-subtle">
            @forelse ($hours as $hour)
                <form method="post" action="{{ route('admin.operating-hours.update', $hour) }}" data-hours-form
                      class="grid gap-3 px-5 py-4 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="day_of_week" value="{{ $hour->day_of_week }}">

                    <div class="lg:col-span-3">
                        <p class="text-sm font-medium text-text-primary">{{ $hour->day_name }}</p>
                        <p class="mt-0.5 text-xs text-text-muted">
                            @if (! $hour->is_open)
                                Tutup sepanjang hari
                            @elseif ($hour->open_time && $hour->close_time)
                                <span class="tnum">{{ substr($hour->open_time, 0, 5) }}–{{ substr($hour->close_time, 0, 5) }}</span>
                            @else
                                Jam belum lengkap
                            @endif
                        </p>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="open-{{ $hour->day_of_week }}" class="mb-1.5 block text-xs font-medium text-text-secondary">Buka</label>
                        <input id="open-{{ $hour->day_of_week }}" type="time" name="open_time" value="{{ $hour->open_time ? substr($hour->open_time, 0, 5) : '' }}"
                               class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    </div>

                    <div class="lg:col-span-2">
                        <label for="close-{{ $hour->day_of_week }}" class="mb-1.5 block text-xs font-medium text-text-secondary">Tutup</label>
                        <input id="close-{{ $hour->day_of_week }}" type="time" name="close_time" value="{{ $hour->close_time ? substr($hour->close_time, 0, 5) : '' }}"
                               class="w-full rounded-md border border-border-strong bg-surface px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    </div>

                    <label class="flex items-center gap-2 text-sm text-text-secondary lg:col-span-3">
                        <input type="checkbox" name="is_open" value="1" @checked($hour->is_open) class="size-4 rounded border-border-strong text-primary focus:ring-primary/30">
                        Dibuka
                    </label>

                    <div class="lg:col-span-2 lg:text-right">
                        <x-app-button type="submit" size="sm" data-hours-save disabled>
                            <x-icon name="save" class="size-4" />
                            Simpan
                        </x-app-button>
                    </div>
                </form>
            @empty
                <div class="p-5">
                    <x-empty-state icon="clock" title="Belum ada jam operasional" description="Tambahkan hari pertama di atas agar pelanggan bisa melakukan booking." />
                </div>
            @endforelse
        </div>
    </x-card>

    @if ($hours->isNotEmpty())
        <x-card title="Hapus jadwal" class="mt-5">
            <p class="text-sm text-text-secondary">
                Menghapus jadwal membuat aplikasi menolak booking pada hari tersebut sampai jadwal ditambahkan kembali.
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($hours as $hour)
                    <form method="post" action="{{ route('admin.operating-hours.destroy', $hour) }}" onsubmit="return confirm('Hapus jam operasional {{ $hour->day_name }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-md border border-border-strong bg-surface px-2.5 py-1.5 text-xs font-medium text-text-secondary transition-colors hover:border-error/40 hover:bg-error-light hover:text-error">
                            <x-icon name="trash" class="size-3.5" />
                            {{ $hour->day_name }}
                        </button>
                    </form>
                @endforeach
            </div>
        </x-card>
    @endif

    <p class="mt-4 flex items-start gap-1.5 text-xs text-text-muted">
        <x-icon name="info" class="mt-0.5 size-3.5 shrink-0" />
        Jam lewat tengah malam tidak didukung dalam satu baris. Pecah jadwal menjadi dua baris pada hari yang sesuai.
    </p>

    @push('scripts')
    <script>
        document.querySelectorAll('[data-hours-form]').forEach((form) => {
            const button = form.querySelector('[data-hours-save]');
            if (!button) return;

            const snapshot = () => JSON.stringify(Array.from(new FormData(form).entries()));
            const initial = snapshot();
            const sync = () => { button.disabled = snapshot() === initial; };

            form.addEventListener('input', sync);
            form.addEventListener('change', sync);
            form.addEventListener('submit', () => { button.disabled = true; });
            sync();
        });
    </script>
    @endpush
@endsection
