@extends('layouts.admin')
@section('title', $bundle->exists ? 'Edit bundling' : 'Tambah bundling')
@section('content')
@php
    $selectedCategory = old('room_category_id', $bundle->room_category_id ?: \App\Models\RoomCategory::query()->where('name', $bundle->room_type)->value('id'));

    $categorizeItem = function ($item) {
        $categoryName = strtolower($item->category?->name ?? '');
        if (str_contains($categoryName, 'makan')) {
            return 'makanan';
        }
        if (str_contains($categoryName, 'minum')) {
            return 'minuman';
        }
        if (str_contains($categoryName, 'snack')) {
            if (str_contains(strtolower($item->name), 'tea') || str_contains(strtolower($item->name), 'teh')) {
                return 'minuman';
            }
            return 'snack';
        }
        $itemName = strtolower($item->name);
        if (str_contains($itemName, 'nasi') || str_contains($itemName, 'mie') || str_contains($itemName, 'ayam') || str_contains($itemName, 'rice')) {
            return 'makanan';
        }
        if (str_contains($itemName, 'teh') || str_contains($itemName, 'kopi') || str_contains($itemName, 'jeruk') || str_contains($itemName, 'water') || str_contains($itemName, 'aqua')) {
            return 'minuman';
        }
        return 'snack';
    };

    $allProducts = $fnbItems->map(function ($item) use ($categorizeItem) {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'price' => (int) $item->price,
            'category' => $categorizeItem($item),
            'subcategory' => $item->subcategory ?? '',
        ];
    })->values();

    $initialSelections = [];
    if (old('fnb_items')) {
        foreach (old('fnb_items') as $oldItem) {
            $itemId = (int) ($oldItem['fnb_item_id'] ?? 0);
            $qty = (int) ($oldItem['quantity'] ?? 0);
            if ($itemId && $qty > 0) {
                $initialSelections[$itemId] = $qty;
            }
        }
    } elseif ($bundle->exists && $bundle->fnbItems) {
        foreach ($bundle->fnbItems as $bundleItem) {
            $initialSelections[$bundleItem->id] = (int) $bundleItem->pivot->quantity;
        }
    }
@endphp

<x-page-header
    :title="$bundle->exists ? 'Edit bundling' : 'Tambah bundling'"
    subtitle="Gabungkan sewa room dengan item F&B dalam satu harga paket."
    :breadcrumb="['Bundling' => route('admin.bundles.index'), $bundle->exists ? $bundle->name : 'Baru' => null]"
    :back="route('admin.bundles.index')"
/>

@if ($categories->isEmpty())
    <div class="mb-4 flex flex-wrap items-center gap-2 rounded-md border border-warning/25 bg-warning-light px-4 py-3 text-sm text-warning">
        <x-icon name="alert" class="size-4" />
        <span>Belum ada kategori room.</span>
        <a class="font-semibold underline" href="{{ route('admin.room-categories.create') }}">Tambah kategori room</a>
    </div>
@endif

