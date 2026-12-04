package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminBranchRepository
import com.example.ukomp.data.admin.AdminBranchSummary
import com.example.ukomp.data.admin.AdminUserDetail
import com.example.ukomp.data.admin.AdminUserRepository
import com.example.ukomp.data.admin.AdminUserSummary
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminUsersUiState(
    val loading: Boolean = false,
    val users: List<AdminUserSummary> = emptyList(),
    val query: String = "",
    val error: String? = null,
    val notice: String? = null,
    /** null = daftar; otherwise detail pengguna. */
    val editing: AdminUserDetail? = null,
    val busy: Boolean = false,
    val branches: List<AdminBranchSummary> = emptyList(),
    val creating: Boolean = false,
    val createName: String = "",
    val createEmail: String = "",
    val createRole: String = "admin",
    val createBranchId: Int? = null,
    val savingCreate: Boolean = false,
    /** Kata sandi sementara dari server, hanya tampil sekali. */
    val createdPassword: String? = null
)

/**
 * Pengguna (G5): daftar + pencarian, detail, ubah peran/status, hapus.
 *
 * Aturan "tidak boleh menyentuh diri sendiri" dan "admin cabang hanya pelanggan"
 * ditegakkan server; aplikasi hanya menampilkan pesannya.
 */
class AdminUsersViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminUserRepository(app)

    private val branchRepository = AdminBranchRepository(app)

    private val _state = MutableStateFlow(AdminUsersUiState())

    val state = _state.asStateFlow()

    init {
        load()
        loadBranches()
    }

    fun refresh() {
        if (_state.value.loading) return

        load()
    }

    fun setQuery(query: String) {
        _state.value = _state.value.copy(query = query)
        load()
    }

    fun openDetail(id: Int) {
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.detail(id) { user, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = user ?: _state.value.editing,
                    error = error
                )
            }
        }
    }

    fun closeDetail() {
        _state.value = _state.value.copy(editing = null, error = null)
    }

    fun setRole(role: String) {
        val user = _state.value.editing ?: return
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.updateRole(user.id, role) { updated, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = updated ?: _state.value.editing,
                    notice = if (error == null) message ?: "Peran diperbarui." else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    fun setStatus(status: String) {
        val user = _state.value.editing ?: return
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.updateStatus(user.id, status) { updated, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    editing = updated ?: _state.value.editing,
                    notice = if (error == null) message ?: "Status diperbarui." else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    fun resetTwoFactor() {
        val user = _state.value.editing ?: return
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.resetTwoFactor(user.id) { message, error ->
                _state.value = _state.value.copy(busy = false, notice = message, error = error)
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
                    notice = if (error == null) message ?: "Pengguna dihapus." else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(error = null, notice = null)
    }

    fun openCreate() {
        _state.value = _state.value.copy(
            creating = true,
            createName = "",
            createEmail = "",
            createRole = "admin",
            createBranchId = null,
            error = null,
            notice = null
        )
    }

    fun closeCreate() {
        _state.value = _state.value.copy(
            creating = false,
            createName = "",
            createEmail = "",
            createRole = "admin",
            createBranchId = null,
            savingCreate = false,
            error = null
        )
    }

    fun setCreateName(name: String) {
        _state.value = _state.value.copy(createName = name)
    }

    fun setCreateEmail(email: String) {
        _state.value = _state.value.copy(createEmail = email)
    }

    fun setCreateRole(role: String) {
        _state.value = _state.value.copy(
            createRole = role,
            createBranchId = if (role == "super_admin") null else _state.value.createBranchId
        )
    }

    fun setCreateBranch(branchId: Int) {
        _state.value = _state.value.copy(createBranchId = branchId)
    }

    fun saveCreate() {
        val current = _state.value
        if (current.savingCreate) return

        if (current.createName.isBlank() || current.createEmail.isBlank()) {
            _state.value = current.copy(error = "Nama dan email wajib diisi.")
            return
        }

        if (current.createRole == "admin" && current.createBranchId == null) {
            _state.value = current.copy(error = "Admin cabang wajib memilih cabang.")
            return
        }

        _state.value = current.copy(savingCreate = true, error = null, notice = null)

        viewModelScope.launch {
            repository.create(
                current.createName.trim(),
                current.createEmail.trim(),
                current.createRole,
                if (current.createRole == "super_admin") null else current.createBranchId
            ) { _, password, message, error ->
                _state.value = _state.value.copy(
                    savingCreate = false,
                    creating = error != null && _state.value.creating,
                    createdPassword = if (error == null) password else null,
                    notice = if (error == null) message else null,
                    error = error
                )

                if (error == null) load()
            }
        }
    }

    fun dismissCreatedPassword() {
        _state.value = _state.value.copy(createdPassword = null)
    }

    private fun loadBranches() {
        viewModelScope.launch {
            branchRepository.list { branches, _, _ ->
                _state.value = _state.value.copy(branches = branches ?: emptyList())
            }
        }
    }

    private fun load() {
        _state.value = _state.value.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.list(_state.value.query) { users, error ->
                _state.value = _state.value.copy(
                    loading = false,
                    users = users ?: emptyList(),
                    error = error
                )
            }
        }
    }
}
