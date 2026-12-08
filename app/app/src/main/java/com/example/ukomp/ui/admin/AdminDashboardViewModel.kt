package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminDashboardData
import com.example.ukomp.data.admin.AdminDashboardRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminDashboardUiState(
    val loading: Boolean = false,
    val data: AdminDashboardData? = null,
    val error: String? = null,
    /** Kosong = hari ini. Format `YYYY-MM-DD` bila admin memilih tanggal lain. */
    val date: String = ""
)

/**
 * State ringkasan dashboard. Dimuat sekali saat tab dibuka, lalu bisa ditarik
 * ulang lewat tombol "Muat ulang".
 */
class AdminDashboardViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminDashboardRepository(app)

    private val _state = MutableStateFlow(AdminDashboardUiState())

    val state = _state.asStateFlow()

    init {
        load(null)
    }

    fun refresh() {
        if (_state.value.loading) return

        load(_state.value.date.ifBlank { null })
    }

    /** Pilih tanggal lain (null = hari ini). */
    fun selectDate(date: String?) {
        val normalized = date.orEmpty()

        if (normalized == _state.value.date) return

        _state.value = _state.value.copy(date = normalized)
        load(normalized.ifBlank { null })
    }

    fun dismissError() {
        _state.value = _state.value.copy(error = null)
    }

    private fun load(date: String?) {
        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.load(date = date) { data, error ->
                _state.value = when {
                    data != null -> _state.value.copy(loading = false, data = data, error = null)
                    // Tanpa data dan tanpa pesan = permintaan tidak sampai ke server
                    // (deliverAdmin tidak melaporkan kegagalan koneksi). Ringkasan
                    // terakhir dibiarkan tampil, tanpa kotak galat.
                    error == null -> _state.value.copy(loading = false)
                    else -> _state.value.copy(loading = false, error = error)
                }
            }
        }
    }
}