<form method="post" action="{{ $bundle->exists ? route('admin.bundles.update', $bundle) : route('admin.bundles.store') }}" id="bundle-form" class="pb-24">
    @csrf
    @if ($bundle->exists) @method('PUT') @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
        <x-card title="Informasi paket" subtitle="Nama dan deskripsi tampil di aplikasi.">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-field name="name" label="Nama paket" required hint="Contoh: Paket Seru PlayStation.">
                        <input id="bundle-name" name="name" value="{{ old('name', $bundle->name) }}" required
                               class="w-full rounded-md border bg-surface px-3 py-2.5 text-sm placeholder:text-text-tertiary focus:outline-none focus:ring-2 focus:ring-primary/15 {{ $errors->has('name') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                    </x-field>
                </div>

                <div class="sm:col-span-2">
                    <x-field name="included_description" label="Deskripsi paket" required hint="Sebutkan isi paket secara singkat.">
                        <textarea id="bundle-description" name="included_description" rows="3" required
                                  class="w-full rounded-md border bg-surface px-3 py-2.5 text-sm placeholder:text-text-tertiary focus:outline-none focus:ring-2 focus:ring-primary/15 {{ $errors->has('included_description') ? 'border-error' : 'border-border-strong focus:border-primary' }}">{{ old('included_description', $bundle->included_description) }}</textarea>
                    </x-field>
                </div>

                <x-field name="price" label="Harga paket" required hint="Total harga yang dibayar pelanggan.">
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-text-muted">Rp</span>
                        <input id="bundle-price" name="price" type="number" min="0" step="500" value="{{ old('price', $bundle->price) }}" required
                               class="tnum w-full rounded-md border bg-surface py-2.5 pl-9 pr-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary/15 {{ $errors->has('price') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                    </div>
                </x-field>

                <x-field name="duration_hours" label="Durasi" required hint="1–24 jam.">
                    <div class="relative">
                        <input id="bundle-duration" name="duration_hours" type="number" min="1" max="24" value="{{ old('duration_hours', $bundle->duration_hours) }}" required
                               class="tnum w-full rounded-md border bg-surface py-2.5 pl-3 pr-14 text-sm focus:outline-none focus:ring-2 focus:ring-primary/15 {{ $errors->has('duration_hours') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                        <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-text-muted">jam</span>
                    </div>
                </x-field>
            </div>
        </x-card>

        <x-card title="Tipe room & status">
            <x-field name="room_category_id" label="Kategori room" required hint="Nama kategori dipakai untuk mencocokkan room.">
                <select id="bundle-room-category" name="room_category_id" required
                        class="w-full rounded-md border bg-surface px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary/15 {{ $errors->has('room_category_id') ? 'border-error' : 'border-border-strong focus:border-primary' }}">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>{{ $category->name }}@unless($category->is_active) (nonaktif) @endunless</option>
                    @endforeach
                </select>
            </x-field>

            <label class="mt-4 flex cursor-pointer items-start gap-2.5 rounded-md border border-border-subtle bg-surface-sunken/50 p-3">
                <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $bundle->is_active ?? true)) class="mt-0.5 size-4 rounded border-border-strong text-primary focus:ring-primary/30">
                <span>
                    <span class="block text-sm font-medium text-text-primary">Aktif</span>
                    <span class="mt-0.5 block text-xs text-text-muted">Paket nonaktif tidak tampil di aplikasi.</span>
                </span>
            </label>
        </x-card>
    </div>

    <div class="mt-5 rounded-lg border border-border-subtle bg-surface p-5 shadow-sm">
        <h3 class="text-sm font-semibold text-text-primary">Komponen F&B</h3>
        <p class="mt-0.5 text-xs text-text-muted">Pilih item makanan, minuman, dan snack yang termasuk dalam paket.</p>

        <!-- Category Selection Cards -->
        <div class="bundle-fnb-categories">
            <!-- Card 1: Makanan -->
            <div class="bundle-fnb-card" data-category-target="makanan" role="button" tabindex="0" aria-label="Tambahkan Makanan">
                <div class="bundle-fnb-icon bundle-fnb-icon-food">
                    <x-icon name="utensils" class="size-6" />
                </div>
                <div class="bundle-fnb-card-content">
                    <div class="bundle-fnb-card-title">Tambahkan Makanan</div>
                    <div class="bundle-fnb-card-description">Pilih makanan untuk melengkapi paket bundle.</div>
                    <div class="bundle-fnb-card-badge hidden" id="badge-makanan">0 dipilih</div>
                </div>
                <div class="bundle-fnb-add-icon">
                    <x-icon name="plus" class="size-4" />
                </div>
            </div>

            <!-- Card 2: Minuman -->
            <div class="bundle-fnb-card" data-category-target="minuman" role="button" tabindex="0" aria-label="Tambahkan Minuman">
                <div class="bundle-fnb-icon bundle-fnb-icon-drink">
                    <x-icon name="cup-soda" class="size-6" />
                </div>
                <div class="bundle-fnb-card-content">
                    <div class="bundle-fnb-card-title">Tambahkan Minuman</div>
                    <div class="bundle-fnb-card-description">Pilih minuman untuk pelanggan.</div>
                    <div class="bundle-fnb-card-badge hidden" id="badge-minuman">0 dipilih</div>
                </div>
                <div class="bundle-fnb-add-icon">
                    <x-icon name="plus" class="size-4" />
                </div>
            </div>

            <!-- Card 3: Snack -->
            <div class="bundle-fnb-card" data-category-target="snack" role="button" tabindex="0" aria-label="Tambahkan Snack">
                <div class="bundle-fnb-icon bundle-fnb-icon-snack">
                    <x-icon name="package" class="size-6" />
                </div>
                <div class="bundle-fnb-card-content">
                    <div class="bundle-fnb-card-title">Tambahkan Snack</div>
                    <div class="bundle-fnb-card-description">Pilih camilan untuk menemani bermain.</div>
                    <div class="bundle-fnb-card-badge hidden" id="badge-snack">0 dipilih</div>
                </div>
                <div class="bundle-fnb-add-icon">
                    <x-icon name="plus" class="size-4" />
                </div>
            </div>
        </div>

        <!-- Selected F&B Section -->
        <div class="bundle-fnb-selected-section">
            <div class="bundle-fnb-selected-header">
                <div class="bundle-fnb-selected-title">
                    <span>F&B Bundle Terpilih</span>
                    <span class="bundle-fnb-selected-badge" id="selected-items-badge">0 item</span>
                </div>
            </div>

            <!-- Empty State -->
            <div id="bundle-fnb-empty" class="bundle-fnb-empty-state">
                <div class="bundle-fnb-empty-icon">
                    <x-icon name="utensils" class="size-6" />
                </div>
                <div class="bundle-fnb-empty-title">Belum ada produk F&B yang dipilih</div>
                <div class="bundle-fnb-empty-desc">Klik salah satu kategori di atas untuk menambahkan makanan, minuman, atau snack ke dalam paket bundle.</div>
            </div>

            <!-- Selected Items Table -->
            <div id="bundle-fnb-table-container" class="bundle-fnb-table-card hidden">
                <div class="bundle-fnb-table-wrapper">
                    <table class="bundle-fnb-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga Satuan</th>
                                <th class="text-center">Kuantitas</th>
                                <th>Subtotal</th>
                                <th class="text-center w-16">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bundle-fnb-table-body">
                            <!-- Populated dynamically -->
                        </tbody>
                    </table>
                </div>

                <!-- Summary Statistics -->
                <div class="bundle-fnb-summary-box">
                    <div class="bundle-fnb-summary-item">
                        <span class="bundle-fnb-summary-label">Total Jenis F&B</span>
                        <span class="bundle-fnb-summary-value" id="summary-total-types">0 menu</span>
                    </div>
                    <div class="bundle-fnb-summary-item">
                        <span class="bundle-fnb-summary-label">Total Porsi / Unit</span>
                        <span class="bundle-fnb-summary-value" id="summary-total-units">0 unit</span>
                    </div>
                    <div class="bundle-fnb-summary-item">
                        <span class="bundle-fnb-summary-label">Total Nilai F&B</span>
                        <span class="bundle-fnb-summary-value highlight" id="summary-total-price">Rp 0</span>
                    </div>
                </div>
            </div>

            <!-- Hidden input fields container for form submission -->
            <div id="bundle-fnb-hidden-inputs"></div>
        </div>
    </div>

    <div class="sticky bottom-0 z-10 mt-5 -mx-4 border-t border-border-subtle bg-surface/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
        <div class="mx-auto flex max-w-[1400px] flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-text-muted">Item F&B yang dipilih menentukan isi paket.</p>
            <div class="flex items-center gap-2">
                <x-app-button href="{{ route('admin.bundles.index') }}" variant="secondary">Batal</x-app-button>
                <x-app-button type="submit">
                    <x-icon name="save" class="size-4" />
                    Simpan bundling
                </x-app-button>
            </div>
        </div>
    </div>
