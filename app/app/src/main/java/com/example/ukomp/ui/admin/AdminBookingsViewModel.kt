package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminBooking
import com.example.ukomp.data.admin.AdminBookingItemRequest
import com.example.ukomp.data.admin.AdminFnbItem
import com.example.ukomp.data.admin.AdminRoom
import com.example.ukomp.data.admin.AdminWalkInBookingRequest
import com.example.ukomp.data.admin.AdminBookingRepository
import com.example.ukomp.data.admin.keepLoaded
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
    /** Pencarian kode booking / nama / email pelanggan. */
    val query: String = "",
    val error: String? = null,
    val notice: String? = null,
    val selected: AdminBooking? = null,
    val detailLoading: Boolean = false,
    val busy: Boolean = false,
    /** Dialog "Ubah jadwal" (B1). */
    val rescheduleOpen: Boolean = false,
    /** Dialog "Ubah F&B" (B2): katalog cabang + qty yang sedang diedit. */
    val itemsOpen: Boolean = false,
    val itemsLoading: Boolean = false,
    val fnbOptions: List<AdminFnbItem> = emptyList(),
    val itemQuantities: Map<Int, Int> = emptyMap(),
    /** B3: form booking walk-in. */
    val walkInOpen: Boolean = false,
    val walkInLoading: Boolean = false,
    val walkInRooms: List<AdminRoom> = emptyList(),
    val walkInFnb: List<AdminFnbItem> = emptyList(),
    val walkInQuantities: Map<Int, Int> = emptyMap()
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

    /** Pencarian dikirim ke server (`q`), jadi hasil tetap benar walau data berhalaman. */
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
    fun openReschedule() {
        _state.value = _state.value.copy(rescheduleOpen = true, error = null, notice = null)
    }

    fun closeReschedule() {
        _state.value = _state.value.copy(rescheduleOpen = false)
    }

    /** B1: kirim jadwal baru; server memvalidasi jam operasional & ketersediaan. */
    fun reschedule(date: String, startTime: String) {
        val booking = _state.value.selected ?: return
        if (date.isBlank() || startTime.isBlank()) {
            _state.value = _state.value.copy(error = "Isi tanggal dan jam mulai.")
            return
        }

        _state.value = _state.value.copy(rescheduleOpen = false)

        act { done ->
            repository.reschedule(booking.id, date.trim(), startTime.trim()) { updated, message, error ->
                done(updated, message ?: "Jadwal diperbarui.", error)
            }
        }
    }

    /** B2: buka dialog F&B — katalog cabang dimuat lalu qty diisi dari booking. */
    fun openItems() {
        val booking = _state.value.selected ?: return

        _state.value = _state.value.copy(itemsOpen = true, itemsLoading = true, error = null, notice = null)

        viewModelScope.launch {
            repository.fnbItems { items, error ->
                val quantities = booking.items.associate { it.fnb_item_id to it.quantity }

                _state.value = _state.value.copy(
                    itemsLoading = false,
                    fnbOptions = items ?: emptyList(),
                    itemQuantities = quantities,
                    error = error
                )
            }
        }
    }

    fun closeItems() {
        _state.value = _state.value.copy(itemsOpen = false)
    }

    fun setItemQuantity(itemId: Int, quantity: Int) {
        val safe = quantity.coerceIn(0, 100)
        _state.value = _state.value.copy(itemQuantities = _state.value.itemQuantities + (itemId to safe))
    }

    /** B2: simpan seluruh baris (item lain otomatis dikirim 0). */
    fun saveItems() {
        val booking = _state.value.selected ?: return
        val rows = _state.value.itemQuantities.map { (itemId, quantity) ->
            AdminBookingItemRequest(fnb_item_id = itemId, quantity = quantity)
        }

        _state.value = _state.value.copy(itemsOpen = false)

        act { done ->
            repository.updateItems(booking.id, rows) { updated, message, error ->
                done(updated, message ?: "Pesanan F&B diperbarui.", error)
            }
        }
    }

    /** B3: buka form booking walk-in — muat room & F&B cabang aktif sekaligus. */
    fun openWalkIn() {
        _state.value = _state.value.copy(
            walkInOpen = true,
            walkInLoading = true,
            walkInQuantities = emptyMap(),
            error = null,
            notice = null
        )

        viewModelScope.launch {
            repository.rooms { rooms, roomsError ->
                if (roomsError != null) {
                    _state.value = _state.value.copy(walkInLoading = false, error = roomsError)
                    return@rooms
                }

                repository.fnbItems { items, itemsError ->
                    _state.value = _state.value.copy(
                        walkInLoading = false,
                        walkInRooms = rooms ?: emptyList(),
                        walkInFnb = items ?: emptyList(),
                        error = itemsError
                    )
                }
            }
        }
    }

    fun closeWalkIn() {
        _state.value = _state.value.copy(walkInOpen = false)
    }

    fun setWalkInQuantity(itemId: Int, quantity: Int) {
        val safe = quantity.coerceIn(0, 100)
        _state.value = _state.value.copy(walkInQuantities = _state.value.walkInQuantities + (itemId to safe))
    }

    /** B3: simpan booking walk-in; `paid` berarti kasir menerima uang tunai. */
    fun submitWalkIn(
        name: String,
        phone: String,
        date: String,
        startTime: String,
        duration: Int,
        roomId: Int,
        paid: Boolean,
        checkInNow: Boolean
    ) {
        if (name.isBlank() || date.isBlank() || startTime.isBlank() || roomId <= 0) {
            _state.value = _state.value.copy(error = "Isi nama pelanggan, ruangan, tanggal, dan jam mulai.")
            return
        }

        val items = _state.value.walkInQuantities
            .filterValues { it > 0 }
            .map { (itemId, quantity) -> AdminBookingItemRequest(fnb_item_id = itemId, quantity = quantity) }

        val body = AdminWalkInBookingRequest(
            customer_name = name.trim(),
            customer_phone = phone.trim().ifBlank { null },
            room_id = roomId,
            booking_date = date.trim(),
            start_time = startTime.trim(),
            duration_hours = duration,
            payment_status = if (paid) "paid" else "pending",
            check_in_now = paid && checkInNow,
            items = items
        )

        _state.value = _state.value.copy(walkInOpen = false, busy = true, error = null, notice = null)

        viewModelScope.launch {
            repository.createWalkIn(body) { created, message, error ->
                _state.value = _state.value.copy(
                    busy = false,
                    selected = created ?: _state.value.selected,
                    notice = if (error == null) message ?: "Booking walk-in dibuat." else null,
                    error = error
                )

                if (error == null) load(page = 1)
            }
        }
    }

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
                query = _state.value.query,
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
                    bookings = keepLoaded(_state.value.bookings, merged, error),
                    page = currentPage,
                    lastPage = lastPage.coerceAtLeast(1),
                    total = total
                )
            }
        }
    }
}
