package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminBranchRepository
import com.example.ukomp.data.admin.AdminBranchSummary
import com.example.ukomp.data.admin.AdminClosure
import com.example.ukomp.data.admin.AdminClosureRepository
import com.example.ukomp.data.admin.AdminClosureRequest
import com.example.ukomp.data.admin.keepLoaded
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

/** Tanggal hari ini dalam format `YYYY-MM-DD` (tanpa `java.time`, minSdk 24). */
internal fun todayIsoDate(): String =
    SimpleDateFormat("yyyy-MM-dd", Locale.US).format(Date())

/** Isian form tanggal tutup; `branchId` null = cabang aktif, 0 = semua cabang. */
data class AdminClosureForm(
    val date: String = todayIsoDate(),
    val branchId: Int? = null,
    val reason: String = ""
)

data class AdminClosuresUiState(
    val loading: Boolean = false,
    val closures: List<AdminClosure> = emptyList(),
    /** Cabang yang bisa dipilih (super admin); admin cabang hanya punya satu. */
    val branches: List<AdminBranchSummary> = emptyList(),
    val error: String? = null,
    val notice: String? = null,
    /** null = daftar; selain itu form tambah terbuka. */
    val form: AdminClosureForm? = null,
    val busy: Boolean = false
) {
    /** Urutan tampil: tanggal terdekat dulu. */
    val sorted: List<AdminClosure>
        get() = closures.sortedBy { it.date ?: "" }

    /**
     * Label cakupan penutupan.
     *
     * Dulu labelnya nama room ("Seluruh cabang" bila tanpa room). Sekarang hari tutup
     * selalu per cabang, jadi yang ditampilkan nama cabangnya.
     */
    fun scopeLabel(closure: AdminClosure): String =
        closure.branch_name?.takeIf { it.isNotBlank() }
            ?: closure.room_name?.takeIf { it.isNotBlank() }
            ?: "Cabang aktif"
}

/**
 * Tanggal tutup (B4) — paritas halaman web `admin/closures`.
 *
 * Booking pada tanggal ini ditolak server; aplikasi tidak menduplikasi aturan
 * tersebut, hanya mengirim tanggal + cabang + alasan. Pemilik produk meminta
 * penutupan dipilih **per cabang** (semua cabang / satu cabang), bukan per room,
 * karena itulah yang dipakai pelanggan saat melihat Beranda.
 */
class AdminClosuresViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminClosureRepository(app)
    private val branchRepository = AdminBranchRepository(app)

    private val _state = MutableStateFlow(AdminClosuresUiState())

    val state = _state.asStateFlow()

    init {
        load()
    }

    fun refresh() {
        if (_state.value.loading) return

        load()
    }

    /** Super admin: cabang untuk pilihan pada form. */
    fun loadBranches() {
        if (_state.value.branches.isNotEmpty()) return

        viewModelScope.launch {
            repository.branches { branches, _ ->
                if (branches != null) {
                    _state.value = _state.value.copy(branches = branches.filter { it.is_active })
                }
            }
        }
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

    /** `null` = cabang aktif, `0` = semua cabang, selain itu id cabang. */
    fun setBranch(branchId: Int?) {
        val form = _state.value.form ?: return

        _state.value = _state.value.copy(form = form.copy(branchId = branchId), error = null)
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
            branch_id = form.branchId,
            room_id = null,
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
                    closures = keepLoaded(_state.value.closures, closures.orEmpty(), error),
                    error = error
                )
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
