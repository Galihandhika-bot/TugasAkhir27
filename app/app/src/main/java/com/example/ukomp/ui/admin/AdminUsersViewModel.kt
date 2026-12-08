package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminBranchRepository
import com.example.ukomp.data.admin.AdminBranchSummary
import com.example.ukomp.data.admin.AdminUserDetail
import com.example.ukomp.data.admin.AdminUserRepository
import com.example.ukomp.data.admin.AdminUserSummary
import com.example.ukomp.data.admin.keepLoaded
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
    /** Draf peran/cabang staf pada layar detail (hanya untuk akun admin). */
    val staffRole: String = "admin",
    val staffBranchId: Int? = null,
    val savingStaff: Boolean = false,
    /** Verifikasi ulang untuk perubahan peran yang menyentuh super admin. */
    val staffPassword: String = "",
    val staffCode: String = "",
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
                    staffRole = user?.role ?: _state.value.staffRole,
                    staffBranchId = user?.branch_id,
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

    fun setStaffRole(role: String) {
        _state.value = _state.value.copy(
            staffRole = role,
            // Super admin tidak punya cabang; pilihan cabang dibuang supaya tidak terkirim.
            staffBranchId = if (role == "super_admin") null else _state.value.staffBranchId,
            error = null
        )
    }

    fun setStaffBranch(branchId: Int) {
        _state.value = _state.value.copy(staffBranchId = branchId, error = null)
    }

    fun setStaffPassword(value: String) {
        _state.value = _state.value.copy(staffPassword = value, error = null)
    }

    fun setStaffCode(value: String) {
        _state.value = _state.value.copy(staffCode = value, error = null)
    }

    /** Simpan peran/cabang staf lewat `PATCH /admin/staff/{user}` (aturan server yang menilai). */
    fun saveStaff() {
        val user = _state.value.editing ?: return
        if (_state.value.savingStaff) return

        val role = _state.value.staffRole
        val branchId = _state.value.staffBranchId

        if (role == "admin" && branchId == null) {
            _state.value = _state.value.copy(error = "Pilih cabang untuk admin cabang.")
            return
        }

        // Naik/turun peran super admin = login ulang (kata sandi + kode 2FA).
        val touchesSuperAdmin = role != user.role && (role == "super_admin" || user.role == "super_admin")
        if (touchesSuperAdmin && (_state.value.staffPassword.isBlank() || _state.value.staffCode.isBlank())) {
            _state.value = _state.value.copy(
                error = "Perubahan peran super admin perlu login ulang: isi kata sandi dan kode Google Authenticator Anda."
            )
            return
        }

        _state.value = _state.value.copy(savingStaff = true, error = null, notice = null)

        viewModelScope.launch {
            repository.updateStaff(
                id = user.id,
                role = role,
                branchId = if (role == "super_admin") null else branchId,
                password = _state.value.staffPassword.takeIf { touchesSuperAdmin },
                code = _state.value.staffCode.takeIf { touchesSuperAdmin }
            ) { _, message, error ->
                _state.value = _state.value.copy(
                    savingStaff = false,
                    staffPassword = if (error == null) "" else _state.value.staffPassword,
                    staffCode = if (error == null) "" else _state.value.staffCode,
                    notice = if (error == null) message ?: "Peran staf diperbarui." else null,
                    error = error
                )

                if (error == null) {
                    load()
                    // Muat ulang detail supaya riwayat booking dan cabang ikut segar.
                    openDetail(user.id)
                }
            }
        }
    }

    fun resetTwoFactor() {        val user = _state.value.editing ?: return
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
                    // Jaringan putus tidak mengosongkan daftar yang sudah tampil.
                    users = keepLoaded(_state.value.users, users.orEmpty(), error),
                    error = error
                )
            }
        }
    }
}
