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

enum class MenuCategory(val title: String) { FOOD("Makanan"), DRINK("Minuman"), SNACK("Snack") }

data class MenuItem(val id: Int, val name: String, val price: Int, val category: MenuCategory) {
    constructor(name: String, price: Int, category: MenuCategory) : this(0, name, price, category)
}
data class RoomOption(val id: Int, val name: String, val type: String, val price: Int, val remaining: Int? = null, val photos: List<String> = emptyList())
data class BundleInclude(val name: String, val quantity: Int)
data class BundleOption(
    val id: Int,
    val name: String,
    val detail: String,
    val price: Int,
    val roomType: String,
    val duration: Int,
    val includes: List<BundleInclude> = emptyList()
)
data class BranchOption(
    val id: Int,
    val code: String,
    val name: String,
    val city: String = "",
    val address: String = "",
    val phone: String = "",
    val isActive: Boolean = true
)

data class Booking(
    val id: String, val room: String, val date: String, val time: String, val duration: Int,
    val roomPrice: Int, val food: String, val foodTotal: Int, val bundle: String, val bundlePrice: Int,
    val paid: Boolean, val paymentMethod: String = "cash", val paymentStatus: String = if (paid) "paid" else "pending",
    val amount: Int = roomPrice * duration + foodTotal + bundlePrice, val paidAt: String? = null,
    val serverId: Int = 0, val ticketStatus: String = "unpaid", val bookingStatus: String = "pending",
    val pendingSync: Boolean = false,
    val midtransOrderId: String? = null,
    val snapToken: String? = null,
    val checkedInAt: String? = null,
    val checkedOutAt: String? = null,
    val items: List<com.example.ukomp.data.model.BookingItemLine> = emptyList(),
    val branch: String = ""
) {
    val total: Int get() = amount
    val isPlaying: Boolean get() = checkedInAt != null && checkedOutAt == null
    val isSessionDone: Boolean get() = checkedOutAt != null
}

data class UiState(
    val loggedIn: Boolean = false, val email: String = "", val name: String = "", val selectedRoom: String = "",
    val selectedRoomId: Int? = null, val selectedDate: String = "", val selectedTime: String = "",
    val operatingHours: Map<Int, Pair<String, String>> = emptyMap(), val operatingDays: Map<Int, Boolean> = emptyMap(), val duration: Int = 2, val cart: Map<Int, Int> = emptyMap(),
    val selectedBundle: String = "", val selectedBundleId: Int? = null, val bookings: List<Booking> = emptyList(), val rooms: List<RoomOption> = emptyList(),
    val availableRooms: List<RoomOption> = emptyList(), val availableRoomsLoaded: Boolean = false, val availabilityNote: String = "",
    val menuItems: List<MenuItem> = emptyList(), val bundles: List<BundleOption> = emptyList(), val token: String = "",
    val loading: Boolean = false, val message: String = "", val userId: Int = 0, val refreshing: Boolean = false,
    val syncStatus: String = "idle", val pendingSyncCount: Int = 0, val isOnline: Boolean = true,
    val paymentLoading: Boolean = false, val paymentChannel: String = "",
    val roomCategories: List<RoomCategoryDetail> = emptyList(), val roomCategoryDetail: RoomCategoryDetail? = null,
    val roomDetailLoading: Boolean = false, val roomDetailError: String = "",
    val rescheduleLoading: Boolean = false, val rescheduleMessage: String = "",
    val pendingOtpEmail: String? = null, val otpResendAvailableAt: Long = 0L,
    val roomPhotos: Map<Int, List<String>> = emptyMap(),
    val catalogRooms: List<RoomOption> = emptyList(),
    val branches: List<BranchOption> = emptyList(),
    val selectedBranchId: Int? = null,
    val branchName: String = "",
    val branchCity: String = "",
    val branchAddress: String = "",
    // Dialog "Tiket sudah terpakai" sekali tampil saat admin memindai tiket.
    val usedTicketCode: String = "",
    val usedTicketRoom: String = "",
    // Pengaturan aplikasi (nama usaha, kontak CS, kebijakan) untuk halaman Tentang.
    val appSettings: AppSettings? = null
)

class BookPlayViewModel(app: Application) : AndroidViewModel(app) {
    private val preferences = app.getSharedPreferences("playbook_data", Context.MODE_PRIVATE)
    private val repository = BookPlayRepository(app)
    private val networkMonitor = NetworkMonitor(app)
    private val _state = MutableStateFlow(loadState())
    val state = _state.asStateFlow()
    private val mainHandler = Handler(Looper.getMainLooper())
    private var wasOnline = networkMonitor.isOnline()

