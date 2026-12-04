package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminBooking
import com.example.ukomp.data.admin.AdminBookingRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminBookingsUiState(
    val loading: Boolean = false,
    val loadingMore: Boolean = false,
    val bookings: List<AdminBooking> = emptyList(),
    val page: Int = 1,
    val lastPage: Int = 1,
    val total: Int = 0,
    /** Kosong = semua status. */
    val statusFilter: String = "",
    val error: String? = null,
    val notice: String? = null,
    val selected: AdminBooking? = null,
    val detailLoading: Boolean = false,
    val busy: Boolean = false
) {
    val hasMore: Boolean get() = page < lastPage
}

/**
 * Daftar + detail booking cabang aktif.
 *
 * Aksi destruktif (batalkan) tidak dijalankan di sini — layar menampilkan
 * dialog konfirmasi lebih dulu.
 */
class AdminBookingsViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminBookingRepository(app)

    private val _state = MutableStateFlow(AdminBookingsUiState())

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

    fun loadMore() {
        val current = _state.value

        if (!current.hasMore || current.loading || current.loadingMore) return

        load(page = current.page + 1, append = true)
    }

    fun openDetail(id: Int) {
        _state.value = _state.value.copy(detailLoading = true, error = null, notice = null)

        viewModelScope.launch {
            repository.detail(id) { booking, error ->
                _state.value = if (booking != null) {
                    _state.value.copy(detailLoading = false, selected = booking)
                } else {
                    _state.value.copy(detailLoading = false, error = error ?: "Detail booking gagal dimuat.")
                }
            }
        }
    }

    fun closeDetail() {
        _state.value = _state.value.copy(selected = null, detailLoading = false)
    }

    fun updateStatus(status: String) {
        val booking = _state.value.selected ?: return

        act { done ->
            repository.updateStatus(booking.id, status) { updated, message, error ->
                done(updated, message ?: "Status booking diperbarui.", error)
            }
        }
    }

    fun markPaid(paymentMethod: String = "cash") {
        val booking = _state.value.selected ?: return

        act { done ->
            repository.updatePayment(booking.id, "paid", paymentMethod) { updated, message, error ->
                done(updated, message ?: "Pembayaran diperbarui.", error)
            }
        }
    }

    fun cancel() {
        val booking = _state.value.selected ?: return

        act { done ->
            repository.cancel(booking.id) { updated, message, error ->
                done(updated, message ?: "Booking dibatalkan.", error)
            }
        }
    }

    fun resendReceipt() {
        val booking = _state.value.selected ?: return
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.resendReceipt(booking.id) { message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    notice = if (error == null) message ?: "Invoice dikirim ulang." else null,
                    error = error
                )
            }
        }
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(error = null, notice = null)
    }

    /** Jalankan aksi atas booking terpilih lalu segarkan daftar tanpa kehilangan filter. */
    private fun act(run: (((AdminBooking?, String?, String?) -> Unit)) -> Unit) {
        if (_state.value.busy) return

        _state.value = _state.value.copy(busy = true, error = null, notice = null)

        viewModelScope.launch {
            run { updated, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    selected = updated ?: _state.value.selected,
                    notice = if (error == null) message else null,
                    error = error
                )

                if (error == null) load(page = 1)
            }
        }
    }

    private fun load(page: Int, append: Boolean = false) {
        _state.value = _state.value.copy(
            loading = !append,
            loadingMore = append,
            error = null
        )

        viewModelScope.launch {
            repository.list(
                status = _state.value.statusFilter,
                page = page
            ) { bookings, currentPage, lastPage, total, error ->
                if (error != null) {
                    _state.value = _state.value.copy(
                        loading = false,
                        loadingMore = false,
                        error = error
                    )
                    return@list
                }

                val merged = if (append) _state.value.bookings + bookings else bookings

                _state.value = _state.value.copy(
                    loading = false,
                    loadingMore = false,
                    bookings = merged,
                    page = currentPage,
                    lastPage = lastPage.coerceAtLeast(1),
                    total = total
                )
            }
        }
    }
}
