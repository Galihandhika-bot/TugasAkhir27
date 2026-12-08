package com.example.ukomp

import android.app.Application
import android.app.Activity
import android.app.TimePickerDialog
import android.graphics.Bitmap
import androidx.compose.foundation.Image
import android.widget.Toast
import android.content.Context
import android.content.Intent
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.navigationBars
import androidx.compose.foundation.layout.statusBars
import androidx.compose.foundation.layout.windowInsetsPadding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import com.google.zxing.BarcodeFormat
import com.google.zxing.MultiFormatWriter
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.draw.clip
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.window.Dialog
import androidx.compose.ui.window.DialogProperties
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.platform.LocalContext
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavHostController
import androidx.navigation.compose.*
import com.example.ukomp.data.BookPlayRepository
import com.example.ukomp.data.model.*
import com.example.ukomp.ui.theme.Coral
import com.example.ukomp.ui.theme.ErrorRed
import com.example.ukomp.ui.theme.Navy
import com.example.ukomp.ui.theme.SuccessGreen
import com.example.ukomp.ui.theme.WarningAmber
import com.example.ukomp.ui.components.RoomImageCache
import com.example.ukomp.ui.components.RoomPhotoGallery
import com.example.ukomp.ui.components.RoomThumbnail
import com.example.ukomp.ui.components.CaptchaTapBox
import com.example.ukomp.ui.components.TurnstileCaptcha
import com.example.ukomp.ui.screens.RoomDetailScreen
import com.example.ukomp.ui.screens.RoomDetailView
import com.example.ukomp.ui.admin.AdminApp
import com.example.ukomp.ui.theme.UkompTheme
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.combine
import kotlinx.coroutines.flow.flatMapLatest
import kotlinx.coroutines.flow.flowOf
import kotlinx.coroutines.launch
import kotlinx.coroutines.delay
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.local.RoomEntity
import com.example.ukomp.data.local.FnbEntity
import com.example.ukomp.data.local.BundleEntity
import com.example.ukomp.data.local.BookingEntity
import com.example.ukomp.data.local.TicketEntity
import com.example.ukomp.data.local.BookingDraftEntity
import com.example.ukomp.data.local.OperatingHourEntity
import com.example.ukomp.data.FlushResult
import com.example.ukomp.data.NetworkMonitor
import com.example.ukomp.data.GoogleLoginHelper
import com.example.ukomp.BuildConfig
import java.text.SimpleDateFormat
import java.util.*
import java.util.Locale
import com.midtrans.sdk.uikit.api.model.CustomColorTheme
import com.midtrans.sdk.uikit.external.UiKitApi
import com.midtrans.sdk.uikit.internal.util.UiKitConstants

class BookPlayViewModel(app: Application) : AndroidViewModel(app) {
    private val preferences = app.getSharedPreferences("playbook_data", Context.MODE_PRIVATE)
    private val repository = BookPlayRepository(app)
    private val networkMonitor = NetworkMonitor(app)
    private val _state = MutableStateFlow(loadState())
    val state = _state.asStateFlow()
    private val mainHandler = Handler(Looper.getMainLooper())
    private var wasOnline = networkMonitor.isOnline()

    init {
        purgeLegacyPrefs()
        observeCachedData()
        observeConnectivity()
        // Pengaturan aplikasi bersifat publik: dimuat sekali di awal supaya halaman
        // "Tentang PlayBook" tetap bisa dibuka tanpa login. Retrofit .execute() tidak
        // boleh di main thread, jadi pakai Thread seperti apiCall().
        Thread {
            val loaded = runCatching { repository.appSettings().data }.getOrNull()
            if (loaded != null) {
                mainHandler.post { update { it.copy(appSettings = loaded) } }
            }
        }.start()
        // Cek status tiket tiap 8 detik (endpoint ringan) supaya notifikasi
        // check-in muncul cepat, tanpa menunggu sinkronisasi penuh.
        viewModelScope.launch {
            while (true) {
                kotlinx.coroutines.delay(8_000)
                if (_state.value.loggedIn && networkMonitor.isOnline()) {
                    pollTicketStatus()
                }
            }
        }
        // Sinkronisasi katalog tetap berkala, tetapi lebih jarang.
        viewModelScope.launch {
            while (true) {
                kotlinx.coroutines.delay(120_000)
                if (_state.value.loggedIn && networkMonitor.isOnline() && !_state.value.refreshing) {
                    refreshServerData()
                }
            }
        }
    }

    private fun observeConnectivity() {
        viewModelScope.launch {
            networkMonitor.observe().collect { online ->
                val previous = wasOnline
                wasOnline = online
                update {
                    it.copy(
                        isOnline = online,
                        syncStatus = when {
                            !online -> "offline"
                            it.syncStatus == "syncing" -> "syncing"
                            it.pendingSyncCount > 0 -> "pending"
                            else -> "online"
                        }
                    )
                }
                if (online && !previous && _state.value.loggedIn) refreshServerData()
            }
        }
    }

    @OptIn(kotlinx.coroutines.ExperimentalCoroutinesApi::class)
    private fun observeCachedData() {
        viewModelScope.launch {
            repository.observeRooms().collect { rows ->
                val availableRooms = rows.filter { it.status.equals("Available", true) && !it.isClosed }.map { RoomOption(it.id, it.name, it.type, it.pricePerHour, photos = _state.value.roomPhotos[it.id].orEmpty()) }
                update { it.copy(rooms = availableRooms, selectedRoomId = it.selectedRoomId?.takeIf { id -> availableRooms.any { room -> room.id == id } }) }
            }
        }
        viewModelScope.launch {
            val currentUserId = _state.value.userId
            if (currentUserId > 0) repository.getCachedProfile(currentUserId)?.let { profile -> update { it.copy(name = profile.name, email = profile.email) } }
        }
        viewModelScope.launch {
            repository.observeOperatingHours().collect { rows ->
                update { state ->
                    state.copy(
                        operatingHours = rows.filter { it.isOpen && it.openTime != null && it.closeTime != null }.associate { it.dayOfWeek to (it.openTime!!.take(5) to it.closeTime!!.take(5)) },
                        operatingDays = rows.associate { it.dayOfWeek to it.isOpen }
                    )
                }
            }
        }
        viewModelScope.launch {
            repository.observeFnb().collect { rows ->
                val availableItems = rows.filter { it.isAvailable }.map { row -> MenuItem(row.id, row.name, row.price, when (row.categoryName) { "Makanan" -> MenuCategory.FOOD; "Minuman" -> MenuCategory.DRINK; else -> MenuCategory.SNACK }) }
                update { it.copy(menuItems = availableItems, cart = it.cart.filterKeys { id -> availableItems.any { item -> item.id == id } }) }
            }
        }
        viewModelScope.launch {
            repository.observeBundles().collect { rows ->
                val activeBundles = rows.filter { it.isActive }.map { BundleOption(it.id, it.name, it.description, it.price, it.roomType, it.durationHours) }
                update { it.copy(bundles = activeBundles, selectedBundle = it.selectedBundle.takeIf { name -> activeBundles.any { bundle -> bundle.name == name } } ?: "") }
            }
        }
        viewModelScope.launch {
            _state.flatMapLatest { current -> if (current.userId > 0) repository.observePendingSync(current.userId) else flowOf(emptyList()) }
                .collect { pending -> update { it.copy(pendingSyncCount = pending.size) } }
        }
viewModelScope.launch {
            _state.flatMapLatest { current ->
                if (current.userId > 0) {
                    combine(
                        repository.observeBookings(current.userId),
                        repository.observeBookingDrafts(current.userId),
                        repository.observeTickets(current.userId)
                    ) { rows, drafts, tickets -> Triple(rows, drafts, tickets) }
                } else {
                    flowOf(Triple(emptyList<BookingEntity>(), emptyList<BookingDraftEntity>(), emptyList<TicketEntity>()))
                }
            }.collect { (rows, drafts, tickets) ->
                val ticketByBooking = tickets.associateBy { it.bookingId }
                val serverBookings = rows.map { row -> toBooking(row, ticketByBooking[row.id]) }
                val pendingBookings = drafts.map { it.toDraftBooking() }
                update { it.copy(bookings = serverBookings + pendingBookings) }
            }
        }
    }

