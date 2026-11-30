@props(['room'])

@php
    $photos = $room->exists ? $room->photos : collect();
    $max = (int) config('room_photos.max_per_room', 8);
    $maxMb = round((int) config('room_photos.max_kilobytes', 4096) / 1024);
@endphp

<section id="room-media" class="rounded-lg border border-border-subtle bg-surface shadow-sm">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle px-5 py-3.5">
        <div>
            <h3 class="text-sm font-semibold text-text-primary">Foto room</h3>
            <p class="mt-0.5 text-xs text-text-muted">
                Foto pertama menjadi cover dan tampil di aplikasi. Maksimal {{ $max }} foto, JPG/PNG/WEBP, {{ $maxMb }} MB per file.
            </p>
        </div>
        <x-badge variant="neutral" :dot="false">{{ $photos->count() }} / {{ $max }}</x-badge>
    </header>

    <div class="p-5">
        @if (! $room->exists)
            <label for="new-room-photos" class="flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-md border border-dashed border-border-strong bg-surface-sunken/50 px-4 py-6 text-center transition-colors duration-150 hover:border-secondary/60 hover:bg-brand-soft/40">
                <x-icon name="upload" class="size-5 text-text-tertiary" />
                <span class="text-sm font-medium text-text-primary">Tarik foto ke sini atau klik untuk memilih</span>
                <span class="text-xs text-text-muted">Foto akan tersimpan bersama room saat kamu menekan Simpan room.</span>
                <input id="new-room-photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" data-photo-input="new">
            </label>

            <div data-photo-preview="new" class="mt-3 hidden grid-cols-2 gap-2 sm:grid-cols-4"></div>

            @error('photos')
                <p class="mt-2 text-xs text-error">{{ $message }}</p>
            @enderror
            @error('photos.*')
                <p class="mt-2 text-xs text-error">{{ $message }}</p>
            @enderror

            <p data-photo-count="new" class="mt-2 text-xs text-text-muted">Belum ada file dipilih.</p>
        @else
            @if ($photos->isNotEmpty())
                <ul class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($photos as $photo)
                        <li class="group relative overflow-hidden rounded-md border border-border-subtle bg-surface-sunken">
                            <img src="{{ $photo->relativeUrl() }}" alt="{{ $photo->alt_text ?? 'Foto '.$room->name }}"
                                 loading="lazy" class="aspect-[4/3] w-full object-cover">

                            @if ($photo->is_cover)
                                <span class="absolute left-2 top-2 rounded bg-primary/90 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white">Cover</span>
                            @endif

                            {{-- Tombol foto memakai fetch, bukan <form>, agar tidak bersarang di form edit room. --}}
                            <div class="flex items-center justify-between gap-1 border-t border-border-subtle bg-surface px-1.5 py-1">
                                <div class="flex items-center gap-0.5">
                                    <button type="button" data-photo-action="move" data-url="{{ route('admin.rooms.photos.move', [$room, $photo]) }}" data-direction="up"
                                            class="rounded p-1 text-text-muted hover:bg-surface-sunken hover:text-text-primary disabled:opacity-40" aria-label="Geser foto ke kiri" @disabled($loop->first)>
                                        <x-icon name="arrow-left" class="size-3.5" />
                                    </button>
                                    <button type="button" data-photo-action="move" data-url="{{ route('admin.rooms.photos.move', [$room, $photo]) }}" data-direction="down"
                                            class="rounded p-1 text-text-muted hover:bg-surface-sunken hover:text-text-primary disabled:opacity-40" aria-label="Geser foto ke kanan" @disabled($loop->last)>
                                        <x-icon name="chevron-right" class="size-3.5" />
                                    </button>
                                </div>

                                <div class="flex items-center gap-0.5">
                                    @unless ($photo->is_cover)
                                        <button type="button" data-photo-action="cover" data-url="{{ route('admin.rooms.photos.cover', [$room, $photo]) }}"
                                                class="rounded p-1 text-text-muted hover:bg-brand-soft hover:text-secondary" aria-label="Jadikan cover">
                                            <x-icon name="star" class="size-3.5" />
                                        </button>
                                    @endunless
                                    <button type="button" data-photo-action="delete" data-url="{{ route('admin.rooms.photos.destroy', [$room, $photo]) }}"
                                            data-confirm="Hapus foto ini? Tindakan tidak bisa dibatalkan."
                                            class="rounded p-1 text-text-muted hover:bg-error-light hover:text-error" aria-label="Hapus foto">
                                        <x-icon name="trash" class="size-3.5" />
                                    </button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state icon="image" title="Belum ada foto" description="Tambahkan foto ruangan agar pelanggan tahu apa yang mereka booking." />
            @endif

            @if ($photos->count() < $max)
                <div class="mt-5" data-photo-uploader data-url="{{ route('admin.rooms.photos.store', $room) }}">
                    <label for="room-photos" class="flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-md border border-dashed border-border-strong bg-surface-sunken/50 px-4 py-6 text-center transition-colors duration-150 hover:border-secondary/60 hover:bg-brand-soft/40">
                        <x-icon name="upload" class="size-5 text-text-tertiary" />
                        <span class="text-sm font-medium text-text-primary">Tarik foto ke sini atau klik untuk memilih</span>
                        <span class="text-xs text-text-muted">Bisa pilih beberapa file sekaligus</span>
                        <input id="room-photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" data-photo-input>
                    </label>

                    <div data-photo-preview class="mt-3 hidden grid-cols-2 gap-2 sm:grid-cols-4"></div>

                    <div class="mt-3 flex items-center justify-between gap-2">
                        <p data-photo-count class="text-xs text-text-muted">Belum ada file dipilih.</p>
                        <x-app-button type="button" size="sm" data-photo-upload>
                            <x-icon name="upload" class="size-4" />
                            Unggah foto
                        </x-app-button>
                    </div>
                </div>
            @else
                <p class="mt-4 text-xs text-text-muted">Batas {{ $max }} foto tercapai. Hapus salah satu foto untuk menambah yang baru.</p>
            @endif
        @endif
    </div>