</form>

<!-- Modal for Product Selection -->
<div id="bundle-fnb-modal" class="bundle-fnb-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-category-title">
    <div class="bundle-fnb-modal">
        <!-- Modal Header -->
        <div class="bundle-fnb-modal-header">
            <div class="bundle-fnb-modal-header-info">
                <div id="modal-category-icon" class="bundle-fnb-icon bundle-fnb-icon-food">
                    <x-icon name="utensils" class="size-5" />
                </div>
                <div>
                    <h4 class="bundle-fnb-modal-title" id="modal-category-title">Pilih Menu</h4>
                    <p class="bundle-fnb-modal-subtitle" id="modal-category-subtitle">Pilih produk dan atur jumlah porsi</p>
                </div>
            </div>
            <button type="button" class="bundle-fnb-modal-close" id="modal-btn-close" aria-label="Tutup modal">
                <x-icon name="x" class="size-5" />
            </button>
        </div>

        <!-- Modal Body (Scrolling list of products) -->
        <div class="bundle-fnb-modal-body" id="modal-products-list">
            <!-- Dynamically populated per category -->
        </div>

        <!-- Modal Footer -->
        <div class="bundle-fnb-modal-footer">
            <div class="bundle-fnb-modal-summary">
                <span id="modal-selected-count">0</span> produk dipilih di kategori ini
            </div>
            <button type="button" class="bundle-fnb-btn-save" id="modal-btn-done">
                <x-icon name="check" class="size-4" />
                Selesai
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const allProducts = @json($allProducts);
    const initialSelections = @json($initialSelections);

    // State map: itemId => quantity
    const selectedQuantities = {};
    for (const [id, qty] of Object.entries(initialSelections)) {
        const numQty = parseInt(qty, 10);
        if (numQty > 0) {
            selectedQuantities[id] = numQty;
        }
    }

    // Elements
    const modal = document.getElementById('bundle-fnb-modal');
    const modalTitle = document.getElementById('modal-category-title');
    const modalSubtitle = document.getElementById('modal-category-subtitle');
    const modalIcon = document.getElementById('modal-category-icon');
    const modalBody = document.getElementById('modal-products-list');
    const modalCloseBtn = document.getElementById('modal-btn-close');
    const modalDoneBtn = document.getElementById('modal-btn-done');
    const modalCountEl = document.getElementById('modal-selected-count');

    const emptyState = document.getElementById('bundle-fnb-empty');
    const tableContainer = document.getElementById('bundle-fnb-table-container');
    const tableBody = document.getElementById('bundle-fnb-table-body');
    const selectedBadge = document.getElementById('selected-items-badge');
    const hiddenInputsContainer = document.getElementById('bundle-fnb-hidden-inputs');

    const summaryTypes = document.getElementById('summary-total-types');
    const summaryUnits = document.getElementById('summary-total-units');
    const summaryPrice = document.getElementById('summary-total-price');

    const badgeMakanan = document.getElementById('badge-makanan');
    const badgeMinuman = document.getElementById('badge-minuman');
    const badgeSnack = document.getElementById('badge-snack');

    let currentCategory = null;

    const categoryMeta = {
        makanan: {
            title: 'Pilih Makanan',
            subtitle: 'Pilih makanan untuk melengkapi paket bundle',
            iconClass: 'bundle-fnb-icon-food',
            iconSvg: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5" aria-hidden="true"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>`
        },
        minuman: {
            title: 'Pilih Minuman',
            subtitle: 'Pilih minuman racikan atau minuman dingin',
            iconClass: 'bundle-fnb-icon-drink',
            iconSvg: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5" aria-hidden="true"><path d="m6 8 1.75 12.28A2 2 0 0 0 9.74 22h4.52a2 2 0 0 0 1.99-1.72L18 8"/><path d="M5 8h14"/><path d="M7 15a6.47 6.47 0 0 1 5 0 6.47 6.47 0 0 0 5 0"/><path d="m12 8 1-6h2"/></svg>`
        },
        snack: {
            title: 'Pilih Snack',
            subtitle: 'Pilih camilan untuk menemani bermain',
            iconClass: 'bundle-fnb-icon-snack',
            iconSvg: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5" aria-hidden="true"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>`
        }
    };

    function formatRupiah(amount) {
        return 'Rp ' + (amount || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function renderModalItems(categoryKey) {
        currentCategory = categoryKey;
        const meta = categoryMeta[categoryKey] || categoryMeta.makanan;

        modalTitle.textContent = meta.title;
        modalSubtitle.textContent = meta.subtitle;
        modalIcon.className = 'bundle-fnb-icon ' + meta.iconClass;
        modalIcon.innerHTML = meta.iconSvg;

        const categoryProducts = allProducts.filter(p => p.category === categoryKey);
        modalBody.innerHTML = '';

        if (categoryKey === 'minuman') {
            const racikan = categoryProducts.filter(p => p.subcategory !== 'Minuman Dingin');
            const dingin = categoryProducts.filter(p => p.subcategory === 'Minuman Dingin');

            if (racikan.length > 0) {
                const headerRacikan = document.createElement('div');
                headerRacikan.className = 'bundle-fnb-section-divider';
                headerRacikan.innerHTML = '<span class="bundle-fnb-section-tag">Minuman Racikan</span><span class="bundle-fnb-section-line"></span>';
                modalBody.appendChild(headerRacikan);
                racikan.forEach(p => modalBody.appendChild(createProductRow(p)));
            }

            if (dingin.length > 0) {
                const headerDingin = document.createElement('div');
                headerDingin.className = 'bundle-fnb-section-divider';
                headerDingin.innerHTML = '<span class="bundle-fnb-section-tag">Minuman Dingin</span><span class="bundle-fnb-section-line"></span>';
                modalBody.appendChild(headerDingin);
                dingin.forEach(p => modalBody.appendChild(createProductRow(p)));
            }
        } else {
            categoryProducts.forEach(p => {
                modalBody.appendChild(createProductRow(p));
            });
        }

        updateModalCounter();
        modalBody.scrollTop = 0;
    }

    function createProductRow(product) {
        const qty = selectedQuantities[product.id] || 0;
        const row = document.createElement('div');
        row.className = 'bundle-fnb-product-row' + (qty > 0 ? ' has-qty' : '');
        row.dataset.itemId = product.id;

        row.innerHTML = `
            <div class="bundle-fnb-product-info">
                <div class="bundle-fnb-product-name">${escapeHtml(product.name)}</div>
                <div class="bundle-fnb-product-price">${formatRupiah(product.price)}</div>
            </div>
            <div class="bundle-fnb-qty-group">
                <button type="button" class="bundle-fnb-qty-btn" data-action="decrease" aria-label="Kurangi kuantitas" ${qty === 0 ? 'disabled' : ''}>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-3.5"><path d="M5 12h14"/></svg>
                </button>
                <span class="bundle-fnb-qty-value">${qty}</span>
                <button type="button" class="bundle-fnb-qty-btn" data-action="increase" aria-label="Tambah kuantitas">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-3.5"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                </button>
            </div>
        `;
        return row;
    }

    function updateModalCounter() {
        if (!currentCategory) return;
        const categoryProducts = allProducts.filter(p => p.category === currentCategory);
        let selectedCount = 0;
        categoryProducts.forEach(p => {
            if ((selectedQuantities[p.id] || 0) > 0) {
                selectedCount++;
            }
        });
        modalCountEl.textContent = selectedCount;
    }

    function openModal(categoryKey) {
        renderModalItems(categoryKey);
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
        currentCategory = null;
        syncSelectedView();
    }

    // Modal body +/- clicks (Delegated event listener avoids any duplicate listeners)
    modalBody.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;

        const row = btn.closest('.bundle-fnb-product-row');
        if (!row) return;

        const itemId = parseInt(row.dataset.itemId, 10);
        const action = btn.dataset.action;
        let currentQty = selectedQuantities[itemId] || 0;

        if (action === 'increase') {
            currentQty += 1;
        } else if (action === 'decrease') {
            currentQty = Math.max(0, currentQty - 1);
        }

        if (currentQty > 0) {
            selectedQuantities[itemId] = currentQty;
            row.classList.add('has-qty');
        } else {
            delete selectedQuantities[itemId];
            row.classList.remove('has-qty');
        }

        // Update row DOM
        const qtyVal = row.querySelector('.bundle-fnb-qty-value');
        const decBtn = row.querySelector('[data-action="decrease"]');
        if (qtyVal) qtyVal.textContent = currentQty;
        if (decBtn) decBtn.disabled = (currentQty === 0);

        updateModalCounter();
    });

    // Close button & Done button
    modalCloseBtn.addEventListener('click', closeModal);
    modalDoneBtn.addEventListener('click', closeModal);

    // Click outside modal
    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            closeModal();
        }
    });

    // Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    // Category cards click
    document.querySelectorAll('.bundle-fnb-card[data-category-target]').forEach(card => {
        card.addEventListener('click', function () {
            const target = this.dataset.categoryTarget;
            if (target) openModal(target);
        });
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const target = this.dataset.categoryTarget;
                if (target) openModal(target);
            }
        });
    });

    // Table body actions (inline qty adjustments or remove)
    tableBody.addEventListener('click', function (e) {
        const incBtn = e.target.closest('[data-table-action="increase"]');
        const decBtn = e.target.closest('[data-table-action="decrease"]');
        const deleteBtn = e.target.closest('[data-table-action="delete"]');

        const row = e.target.closest('tr');
        if (!row) return;

        const itemId = parseInt(row.dataset.itemId, 10);
        if (!itemId) return;

        let currentQty = selectedQuantities[itemId] || 0;

        if (incBtn) {
            selectedQuantities[itemId] = currentQty + 1;
            syncSelectedView();
        } else if (decBtn) {
            if (currentQty > 1) {
                selectedQuantities[itemId] = currentQty - 1;
            } else {
                delete selectedQuantities[itemId];
            }
            syncSelectedView();
        } else if (deleteBtn) {
            delete selectedQuantities[itemId];
            syncSelectedView();
        }
    });

    function syncSelectedView() {
        const selectedItems = [];
        for (const [id, qty] of Object.entries(selectedQuantities)) {
            const item = allProducts.find(p => p.id === parseInt(id, 10));
            if (item && qty > 0) {
                selectedItems.push({ ...item, quantity: qty, subtotal: item.price * qty });
            }
        }

        // Update Category Card Badges
        const counts = { makanan: 0, minuman: 0, snack: 0 };
        selectedItems.forEach(item => {
            if (counts[item.category] !== undefined) {
                counts[item.category]++;
            }
        });

        updateBadge(badgeMakanan, counts.makanan);
        updateBadge(badgeMinuman, counts.minuman);
        updateBadge(badgeSnack, counts.snack);

        // Render Table or Empty State
        if (selectedItems.length === 0) {
            emptyState.classList.remove('hidden');
            tableContainer.classList.add('hidden');
            selectedBadge.textContent = '0 item';
        } else {
            emptyState.classList.add('hidden');
            tableContainer.classList.remove('hidden');
            selectedBadge.textContent = `${selectedItems.length} menu dipilih`;

            tableBody.innerHTML = '';
            let totalUnits = 0;
            let totalPrice = 0;

            selectedItems.forEach(item => {
                totalUnits += item.quantity;
                totalPrice += item.subtotal;

                const tr = document.createElement('tr');
                tr.dataset.itemId = item.id;

                const iconClass = item.category === 'minuman' ? 'bundle-fnb-icon-drink' : 'bundle-fnb-icon-food';
                const meta = categoryMeta[item.category] || categoryMeta.makanan;

                tr.innerHTML = `
                    <td>
                        <div class="bundle-fnb-item-cell">
                            <div class="bundle-fnb-item-icon ${iconClass}">
                                ${meta.iconSvg}
                            </div>
                            <div>
                                <div class="bundle-fnb-item-name">${escapeHtml(item.name)}</div>
                                <div class="bundle-fnb-item-cat">${capitalize(item.category)}${item.subcategory ? ' • ' + escapeHtml(item.subcategory) : ''}</div>
                            </div>
                        </div>
                    </td>
                    <td class="font-medium">${formatRupiah(item.price)}</td>
                    <td class="text-center">
                        <div class="bundle-fnb-qty-group">
                            <button type="button" class="bundle-fnb-qty-btn" data-table-action="decrease" aria-label="Kurangi">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-3.5"><path d="M5 12h14"/></svg>
                            </button>
                            <span class="bundle-fnb-qty-value">${item.quantity}</span>
                            <button type="button" class="bundle-fnb-qty-btn" data-table-action="increase" aria-label="Tambah">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-3.5"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                            </button>
                        </div>
                    </td>
                    <td class="font-bold text-coral">${formatRupiah(item.subtotal)}</td>
                    <td class="text-center">
                        <button type="button" class="bundle-fnb-delete-btn" data-table-action="delete" aria-label="Hapus menu">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                        </button>
                    </td>
                `;
                tableBody.appendChild(tr);
            });

            // Summary stats
            summaryTypes.textContent = `${selectedItems.length} menu`;
            summaryUnits.textContent = `${totalUnits} unit`;
            summaryPrice.textContent = formatRupiah(totalPrice);
        }

        // Hidden input generation for backend validation & sync
        hiddenInputsContainer.innerHTML = '';
        selectedItems.forEach((item, index) => {
            const inputId = document.createElement('input');
            inputId.type = 'hidden';
            inputId.name = `fnb_items[${index}][fnb_item_id]`;
            inputId.value = item.id;

            const inputQty = document.createElement('input');
            inputQty.type = 'hidden';
            inputQty.name = `fnb_items[${index}][quantity]`;
            inputQty.value = item.quantity;

            hiddenInputsContainer.appendChild(inputId);
            hiddenInputsContainer.appendChild(inputQty);
        });
    }

    function updateBadge(badgeEl, count) {
        if (!badgeEl) return;
        if (count > 0) {
            badgeEl.textContent = `${count} dipilih`;
            badgeEl.classList.remove('hidden');
        } else {
            badgeEl.classList.add('hidden');
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function capitalize(str) {
        if (!str) return '';
        return str.charAt(0).toUpperCase() + str.slice(1);
    }

    // Initialize view on page load
    syncSelectedView();
})();
</script>
@endpush
