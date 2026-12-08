package com.example.ukomp.ui.admin

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.admin.AdminCheckInBooking
import com.example.ukomp.data.admin.AdminCheckInRepository
import com.example.ukomp.data.admin.AdminReadyBooking
import com.example.ukomp.data.admin.AdminSessionStore
import com.example.ukomp.data.admin.AdminRunningBooking
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

/** Keadaan scanner, sama dengan `SCAN_STATE` di halaman Check-in web. */
enum class ScanPhase { IDLE, SCANNING, DETECTED, SUCCESS, ERROR }

data class AdminScanUiState(
    val code: String = "",
    val phase: ScanPhase = ScanPhase.IDLE,
    val cameraOn: Boolean = false,
    /** Ada cuplikan kamera terakhir yang bisa ditampilkan setelah kamera berhenti. */
    val lastFrameVisible: Boolean = false,
    val torchOn: Boolean = false,
    val torchAvailable: Boolean = false,
    /** Mode "semua cabang" (super admin) tidak boleh scan; pilih cabang dulu. */
    val canScan: Boolean = true,
    val loading: Boolean = false,
    val booking: AdminCheckInBooking? = null,
    val notice: String? = null,
    val error: String? = null,
    /** Pesan di dalam bingkai kamera (setara `.scanner-banner` di web). */
    val banner: String? = null,
    val bannerDetail: String? = null,
    val retryVisible: Boolean = false,
    /** Ringkasan tiket yang barusan berhasil check-in. */
    val successDetail: String? = null,
    /** Booking belum lunas yang bisa diizinkan langsung dari banner. */
    val permissionBooking: AdminCheckInBooking? = null,
    /** Tiket yang sudah terpakai; ditampilkan sebagai dialog. */
    val usedBooking: AdminCheckInBooking? = null,
    val running: List<AdminRunningBooking> = emptyList(),
    val waiting: List<AdminReadyBooking> = emptyList(),
    val checkingOutTicket: Int? = null,
    /** Kode terakhir yang diproses + waktunya, untuk menahan scan berulang. */
    val lastHandledCode: String? = null,
    val lastHandledAt: Long = 0L
) {
    val hasResult: Boolean
        get() = booking != null || banner != null || successDetail != null || error != null

    /** Kamera baru boleh menganalisis frame saat tidak ada proses berjalan. */
    val cameraActive: Boolean
        get() = cameraOn && !loading && phase != ScanPhase.SUCCESS && successDetail == null
}

/**
 * State layar scan + check-in. Alurnya meniru halaman Check-in web:
 *
 * 1. QR terbaca → validasi tiket (`lookup`).
 * 2. Tiket siap → check-in otomatis tanpa menekan tombol.
 * 3. Belum lunas → tawarkan "Izinkan & check-in" (bayar di kasir).
 * 4. Sudah terpakai → dialog jelas, kamera diarahkan ke tiket berikutnya.
 *
 * Input manual tetap tersedia sebagai cadangan, sama seperti di web.
 */
class AdminScanViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = AdminCheckInRepository(app)
    private val store = AdminSessionStore(app)

    private val _state = MutableStateFlow(
        AdminScanUiState(canScan = canScan())
    )

    val state = _state.asStateFlow()

    private var resumeJob: Job? = null

    init {
        refreshLists()
    }

    /** Super admin yang masih di mode "semua cabang" harus memilih cabang dulu. */
    private fun canScan(): Boolean {
        val session = store.current() ?: return true
        return !(session.isSuperAdmin && session.branchId == 0)
    }

    fun refresh() {
        _state.value = _state.value.copy(canScan = canScan())
        refreshLists()
    }

    fun refreshLists() {
        val branchReady = canScan()
        _state.value = _state.value.copy(canScan = branchReady)
        if (!branchReady) {
            _state.value = _state.value.copy(running = emptyList(), waiting = emptyList())
            return
        }

        repository.running { running ->
            _state.value = _state.value.copy(running = running)
        }

        repository.waiting { waiting ->
            _state.value = _state.value.copy(waiting = waiting)
        }
    }

    fun onCodeChange(code: String) {
        _state.value = _state.value.copy(code = code, error = null)
    }

    fun startCamera() {
        if (!_state.value.canScan) {
            _state.value = _state.value.copy(
                error = "Pilih salah satu cabang di menu Lainnya sebelum melakukan check-in."
            )
            return
        }

        resumeJob?.cancel()
        _state.value = _state.value.copy(
            cameraOn = true,
            phase = ScanPhase.SCANNING,
            banner = null,
            bannerDetail = null,
            retryVisible = false,
            permissionBooking = null,
            error = null
        )
    }

    fun stopCamera() {
        resumeJob?.cancel()
        _state.value = _state.value.copy(
            cameraOn = false,
            torchOn = false,
            phase = ScanPhase.IDLE,
            banner = null,
            bannerDetail = null,
            retryVisible = false
        )
    }

    fun setTorchAvailable(available: Boolean) {
        _state.value = _state.value.copy(torchAvailable = available)
    }

    /** Cuplikan kamera terakhir tersedia/tidak (dipakai placeholder layar scan). */
    fun setLastFrameVisible(visible: Boolean) {
        if (_state.value.lastFrameVisible != visible) {
            _state.value = _state.value.copy(lastFrameVisible = visible)
        }
    }

    fun toggleTorch() {
        if (!_state.value.torchAvailable) return
        _state.value = _state.value.copy(torchOn = !_state.value.torchOn)
    }

    /** QR terbaca kamera: validasi + check-in otomatis (alur utama web). */
    fun onScanned(raw: String) {
        val code = normalize(raw)
        if (code.isBlank()) return

        val current = _state.value
        if (!current.canScan || current.loading) return

        // Abaikan QR yang sama dalam 1,5 detik supaya satu tiket tidak memicu
        // dua permintaan saat kamera masih mengarah ke kode yang sama.
        val now = System.currentTimeMillis()
        if (code == current.lastHandledCode && now - current.lastHandledAt < 1_500) return

        _state.value = current.copy(
            code = code,
            phase = ScanPhase.DETECTED,
            loading = true,
            banner = "QR terdeteksi, memvalidasi tiket…",
            bannerDetail = code,
            retryVisible = false,
            permissionBooking = null,
            successDetail = null,
            notice = null,
            error = null,
            lastHandledCode = code,
            lastHandledAt = now
        )

        repository.lookup(raw) { booking, error ->
            if (booking == null) {
                fail(error ?: "Booking tidak ditemukan.", code)
                return@lookup
            }

            if (booking.already_used) {
                _state.value = _state.value.copy(usedBooking = booking)
                fail(booking.used_message ?: "Tiket sudah terpakai.", code)
                return@lookup
            }

            if (!booking.can_check_in) {
                if (needsPermission(booking)) {
                    askPermission(booking, code)
                } else {
                    fail(blockedMessage(booking), code)
                }
                return@lookup
            }

            // checkIn() mengembalikan lebih awal bila `loading` masih true (guard
            // anti-klik-ganda). Jalur scan sudah menyalakan loading di awal
            // onScanned(), jadi harus dimatikan dulu — kalau tidak, POST check-in
            // tidak pernah dikirim dan layar tertahan di "Memeriksa tiket".
            _state.value = _state.value.copy(booking = booking, loading = false)
            checkIn(allowUnpaid = false)
        }
    }

    /** Tombol "Cari": hanya menampilkan kartu booking, tidak check-in otomatis. */
    fun submitManual() {
        val code = _state.value.code.trim()
        if (code.isBlank()) {
            _state.value = _state.value.copy(error = "Masukkan atau scan kode tiket.")
            return
        }

        if (_state.value.loading) return

        stopCameraForManual()

        _state.value = _state.value.copy(
            loading = true,
            booking = null,
            notice = null,
            error = null,
            banner = null,
            bannerDetail = null,
            retryVisible = false,
            permissionBooking = null,
            successDetail = null
        )

        repository.lookup(code) { booking, error ->
            if (booking == null) {
                _state.value = _state.value.copy(
                    loading = false,
                    booking = null,
                    error = error ?: "Booking tidak ditemukan."
                )
                return@lookup
            }

            _state.value = _state.value.copy(
                loading = false,
                code = booking.booking_code,
                booking = booking,
                error = null,
                notice = if (booking.already_used) booking.used_message ?: "Tiket sudah terpakai." else null,
                usedBooking = if (booking.already_used) booking else null
            )
        }
    }

    /** Pintasan dari daftar "Menunggu check-in", sama seperti klik item di web. */
    fun lookupWaiting(booking: AdminReadyBooking) {
        if (booking.booking_code.isBlank()) return

        stopCameraForManual()
        onCodeChange(booking.booking_code)
        submitManual()
    }

    /** Tombol "Check-in" pada kartu booking, atau "Izinkan & check-in" bila belum lunas. */
    fun checkIn(allowUnpaid: Boolean = false) {
        val booking = _state.value.booking ?: return
        if (_state.value.loading) return

        resumeJob?.cancel()
        _state.value = _state.value.copy(loading = true, error = null, notice = null)

        repository.checkIn(booking.id, allowUnpaid) { updated, message, error ->
            if (error != null) {
                _state.value = _state.value.copy(
                    loading = false,
                    error = error,
                    banner = error,
                    bannerDetail = "Kode: ${booking.booking_code}",
                    retryVisible = true,
                    phase = ScanPhase.ERROR
                )

                // Balapan nyata: tiket bisa dipindai perangkat lain di antara lookup
                // dan check-in. Server menjawab "sudah terpakai" — tampilkan dialog
                // yang sama seperti saat QR-nya dipindai langsung.
                if (error.contains("terpakai", ignoreCase = true)) {
                    repository.lookup(booking.booking_code) { fresh, _ ->
                        if (fresh != null) {
                            _state.value = _state.value.copy(usedBooking = fresh)
                        }
                    }
                }

                // Sama seperti web: layar tidak boleh tertinggal dari status server.
                reloadBooking(booking.booking_code)
                return@checkIn
            }

            succeed(updated ?: booking)
        }
    }

    fun allowScan() {
        val booking = _state.value.booking ?: _state.value.permissionBooking ?: return
        if (_state.value.loading) return

        _state.value = _state.value.copy(loading = true, error = null, notice = null)

        repository.allowScan(booking.id) { message, error ->
            if (error != null) {
                _state.value = _state.value.copy(loading = false, error = error)
                return@allowScan
            }

            // Setelah izin diberikan, ambil ulang payload dari server supaya
            // tombol dan pesan mengikuti status sebenarnya (bukan salinan lokal).
            _state.value = _state.value.copy(
                loading = false,
                notice = message ?: "Scan diizinkan.",
                permissionBooking = null,
                banner = null,
                bannerDetail = null,
                retryVisible = false,
                phase = if (_state.value.cameraOn) ScanPhase.SCANNING else ScanPhase.IDLE
            )

            reloadBooking(booking.booking_code)
        }
    }

    fun revokeScan() {
        val booking = _state.value.booking ?: return
        if (_state.value.loading) return

        _state.value = _state.value.copy(loading = true, error = null, notice = null)

        repository.revokeScan(booking.id) { message, error ->
            if (error != null) {
                _state.value = _state.value.copy(loading = false, error = error)
                return@revokeScan
            }

            _state.value = _state.value.copy(
                loading = false,
                notice = message ?: "Izin scan dicabut."
            )

            reloadBooking(booking.booking_code)
        }
    }

    /** Tombol "Selesai" pada strip hasil: bersihkan dan siapkan tiket berikutnya. */
    fun finish() {
        resumeJob?.cancel()
        val keepCamera = _state.value.cameraOn

        _state.value = AdminScanUiState(
            canScan = canScan(),
            cameraOn = keepCamera,
            phase = if (keepCamera) ScanPhase.SCANNING else ScanPhase.IDLE,
            torchOn = _state.value.torchOn,
            torchAvailable = _state.value.torchAvailable,
            running = _state.value.running,
            waiting = _state.value.waiting
        )

        refreshLists()
    }

    /** Tombol "Coba lagi" pada banner error: lanjutkan kamera tanpa mematikan. */
    fun retry() {
        resumeJob?.cancel()

        if (_state.value.cameraOn) {
            _state.value = _state.value.copy(
                phase = ScanPhase.SCANNING,
                banner = null,
                bannerDetail = null,
                retryVisible = false,
                permissionBooking = null,
                lastHandledCode = null,
                lastHandledAt = 0L
            )
        } else {
            startCamera()
        }
    }

    fun dismissUsedDialog() {
        _state.value = _state.value.copy(usedBooking = null)
    }

    fun checkOut(ticketId: Int) {
        if (_state.value.checkingOutTicket != null) return

        _state.value = _state.value.copy(checkingOutTicket = ticketId)

        repository.checkOut(ticketId) { message, error ->
            _state.value = _state.value.copy(
                checkingOutTicket = null,
                notice = if (error == null) message ?: "Check-out berhasil." else null,
                error = error
            )

            if (error == null) refreshLists()
        }
    }

    fun dismissMessages() {
        _state.value = _state.value.copy(notice = null, error = null)
    }

    fun reset() {
        val keepCamera = _state.value.cameraOn

        _state.value = AdminScanUiState(
            canScan = canScan(),
            cameraOn = keepCamera,
            phase = if (keepCamera) ScanPhase.SCANNING else ScanPhase.IDLE,
            torchOn = _state.value.torchOn,
            torchAvailable = _state.value.torchAvailable
        )

        refreshLists()
    }

    /* ------------------------------- helpers ------------------------------- */

    private fun succeed(booking: AdminCheckInBooking) {
        resumeJob?.cancel()

        val detail = listOfNotNull(
            booking.booking_code.takeIf { it.isNotBlank() },
            booking.customer,
            booking.room
        ).joinToString(" • ")

        _state.value = _state.value.copy(
            loading = false,
            booking = booking,
            phase = ScanPhase.SUCCESS,
            // Pesan sukses cukup di strip hasil + dialog; kotak pesan umum tidak
            // diulang supaya layar tidak menampilkan "Check-in berhasil" dua kali.
            notice = null,
            error = null,
            banner = null,
            bannerDetail = null,
            retryVisible = false,
            permissionBooking = null,
            successDetail = detail,
            waiting = _state.value.waiting.filterNot { it.booking_code == booking.booking_code }
        )

        refreshLists()
    }

    private fun fail(message: String, code: String? = null) {
        resumeJob?.cancel()

        _state.value = _state.value.copy(
            loading = false,
            phase = ScanPhase.ERROR,
            banner = message,
            bannerDetail = code?.let { "Kode: $it" },
            retryVisible = true,
            error = message
        )

        // Web melanjutkan pemindaian sendiri setelah ±4 detik bila tidak ada aksi.
        if (_state.value.permissionBooking == null) {
            resumeJob = viewModelScope.launch {
                delay(4_200)
                if (_state.value.cameraOn && _state.value.phase == ScanPhase.ERROR) {
                    _state.value = _state.value.copy(
                        phase = ScanPhase.SCANNING,
                        banner = null,
                        bannerDetail = null,
                        retryVisible = false,
                        lastHandledCode = null,
                        lastHandledAt = 0L
                    )
                }
            }
        }
    }

    private fun askPermission(booking: AdminCheckInBooking, code: String?) {
        resumeJob?.cancel()

        _state.value = _state.value.copy(
            loading = false,
            booking = booking,
            phase = ScanPhase.ERROR,
            banner = "Tiket belum dibayar",
            bannerDetail = (code?.let { "Kode: $it · " } ?: "") +
                "Izinkan scan bila pelanggan membayar di kasir.",
            retryVisible = false,
            permissionBooking = booking,
            error = "Tiket belum dibayar. Izinkan scan bila pelanggan membayar tunai di kasir.",
            lastHandledCode = code,
            lastHandledAt = System.currentTimeMillis()
        )
    }

    private fun reloadBooking(code: String) {
        repository.lookup(code) { booking, _ ->
            if (booking != null) {
                _state.value = _state.value.copy(booking = booking)
            }
        }
    }

    private fun stopCameraForManual() {
        resumeJob?.cancel()
        _state.value = _state.value.copy(
            cameraOn = false,
            torchOn = false,
            phase = ScanPhase.IDLE
        )
    }

    private fun normalize(raw: String): String {
        val trimmed = raw.trim()
        val withoutPrefix = if (trimmed.startsWith("BOOKPLAY:", ignoreCase = true)) {
            trimmed.substring("BOOKPLAY:".length).trim()
        } else {
            trimmed
        }

        return withoutPrefix.uppercase()
    }

    private fun needsPermission(booking: AdminCheckInBooking): Boolean {
        return !booking.already_used &&
            booking.payment_status != null &&
            booking.payment_status != "paid" &&
            !booking.can_scan_unpaid &&
            booking.status in listOf("pending", "confirmed")
    }

    private fun blockedMessage(booking: AdminCheckInBooking): String = when {
        booking.already_used -> booking.used_message ?: "Tiket sudah terpakai."
        booking.check_in_too_early -> booking.check_in_message ?: "Check-in belum dibuka."
        booking.payment_status != null && booking.payment_status != "paid" -> "Booking belum dibayar."
        booking.status == "cancelled" -> "Booking dibatalkan."
        booking.status == "completed" -> "Booking sudah selesai."
        booking.check_in_message != null -> booking.check_in_message!!
        else -> "Booking tidak dapat check-in."
    }
}