    private fun toBooking(row: BookingEntity, ticket: TicketEntity? = null) = Booking(
        row.bookingCode, row.roomName, row.bookingDate, row.startTime.take(5), row.durationHours,
        row.roomPricePerHour, "", row.fnbSubtotal, row.bundleName, row.bundlePrice,
        row.paymentStatus == "paid", row.paymentMethod, row.paymentStatus, row.totalAmount, null,
        row.id, ticket?.status ?: row.ticketStatus, row.bookingStatus, false, null, null,
        checkedInAt = ticket?.checkedInAt,
        checkedOutAt = ticket?.checkedOutAt,
        // Cabang disimpan di cache supaya kartu "Booking terakhir" tetap jelas
        // walau booking berasal dari cabang lain.
        branch = row.branchName,
        items = runCatching {
            com.google.gson.Gson().fromJson(
                row.itemsJson,
                Array<com.example.ukomp.data.model.BookingItemLine>::class.java
            )?.toList().orEmpty()
        }.getOrDefault(emptyList())
    )

    private fun BookingDraftEntity.toDraftBooking(): Booking {
        val request = runCatching { com.google.gson.Gson().fromJson(payloadJson, BookingRequest::class.java) }.getOrNull()
        val current = _state.value
        val room = current.rooms.firstOrNull { it.id == request?.room_id }
        val items = request?.items.orEmpty()
        val foodNames = items.joinToString(";") { item -> "${current.menuItems.firstOrNull { it.id == item.fnb_item_id }?.name ?: "Item"}:${item.quantity}" }
        val foodTotal = items.sumOf { item -> (current.menuItems.firstOrNull { it.id == item.fnb_item_id }?.price ?: 0) * item.quantity }
        val bundle = current.bundles.firstOrNull { it.id == request?.bundle_id }
        val duration = request?.duration_hours ?: 0
        return Booking(
            id = "DRAFT-${requestId.take(8)}",
            room = room?.name ?: "Ruangan",
            date = request?.booking_date ?: "",
            time = (request?.start_time ?: "").take(5),
            duration = duration,
            roomPrice = room?.price ?: 0,
            food = foodNames,
            foodTotal = foodTotal,
            bundle = bundle?.name ?: "",
            bundlePrice = bundle?.price ?: 0,
            paid = false,
            paymentMethod = request?.payment_method ?: "cash_at_counter",
            paymentStatus = "pending",
            amount = (room?.price ?: 0) * duration + foodTotal + (bundle?.price ?: 0),
            serverId = 0,
            ticketStatus = "unpaid",
            bookingStatus = "pending",
            pendingSync = true
        )
    }

    /**
     * Key lama dari versi app sebelum refactor: `accountEmail`, `accountPassword`,
     * `loggedIn`, `bookings`, `email`. Kode sekarang hanya membaca `apiToken`,
     * tetapi sisa key ini masih tertinggal di perangkat lama — termasuk kata sandi
     * **plaintext** — jadi dibuang sekali saat app dibuka.
     */
    private fun purgeLegacyPrefs() {
        val legacy = listOf("accountEmail", "accountPassword", "loggedIn", "bookings")
        if (legacy.any { preferences.contains(it) }) {
            val editor = preferences.edit()
            legacy.forEach { editor.remove(it) }
            editor.apply()
        }
    }

    /** Hapus sesi pelanggan sekaligus sisa key lama, supaya logout benar-benar bersih. */
    private fun clearSessionPrefs() {
        preferences.edit()
            .remove("apiToken").remove("email").remove("name").remove("userId")
            .remove("accountEmail").remove("accountPassword").remove("loggedIn").remove("bookings")
            .apply()
    }

    private fun loadState(): UiState {
        val token = preferences.getString("apiToken", "") ?: ""
        val savedBranchId = preferences.getInt("branchId", 0)
        return UiState(
            loggedIn = token.isNotBlank(),
            email = preferences.getString("email", "") ?: "",
            name = preferences.getString("name", "") ?: "",
            token = token,
            userId = preferences.getInt("userId", 0),
            selectedBranchId = savedBranchId.takeIf { it > 0 },
            branchName = preferences.getString("branchName", "") ?: "",
            branchCity = preferences.getString("branchCity", "") ?: "",
            branchAddress = preferences.getString("branchAddress", "") ?: ""
        )
    }

    private fun update(transform: (UiState) -> UiState) {
        if (Looper.myLooper() == Looper.getMainLooper()) _state.value = transform(_state.value)
        else mainHandler.post { _state.value = transform(_state.value) }
    }

    private fun apiCall(block: () -> Unit, onError: (String) -> Unit = { message -> update { it.copy(loading = false, refreshing = false, syncStatus = "error", message = message) } }) {
        Thread {
            try {
                block()
            } catch (e: Exception) {
                android.util.Log.e("PlayBook", "apiCall failed", e)
                if (e.message?.contains("Sesi berakhir") == true) {
                    clearSessionPrefs()
                    mainHandler.post { update { UiState() } }
                }
                onError(
                    if (e is java.io.IOException) com.example.ukomp.data.admin.friendlyNetworkError(e)
                    else e.message ?: "Tidak dapat terhubung ke server."
                )
            }
        }.start()
    }

