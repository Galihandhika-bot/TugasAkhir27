package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminAppSettings
import com.example.ukomp.data.admin.AdminSettingsRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminSettingsUiState(
    val loading: Boolean = false,
    val form: AdminAppSettings = AdminAppSettings(),
    val busy: Boolean = false,
    val error: String? = null,
    val notice: String? = null
)

/**
 * Pengaturan aplikasi (super admin) — paritas halaman web `admin/settings`.
 *
 * Nama usaha, kontak CS, dan dua teks kebijakan. Pajak/deposit/buffer sengaja
 * tidak ada (menunggu keputusan bisnis, lihat `docs/batasan-sistem.md`).
 */
class AdminSettingsViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminSettingsRepository(app)

    private val _state = MutableStateFlow(AdminSettingsUiState())

    val state = _state.asStateFlow()

    init {
        load()
    }

    fun refresh() {
        if (_state.value.loading || _state.value.busy) return

        load()
    }

    fun setName(value: String) = update { it.copy(business_name = value) }

    fun setPhone(value: String) = update { it.copy(contact_phone = value) }

    fun setEmail(value: String) = update { it.copy(contact_email = value) }

    fun setCancellationPolicy(value: String) = update { it.copy(cancellation_policy = value) }

    fun setCheckinPolicy(value: String) = update { it.copy(checkin_policy = value) }

    fun save() {
        if (_state.value.busy) return

        val form = _state.value.form

        if (form.business_name.isBlank()) {
            _state.value = _state.value.copy(error = "Nama usaha wajib diisi.")
            return
        }

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.save(form) { saved, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    form = saved ?: _state.value.form,
                    notice = if (error == null) message ?: "Pengaturan aplikasi disimpan." else null,
                    error = error
                )
            }
        }
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(error = null, notice = null)
    }

    private fun update(transform: (AdminAppSettings) -> AdminAppSettings) {
        _state.value = _state.value.copy(form = transform(_state.value.form), error = null)
    }

    private fun load() {
        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.load { settings, error ->
                _state.value = _state.value.copy(
                    loading = false,
                    form = settings ?: _state.value.form,
                    error = error
                )
            }
        }
    }
}
