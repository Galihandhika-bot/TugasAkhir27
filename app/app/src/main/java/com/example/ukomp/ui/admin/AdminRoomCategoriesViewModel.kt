package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminRoomCategory
import com.example.ukomp.data.admin.AdminRoomCategoryRepository
import com.example.ukomp.data.admin.AdminRoomCategoryRequest
import com.example.ukomp.data.admin.AdminRoomFacility
import com.example.ukomp.data.admin.AdminRoomFacilityRequest
import com.example.ukomp.data.admin.keepLoaded
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminRoomCategoriesUiState(
    val loading: Boolean = false,
    val categories: List<AdminRoomCategory> = emptyList(),
    val error: String? = null,
    val notice: String? = null,
    /** null = daftar; otherwise editor untuk kategori ini (id 0 = baru). */
    val editing: AdminRoomCategory? = null,
    /** Kategori yang fasilitasnya sedang dibuka dari editor. */
    val facilityCategory: AdminRoomCategory? = null,
    val facilities: List<AdminRoomFacility> = emptyList(),
    val busy: Boolean = false
)

/**
 * Kategori ruangan + fasilitas (G4).
 *
 * Sama seperti layar lain: satu state untuk daftar + editor + panel fasilitas,
 * pesan server ditampilkan apa adanya.
 */
class AdminRoomCategoriesViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminRoomCategoryRepository(app)

    private val _state = MutableStateFlow(AdminRoomCategoriesUiState())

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
            editing = AdminRoomCategory(),
            facilityCategory = null,
            facilities = emptyList(),
            error = null,
            notice = null
        )
    }

    fun openEdit(category: AdminRoomCategory) {
        _state.value = _state.value.copy(
            editing = category,
            facilityCategory = category,
            facilities = emptyList(),
            error = null,
            notice = null
        )
        loadFacilities(category.id)
    }

    fun closeEditor() {
        _state.value = _state.value.copy(editing = null, facilityCategory = null, error = null)
    }

    fun save(
        name: String,
        pricePerHour: Long,
        isActive: Boolean,
        tvSizeInch: Int?,
        playstationCount: Int?,
        controllerCount: Int?,
        seatType: String,
        description: String,
        privacyType: String
    ) {
        val editing = _state.value.editing ?: return
        if (_state.value.busy) return

        if (name.isBlank()) {
            _state.value = _state.value.copy(error = "Nama kategori wajib diisi.")
            return
        }

        val request = AdminRoomCategoryRequest(
            name = name.trim(),
            price_per_hour = pricePerHour.coerceAtLeast(0),
            is_active = isActive,
            tv_size_inch = tvSizeInch,
            playstation_count = playstationCount,
            controller_count = controllerCount,
            seat_type = seatType.trim().ifBlank { null },
            description = description.trim().ifBlank { null },
            privacy_type = privacyType
        )

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            val handler: (AdminRoomCategory?, String?, String?) -> Unit = { category, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = category ?: _state.value.editing,
                    notice = if (error == null) message ?: "Kategori disimpan." else null,
                    error = error
                )

                if (error == null) {
                    load()

                    category?.takeIf { it.id != 0 }?.let { saved ->
                        _state.value = _state.value.copy(facilityCategory = saved)
                        loadFacilities(saved.id)
                    }
                }
            }

            if (editing.id == 0) {
                repository.create(request, handler)
            } else {
                repository.update(editing.id, request, handler)
            }
        }
    }

    /** Hapus kategori = nonaktifkan (server menolak hapus permanen). */
    fun delete(id: Int) {
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.delete(id) { category, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = null,
                    facilityCategory = null,
                    notice = if (error == null) message ?: "Kategori dinonaktifkan." else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    fun addFacility(name: String, description: String, isActive: Boolean) {
        val category = _state.value.facilityCategory ?: _state.value.editing ?: return
        if (_state.value.busy) return

        if (name.isBlank()) {
            _state.value = _state.value.copy(error = "Nama fasilitas wajib diisi.")
            return
        }

        val request = AdminRoomFacilityRequest(
            name = name.trim(),
            description = description.trim().ifBlank { null },
            is_active = isActive
        )

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.createFacility(category.id, request) { message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    notice = if (error == null) message ?: "Fasilitas ditambahkan." else null,
                    error = error
                )

                if (error == null) {
                    loadFacilities(category.id)
                    load()
                }
            }
        }
    }

    fun updateFacility(
        facilityId: Int,
        name: String,
        description: String,
        isActive: Boolean
    ) {
        val category = _state.value.facilityCategory ?: _state.value.editing ?: return
        if (_state.value.busy) return

        if (name.isBlank()) {
            _state.value = _state.value.copy(error = "Nama fasilitas wajib diisi.")
            return
        }

        val request = AdminRoomFacilityRequest(
            name = name.trim(),
            description = description.trim().ifBlank { null },
            is_active = isActive
        )

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.updateFacility(category.id, facilityId, request) { message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    notice = if (error == null) message ?: "Fasilitas diperbarui." else null,
                    error = error
                )

                if (error == null) loadFacilities(category.id)
            }
        }
    }

    fun deleteFacility(facilityId: Int) {
        val category = _state.value.facilityCategory ?: _state.value.editing ?: return
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.deleteFacility(category.id, facilityId) { message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    notice = if (error == null) message ?: "Fasilitas dihapus." else null,
                    error = error
                )

                if (error == null) {
                    loadFacilities(category.id)
                    load()
                }
            }
        }
    }

    fun moveFacility(facilityId: Int, direction: String) {
        val category = _state.value.facilityCategory ?: _state.value.editing ?: return
        val current = _state.value.facilities
        if (_state.value.busy || current.isEmpty()) return

        val index = current.indexOfFirst { it.id == facilityId }
        if (index < 0) return

        val target = if (direction == "up") index - 1 else index + 1
        if (target < 0 || target >= current.size) return

        val reordered = current.toMutableList().apply {
            val moved = removeAt(index)
            add(target, moved)
        }

        _state.value = _state.value.copy(
            busy = true,
            error = null,
            notice = null,
            facilities = reordered.mapIndexed { position, facility -> facility.copy(sort_order = position) }
        )

        viewModelScope.launch {
            repository.reorderFacilities(category.id, reordered.map { it.id }) { message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    notice = if (error == null) message ?: "Urutan fasilitas disimpan." else null,
                    error = error
                )

                loadFacilities(category.id)
            }
        }
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(error = null, notice = null)
    }

    private fun load() {
        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.list { categories, error ->
                _state.value = _state.value.copy(
                    loading = false,
                    // Jaringan putus tidak mengosongkan daftar yang sudah tampil.
                    categories = keepLoaded(_state.value.categories, categories.orEmpty(), error),
                    error = error
                )
            }
        }
    }

    private fun loadFacilities(categoryId: Int) {
        viewModelScope.launch {
            repository.facilities(categoryId) { facilities, error ->
                _state.value = _state.value.copy(
                    facilities = facilities ?: _state.value.facilities,
                    error = error
                )
            }
        }
    }
}
