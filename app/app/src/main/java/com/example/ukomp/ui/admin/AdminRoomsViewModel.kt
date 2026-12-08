package com.example.ukomp.ui.admin

import android.app.Application
import android.net.Uri
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminRoom
import com.example.ukomp.data.admin.AdminRoomCategoryRef
import com.example.ukomp.data.admin.AdminRoomRepository
import com.example.ukomp.data.admin.AdminRoomRequest
import com.example.ukomp.data.admin.keepLoaded
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminRoomsUiState(
    val loading: Boolean = false,
    val rooms: List<AdminRoom> = emptyList(),
    /** Pencarian nama/tipe room dan filter status (paritas halaman web). */
    val query: String = "",
    val statusFilter: String = "",
    val error: String? = null,
    val notice: String? = null,
    /** null = daftar; otherwise editor untuk room ini (id 0 = room baru). */
    val editing: AdminRoom? = null,
    /** Foto yang dipilih sebelum room disimpan (room baru belum punya id). */
    val pendingPhotos: List<Uri> = emptyList(),
    val categories: List<AdminRoomCategoryRef> = emptyList(),
    val busy: Boolean = false
)

class AdminRoomsViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminRoomRepository(app)

    private val _state = MutableStateFlow(AdminRoomsUiState())

    val state = _state.asStateFlow()

    init {
        load()
    }

    fun refresh() {
        if (_state.value.loading) return

        load()
    }

    fun setQuery(query: String) {
        if (query == _state.value.query) return

        _state.value = _state.value.copy(query = query)
        load()
    }

    fun setStatus(status: String) {
        if (status == _state.value.statusFilter) return

        _state.value = _state.value.copy(statusFilter = status)
        load()
    }

    fun openCreate() {
        _state.value = _state.value.copy(
            editing = AdminRoom(),
            pendingPhotos = emptyList(),
            error = null,
            notice = null
        )
        loadCategories()
    }

    fun openEdit(id: Int) {
        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.detail(id) { room, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = room ?: _state.value.editing,
                    error = if (room == null) error ?: "Detail room gagal dimuat." else null
                )
            }
        }
        loadCategories()
    }

    fun closeEditor() {
        _state.value = _state.value.copy(editing = null, pendingPhotos = emptyList(), error = null)
    }

    fun save(
        name: String,
        categoryId: Int?,
        pricePerHour: Long,
        quantity: Int,
        status: String,
        isClosed: Boolean
    ) {
        val editing = _state.value.editing ?: return
        if (_state.value.busy) return

        if (name.isBlank()) {
            _state.value = _state.value.copy(error = "Nama room wajib diisi.")
            return
        }

        if (pricePerHour <= 0) {
            _state.value = _state.value.copy(error = "Harga per jam harus lebih dari 0.")
            return
        }

        val request = AdminRoomRequest(
            name = name.trim(),
            room_category_id = categoryId,
            price_per_hour = pricePerHour,
            quantity = quantity.coerceAtLeast(0),
            status = status,
            is_closed = isClosed
        )

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            val handler: (AdminRoom?, String?, String?) -> Unit = { room, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = room ?: _state.value.editing,
                    notice = if (error == null) message ?: "Room disimpan." else null,
                    error = error
                )

                if (error == null) load()
            }

            if (editing.id == 0) {
                // Room baru: foto yang sudah dipilih diunggah setelah room punya id,
                // supaya foto tidak hilang karena harus menyimpan dua kali.
                repository.create(request) { room, message, error ->
                    if (error != null || room == null) {
                        handler(room, message, error)
                        return@create
                    }

                    val pending = _state.value.pendingPhotos

                    if (pending.isEmpty()) {
                        handler(room, message, null)
                        return@create
                    }

                    repository.uploadPhotos(room.id, pending) { _, photoMessage, photoError ->
                        _state.value = _state.value.copy(pendingPhotos = emptyList())
                        handler(
                            room,
                            when {
                                photoError != null -> "Room disimpan, tetapi foto gagal diunggah."
                                photoMessage != null -> "Room disimpan. ${photoMessage}"
                                else -> "Room disimpan. ${pending.size} foto diunggah."
                            },
                            photoError
                        )
                    }
                }
            } else {
                repository.update(editing.id, request, handler)
            }
        }
    }

    fun delete(id: Int) {
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.delete(id) { message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = if (error == null) null else _state.value.editing,
                    notice = if (error == null) message ?: "Room dihapus." else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    fun uploadPhotos(uris: List<Uri>) {
        val editing = _state.value.editing ?: return

        // Room baru: foto ditampung dulu dan diunggah otomatis setelah disimpan.
        if (editing.id == 0) {
            if (uris.isEmpty()) return

            _state.value = _state.value.copy(
                pendingPhotos = _state.value.pendingPhotos + uris,
                error = null,
                notice = null
            )
            return
        }

        if (uris.isEmpty() || _state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.uploadPhotos(editing.id, uris) { data, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = data?.let { editing.copy(photos = it.photos, cover_url = it.cover_url) } ?: _state.value.editing,
                    notice = if (error == null) message ?: "Foto diunggah." else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    fun removePendingPhoto(uri: Uri) {
        _state.value = _state.value.copy(
            pendingPhotos = _state.value.pendingPhotos.filterNot { it == uri },
            error = null
        )
    }

    fun setCover(photoId: Int) = photoAction { roomId, done ->
        repository.setCover(roomId, photoId) { data, message, error -> done(data, message, error) }
    }

    fun movePhoto(photoId: Int, direction: String) = photoAction { roomId, done ->
        repository.movePhoto(roomId, photoId, direction) { data, message, error -> done(data, message, error) }
    }

    fun deletePhoto(photoId: Int) = photoAction { roomId, done ->
        repository.deletePhoto(roomId, photoId) { data, message, error -> done(data, message, error) }
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(error = null, notice = null)
    }

    private fun photoAction(
        run: (Int, (com.example.ukomp.data.admin.AdminRoomPhotoData?, String?, String?) -> Unit) -> Unit
    ) {
        val editing = _state.value.editing ?: return
        if (editing.id == 0 || _state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            run(editing.id) { data, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = data?.let { editing.copy(photos = it.photos, cover_url = it.cover_url) } ?: _state.value.editing,
                    notice = if (error == null) message else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    private fun load() {
        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.list(
                query = _state.value.query,
                status = _state.value.statusFilter
            ) { rooms, _, _, _, error ->
                _state.value = _state.value.copy(
                    loading = false,
                    rooms = keepLoaded(_state.value.rooms, rooms, error),
                    error = error
                )
            }
        }
    }

    private fun loadCategories() {
        if (_state.value.categories.isNotEmpty()) return

        viewModelScope.launch {
            repository.categories { categories, _ ->
                if (categories != null) {
                    _state.value = _state.value.copy(categories = categories)
                }
            }
        }
    }
}
