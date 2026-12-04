package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminCheckInBooking
import com.example.ukomp.data.admin.AdminCheckInRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AdminScanUiState(
    val code: String = "",
    val loading: Boolean = false,
    val booking: AdminCheckInBooking? = null,
    val notice: String? = null,
    val error: String? = null,
    /** Kode terakhir yang sudah diproses, dipakai kamera untuk tidak memindai berulang. */
    val lastHandledCode: String? = null
) {
    /** Hasil scan masih ditampilkan selama admin belum menutupnya. */
    val hasResult: Boolean get() = booking != null || notice != null || error != null
}

/**
 * State layar scan + check-in. Menyimpan satu hasil pada satu waktu supaya
 * admin berikutnya tidak melihat data tiket sebelumnya.
 */
class AdminScanViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminCheckInRepository(app)

    private val _state = MutableStateFlow(AdminScanUiState())

    val state = _state.asStateFlow()

    fun onCodeChange(code: String) {
        _state.value = _state.value.copy(code = code, error = null)
    }

    fun lookup(code: String = _state.value.code) {
        val clean = code.trim()
        if (clean.isBlank()) {
            _state.value = _state.value.copy(error = "Masukkan atau scan kode tiket.")
            return
        }

        if (_state.value.loading) return

        _state.value = _state.value.copy(loading = true, error = null, notice = null)

        viewModelScope.launch {
            repository.lookup(clean) { booking, error ->
                _state.value = if (booking != null) {
                    _state.value.copy(
                        loading = false,
                        code = booking.booking_code,
                        booking = booking,
                        notice = null,
                        error = null,
                        lastHandledCode = clean
                    )
                } else {
                    _state.value.copy(
                        loading = false,
                        booking = null,
                        notice = null,
                        error = error ?: "Booking tidak ditemukan."
                    )
                }
            }
        }
    }

    /** Dipanggil kamera atau input manual yang sudah tervalidasi. */
    fun submit(scanned: String? = null) {
        val code = scanned?.trim().orEmpty()
        if (code.isBlank()) {
            lookup()
            return
        }

        if (code == _state.value.lastHandledCode && _state.value.hasResult) return

        _state.value = _state.value.copy(code = code)
        lookup(code)
    }

    fun checkIn(allowUnpaid: Boolean = false) {
        val booking = _state.value.booking ?: return
        if (_state.value.loading) return

        _state.value = _state.value.copy(loading = true, error = null, notice = null)

        viewModelScope.launch {
            repository.checkIn(booking.id, allowUnpaid) { bookingBaru, message, error ->
                if (error != null) {
                    _state.value = _state.value.copy(loading = false, error = error)
                    // Muat ulang supaya status di layar tidak tertinggal dari server.
                    lookup(booking.booking_code)
                    return@checkIn
                }

                _state.value = _state.value.copy(
                    loading = false,
                    booking = bookingBaru ?: booking,
                    notice = message ?: "Check-in berhasil.",
                    error = null,
                    lastHandledCode = bookingBaru?.booking_code ?: booking.booking_code
                )
            }
        }
    }

    fun allowScan() {
        val booking = _state.value.booking ?: return
        if (_state.value.loading) return

        _state.value = _state.value.copy(loading = true, error = null, notice = null)

        viewModelScope.launch {
            repository.allowScan(booking.id) { message, error ->
                if (error != null) {
                    _state.value = _state.value.copy(loading = false, error = error)
                    return@allowScan
                }

                _state.value = _state.value.copy(
                    loading = false,
                    notice = message ?: "Scan diizinkan.",
                    booking = booking.copy(can_scan_unpaid = true, can_check_in = true)
                )
            }
        }
    }

    fun revokeScan() {
        val booking = _state.value.booking ?: return
        if (_state.value.loading) return

        _state.value = _state.value.copy(loading = true, error = null, notice = null)

        viewModelScope.launch {
            repository.revokeScan(booking.id) { message, error ->
                if (error != null) {
                    _state.value = _state.value.copy(loading = false, error = error)
                    return@revokeScan
                }

                _state.value = _state.value.copy(
                    loading = false,
                    notice = message ?: "Izin scan dicabut.",
                    booking = booking.copy(can_scan_unpaid = false)
                )
            }
        }
    }

    /** Tutup hasil scan dan bersihkan input untuk tiket berikutnya. */
    fun reset() {
        _state.value = AdminScanUiState()
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(notice = null, error = null)
    }
}
