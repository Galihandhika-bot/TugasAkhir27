package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminClosure
import com.example.ukomp.data.admin.AdminClosureRepository
import com.example.ukomp.data.admin.AdminClosureRequest
import com.example.ukomp.data.admin.AdminRoom
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

/** Tanggal hari ini dalam format `YYYY-MM-DD` (tanpa `java.time`, minSdk 24). */
internal fun todayIsoDate(): String =
    SimpleDateFormat("yyyy-MM-dd", Locale.US).format(Date())

/** Isian form tanggal tutup; `roomId` null = seluruh cabang tutup. */
data class AdminClosureForm(
    val date: String = todayIsoDate(),
    val roomId: Int? = null,
    val reason: String = ""
)

data class AdminClosuresUiState(
    val loading: Boolean = false,
    val closures: List<AdminClosure> = emptyList(),
    val rooms: List<AdminRoom> = emptyList(),
    val error: String? = null,
    val notice: String? = null,
    /** null = daftar; selain itu form tambah terbuka. */
    val form: AdminClosureForm? = null,
    val busy: Boolean = false
) {
    /** Urutan tampil: tanggal terdekat dulu. */
    val sorted: List<AdminClosure>
        get() = closures.sortedBy { it.date ?: "" }

    fun roomLabel(closure: AdminClosure): String =
        closure.room_name?.takeIf { it.isNotBlank() } ?: "Seluruh cabang"
}

/**
 * Tanggal tutup (B4) — paritas halaman web `admin/closures`.
 *
 * Booking pada tanggal ini ditolak server; aplikasi tidak menduplikasi aturan
 * tersebut, hanya mengirim tanggal + room + alasan.
 */
class AdminClosuresViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminClosureRepository(app)

    private val _state = MutableStateFlow(AdminClosuresUiState())

    val state = _state.asStateFlow()

    init {
        load()
        loadRooms()
    }

    fun refresh() {
        if (_state.value.loading) return

        load()
        loadRooms()
    }

    fun openForm() {
        _state.value = _state.value.copy(form = AdminClosureForm(), error = null, notice = null)
    }

    fun closeForm() {
        _state.value = _state.value.copy(form = null, error = null)
    }

    fun setDate(value: String) {
        val form = _state.value.form ?: return

        _state.value = _state.value.copy(form = form.copy(date = value), error = null)
    }

    fun setRoom(roomId: Int?) {
        val form = _state.value.form ?: return

        _state.value = _state.value.copy(form = form.copy(roomId = roomId), error = null)
    }

    fun setReason(value: String) {
        val form = _state.value.form ?: return

        _state.value = _state.value.copy(form = form.copy(reason = value), error = null)
    }

    fun save() {
        val form = _state.value.form ?: return
        if (_state.value.busy) return

        val date = normalizeDate(form.date)
        if (date == null) {
            _state.value = _state.value.copy(error = "Tanggal harus dalam format YYYY-MM-DD.")
            return
        }

        val request = AdminClosureRequest(
            date = date,
            room_id = form.roomId,
            reason = form.reason.trim().ifBlank { null }
        )

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.create(request) { closure, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    form = if (error == null) null else _state.value.form,
                    notice = if (error == null) message ?: "Tanggal tutup ditambahkan." else null,
                    error = error
                )

                if (error == null && closure != null) load()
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
                    notice = if (error == null) message ?: "Tanggal tutup dihapus." else null,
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
            repository.list(month = null) { closures, error ->
                _state.value = _state.value.copy(
                    loading = false,
                    closures = closures ?: emptyList(),
                    error = error
                )
            }
        }
    }

    private fun loadRooms() {
        viewModelScope.launch {
            repository.rooms { rooms, _ ->
                if (rooms != null) {
                    _state.value = _state.value.copy(rooms = rooms)
                }
            }
        }
    }

    /**
     * `2026-12-24` / `24-12-2026` / `20261224` → `2026-12-24`;
     * null bila bukan tanggal yang benar-benar ada (mis. 31-02-2026).
     */
    private fun normalizeDate(value: String): String? {
        val digits = value.filter(Char::isDigit)

        val candidate = when {
            digits.length != 8 -> return null
            value.trim().indexOf('-') == 4 -> "%s-%s-%s".format(
                digits.take(4), digits.substring(4, 6), digits.takeLast(2)
            )
            value.contains('-') -> "%s-%s-%s".format(
                digits.takeLast(4), digits.substring(2, 4), digits.take(2)
            )
            else -> "%s-%s-%s".format(
                digits.take(4), digits.substring(4, 6), digits.takeLast(2)
            )
        }

        val format = SimpleDateFormat("yyyy-MM-dd", Locale.US).apply { isLenient = false }

        return runCatching { format.parse(candidate)?.let { format.format(it) } }.getOrNull()
    }
}
