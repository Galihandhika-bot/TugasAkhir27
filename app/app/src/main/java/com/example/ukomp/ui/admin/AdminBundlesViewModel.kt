package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminBundle
import com.example.ukomp.data.admin.AdminBundleFnbItem
import com.example.ukomp.data.admin.AdminBundleFnbRequest
import com.example.ukomp.data.admin.AdminBundleRepository
import com.example.ukomp.data.admin.AdminBundleRequest
import com.example.ukomp.data.admin.AdminFnbItem
import com.example.ukomp.data.admin.AdminFnbRepository
import com.example.ukomp.data.admin.AdminRoomCategoryRef
import com.example.ukomp.data.admin.AdminRoomCategoryRepository
import com.example.ukomp.data.admin.keepLoaded
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminBundlesUiState(
    val loading: Boolean = false,
    val bundles: List<AdminBundle> = emptyList(),
    val categories: List<AdminRoomCategoryRef> = emptyList(),
    /** Item F&B yang bisa dipilih (aktif/tersedia saja). */
    val fnbItems: List<AdminFnbItem> = emptyList(),
    val error: String? = null,
    val notice: String? = null,
    /** null = daftar; otherwise editor bundling (id 0 = baru). */
    val editing: AdminBundle? = null,
    val busy: Boolean = false
)

/**
 * Bundling (G4): daftar + form tambah/ubah, tipe room mengikuti kategori room,
 * item F&B dipilih dengan jumlahnya. Hapus = nonaktifkan bila sudah beriwayat.
 */
class AdminBundlesViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminBundleRepository(app)

    private val categoryRepository = AdminRoomCategoryRepository(app)

    private val fnbRepository = AdminFnbRepository(app)

    private val _state = MutableStateFlow(AdminBundlesUiState())

    val state = _state.asStateFlow()

    init {
        load()
    }

    fun refresh() {
        if (_state.value.loading) return

        load()
    }

    fun openCreate() {
        _state.value = _state.value.copy(
            editing = AdminBundle(room_category_id = _state.value.categories.firstOrNull()?.id),
            error = null,
            notice = null
        )
        loadOptions()
    }

    fun openEdit(id: Int) {
        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.detail(id) { bundle, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = bundle ?: _state.value.editing,
                    error = if (bundle == null) error ?: "Detail bundling gagal dimuat." else null
                )
            }
        }
        loadOptions()
    }

    fun closeEditor() {
        _state.value = _state.value.copy(editing = null, error = null)
    }

    fun save(
        name: String,
        includedDescription: String,
        price: Long,
        roomCategoryId: Int?,
        durationHours: Int,
        isActive: Boolean,
        fnbItems: List<Pair<Int, Int>>
    ) {
        val editing = _state.value.editing ?: return
        if (_state.value.busy) return

        when {
            name.isBlank() -> {
                _state.value = _state.value.copy(error = "Nama bundling wajib diisi.")
                return
            }
            includedDescription.isBlank() -> {
                _state.value = _state.value.copy(error = "Rincian bundling wajib diisi.")
                return
            }
            price <= 0 -> {
                _state.value = _state.value.copy(error = "Harga harus lebih dari 0.")
                return
            }
            roomCategoryId == null -> {
                _state.value = _state.value.copy(error = "Pilih kategori room dulu.")
                return
            }
        }

        val request = AdminBundleRequest(
            name = name.trim(),
            included_description = includedDescription.trim(),
            price = price,
            room_category_id = roomCategoryId,
            duration_hours = durationHours.coerceAtLeast(1),
            is_active = isActive,
            fnb_items = fnbItems.map { (fnbItemId, quantity) ->
                AdminBundleFnbRequest(fnb_item_id = fnbItemId, quantity = quantity)
            }
        )

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            val handler: (AdminBundle?, String?, String?) -> Unit = { bundle, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = bundle ?: _state.value.editing,
                    notice = if (error == null) message ?: "Bundling disimpan." else null,
                    error = error
                )

                if (error == null) load()
            }

            if (editing.id == 0) {
                repository.create(request, handler)
            } else {
                repository.update(editing.id, request, handler)
            }
        }
    }

    fun delete(id: Int) {
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.delete(id) { _, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = null,
                    notice = if (error == null) message ?: "Bundling dihapus." else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(error = null, notice = null)
    }

    private fun load() {
        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.list { bundles, error ->
                _state.value = _state.value.copy(
                    loading = false,
                    // Jaringan putus tidak mengosongkan daftar yang sudah tampil.
                    bundles = keepLoaded(_state.value.bundles, bundles.orEmpty(), error),
                    error = error
                )
            }
        }
        loadOptions()
    }

    private fun loadOptions() {
        if (_state.value.categories.isEmpty()) {
            categoryRepository.list { categories, _ ->
                _state.value = _state.value.copy(
                    categories = categories?.map { AdminRoomCategoryRef(it.id, it.name, it.is_active) }
                        ?: _state.value.categories
                )
            }
        }

        if (_state.value.fnbItems.isEmpty()) {
            fnbRepository.items { items, _ ->
                _state.value = _state.value.copy(
                    fnbItems = items?.filter { it.is_available } ?: _state.value.fnbItems
                )
            }
        }
    }
}
