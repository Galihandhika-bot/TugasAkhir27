package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminReportData
import com.example.ukomp.data.admin.AdminReportRepository
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.time.LocalDate

data class AdminReportsUiState(
    val loading: Boolean = false,
    val data: AdminReportData? = null,
    val startDate: String = LocalDate.now().withDayOfMonth(1).toString(),
    val endDate: String = LocalDate.now().toString(),
    val status: String? = null,
    val error: String? = null,
    val notice: String? = null,
    val exporting: Boolean = false
)

/**
 * Laporan (G5): ringkasan angka + export CSV/PDF.
 *
 * Semua perhitungan di server (`ReportSummary`); aplikasi hanya mengirim filter
 * dan menampilkan hasil, sehingga angka web & mobile selalu sama.
 */
class AdminReportsViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminReportRepository(app)

    private val _state = MutableStateFlow(AdminReportsUiState())

    val state = _state.asStateFlow()

    init {
        load()
    }

    fun refresh() {
        if (_state.value.loading) return

        load()
    }

    fun setStartDate(value: String) {
        _state.value = _state.value.copy(startDate = value.take(10))
        reloadIfComplete()
    }

    fun setEndDate(value: String) {
        _state.value = _state.value.copy(endDate = value.take(10))
        reloadIfComplete()
    }

    /** Tanggal baru dikirim ke server setelah 10 karakter (`YYYY-MM-DD`). */
    private fun reloadIfComplete() {
        val state = _state.value

        if (state.startDate.length == 10 && state.endDate.length == 10) {
            load()
        }
    }

    fun setStatus(status: String?) {
        _state.value = _state.value.copy(status = status)
        load()
    }

    fun exportCsv() = export { start, end, status, done ->
        repository.downloadCsv(start, end, status) { file, message, error -> done(file?.name, message, error) }
    }

    fun exportPdf() = export { start, end, status, done ->
        repository.downloadPdf(start, end, status) { file, message, error -> done(file?.name, message, error) }
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(error = null, notice = null)
    }

    private fun export(
        run: (String, String, String?, (String?, String?, String?) -> Unit) -> Unit
    ) {
        if (_state.value.exporting) return

        val state = _state.value
        _state.value = state.copy(exporting = true, error = null, notice = null)

        viewModelScope.launch {
            withContext(Dispatchers.IO) {
                run(state.startDate, state.endDate, state.status) { _, message, error ->
                    _state.value = _state.value.copy(
                        exporting = false,
                        notice = if (error == null) message else null,
                        error = error
                    )
                }
            }
        }
    }

    private fun load() {
        val state = _state.value
        _state.value = state.copy(loading = true, error = null)

        viewModelScope.launch {
            repository.summary(state.startDate, state.endDate, state.status) { data, error ->
                _state.value = _state.value.copy(loading = false, data = data ?: _state.value.data, error = error)
            }
        }
    }
}