</section>

@push('scripts')
<script>
    // One small helper drives both upload surfaces: the edit form (immediate upload)
    // and the create form (files submitted together with the room).
    const playbookMax = {{ (int) config('room_photos.max_per_room', 8) }};
    const playbookCsrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function wirePhotoPicker(root, input, preview, count, zone) {
        if (!input) return;

        const render = () => {
            const files = Array.from(input.files || []).slice(0, playbookMax);

            if (preview) {
                preview.innerHTML = '';
                preview.classList.toggle('hidden', files.length === 0);
                preview.classList.toggle('grid', files.length > 0);

                files.forEach((file) => {
                    const tile = document.createElement('div');
                    tile.className = 'overflow-hidden rounded-md border border-border-subtle bg-surface';
                    const img = document.createElement('img');
                    img.className = 'aspect-[4/3] w-full object-cover';
                    img.alt = file.name;
                    img.src = URL.createObjectURL(file);
                    img.onload = () => URL.revokeObjectURL(img.src);
                    tile.appendChild(img);
                    preview.appendChild(tile);
                });
            }

            if (count) {
                count.textContent = files.length === 0
                    ? 'Belum ada file dipilih.'
                    : files.length + ' file siap diunggah' + (files.length >= playbookMax ? ' (batas maksimal).' : '.');
            }
        };

        input.addEventListener('change', render);

        if (!zone) return;

        ['dragenter', 'dragover'].forEach((event) => zone.addEventListener(event, (event) => {
            event.preventDefault();
            zone.classList.add('border-secondary', 'bg-brand-soft/60');
        }));

        ['dragleave', 'drop'].forEach((event) => zone.addEventListener(event, (event) => {
            event.preventDefault();
            zone.classList.remove('border-secondary', 'bg-brand-soft/60');
        }));

        zone.addEventListener('drop', (event) => {
            if (!event.dataTransfer?.files?.length) return;
            const transfer = new DataTransfer();
            Array.from(input.files || []).forEach((file) => transfer.items.add(file));
            Array.from(event.dataTransfer.files).forEach((file) => transfer.items.add(file));
            input.files = transfer.files;
            render();
        });
    }

    document.querySelectorAll('[data-photo-uploader]').forEach((zone) => {
        const input = zone.querySelector('[data-photo-input]');
        const button = zone.querySelector('[data-photo-upload]');

        wirePhotoPicker(
            zone,
            input,
            zone.querySelector('[data-photo-preview]'),
            zone.querySelector('[data-photo-count]'),
            zone
        );

        if (!button || !input) return;

        button.addEventListener('click', async () => {
            if (!input.files || input.files.length === 0) {
                if (window.PlayBookToast) window.PlayBookToast.show('Pilih foto terlebih dahulu.', 'warning');
                return;
            }

            const body = new FormData();
            body.append('_token', playbookCsrf);
            Array.from(input.files).slice(0, playbookMax).forEach((file) => body.append('photos[]', file));

            button.disabled = true;
            button.textContent = 'Mengunggah…';

            try {
                const response = await fetch(zone.dataset.url, {
                    method: 'POST',
                    body,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });

                if (!response.ok) throw new Error('HTTP ' + response.status);
                window.location.reload();
            } catch (error) {
                button.disabled = false;
                button.textContent = 'Unggah foto';
                if (window.PlayBookToast) {
                    window.PlayBookToast.show('Foto gagal diunggah. Coba lagi.', 'error');
                } else {
                    alert('Foto gagal diunggah. Coba lagi.');
                }
            }
        });
    });

    wirePhotoPicker(
        document,
        document.querySelector('[data-photo-input="new"]'),
        document.querySelector('[data-photo-preview="new"]'),
        document.querySelector('[data-photo-count="new"]'),
        document.querySelector('label[for="new-room-photos"]')
    );

    // Aksi foto (geser / jadikan cover / hapus) dikirim lewat fetch agar halaman
    // edit room tetap satu <form> yang valid.
    document.querySelectorAll('[data-photo-action]').forEach((button) => {
        button.addEventListener('click', async () => {
            if (button.dataset.confirm && !window.confirm(button.dataset.confirm)) return;

            const body = new URLSearchParams({ _token: playbookCsrf });
            if (button.dataset.direction) body.append('direction', button.dataset.direction);
            if (button.dataset.action === 'delete') body.append('_method', 'DELETE');

            button.disabled = true;

            try {
                const response = await fetch(button.dataset.url, {
                    method: 'POST',
                    body,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });

                if (!response.ok) throw new Error('HTTP ' + response.status);
                window.location.reload();
            } catch (error) {
                button.disabled = false;
                if (window.PlayBookToast) {
                    window.PlayBookToast.show('Aksi foto gagal. Coba lagi.', 'error');
                }
            }
        });
    });
</script>
@endpush
