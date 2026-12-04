package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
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
    val busy: Boolean = false
)

/**
 * Pengguna (G5): daftar + pencarian, detail, ubah peran/status, hapus.
 *
 * Aturan "tidak boleh menyentuh diri sendiri" dan "admin cabang hanya pelanggan"
 * ditegakkan server; aplikasi hanya menampilkan pesannya.
 */
class AdminUsersViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminUserRepository(app)

    private val _state = MutableStateFlow(AdminUsersUiState())

    val state = _state.asStateFlow()

    init {
        load()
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
