@extends('layouts.admin')
@section('title', $bundle->exists ? 'Edit bundle' : 'Add bundle')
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

<div class="mb-6">
    <p class="text-sm text-text-muted">{{ $bundle->exists ? 'Update bundle details' : 'Create a room package' }}</p>
    <h2 class="text-2xl font-bold sm:text-3xl">{{ $bundle->exists ? 'Edit bundle' : 'Add bundle' }}</h2>
</div>

@if ($categories->isEmpty())
    <div class="mb-4 rounded-lg border border-warning/30 bg-warning-light p-4 text-sm text-warning">
        No room categories yet. Create a category first before adding a bundle.
        <a class="ml-1 font-semibold text-primary underline" href="{{ route('admin.room-categories.create') }}">Add room category</a>
    </div>
@endif

<form method="post" action="{{ $bundle->exists ? route('admin.bundles.update', $bundle) : route('admin.bundles.store') }}" class="max-w-4xl space-y-5 rounded-xl border border-border bg-surface p-6 shadow-sm" id="bundle-form">
    @csrf
    @if ($bundle->exists) @method('PUT') @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="space-y-1 sm:col-span-2">
            <label for="bundle-name" class="block text-sm font-medium text-text-primary">Name</label>
            <input id="bundle-name" name="name" value="{{ old('name', $bundle->name) }}" placeholder="e.g. Paket Seru PlayStation" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>

        <div class="space-y-1 sm:col-span-2">
            <label for="bundle-description" class="block text-sm font-medium text-text-primary">Description</label>
            <textarea id="bundle-description" name="included_description" rows="3" placeholder="Deskripsi paket dan fasilitas yang didapatkan..." required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">{{ old('included_description', $bundle->included_description) }}</textarea>
        </div>

        <div class="space-y-1">
            <label for="bundle-price" class="block text-sm font-medium text-text-primary">Price (Rp)</label>
            <input id="bundle-price" name="price" type="number" min="0" value="{{ old('price', $bundle->price) }}" placeholder="e.g. 100000" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>

        <div class="space-y-1">
            <label for="bundle-room-category" class="block text-sm font-medium text-text-primary">Room category</label>
            <select id="bundle-room-category" name="room_category_id" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                <option value="">-- Select category --</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>{{ $category->name }}@unless($category->is_active) (Inactive) @endunless</option>
                @endforeach
            </select>
            <p class="text-xs text-text-muted">The category name is saved as the room type and is used to match rooms.</p>
        </div>

        <div class="space-y-1">
            <label for="bundle-duration" class="block text-sm font-medium text-text-primary">Duration (hours)</label>
            <input id="bundle-duration" name="duration_hours" type="number" min="1" max="24" value="{{ old('duration_hours', $bundle->duration_hours) }}" placeholder="e.g. 2" required class="w-full rounded-lg border border-border p-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>

        <div class="flex items-center pt-6">
            <label class="inline-flex items-center gap-2 text-sm font-medium cursor-pointer">
                <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $bundle->is_active ?? true)) class="size-4 rounded border-border text-primary focus:ring-primary">
                Bundle Aktif
            </label>
        </div>
    </div>

    <!-- F&B Selection Component -->
    <div class="pt-6 border-t border-border">
        <div>
            <h3 class="text-lg font-bold text-text-primary">Komponen F&B Bundle</h3>
            <p class="text-xs text-text-muted mt-0.5">Pilih kategori menu untuk menambahkan item makanan, minuman, dan snack ke dalam bundle ini.</p>
        </div>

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

    <!-- Submit buttons -->
    <div class="flex items-center gap-3 border-t border-border pt-5">
        <x-app-button type="submit">
            <x-icon name="save" class="size-4" />
            Save Bundle
        </x-app-button>
        <x-app-button href="{{ route('admin.bundles.index') }}" variant="secondary">Cancel</x-app-button>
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