    fun authenticate(email: String, password: String, nickname: String, register: Boolean, captchaToken: String, done: (Boolean, String) -> Unit) {
        val normalized = email.trim().lowercase(Locale.ROOT)
        val cleanName = nickname.trim().replace(Regex("\\s+"), " ")
        if (!android.util.Patterns.EMAIL_ADDRESS.matcher(normalized).matches()) { done(false, "Masukkan alamat email yang valid."); return }
        if (password.length < 8) { done(false, "Kata sandi minimal 8 karakter."); return }
        if (register && !isValidPersonName(cleanName)) { done(false, "Nama hanya boleh berisi huruf dan spasi (2-30 karakter)."); return }
        // Token captcha kosong tetap dikirim: server yang memutuskan perlu/tidaknya (captcha bisa dimatikan).
        update { it.copy(loading = true, message = "") }
        apiCall({
            if (register) {
                val pendingResult = repository.register(normalized, password, cleanName, _state.value.selectedBranchId)
                val pending = pendingResult.data as? RegisterPendingResponse ?: throw IllegalStateException(pendingResult.message ?: "Registrasi gagal.")
                val pendingEmail = pending.email?.takeIf { it.isNotBlank() } ?: normalized
                val resendCooldown = (pending.resend_cooldown ?: 60).toLong().coerceAtLeast(0L)
                mainHandler.post {
                    update { it.copy(loading = false, pendingOtpEmail = pendingEmail, otpResendAvailableAt = System.currentTimeMillis() + resendCooldown * 1000L, message = "") }
                    done(false, "")
                }
                return@apiCall
            }
            // Login sekarang dua langkah: kata sandi + captcha, lalu kode OTP ke email.
            // Respons sukses berisi data OTP (bukan token), jadi lanjut ke layar verifikasi kode.
            val loginResult = repository.login(normalized, password, captchaToken)
            val loginPending = loginResult.data as? RegisterPendingResponse
                ?: throw IllegalStateException(loginResult.message ?: "Login gagal.")
            val pendingEmail = loginPending.email?.takeIf { it.isNotBlank() } ?: normalized
            val resendCooldown = (loginPending.resend_cooldown ?: 60).toLong().coerceAtLeast(0L)
            mainHandler.post {
                update { it.copy(loading = false, pendingOtpEmail = pendingEmail, otpResendAvailableAt = System.currentTimeMillis() + resendCooldown * 1000L, message = "") }
                done(false, "")
            }
        }, { error -> mainHandler.post { update { it.copy(loading = false) }; done(false, error) } })
    }

    fun verifyOtp(code: String, done: (Boolean, String) -> Unit) {
        val email = _state.value.pendingOtpEmail ?: run { done(false, "Email verifikasi tidak ditemukan. Silakan daftar ulang."); return }
        if (code.length != 6 || !code.all { it.isDigit() }) { done(false, "Masukkan kode OTP 6 digit."); return }
        update { it.copy(loading = true, message = "") }
        apiCall({
            val result = repository.verifyOtp(email, code)
            val auth = result.data as? AuthResponse ?: throw IllegalStateException(result.message ?: "Verifikasi gagal.")
            val user = auth.user ?: throw IllegalStateException("Respons verifikasi tidak valid. Pastikan aplikasi sudah versi terbaru.")
            val token = auth.token ?: throw IllegalStateException("Respons verifikasi tidak valid. Pastikan aplikasi sudah versi terbaru.")
            preferences.edit().putString("apiToken", token).putString("email", user.email).putString("name", user.name).putInt("userId", user.id).apply()
            kotlinx.coroutines.runBlocking { repository.cacheProfile(user) }
            mainHandler.post {
                update { it.copy(loggedIn = true, email = user.email, name = user.name, token = token, userId = user.id, loading = false, message = "", pendingOtpEmail = null, otpResendAvailableAt = 0L) }
                refreshServerData(); done(true, "")
            }
        }, { error -> mainHandler.post { update { it.copy(loading = false) }; done(false, error) } })
    }

    fun resendOtp(done: (String) -> Unit) {
            val email = _state.value.pendingOtpEmail ?: run { done("Email verifikasi tidak ditemukan. Silakan daftar ulang."); return }
        update { it.copy(loading = true) }
        apiCall({
            val result = repository.resendOtp(email)
            val pending = result.data as? RegisterPendingResponse ?: throw IllegalStateException(result.message ?: "Gagal mengirim ulang kode.")
            val cooldown = (pending.resend_cooldown ?: 60).toLong().coerceAtLeast(0L)
            mainHandler.post {
                update { it.copy(loading = false, otpResendAvailableAt = System.currentTimeMillis() + cooldown * 1000L) }
                done("")
            }
        }, { error -> mainHandler.post { update { it.copy(loading = false) }; done(error) } })
    }

    fun cancelOtp() {
        update { it.copy(pendingOtpEmail = null, otpResendAvailableAt = 0L, loading = false) }
    }

    /** Kirim kode atur ulang ke email. Respons server selalu netral. */
    fun requestPasswordReset(emailAddress: String, done: (Boolean, String) -> Unit) {
        val normalized = emailAddress.trim().lowercase(Locale.ROOT)
        if (!android.util.Patterns.EMAIL_ADDRESS.matcher(normalized).matches()) {
            done(false, "Masukkan alamat email yang valid.")
            return
        }
        update { it.copy(loading = true, message = "") }
        apiCall({
            val result = repository.forgotPassword(normalized)
            if (result.data == null) {
                throw IllegalStateException(result.message ?: "Kode atur ulang gagal dikirim.")
            }
            mainHandler.post {
                update { it.copy(loading = false, message = result.message ?: "") }
                done(true, result.message ?: "Kalau email terdaftar, kode sudah dikirim.")
            }
        }, { error -> mainHandler.post { update { it.copy(loading = false) }; done(false, error) } })
    }

    /** Verifikasi kode lalu simpan sandi baru. */
    fun submitPasswordReset(emailAddress: String, code: String, newSecret: String, done: (Boolean, String) -> Unit) {
        val normalized = emailAddress.trim().lowercase(Locale.ROOT)
        if (!android.util.Patterns.EMAIL_ADDRESS.matcher(normalized).matches()) {
            done(false, "Masukkan alamat email yang valid.")
            return
        }
        if (code.length != 6 || !code.all { it.isDigit() }) {
            done(false, "Masukkan kode 6 digit dari email.")
            return
        }
        if (newSecret.length < 8) {
            done(false, "Kata sandi minimal 8 karakter.")
            return
        }
        update { it.copy(loading = true, message = "") }
        apiCall({
            val result = repository.resetPassword(normalized, code, newSecret)
            // 422 dari server (kode salah/kedaluwarsa) harus dilaporkan sebagai gagal,
            // jangan sampai dialog ditutup seolah kata sandi sudah berubah.
            if (result.data == null) {
                throw IllegalStateException(
                    result.message?.takeIf { it.isNotBlank() }
                        ?: "Kode OTP salah atau sudah kedaluwarsa. Kata sandi belum diubah."
                )
            }
            mainHandler.post {
                update { it.copy(loading = false, message = result.message ?: "Kata sandi diperbarui.") }
                done(true, result.message ?: "Kata sandi berhasil diperbarui. Silakan masuk.")
            }
        }, { error -> mainHandler.post { update { it.copy(loading = false) }; done(false, error) } })
    }

