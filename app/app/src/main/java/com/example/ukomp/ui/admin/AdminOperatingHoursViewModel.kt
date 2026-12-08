package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminOperatingHour
import com.example.ukomp.data.admin.AdminOperatingHourRepository
import com.example.ukomp.data.admin.AdminOperatingHourRequest
import com.example.ukomp.data.admin.keepLoaded
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminOperatingHoursUiState(
    val loading: Boolean = false,
    val hours: List<AdminOperatingHour> = emptyList(),
    val dayNames: Map<Int, String> = defaultDayNames,
    val error: String? = null,
    val notice: String? = null,
    /** null = daftar; otherwise editor untuk hari ini (id 0 = hari belum diatur). */
    val editing: AdminOperatingHour? = null,
    val busy: Boolean = false
) {
    /** Jam untuk satu hari, atau null bila belum diatur. */
    fun hourFor(day: Int): AdminOperatingHour? = hours.firstOrNull { it.day_of_week == day }

    val configuredCount: Int get() = hours.size
}

val defaultDayNames: Map<Int, String> = mapOf(
    0 to "Minggu",
    1 to "Senin",
    2 to "Selasa",
    3 to "Rabu",
    4 to "Kamis",
    5 to "Jumat",
    6 to "Sabtu"
)

/**
 * Jam operasional (G5): tujuh hari, tambah/ubah/hapus.
 *
 * Hari tutup tidak menyimpan jam; menghapus baris berarti booking pada hari itu
 * ditolak sampai diatur lagi (aturan server, sama dengan web).
 */
class AdminOperatingHoursViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminOperatingHourRepository(app)

    private val _state = MutableStateFlow(AdminOperatingHoursUiState())

    val state = _state.asStateFlow()

    init {
        load()
    }

    fun refresh() {
        if (_state.value.loading) return

        load()
    }

    fun openEdit(day: Int) {
        val existing = _state.value.hourFor(day)

        _state.value = _state.value.copy(
            editing = existing ?: AdminOperatingHour(
                day_of_week = day,
                day_name = _state.value.dayNames[day] ?: "",
                open_time = "10:00",
                close_time = "22:00",
                is_open = true
            ),
            error = null,
            notice = null
        )
    }

    fun closeEditor() {
        _state.value = _state.value.copy(editing = null, error = null)
    }

    fun save(isOpen: Boolean, openTime: String, closeTime: String) {
        val editing = _state.value.editing ?: return
        if (_state.value.busy) return

        val open = normalizeTime(openTime)
        val close = normalizeTime(closeTime)

        if (isOpen && open == null) {
            _state.value = _state.value.copy(error = "Jam buka harus dalam format HH:mm.")
            return
        }

        if (isOpen && close == null) {
            _state.value = _state.value.copy(error = "Jam tutup harus dalam format HH:mm.")
            return
        }

        if (isOpen && close!! <= open!!) {
            _state.value = _state.value.copy(error = "Jam tutup harus lebih besar dari jam buka.")
            return
        }

        val request = AdminOperatingHourRequest(
            day_of_week = editing.day_of_week,
            open_time = if (isOpen) open else null,
            close_time = if (isOpen) close else null,
            is_open = isOpen
        )

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            val handler: (AdminOperatingHour?, String?, String?) -> Unit = { hour, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = hour ?: _state.value.editing,
                    notice = if (error == null) message ?: "Jam operasional disimpan." else null,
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
            repository.delete(id) { message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = null,
                    notice = if (error == null) message ?: "Jam operasional dihapus." else null,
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
            repository.list { hours, dayNames, error ->
                _state.value = _state.value.copy(
                    loading = false,
                    hours = keepLoaded(_state.value.hours, hours.orEmpty(), error),
                    dayNames = dayNames
                        ?.mapIndexed { index, value -> index to value }
                        ?.toMap()
                        ?: _state.value.dayNames,
                    error = error
                )
            }
        }
    }

    /** `9:00` / `0900` / `10:00:00` → `10:00`; null bila tidak bisa dibaca. */
    private fun normalizeTime(value: String): String? {
        val digits = value.filter(Char::isDigit).take(4)

        if (digits.length == 4) {
            val hour = digits.take(2).toIntOrNull() ?: return null
            val minute = digits.takeLast(2).toIntOrNull() ?: return null

            return if (hour in 0..23 && minute in 0..59) "%02d:%02d".format(hour, minute) else null
        }

        if (digits.length == 3) {
            val hour = digits.take(1).toIntOrNull() ?: return null
            val minute = digits.takeLast(2).toIntOrNull() ?: return null

            return if (minute in 0..59) "%02d:%02d".format(hour, minute) else null
        }

        return when {
            digits.length == 1 -> "%02d:00".format(digits.toInt())
            digits.length == 2 -> "%02d:00".format(digits.toInt())
            else -> null
        }
    }
}
