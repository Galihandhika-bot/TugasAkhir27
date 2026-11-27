@extends('layouts.admin')
@section('title', 'Operating Hours')
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="text-sm text-text-muted">Weekly opening schedule used by the booking app</p>
        <h2 class="text-2xl font-bold sm:text-3xl">Operating Hours</h2>
    </div>
    <p class="text-sm text-text-muted">{{ $hours->count() }} of 7 days configured</p>
</div>

@if ($missingDays->isNotEmpty())
    <form method="post" action="{{ route('admin.operating-hours.store') }}" class="mb-5 grid gap-3 rounded-xl border border-border bg-surface p-4 shadow-sm md:grid-cols-12 md:items-end">
        @csrf
        <div class="md:col-span-3">
            <p class="mb-2 text-sm font-semibold text-text-primary">Tambah hari</p>
            <label for="new-day" class="mb-1 block text-xs font-medium uppercase text-text-muted">Day</label>
            <select id="new-day" name="day_of_week" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                @foreach ($missingDays as $day)
                    <option value="{{ $day }}">{{ $dayNames[$day] }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label for="new-open" class="mb-1 block text-xs font-medium uppercase text-text-muted">Open</label>
            <input id="new-open" type="time" name="open_time" value="10:00" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>
        <div class="md:col-span-2">
            <label for="new-close" class="mb-1 block text-xs font-medium uppercase text-text-muted">Close</label>
            <input id="new-close" type="time" name="close_time" value="22:00" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>
        <div class="md:col-span-3">
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_open" value="1" checked class="size-4 rounded border-border text-primary focus:ring-primary">
                Open on this day
            </label>
        </div>
        <div class="md:col-span-2 md:text-right">
            <x-app-button type="submit">
                <x-icon name="plus" class="size-4" />
                Add
            </x-app-button>
        </div>
        @error('day_of_week')
            <p class="text-sm text-error md:col-span-12">{{ $message }}</p>
        @enderror
        @error('open_time')
            <p class="text-sm text-error md:col-span-12">{{ $message }}</p>
        @enderror
        @error('close_time')
            <p class="text-sm text-error md:col-span-12">{{ $message }}</p>
        @enderror
    </form>
@endif

<div class="space-y-3">
    @forelse ($hours as $hour)
        <form method="post" action="{{ route('admin.operating-hours.update', $hour) }}" data-hours-form class="grid gap-3 rounded-xl border border-border bg-surface p-4 shadow-sm md:grid-cols-12 md:items-end">
            @csrf
            @method('PATCH')
            <input type="hidden" name="day_of_week" value="{{ $hour->day_of_week }}">
            <div class="md:col-span-3">
                <p class="text-xs font-medium uppercase text-text-muted">Day</p>
                <p class="font-medium">{{ $hour->day_name }}</p>
            </div>
            <div class="md:col-span-2">
                <label for="open-{{ $hour->day_of_week }}" class="mb-1 block text-xs font-medium uppercase text-text-muted">Open</label>
                <input id="open-{{ $hour->day_of_week }}" type="time" name="open_time" value="{{ $hour->open_time ? substr($hour->open_time, 0, 5) : '' }}" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </div>
            <div class="md:col-span-2">
                <label for="close-{{ $hour->day_of_week }}" class="mb-1 block text-xs font-medium uppercase text-text-muted">Close</label>
                <input id="close-{{ $hour->day_of_week }}" type="time" name="close_time" value="{{ $hour->close_time ? substr($hour->close_time, 0, 5) : '' }}" class="w-full rounded-lg border border-border p-2 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </div>
            <div class="md:col-span-2">
                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_open" value="1" @checked($hour->is_open) class="size-4 rounded border-border text-primary focus:ring-primary">
                    Buka
                </label>
            </div>
            <div class="md:col-span-3 md:flex md:items-center md:justify-end md:gap-2">
                <x-app-button type="submit" data-hours-save disabled>
                    <x-icon name="save" class="size-4" />
                    Save
                </x-app-button>
            </div>
        </form>
    @empty
        <p class="rounded-xl border border-border bg-surface p-4 text-text-muted shadow-sm">No operating hour records exist. Add the first day above.</p>
    @endforelse
</div>

@if ($hours->isNotEmpty())
    <div class="mt-5 rounded-xl border border-border bg-surface p-4 shadow-sm">
        <p class="text-sm font-semibold text-text-primary">Hapus jam operasional</p>
        <p class="mt-1 text-xs text-text-muted">Menghapus hari ini membuat aplikasi menolak booking pada hari tersebut sampai jam operasional ditambahkan kembali.</p>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach ($hours as $hour)
                <form method="post" action="{{ route('admin.operating-hours.destroy', $hour) }}" onsubmit="return confirm('Hapus jam operasional {{ $hour->day_name }}?')">
                    @csrf
                    @method('DELETE')
                    <x-app-button type="submit" variant="secondary" size="sm">
                        <x-icon name="trash" class="size-4" />
                        {{ $hour->day_name }}
                    </x-app-button>
                </form>
            @endforeach
        </div>
    </div>
@endif

<p class="mt-4 text-sm text-text-muted">Overnight hours are not supported in one record. Split the schedule into explicit records for the relevant days; booking validation does not infer a midnight crossing.</p>

<script>
    document.querySelectorAll('[data-hours-form]').forEach((form) => {
        const button = form.querySelector('[data-hours-save]');
        if (!button) return;

        const snapshot = () => JSON.stringify(Array.from(new FormData(form).entries()));
        const initial = snapshot();
        const sync = () => {
            button.disabled = snapshot() === initial;
        };

        form.addEventListener('input', sync);
        form.addEventListener('change', sync);
        form.addEventListener('submit', () => {
            button.disabled = true;
        });
        sync();
    });
</script>
@endsection