    fun googleLogin(activity: Activity, done: (Boolean, String) -> Unit) {
        update { it.copy(loading = true, message = "") }
        apiCall({
            val webClientId = BuildConfig.GOOGLE_WEB_CLIENT_ID
            val helper = GoogleLoginHelper(activity, webClientId)
            val result = kotlinx.coroutines.runBlocking { helper.signIn() }
            if (result.isFailure) throw IllegalStateException(result.exceptionOrNull()?.message ?: "Login Google gagal.")
            val idToken = result.getOrThrow()
            val googleResult = repository.googleLogin(idToken)
            val payload = googleResult.data

            // Login Google kini wajib verifikasi kode OTP yang dikirim ke email.
            if (googleResult.requires_otp == true || payload?.user == null) {
                val pendingEmail = payload?.email?.takeIf { it.isNotBlank() }
                    ?: throw IllegalStateException(googleResult.message ?: "Login Google gagal.")
                val cooldown = (payload.resend_cooldown ?: 60).toLong().coerceAtLeast(0L)
                mainHandler.post {
                    update { it.copy(loading = false, pendingOtpEmail = pendingEmail, otpResendAvailableAt = System.currentTimeMillis() + cooldown * 1000L, message = "") }
                    done(false, "")
                }
                return@apiCall
            }

            val user = payload?.user ?: throw IllegalStateException("Respons login Google tidak valid. Pastikan aplikasi sudah versi terbaru.")
            val token = payload.token ?: throw IllegalStateException("Respons login Google tidak valid. Pastikan aplikasi sudah versi terbaru.")
            preferences.edit().putString("apiToken", token).putString("email", user.email).putString("name", user.name).putInt("userId", user.id).apply()
            kotlinx.coroutines.runBlocking { repository.cacheProfile(user) }
            mainHandler.post {
                update { it.copy(loggedIn = true, email = user.email, name = user.name, token = token, userId = user.id, loading = false, message = "", pendingOtpEmail = null) }
                refreshServerData(); done(true, "")
            }
        }, { error -> mainHandler.post { update { it.copy(loading = false) }; done(false, error) } })
    }

    private var ticketPollBusy = false

    /**
     * Ambil status tiket saja (ringan) untuk mendeteksi check-in lebih cepat.
     * Dipakai oleh loop 8 detik dan saat aplikasi kembali ke depan.
     */
    fun pollTicketStatus() {
        val snapshot = _state.value
        if (ticketPollBusy || !snapshot.loggedIn || snapshot.token.isBlank() || !networkMonitor.isOnline()) return
        ticketPollBusy = true
        apiCall({
            try {
                val result = repository.tickets(snapshot.token)
                val tickets = result.data?.data ?: return@apiCall
                val merged = applyTicketStatus(_state.value.bookings, tickets)
                val newlyUsed = CheckInNotifier.notifyNewCheckIns(getApplication(), merged, snapshot.userId)
                val notice = newlyUsed.lastOrNull()
                if (merged != _state.value.bookings || notice != null) {
                    mainHandler.post {
                        update {
                            it.copy(
                                bookings = merged,
                                usedTicketCode = notice?.id ?: it.usedTicketCode,
                                usedTicketRoom = notice?.room ?: it.usedTicketRoom
                            )
                        }
                    }
                }
            } finally {
                ticketPollBusy = false
            }
        }, onError = { /* polling diam-diam; error ditangani loop berikutnya */ })
    }

