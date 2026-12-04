package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminTicket
import com.example.ukomp.data.admin.AdminTicketRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminTicketsUiState(
    val loading: Boolean = false,
    val loadingMore: Boolean = false,
    val tickets: List<AdminTicket> = emptyList(),
    val page: Int = 1,
    val lastPage: Int = 1,
    val total: Int = 0,
    /** Kosong = semua tahap; nilai lain: ready/playing/done. */
    val stage: String = "",
    val error: String? = null,
    val notice: String? = null,
    val selected: AdminTicket? = null,
    val detailLoading: Boolean = false,
    val busy: Boolean = false
) {
    val hasMore: Boolean get() = page < lastPage
}

/**
 * Daftar tiket + check-out. Sesi yang jamnya habis sudah ditutup server saat
 * daftar dimuat (AutoCheckOut), jadi status di layar selalu terbaru.
 */
class AdminTicketsViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminTicketRepository(app)

    private val _state = MutableStateFlow(AdminTicketsUiState())

    val state = _state.asStateFlow()

    init {
        load(page = 1)
    }

    fun refresh() {
        if (_state.value.loading) return

        load(page = 1)
    }

    fun setStage(stage: String) {
        if (stage == _state.value.stage) return

        _state.value = _state.value.copy(stage = stage, selected = null)
        load(page = 1)
    }

    fun loadMore() {
        val current = _state.value

        if (!current.hasMore || current.loading || current.loadingMore) return

        load(page = current.page + 1, append = true)
    }

    fun openDetail(id: Int) {
        _state.value = _state.value.copy(detailLoading = true, error = null, notice = null)

        viewModelScope.launch {
            repository.detail(id) { ticket, error ->
                _state.value = if (ticket != null) {
                    _state.value.copy(detailLoading = false, selected = ticket)
                } else {
                    _state.value.copy(detailLoading = false, error = error ?: "Detail tiket gagal dimuat.")
                }
            }
        }
    }

    fun closeDetail() {
        _state.value = _state.value.copy(selected = null, detailLoading = false)
    }

    fun checkOut() {
        val ticket = _state.value.selected ?: return
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.checkOut(ticket.id) { message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    notice = if (error == null) message ?: "Check-out berhasil." else null,
                    error = error
                )

                if (error == null) {
                    openDetail(ticket.id)
                    load(page = 1)
                }
            }
        }
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(error = null, notice = null)
    }

    private fun load(page: Int, append: Boolean = false) {
        _state.value = _state.value.copy(
            loading = !append,
            loadingMore = append,
            error = null
        )

        viewModelScope.launch {
            repository.list(stage = _state.value.stage, page = page) { tickets, currentPage, lastPage, total, error ->
                if (error != null) {
                    _state.value = _state.value.copy(
                        loading = false,
                        loadingMore = false,
                        error = error
                    )
                    return@list
                }

                _state.value = _state.value.copy(
                    loading = false,
                    loadingMore = false,
                    tickets = if (append) _state.value.tickets + tickets else tickets,
                    page = currentPage,
                    lastPage = lastPage.coerceAtLeast(1),
                    total = total
                )
            }
        }
    }
}
