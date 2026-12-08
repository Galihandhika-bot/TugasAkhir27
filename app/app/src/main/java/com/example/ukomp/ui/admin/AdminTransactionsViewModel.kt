package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminTransaction
import com.example.ukomp.data.admin.AdminTransactionRepository
import com.example.ukomp.data.admin.keepLoaded
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminTransactionsUiState(
    val loading: Boolean = false,
    val loadingMore: Boolean = false,
    val transactions: List<AdminTransaction> = emptyList(),
    val page: Int = 1,
    val lastPage: Int = 1,
    val total: Int = 0,
    /** Kosong = semua status pembayaran. */
    val statusFilter: String = "",
    /** Kosong = semua metode bayar; nilai lain mis. `cash_at_counter`, `gopay`. */
    val methodFilter: String = "",
    /** Rentang tanggal `YYYY-MM-DD` (dibayar pada). */
    val dateFrom: String = "",
    val dateTo: String = "",
    /** Pencarian kode booking, nama, atau email pelanggan. */
    val query: String = "",
    val error: String? = null,
    val notice: String? = null,
    val selected: AdminTransaction? = null,
    val detailLoading: Boolean = false,
    val busy: Boolean = false
) {
    val hasMore: Boolean get() = page < lastPage
}

class AdminTransactionsViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminTransactionRepository(app)

    private val _state = MutableStateFlow(AdminTransactionsUiState())

    val state = _state.asStateFlow()

    init {
        load(page = 1)
    }

    fun refresh() {
        if (_state.value.loading) return

        load(page = 1)
    }

    fun setFilter(status: String) {
        if (status == _state.value.statusFilter) return

        _state.value = _state.value.copy(statusFilter = status, selected = null)
        load(page = 1)
    }

    fun setMethod(method: String) {
        if (method == _state.value.methodFilter) return

        _state.value = _state.value.copy(methodFilter = method, selected = null)
        load(page = 1)
    }

    fun setDateFrom(date: String) {
        if (date == _state.value.dateFrom) return

        _state.value = _state.value.copy(dateFrom = date.trim(), selected = null)
        load(page = 1)
    }

    fun setDateTo(date: String) {
        if (date == _state.value.dateTo) return

        _state.value = _state.value.copy(dateTo = date.trim(), selected = null)
        load(page = 1)
    }

    fun setQuery(query: String) {
        if (query == _state.value.query) return

        _state.value = _state.value.copy(query = query, selected = null)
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
            repository.detail(id) { transaction, error ->
                _state.value = if (transaction != null) {
                    _state.value.copy(detailLoading = false, selected = transaction)
                } else {
                    _state.value.copy(detailLoading = false, error = error ?: "Detail transaksi gagal dimuat.")
                }
            }
        }
    }

    fun closeDetail() {
        _state.value = _state.value.copy(selected = null, detailLoading = false)
    }

    fun updateStatus(paymentStatus: String, paymentMethod: String) {
        val transaction = _state.value.selected ?: return
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.updateStatus(transaction.id, paymentStatus, paymentMethod) { updated, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    selected = updated ?: _state.value.selected,
                    notice = if (error == null) message ?: "Status pembayaran diperbarui." else null,
                    error = error
                )

                if (error == null) load(page = 1)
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
            repository.list(
                paymentStatus = _state.value.statusFilter,
                paymentMethod = _state.value.methodFilter,
                dateFrom = _state.value.dateFrom,
                dateTo = _state.value.dateTo,
                query = _state.value.query,
                page = page
            ) { transactions, currentPage, lastPage, total, error ->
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
                    transactions = keepLoaded(
                        _state.value.transactions,
                        if (append) _state.value.transactions + transactions else transactions,
                        error
                    ),
                    page = currentPage,
                    lastPage = lastPage.coerceAtLeast(1),
                    total = total
                )
            }
        }
    }
}