    fun refreshServerData() {
        val token = _state.value.token
        if (token.isBlank() || _state.value.refreshing) return
        if (!networkMonitor.isOnline()) {
            update { it.copy(isOnline = false, refreshing = false, syncStatus = "offline", message = "Offline: menampilkan data terakhir yang tersimpan.") }
            return
        }
        update { it.copy(isOnline = true, refreshing = true, syncStatus = "syncing") }
        apiCall({
            val profileResponse = repository.profile(token)
            val profile = profileResponse.data
            if (profile == null) throw IllegalStateException(profileResponse.message ?: "Gagal memuat profil.")
            val resolvedUserId = profile.id
            preferences.edit().putString("name", profile.name).putString("email", profile.email).putInt("userId", profile.id).apply()
            kotlinx.coroutines.runBlocking { repository.cacheProfile(profile) }

            // 1. Replay locally queued changes first so the server sees them before we pull.
            val flush = if (resolvedUserId > 0) kotlinx.coroutines.runBlocking { repository.flushPending(resolvedUserId, token) } else FlushResult(0, 0, emptyList())

            val branchResponse = repository.branches(token)
            val branchList = branchResponse.data
            if (branchList == null) throw IllegalStateException(branchResponse.message ?: "Gagal memuat cabang.")
            val branchesFromApi = branchList.map {
                BranchOption(it.id, it.code, it.name, it.city.orEmpty(), it.address.orEmpty(), it.phone.orEmpty(), it.is_active)
            }
            val savedBranchId = preferences.getInt("branchId", 0)
            val savedBranch = branchesFromApi.firstOrNull { it.id == savedBranchId }
            if (savedBranch != null) repository.saveSelectedBranch(
                com.example.ukomp.data.model.BranchItem(
                    savedBranch.id, savedBranch.code, savedBranch.name,
                    savedBranch.address, savedBranch.city, savedBranch.phone, savedBranch.isActive
                )
            )
            // Belum memilih cabang: muat katalog cabang pertama agar aplikasi tidak kosong,
            // tetapi pemilih cabang tetap muncul sampai pelanggan memilih.
            val activeBranch = savedBranch ?: branchesFromApi.firstOrNull()
            val branchId = activeBranch?.id

            val roomResponse = repository.rooms(token, branchId)
            if (roomResponse.data == null) throw IllegalStateException(roomResponse.message ?: "Gagal memuat ruangan.")
            val roomsFromApi = roomResponse.data.data.map {
                RoomOption(
                    it.id, it.name, it.type, it.price_per_hour,
                    photos = (if (!it.photos.isNullOrEmpty()) it.photos!! else listOfNotNull(it.cover_url?.let { url -> com.example.ukomp.data.model.RoomPhotoItem(0, url, null, true) }))
                        .sortedByDescending { photo -> photo.is_cover }
                        .mapNotNull { photo -> photo.url }
                )
            }
            val photosByRoom = roomsFromApi.associate { room ->
                room.id to room.photos.ifEmpty { _state.value.roomPhotos[room.id].orEmpty() }
            }

            val categoryResponse = repository.fnbCategories(token, branchId)
            if (categoryResponse.data == null) throw IllegalStateException(categoryResponse.message ?: "Gagal memuat menu.")
            val menuFromApi = categoryResponse.data?.flatMap { cat ->
                cat.items?.map { item ->
                    val category = when (cat.name) { "Makanan" -> MenuCategory.FOOD; "Minuman" -> MenuCategory.DRINK; else -> MenuCategory.SNACK }
                    MenuItem(item.id, item.name, item.price, category)
                } ?: emptyList()
            } ?: emptyList()

            val bundleResponse = repository.bundles(token, branchId)
            if (bundleResponse.data == null) throw IllegalStateException(bundleResponse.message ?: "Gagal memuat paket.")
            val bundlesFromApi = bundleResponse.data?.map { item ->
                BundleOption(
                    id = item.id,
                    name = item.name,
                    detail = item.included_description,
                    price = item.price,
                    roomType = item.room_type,
                    duration = item.duration_hours,
                    includes = item.fnb_items.map { fnb -> BundleInclude(fnb.name, fnb.pivot?.quantity ?: 1) }
                )
            } ?: emptyList()
            val roomsCached = roomResponse.data.data.map { RoomEntity(it.id, it.name, it.type, it.price_per_hour, it.status, it.is_closed, branchId = branchId ?: 0) }
            val fnbCached = categoryResponse.data?.flatMap { category -> category.items.orEmpty().map { item -> FnbEntity(item.id, item.category_id ?: category.id, category.name, item.name, item.price, item.is_available, branchId = branchId ?: 0) } } ?: emptyList()
            val bundlesCached = bundleResponse.data?.map { BundleEntity(it.id, it.name, it.included_description, it.price, it.room_type, it.duration_hours, it.is_active, branchId = branchId ?: 0) } ?: emptyList()

            val hoursResponse = repository.operatingHours(token, branchId)
            if (hoursResponse.data == null) throw IllegalStateException(hoursResponse.message ?: "Gagal memuat jam operasional.")

            // Tanggal tutup dari panel admin: kegagalan memuatnya tidak boleh
            // menggagalkan seluruh Beranda, cukup dilewati.
            val closures = repository.closures(token, branchId).data.orEmpty()
            val hoursList = hoursResponse.data.orEmpty()
            val hours = hoursList.filter { it.is_open && it.open_time != null && it.close_time != null }.associate { it.day_of_week to (it.open_time!!.take(5) to it.close_time!!.take(5)) }
            val openDays = hoursList.associate { it.day_of_week to it.is_open }
            val cachedHours = hoursList.map { OperatingHourEntity(it.day_of_week, it.open_time, it.close_time, it.is_open, branchId = branchId ?: 0) }

            val bookingsResponse = repository.bookings(token)
            if (bookingsResponse.data == null) throw IllegalStateException(bookingsResponse.message ?: "Gagal memuat booking.")
            val bookingItems = bookingsResponse.data!!.data
            val serverBookings = bookingItems.map { b ->
                val trx = b.transaction
                val ticket = b.ticket
                val fnb = b.items
                val foodDescription = fnb?.joinToString(";") { "${it.item_name}:${it.quantity}" } ?: ""
                Booking(
                    id = b.booking_code,
                    room = b.room?.name ?: b.room?.type ?: "",
                    date = b.booking_date,
                    time = b.start_time.take(5),
                    duration = b.duration_hours,
                    roomPrice = b.room_price_per_hour,
                    food = foodDescription,
                    foodTotal = b.fnb_subtotal,
                    bundle = b.bundle?.name ?: "",
                    bundlePrice = b.bundle_price,
                    paid = trx?.payment_status == "paid",
                    paymentMethod = trx?.payment_method ?: "cash_at_counter",
                    paymentStatus = trx?.payment_status ?: "pending",
                    amount = b.total_amount,
                    serverId = b.id,
                    ticketStatus = ticket?.status ?: "unpaid",
                    bookingStatus = b.status,
                    pendingSync = false,
                    midtransOrderId = trx?.midtrans_transaction_id,
                    snapToken = trx?.snap_token,
                    checkedInAt = ticket?.checked_in_at,
                    checkedOutAt = ticket?.checked_out_at,
                    branch = b.branch?.name ?: ""
                )
            }

            kotlinx.coroutines.runBlocking {
                repository.cacheCatalog(roomsCached, fnbCached, bundlesCached)
                repository.cacheOperatingHours(cachedHours)
                repository.syncRemoteBookings(resolvedUserId, bookingItems)
                repository.cacheProfile(profile)
            }
            val pendingCount = kotlinx.coroutines.runBlocking { repository.pendingSyncCount(resolvedUserId) }
            val conflict = flush.failed > 0
            val message = when {
                conflict -> "Sebagian perubahan ditolak server: ${flush.errors.firstOrNull() ?: "periksa kembali data."}"
                flush.sent > 0 -> "Berhasil mengirim ${flush.sent} perubahan tertunda."
                pendingCount > 0 -> "Online · $pendingCount perubahan menunggu sinkronisasi."
                else -> "Online · data tersinkron."
            }
            val newlyUsed = CheckInNotifier.notifyNewCheckIns(getApplication(), serverBookings, resolvedUserId)
            val usedNotice = newlyUsed.lastOrNull()
            mainHandler.post { update { it.copy(rooms = roomsFromApi, roomPhotos = photosByRoom, menuItems = menuFromApi, bundles = bundlesFromApi, operatingHours = hours, operatingDays = openDays, closures = closures, bookings = serverBookings, usedTicketCode = usedNotice?.id ?: it.usedTicketCode, usedTicketRoom = usedNotice?.room ?: it.usedTicketRoom, userId = resolvedUserId, name = profile?.name ?: it.name, email = profile?.email ?: it.email, branches = branchesFromApi, selectedBranchId = savedBranch?.id, branchName = savedBranch?.name ?: "", branchCity = savedBranch?.city ?: "", branchAddress = savedBranch?.address ?: "", loading = false, refreshing = false, syncStatus = if (conflict) "conflict" else "online", pendingSyncCount = pendingCount, message = message, catalogRooms = roomsFromApi) } }
        }, { error -> update { it.copy(loading = false, refreshing = false, syncStatus = if (networkMonitor.isOnline()) "error" else "offline", message = error) } })
    }

    fun logout() {
        val current = _state.value
        apiCall({
            runCatching { repository.logout(current.token) }
            kotlinx.coroutines.runBlocking { repository.clearUserCache(current.userId) }
            clearSessionPrefs()
            mainHandler.post { update { UiState() } }
        })
    }
    /** Pelanggan memilih cabang: simpan, kosongkan katalog lama, lalu muat ulang. */
    fun selectBranch(branch: BranchOption) {
        repository.saveSelectedBranch(
            com.example.ukomp.data.model.BranchItem(
                branch.id, branch.code, branch.name,
                branch.address, branch.city, branch.phone, branch.isActive
            )
        )
        update {
            it.copy(
                selectedBranchId = branch.id,
                branchName = branch.name,
                branchCity = branch.city,
                branchAddress = branch.address,
                cart = emptyMap(),
                selectedRoom = "",
                selectedRoomId = null,
                selectedBundle = "",
                selectedBundleId = null,
                availableRooms = emptyList(),
                availableRoomsLoaded = false,
                availabilityNote = "",
                rooms = emptyList(),
                menuItems = emptyList(),
                bundles = emptyList(),
                operatingHours = emptyMap(),
                operatingDays = emptyMap(),
                closures = emptyList(),
                roomPhotos = emptyMap(),
                catalogRooms = emptyList(),
                message = "Cabang aktif: ${branch.name}."
            )
        }
        apiCall({ kotlinx.coroutines.runBlocking { repository.clearCatalog() } })
        refreshServerData()
    }

