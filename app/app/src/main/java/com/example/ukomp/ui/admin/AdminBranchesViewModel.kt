package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminBranchRepository
import com.example.ukomp.data.admin.AdminBranchRequest
import com.example.ukomp.data.admin.AdminBranchSummary
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminBranchesUiState(
    val loading: Boolean = false,
    val branches: List<AdminBranchSummary> = emptyList(),
    val activeBranchId: Int = 0,
    val busy: Boolean = false,
    val error: String? = null,
    val notice: String? = null,
    /** null = daftar; otherwise form tambah/ubah. */
    val editing: AdminBranchSummary? = null,
    val isNew: Boolean = false,
    val code: String = "",
    val name: String = "",
    val city: String = "",
    val address: String = "",
    val phone: String = "",
    val email: String = "",
    val isActive: Boolean = true
)

/**
 * Cabang (G5, super admin): daftar, tambah/ubah, nonaktifkan/hapus, email tes,
 * dan ganti cabang aktif.
 */
class AdminBranchesViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminBranchRepository(app)

    private val _state = MutableStateFlow(AdminBranchesUiState())

    val state = _state.asStateFlow()

    init {
        load()
    }

    fun refresh() {
        if (_state.value.loading) return

        load()
    }

    fun openNew() {
        _state.value = AdminBranchesUiState(
            branches = _state.value.branches,
            activeBranchId = _state.value.activeBranchId,
            editing = AdminBranchSummary(),
            isNew = true
        )
    }

    fun openEdit(branch: AdminBranchSummary) {
        _state.value = _state.value.copy(
            editing = branch,
            isNew = false,
            code = branch.code,
            name = branch.name,
            city = branch.city.orEmpty(),
            address = branch.address.orEmpty(),
            phone = branch.phone.orEmpty(),
            email = branch.email.orEmpty(),
            isActive = branch.is_active,
            error = null,
            notice = null
        )
    }

    fun closeEditor() {
        _state.value = _state.value.copy(editing = null, isNew = false, error = null)
    }

    fun setCode(value: String) {
        _state.value = _state.value.copy(code = value.uppercase().take(20))
    }

    fun setName(value: String) {
        _state.value = _state.value.copy(name = value)
    }

    fun setCity(value: String) {
        _state.value = _state.value.copy(city = value)
    }

    fun setAddress(value: String) {
        _state.value = _state.value.copy(address = value)
    }

    fun setPhone(value: String) {
        _state.value = _state.value.copy(phone = value)
    }

    fun setEmail(value: String) {
        _state.value = _state.value.copy(email = value)
    }

    fun setActive(value: Boolean) {
        _state.value = _state.value.copy(isActive = value)
    }

    fun save() {
        val state = _state.value
        if (state.busy) return

        _state.value = state.copy(busy = true, error = null, notice = null)

        val body = AdminBranchRequest(
            code = state.code.trim(),
            name = state.name.trim(),
            city = state.city.trim().ifBlank { null },
            address = state.address.trim().ifBlank { null },
            phone = state.phone.trim().ifBlank { null },
            email = state.email.trim().ifBlank { null },
            is_active = state.isActive
        )

        viewModelScope.launch {
            repository.save(if (state.isNew) null else state.editing?.id, body) { saved, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = if (error == null) null else _state.value.editing,
                    notice = if (error == null) message ?: "Cabang disimpan." else null,
                    error = error
                )

                if (error == null && saved != null) load()
            }
        }
    }

    fun delete(branch: AdminBranchSummary) {
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.delete(branch.id) { message, deactivated, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    notice = if (error == null) {
                        message ?: if (deactivated == true) "Cabang dinonaktifkan." else "Cabang dihapus."
                    } else {
                        null
                    },
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    fun testEmail(branch: AdminBranchSummary) {
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.testEmail(branch.id) { message, error ->
                _state.value = _state.value.copy(busy = false, notice = message, error = error)
            }
        }
    }

    /**
     * Ganti cabang = login ulang. Kata sandi dan kode 2FA wajib ikut, kalau tidak
     * server menolak dengan pesan verifikasi.
     */
    fun switchTo(
        branchId: Int,
        password: String,
        code: String,
        onDone: ((Int) -> Unit)? = null
    ) {
        if (_state.value.busy) return

        if (password.isBlank() || code.isBlank()) {
            _state.value = _state.value.copy(
                error = "Ganti cabang perlu login ulang: isi kata sandi dan kode Google Authenticator."
            )
            return
        }

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.switch(branchId, password, code) { newId, message, error ->
                if (error != null) {
                    _state.value = _state.value.copy(busy = false, error = error, notice = null)
                    return@switch
                }

                val resolved = newId ?: _state.value.activeBranchId

                _state.value = _state.value.copy(
                    busy = false,
                    activeBranchId = resolved,
                    notice = message,
                    error = null
                )

                onDone?.invoke(resolved)
            }
        }
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(error = null, notice = null)
    }

    private fun load() {
        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.list { branches, activeId, error ->
                _state.value = _state.value.copy(
                    loading = false,
                    branches = branches ?: _state.value.branches,
                    activeBranchId = activeId ?: _state.value.activeBranchId,
                    error = error
                )
            }
        }
    }
}