    init {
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
                    preferences.edit().remove("apiToken").remove("email").remove("name").remove("userId").apply()
                    mainHandler.post { update { UiState() } }
                }
                onError(e.message ?: "Tidak dapat terhubung ke server.")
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
            mainHandler.post { update { it.copy(rooms = roomsFromApi, roomPhotos = photosByRoom, menuItems = menuFromApi, bundles = bundlesFromApi, operatingHours = hours, operatingDays = openDays, bookings = serverBookings, usedTicketCode = usedNotice?.id ?: it.usedTicketCode, usedTicketRoom = usedNotice?.room ?: it.usedTicketRoom, userId = resolvedUserId, name = profile?.name ?: it.name, email = profile?.email ?: it.email, branches = branchesFromApi, selectedBranchId = savedBranch?.id, branchName = savedBranch?.name ?: "", branchCity = savedBranch?.city ?: "", branchAddress = savedBranch?.address ?: "", loading = false, refreshing = false, syncStatus = if (conflict) "conflict" else "online", pendingSyncCount = pendingCount, message = message, catalogRooms = roomsFromApi) } }
        }, { error -> update { it.copy(loading = false, refreshing = false, syncStatus = if (networkMonitor.isOnline()) "error" else "offline", message = error) } })
    }

    fun logout() {
        val current = _state.value
        apiCall({
            runCatching { repository.logout(current.token) }
            kotlinx.coroutines.runBlocking { repository.clearUserCache(current.userId) }
            preferences.edit().remove("apiToken").remove("email").remove("name").remove("userId").apply()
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

class MainActivity : AppCompatActivity() {
    lateinit var midtransLauncher: androidx.activity.result.ActivityResultLauncher<android.content.Intent>
    private val vmHolder: BookPlayViewModel by lazy { androidx.lifecycle.ViewModelProvider(this)[BookPlayViewModel::class.java] }

    override fun onResume() {
        super.onResume()
        // Segera periksa tiket saat aplikasi kembali aktif, jangan tunggu loop.
        vmHolder.pollTicketStatus()
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        // Cache foto di memori + disk agar galeri konsisten, termasuk saat offline.
        RoomImageCache.install(applicationContext)
        midtransLauncher = registerForActivityResult(androidx.activity.result.contract.ActivityResultContracts.StartActivityForResult()) { result ->
            val status = result?.data?.getStringExtra(UiKitConstants.KEY_TRANSACTION_RESULT)
                ?: result?.data?.getStringExtra("status")
            vmHolder.onMidtransResult(status)
        }
        runCatching {
            UiKitApi.Builder()
                .withContext(applicationContext)
                .withMerchantClientKey(BuildConfig.MIDTRANS_CLIENT_KEY)
                .withMerchantUrl(BuildConfig.BOOKPLAY_API_BASE_URL.trimEnd('/').removeSuffix("/api/v1"))
                .enableLog(BuildConfig.DEBUG)
                .withColorTheme(CustomColorTheme("#FF725E", "#102A43", "#102A43"))
                .build()
        }
        CheckInNotifier.ensureChannel(this)
        if (android.os.Build.VERSION.SDK_INT >= 33 &&
            checkSelfPermission(android.Manifest.permission.POST_NOTIFICATIONS) != android.content.pm.PackageManager.PERMISSION_GRANTED
        ) {
            requestPermissions(arrayOf(android.Manifest.permission.POST_NOTIFICATIONS), 1001)
        }
        enableEdgeToEdge()
        setContent { UkompTheme { PlayBookApp(vmHolder) } }
        consumePaymentDeepLink(intent)
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        consumePaymentDeepLink(intent)
    }

    // The Snap finish page redirects to ukomp://payment/finish?... so the app
    // resumes even when the payment WebView never returns a result.
    private fun consumePaymentDeepLink(intent: Intent?) {
        val data = intent?.data ?: return
        if (!data.scheme.equals("ukomp", ignoreCase = true) || !data.host.equals("payment", ignoreCase = true)) return
        intent.data = null
        val transactionStatus = data.getQueryParameter("transaction_status").orEmpty().lowercase(Locale.ROOT)
        val statusCode = data.getQueryParameter("status_code").orEmpty()
        val status = when (transactionStatus) {
            "settlement" -> UiKitConstants.STATUS_SUCCESS
            "capture" -> if (statusCode == "200") UiKitConstants.STATUS_SUCCESS else UiKitConstants.STATUS_PENDING
            "pending" -> UiKitConstants.STATUS_PENDING
            "cancel" -> UiKitConstants.STATUS_CANCELED
            "deny", "failure", "expire", "expired" -> UiKitConstants.STATUS_FAILED
            else -> null
        }
        vmHolder.onMidtransResult(status)
    }
}

@Composable
fun PlayBookApp(vm: BookPlayViewModel = viewModel()) {
    val state by vm.state.collectAsState()
    // Mode admin berdiri sendiri: token admin tidak pernah menimpa sesi pelanggan.
    var adminMode by remember { mutableStateOf(false) }

    if (adminMode) {
        AdminApp(onClose = { adminMode = false })
        return
    }
    var splash by remember { mutableStateOf(true) }
    LaunchedEffect(state.loggedIn) { if (state.loggedIn) vm.refreshServerData() }
    LaunchedEffect(Unit) { kotlinx.coroutines.delay(700); splash = false }
    if (splash) Splash() else {
        if (state.usedTicketCode.isNotBlank()) {
            AlertDialog(
                onDismissRequest = { vm.dismissUsedTicketNotice() },
                title = { Text("Tiket sudah terpakai") },
                text = {
                    Text(
                        "Tiket ${state.usedTicketCode}" +
                            (if (state.usedTicketRoom.isNotBlank()) " (${state.usedTicketRoom})" else "") +
                            " sudah dipindai admin. Tiket ini tidak bisa dipindai lagi."
                    )
                },
                confirmButton = {
                    TextButton({ vm.dismissUsedTicketNotice() }) { Text("Mengerti") }
                }
            )
        }
        val nav = rememberNavController()
        LaunchedEffect(state.loggedIn, state.selectedBranchId, state.branches.size) {
            if (state.loggedIn && state.selectedBranchId == null && state.branches.isNotEmpty()) {
                nav.navigate("cabang") { launchSingleTop = true }
            }
        }
        NavHost(nav, if (state.loggedIn) "beranda" else "akun") {
            composable("akun") { val context = androidx.compose.ui.platform.LocalContext.current; AuthScreen(state, { email, password, nickname, register, captchaToken, done -> vm.authenticate(email, password, nickname, register, captchaToken) { ok, error -> if (ok) { nav.navigate("beranda") { popUpTo("akun") { inclusive = true } }; done("") } else done(error) } }, { vm.googleLogin(context as Activity) { ok, error -> if (ok) { nav.navigate("beranda") { popUpTo("akun") { inclusive = true } } } } }, { code, done -> vm.verifyOtp(code) { ok, error -> if (ok) { nav.navigate("beranda") { popUpTo("akun") { inclusive = true } }; done("") } else done(error) } }, { done -> vm.resendOtp(done) }, { vm.cancelOtp() }, { address, done -> vm.requestPasswordReset(address, done) }, { address, code, secret, done -> vm.submitPasswordReset(address, code, secret, done) }, onAdminLogin = { adminMode = true }) }
            composable("beranda") { Shell(nav, "beranda", state) { HomeScreen(nav, state) } }
            composable("cabang") { Shell(nav, "cabang", state) { BranchScreen(nav, vm, state) } }
            composable("booking") { Shell(nav, "booking", state) { BookingScreen(nav, vm, state) } }
            composable("paket") { Shell(nav, "paket", state) { BundleScreen(nav, vm, state) } }
            composable("paket/{id}") { entry ->
                val bundleId = entry.arguments?.getString("id")?.toIntOrNull() ?: 0
                BundleDetailScreen(nav, vm, state, bundleId)
            }
            composable("makanan") { Shell(nav, "makanan", state) { FoodScreen(nav, vm, state) } }
            composable("transaksi") { Shell(nav, "transaksi", state) { TransactionsScreen(nav, vm, state) } }
            composable("tiket") { Shell(nav, "tiket", state) { TicketScreen(nav, vm, state) } }
            composable("profil") { Shell(nav, "profil", state) { ProfileScreen(vm, state, { nav.navigate("akun") { popUpTo("profil") { inclusive = true } } }, { nav.navigate("transaksi") }, { nav.navigate("tiket") }, { nav.navigate("cabang") }, { adminMode = true }) } }
            composable("room/{id}") { entry ->
                val roomId = entry.arguments?.getString("id")?.toIntOrNull() ?: 0
                val room = state.rooms.firstOrNull { it.id == roomId } ?: state.availableRooms.firstOrNull { it.id == roomId }
                if (room == null) {
                    LaunchedEffect(roomId) { if (state.rooms.isEmpty() && state.availableRooms.isEmpty()) vm.refreshServerData() }
                    Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        Column(horizontalAlignment = Alignment.CenterHorizontally) {
                            Text("Room tidak ditemukan.", color = MaterialTheme.colorScheme.onSurfaceVariant)
                            TextButton({ nav.popBackStack() }) { Text("Kembali") }
                        }
                    }
                } else {
                    val category = state.roomCategories.firstOrNull { it.name.equals(room.type, ignoreCase = true) }
                    LaunchedEffect(roomId, state.token) {
                        if (category == null && state.token.isNotBlank()) vm.loadRoomCategories()
                        if (category != null) vm.loadRoomDetail(category.id)
                    }
                    RoomDetailScreen(
                        view = RoomDetailView(
                            id = room.id,
                            name = room.name,
                            type = room.type,
                            price = room.price,
                            remaining = room.remaining,
                            photoUrls = (room.photos + state.roomPhotos[room.id].orEmpty() +
                                (state.catalogRooms.firstOrNull { it.id == room.id }?.photos.orEmpty()))
                                .distinct()
                        ),
                        detail = state.roomCategoryDetail,
                        loading = state.roomDetailLoading,
                        error = state.roomDetailError,
                        onBack = { vm.clearRoomDetail(); nav.popBackStack() },
                        onSelect = {
                            vm.setRoom(room)
                            vm.clearRoomDetail()
                            nav.navigate("booking") { popUpTo("room/{id}") { inclusive = true }; launchSingleTop = true }
                        },
                        onRetry = { category?.let { vm.loadRoomDetail(it.id) } ?: vm.loadRoomCategories() }
                    )
                }
            }
            composable("ringkasan") { SummaryScreen(nav, vm, state) }
            composable("bayar/{id}") { backStack -> PaymentScreen(nav, vm, state, backStack.arguments?.getString("id") ?: "") }
        }
    }
}
@Composable
private fun Splash() = Box(Modifier.fillMaxSize().background(MaterialTheme.colorScheme.primary), contentAlignment = Alignment.Center) {
    Column(horizontalAlignment = Alignment.CenterHorizontally) {
        Icon(Icons.Default.SportsEsports, null, tint = MaterialTheme.colorScheme.onPrimary, modifier = Modifier.size(72.dp))
        Text("PLAYBOOK", color = MaterialTheme.colorScheme.onPrimary, fontSize = 32.sp, fontWeight = FontWeight.Black)
        Text("Main. Santai. Ulangi.", color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.8f))
    }
}

/** Label pendek untuk kode error captcha Cloudflare. */
private fun captchaErrorLabel(code: String): String = when {
    code == "captcha_unreachable" -> "tidak dapat menghubungi Cloudflare"
    code == "captcha_timeout" -> "waktu verifikasi habis"
    code == "captcha_expired" -> "verifikasi kedaluwarsa"
    code.startsWith("captcha_error_") -> "ditolak Cloudflare"
    else -> "coba lagi"
}

@Composable private fun AuthScreen(
    state: UiState,
    onAuth: (String, String, String, Boolean, String, (String) -> Unit) -> Unit,
    onGoogleAuth: () -> Unit,
    onVerifyOtp: (String, (String) -> Unit) -> Unit,
    onResendOtp: ((String) -> Unit) -> Unit,
    onCancelOtp: () -> Unit,
    onRequestReset: (String, (Boolean, String) -> Unit) -> Unit,
    onSubmitReset: (String, String, String, (Boolean, String) -> Unit) -> Unit,
    onAdminLogin: () -> Unit
) {
    val pendingEmail = state.pendingOtpEmail
    if (pendingEmail != null) { OtpVerificationScreen(pendingEmail, state.otpResendAvailableAt, state.loading, onVerifyOtp, onResendOtp, onCancelOtp); return }

    var register by remember { mutableStateOf(false) }
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var nickname by remember { mutableStateOf("") }
    var error by remember { mutableStateOf("") }
    var showPassword by remember { mutableStateOf(false) }
    var showResetDialog by remember { mutableStateOf(false) }
    // Captcha hanya untuk masuk; pendaftaran tetap memakai OTP di email.
    var captchaToken by remember { mutableStateOf("") }
    var captchaSession by remember { mutableIntStateOf(0) }
    var captchaLoading by remember { mutableStateOf(false) }
    // Verifikasi baru dimulai setelah pengguna mengetuk kotak "Saya bukan robot".
    var captchaStarted by remember { mutableStateOf(false) }
    // Backend bisa mematikan captcha (secret key kosong); widget akan mengabarinya.
    var captchaDisabled by remember { mutableStateOf(false) }
    var captchaError by remember { mutableStateOf("") }
    val emailInvalid = error.isNotEmpty() && email.isBlank()
    val passwordInvalid = error.isNotEmpty() && password.length < 8
    val canSubmit = email.contains("@") && password.length >= 8 && (!register || nickname.trim().length >= 2) &&
        (register || captchaToken.isNotBlank() || captchaDisabled)

    Column(
        Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(horizontal = 24.dp),
        verticalArrangement = Arrangement.Center
    ) {
        Spacer(Modifier.height(32.dp))

        Surface(color = MaterialTheme.colorScheme.primary, shape = MaterialTheme.shapes.small) {
            Text(
                "PLAYBOOK",
                color = MaterialTheme.colorScheme.onPrimary,
                fontSize = 10.sp,
                fontWeight = FontWeight.SemiBold,
                letterSpacing = 1.4.sp,
                modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp)
            )
        }

        Text(
            if (register) "Buat akun baru" else "Masuk ke PlayBook",
            fontSize = 26.sp,
            fontWeight = FontWeight.SemiBold,
            color = MaterialTheme.colorScheme.onBackground,
            modifier = Modifier.padding(top = 14.dp)
        )
        Text(
            if (register) "Satu akun untuk booking room, F&B, dan tiket." else "Lanjutkan booking dan lihat tiket kamu.",
            fontSize = 14.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.padding(top = 4.dp, bottom = 20.dp)
        )

        // Segmented switch instead of two separate forms.
        Row(Modifier.fillMaxWidth().clip(MaterialTheme.shapes.small).background(MaterialTheme.colorScheme.surfaceVariant).padding(3.dp)) {
            listOf(false to "Masuk", true to "Daftar").forEach { (value, label) ->
                val active = register == value
                Surface(
                    color = if (active) MaterialTheme.colorScheme.surface else Color.Transparent,
                    shape = MaterialTheme.shapes.small,
                    shadowElevation = if (active) 1.dp else 0.dp,
                    modifier = Modifier.weight(1f).clickable {
                        register = value
                        error = ""
                        captchaToken = ""
                        captchaStarted = false
                        captchaLoading = !value
                        captchaSession++
                    }
                ) {
                    Text(
                        label,
                        textAlign = TextAlign.Center,
                        fontSize = 13.sp,
                        fontWeight = if (active) FontWeight.SemiBold else FontWeight.Medium,
                        color = if (active) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.fillMaxWidth().padding(vertical = 9.dp)
                    )
                }
            }
        }

        Spacer(Modifier.height(18.dp))

        if (register) {
            OutlinedTextField(
                nickname,
                { input -> nickname = input.take(30); error = "" },
                label = { Text("Nama panggilan") },
                singleLine = true,
                isError = error.isNotEmpty() && nickname.trim().length < 2,
                supportingText = { Text("Nama ini tampil di beranda dan struk.") },
                shape = MaterialTheme.shapes.small,
                modifier = Modifier.fillMaxWidth()
            )
            Spacer(Modifier.height(8.dp))
        }

        OutlinedTextField(
            email,
            { email = it.trim(); error = "" },
            label = { Text("Email") },
            singleLine = true,
            isError = emailInvalid,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
            shape = MaterialTheme.shapes.small,
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(Modifier.height(8.dp))

        OutlinedTextField(
            password,
            { password = it; error = "" },
            label = { Text("Kata sandi") },
            singleLine = true,
            isError = passwordInvalid,
            visualTransformation = if (showPassword) VisualTransformation.None else PasswordVisualTransformation(),
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
            trailingIcon = {
                IconButton({ showPassword = !showPassword }) {
                    Icon(if (showPassword) Icons.Default.VisibilityOff else Icons.Default.Visibility, if (showPassword) "Sembunyikan kata sandi" else "Tampilkan kata sandi")
                }
            },
            supportingText = if (register) { { Text("Minimal 8 karakter.") } } else null,
            shape = MaterialTheme.shapes.small,
            modifier = Modifier.fillMaxWidth()
        )

        if (error.isNotEmpty()) {
            Text(error, color = MaterialTheme.colorScheme.error, fontSize = 12.sp, modifier = Modifier.padding(top = 6.dp))
        }

        if (!register && !captchaDisabled) {
            Row(
                Modifier.fillMaxWidth().padding(top = 12.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text(
                    "Verifikasi keamanan",
                    fontSize = 12.sp,
                    fontWeight = FontWeight.Medium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.weight(1f)
                )
                // Spinner hanya tampil saat tantangan benar-benar sedang berjalan.
                if (captchaLoading && captchaToken.isBlank() && captchaStarted) {
                    CircularProgressIndicator(Modifier.size(14.dp), strokeWidth = 2.dp, color = MaterialTheme.colorScheme.primary)
                }
                if (captchaToken.isNotBlank() && captchaError.isEmpty()) {
                    Text("Terverifikasi", fontSize = 12.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.primary)
                } else {
                    TextButton(
                        onClick = {
                            // Muat ulang = kembali ke kotak "Saya bukan robot" yang harus diketuk lagi.
                            captchaToken = ""
                            captchaError = ""
                            captchaStarted = false
                            captchaLoading = false
                            captchaSession++
                        },
                        contentPadding = PaddingValues(horizontal = 6.dp, vertical = 0.dp)
                    ) {
                        Text("Muat ulang", fontSize = 12.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.secondary)
                    }
                }
            }

            // Satu area tetap: kotak ketuk → tantangan Cloudflare → centang selesai.
            when {
                captchaToken.isNotBlank() -> CaptchaTapBox(verified = true, loading = false, onClick = {})
                captchaStarted -> TurnstileCaptcha(
                    sessionKey = captchaSession,
                    onToken = { token -> captchaToken = token; captchaLoading = false; captchaError = ""; error = "" },
                    onError = { message ->
                        captchaToken = ""
                        captchaLoading = false
                        captchaError = message
                        captchaStarted = false
                        if (message != "captcha_expired") error = ""
                    },
                    onLoading = { loading -> captchaLoading = loading },
                    onDisabled = { captchaDisabled = true; captchaLoading = false }
                )
                else -> CaptchaTapBox(
                    verified = false,
                    loading = false,
                    onClick = {
                        captchaError = ""
                        captchaLoading = true
                        captchaStarted = true
                    }
                )
            }

            if (captchaToken.isBlank()) {
                Text(
                    if (captchaError.isNotEmpty()) "Verifikasi gagal (${captchaErrorLabel(captchaError)}). Ketuk kotak di atas untuk mencoba lagi."
                    else "Ketuk kotak di atas untuk verifikasi sekali saja.",
                    fontSize = 11.sp,
                    color = if (captchaError.isNotEmpty()) MaterialTheme.colorScheme.error
                    else MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(top = 6.dp)
                )
            }
        }

        if (!register) {
            TextButton(
                onClick = { showResetDialog = true },
                modifier = Modifier.align(Alignment.End).padding(top = 2.dp)
            ) {
                Text(
                    "Lupa kata sandi?",
                    fontSize = 12.sp,
                    fontWeight = FontWeight.Medium,
                    color = MaterialTheme.colorScheme.secondary
                )
            }
        }

        Button(
            {
                // Token captcha sekali pakai: setelah dikirim, widget dimuat ulang.
                onAuth(email, password, nickname, register, if (register) "" else captchaToken) { message ->
                    error = message
                    captchaToken = ""
                    captchaStarted = false
                    captchaLoading = false
                    captchaSession++
                }
            },
            Modifier.fillMaxWidth().padding(top = 18.dp).height(48.dp),
            enabled = canSubmit && !state.loading,
            shape = MaterialTheme.shapes.small,
            colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
        ) {
            if (state.loading) CircularProgressIndicator(Modifier.size(18.dp), color = MaterialTheme.colorScheme.onPrimary, strokeWidth = 2.dp)
            else Text(if (register) "Buat akun" else "Masuk", fontWeight = FontWeight.SemiBold)
        }

        Row(Modifier.fillMaxWidth().padding(vertical = 14.dp), verticalAlignment = Alignment.CenterVertically) {
            HorizontalDivider(Modifier.weight(1f), color = MaterialTheme.colorScheme.outlineVariant)
            Text("atau", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(horizontal = 10.dp))
            HorizontalDivider(Modifier.weight(1f), color = MaterialTheme.colorScheme.outlineVariant)
        }

        OutlinedButton(
            { onGoogleAuth() },
            Modifier.fillMaxWidth().height(46.dp),
            shape = MaterialTheme.shapes.small,
            colors = ButtonDefaults.outlinedButtonColors(contentColor = MaterialTheme.colorScheme.onSurface)
        ) {
            Icon(Icons.Default.AccountCircle, "Google", tint = Color(0xFF4285F4), modifier = Modifier.size(18.dp))
            Spacer(Modifier.width(8.dp))
            Text("Lanjut dengan Google", fontWeight = FontWeight.Medium, fontSize = 14.sp)
        }

        TextButton(
            onClick = onAdminLogin,
            modifier = Modifier.fillMaxWidth().padding(top = 6.dp)
        ) {
            Text(
                "Masuk sebagai admin",
                fontSize = 13.sp,
                fontWeight = FontWeight.Medium,
                color = MaterialTheme.colorScheme.secondary
            )
        }

        Text(
            "Dengan melanjutkan, kamu setuju data akun dipakai untuk keperluan booking.",
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            fontSize = 11.sp,
            lineHeight = 16.sp,
            textAlign = TextAlign.Center,
            modifier = Modifier.fillMaxWidth().padding(top = 18.dp, bottom = 28.dp)
        )
    }

    if (showResetDialog) {
        PasswordResetDialog(
            initialEmail = email,
            loading = state.loading,
            onDismiss = { showResetDialog = false },
            onRequestCode = { address, done -> onRequestReset(address, done) },
            onSubmit = { address, code, newSecret, done -> onSubmitReset(address, code, newSecret, done) }
        )
    }
}

/**
 * Alur lupa kata sandi dua langkah: minta kode ke email, lalu simpan sandi baru.
 * Memakai OTP yang sama dengan pendaftaran supaya tidak perlu halaman web.
 */
@Composable private fun PasswordResetDialog(
    initialEmail: String,
    loading: Boolean,
    onDismiss: () -> Unit,
    onRequestCode: (String, (Boolean, String) -> Unit) -> Unit,
    onSubmit: (String, String, String, (Boolean, String) -> Unit) -> Unit
) {
    var step by remember { mutableStateOf(1) }
    var address by remember { mutableStateOf(initialEmail) }
    var code by remember { mutableStateOf("") }
    var newSecret by remember { mutableStateOf("") }
    var showSecret by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf("") }
    var errorTitle by remember { mutableStateOf("") }
    var info by remember { mutableStateOf("") }
    var success by remember { mutableStateOf(false) }

    // Konfirmasi singkat setelah sandi benar-benar tersimpan. Hijau hanya sebagai
    // aksen kecil; aksi utama tetap memakai warna primary supaya tidak berteriak.
    if (success) {
        AlertDialog(
            onDismissRequest = onDismiss,
            containerColor = MaterialTheme.colorScheme.surface,
            title = {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(
                        Icons.Default.Check,
                        contentDescription = null,
                        tint = SuccessGreen,
                        modifier = Modifier.size(18.dp)
                    )
                    Spacer(Modifier.width(8.dp))
                    Text(
                        "Kata sandi diperbarui",
                        fontSize = 16.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = MaterialTheme.colorScheme.onSurface
                    )
                }
            },
            text = {
                Column {
                    Text(
                        "Masuk lagi dengan kata sandi baru untuk melanjutkan.",
                        fontSize = 12.sp,
                        lineHeight = 18.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )

                    Column(
                        Modifier.fillMaxWidth().padding(top = 14.dp),
                        verticalArrangement = Arrangement.spacedBy(6.dp)
                    ) {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("Akun", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            Text(maskEmail(address), fontSize = 12.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface)
                        }
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("Sesi lain", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            Text("Dikeluarkan", fontSize = 12.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface)
                        }
                    }
                }
            },
            confirmButton = {
                Button(
                    onClick = onDismiss,
                    modifier = Modifier.height(40.dp),
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                ) {
                    Text("Kembali ke masuk", fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                }
            }
        )
        return
    }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text(if (step == 1) "Lupa kata sandi" else "Masukkan kode") },
        text = {
            Column {
                Text(
                    if (step == 1) "Masukkan email akun. Kami kirim kode 6 digit untuk mengatur ulang kata sandi."
                    else "Periksa email ${maskEmail(address)}, lalu masukkan kode beserta kata sandi baru.",
                    fontSize = 12.sp,
                    lineHeight = 18.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )

                OutlinedTextField(
                    address,
                    { input -> address = input.trim(); error = ""; errorTitle = "" },
                    label = { Text("Email") },
                    singleLine = true,
                    enabled = step == 1,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                    shape = MaterialTheme.shapes.small,
                    modifier = Modifier.fillMaxWidth().padding(top = 10.dp)
                )

                if (step == 2) {
                    OutlinedTextField(
                        code,
                        { input -> if (input.length <= 6 && input.all { it.isDigit() }) { code = input; error = ""; errorTitle = "" } },
                        label = { Text("Kode 6 digit") },
                        singleLine = true,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.NumberPassword),
                        textStyle = MaterialTheme.typography.titleMedium.copy(letterSpacing = 4.sp, fontWeight = FontWeight.SemiBold),
                        shape = MaterialTheme.shapes.small,
                        modifier = Modifier.fillMaxWidth().padding(top = 8.dp)
                    )
                    OutlinedTextField(
                        newSecret,
                        { input -> newSecret = input; error = ""; errorTitle = "" },
                        label = { Text("Kata sandi baru") },
                        singleLine = true,
                        visualTransformation = if (showSecret) VisualTransformation.None else PasswordVisualTransformation(),
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                        trailingIcon = {
                            IconButton({ showSecret = !showSecret }) {
                                Icon(
                                    if (showSecret) Icons.Default.VisibilityOff else Icons.Default.Visibility,
                                    if (showSecret) "Sembunyikan kata sandi" else "Tampilkan kata sandi"
                                )
                            }
                        },
                        supportingText = { Text("Minimal 8 karakter.") },
                        shape = MaterialTheme.shapes.small,
                        modifier = Modifier.fillMaxWidth().padding(top = 8.dp)
                    )
                }

                if (error.isNotBlank()) {
                    Surface(
                        color = MaterialTheme.colorScheme.errorContainer,
                        shape = MaterialTheme.shapes.small,
                        modifier = Modifier.fillMaxWidth().padding(top = 10.dp)
                    ) {
                        Row(Modifier.padding(10.dp), verticalAlignment = Alignment.Top) {
                            Icon(
                                Icons.Default.ErrorOutline,
                                contentDescription = null,
                                tint = MaterialTheme.colorScheme.onErrorContainer,
                                modifier = Modifier.size(16.dp)
                            )
                            Spacer(Modifier.width(8.dp))
                            Column {
                                Text(
                                    errorTitle.ifBlank { "Ganti kata sandi gagal" },
                                    fontSize = 12.sp,
                                    fontWeight = FontWeight.SemiBold,
                                    color = MaterialTheme.colorScheme.onErrorContainer
                                )
                                Text(
                                    error,
                                    fontSize = 12.sp,
                                    lineHeight = 17.sp,
                                    color = MaterialTheme.colorScheme.onErrorContainer,
                                    modifier = Modifier.padding(top = 2.dp)
                                )
                            }
                        }
                    }
                } else if (info.isNotBlank()) {
                    Text(info, color = SuccessGreen, fontSize = 12.sp, modifier = Modifier.padding(top = 6.dp))
                }
            }
        },
        confirmButton = {
            if (step == 1) {
                TextButton(
                    onClick = {
                        onRequestCode(address) { ok, message ->
                            if (ok) {
                                step = 2
                                info = "Kode sudah dikirim. Periksa email dan folder spam."
                                error = ""
                                errorTitle = ""
                            } else {
                                errorTitle = "Kode gagal dikirim"
                                error = message
                            }
                        }
                    },
                    enabled = !loading && address.contains("@")
                ) { Text("Kirim kode") }
            } else {
                TextButton(
                    onClick = {
                        onSubmit(address, code, newSecret) { ok, message ->
                            if (ok) {
                                success = true
                            } else {
                                errorTitle = "Ganti kata sandi gagal"
                                error = message
                            }
                        }
                    },
                    enabled = !loading && code.length == 6 && newSecret.length >= 8
                ) { Text(if (loading) "Menyimpan…" else "Simpan kata sandi") }
            }
        },
        dismissButton = {
            Row {
                if (step == 2) {
                    TextButton({ step = 1; error = ""; errorTitle = ""; info = "" }) { Text("Ubah email") }
                }
                TextButton(onDismiss) { Text("Batal") }
            }
        }
    )
}