    // Memilih room biasa berarti keluar dari mode paket.
    fun setRoom(room: RoomOption) = update { it.copy(selectedRoom = room.name, selectedRoomId = room.id, selectedBundle = "", selectedBundleId = null) }

    fun setDate(value: String) = update { state ->
        val hours = state.hoursFor(value)
        val nextTime = when {
            hours == null -> state.selectedTime
            isStartTimeValid(hours, state.selectedTime, state.duration) -> state.selectedTime
            else -> latestStartTime(hours, state.duration) ?: hours.first
        }
        state.copy(selectedDate = value, selectedTime = nextTime)
    }

    fun setTime(value: String): Boolean {
        val current = _state.value
        val hours = current.hoursFor(current.selectedDate)
        if (!isStartTimeValid(hours, value, current.duration)) return false
        update { it.copy(selectedTime = value) }
        return true
    }

    /** Jam mulai paket memakai durasi paket, bukan durasi room biasa. */
    fun setBundleTime(value: String, durationHours: Int): Boolean {
        val current = _state.value
        val hours = current.hoursFor(current.selectedDate)
        if (!isStartTimeValid(hours, value, durationHours)) return false
        update { it.copy(selectedTime = value) }
        return true
    }

    fun setDuration(value: Int) = update { state ->
        val hours = state.hoursFor(state.selectedDate)
        val nextTime = when {
            hours == null -> state.selectedTime
            isStartTimeValid(hours, state.selectedTime, value) -> state.selectedTime
            else -> latestStartTime(hours, value) ?: state.selectedTime
        }
        state.copy(duration = value, selectedTime = nextTime)
    }

    fun refreshAvailability() {
        val current = _state.value
        val isoDate = isoDateOf(current.selectedDate)
        if (current.token.isBlank() || isoDate == null || current.selectedTime.isBlank()) {
            update { it.copy(availableRooms = emptyList(), availableRoomsLoaded = false, availabilityNote = "") }
            return
        }
        if (!networkMonitor.isOnline()) {
            update { it.copy(availableRoomsLoaded = false, availabilityNote = "Sedang offline. Ketersediaan ruangan diperiksa ulang setelah online.") }
            return
        }
        val token = current.token
        val startTime = current.selectedTime
        val duration = current.duration
        apiCall({
            val result = repository.availableRooms(token, isoDate, startTime, duration, current.selectedBranchId)
            val rooms = result.data
            if (rooms == null) throw IllegalStateException(result.message ?: "Gagal memeriksa ketersediaan ruangan.")
            val photoMap = _state.value.roomPhotos
            val options = rooms.map {
                RoomOption(
                    it.id, it.name, it.type, it.price_per_hour, it.remaining,
                    photos = it.photos.orEmpty().mapNotNull { photo -> photo.url }.ifEmpty { photoMap[it.id].orEmpty() }
                )
            }
            mainHandler.post {
                update { state ->
                    val stillSelected = state.selectedRoomId?.takeIf { id -> options.any { it.id == id } }
                    state.copy(
                        availableRooms = options,
                        availableRoomsLoaded = true,
                        availabilityNote = "",
                        selectedRoomId = stillSelected,
                        selectedRoom = if (stillSelected == null) "" else state.selectedRoom
                    )
                }
            }
        }, { error -> mainHandler.post { update { it.copy(availableRooms = emptyList(), availableRoomsLoaded = false, availabilityNote = error) } } })
    }

    fun loadRoomCategories() {
        val s = _state.value
        if (s.token.isBlank()) return
        apiCall({
            val result = repository.roomCategories(s.token)
            val categories = result.data ?: throw IllegalStateException(result.message ?: "Gagal memuat kategori ruangan.")
            mainHandler.post { update { it.copy(roomCategories = categories) } }
        }, { error -> mainHandler.post { update { it.copy(roomCategories = emptyList(), roomDetailError = error) } } })
    }

    fun loadRoomDetail(categoryId: Int) {
        val s = _state.value
        if (s.token.isBlank()) return
        update { it.copy(roomDetailLoading = true, roomDetailError = "", roomCategoryDetail = null) }
        apiCall({
            val result = repository.roomCategoryDetail(s.token, categoryId)
            val detail = result.data ?: throw IllegalStateException(result.message ?: "Gagal memuat detail ruangan.")
            mainHandler.post { update { it.copy(roomDetailLoading = false, roomCategoryDetail = detail, roomDetailError = "") } }
        }, { error -> mainHandler.post { update { it.copy(roomDetailLoading = false, roomCategoryDetail = null, roomDetailError = error) } } })
    }

    fun clearRoomDetail() = update { it.copy(roomCategoryDetail = null, roomDetailLoading = false, roomDetailError = "") }

    private fun UiState.hoursFor(date: String): Pair<String, String>? = dayOfWeekFrom(date)?.let { operatingHours[it] }
    fun addMenu(itemId: Int) = update { it.copy(cart = it.cart + (itemId to ((it.cart[itemId] ?: 0) + 1))) }
    fun removeMenu(itemId: Int) = update { it.copy(cart = it.cart.toMutableMap().also { map -> if ((map[itemId] ?: 0) <= 1) map.remove(itemId) else map[itemId] = map[itemId]!! - 1 }) }
    fun chooseBundle(bundle: String) = update { it.copy(selectedBundle = bundle) }

    fun chooseBundle(id: Int, name: String) = update { it.copy(selectedBundle = name, selectedBundleId = id) }
    fun clearMessage() = update { it.copy(message = "") }
    fun dismissUsedTicketNotice() = update { it.copy(usedTicketCode = "", usedTicketRoom = "") }

    fun saveProfile(name: String) {
        val s = _state.value
        val clean = name.trim().replace(Regex("\\s+"), " ")
        if (!isValidPersonName(clean)) {
            update { it.copy(message = "Nama hanya boleh berisi huruf dan spasi (2-30 karakter).") }
            return
        }
        if (!networkMonitor.isOnline()) {
            apiCall({
                kotlinx.coroutines.runBlocking { repository.enqueueProfileChange(s.userId, clean) }
                mainHandler.post { update { it.copy(name = clean, isOnline = false, syncStatus = "offline", message = "Perubahan profil disimpan offline. Akan dikirim otomatis saat online.") } }
            })
            return
        }
        apiCall({
            val result = repository.updateProfile(s.token, clean)
            if (result.data == null) throw IllegalStateException(result.message ?: "Gagal memperbarui profil.")
            mainHandler.post {
                preferences.edit().putString("name", clean).apply()
                update { it.copy(name = result.data.name, message = "Profil berhasil diperbarui.") }
                kotlinx.coroutines.runBlocking { repository.cacheProfile(result.data) }
            }
        })
    }

