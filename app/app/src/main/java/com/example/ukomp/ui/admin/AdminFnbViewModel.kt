package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminFnbCategory
import com.example.ukomp.data.admin.AdminFnbCategoryRequest
import com.example.ukomp.data.admin.AdminFnbItem
import com.example.ukomp.data.admin.AdminFnbItemRequest
import com.example.ukomp.data.admin.AdminFnbRepository
import com.example.ukomp.data.admin.keepLoaded
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminFnbUiState(
    val loading: Boolean = false,
    val categories: List<AdminFnbCategory> = emptyList(),
    val items: List<AdminFnbItem> = emptyList(),
    /** Filter item: null = semua kategori. */
    val itemFilter: Int? = null,
    val error: String? = null,
    val notice: String? = null,
    /** null = daftar; otherwise editor kategori (id 0 = baru). */
    val editingCategory: AdminFnbCategory? = null,
    /** null = daftar; otherwise editor item (id 0 = baru). */
    val editingItem: AdminFnbItem? = null,
    val busy: Boolean = false
)

/**
 * F&B (G4): kategori + item, tanpa foto.
 *
 * Hapus kategori tidak menghapus baris: server menonaktifkan kategori dan
 * semua itemnya — pesan dari server ditampilkan apa adanya.
 */
class AdminFnbViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminFnbRepository(app)

    private val _state = MutableStateFlow(AdminFnbUiState())

    val state = _state.asStateFlow()

    init {
        load()
    }

    fun refresh() {
        if (_state.value.loading) return

        load()
    }

    fun setItemFilter(categoryId: Int?) {
        _state.value = _state.value.copy(itemFilter = categoryId)
    }

    // ---- Kategori ----

    fun openCreateCategory() {
        _state.value = _state.value.copy(editingCategory = AdminFnbCategory(), error = null, notice = null)
    }

    fun openEditCategory(category: AdminFnbCategory) {
        _state.value = _state.value.copy(editingCategory = category, error = null, notice = null)
    }

    fun closeCategoryEditor() {
        _state.value = _state.value.copy(editingCategory = null, error = null)
    }

    fun saveCategory(name: String, isActive: Boolean) {
        val editing = _state.value.editingCategory ?: return
        if (_state.value.busy) return

        if (name.isBlank()) {
            _state.value = _state.value.copy(error = "Nama kategori wajib diisi.")
            return
        }

        val request = AdminFnbCategoryRequest(name = name.trim(), is_active = isActive)

        busy {
            val handler: (AdminFnbCategory?, String?, String?) -> Unit = { category, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editingCategory = category ?: _state.value.editingCategory,
                    notice = if (error == null) message ?: "Kategori disimpan." else null,
                    error = error
                )

                if (error == null) load()
            }

            if (editing.id == 0) {
                repository.createCategory(request, handler)
            } else {
                repository.updateCategory(editing.id, request, handler)
            }
        }
    }

    fun deleteCategory(id: Int) {
        if (_state.value.busy) return

        busy {
            repository.deleteCategory(id) { _, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editingCategory = null,
                    notice = if (error == null) message ?: "Kategori dinonaktifkan." else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    // ---- Item ----

    fun openCreateItem() {
        val filter = _state.value.itemFilter
        _state.value = _state.value.copy(
            editingItem = AdminFnbItem(category_id = filter ?: _state.value.categories.firstOrNull()?.id),
            error = null,
            notice = null
        )
    }

    fun openEditItem(item: AdminFnbItem) {
        _state.value = _state.value.copy(editingItem = item, error = null, notice = null)
    }

    fun closeItemEditor() {
        _state.value = _state.value.copy(editingItem = null, error = null)
    }

    fun saveItem(
        categoryId: Int?,
        name: String,
        price: Long,
        quantity: Int,
        isAvailable: Boolean
    ) {
        val editing = _state.value.editingItem ?: return
        if (_state.value.busy) return

        when {
            categoryId == null -> {
                _state.value = _state.value.copy(error = "Pilih kategori F&B dulu.")
                return
            }
            name.isBlank() -> {
                _state.value = _state.value.copy(error = "Nama item wajib diisi.")
                return
            }
            price <= 0 -> {
                _state.value = _state.value.copy(error = "Harga harus lebih dari 0.")
                return
            }
        }

        val request = AdminFnbItemRequest(
            category_id = categoryId,
            name = name.trim(),
            price = price,
            quantity = quantity.coerceAtLeast(0),
            is_available = isAvailable
        )

        busy {
            val handler: (AdminFnbItem?, String?, String?) -> Unit = { item, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editingItem = item ?: _state.value.editingItem,
                    notice = if (error == null) message ?: "Item disimpan." else null,
                    error = error
                )

                if (error == null) load()
            }

            if (editing.id == 0) {
                repository.createItem(request, handler)
            } else {
                repository.updateItem(editing.id, request, handler)
            }
        }
    }

    /** Toggle cepat stok tersedia dari daftar (tanpa membuka editor). */
    fun toggleItemAvailability(item: AdminFnbItem) {
        if (_state.value.busy) return

        busy {
            repository.updateItem(
                item.id,
                AdminFnbItemRequest(
                    category_id = item.fnb_category_id ?: item.category_id,
                    name = item.name,
                    price = item.price,
                    quantity = item.quantity ?: 0,
                    is_available = !item.is_available
                )
            ) { _, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    notice = if (error == null) message ?: "Status item diperbarui." else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    fun deleteItem(id: Int) {
        if (_state.value.busy) return

        busy {
            repository.deleteItem(id) { _, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editingItem = null,
                    notice = if (error == null) message ?: "Item dihapus." else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(error = null, notice = null)
    }

    private fun busy(block: () -> Unit) {
        _state.value = _state.value.copy(busy = true, error = null, notice = null)
        viewModelScope.launch { block() }
    }

    private fun load() {
        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.categories { categories, categoryError ->
                if (categoryError != null) {
                    _state.value = _state.value.copy(loading = false, error = categoryError)
                    return@categories
                }

                repository.items { items, itemError ->
                    _state.value = _state.value.copy(
                        loading = false,
                        // Jaringan putus tidak mengosongkan daftar yang sudah tampil.
                        categories = keepLoaded(_state.value.categories, categories.orEmpty(), itemError),
                        items = keepLoaded(_state.value.items, items.orEmpty(), itemError),
                        error = itemError
                    )
                }
            }
        }
    }
}