@Composable private fun OtpVerificationScreen(email: String, resendAvailableAt: Long, loading: Boolean, onVerify: (String, (String) -> Unit) -> Unit, onResend: ((String) -> Unit) -> Unit, onCancel: () -> Unit) {
    var code by remember { mutableStateOf("") }
    var error by remember { mutableStateOf("") }
    var now by remember { mutableStateOf(System.currentTimeMillis()) }
    LaunchedEffect(resendAvailableAt) { while (true) { now = System.currentTimeMillis(); kotlinx.coroutines.delay(1000) } }
    val remaining = ((resendAvailableAt - now) / 1000).coerceAtLeast(0L).toInt()

    Column(
        Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(horizontal = 24.dp),
        verticalArrangement = Arrangement.Center
    ) {
        Text("Verifikasi email", fontSize = 24.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onBackground)
        Text(
            "Masukkan 6 digit kode yang kami kirim ke ${maskEmail(email)}.",
            fontSize = 14.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            lineHeight = 20.sp,
            modifier = Modifier.padding(top = 6.dp, bottom = 20.dp)
        )

        OutlinedTextField(
            code,
            { input -> if (input.length <= 6 && input.all { it.isDigit() }) { code = input; error = "" } },
            label = { Text("Kode verifikasi") },
            singleLine = true,
            isError = error.isNotEmpty(),
            textStyle = MaterialTheme.typography.titleLarge.copy(letterSpacing = 6.sp, fontWeight = FontWeight.SemiBold),
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.NumberPassword),
            shape = MaterialTheme.shapes.small,
            modifier = Modifier.fillMaxWidth()
        )

        if (error.isNotEmpty()) {
            Text(error, color = MaterialTheme.colorScheme.error, fontSize = 12.sp, modifier = Modifier.padding(top = 6.dp))
        }

        Button(
            { onVerify(code) { error = it } },
            Modifier.fillMaxWidth().padding(top = 18.dp).height(48.dp),
            enabled = code.length == 6 && !loading,
            shape = MaterialTheme.shapes.small,
            colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
        ) {
            if (loading) CircularProgressIndicator(Modifier.size(18.dp), color = MaterialTheme.colorScheme.onPrimary, strokeWidth = 2.dp)
            else Text("Verifikasi", fontWeight = FontWeight.SemiBold)
        }

        if (remaining > 0) {
            Text(
                "Kirim ulang dalam ${remaining / 60}:${(remaining % 60).toString().padStart(2, '0')}",
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 12.sp,
                textAlign = TextAlign.Center,
                modifier = Modifier.fillMaxWidth().padding(top = 12.dp)
            )
        } else {
            TextButton({ if (!loading) onResend { error = it } }, Modifier.align(Alignment.CenterHorizontally), enabled = !loading) {
                Text("Kirim ulang kode", fontWeight = FontWeight.Medium)
            }
        }

        TextButton({ error = ""; onCancel() }, Modifier.align(Alignment.CenterHorizontally)) {
            Text("Gunakan email lain", color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

private fun maskEmail(email: String): String {
    val name = email.substringBefore("@")
    val domain = email.substringAfter("@", "")
    return if (name.length <= 1 || domain.isEmpty()) email else "${name.first()}***@$domain"
}

@Composable private fun Shell(nav: NavHostController, current: String, state: UiState, content: @Composable () -> Unit) {
    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        topBar = { SyncStatusBar(state) },
        bottomBar = {
            NavigationBar(containerColor = MaterialTheme.colorScheme.surface, tonalElevation = 0.dp) {
                listOf(
                    "beranda" to (Icons.Default.Home to "Beranda"),
                    "booking" to (Icons.Default.EventSeat to "Booking"),
                    "tiket" to (Icons.Default.ConfirmationNumber to "Tiket"),
                    "transaksi" to (Icons.Default.ReceiptLong to "Transaksi"),
                    "profil" to (Icons.Default.Person to "Profil")
                ).forEach { (route, pair) ->
                    NavigationBarItem(
                        selected = current == route,
                        onClick = {
                            nav.navigate(route) {
                                popUpTo("beranda") { inclusive = route == "beranda" }
                                launchSingleTop = true
                            }
                        },
                        icon = { Icon(pair.first, null, modifier = Modifier.size(22.dp)) },
                        label = { Text(pair.second, fontSize = 11.sp, fontWeight = FontWeight.Medium) },
                        colors = NavigationBarItemDefaults.colors(
                            selectedIconColor = MaterialTheme.colorScheme.onSecondaryContainer,
                            selectedTextColor = MaterialTheme.colorScheme.onSurface,
                            indicatorColor = MaterialTheme.colorScheme.secondaryContainer,
                            unselectedIconColor = MaterialTheme.colorScheme.onSurfaceVariant,
                            unselectedTextColor = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    )
                }
            }
        }
    ) { padding -> Box(Modifier.padding(padding)) { content() } }
}

@Composable private fun SyncStatusBar(state: UiState) {
    if (!state.loggedIn) return
    // Only surface a banner when something needs attention; healthy state stays invisible.
    val (tone, label) = when {
        !state.isOnline -> ErrorRed to "Offline · menampilkan data terakhir"
        state.syncStatus == "conflict" -> WarningAmber to "Konflik data · ${state.pendingSyncCount} perubahan menunggu"
        state.pendingSyncCount > 0 -> WarningAmber to "${state.pendingSyncCount} perubahan menunggu sinkronisasi"
        state.syncStatus == "error" -> ErrorRed to "Sinkronisasi gagal · periksa koneksi"
        state.syncStatus == "syncing" || state.refreshing -> WarningAmber to "Menyinkronkan…"
        else -> return
    }

    Surface(color = MaterialTheme.colorScheme.surface, tonalElevation = 0.dp) {
        Row(
            Modifier
                .fillMaxWidth()
                .windowInsetsPadding(WindowInsets.statusBars)
                .padding(horizontal = 20.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Box(Modifier.size(6.dp).clip(CircleShape).background(tone))
            Spacer(Modifier.width(8.dp))
            Text(label, color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 11.sp, fontWeight = FontWeight.Medium)
        }
    }
}

@Composable private fun Header(title: String, subtitle: String? = null, back: (() -> Unit)? = null) {
    Column(Modifier.fillMaxWidth().padding(start = 20.dp, end = 20.dp, top = if (back != null) 4.dp else 18.dp, bottom = 10.dp)) {
        if (back != null) {
            IconButton(onClick = back, modifier = Modifier.offset(x = (-12).dp)) {
                Icon(Icons.Default.ArrowBack, "Kembali", tint = MaterialTheme.colorScheme.onSurface)
            }
        }
        Text(
            title,
            fontSize = 22.sp,
            fontWeight = FontWeight.SemiBold,
            color = MaterialTheme.colorScheme.onBackground,
            letterSpacing = (-0.2).sp
        )
        subtitle?.let {
            Text(
                it,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 13.sp,
                lineHeight = 19.sp,
                modifier = Modifier.padding(top = 2.dp)
            )
        }
    }
}

@Composable private fun HomeScreen(nav: NavHostController, state: UiState) {
    val nickname = state.name.trim().ifBlank { "Player" }
    // Kartu "Booking terakhir" memakai booking terbaru, bukan urutan cache.
    val latest = state.bookings.maxByOrNull { if (it.serverId > 0) it.serverId else Int.MAX_VALUE }
    val latestCover = latest?.let { booking ->
        state.rooms.firstOrNull { it.name.equals(booking.room, ignoreCase = true) }?.photos?.firstOrNull()
            ?: state.roomPhotos.entries.firstOrNull { entry -> state.rooms.any { it.id == entry.key && it.name.equals(booking.room, true) } }?.value?.firstOrNull()
    }

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Row(
            Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 18.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Surface(color = MaterialTheme.colorScheme.primary, shape = CircleShape, modifier = Modifier.size(40.dp)) {
                Box(contentAlignment = Alignment.Center) {
                    Text(
                        nickname.take(2).uppercase(),
                        color = MaterialTheme.colorScheme.onPrimary,
                        fontSize = 13.sp,
                        fontWeight = FontWeight.SemiBold
                    )
                }
            }
            Column(Modifier.weight(1f).padding(start = 12.dp)) {
                Text("Hai, $nickname", fontSize = 17.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onBackground)
                Text(
                    if (state.name.isBlank()) "Lengkapi nama di menu Profil" else "Mau main jam berapa hari ini?",
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }

        // Pemilih cabang selalu terlihat di Beranda: satu baris, aksi jelas "Ganti".
        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth().clickable { nav.navigate("cabang") }
        ) {
            Row(Modifier.padding(horizontal = 14.dp, vertical = 11.dp), verticalAlignment = Alignment.CenterVertically) {
                Icon(
                    Icons.Default.Place,
                    contentDescription = null,
                    tint = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.size(18.dp)
                )
                Column(Modifier.weight(1f).padding(start = 10.dp)) {
                    Text(
                        "CABANG AKTIF",
                        fontSize = 10.sp,
                        fontWeight = FontWeight.SemiBold,
                        letterSpacing = 0.8.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                    Text(
                        state.branchName.ifBlank { "Pilih cabang" },
                        fontSize = 14.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = MaterialTheme.colorScheme.onSurface
                    )
                    val branchLocation = listOf(state.branchCity, state.branchAddress).filter { it.isNotBlank() }.joinToString(" · ")
                    if (branchLocation.isNotBlank()) {
                        Text(
                            branchLocation,
                            fontSize = 11.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            maxLines = 1
                        )
                    }
                }
                Text(
                    "Ganti",
                    fontSize = 12.sp,
                    fontWeight = FontWeight.Medium,
                    color = MaterialTheme.colorScheme.secondary
                )
                Icon(
                    Icons.Default.ChevronRight,
                    contentDescription = null,
                    tint = MaterialTheme.colorScheme.secondary,
                    modifier = Modifier.size(16.dp)
                )
            }
        }

        Surface(
            color = MaterialTheme.colorScheme.primary,
            shape = MaterialTheme.shapes.large,
            modifier = Modifier.padding(horizontal = 20.dp).padding(top = 12.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(20.dp)) {
                Text(
                    "MULAI DARI SINI",
                    color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.7f),
                    fontSize = 10.sp,
                    fontWeight = FontWeight.SemiBold,
                    letterSpacing = 1.2.sp
                )
                Text(
                    "Pesan room, tambah F&B,\nlalu main tanpa antre.",
                    color = MaterialTheme.colorScheme.onPrimary,
                    fontSize = 20.sp,
                    lineHeight = 27.sp,
                    fontWeight = FontWeight.SemiBold,
                    modifier = Modifier.padding(top = 8.dp)
                )
                Button(
                    { nav.navigate("booking") },
                    Modifier.padding(top = 16.dp).height(42.dp),
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(
                        containerColor = MaterialTheme.colorScheme.secondary,
                        contentColor = Color.White
                    )
                ) {
                    Text("Booking ruangan", fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                    Spacer(Modifier.width(6.dp))
                    Icon(Icons.Default.ArrowForward, null, modifier = Modifier.size(16.dp))
                }
            }
        }

        Text(
            "Aksi cepat",
            fontSize = 14.sp,
            fontWeight = FontWeight.SemiBold,
            color = MaterialTheme.colorScheme.onBackground,
            modifier = Modifier.padding(start = 20.dp, end = 20.dp, top = 22.dp, bottom = 10.dp)
        )

        Row(
            Modifier.fillMaxWidth().padding(horizontal = 20.dp),
            horizontalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            ActionCard("Booking", Icons.Default.EventSeat, Modifier.weight(1f)) { nav.navigate("booking") }
            ActionCard("Bundling", Icons.Default.CardGiftcard, Modifier.weight(1f)) { nav.navigate("paket") }
            ActionCard("F&B", Icons.Default.Fastfood, Modifier.weight(1f)) { nav.navigate("makanan") }
        }

        Row(
            Modifier.fillMaxWidth().padding(start = 20.dp, end = 20.dp, top = 24.dp, bottom = 10.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text("Booking terakhir", fontSize = 14.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onBackground, modifier = Modifier.weight(1f))
            if (latest != null) {
                TextButton({
                    val ticketReady = latest.paymentStatus == "paid" && latest.ticketStatus in setOf("paid", "active") && latest.checkedInAt == null
                    nav.navigate(if (ticketReady) "tiket" else "transaksi")
                }) {
                    Text(
                        when {
                            latest.isPlaying -> "Sedang bermain"
                            latest.paymentStatus == "paid" && latest.ticketStatus in setOf("paid", "active") && latest.checkedInAt == null -> "Lihat tiket"
                            else -> "Selesaikan pembayaran"
                        },
                        fontSize = 12.sp,
                        fontWeight = FontWeight.Medium
                    )
                }
            }
        }

        if (latest == null) {
            EmptyStateCard(
                icon = Icons.Default.ConfirmationNumber,
                title = "Belum ada booking",
                description = "Pilih room favoritmu dan mulai dari jadwal hari ini.",
                actionLabel = "Cari room",
                onAction = { nav.navigate("booking") }
            )
        } else {
            BookingMiniCard(latest, latestCover) {
                val ticketReady = latest.paymentStatus == "paid" && latest.ticketStatus in setOf("paid", "active") && latest.checkedInAt == null
                nav.navigate(if (ticketReady) "tiket" else "transaksi")
            }
        }

        Spacer(Modifier.height(24.dp))
    }
}

@Composable private fun ActionCard(label: String, icon: ImageVector, modifier: Modifier = Modifier, onClick: () -> Unit) {
    Surface(
        color = MaterialTheme.colorScheme.surface,
        shape = MaterialTheme.shapes.medium,
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
        modifier = modifier.height(84.dp).clickable(onClick = onClick)
    ) {
        Column(Modifier.padding(12.dp), verticalArrangement = Arrangement.SpaceBetween) {
            Icon(icon, null, tint = MaterialTheme.colorScheme.secondary, modifier = Modifier.size(20.dp))
            Text(label, color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.Medium, fontSize = 12.sp, maxLines = 1)
        }
    }
}

@Composable private fun BookingMiniCard(b: Booking, coverUrl: String?, onClick: () -> Unit) {
    val paid = b.paymentStatus == "paid"
    Surface(
        color = MaterialTheme.colorScheme.surface,
        shape = MaterialTheme.shapes.medium,
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
        modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth().clickable(onClick = onClick)
    ) {
        Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
            RoomThumbnail(
                url = coverUrl,
                contentDescription = "Foto ${b.room}",
                modifier = Modifier.size(56.dp)
            )
            Column(Modifier.weight(1f).padding(horizontal = 12.dp)) {
                Text(b.room, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, color = MaterialTheme.colorScheme.onSurface, maxLines = 1)
                // Booking bisa berasal dari cabang lain; sebutkan cabangnya agar tidak tertukar.
                if (b.branch.isNotBlank()) {
                    Text(b.branch, color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 11.sp, maxLines = 1)
                }
                Text("${tanggalId(b.date)} · ${b.time}", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp, modifier = Modifier.padding(top = 2.dp))
                Text(b.id, color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 11.sp)
            }
            StatusChip(
                label = if (paid) "Lunas" else "Belum bayar",
                tone = if (paid) SuccessGreen else WarningAmber
            )
        }
    }
}

@Composable private fun BookingScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    val context = androidx.compose.ui.platform.LocalContext.current
    var showDatePicker by remember { mutableStateOf(false) }
    var showDurationPicker by remember { mutableStateOf(false) }
    var showRoomPicker by remember { mutableStateOf(false) }
    var pendingRoomId by remember(state.selectedRoomId) { mutableStateOf(state.selectedRoomId) }
    val datePickerState = rememberDatePickerState(initialSelectedDateMillis = System.currentTimeMillis())
    val selectedDayOfWeek = remember(state.selectedDate) { dayOfWeekFrom(state.selectedDate) }
    val hoursForDay = selectedDayOfWeek?.let { state.operatingHours[it] }
    val latestStart = remember(hoursForDay, state.duration) { latestStartTime(hoursForDay, state.duration) }
    val hoursMessage = when {
        state.selectedDate.isBlank() -> "Pilih tanggal untuk melihat jam operasional."
        hoursForDay != null && latestStart != null -> "Operasional ${hoursForDay.first}–${hoursForDay.second}. Pilih jam mulai antara ${hoursForDay.first} dan $latestStart."
        hoursForDay != null -> "Durasi ${state.duration} jam melebihi jam operasional ${hoursForDay.first}–${hoursForDay.second}."
        selectedDayOfWeek?.let { state.operatingDays[it] } == false -> "Tutup pada hari ini."
        else -> "Jam operasional belum diatur untuk hari ini."
    }
    // Form booking dibuka kosong: pelanggan memilih tanggal, jam, dan ruangan sendiri.
    LaunchedEffect(state.token) {
        if (state.roomCategories.isEmpty()) vm.loadRoomCategories()
    }
    LaunchedEffect(state.selectedDate, state.selectedTime, state.duration) { vm.refreshAvailability() }
    val snackCount = state.cart.values.sum()
    val roomsToShow = if (state.availableRoomsLoaded) state.availableRooms else state.rooms
    val selectedRoom = roomsToShow.firstOrNull { it.id == state.selectedRoomId }
        ?: roomsToShow.firstOrNull { it.name == state.selectedRoom }
    val selectedStillAvailable = !state.availableRoomsLoaded || roomsToShow.any { it.id == state.selectedRoomId }
    val slotPassed = state.selectedDate.isNotBlank() && state.selectedTime.isNotBlank() &&
        isStartTimeAlreadyPassed(state.selectedDate, state.selectedTime)
    val canContinue = state.selectedRoomId != null &&
        state.selectedDate.isNotBlank() &&
        state.selectedTime.isNotBlank() &&
        hoursForDay != null &&
        !slotPassed &&
        selectedStillAvailable
    val continueBlockReason = when {
        state.selectedRoomId == null -> "Pilih ruangan terlebih dahulu."
        state.selectedDate.isBlank() -> "Pilih tanggal bermain."
        state.selectedTime.isBlank() -> "Pilih jam mulai."
        hoursForDay == null -> "Tempat tutup atau jam operasional belum diatur pada tanggal ini."
        slotPassed -> "Jam mulai sudah lewat. Pilih jam yang masih akan datang."
        !selectedStillAvailable -> "Ruangan pilihanmu sudah penuh pada jadwal ini. Pilih ruangan lain."
        else -> ""
    }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Booking ruangan", "Pilih pengalaman bermainmu", { nav.popBackStack() })
        SectionTitle("Pilih ruangan", MaterialTheme.colorScheme.onSurface)
        if (state.availabilityNote.isNotBlank()) Text(state.availabilityNote, color = MaterialTheme.colorScheme.secondary, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
        else if (!state.availableRoomsLoaded && state.selectedDate.isNotBlank() && state.selectedTime.isNotBlank()) Text("Memeriksa ketersediaan ruangan…", color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
        when {
            roomsToShow.isEmpty() && state.availableRoomsLoaded -> Text("Tidak ada ruangan yang tersedia untuk tanggal dan jam ini. Coba jadwal lain.", color = MaterialTheme.colorScheme.secondary, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
            roomsToShow.isEmpty() -> Text("Inventaris ruangan belum tersedia. Minta admin menambahkan ruangan nyata sebelum booking.", color = MaterialTheme.colorScheme.secondary, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
        }
        OutlinedButton({ showRoomPicker = true }, enabled = roomsToShow.isNotEmpty(), modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()) {
            Icon(Icons.Default.SportsEsports, null, tint = MaterialTheme.colorScheme.onSurface)
            Spacer(Modifier.width(8.dp))
            Column(Modifier.weight(1f)) {
                Text(selectedRoom?.name ?: "Pilih jenis ruangan", color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.SemiBold)
                Text(selectedRoom?.let { "${rupiah(it.price)} per jam" } ?: "Ketuk untuk memilih ruangan", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
            }
        }
        SectionTitle("Atur tanggal", MaterialTheme.colorScheme.onSurface)
        OutlinedButton({ showDatePicker = true }, Modifier.padding(horizontal = 20.dp).fillMaxWidth()) {
            Icon(Icons.Default.CalendarMonth, null, tint = MaterialTheme.colorScheme.onSurface)
            Spacer(Modifier.width(8.dp))
            Column(Modifier.weight(1f)) {
                Text("Pilih tanggal", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                Text(state.selectedDate.ifBlank { "Belum dipilih" }, color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.SemiBold)
            }
        }
        SectionTitle("Jam mulai", MaterialTheme.colorScheme.onSurface)
        Text(hoursMessage, color = if (hoursForDay == null && state.selectedDate.isNotBlank()) MaterialTheme.colorScheme.secondary else MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(horizontal = 20.dp))
        OutlinedButton({
            val initial = state.selectedTime.takeIf { it.length >= 5 } ?: hoursForDay?.first ?: "10:00"
            TimePickerDialog(
                context,
                { _, hour, minute ->
                    val value = "%02d:%02d".format(hour, minute)
                    if (!vm.setTime(value)) {
                        Toast.makeText(
                            context,
                            "Pilih jam mulai antara ${hoursForDay?.first} dan ${latestStart ?: "-"} agar selesai sebelum ${hoursForDay?.second}.",
                            Toast.LENGTH_SHORT
                        ).show()
                    }
                },
                initial.substringBefore(":").toIntOrNull() ?: 10,
                initial.substringAfter(":").take(2).toIntOrNull() ?: 0,
                true
            ).show()
        }, enabled = hoursForDay != null && latestStart != null, modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()) {
            Icon(Icons.Default.Schedule, null, tint = MaterialTheme.colorScheme.onSurface)
            Spacer(Modifier.width(8.dp))
            Column(Modifier.weight(1f)) {
                Text("Pilih jam mulai", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                Text(state.selectedTime.ifBlank { "Belum dipilih" }, color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.SemiBold)
            }
        }
        SectionTitle("Durasi main", MaterialTheme.colorScheme.onSurface)
        OutlinedButton({ showDurationPicker = true }, enabled = hoursForDay != null, modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()) {
            Icon(Icons.Default.Timer, null, tint = MaterialTheme.colorScheme.onSurface)
            Spacer(Modifier.width(8.dp))
            Column(Modifier.weight(1f)) {
                Text("Pilih durasi main", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                Text("${state.duration} jam", color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.SemiBold)
            }
        }
        SectionTitle("Tambah F&B", MaterialTheme.colorScheme.onSurface)
        OutlinedButton({ nav.navigate("makanan") }, Modifier.padding(horizontal = 20.dp).fillMaxWidth()) {
            Icon(Icons.Default.Add, null, tint = MaterialTheme.colorScheme.secondary, modifier = Modifier.size(18.dp))
            Spacer(Modifier.width(8.dp))
            Column(Modifier.weight(1f)) {
                Text("Tambah F&B", color = MaterialTheme.colorScheme.secondary, fontWeight = FontWeight.Medium)
                Text(if (snackCount == 0) "Belum ada item" else "$snackCount item dipilih", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
            }
        }
        if (!canContinue) {
            Text(
                continueBlockReason,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 12.sp,
                modifier = Modifier.padding(horizontal = 20.dp)
            )
        }
        Button({ nav.navigate("ringkasan") }, enabled = canContinue, modifier = Modifier.fillMaxWidth().padding(20.dp), colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) { Text("Lanjut ke ringkasan  →") }
    }
    if (showDatePicker) {
        DatePickerDialog(onDismissRequest = { showDatePicker = false }, confirmButton = { TextButton({
            val millis = datePickerState.selectedDateMillis ?: return@TextButton
            val selected = Date(millis)
            val startOfToday = Calendar.getInstance().apply {
                set(Calendar.HOUR_OF_DAY, 0); set(Calendar.MINUTE, 0); set(Calendar.SECOND, 0); set(Calendar.MILLISECOND, 0)
            }
            val cal = Calendar.getInstance()
            cal.add(Calendar.DAY_OF_MONTH, 7)
            if (selected.time < startOfToday.timeInMillis || selected.time > cal.timeInMillis) {
                Toast.makeText(context, "Pilih tanggal antara hari ini dan 7 hari ke depan.", Toast.LENGTH_SHORT).show()
                return@TextButton
            }
            vm.setDate(SimpleDateFormat("dd MMMM yyyy", Locale("id", "ID")).format(selected))
            showDatePicker = false
        }) { Text("Pilih", color = MaterialTheme.colorScheme.secondary) } }, dismissButton = { TextButton({ showDatePicker = false }) { Text("Batal") } }) { DatePicker(state = datePickerState) }
    }
    if (showRoomPicker) {
        AlertDialog(
            onDismissRequest = { showRoomPicker = false },
            title = { Text("Pilih ruangan") },
            text = {
                Column(Modifier.verticalScroll(rememberScrollState())) {
                    roomsToShow.forEach { room ->
                        val selected = pendingRoomId == room.id
                        Row(
                            Modifier.fillMaxWidth().clickable { pendingRoomId = room.id }.padding(vertical = 10.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            RadioButton(selected = selected, onClick = { pendingRoomId = room.id })
                            RoomThumbnail(
                                url = room.photos.firstOrNull() ?: state.roomPhotos[room.id]?.firstOrNull(),
                                contentDescription = "Foto ${room.name}",
                                modifier = Modifier.size(52.dp, 52.dp).padding(end = 10.dp)
                            )
                            Column(Modifier.weight(1f)) {
                                Text(room.name, fontWeight = FontWeight.Bold, color = if (selected) MaterialTheme.colorScheme.secondary else MaterialTheme.colorScheme.onSurface)
                                Text("${room.type} · ${rupiah(room.price)} per jam", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                                room.remaining?.let { Text("Sisa $it ruangan tersedia", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp) }
                            }
                            TextButton(onClick = {
                                pendingRoomId = room.id
                                showRoomPicker = false
                                nav.navigate("room/${room.id}")
                            }) { Text("Detail") }
                        }
                    }
                    if (roomsToShow.isEmpty()) Text("Belum ada ruangan yang bisa dipilih.")
                }
            },
            confirmButton = {
                TextButton(
                    onClick = {
                        roomsToShow.firstOrNull { it.id == pendingRoomId }?.let { vm.setRoom(it) }
                        showRoomPicker = false
                    },
                    enabled = roomsToShow.any { it.id == pendingRoomId }
                ) { Text("Pilih", color = Coral) }
            },
            dismissButton = { TextButton({ showRoomPicker = false }) { Text("Batal") } }
        )
    }
    if (showDurationPicker) {
        AlertDialog(onDismissRequest = { showDurationPicker = false }, title = { Text("Pilih durasi main") }, text = { Column(Modifier.verticalScroll(rememberScrollState())) { (1..12).forEach { duration -> Row(Modifier.fillMaxWidth().clickable { vm.setDuration(duration); showDurationPicker = false }.padding(vertical = 4.dp), verticalAlignment = Alignment.CenterVertically) { RadioButton(selected = state.duration == duration, onClick = { vm.setDuration(duration); showDurationPicker = false }); Text("$duration jam") } } } }, confirmButton = {})
    }
}

@Composable private fun BundleScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Paket bundling", "Room dan F&B dalam satu harga", { nav.popBackStack() })

        if (state.bundles.isEmpty()) {
            EmptyStateCard(
                icon = Icons.Default.CardGiftcard,
                title = "Belum ada paket",
                description = "Admin belum menambahkan paket bundling. Kamu tetap bisa booking room biasa.",
                actionLabel = "Booking room",
                onAction = { nav.navigate("booking") }
            )
        }

        state.bundles.forEach { bundle ->
            val featured = bundle.name == "Paket Perayaan"
            Surface(
                color = if (featured) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.surface,
                shape = MaterialTheme.shapes.medium,
                border = if (featured) null else BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp).fillMaxWidth()
            ) {
                Column(Modifier.padding(16.dp)) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Text(
                            bundle.name,
                            color = if (featured) MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurface,
                            fontSize = 16.sp,
                            fontWeight = FontWeight.SemiBold,
                            modifier = Modifier.weight(1f)
                        )
                        Text(
                            "${bundle.duration} jam",
                            fontSize = 11.sp,
                            color = if (featured) MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.75f) else MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                    Text(
                        bundle.detail,
                        color = if (featured) MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.8f) else MaterialTheme.colorScheme.onSurfaceVariant,
                        fontSize = 12.sp,
                        lineHeight = 18.sp,
                        modifier = Modifier.padding(top = 6.dp)
                    )
                    Row(Modifier.padding(top = 12.dp), verticalAlignment = Alignment.CenterVertically) {
                        Text(
                            rupiah(bundle.price),
                            color = if (featured) MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurface,
                            fontWeight = FontWeight.SemiBold,
                            fontSize = 16.sp,
                            modifier = Modifier.weight(1f)
                        )
                        Button(
                            { nav.navigate("paket/${bundle.id}") },
                            Modifier.height(38.dp),
                            shape = MaterialTheme.shapes.small,
                            colors = ButtonDefaults.buttonColors(
                                containerColor = if (featured) MaterialTheme.colorScheme.secondary else MaterialTheme.colorScheme.primary
                            )
                        ) {
                            Text("Lihat detail", fontSize = 12.sp, fontWeight = FontWeight.SemiBold)
                        }
                    }
                }
            }
        }
        Spacer(Modifier.height(16.dp))
    }
}

@Composable private fun BundleDetailScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState, bundleId: Int) {
    val context = androidx.compose.ui.platform.LocalContext.current
    val bundle = state.bundles.firstOrNull { it.id == bundleId }
    var showDatePicker by remember { mutableStateOf(false) }
    var showFnbPicker by remember { mutableStateOf(false) }
    val datePickerState = rememberDatePickerState(initialSelectedDateMillis = System.currentTimeMillis())
    val chosenFnb = state.cart.entries.mapNotNull { (id, qty) ->
        state.menuItems.firstOrNull { it.id == id }?.let { it to qty }
    }
    val foodTotal = chosenFnb.sumOf { (item, qty) -> item.price * qty }
    val hoursForDay = remember(state.selectedDate) { dayOfWeekFrom(state.selectedDate)?.let { state.operatingHours[it] } }
    val timeSlots = remember(hoursForDay, bundle?.duration) { bundleTimeSlots(hoursForDay, bundle?.duration ?: 2) }
    val total = (bundle?.price ?: 0) + foodTotal
    val startTimeValid = state.selectedTime.isNotBlank() && isStartTimeValid(hoursForDay, state.selectedTime, bundle?.duration ?: 2)
    val startTimePassed = state.selectedTime.isNotBlank() && isStartTimeAlreadyPassed(state.selectedDate, state.selectedTime)
    val canContinue = bundle != null && state.selectedDate.isNotBlank() && hoursForDay != null && startTimeValid && !startTimePassed

    // Data bundling dari cache tidak menyimpan isi paket; ambil sekali dari server
    // supaya daftar "Isi paket" langsung terisi.
    LaunchedEffect(bundleId) {
        val current = state.bundles.firstOrNull { it.id == bundleId }
        if (current != null && current.includes.isEmpty() && !state.refreshing) {
            vm.refreshServerData()
        }
    }

    // Setiap tanggal dipilih, jam pertama yang masih tersedia langsung terpilih
    // supaya customer tidak mewarisi jam dari booking sebelumnya.
    LaunchedEffect(state.selectedDate, bundle?.id, bundle?.duration) {
        if (bundle != null && state.selectedDate.isNotBlank() && timeSlots.isNotEmpty()) {
            val firstOpen = timeSlots.firstOrNull { !isStartTimeAlreadyPassed(state.selectedDate, it) }
            if (firstOpen != null) vm.setBundleTime(firstOpen, bundle.duration)
        }
    }

    Column(Modifier.fillMaxSize()) {
        Column(Modifier.weight(1f).verticalScroll(rememberScrollState())) {
            Header("Detail paket", "Harga sudah termasuk room dan F&B", { nav.popBackStack() })

            if (bundle == null) {
                if (state.loading) LoadingRow("Memuat paket…")
                else EmptyStateCard(
                    icon = Icons.Default.CardGiftcard,
                    title = "Paket tidak ditemukan",
                    description = "Paket mungkin sudah tidak aktif. Lihat daftar paket terbaru.",
                    actionLabel = "Lihat paket",
                    onAction = { nav.popBackStack() }
                )
            } else {
                // Foto memakai room yang tipenya sesuai paket; sumbernya katalog cabang
                // (bukan ketersediaan tanggal) agar tetap tampil sebelum tanggal dipilih.
                val bundleRoom = state.catalogRooms.firstOrNull { it.type.equals(bundle.roomType, true) }
                    ?: state.rooms.firstOrNull { it.type.equals(bundle.roomType, true) }
                    ?: state.availableRooms.firstOrNull { it.type.equals(bundle.roomType, true) }
                val bundlePhotos = (bundleRoom?.photos.orEmpty() +
                    state.roomPhotos[bundleRoom?.id].orEmpty()).distinct()

                if (bundlePhotos.isNotEmpty()) {
                    RoomPhotoGallery(
                        urls = bundlePhotos,
                        contentDescription = "Foto paket ${bundle.name}",
                        modifier = Modifier.padding(horizontal = 16.dp, vertical = 10.dp)
                    )
                }

                Column(Modifier.padding(horizontal = 20.dp, vertical = 4.dp)) {
                    Text(bundle.name, fontSize = 20.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                    Row(Modifier.padding(top = 6.dp), verticalAlignment = Alignment.Bottom) {
                        Text(rupiah(bundle.price), fontSize = 24.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                        Text(
                            " · ${bundle.duration} jam",
                            fontSize = 13.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(start = 4.dp, bottom = 3.dp)
                        )
                    }
                    Text(
                        "Room ${bundle.roomType} sudah termasuk",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(top = 2.dp)
                    )
                    if (bundle.detail.isNotBlank()) {
                        Text(
                            bundle.detail,
                            fontSize = 13.sp,
                            lineHeight = 19.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(top = 10.dp)
                        )
                    }
                }

                SectionTitle("Isi paket", MaterialTheme.colorScheme.onSurface)
                Column(Modifier.padding(horizontal = 20.dp)) {
                    if (bundle.includes.isEmpty()) {
                        Text("Rincian isi paket belum diatur admin.", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    } else {
                        bundle.includes.forEachIndexed { index, include ->
                            if (index > 0) {
                                HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant)
                            }
                            Row(Modifier.fillMaxWidth().padding(vertical = 10.dp), verticalAlignment = Alignment.CenterVertically) {
                                Text(
                                    "${include.quantity}×",
                                    fontSize = 13.sp,
                                    fontWeight = FontWeight.Medium,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    modifier = Modifier.width(32.dp)
                                )
                                Text(include.name, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.weight(1f))
                            }
                        }
                    }
                }

                HorizontalDivider(
                    color = MaterialTheme.colorScheme.outlineVariant,
                    modifier = Modifier.padding(horizontal = 20.dp, vertical = 14.dp)
                )

                Text(
                    "Tanggal bermain",
                    fontSize = 13.sp,
                    fontWeight = FontWeight.SemiBold,
                    color = MaterialTheme.colorScheme.onSurface,
                    modifier = Modifier.padding(horizontal = 20.dp)
                )
                OutlinedButton(
                    { showDatePicker = true },
                    Modifier.padding(horizontal = 20.dp, vertical = 8.dp).fillMaxWidth()
                ) {
                    Icon(Icons.Default.CalendarMonth, null, tint = MaterialTheme.colorScheme.onSurface)
                    Spacer(Modifier.width(8.dp))
                    Text(
                        state.selectedDate.ifBlank { "Pilih tanggal" },
                        color = if (state.selectedDate.isBlank()) MaterialTheme.colorScheme.onSurfaceVariant else MaterialTheme.colorScheme.onSurface,
                        fontWeight = FontWeight.Medium,
                        modifier = Modifier.weight(1f)
                    )
                    Text("Ubah", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text(
                    when {
                        state.selectedDate.isBlank() -> "Pilih tanggal untuk melihat jam yang tersedia."
                        hoursForDay != null -> "Room ${bundle.roomType} dipilih otomatis sesuai paket."
                        else -> "Tempat tutup pada tanggal ini. Pilih tanggal lain."
                    },
                    fontSize = 12.sp,
                    lineHeight = 17.sp,
                    color = if (state.selectedDate.isNotBlank() && hoursForDay == null) MaterialTheme.colorScheme.error else MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(horizontal = 20.dp)
                )

                if (state.selectedDate.isNotBlank()) {
                    Text(
                        "Jam mulai",
                        fontSize = 13.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = MaterialTheme.colorScheme.onSurface,
                        modifier = Modifier.padding(start = 20.dp, end = 20.dp, top = 14.dp)
                    )
                    if (hoursForDay == null || timeSlots.isEmpty()) {
                        Text(
                            if (hoursForDay == null) "Jam operasional belum diatur untuk tanggal ini."
                            else "Durasi ${bundle.duration} jam tidak muat di jam operasional ${hoursForDay.first}–${hoursForDay.second}.",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.error,
                            modifier = Modifier.padding(horizontal = 20.dp, vertical = 4.dp)
                        )
                    }
                    val openHours = hoursForDay
                    val latestStart = latestStartTime(openHours, bundle.duration)
                    OutlinedButton(
                        {
                            val initial = state.selectedTime.takeIf { it.length >= 5 } ?: openHours?.first ?: "10:00"
                            TimePickerDialog(
                                context,
                                { _, hour, minute ->
                                    val value = "%02d:%02d".format(hour, minute)
                                    if (!vm.setBundleTime(value, bundle.duration)) {
                                        Toast.makeText(
                                            context,
                                            "Pilih jam mulai antara ${openHours?.first} dan ${latestStart ?: "-"} agar selesai sebelum ${openHours?.second}.",
                                            Toast.LENGTH_SHORT
                                        ).show()
                                    }
                                },
                                initial.substringBefore(":").toIntOrNull() ?: 10,
                                initial.substringAfter(":").take(2).toIntOrNull() ?: 0,
                                true
                            ).show()
                        },
                        enabled = latestStart != null,
                        modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp).fillMaxWidth()
                    ) {
                        Icon(Icons.Default.Schedule, null, tint = MaterialTheme.colorScheme.onSurface)
                        Spacer(Modifier.width(8.dp))
                        Column(Modifier.weight(1f)) {
                            Text("Pilih jam mulai", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                            Text(
                                state.selectedTime.ifBlank { "Belum dipilih" },
                                color = MaterialTheme.colorScheme.onSurface,
                                fontWeight = FontWeight.SemiBold
                            )
                        }
                        Text(
                            if (latestStart != null) "s/d $latestStart" else "-",
                            fontSize = 11.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }

                    if (timeSlots.isNotEmpty()) {
                        Text(
                            if (state.selectedTime.isBlank()) "Pilih jam mulai. Durasi paket ${bundle.duration} jam."
                            else "Main ${state.selectedTime}–${endSlot(state.selectedTime, bundle.duration) ?: state.selectedTime} · ${bundle.duration} jam.",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(horizontal = 20.dp)
                        )
                    }
                }

                Row(Modifier.padding(start = 20.dp, end = 20.dp, top = 18.dp), verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        "Makanan & minuman",
                        fontSize = 13.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = MaterialTheme.colorScheme.onSurface,
                        modifier = Modifier.weight(1f)
                    )
                    Text("Opsional", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }

                if (chosenFnb.isEmpty()) {
                    Text(
                        "Belum ada tambahan. Paket sudah termasuk minuman dan makanan ringan sesuai daftar di atas.",
                        fontSize = 12.sp,
                        lineHeight = 17.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp)
                    )
                    OutlinedButton(
                        { showFnbPicker = true },
                        Modifier.padding(horizontal = 20.dp).fillMaxWidth()
                    ) {
                        Icon(Icons.Default.Add, null, tint = MaterialTheme.colorScheme.secondary, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(6.dp))
                        Text("Tambah F&B", color = MaterialTheme.colorScheme.secondary, fontWeight = FontWeight.Medium)
                    }
                } else {
                    Column(Modifier.padding(horizontal = 20.dp, vertical = 4.dp)) {
                        chosenFnb.forEach { (item, qty) ->
                            Row(Modifier.fillMaxWidth().padding(vertical = 5.dp), verticalAlignment = Alignment.CenterVertically) {
                                Text("${qty}×", fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.width(32.dp))
                                Text(item.name, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.weight(1f))
                                Text(rupiah(item.price * qty), fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface)
                            }
                        }
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.End) {
                            TextButton({ showFnbPicker = true }, contentPadding = PaddingValues(horizontal = 4.dp)) {
                                Text("Ubah pilihan F&B", fontSize = 12.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.secondary)
                            }
                        }
                    }
                }

                Spacer(Modifier.height(16.dp))
            }
        }

        if (bundle != null) {
            Surface(color = MaterialTheme.colorScheme.surface, tonalElevation = 6.dp) {
                Column(
                    Modifier.fillMaxWidth().windowInsetsPadding(WindowInsets.navigationBars)
                        .padding(horizontal = 20.dp, vertical = 12.dp)
                ) {
                    if (state.selectedDate.isNotBlank()) {
                        Text(
                            "${state.selectedDate} · ${state.selectedTime.ifBlank { "-" }}–${endSlot(state.selectedTime, bundle.duration) ?: "-"}",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(bottom = 6.dp)
                        )
                    }
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("Paket", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        Text(rupiah(bundle.price), fontSize = 13.sp)
                    }
                    if (foodTotal > 0) {
                        Row(Modifier.fillMaxWidth().padding(top = 2.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("F&B tambahan", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            Text(rupiah(foodTotal), fontSize = 13.sp)
                        }
                    }
                    HorizontalDivider(Modifier.padding(vertical = 8.dp), color = MaterialTheme.colorScheme.outlineVariant)
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                        Text("Total", fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        Text(rupiah(total), fontSize = 17.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                    }
                    Button(
                        {
                            vm.chooseBundle(bundle.id, bundle.name)
                            nav.navigate("ringkasan")
                        },
                        Modifier.fillMaxWidth().padding(top = 10.dp).height(48.dp),
                        enabled = canContinue && !state.loading,
                        shape = MaterialTheme.shapes.small,
                        colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                    ) {
                        Text("Pesan paket", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                    }
                    // Jangan ulangi instruksi tanggal: sudah ada di bagian Tanggal bermain.
                    if (state.selectedDate.isNotBlank() && !canContinue) {
                        Text(
                            if (hoursForDay == null) "Tempat tutup pada tanggal ini." else "Pilih jam mulai dulu." ,
                            fontSize = 11.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            textAlign = TextAlign.Center,
                            modifier = Modifier.fillMaxWidth().padding(top = 6.dp)
                        )
                    }
                }
            }
        }
    }

    if (showFnbPicker) {
        FnbPickerDialog(
            items = state.menuItems,
            cart = state.cart,
            onAdd = vm::addMenu,
            onRemove = vm::removeMenu,
            onDismiss = { showFnbPicker = false }
        )
    }

    if (showDatePicker) {
        DatePickerDialog(
            onDismissRequest = { showDatePicker = false },
            confirmButton = {
                TextButton({
                    val millis = datePickerState.selectedDateMillis ?: return@TextButton
                    val selected = Date(millis)
                    val startOfToday = Calendar.getInstance().apply {
                        set(Calendar.HOUR_OF_DAY, 0); set(Calendar.MINUTE, 0); set(Calendar.SECOND, 0); set(Calendar.MILLISECOND, 0)
                    }
                    val limit = Calendar.getInstance().apply { add(Calendar.DAY_OF_MONTH, 7) }
                    if (selected.time < startOfToday.timeInMillis || selected.time > limit.timeInMillis) {
                        Toast.makeText(context, "Pilih tanggal antara hari ini dan 7 hari ke depan.", Toast.LENGTH_SHORT).show()
                        return@TextButton
                    }
                    vm.setDate(SimpleDateFormat("dd MMMM yyyy", Locale("id", "ID")).format(selected))
                    showDatePicker = false
                }) { Text("Pilih", color = MaterialTheme.colorScheme.secondary) }
            },
            dismissButton = { TextButton({ showDatePicker = false }) { Text("Batal") } }
        ) {
            DatePicker(state = datePickerState)
        }
    }
}

@Composable private fun FnbPickerDialog(
    items: List<MenuItem>,
    cart: Map<Int, Int>,
    onAdd: (Int) -> Unit,
    onRemove: (Int) -> Unit,
    onDismiss: () -> Unit
) {
    var category by remember { mutableStateOf(MenuCategory.FOOD) }
    val visible = items.filter { it.category == category }
    val selectedTotal = cart.entries.sumOf { (id, qty) -> (items.firstOrNull { it.id == id }?.price ?: 0) * qty }

    Dialog(
        onDismissRequest = onDismiss,
        properties = DialogProperties(usePlatformDefaultWidth = false)
    ) {
        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = RoundedCornerShape(14.dp),
            modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp)
        ) {
            Column {
                Row(
                    Modifier.fillMaxWidth().padding(start = 18.dp, end = 8.dp, top = 10.dp, bottom = 4.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text(
                        "Tambah F&B",
                        fontSize = 16.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = MaterialTheme.colorScheme.onSurface,
                        modifier = Modifier.weight(1f)
                    )
                    IconButton(onDismiss, modifier = Modifier.size(36.dp)) {
                        Icon(
                            Icons.Default.Close,
                            "Tutup",
                            tint = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.size(18.dp)
                        )
                    }
                }

                Row(
                    Modifier.fillMaxWidth().padding(horizontal = 18.dp),
                    horizontalArrangement = Arrangement.spacedBy(20.dp)
                ) {
                    MenuCategory.values().forEach { option ->
                        val active = category == option
                        Text(
                            option.title,
                            fontSize = 13.sp,
                            fontWeight = if (active) FontWeight.SemiBold else FontWeight.Normal,
                            color = if (active) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier
                                .clickable { category = option }
                                .padding(vertical = 10.dp)
                        )
                    }
                }

                HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant)

                if (visible.isEmpty()) {
                    Text(
                        "Belum ada menu di kategori ini.",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(18.dp)
                    )
                } else {
                    // Tinggi daftar dihitung eksplisit supaya tombol Selesai tidak
                    // pernah menimpa baris terakhir.
                    val listHeight = (visible.size * 56).coerceAtMost(280).dp
                    Column(Modifier.height(listHeight).verticalScroll(rememberScrollState())) {
                        visible.forEach { item ->
                            val count = cart[item.id] ?: 0
                            Row(
                                Modifier.fillMaxWidth().padding(horizontal = 18.dp, vertical = 8.dp),
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Column(Modifier.weight(1f)) {
                                    Text(item.name, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface, maxLines = 1)
                                    Text(rupiah(item.price), fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                IconButton({ onRemove(item.id) }, enabled = count > 0, modifier = Modifier.size(32.dp)) {
                                    Icon(
                                        Icons.Default.Remove,
                                        "Kurangi ${item.name}",
                                        tint = if (count > 0) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.outlineVariant,
                                        modifier = Modifier.size(18.dp)
                                    )
                                }
                                Text(
                                    "$count",
                                    fontSize = 13.sp,
                                    fontWeight = FontWeight.Medium,
                                    textAlign = TextAlign.Center,
                                    modifier = Modifier.widthIn(min = 24.dp)
                                )
                                IconButton({ onAdd(item.id) }, modifier = Modifier.size(32.dp)) {
                                    Icon(
                                        Icons.Default.Add,
                                        "Tambah ${item.name}",
                                        tint = MaterialTheme.colorScheme.secondary,
                                        modifier = Modifier.size(18.dp)
                                    )
                                }
                            }
                            HorizontalDivider(Modifier.padding(horizontal = 18.dp), color = MaterialTheme.colorScheme.outlineVariant)
                        }
                    }
                }

                if (selectedTotal > 0) {
                    Row(
                        Modifier.fillMaxWidth().padding(horizontal = 18.dp, vertical = 12.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Text(
                            "Tambahan F&B",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.weight(1f)
                        )
                        Text(rupiah(selectedTotal), fontSize = 14.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                    }
                }

                Button(
                    onDismiss,
                    Modifier.fillMaxWidth().padding(horizontal = 18.dp).padding(bottom = 16.dp).height(44.dp),
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                ) {
                    Text("Selesai", fontSize = 14.sp, fontWeight = FontWeight.SemiBold)
                }
            }
        }
    }
}

@Composable private fun FoodScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    var selectedCategory by remember { mutableStateOf(MenuCategory.FOOD) }
    val visibleMenu = state.menuItems.filter { it.category == selectedCategory }
    val foodTotal = state.cart.entries.sumOf { (id, quantity) -> (state.menuItems.find { it.id == id }?.price ?: 0) * quantity }
    val itemCount = state.cart.values.sum()

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Makanan & minuman", "Tambahan untuk sesi bermainmu", { nav.popBackStack() })

        Row(Modifier.fillMaxWidth().padding(horizontal = 20.dp), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            MenuCategory.values().forEach { category ->
                val active = selectedCategory == category
                Surface(
                    color = if (active) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.surface,
                    shape = CircleShape,
                    border = if (active) null else BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
                    modifier = Modifier.clickable { selectedCategory = category }
                ) {
                    Text(
                        category.title,
                        fontSize = 12.sp,
                        fontWeight = if (active) FontWeight.SemiBold else FontWeight.Normal,
                        color = if (active) MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(horizontal = 14.dp, vertical = 7.dp)
                    )
                }
            }
        }

        if (visibleMenu.isEmpty()) {
            Spacer(Modifier.height(8.dp))
            EmptyStateCard(
                icon = Icons.Default.Fastfood,
                title = "Menu belum tersedia",
                description = "Kategori ini masih kosong. Pilih kategori lain atau lanjut tanpa F&B."
            )
        }

        visibleMenu.forEach { item ->
            val count = state.cart[item.id] ?: 0
            Surface(
                color = MaterialTheme.colorScheme.surface,
                shape = MaterialTheme.shapes.medium,
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 5.dp).fillMaxWidth()
            ) {
                Row(Modifier.padding(horizontal = 14.dp, vertical = 10.dp), verticalAlignment = Alignment.CenterVertically) {
                    Column(Modifier.weight(1f)) {
                        Text(item.name, fontWeight = FontWeight.Medium, fontSize = 14.sp, color = MaterialTheme.colorScheme.onSurface, maxLines = 1)
                        Text(rupiah(item.price), color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp, modifier = Modifier.padding(top = 2.dp))
                    }
                    IconButton({ vm.removeMenu(item.id) }, enabled = count > 0, modifier = Modifier.size(32.dp)) {
                        Icon(Icons.Default.RemoveCircleOutline, "Kurangi", tint = if (count > 0) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.outlineVariant)
                    }
                    Text("$count", fontWeight = FontWeight.SemiBold, fontSize = 14.sp, modifier = Modifier.widthIn(min = 20.dp), textAlign = TextAlign.Center)
                    IconButton({ vm.addMenu(item.id) }, modifier = Modifier.size(32.dp)) {
                        Icon(Icons.Default.AddCircle, "Tambah", tint = MaterialTheme.colorScheme.secondary)
                    }
                }
            }
        }

        Spacer(Modifier.height(12.dp))

        Surface(color = MaterialTheme.colorScheme.surface, tonalElevation = 6.dp) {
            Column(Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 12.dp)) {
                if (foodTotal > 0) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("$itemCount item dipilih", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        Text(rupiah(foodTotal), fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                    }
                }
                Button(
                    { nav.navigate("ringkasan") },
                    Modifier.fillMaxWidth().padding(top = 8.dp).height(46.dp),
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                ) {
                    Text(
                        if (foodTotal > 0) "Lanjut · ${rupiah(foodTotal)}" else "Lanjut ke ringkasan",
                        fontWeight = FontWeight.SemiBold,
                        fontSize = 14.sp
                    )
                }
            }
        }
    }
}

@Composable private fun SummaryScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    val context = androidx.compose.ui.platform.LocalContext.current
    val activity = context as? Activity
    var paymentMethod by remember { mutableStateOf("midtrans") }
    val roomPool = if (state.availableRoomsLoaded) state.availableRooms else state.rooms
    val room = roomPool.firstOrNull { it.id == state.selectedRoomId }
        ?: roomPool.firstOrNull { it.name == state.selectedRoom }
        ?: state.rooms.firstOrNull { it.id == state.selectedRoomId }
    val roomPrice = room?.price ?: 0
    val foodTotal = state.cart.entries.sumOf { (id, quantity) -> (state.menuItems.find { it.id == id }?.price ?: 0) * quantity }
    val bundle = state.bundles.find { it.id == state.selectedBundleId } ?: state.bundles.find { it.name == state.selectedBundle }
    // Mode paket: room dan jam sudah termasuk harga paket, jadi tidak dihitung terpisah.
    val packageMode = bundle != null && state.selectedBundleId != null
    val total = if (packageMode) {
        (bundle?.price ?: 0) + foodTotal
    } else {
        roomPrice * state.duration + foodTotal + (bundle?.price ?: 0)
    }
    val busy = state.loading || state.paymentLoading
    val message = state.message

    Column(Modifier.fillMaxSize()) {
      Column(Modifier.weight(1f).verticalScroll(rememberScrollState())) {
        Header("Ringkasan booking", "Periksa pesanan sebelum dibayar", { nav.popBackStack() })

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(14.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    RoomThumbnail(
                        url = room?.photos?.firstOrNull(),
                        contentDescription = "Foto ${state.selectedRoom}",
                        modifier = Modifier.size(56.dp)
                    )
                    Column(Modifier.weight(1f).padding(horizontal = 12.dp)) {
                        Text(
                            if (packageMode) bundle?.name.orEmpty() else state.selectedRoom.ifBlank { "Room belum dipilih" },
                            fontWeight = FontWeight.SemiBold,
                            fontSize = 14.sp,
                            color = MaterialTheme.colorScheme.onSurface
                        )
                        Text(
                            if (packageMode) "${state.selectedDate} · ${state.selectedTime} · ${bundle?.duration ?: 0} jam"
                            else "${state.selectedDate} · ${state.selectedTime}",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(top = 2.dp)
                        )
                        Text(
                            if (packageMode) "Room ${bundle?.roomType ?: "-"} · harga paket" else "${state.duration} jam · ${rupiah(roomPrice)}/jam",
                            fontSize = 11.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                    TextButton({ nav.navigate(if (packageMode) "paket/${bundle?.id ?: 0}" else "booking") }) {
                        Text("Ubah", fontSize = 12.sp, fontWeight = FontWeight.Medium)
                    }
                }
            }
        }

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp, vertical = 10.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(vertical = 6.dp)) {
                Text(
                    "Rincian biaya",
                    fontSize = 13.sp,
                    fontWeight = FontWeight.SemiBold,
                    color = MaterialTheme.colorScheme.onSurface,
                    modifier = Modifier.padding(horizontal = 16.dp, vertical = 6.dp)
                )
                if (packageMode) {
                    SummaryRow("Paket ${bundle?.name ?: ""}", rupiah(bundle?.price ?: 0))
                    SummaryRow("Termasuk", "Room ${bundle?.roomType ?: "-"} · ${bundle?.duration ?: 0} jam")
                } else {
                    SummaryRow("Room × ${state.duration} jam", rupiah(roomPrice * state.duration))
                    SummaryRow("Paket", if (bundle == null) "Tidak ada" else "${bundle.name} · ${rupiah(bundle.price)}")
                }
                SummaryRow("F&B tambahan", if (foodTotal == 0) "Tidak ada" else rupiah(foodTotal))
                SummaryRow("Cabang", state.branchName.ifBlank { "-" })
                HorizontalDivider(Modifier.padding(horizontal = 16.dp, vertical = 8.dp), color = MaterialTheme.colorScheme.outlineVariant)
                SummaryRow("Total dibayar", rupiah(total), true)
            }
        }

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(14.dp)) {
                Text("Metode pembayaran", fontWeight = FontWeight.SemiBold, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface)

                listOf(
                    Triple("midtrans", "Bayar online", "QRIS, e-wallet, VA, atau kartu lewat Midtrans"),
                    Triple("cash_at_counter", "Bayar di tempat", "Dikonfirmasi admin atau kasir")
                ).forEach { (key, title, subtitle) ->
                    val active = paymentMethod == key
                    Row(
                        Modifier.fillMaxWidth().padding(top = 8.dp).clickable { paymentMethod = key },
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        RadioButton(selected = active, onClick = { paymentMethod = key })
                        Column(Modifier.weight(1f).padding(start = 4.dp)) {
                            Text(title, fontWeight = FontWeight.Medium, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface)
                            Text(subtitle, fontSize = 11.sp, lineHeight = 16.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                    }
                }

                if (paymentMethod == "midtrans") {
                    Text(
                        "Kanal pembayaran",
                        fontWeight = FontWeight.Medium,
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(top = 12.dp, bottom = 2.dp)
                    )
                    listOf(
                        "" to "Semua metode (pilih di Midtrans)",
                        "bca_va" to "BCA Virtual Account",
                        "bni_va" to "BNI Virtual Account",
                        "bri_va" to "BRI Virtual Account",
                        "permata_va" to "Permata Virtual Account",
                        "echannel" to "Mandiri Bill Payment",
                        "other_qris" to "QRIS (scan QR code)",
                        "shopeepay" to "ShopeePay",
                        "gopay" to "GoPay",
                        "dana" to "DANA",
                        "alfamart" to "Alfamart",
                        "indomaret" to "Indomaret",
                        "akulaku" to "Akulaku",
                        "kredivo" to "Kredivo",
                        "credit_card" to "Kartu Kredit"
                    ).forEach { (key, label) ->
                        Row(
                            Modifier.fillMaxWidth().clickable { vm.setPaymentChannel(key) },
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            RadioButton(selected = state.paymentChannel == key, onClick = { vm.setPaymentChannel(key) }, modifier = Modifier.size(36.dp))
                            Text(label, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.padding(start = 6.dp))
                        }
                    }
                }
            }
        }

        if (message.isNotBlank()) {
            val positive = message.contains("berhasil", true) || message.contains("Membuka", true) || message.contains("Menyiapkan", true)
            if (positive) {
                Text(message, color = SuccessGreen, fontSize = 12.sp, modifier = Modifier.padding(horizontal = 20.dp, vertical = 8.dp))
            } else {
                ErrorCard(message)
            }
        }

        Spacer(Modifier.height(16.dp))
      }

        Surface(color = MaterialTheme.colorScheme.surface, tonalElevation = 6.dp) {
            Column(
                Modifier
                    .fillMaxWidth()
                    .windowInsetsPadding(WindowInsets.navigationBars)
                    .padding(horizontal = 20.dp, vertical = 12.dp)
            ) {
                Row(Modifier.fillMaxWidth().padding(bottom = 8.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Total", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    Text(rupiah(total), fontSize = 15.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                }
                Button(
                    {
                        vm.createBooking(paymentMethod) { ok, code, serverId ->
                            if (ok) {
                                if (paymentMethod == "midtrans" && activity != null && serverId != null) {
                                    vm.startMidtransPayment(activity, serverId, code)
                                    nav.navigate("bayar/$code") { popUpTo("ringkasan") { inclusive = true } }
                                } else {
                                    nav.navigate("transaksi") { popUpTo("ringkasan") { inclusive = true } }
                                }
                            }
                        }
                    },
                    Modifier.fillMaxWidth().height(48.dp),
                    enabled = !busy && (packageMode || state.selectedRoomId != null),
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                ) {
                    if (busy) CircularProgressIndicator(Modifier.size(18.dp), color = MaterialTheme.colorScheme.onPrimary, strokeWidth = 2.dp)
                    else Text(
                        if (paymentMethod == "midtrans") "Buat booking & bayar" else "Simpan booking (bayar di tempat)",
                        fontWeight = FontWeight.SemiBold,
                        fontSize = 14.sp
                    )
                }
                if (!packageMode && state.selectedRoomId == null) {
                    Text(
                        "Ruangan belum dipilih. Pilih ruangan dulu agar pesanan bisa dibuat.",
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        fontSize = 11.sp,
                        textAlign = TextAlign.Center,
                        modifier = Modifier.fillMaxWidth().padding(top = 6.dp)
                    )
                }
                TextButton(
                    { nav.navigate(if (!packageMode && state.selectedRoomId == null) "booking" else "makanan") },
                    Modifier.align(Alignment.CenterHorizontally)
                ) {
                    Text(
                        if (!packageMode && state.selectedRoomId == null) "Pilih ruangan" else "Atur ulang F&B",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
        }
    }
}

@Composable private fun PaymentScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState, id: String) {
    val context = androidx.compose.ui.platform.LocalContext.current
    val activity = context as? Activity
    val booking = state.bookings.find { it.id == id || it.serverId.toString() == id }

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Pembayaran", "Status transaksi booking", { nav.popBackStack() })

        if (booking == null) {
            if (state.loading || state.paymentLoading) {
                LoadingRow("Memuat detail pembayaran…")
            } else {
                ErrorCard("Booking tidak ditemukan atau belum tersinkron.", onRetry = { vm.refreshServerData() })
            }
            return@Column
        }

        val paymentStatus = booking.paymentStatus.lowercase(Locale.ROOT)
        val (statusLabel, statusTone) = when (paymentStatus) {
            "paid" -> "Lunas" to SuccessGreen
            "pending" -> "Menunggu pembayaran" to WarningAmber
            "failed" -> "Pembayaran gagal" to ErrorRed
            "expired" -> "Kedaluwarsa" to ErrorRed
            "refunded" -> "Dana dikembalikan" to MaterialTheme.colorScheme.onSurfaceVariant
            else -> paymentStatus.replaceFirstChar { it.uppercase() } to MaterialTheme.colorScheme.onSurfaceVariant
        }

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(16.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text("Total", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.weight(1f))
                    StatusChip(statusLabel, statusTone)
                }
                Text(rupiah(booking.total), fontSize = 26.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.padding(top = 6.dp))
                Text(booking.id, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 2.dp))
            }
        }

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp, vertical = 10.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(vertical = 4.dp)) {
                SummaryRow("Metode", paymentMethodLabel(booking.paymentMethod))
                SummaryRow("Status booking", booking.bookingStatus.replaceFirstChar { it.uppercase() })
                SummaryRow("Tiket", if (booking.ticketStatus in setOf("paid", "active")) "Aktif" else "Belum aktif")
            }
        }

        when {
            paymentStatus == "paid" -> Text(
                "Pembayaran sudah dikonfirmasi. Tiket kamu aktif dan bisa langsung dipakai check-in.",
                color = SuccessGreen,
                fontSize = 12.sp,
                lineHeight = 18.sp,
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp)
            )

            booking.paymentMethod == "cash_at_counter" -> Text(
                "Bayar tunai di kasir. Admin akan memperbarui status setelah pembayaran diterima.",
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 12.sp,
                lineHeight = 18.sp,
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp)
            )

            booking.pendingSync -> Text(
                "Booking masih menunggu sinkronisasi. Sambungkan internet lalu coba lagi.",
                color = WarningAmber,
                fontSize = 12.sp,
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp)
            )

            else -> Column(Modifier.padding(horizontal = 20.dp, vertical = 6.dp)) {
                Button(
                    {
                        if (activity != null && booking.serverId > 0) vm.startMidtransPayment(activity, booking.serverId, booking.id)
                    },
                    Modifier.fillMaxWidth().height(46.dp),
                    enabled = !state.paymentLoading && activity != null,
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                ) {
                    if (state.paymentLoading) CircularProgressIndicator(Modifier.size(18.dp), color = MaterialTheme.colorScheme.onPrimary, strokeWidth = 2.dp)
                    else Text(
                        if (paymentStatus in setOf("failed", "expired")) "Bayar ulang" else "Lanjutkan pembayaran",
                        fontWeight = FontWeight.SemiBold,
                        fontSize = 14.sp
                    )
                }
                Text(
                    "Metode (QRIS, e-wallet, VA, kartu) dipilih di halaman Midtrans.",
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    fontSize = 11.sp,
                    modifier = Modifier.padding(top = 6.dp)
                )
            }
        }

        if (state.message.isNotBlank()) {
            val positive = state.message.contains("berhasil", true)
            if (positive) {
                Text(state.message, color = SuccessGreen, fontSize = 12.sp, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
            } else {
                ErrorCard(state.message)
            }
        }

        OutlinedButton(
            { vm.refreshServerData() },
            Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 10.dp).height(44.dp),
            shape = MaterialTheme.shapes.small
        ) {
            Icon(Icons.Default.Refresh, null, modifier = Modifier.size(16.dp))
            Spacer(Modifier.width(6.dp))
            Text("Perbarui status", fontSize = 13.sp, fontWeight = FontWeight.Medium)
        }

        TextButton({ nav.navigate("transaksi") }, Modifier.align(Alignment.CenterHorizontally)) {
            Text("Lihat semua transaksi", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

@Composable private fun TransactionsScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    LaunchedEffect(Unit) { vm.refreshServerData() }
    var pendingCancel by remember { mutableStateOf<Booking?>(null) }
    var detailBooking by remember { mutableStateOf<Booking?>(null) }

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Transaksi", "Riwayat booking dan pembayaranmu")

        if (state.loading && state.bookings.isEmpty()) {
            LoadingRow("Memuat transaksi…")
        }

        if (state.bookings.isEmpty() && !state.loading) {
            EmptyStateCard(
                icon = Icons.Default.ReceiptLong,
                title = "Belum ada transaksi",
                description = "Booking pertama kamu akan muncul di sini setelah dibuat.",
                actionLabel = "Cari room",
                onAction = { nav.navigate("booking") }
            )
        }

        if (state.message.isNotBlank()) {
            val positive = state.message.contains("berhasil", true) || state.message.contains("dibatalkan", true)
            if (positive) Text(state.message, color = SuccessGreen, fontSize = 12.sp, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
            else ErrorCard(state.message)
        }

        // Transaksi terbaru selalu di atas: urutkan dari nomor booking (serverId),
        // bukan dari tanggal/jam main.
        val transactions = state.bookings.sortedWith(
            compareByDescending<Booking> { if (it.serverId > 0) it.serverId else Int.MAX_VALUE }
        )

        transactions.forEach { booking ->
            val paymentStatus = booking.paymentStatus.lowercase(Locale.ROOT)
            val (label, tone) = when {
                booking.pendingSync -> "Menunggu sinkronisasi" to WarningAmber
                paymentStatus == "paid" -> "Lunas" to SuccessGreen
                paymentStatus == "pending" && booking.paymentMethod == "cash_at_counter" -> "Belum dibayar" to WarningAmber
                paymentStatus == "pending" -> "Menunggu pembayaran" to WarningAmber
                paymentStatus == "failed" || paymentStatus == "expired" -> "Pembayaran gagal" to ErrorRed
                else -> paymentStatus.replaceFirstChar { it.uppercase() } to MaterialTheme.colorScheme.onSurfaceVariant
            }

            Surface(
                color = MaterialTheme.colorScheme.surface,
                shape = MaterialTheme.shapes.medium,
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp).fillMaxWidth().clickable { detailBooking = booking }
            ) {
                Column(Modifier.padding(14.dp)) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Column(Modifier.weight(1f)) {
                            Text(booking.room, fontWeight = FontWeight.Medium, fontSize = 14.sp, color = MaterialTheme.colorScheme.onSurface, maxLines = 1)
                            Text("${tanggalId(booking.date)} · ${booking.time} · ${booking.duration} jam", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 2.dp))
                            if (booking.branch.isNotBlank()) {
                                Text("Cabang · ${booking.branch}", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 1.dp))
                            }
                        }
                        if (booking.isPlaying) {
                            StatusChip("Sedang bermain", SuccessGreen)
                            Spacer(Modifier.width(6.dp))
                        } else if (booking.isSessionDone) {
                            StatusChip("Selesai", MaterialTheme.colorScheme.onSurfaceVariant)
                            Spacer(Modifier.width(6.dp))
                        }
                        StatusChip(label, tone)
                    }

                    Row(Modifier.padding(top = 10.dp), verticalAlignment = Alignment.CenterVertically) {
                        Text(rupiah(booking.total), fontWeight = FontWeight.SemiBold, fontSize = 15.sp, modifier = Modifier.weight(1f))
                        Text(booking.id, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }

                    Row(Modifier.padding(top = 8.dp), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                        TextButton({ nav.navigate("bayar/${booking.id}") }, contentPadding = PaddingValues(horizontal = 8.dp, vertical = 2.dp)) {
                            Text(if (paymentStatus == "paid") "Lihat pembayaran" else "Detail / bayar", fontSize = 12.sp, fontWeight = FontWeight.Medium)
                        }
                        TextButton({ detailBooking = booking }, contentPadding = PaddingValues(horizontal = 8.dp, vertical = 2.dp)) {
                            Text("Rincian", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        if (booking.bookingStatus in setOf("pending", "confirmed") && paymentStatus != "paid" && !booking.pendingSync) {
                            TextButton({ pendingCancel = booking }, contentPadding = PaddingValues(horizontal = 8.dp, vertical = 2.dp)) {
                                Text("Batalkan", fontSize = 12.sp, color = ErrorRed)
                            }
                        }
                    }

                    if (paymentStatus != "paid" && booking.paymentMethod != "cash_at_counter" && !booking.pendingSync) {
                        Text(
                            if (paymentStatus in setOf("failed", "expired")) "Pembayaran $paymentStatus. Buka detail untuk bayar ulang." else "Pembayaran online lewat Midtrans.",
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            fontSize = 11.sp,
                            modifier = Modifier.padding(top = 2.dp)
                        )
                    }
                }
            }
        }

        Spacer(Modifier.height(20.dp))
    }

    pendingCancel?.let { booking ->
        AlertDialog(
            onDismissRequest = { pendingCancel = null },
            title = { Text("Batalkan booking?") },
            text = { Text("Booking ${booking.id} akan dibatalkan dan tidak bisa dipakai untuk check-in.") },
            confirmButton = { TextButton({ vm.cancel(booking.serverId); pendingCancel = null }) { Text("Ya, batalkan", color = ErrorRed) } },
            dismissButton = { TextButton({ pendingCancel = null }) { Text("Tidak") } }
        )
    }

    detailBooking?.let { booking -> BookingDetailDialog(booking, state, vm, { detailBooking = null }) }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable private fun BookingDetailDialog(booking: Booking, state: UiState, vm: BookPlayViewModel, onDismiss: () -> Unit) {
    // Pakai rincian item dari server; kalau data lama belum punya item, jatuh ke
    // ringkasan teks F&B yang tersimpan di booking.
    val orderedItems = booking.items.map { line ->
        "${line.name} × ${line.quantity}" to (line.subtotal.takeIf { it > 0 }?.let { rupiah(it) } ?: "")
    }.ifEmpty {
        booking.food.split(";").mapNotNull { item ->
            val parts = item.split(":", limit = 2)
            val quantity = parts.getOrNull(1)?.toIntOrNull() ?: return@mapNotNull null
            val name = parts.firstOrNull()?.takeIf { it.isNotBlank() } ?: return@mapNotNull null
            val itemTotal = state.menuItems.find { it.name == name }?.price?.times(quantity)
            "$name × $quantity" to (itemTotal?.let { rupiah(it) } ?: "")
        }
    }
    var showReschedule by remember { mutableStateOf(false) }
    var rescheduleDate by remember(booking.id) { mutableStateOf(booking.date) }
    var rescheduleHour by remember(booking.id) { mutableStateOf(booking.time.substringBefore(':').toIntOrNull() ?: 12) }
    var rescheduleMinute by remember(booking.id) { mutableStateOf(booking.time.substringAfter(':').take(2).toIntOrNull() ?: 0) }
    var showRescheduleDatePicker by remember { mutableStateOf(false) }
    var showRescheduleTimePicker by remember { mutableStateOf(false) }
    var rescheduleNotice by remember(booking.id) { mutableStateOf("") }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Rincian pesanan", fontWeight = FontWeight.SemiBold) },
        text = {
            Column(Modifier.verticalScroll(rememberScrollState())) {
                DetailRow("ID booking", booking.id)
                if (booking.branch.isNotBlank()) {
                    DetailRow("Cabang", booking.branch)
                }
                DetailRow("Ruangan", booking.room)
                DetailRow("Jadwal", "${tanggalId(booking.date)}, ${booking.time}")
                DetailRow("Durasi", "${booking.duration} jam")
                HorizontalDivider(Modifier.padding(vertical = 10.dp))
                Text("Yang dipesan", fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                if (booking.roomPrice > 0 && booking.bundlePrice == 0) {
                    DetailRow("Booking ruangan", rupiah(booking.roomPrice * booking.duration))
                }
                if (orderedItems.isEmpty()) {
                    DetailRow("F&B", "Tidak ada")
                } else {
                    orderedItems.forEachIndexed { index, (item, price) ->
                        DetailRow(if (index == 0) "F&B" else "", "$item${if (price.isBlank()) "" else " · $price"}")
                    }
                    if (booking.foodTotal > 0) DetailRow("Total F&B", rupiah(booking.foodTotal))
                }
                DetailRow("Paket", if (booking.bundle.isBlank()) "Tidak ada" else booking.bundle)
                if (booking.bundlePrice > 0) DetailRow("Harga paket", rupiah(booking.bundlePrice))
                HorizontalDivider(Modifier.padding(vertical = 10.dp))
                DetailRow("Total yang harus dibayar", rupiah(booking.total), emphasized = true)
                Spacer(Modifier.height(10.dp))
                if (canRescheduleBooking(booking)) {
                    Button(
                        onClick = { showReschedule = true },
                        enabled = !state.rescheduleLoading,
                        modifier = Modifier.fillMaxWidth()
                    ) { Text("Reschedule") }
                } else {
                    Text(
                        "Reschedule tidak tersedia. Maksimal 3 jam sebelum waktu main dan booking harus pending/confirmed.",
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        fontSize = 12.sp
                    )
                }
                // Pesan hanya untuk booking ini dan hilang saat dialog ditutup.
                if (rescheduleNotice.isNotBlank()) {
                    Text(
                        rescheduleNotice,
                        color = if (rescheduleNotice.contains("berhasil", true)) SuccessGreen else ErrorRed,
                        fontSize = 12.sp,
                        modifier = Modifier.padding(top = 6.dp)
                    )
                }
            }
        },
        confirmButton = { TextButton(onClick = onDismiss) { Text("Tutup") } }
    )

    if (showReschedule) {
        AlertDialog(
            onDismissRequest = { showReschedule = false },
            title = { Text("Reschedule booking") },
            text = {
                Column {
                    Text("Pilih tanggal dan jam mulai baru.")
                    Button(
                        onClick = { showRescheduleDatePicker = true },
                        modifier = Modifier.fillMaxWidth().padding(top = 8.dp)
                    ) { Text("Tanggal: $rescheduleDate") }
                    Button(
                        onClick = { showRescheduleTimePicker = true },
                        modifier = Modifier.fillMaxWidth().padding(top = 6.dp)
                    ) { Text("Jam: ${String.format(Locale.ROOT, "%02d:%02d", rescheduleHour, rescheduleMinute)}") }
                    Text(
                        "Durasi tetap ${booking.duration} jam.",
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        fontSize = 12.sp,
                        modifier = Modifier.padding(top = 6.dp)
                    )
                }
            },
            confirmButton = {
                Button(
                    onClick = {
                        vm.rescheduleBooking(
                            booking.serverId,
                            rescheduleDate,
                            String.format(Locale.ROOT, "%02d:%02d", rescheduleHour, rescheduleMinute)
                        ) { _, message -> rescheduleNotice = message }
                        showReschedule = false
                    },
                    enabled = !state.rescheduleLoading && booking.serverId > 0
                ) { Text(if (state.rescheduleLoading) "Menyimpan…" else "Simpan") }
            },
            dismissButton = { TextButton({ showReschedule = false }) { Text("Batal") } }
        )
    }

    if (showRescheduleDatePicker) {
        val datePickerState = rememberDatePickerState(
            initialSelectedDateMillis = runCatching {
                SimpleDateFormat("yyyy-MM-dd", Locale.US).parse(booking.date)?.time
            }.getOrNull()
        )
        DatePickerDialog(
            onDismissRequest = { showRescheduleDatePicker = false },
            confirmButton = {
                TextButton({
                    datePickerState.selectedDateMillis?.let { millis ->
                        rescheduleDate = SimpleDateFormat("yyyy-MM-dd", Locale.US).format(Date(millis))
                    }
                    showRescheduleDatePicker = false
                }) { Text("Pilih") }
            },
            dismissButton = { TextButton({ showRescheduleDatePicker = false }) { Text("Batal") } }
        ) { DatePicker(state = datePickerState) }
    }

    if (showRescheduleTimePicker) {
        val timePickerState = rememberTimePickerState(
            initialHour = rescheduleHour,
            initialMinute = rescheduleMinute,
            is24Hour = true
        )
        AlertDialog(
            onDismissRequest = { showRescheduleTimePicker = false },
            title = { Text("Pilih jam mulai") },
            text = { TimePicker(state = timePickerState) },
            confirmButton = {
                TextButton({
                    rescheduleHour = timePickerState.hour
                    rescheduleMinute = timePickerState.minute
                    showRescheduleTimePicker = false
                }) { Text("Pilih") }
            },
            dismissButton = { TextButton({ showRescheduleTimePicker = false }) { Text("Batal") } }
        )
    }
}

private fun canRescheduleBooking(booking: Booking): Boolean {
    val startAt = runCatching {
        SimpleDateFormat("yyyy-MM-dd HH:mm", Locale("id", "ID")).parse("${booking.date} ${booking.time.take(5)}")?.time
    }.getOrNull() ?: return false
    return booking.bookingStatus in listOf("pending", "confirmed") &&
        booking.paymentStatus != "refunded" &&
        System.currentTimeMillis() <= startAt - 3 * 60 * 60 * 1000L
}

@Composable private fun QrCodeImage(content: String, modifier: Modifier = Modifier) {
    val bitmap = remember(content) {
        runCatching {
            val bitMatrix = MultiFormatWriter().encode(content, BarcodeFormat.QR_CODE, 480, 480)
            Bitmap.createBitmap(480, 480, Bitmap.Config.ARGB_8888).also { bitmap ->
                for (x in 0 until 480) {
                    for (y in 0 until 480) {
                        bitmap.setPixel(x, y, if (bitMatrix[x, y]) android.graphics.Color.BLACK else android.graphics.Color.WHITE)
                    }
                }
            }
        }.getOrNull()
    }

    if (bitmap != null) {
        Image(bitmap = bitmap.asImageBitmap(), contentDescription = "QR tiket", modifier = modifier)
    } else {
        Text("QR tidak dapat ditampilkan.", color = MaterialTheme.colorScheme.error, fontSize = 12.sp)
    }
}

@Composable private fun TicketScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    LaunchedEffect(Unit) { vm.refreshServerData() }
    var usedDetail by remember { mutableStateOf<Booking?>(null) }
    // Tiket yang sudah dipindai (dipakai) langsung dihilangkan dari daftar.
    // Tiket yang belum dipindai tetap tampil sampai jam main berakhir.
    val nowMillis = System.currentTimeMillis()
    fun sessionEnded(booking: Booking): Boolean {
        val start = runCatching {
            SimpleDateFormat("yyyy-MM-dd HH:mm", Locale.US)
                .parse("${booking.date} ${booking.time.take(5)}")?.time
        }.getOrNull() ?: return false
        return nowMillis >= start + booking.duration * 3_600_000L
    }

    val tickets = state.bookings.filter {
        it.bookingStatus in setOf("pending", "confirmed", "completed") &&
            it.ticketStatus in setOf("paid", "unpaid") &&
            it.checkedInAt == null &&
            !sessionEnded(it)
    }
    // Urutkan tiket dari booking terbaru (serverId auto-increment), bukan dari jam mulai.
    val active = tickets.sortedWith(
        compareByDescending<Booking> { if (it.serverId > 0) it.serverId else Int.MAX_VALUE }
            .thenByDescending { it.date }
            .thenByDescending { it.time }
    )

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Tiket", "Tunjukkan QR ini saat check-in")

        if (state.loading && active.isEmpty()) LoadingRow("Memuat tiket…")

        if (active.isEmpty() && !state.loading) {
            EmptyStateCard(
                icon = Icons.Default.ConfirmationNumber,
                title = "Belum ada tiket aktif",
                description = "Tiket muncul otomatis setelah booking dibuat, termasuk yang masih menunggu pembayaran di kasir.",
                actionLabel = "Buat booking",
                onAction = { nav.navigate("booking") }
            )
        }

        active.forEach { booking ->
            Surface(
                color = MaterialTheme.colorScheme.surface,
                shape = MaterialTheme.shapes.medium,
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp).fillMaxWidth()
            ) {
                Column(Modifier.padding(16.dp)) {
                    val unpaid = booking.paymentStatus != "paid"
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Text(
                            "TIKET AKTIF",
                            fontSize = 10.sp, fontWeight = FontWeight.SemiBold, letterSpacing = 1.2.sp,
                            color = MaterialTheme.colorScheme.secondary, modifier = Modifier.weight(1f)
                        )
                        StatusChip(
                            if (unpaid) "Belum dibayar" else "Lunas",
                            if (unpaid) WarningAmber else SuccessGreen
                        )
                    }

                    Text(booking.id, fontSize = 18.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.padding(top = 6.dp))
                    if (booking.branch.isNotBlank()) {
                        Text(
                            "Cabang · ${booking.branch}",
                            fontSize = 11.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(top = 2.dp)
                        )
                    }

                    val hasBundle = booking.bundle.isNotBlank()

                    Row(Modifier.padding(top = 10.dp)) {
                        Column(Modifier.weight(1f)) {
                            // Booking bundling ditampilkan sebagai paket, bukan nama room.
                            Text(
                                if (hasBundle) "Paket" else "Room",
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                            Text(
                                if (hasBundle) booking.bundle else booking.room,
                                fontSize = 13.sp,
                                fontWeight = FontWeight.Medium,
                                color = MaterialTheme.colorScheme.onSurface
                            )
                        }
                        Column(Modifier.weight(1f)) {
                            Text("Jadwal", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            Text(tanggalId(booking.date), fontSize = 13.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface)
                            Text("${booking.time} · ${booking.duration} jam", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                    }

                    Box(
                        modifier = Modifier.fillMaxWidth().padding(top = 14.dp),
                        contentAlignment = Alignment.Center
                    ) {
                        Surface(color = Color.White, shape = MaterialTheme.shapes.small, border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)) {
                            Box(Modifier.padding(12.dp)) {
                                QrCodeImage("BOOKPLAY:${booking.id}", Modifier.size(168.dp))
                            }
                        }
                    }

                    Text(
                        if (unpaid) {
                            "Tunjukkan QR ke admin. Tiket bisa dipindai setelah pembayaran atau setelah admin mengizinkan scan."
                        } else {
                            "Tunjukkan QR ke admin untuk check-in"
                        },
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        textAlign = TextAlign.Center,
                        modifier = Modifier.fillMaxWidth().padding(top = 8.dp)
                    )
                    Text(
                        paymentMethodLabel(booking.paymentMethod),
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        textAlign = TextAlign.Center,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            }
        }

        // Tiket yang sudah dipindai tetap terlihat sebagai bukti, tanpa QR,
        // agar pelanggan tahu tiketnya sudah terpakai dan tidak bisa dipakai lagi.
        val used = state.bookings
            .filter { it.checkedInAt != null && it.bookingStatus in setOf("pending", "confirmed", "completed") }
            .sortedByDescending { if (it.serverId > 0) it.serverId else Int.MAX_VALUE }

        if (used.isNotEmpty()) {
            Text(
                "Tiket terpakai",
                fontSize = 14.sp,
                fontWeight = FontWeight.SemiBold,
                color = MaterialTheme.colorScheme.onBackground,
                modifier = Modifier.padding(start = 20.dp, end = 20.dp, top = 18.dp, bottom = 4.dp)
            )
            used.forEach { booking ->
                Surface(
                    color = MaterialTheme.colorScheme.surface,
                    shape = MaterialTheme.shapes.medium,
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
                    modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp).fillMaxWidth()
                        .clickable { usedDetail = booking }
                ) {
                    Column(Modifier.padding(16.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Text(
                                "TIKET TERPAKAI",
                                fontSize = 10.sp, fontWeight = FontWeight.SemiBold, letterSpacing = 1.2.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.weight(1f)
                            )
                            StatusChip("Terpakai", MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        Text(booking.id, fontSize = 16.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.padding(top = 6.dp))
                        Text(
                            "${booking.room}${if (booking.branch.isNotBlank()) " · ${booking.branch}" else ""}",
                            fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        Text(
                            "${tanggalId(booking.date)} · ${booking.time} · ${booking.duration} jam",
                            fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 2.dp)
                        )
                        Text(
                            "Sudah dipindai admin. QR tiket tidak berlaku lagi.",
                            fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 8.dp)
                        )
                    }
                }
            }
        }

        Spacer(Modifier.height(20.dp))
    }

    usedDetail?.let { booking ->
        AlertDialog(
            onDismissRequest = { usedDetail = null },
            title = { Text("Tiket sudah terpakai") },
            text = {
                Text(
                    "Tiket ${booking.id}" +
                        (if (booking.room.isNotBlank()) " (${booking.room})" else "") +
                        " sudah dipindai admin. QR tiket ini tidak berlaku lagi."
                )
            },
            confirmButton = {
                TextButton({ usedDetail = null }) { Text("Mengerti") }
            }
        )
    }
}

private fun facilityIcon(icon: String?): ImageVector = when (icon?.trim()?.lowercase(Locale.ROOT)) {
    "wifi", "wi-fi", "internet" -> Icons.Default.Wifi
    "tv", "monitor", "screen" -> Icons.Default.Tv
    "ac", "aircon", "air_conditioner", "air conditioner" -> Icons.Default.AcUnit
    "parking", "parkir" -> Icons.Default.LocalParking
    "food", "restaurant", "makanan" -> Icons.Default.Restaurant
    "game", "playstation", "console", "controller", "ps" -> Icons.Default.SportsEsports
    "seat", "sofa", "kursi" -> Icons.Default.EventSeat
    "private", "lock", "privacy" -> Icons.Default.Lock
    "clean", "cleaning", "cleanliness" -> Icons.Default.CleaningServices
    "water", "drink", "minuman" -> Icons.Default.WaterDrop
    "snack", "snacks" -> Icons.Default.Fastfood
    "check", "facility", "fasilitas" -> Icons.Default.CheckCircle
    else -> Icons.Default.CheckCircle
}

private fun paymentMethodLabel(method: String): String = when (method.lowercase(Locale.ROOT)) {
    "qris", "other_qris" -> "QRIS"
    "gopay" -> "GoPay"
    "shopeepay" -> "ShopeePay"
    "bank_transfer", "bank transfer", "echannel", "bca_va", "bni_va", "bri_va", "permata_va", "other_va" -> "Virtual Account / Transfer"
    "credit_card" -> "Kartu Kredit"
    "cstore" -> "Convenience Store"
    "akulaku" -> "Akulaku"
    "kredivo" -> "Kredivo"
    "midtrans" -> "Midtrans (Online)"
    "cash", "cash_at_counter", "tunai di lokasi" -> "Bayar di Tempat"
    else -> method.replace("_", " ").replaceFirstChar { if (it.isLowerCase()) it.titlecase(Locale("id", "ID")) else it.toString() }.ifBlank { "Belum dipilih" }
}

@Composable private fun BranchScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header(
            "Pilih cabang",
            "Harga dan jadwal mengikuti cabang yang kamu pilih",
            if (state.selectedBranchId != null) ({ nav.popBackStack() }) else null
        )

        if (state.branches.isEmpty()) {
            EmptyStateCard(
                Icons.Default.Place,
                "Belum ada cabang aktif",
                "Cabang sedang tidak menerima booking. Coba muat ulang sebentar lagi.",
                "Coba lagi"
            ) { vm.refreshServerData() }
        } else {
            state.branches.forEach { branch ->
                val active = branch.id == state.selectedBranchId
                Surface(
                    color = MaterialTheme.colorScheme.surface,
                    shape = MaterialTheme.shapes.medium,
                    border = BorderStroke(
                        1.dp,
                        if (active) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outlineVariant
                    ),
                    modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp).fillMaxWidth()
                ) {
                    Column(Modifier.padding(16.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Text(
                                branch.name,
                                fontSize = 15.sp,
                                fontWeight = FontWeight.SemiBold,
                                color = MaterialTheme.colorScheme.onSurface,
                                modifier = Modifier.weight(1f)
                            )
                            StatusChip(
                                if (active) "Dipakai" else if (branch.isActive) "Buka" else "Tutup",
                                if (active) MaterialTheme.colorScheme.primary else if (branch.isActive) SuccessGreen else MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }

                        val location = listOf(branch.city, branch.address).filter { it.isNotBlank() }.joinToString(" · ")
                        if (location.isNotBlank()) {
                            Text(
                                location,
                                fontSize = 12.sp,
                                lineHeight = 18.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                modifier = Modifier.padding(top = 4.dp)
                            )
                        }

                        Button(
                            {
                                vm.selectBranch(branch)
                                nav.navigate("beranda") { popUpTo("beranda") { inclusive = true } }
                            },
                            Modifier.fillMaxWidth().padding(top = 12.dp).height(42.dp),
                            enabled = !active && branch.isActive,
                            shape = MaterialTheme.shapes.small,
                            colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                        ) {
                            Text(if (active) "Sedang dipakai" else "Gunakan cabang ini", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                        }
                    }
                }
            }

            Text(
                "Kamu bisa mengganti cabang kapan saja lewat menu Profil.",
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 8.dp)
            )
        }

        Spacer(Modifier.height(16.dp))
    }
}

@Composable private fun ProfileScreen(vm: BookPlayViewModel, state: UiState, logout: () -> Unit, onOpenTransactions: () -> Unit, onOpenTickets: () -> Unit, onOpenBranch: () -> Unit, onOpenAdmin: () -> Unit) {
    val adminContext = androidx.compose.ui.platform.LocalContext.current
    val adminSession = remember(adminContext) {
        com.example.ukomp.data.admin.AdminSessionStore(adminContext).current()
    }

    var name by remember(state.name) { mutableStateOf(state.name) }
    var confirmLogout by remember { mutableStateOf(false) }
    var showAbout by remember { mutableStateOf(false) }
    val clean = name.trim()
    val valid = clean.length in 2..30
    val initials = state.name.trim().take(2).uppercase().ifBlank { "PB" }

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Profil")

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()
        ) {
            Row(Modifier.padding(16.dp), verticalAlignment = Alignment.CenterVertically) {
                Surface(color = MaterialTheme.colorScheme.primary, shape = CircleShape, modifier = Modifier.size(44.dp)) {
                    Box(contentAlignment = Alignment.Center) {
                        Text(initials, color = MaterialTheme.colorScheme.onPrimary, fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                    }
                }
                Column(Modifier.weight(1f).padding(start = 12.dp)) {
                    Text(state.name.ifBlank { "Belum ada nama" }, fontWeight = FontWeight.SemiBold, fontSize = 15.sp, color = MaterialTheme.colorScheme.onSurface)
                    Text(state.email, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1)
                }
            }
        }

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp, vertical = 10.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(16.dp)) {
                Text("Informasi akun", fontSize = 13.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)

                OutlinedTextField(
                    name,
                    { input -> name = input.take(30) },
                    label = { Text("Nama panggilan") },
                    singleLine = true,
                    isError = name.isNotEmpty() && !valid,
                    supportingText = {
                        Text(
                            if (name.isNotEmpty() && !valid) "Nama harus 2–30 karakter."
                            else "Nama ini tampil di beranda dan struk."
                        )
                    },
                    shape = MaterialTheme.shapes.small,
                    modifier = Modifier.fillMaxWidth().padding(top = 10.dp)
                )

                OutlinedTextField(
                    state.email,
                    {},
                    label = { Text("Email") },
                    enabled = false,
                    shape = MaterialTheme.shapes.small,
                    modifier = Modifier.fillMaxWidth().padding(top = 6.dp)
                )

                Button(
                    { vm.saveProfile(clean) },
                    Modifier.fillMaxWidth().padding(top = 12.dp).height(44.dp),
                    enabled = valid && !state.loading,
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                ) {
                    if (state.loading) CircularProgressIndicator(Modifier.size(16.dp), color = MaterialTheme.colorScheme.onPrimary, strokeWidth = 2.dp)
                    else Text("Simpan profil", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                }
            }
        }

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(vertical = 4.dp)) {
                ProfileRow(Icons.Default.Place, "Cabang aktif", state.branchName.ifBlank { "Pilih cabang" }) { onOpenBranch() }
                HorizontalDivider(Modifier.padding(horizontal = 16.dp), color = MaterialTheme.colorScheme.outlineVariant)
                ProfileRow(Icons.Default.ReceiptLong, "Riwayat transaksi", "Semua pembayaran dan struk") { onOpenTransactions() }
                HorizontalDivider(Modifier.padding(horizontal = 16.dp), color = MaterialTheme.colorScheme.outlineVariant)
                ProfileRow(Icons.Default.ConfirmationNumber, "Tiket saya", "Tiket aktif dan riwayat sesi") { onOpenTickets() }
                HorizontalDivider(Modifier.padding(horizontal = 16.dp), color = MaterialTheme.colorScheme.outlineVariant)
                ProfileRow(
                    Icons.Default.Info,
                    state.appSettings?.business_name?.ifBlank { null } ?: "Tentang PlayBook",
                    "Kebijakan, kontak CS, versi 1.0"
                ) { showAbout = true }
                if (adminSession != null) {
                    HorizontalDivider(Modifier.padding(horizontal = 16.dp), color = MaterialTheme.colorScheme.outlineVariant)
                    ProfileRow(
                        Icons.Default.AdminPanelSettings,
                        "Buka panel admin",
                        adminSession.name.ifBlank { "Sesi admin masih aktif" }
                    ) { onOpenAdmin() }
                }
            }
        }

        OutlinedButton(
            { confirmLogout = true },
            Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 12.dp).height(44.dp),
            shape = MaterialTheme.shapes.small,
            colors = ButtonDefaults.outlinedButtonColors(contentColor = MaterialTheme.colorScheme.error)
        ) {
            Icon(Icons.Default.Logout, null, modifier = Modifier.size(16.dp))
            Spacer(Modifier.width(6.dp))
            Text("Keluar dari akun", fontSize = 13.sp, fontWeight = FontWeight.Medium)
        }

        Text(
            "Data booking tetap tersimpan di server walau kamu keluar.",
            fontSize = 11.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            textAlign = TextAlign.Center,
            modifier = Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 8.dp)
        )

        Spacer(Modifier.height(16.dp))
    }

    if (showAbout) {
        val info = state.appSettings
        AlertDialog(
            onDismissRequest = { showAbout = false },
            title = { Text(info?.business_name?.ifBlank { null } ?: "Tentang PlayBook") },
            text = {
                Column(Modifier.verticalScroll(rememberScrollState())) {
                    Text("Booking room PlayStation, versi 1.0", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    if (!info?.contact_phone.isNullOrBlank() || !info?.contact_email.isNullOrBlank()) {
                        Spacer(Modifier.height(10.dp))
                        Text("Kontak CS", fontWeight = FontWeight.SemiBold, fontSize = 12.sp)
                        info?.contact_phone?.takeIf { it.isNotBlank() }?.let { Text("Telepon/WA: $it", fontSize = 12.sp) }
                        info?.contact_email?.takeIf { it.isNotBlank() }?.let { Text("Email: $it", fontSize = 12.sp) }
                    }
                    info?.cancellation_policy?.takeIf { it.isNotBlank() }?.let {
                        Spacer(Modifier.height(10.dp))
                        Text("Kebijakan pembatalan", fontWeight = FontWeight.SemiBold, fontSize = 12.sp)
                        Text(it, fontSize = 12.sp)
                    }
                    info?.checkin_policy?.takeIf { it.isNotBlank() }?.let {
                        Spacer(Modifier.height(10.dp))
                        Text("Kebijakan check-in", fontWeight = FontWeight.SemiBold, fontSize = 12.sp)
                        Text(it, fontSize = 12.sp)
                    }
                    if (info == null) {
                        Spacer(Modifier.height(10.dp))
                        Text("Pengaturan belum termuat. Periksa koneksi lalu buka lagi.", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
            },
            confirmButton = { TextButton({ showAbout = false }) { Text("Tutup") } }
        )
    }

    if (confirmLogout) {
        AlertDialog(
            onDismissRequest = { confirmLogout = false },
            title = { Text("Keluar dari akun?") },
            text = { Text("Kamu perlu masuk lagi untuk melihat tiket dan transaksi.") },
            confirmButton = { TextButton({ confirmLogout = false; logout() }) { Text("Keluar", color = ErrorRed) } },
            dismissButton = { TextButton({ confirmLogout = false }) { Text("Batal") } }
        )
    }
}

@Composable private fun ProfileRow(icon: ImageVector, title: String, subtitle: String, onClick: (() -> Unit)? = null) {
    Row(
        Modifier
            .fillMaxWidth()
            .then(if (onClick != null) Modifier.clickable(onClick = onClick) else Modifier)
            .padding(horizontal = 16.dp, vertical = 14.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Icon(icon, null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(18.dp))
        Column(Modifier.weight(1f).padding(start = 12.dp)) {
            Text(title, fontSize = 13.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface)
            Text(subtitle, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
        if (onClick != null) {
            Icon(Icons.Default.ChevronRight, null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(18.dp))
        }
    }
}

@Composable private fun StatusChip(label: String, tone: Color) {
    Surface(color = tone.copy(alpha = 0.12f), shape = CircleShape) {
        Row(Modifier.padding(horizontal = 9.dp, vertical = 4.dp), verticalAlignment = Alignment.CenterVertically) {
            Box(Modifier.size(5.dp).clip(CircleShape).background(tone))
            Spacer(Modifier.width(5.dp))
            Text(label, color = tone, fontSize = 10.sp, fontWeight = FontWeight.SemiBold, maxLines = 1)
        }
    }
}

@Composable private fun EmptyStateCard(icon: ImageVector, title: String, description: String, actionLabel: String? = null, onAction: (() -> Unit)? = null) {
    Surface(
        color = MaterialTheme.colorScheme.surface,
        shape = MaterialTheme.shapes.medium,
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
        modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()
    ) {
        Column(Modifier.padding(20.dp), horizontalAlignment = Alignment.CenterHorizontally) {
            Surface(color = MaterialTheme.colorScheme.surfaceVariant, shape = CircleShape) {
                Box(Modifier.size(38.dp), contentAlignment = Alignment.Center) {
                    Icon(icon, null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(18.dp))
                }
            }
            Text(title, fontSize = 14.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.padding(top = 10.dp))
            Text(description, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, textAlign = TextAlign.Center, lineHeight = 17.sp, modifier = Modifier.padding(top = 3.dp))
            if (actionLabel != null && onAction != null) {
                TextButton(onAction) { Text(actionLabel, fontSize = 13.sp, fontWeight = FontWeight.Medium) }
            }
        }
    }
}

@Composable private fun LoadingRow(text: String = "Memuat…") {
    Row(Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 12.dp), verticalAlignment = Alignment.CenterVertically) {
        CircularProgressIndicator(Modifier.size(14.dp), strokeWidth = 2.dp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Spacer(Modifier.width(8.dp))
        Text(text, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    }
}

@Composable private fun ErrorCard(message: String, onRetry: (() -> Unit)? = null) {
    Surface(
        color = MaterialTheme.colorScheme.errorContainer,
        shape = MaterialTheme.shapes.small,
        modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp).fillMaxWidth()
    ) {
        Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
            Icon(Icons.Default.ErrorOutline, null, tint = MaterialTheme.colorScheme.error, modifier = Modifier.size(16.dp))
            Text(message, fontSize = 12.sp, lineHeight = 17.sp, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.weight(1f).padding(horizontal = 8.dp))
            if (onRetry != null) TextButton(onRetry) { Text("Coba lagi", fontSize = 12.sp, fontWeight = FontWeight.Medium) }
        }
    }
}

@Composable private fun SectionTitle(s: String, color: Color = MaterialTheme.colorScheme.onBackground) = Text(s, color = color, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, modifier = Modifier.padding(20.dp, 18.dp, 20.dp, 8.dp))
@Composable private fun ChoiceRow(options: List<String>, selected: String, onClick: (String) -> Unit) = Row(Modifier.horizontalScroll(rememberScrollState()).padding(horizontal = 20.dp), horizontalArrangement = Arrangement.spacedBy(6.dp)) { options.forEach { option -> val active = option == selected; Surface(onClick = { onClick(option) }, color = if (active) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.surface, shape = CircleShape, border = if (active) null else BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)) { Text(option, fontSize = 12.sp, fontWeight = if (active) FontWeight.Medium else FontWeight.Normal, color = if (active) MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(horizontal = 12.dp, vertical = 6.dp)) } } }
@Composable private fun SummaryRow(label: String, value: String, bold: Boolean = false) = Row(Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = if (bold) 10.dp else 6.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) { Text(label, fontSize = if (bold) 14.sp else 13.sp, fontWeight = if (bold) FontWeight.SemiBold else FontWeight.Normal, color = if (bold) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.weight(1f, fill = false)); Text(value, fontSize = if (bold) 16.sp else 13.sp, fontWeight = if (bold) FontWeight.SemiBold else FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface, textAlign = TextAlign.End) }
@Composable private fun DetailRow(label: String, value: String, emphasized: Boolean = false) = Row(Modifier.fillMaxWidth().padding(vertical = 4.dp), horizontalArrangement = Arrangement.SpaceBetween) { Text(label, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, fontWeight = if (emphasized) FontWeight.SemiBold else FontWeight.Normal); Text(value, fontSize = 12.sp, color = if (emphasized) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.onSurface, fontWeight = if (emphasized) FontWeight.SemiBold else FontWeight.Medium, textAlign = TextAlign.End) }
private fun parseBookingDate(value: String): Date? = runCatching {
    SimpleDateFormat("dd MMMM yyyy", Locale("id", "ID")).apply { isLenient = false }.parse(value)
}.getOrNull()

private fun dayOfWeekFrom(value: String): Int? = parseBookingDate(value)?.let {
    Calendar.getInstance().apply { time = it }.get(Calendar.DAY_OF_WEEK) - 1
}

private fun isoDateOf(value: String): String? = parseBookingDate(value)?.let {
    SimpleDateFormat("yyyy-MM-dd", Locale.US).format(it)
}

private fun endSlot(startTime: String, durationHours: Int): String? {
    if (startTime.isBlank() || durationHours <= 0) return null
    val start = runCatching {
        SimpleDateFormat("HH:mm", Locale.US).apply { isLenient = false }.parse(startTime)
    }.getOrNull() ?: return null
    return SimpleDateFormat("HH:mm", Locale.US).format(Date(start.time + durationHours * 3600000L))
}

private fun timeToMinutes(value: String): Int? {
    if (value.length < 4) return null
    val hour = value.substringBefore(":").toIntOrNull() ?: return null
    val minute = value.substringAfter(":", "").take(2).toIntOrNull() ?: return null
    if (hour !in 0..23 || minute !in 0..59) return null
    return hour * 60 + minute
}

private fun minutesToTime(minutes: Int): String = "%02d:%02d".format(minutes / 60, minutes % 60)

private fun operatingWindow(hours: Pair<String, String>?): Pair<Int, Int>? {
    val (open, close) = hours ?: return null
    val start = timeToMinutes(open) ?: return null
    val end = timeToMinutes(close) ?: return null
    if (end <= start) return null
    return start to end
}

private fun isStartTimeValid(hours: Pair<String, String>?, value: String, durationHours: Int): Boolean {
    val (open, close) = operatingWindow(hours) ?: return false
    val start = timeToMinutes(value) ?: return false
    return start >= open && start + durationHours * 60 <= close
}

internal fun bundleTimeSlots(hours: Pair<String, String>?, durationHours: Int): List<String> {
    val (open, close) = operatingWindow(hours) ?: return emptyList()
    val latest = close - durationHours * 60
    if (latest < open) return emptyList()
    val slots = mutableListOf<String>()
    var minute = open
    while (minute <= latest) {
        slots.add(minutesToTime(minute))
        minute += 60
    }
    return slots
}

private fun latestStartTime(hours: Pair<String, String>?, durationHours: Int): String? {
    val (open, close) = operatingWindow(hours) ?: return null
    val latest = close - durationHours * 60
    if (latest < open) return null
    return minutesToTime(latest)
}

    private fun isStartTimeAlreadyPassed(dateStr: String, timeStr: String): Boolean {
        val date = parseBookingDate(dateStr) ?: return false
        val time = runCatching {
            SimpleDateFormat("HH:mm", Locale.US).apply { isLenient = false }.parse(timeStr)
        }.getOrNull() ?: return false
        val cal = Calendar.getInstance()
        cal.time = date
        val timeCal = Calendar.getInstance()
        timeCal.time = time
        cal.set(Calendar.HOUR_OF_DAY, timeCal.get(Calendar.HOUR_OF_DAY))
        cal.set(Calendar.MINUTE, timeCal.get(Calendar.MINUTE))
        cal.set(Calendar.SECOND, 0)
        cal.set(Calendar.MILLISECOND, 0)
        return cal.timeInMillis < System.currentTimeMillis()
    }

/** "2026-11-28" -> "28 Nov 2026"; nilai lain dikembalikan apa adanya. */
private fun tanggalId(iso: String): String {
    val parsed = runCatching { SimpleDateFormat("yyyy-MM-dd", Locale.US).parse(iso) }.getOrNull() ?: return iso
    return SimpleDateFormat("d MMM yyyy", Locale("id", "ID")).format(parsed)
}

private fun rupiah(value: Int) = "Rp%,d".format(Locale("id", "ID"), value).replace(',', '.')

/** Nama orang: hanya huruf dan spasi, 2-30 karakter, diawali/diakhiri huruf. */
internal fun isValidPersonName(value: String): Boolean {
    if (value.length !in 2..30) return false
    if (!value.all { it.isLetter() || it == ' ' }) return false
    return value.first().isLetter() && value.last().isLetter()
}

/**
 * Menyatukan status tiket ke booking yang benar.
 * Ticket.id BUKAN Booking.id; pencocokan harus lewat ticket.booking.id.
 */
internal fun applyTicketStatus(
    bookings: List<Booking>,
    tickets: List<com.example.ukomp.data.model.TicketResponse>
): List<Booking> {
    val byBookingId = tickets.mapNotNull { ticket ->
        ticket.booking?.id?.let { id -> id to ticket }
    }.toMap()

    return bookings.map { booking ->
        val ticket = byBookingId[booking.serverId] ?: return@map booking
        booking.copy(
            checkedInAt = ticket.checked_in_at ?: booking.checkedInAt,
            checkedOutAt = ticket.checked_out_at ?: booking.checkedOutAt,
            ticketStatus = ticket.status
        )
    }
}