    fun setPaymentChannel(channel: String) { update { it.copy(paymentChannel = channel) } }


    /** Kembalikan form booking ke kondisi awal setelah booking berhasil dibuat. */
    private fun resetBookingForm() = update {
        it.copy(
            selectedRoom = "",
            selectedRoomId = null,
            selectedDate = "",
            selectedTime = "",
            duration = 2,
            cart = emptyMap(),
            selectedBundle = "",
            selectedBundleId = null,
            availableRooms = emptyList(),
            availableRoomsLoaded = false,
            availabilityNote = "",
            paymentChannel = ""
        )
    }

    fun createBooking(method: String = "cash_at_counter", done: (Boolean, String, Int?) -> Unit) {
        val s = _state.value

        // Kalau customer memilih paket bundling, room dan jam ditentukan server.
        val packageBundle = s.bundles.firstOrNull { it.id == s.selectedBundleId }
        if (packageBundle != null) {
            submitPackageBooking(packageBundle, method, done)
            return
        }

        val roomId = s.selectedRoomId ?: s.rooms.firstOrNull { it.name == s.selectedRoom }?.id
        if (roomId == null) { mainHandler.post { update { it.copy(message = "Pilih ruangan yang tersedia terlebih dahulu.", loading = false) } }; done(false, "Pilih ruangan yang tersedia terlebih dahulu.", null); return }
        val date = isoDateOf(s.selectedDate)
        if (date == null) { mainHandler.post { update { it.copy(message = "Tanggal booking tidak valid.", loading = false) } }; done(false, "Tanggal booking tidak valid.", null); return }
        val bookingDate = parseBookingDate(s.selectedDate) ?: Date()
        val maxDate = runCatching {
            Calendar.getInstance().apply { add(Calendar.DAY_OF_MONTH, 7) }
        }.getOrNull()?.time ?: Date()
        if (bookingDate.time > maxDate.time) { mainHandler.post { update { it.copy(message = "Booking hanya dapat dibuat maksimal 1 minggu ke depan.", loading = false) } }; done(false, "Booking hanya dapat dibuat maksimal 1 minggu ke depan.", null); return }
        val end = endSlot(s.selectedTime, s.duration)
        if (s.selectedTime.isBlank() || end == null) { mainHandler.post { update { it.copy(message = "Pilih jam mulai dan durasi terlebih dahulu.", loading = false) } }; done(false, "Pilih jam mulai dan durasi terlebih dahulu.", null); return }
        if (end <= s.selectedTime) { mainHandler.post { update { it.copy(message = "Booking tidak boleh melewati tengah malam.", loading = false) } }; done(false, "Booking tidak boleh melewati tengah malam.", null); return }
        val operating = s.hoursFor(s.selectedDate)
        if (operating == null) { mainHandler.post { update { it.copy(message = "Jam operasional belum diatur atau tempat tutup pada tanggal ini.", loading = false) } }; done(false, "Jam operasional belum diatur atau tempat tutup pada tanggal ini.", null); return }
        if (s.selectedTime < operating.first || end > operating.second) { mainHandler.post { update { it.copy(message = "Jadwal di luar jam operasional.", loading = false) } }; done(false, "Jadwal di luar jam operasional.", null); return }
        val items = s.cart.map { (itemId, qty) -> BookingItemRequest(itemId, qty) }
        val bundleId = s.bundles.firstOrNull { it.name == s.selectedBundle }?.id
        if (isStartTimeAlreadyPassed(s.selectedDate, s.selectedTime)) {
            mainHandler.post { update { it.copy(message = "Jam mulai sudah lewat. Pilih jam yang masih akan datang.", loading = false) } }
            done(false, "Jam mulai sudah lewat. Pilih jam yang masih akan datang.", null)
            return
        }
        val request = BookingRequest(room_id = roomId, booking_date = date, start_time = s.selectedTime, end_time = end, duration_hours = s.duration, payment_method = method, bundle_id = bundleId, branch_id = s.selectedBranchId, items = items)
        if (!networkMonitor.isOnline()) {
            update { it.copy(loading = true, message = "Menyimpan booking offline…") }
            apiCall({
                kotlinx.coroutines.runBlocking { repository.enqueueBooking(s.userId, request) }
                mainHandler.post {
                    update { it.copy(loading = false, isOnline = false, syncStatus = "offline", message = "Booking disimpan offline. Akan dikirim otomatis saat koneksi pulih.") }
                    resetBookingForm()
                    done(false, "offline-queued", null)
                }
            })
            return
        }
        update { it.copy(loading = true, message = "Mengirim booking…") }
        apiCall({
            val result = repository.storeBooking(s.token, request)
            val booking = result.data ?: throw IllegalStateException(result.message ?: "Booking gagal.")
            mainHandler.post {
                update { it.copy(loading = false, message = if (method == "midtrans") "Booking dibuat. Menyiapkan pembayaran…" else "Booking dibuat. Pembayaran belum lunas.") }
                resetBookingForm()
                refreshServerData(); done(true, booking.booking_code, booking.id)
            }
        }, { error -> mainHandler.post { update { it.copy(loading = false, message = error) }; done(false, error, null) } })
    }

    /** Booking paket bundling: customer hanya memilih tanggal dan F&B tambahan. */
    private fun submitPackageBooking(bundle: BundleOption, method: String, done: (Boolean, String, Int?) -> Unit) {
        val s = _state.value
        val date = isoDateOf(s.selectedDate)
        if (date == null) {
            mainHandler.post { update { it.copy(message = "Pilih tanggal bermain terlebih dahulu.", loading = false) } }
            done(false, "Pilih tanggal bermain terlebih dahulu.", null)
            return
        }
        val bookingDate = parseBookingDate(s.selectedDate) ?: Date()
        val maxDate = runCatching { Calendar.getInstance().apply { add(Calendar.DAY_OF_MONTH, 7) }.time }.getOrNull() ?: Date()
        if (bookingDate.time > maxDate.time) {
            mainHandler.post { update { it.copy(message = "Booking hanya dapat dibuat maksimal 1 minggu ke depan.", loading = false) } }
            done(false, "Booking hanya dapat dibuat maksimal 1 minggu ke depan.", null)
            return
        }
        val startOfToday = Calendar.getInstance().apply {
            set(Calendar.HOUR_OF_DAY, 0)
            set(Calendar.MINUTE, 0)
            set(Calendar.SECOND, 0)
            set(Calendar.MILLISECOND, 0)
        }
        if (bookingDate.time < startOfToday.timeInMillis) {
            mainHandler.post { update { it.copy(message = "Tanggal sudah lewat. Pilih tanggal lain.", loading = false) } }
            done(false, "Tanggal sudah lewat. Pilih tanggal lain.", null)
            return
        }
        if (s.hoursFor(s.selectedDate) == null) {
            mainHandler.post { update { it.copy(message = "Tempat tutup pada tanggal yang dipilih.", loading = false) } }
            done(false, "Tempat tutup pada tanggal yang dipilih.", null)
            return
        }

        if (s.selectedTime.isBlank()) {
            mainHandler.post { update { it.copy(message = "Pilih jam mulai terlebih dahulu.", loading = false) } }
            done(false, "Pilih jam mulai terlebih dahulu.", null)
            return
        }
        if (isStartTimeAlreadyPassed(s.selectedDate, s.selectedTime)) {
            mainHandler.post { update { it.copy(message = "Jam mulai sudah lewat. Pilih jam lain.", loading = false) } }
            done(false, "Jam mulai sudah lewat. Pilih jam lain.", null)
            return
        }

        val items = s.cart.map { (itemId, qty) -> BookingItemRequest(itemId, qty) }
        val request = BookingRequest(
            booking_date = date,
            start_time = s.selectedTime,
            payment_method = method,
            bundle_id = bundle.id,
            branch_id = s.selectedBranchId,
            items = items
        )

        if (!networkMonitor.isOnline()) {
            update { it.copy(loading = true, message = "Menyimpan booking offline…") }
            apiCall({
                kotlinx.coroutines.runBlocking { repository.enqueueBooking(s.userId, request) }
                mainHandler.post {
                    update {
                        it.copy(
                            loading = false,
                            isOnline = false,
                            syncStatus = "offline",
                            message = "Booking paket disimpan offline. Akan dikirim otomatis saat koneksi pulih."
                        )
                    }
                    resetBookingForm()
                    done(false, "offline-queued", null)
                }
            })
            return
        }

        update { it.copy(loading = true, message = "Mengirim booking paket…") }
        apiCall({
            val result = repository.storeBooking(s.token, request)
            val booking = result.data ?: throw IllegalStateException(result.message ?: "Booking gagal.")
            mainHandler.post {
                update {
                    it.copy(
                        loading = false,
                        message = if (method == "midtrans") "Booking paket dibuat. Menyiapkan pembayaran…" else "Booking paket dibuat. Pembayaran belum lunas."
                    )
                }
                resetBookingForm()
                refreshServerData()
                done(true, booking.booking_code, booking.id)
            }
        }, { error -> mainHandler.post { update { it.copy(loading = false, message = error) }; done(false, error, null) } })
    }

    fun startMidtransPayment(activity: Activity, bookingServerId: Int, bookingCode: String) {
        val s = _state.value
        if (!networkMonitor.isOnline()) { update { it.copy(message = "Perlu koneksi internet untuk pembayaran online.") }; return }
        update { it.copy(paymentLoading = true, message = "Menyiapkan pembayaran Midtrans…") }
        apiCall({
            val req = MidtransTransactionRequest(
                booking_id = bookingServerId,
                payment_method = s.paymentChannel.ifBlank { "midtrans" },
                customer_name = s.name.trim().ifBlank { "Player" },
                customer_email = s.email
            )
            val res = repository.createMidtransTransaction(s.token, req)
            val snap = res.data ?: throw IllegalStateException(res.message ?: "Gagal membuat transaksi Midtrans.")
            mainHandler.post {
                update { it.copy(paymentLoading = false, message = "Membuka Midtrans Payment Sheet…") }
                runCatching {
                    UiKitApi.Builder()
                        .withContext(activity.applicationContext)
                        .withMerchantClientKey(BuildConfig.MIDTRANS_CLIENT_KEY)
                        .withMerchantUrl(BuildConfig.BOOKPLAY_API_BASE_URL.trimEnd('/').removeSuffix("/api/v1"))
                        .enableLog(BuildConfig.DEBUG)
                        .withColorTheme(CustomColorTheme("#FF725E", "#102A43", "#102A43"))
                        .build()
                    val launcher = (activity as? MainActivity)?.midtransLauncher
                        ?: throw IllegalStateException("Midtrans launcher tidak tersedia.")
                    UiKitApi.getDefaultInstance().startPaymentUiFlow(
                        activity = activity,
                        launcher = launcher,
                        snapToken = snap.snap_token
                    )
                }.onFailure { e ->
                    update { it.copy(message = "Gagal membuka pembayaran: ${e.message}") }
                }
            }
        }, { error -> mainHandler.post { update { it.copy(paymentLoading = false, message = error) } } })
    }

    fun onMidtransResult(status: String?) {
        when (status) {
            UiKitConstants.STATUS_SUCCESS -> update { it.copy(message = "Pembayaran berhasil. Memperbarui status…") }
            UiKitConstants.STATUS_PENDING -> update { it.copy(message = "Pembayaran menunggu penyelesaian (pending).") }
            UiKitConstants.STATUS_FAILED -> update { it.copy(message = "Pembayaran gagal. Silakan coba lagi.") }
            UiKitConstants.STATUS_CANCELED -> update { it.copy(message = "Pembayaran dibatalkan.") }
            UiKitConstants.STATUS_INVALID -> update { it.copy(message = "Transaksi tidak valid.") }
            else -> {}
        }
        refreshServerData()
    }


    fun confirmPayment(id: String, method: String) { update { it.copy(message = "Pembayaran hanya dapat dikonfirmasi oleh admin/operator.") } }
    fun rescheduleBooking(id: Int, bookingDate: String, startTime: String, done: (Boolean, String) -> Unit = { _, _ -> }) {
        val s = _state.value
        if (s.token.isBlank()) return
        update { it.copy(rescheduleLoading = true, rescheduleMessage = "") }
        apiCall({
            val result = repository.rescheduleBooking(s.token, id, RescheduleBookingRequest(bookingDate, startTime), repository.newOperationId())
            if (result.data == null) throw IllegalStateException(result.message ?: "Reschedule gagal.")
            mainHandler.post {
                update { it.copy(rescheduleLoading = false) }
                done(true, "Jadwal booking berhasil diperbarui.")
            }
            refreshServerData()
        }, { error ->
            mainHandler.post {
                update { it.copy(rescheduleLoading = false) }
                done(false, error)
            }
        })
    }

    fun cancel(id: Int) {
        val s = _state.value
        if (!networkMonitor.isOnline()) {
            apiCall({
                kotlinx.coroutines.runBlocking { repository.enqueueCancellation(s.userId, id) }
                mainHandler.post { update { it.copy(isOnline = false, syncStatus = "offline", message = "Pembatalan disimpan offline. Akan dikirim otomatis saat koneksi pulih.") } }
            })
            return
        }
        apiCall({ val result = repository.cancelBooking(s.token, id); if (result.data == null) throw IllegalStateException(result.message ?: "Pembatalan gagal."); refreshServerData() })
    }
}
