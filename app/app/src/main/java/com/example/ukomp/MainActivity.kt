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
import android.hardware.camera2.CameraManager
import android.os.Handler
import android.os.Looper
import android.view.HapticFeedbackConstants
import android.Manifest
import android.content.pm.PackageManager
import androidx.core.content.ContextCompat
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.activity.result.ActivityResultLauncher
import androidx.activity.result.contract.ActivityResultContracts
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.appcompat.app.AppCompatActivity
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import com.google.zxing.BarcodeFormat
import com.google.zxing.MultiFormatWriter
import com.google.zxing.Result
import com.journeyapps.barcodescanner.BarcodeResult
import com.journeyapps.barcodescanner.BarcodeView
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalView
import androidx.compose.ui.viewinterop.AndroidView
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import kotlin.math.min
import android.graphics.Paint
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavHostController
import androidx.navigation.compose.*
import com.example.ukomp.data.BookPlayRepository
import com.example.ukomp.data.model.*
import com.example.ukomp.ui.theme.Coral
import com.example.ukomp.ui.theme.ErrorRed
import com.example.ukomp.ui.theme.Navy
import com.example.ukomp.ui.theme.OverlayScrim
import com.example.ukomp.ui.theme.SuccessGreen
import com.example.ukomp.ui.theme.WarningAmber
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

enum class ScanStatus {
    Scanning,
    Detected,
    Success,
    Error
}

data class MenuItem(val id: Int, val name: String, val price: Int, val category: MenuCategory) {
    constructor(name: String, price: Int, category: MenuCategory) : this(0, name, price, category)
}
data class RoomOption(val id: Int, val name: String, val type: String, val price: Int, val remaining: Int? = null)
data class BundleOption(val id: Int, val name: String, val detail: String, val price: Int, val roomType: String, val duration: Int)
data class Booking(
    val id: String, val room: String, val date: String, val time: String, val duration: Int,
    val roomPrice: Int, val food: String, val foodTotal: Int, val bundle: String, val bundlePrice: Int,
    val paid: Boolean, val paymentMethod: String = "cash", val paymentStatus: String = if (paid) "paid" else "pending",
    val amount: Int = roomPrice * duration + foodTotal + bundlePrice, val paidAt: String? = null,
    val serverId: Int = 0, val ticketStatus: String = "unpaid", val bookingStatus: String = "pending",
    val pendingSync: Boolean = false,
    val midtransOrderId: String? = null,
    val snapToken: String? = null
) { val total: Int get() = amount }

data class UiState(
    val loggedIn: Boolean = false, val email: String = "", val name: String = "", val selectedRoom: String = "Regular",
    val selectedRoomId: Int? = null, val selectedDate: String = "", val selectedTime: String = "19:00",
    val operatingHours: Map<Int, Pair<String, String>> = emptyMap(), val operatingDays: Map<Int, Boolean> = emptyMap(), val duration: Int = 2, val cart: Map<Int, Int> = emptyMap(),
    val selectedBundle: String = "", val bookings: List<Booking> = emptyList(), val rooms: List<RoomOption> = emptyList(),
    val availableRooms: List<RoomOption> = emptyList(), val availableRoomsLoaded: Boolean = false, val availabilityNote: String = "",
    val menuItems: List<MenuItem> = emptyList(), val bundles: List<BundleOption> = emptyList(), val token: String = "",
    val loading: Boolean = false, val message: String = "", val userId: Int = 0, val refreshing: Boolean = false,
    val syncStatus: String = "idle", val pendingSyncCount: Int = 0, val isOnline: Boolean = true,
    val paymentLoading: Boolean = false, val paymentChannel: String = "",
    val roomCategories: List<RoomCategoryDetail> = emptyList(), val roomCategoryDetail: RoomCategoryDetail? = null,
    val roomDetailLoading: Boolean = false, val roomDetailError: String = "",
    val rescheduleLoading: Boolean = false, val rescheduleMessage: String = "",
    val pendingOtpEmail: String? = null, val otpResendAvailableAt: Long = 0L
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
                val availableRooms = rows.filter { it.status.equals("Available", true) && !it.isClosed }.map { RoomOption(it.id, it.name, it.type, it.pricePerHour) }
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
                if (current.userId > 0) combine(repository.observeBookings(current.userId), repository.observeBookingDrafts(current.userId)) { rows, drafts -> rows to drafts }
                else flowOf(emptyList<BookingEntity>() to emptyList<BookingDraftEntity>())
            }.collect { (rows, drafts) ->
                val serverBookings = rows.map(::toBooking)
                val pendingBookings = drafts.map { it.toDraftBooking() }
                update { it.copy(bookings = serverBookings + pendingBookings) }
            }
        }
    }

    private fun toBooking(row: BookingEntity) = Booking(row.bookingCode, row.roomName, row.bookingDate, row.startTime.take(5), row.durationHours, row.roomPricePerHour, "", row.fnbSubtotal, row.bundleName, row.bundlePrice, row.paymentStatus == "paid", row.paymentMethod, row.paymentStatus, row.totalAmount, null, row.id, row.ticketStatus, row.bookingStatus, false, null, null)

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
        return UiState(loggedIn = token.isNotBlank(), email = preferences.getString("email", "") ?: "", name = preferences.getString("name", "") ?: "", token = token, userId = preferences.getInt("userId", 0))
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

    fun authenticate(email: String, password: String, register: Boolean, done: (Boolean, String) -> Unit) {
        val normalized = email.trim().lowercase(Locale.ROOT)
        if (!android.util.Patterns.EMAIL_ADDRESS.matcher(normalized).matches()) { done(false, "Masukkan alamat email yang valid."); return }
        if (password.length < 8) { done(false, "Kata sandi minimal 8 karakter."); return }
        update { it.copy(loading = true, message = "") }
        apiCall({
            if (register) {
                val pendingResult = repository.register(normalized, password, normalized.substringBefore("@").replaceFirstChar { it.uppercase() })
                val pending = pendingResult.data as? RegisterPendingResponse ?: throw IllegalStateException(pendingResult.message ?: "Registrasi gagal.")
                val pendingEmail = pending.email?.takeIf { it.isNotBlank() } ?: normalized
                val resendCooldown = (pending.resend_cooldown ?: 60).toLong().coerceAtLeast(0L)
                mainHandler.post {
                    update { it.copy(loading = false, pendingOtpEmail = pendingEmail, otpResendAvailableAt = System.currentTimeMillis() + resendCooldown * 1000L, message = "") }
                    done(false, "")
                }
                return@apiCall
            }
            val result = repository.login(normalized, password)
            if (result.error == "email_not_verified") {
                mainHandler.post {
                    update { it.copy(loading = false, pendingOtpEmail = normalized, otpResendAvailableAt = 0L, message = "") }
                    done(false, "")
                }
                return@apiCall
            }
            val auth = result.data as? AuthResponse ?: throw IllegalStateException(result.message ?: "Autentikasi gagal.")
            val user = auth.user ?: throw IllegalStateException("Respons autentikasi tidak valid. Pastikan aplikasi sudah versi terbaru.")
            val token = auth.token ?: throw IllegalStateException("Respons autentikasi tidak valid. Pastikan aplikasi sudah versi terbaru.")
            preferences.edit().putString("apiToken", token).putString("email", user.email).putString("name", user.name).putInt("userId", user.id).apply()
            kotlinx.coroutines.runBlocking { repository.cacheProfile(user) }
            mainHandler.post {
                update { it.copy(loggedIn = true, email = user.email, name = user.name, token = token, userId = user.id, loading = false, message = "", pendingOtpEmail = null) }
                refreshServerData(); done(true, "")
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

    fun googleLogin(activity: Activity, done: (Boolean, String) -> Unit) {
        update { it.copy(loading = true, message = "") }
        apiCall({
            val webClientId = BuildConfig.GOOGLE_WEB_CLIENT_ID
            val helper = GoogleLoginHelper(activity, webClientId)
            val result = kotlinx.coroutines.runBlocking { helper.signIn() }
            if (result.isFailure) throw IllegalStateException(result.exceptionOrNull()?.message ?: "Login Google gagal.")
            val idToken = result.getOrThrow()
            val authResult = repository.googleLogin(idToken)
            val auth = authResult.data as? AuthResponse ?: throw IllegalStateException(authResult.message ?: "Login Google gagal.")
            val user = auth.user ?: throw IllegalStateException("Respons login Google tidak valid. Pastikan aplikasi sudah versi terbaru.")
            val token = auth.token ?: throw IllegalStateException("Respons login Google tidak valid. Pastikan aplikasi sudah versi terbaru.")
            preferences.edit().putString("apiToken", token).putString("email", user.email).putString("name", user.name).putInt("userId", user.id).apply()
            kotlinx.coroutines.runBlocking { repository.cacheProfile(user) }
            mainHandler.post {
                update { it.copy(loggedIn = true, email = user.email, name = user.name, token = token, userId = user.id, loading = false, message = "") }
                refreshServerData(); done(true, "")
            }
        }, { error -> mainHandler.post { update { it.copy(loading = false) }; done(false, error) } })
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

            val roomResponse = repository.rooms(token)
            if (roomResponse.data == null) throw IllegalStateException(roomResponse.message ?: "Gagal memuat ruangan.")
            val roomsFromApi = roomResponse.data.data.map { RoomOption(it.id, it.name, it.type, it.price_per_hour) }

            val categoryResponse = repository.fnbCategories(token)
            if (categoryResponse.data == null) throw IllegalStateException(categoryResponse.message ?: "Gagal memuat menu.")
            val menuFromApi = categoryResponse.data?.flatMap { cat ->
                cat.items?.map { item ->
                    val category = when (cat.name) { "Makanan" -> MenuCategory.FOOD; "Minuman" -> MenuCategory.DRINK; else -> MenuCategory.SNACK }
                    MenuItem(item.id, item.name, item.price, category)
                } ?: emptyList()
            } ?: emptyList()

            val bundleResponse = repository.bundles(token)
            if (bundleResponse.data == null) throw IllegalStateException(bundleResponse.message ?: "Gagal memuat paket.")
            val bundlesFromApi = bundleResponse.data?.map { BundleOption(it.id, it.name, it.included_description, it.price, it.room_type, it.duration_hours) } ?: emptyList()
            val roomsCached = roomResponse.data.data.map { RoomEntity(it.id, it.name, it.type, it.price_per_hour, it.status, it.is_closed) }
            val fnbCached = categoryResponse.data?.flatMap { category -> category.items.orEmpty().map { item -> FnbEntity(item.id, item.category_id ?: category.id, category.name, item.name, item.price, item.is_available) } } ?: emptyList()
            val bundlesCached = bundleResponse.data?.map { BundleEntity(it.id, it.name, it.included_description, it.price, it.room_type, it.duration_hours, it.is_active) } ?: emptyList()

            val hoursResponse = repository.operatingHours(token)
            if (hoursResponse.data == null) throw IllegalStateException(hoursResponse.message ?: "Gagal memuat jam operasional.")
            val hoursList = hoursResponse.data.orEmpty()
            val hours = hoursList.filter { it.is_open && it.open_time != null && it.close_time != null }.associate { it.day_of_week to (it.open_time!!.take(5) to it.close_time!!.take(5)) }
            val openDays = hoursList.associate { it.day_of_week to it.is_open }
            val cachedHours = hoursList.map { OperatingHourEntity(it.day_of_week, it.open_time, it.close_time, it.is_open) }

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
                    snapToken = trx?.snap_token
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
            mainHandler.post { update { it.copy(rooms = roomsFromApi, menuItems = menuFromApi, bundles = bundlesFromApi, operatingHours = hours, operatingDays = openDays, bookings = serverBookings, userId = resolvedUserId, name = profile?.name ?: it.name, email = profile?.email ?: it.email, loading = false, refreshing = false, syncStatus = if (conflict) "conflict" else "online", pendingSyncCount = pendingCount, message = message) } }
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
    fun setRoom(room: RoomOption) = update { it.copy(selectedRoom = room.name, selectedRoomId = room.id) }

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
            val result = repository.availableRooms(token, isoDate, startTime, duration)
            val rooms = result.data
            if (rooms == null) throw IllegalStateException(result.message ?: "Gagal memeriksa ketersediaan ruangan.")
            val options = rooms.map { RoomOption(it.id, it.name, it.type, it.price_per_hour, it.remaining) }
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
        if (s.token.isBlank() || s.roomCategories.isNotEmpty()) return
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
    fun clearMessage() = update { it.copy(message = "") }

    fun saveProfile(name: String) {
        val s = _state.value
        if (!networkMonitor.isOnline()) {
            apiCall({
                kotlinx.coroutines.runBlocking { repository.enqueueProfileChange(s.userId, name.trim()) }
                mainHandler.post { update { it.copy(name = name.trim(), isOnline = false, syncStatus = "offline", message = "Perubahan profil disimpan offline. Akan dikirim otomatis saat online.") } }
            })
            return
        }
        apiCall({
            val result = repository.updateProfile(s.token, name.trim())
            if (result.data == null) throw IllegalStateException(result.message ?: "Gagal memperbarui profil.")
            mainHandler.post {
                preferences.edit().putString("name", name.trim()).apply()
                update { it.copy(name = result.data.name, message = "Profil berhasil diperbarui.") }
                kotlinx.coroutines.runBlocking { repository.cacheProfile(result.data) }
            }
        })
    }

    fun setPaymentChannel(channel: String) { update { it.copy(paymentChannel = channel) } }


    fun createBooking(method: String = "cash_at_counter", done: (Boolean, String, Int?) -> Unit) {
        val s = _state.value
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
        val request = BookingRequest(room_id = roomId, booking_date = date, start_time = s.selectedTime, end_time = end, duration_hours = s.duration, payment_method = method, bundle_id = bundleId, items = items)
        if (!networkMonitor.isOnline()) {
            update { it.copy(loading = true, message = "Menyimpan booking offline…") }
            apiCall({
                kotlinx.coroutines.runBlocking { repository.enqueueBooking(s.userId, request) }
                mainHandler.post {
                    update { it.copy(cart = emptyMap(), selectedBundle = "", loading = false, isOnline = false, syncStatus = "offline", message = "Booking disimpan offline. Akan dikirim otomatis saat koneksi pulih.") }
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
                update { it.copy(cart = emptyMap(), selectedBundle = "", loading = false, message = if (method == "midtrans") "Booking dibuat. Menyiapkan pembayaran…" else "Booking dibuat. Pembayaran belum lunas.") }
                refreshServerData(); done(true, booking.booking_code, booking.id)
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
                customer_name = s.name.ifBlank { s.email.substringBefore("@") },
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
    fun rescheduleBooking(id: Int, bookingDate: String, startTime: String) {
        val s = _state.value
        if (s.token.isBlank()) return
        update { it.copy(rescheduleLoading = true, rescheduleMessage = "") }
        apiCall({
            val result = repository.rescheduleBooking(s.token, id, RescheduleBookingRequest(bookingDate, startTime), repository.newOperationId())
            if (result.data == null) throw IllegalStateException(result.message ?: "Reschedule gagal.")
            mainHandler.post { update { it.copy(rescheduleLoading = false, rescheduleMessage = "Jadwal booking berhasil diperbarui.") } }
            refreshServerData()
        }, { error -> mainHandler.post { update { it.copy(rescheduleLoading = false, rescheduleMessage = error) } } })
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

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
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
    var splash by remember { mutableStateOf(true) }
    LaunchedEffect(state.loggedIn) { if (state.loggedIn) vm.refreshServerData() }
    LaunchedEffect(Unit) { kotlinx.coroutines.delay(700); splash = false }
    if (splash) Splash() else {
        val nav = rememberNavController()
        NavHost(nav, if (state.loggedIn) "beranda" else "akun") {
            composable("akun") { val context = androidx.compose.ui.platform.LocalContext.current; AuthScreen(state, { email, password, register, done -> vm.authenticate(email, password, register) { ok, error -> if (ok) { nav.navigate("beranda") { popUpTo("akun") { inclusive = true } }; done("") } else done(error) } }, { vm.googleLogin(context as Activity) { ok, error -> if (ok) { nav.navigate("beranda") { popUpTo("akun") { inclusive = true } } } } }, { code, done -> vm.verifyOtp(code) { ok, error -> if (ok) { nav.navigate("beranda") { popUpTo("akun") { inclusive = true } }; done("") } else done(error) } }, { done -> vm.resendOtp(done) }, { vm.cancelOtp() }) }
            composable("beranda") { Shell(nav, "beranda", state) { HomeScreen(nav, state) } }
            composable("booking") { Shell(nav, "booking", state) { BookingScreen(nav, vm, state) } }
            composable("paket") { Shell(nav, "paket", state) { BundleScreen(nav, vm, state) } }
            composable("makanan") { Shell(nav, "makanan", state) { FoodScreen(nav, vm, state) } }
            composable("transaksi") { Shell(nav, "transaksi", state) { TransactionsScreen(nav, vm, state) } }
            composable("tiket") { Shell(nav, "tiket", state) { TicketScreen(nav, vm, state) } }
            composable("scan") { QrScannerScreen(nav, { code -> }) }
            composable("profil") { Shell(nav, "profil", state) { ProfileScreen(vm, state) { nav.navigate("akun") { popUpTo("profil") { inclusive = true } } } } }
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

@Composable private fun AuthScreen(state: UiState, onAuth: (String, String, Boolean, (String) -> Unit) -> Unit, onGoogleAuth: () -> Unit, onVerifyOtp: (String, (String) -> Unit) -> Unit, onResendOtp: ((String) -> Unit) -> Unit, onCancelOtp: () -> Unit) {
    val pendingEmail = state.pendingOtpEmail
    if (pendingEmail != null) { OtpVerificationScreen(pendingEmail, state.otpResendAvailableAt, state.loading, onVerifyOtp, onResendOtp, onCancelOtp); return }
    var register by remember { mutableStateOf(false) }; var email by remember { mutableStateOf("") }; var password by remember { mutableStateOf("") }; var error by remember { mutableStateOf("") }; var showPassword by remember { mutableStateOf(false) }
    Column(Modifier.fillMaxSize().padding(24.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.Center) {
        Text("Selamat datang di", color = MaterialTheme.colorScheme.secondary, fontWeight = FontWeight.Bold); Text("PlayBook", color = MaterialTheme.colorScheme.onSurface, fontSize = 42.sp, fontWeight = FontWeight.Black)
        Text(if (register) "Buat akun dan mulai pengalaman bermainmu." else "Sewa ruang bermain PlayStation favoritmu.", color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 8.dp, bottom = 28.dp))
        OutlinedTextField(email, { email = it }, label = { Text("alamat email") }, singleLine = true, modifier = Modifier.fillMaxWidth())
        Spacer(Modifier.height(12.dp))
        OutlinedTextField(password, { password = it }, label = { Text("Kata sandi") }, singleLine = true, visualTransformation = if (showPassword) VisualTransformation.None else PasswordVisualTransformation(), trailingIcon = { IconButton({ showPassword = !showPassword }) { Icon(if (showPassword) Icons.Default.VisibilityOff else Icons.Default.Visibility, "Tampilkan kata sandi") } }, modifier = Modifier.fillMaxWidth())
        if (error.isNotEmpty()) Text(error, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(top = 8.dp))
        Button({ onAuth(email, password, register) { error = it } }, Modifier.fillMaxWidth().padding(top = 20.dp), colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) { Text(if (register) "Daftar" else "Masuk") }
        TextButton({ register = !register; error = "" }, Modifier.align(Alignment.CenterHorizontally)) { Text(if (register) "Sudah punya akun? Masuk" else "Belum punya akun? Daftar") }
        Spacer(Modifier.height(16.dp))
        OutlinedButton({ onGoogleAuth() }, Modifier.fillMaxWidth(), colors = ButtonDefaults.outlinedButtonColors(contentColor = MaterialTheme.colorScheme.onSurface)) {
            Icon(Icons.Default.AccountCircle, "Google", tint = Color(0xFF4285F4), modifier = Modifier.size(20.dp))
            Spacer(Modifier.width(8.dp))
            Text("Masuk dengan Google", fontWeight = FontWeight.SemiBold)
        }
        Text("Data akun disimpan hanya di perangkat ini.", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp, modifier = Modifier.align(Alignment.CenterHorizontally))
    }
}

@Composable private fun OtpVerificationScreen(email: String, resendAvailableAt: Long, loading: Boolean, onVerify: (String, (String) -> Unit) -> Unit, onResend: ((String) -> Unit) -> Unit, onCancel: () -> Unit) {
    var code by remember { mutableStateOf("") }; var error by remember { mutableStateOf("") }
    var now by remember { mutableStateOf(System.currentTimeMillis()) }
    LaunchedEffect(resendAvailableAt) { while (true) { now = System.currentTimeMillis(); kotlinx.coroutines.delay(1000) } }
    val remaining = ((resendAvailableAt - now) / 1000).coerceAtLeast(0L).toInt()
    Column(Modifier.fillMaxSize().padding(24.dp).verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.Center) {
        Text("Verifikasi Email", color = MaterialTheme.colorScheme.secondary, fontWeight = FontWeight.Bold); Text("PlayBook", color = MaterialTheme.colorScheme.onSurface, fontSize = 42.sp, fontWeight = FontWeight.Black)
        Text("Kode 6 digit dikirim ke ${maskEmail(email)}", color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 8.dp, bottom = 20.dp))
        OutlinedTextField(code, { input -> if (input.length <= 6 && input.all { it.isDigit() }) { code = input; error = "" } }, label = { Text("Kode OTP") }, singleLine = true, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.NumberPassword), modifier = Modifier.fillMaxWidth())
        if (error.isNotEmpty()) Text(error, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(top = 8.dp))
        Button({ onVerify(code) { error = it } }, Modifier.fillMaxWidth().padding(top = 20.dp), enabled = code.length == 6 && !loading, colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) { if (loading) CircularProgressIndicator(Modifier.size(18.dp), color = MaterialTheme.colorScheme.onSecondary, strokeWidth = 2.dp) else Text("Verifikasi") }
        if (remaining > 0) Text("Kirim ulang dalam ${remaining / 60}:${(remaining % 60).toString().padStart(2, '0')}", color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.align(Alignment.CenterHorizontally).padding(top = 12.dp))
        else TextButton({ if (!loading) onResend { error = it } }, Modifier.align(Alignment.CenterHorizontally), enabled = !loading) { Text("Kirim ulang kode") }
        TextButton({ error = ""; onCancel() }, Modifier.align(Alignment.CenterHorizontally)) { Text("Ubah email") }
    }
}

private fun maskEmail(email: String): String {
    val name = email.substringBefore("@")
    val domain = email.substringAfter("@", "")
    return if (name.length <= 1 || domain.isEmpty()) email else "${name.first()}***@$domain"
}

@Composable private fun Shell(nav: NavHostController, current: String, state: UiState, content: @Composable () -> Unit) {
    Scaffold(topBar = { SyncStatusBar(state) }, bottomBar = { NavigationBar(containerColor = MaterialTheme.colorScheme.surface) {
        listOf("beranda" to (Icons.Default.Home to "Beranda"), "booking" to (Icons.Default.EventSeat to "Booking"), "tiket" to (Icons.Default.ConfirmationNumber to "Tiket"), "transaksi" to (Icons.Default.ReceiptLong to "Transaksi"), "profil" to (Icons.Default.Person to "Profil")).forEach { (route, pair) ->
            NavigationBarItem(selected = current == route, onClick = { nav.navigate(route) { launchSingleTop = true } }, icon = { Icon(pair.first, null) }, label = { Text(pair.second, fontWeight = FontWeight.SemiBold) }, colors = NavigationBarItemDefaults.colors(selectedIconColor = MaterialTheme.colorScheme.onPrimary, selectedTextColor = MaterialTheme.colorScheme.primary, indicatorColor = MaterialTheme.colorScheme.primary, unselectedIconColor = MaterialTheme.colorScheme.onSurfaceVariant, unselectedTextColor = MaterialTheme.colorScheme.onSurfaceVariant))
        }
    } }) { padding -> Box(Modifier.padding(padding)) { content() } }
}

@Composable private fun SyncStatusBar(state: UiState) {
    if (!state.loggedIn) return
    val status = when {
        !state.isOnline -> Pair(ErrorRed, "Offline · data terakhir tersimpan")
        state.syncStatus == "syncing" || state.refreshing -> Pair(WarningAmber, "Menyinkronkan…")
        state.syncStatus == "conflict" -> Pair(WarningAmber, "Konflik · ${state.pendingSyncCount} perubahan menunggu")
        state.pendingSyncCount > 0 -> Pair(WarningAmber, "${state.pendingSyncCount} perubahan menunggu sinkronisasi")
        state.syncStatus == "error" -> Pair(ErrorRed, "Gagal sinkronisasi · cek koneksi")
        state.syncStatus == "idle" -> Pair(MaterialTheme.colorScheme.onSurfaceVariant, "Menyiapkan sinkronisasi…")
        else -> Pair(SuccessGreen, "Online · tersinkron")
    }
    val color = status.first
    val label = status.second
    Row(Modifier.fillMaxWidth().background(color).padding(horizontal = 20.dp, vertical = 6.dp), verticalAlignment = Alignment.CenterVertically) {
        Box(Modifier.size(8.dp).background(Color.White, androidx.compose.foundation.shape.CircleShape))
        Spacer(Modifier.width(8.dp))
        Text(label, color = Color.White, fontSize = 12.sp, fontWeight = FontWeight.SemiBold)
    }
}

@Composable private fun Header(title: String, subtitle: String? = null, back: (() -> Unit)? = null) {
    Row(Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 18.dp), verticalAlignment = Alignment.CenterVertically) {
        if (back != null) IconButton(back) { Icon(Icons.Default.ArrowBack, "Kembali") }
        Column(Modifier.weight(1f)) { Text(title, fontSize = 25.sp, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onBackground); subtitle?.let { Text(it, color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 16.sp, fontWeight = FontWeight.Medium) } }
    }
}

@Composable private fun HomeScreen(nav: NavHostController, state: UiState) {
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Hai, ${state.name.ifEmpty { state.email.substringBefore("@") }} 👋", "Siap bermain hari ini?")
        Card(Modifier.padding(horizontal = 20.dp).fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primary), shape = MaterialTheme.shapes.extraLarge) {
            Column(Modifier.padding(22.dp)) { Text("PLAYBOOK", color = MaterialTheme.colorScheme.onPrimary, fontWeight = FontWeight.Bold); Text("Waktu bermainmu,\nlebih seru dan nyaman.", color = MaterialTheme.colorScheme.onPrimary, fontSize = 25.sp, fontWeight = FontWeight.Bold); Button({ nav.navigate("booking") }, Modifier.padding(top = 18.dp), colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) { Text("Booking ruangan  →") } }
        }
        Text("Aksi cepat", color = MaterialTheme.colorScheme.onBackground, fontWeight = FontWeight.Bold, fontSize = 19.sp, modifier = Modifier.padding(24.dp, 24.dp, 20.dp, 12.dp))
        Row(Modifier.fillMaxWidth().padding(horizontal = 20.dp), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            ActionCard("Booking ruangan", Icons.Default.EventSeat, Modifier.weight(1f)) { nav.navigate("booking") }
            ActionCard("Paket bundling", Icons.Default.CardGiftcard, Modifier.weight(1f)) { nav.navigate("paket") }
            ActionCard("Pesan F&B", Icons.Default.Fastfood, Modifier.weight(1f)) { nav.navigate("makanan") }
            ActionCard("Scan QR", Icons.Default.QrCodeScanner, Modifier.weight(1f)) { nav.navigate("scan") }
        }
        Text("Booking terakhir", color = MaterialTheme.colorScheme.onBackground, fontWeight = FontWeight.Bold, fontSize = 19.sp, modifier = Modifier.padding(24.dp, 24.dp, 20.dp, 12.dp))
        val latest = state.bookings.firstOrNull()
        if (latest == null) Text("Belum ada booking. Yuk, pilih ruanganmu!", color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(horizontal = 20.dp))
        else BookingMiniCard(latest) { nav.navigate("tiket") }
    }
}

@Composable private fun ActionCard(label: String, icon: androidx.compose.ui.graphics.vector.ImageVector, modifier: Modifier = Modifier, onClick: () -> Unit) = Card(modifier.height(150.dp).clickable(onClick = onClick), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.secondaryContainer)) { Column(Modifier.padding(14.dp)) { Icon(icon, null, tint = MaterialTheme.colorScheme.secondary, modifier = Modifier.size(30.dp)); Spacer(Modifier.height(12.dp)); Text(label, color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.Bold, lineHeight = 21.sp) } }
@Composable private fun BookingMiniCard(b: Booking, onClick: () -> Unit) = Card(Modifier.padding(horizontal = 20.dp).fillMaxWidth().clickable(onClick = onClick), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primaryContainer)) { Row(Modifier.padding(16.dp), verticalAlignment = Alignment.CenterVertically) { Icon(Icons.Default.ConfirmationNumber, null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(38.dp)); Column(Modifier.padding(start = 14.dp).weight(1f)) { Text("${b.date} · ${b.time}", fontWeight = FontWeight.Bold); Text("${b.room} · ${b.id}", color = MaterialTheme.colorScheme.onSurfaceVariant) }; Text(if (b.paymentStatus == "paid") "LUNAS" else "BELUM DIBAYAR", color = if (b.paymentStatus == "paid") SuccessGreen else MaterialTheme.colorScheme.secondary, fontSize = 11.sp, fontWeight = FontWeight.Bold) } }

@Composable private fun BookingScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    val context = androidx.compose.ui.platform.LocalContext.current
    var showDatePicker by remember { mutableStateOf(false) }
    var showDurationPicker by remember { mutableStateOf(false) }
    var showRoomPicker by remember { mutableStateOf(false) }
    var pendingRoomId by remember(state.selectedRoomId) { mutableStateOf(state.selectedRoomId) }
    var detailRoom by remember { mutableStateOf<RoomOption?>(null) }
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
    LaunchedEffect(Unit) {
        if (state.selectedDate.isBlank()) vm.setDate(SimpleDateFormat("dd MMMM yyyy", Locale("id", "ID")).format(Date()))
    }
    LaunchedEffect(state.token) {
        if (state.roomCategories.isEmpty()) vm.loadRoomCategories()
    }
    LaunchedEffect(state.selectedDate, state.selectedTime, state.duration) { vm.refreshAvailability() }
    val snackCount = state.cart.values.sum()
    val roomsToShow = if (state.availableRoomsLoaded) state.availableRooms else state.rooms
    val selectedRoom = roomsToShow.firstOrNull { it.id == state.selectedRoomId }
        ?: roomsToShow.firstOrNull { it.name == state.selectedRoom }
    val canContinue = state.selectedRoomId != null && state.selectedDate.isNotBlank() && state.selectedTime.isNotBlank()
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
        SectionTitle("Tambah snack", MaterialTheme.colorScheme.onSurface)
        OutlinedButton({ nav.navigate("makanan") }, Modifier.padding(horizontal = 20.dp).fillMaxWidth()) {
            Icon(Icons.Default.Fastfood, null, tint = MaterialTheme.colorScheme.onSurface)
            Spacer(Modifier.width(8.dp))
            Column(Modifier.weight(1f)) {
                Text("Tambahkan snack", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                Text(if (snackCount == 0) "Belum ada item" else "$snackCount item dipilih", color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.SemiBold)
            }
        }
        Button({ nav.navigate("ringkasan") }, enabled = canContinue, modifier = Modifier.fillMaxWidth().padding(20.dp), colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) { Text("Lanjut ke ringkasan  →") }
    }
    if (showDatePicker) {
        DatePickerDialog(onDismissRequest = { showDatePicker = false }, confirmButton = { TextButton({
            val millis = datePickerState.selectedDateMillis ?: return@TextButton
            val selected = Date(millis)
            val cal = Calendar.getInstance()
            cal.add(Calendar.DAY_OF_MONTH, 7)
            if (selected.time > cal.timeInMillis) { return@TextButton }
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
                            Column(Modifier.weight(1f)) {
                                Text(room.name, fontWeight = FontWeight.Bold, color = if (selected) MaterialTheme.colorScheme.secondary else MaterialTheme.colorScheme.onSurface)
                                Text("${room.type} · ${rupiah(room.price)} per jam", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                                room.remaining?.let { Text("Sisa $it ruangan tersedia", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp) }
                            }
                            TextButton(onClick = {
                                pendingRoomId = room.id
                                detailRoom = room
                                showRoomPicker = false
                                val category = state.roomCategories.firstOrNull { it.name.equals(room.type, ignoreCase = true) }
                                if (category != null) vm.loadRoomDetail(category.id) else vm.clearRoomDetail()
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
    detailRoom?.let { room ->
        val detail = state.roomCategoryDetail
        AlertDialog(
            onDismissRequest = { detailRoom = null; vm.clearRoomDetail(); showRoomPicker = true },
            title = { Text(detail?.name ?: room.name) },
            text = {
                Column(Modifier.verticalScroll(rememberScrollState())) {
                    when {
                        state.roomDetailLoading -> {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                                Spacer(Modifier.width(12.dp))
                                Text("Memuat detail ruangan…")
                            }
                        }
                        state.roomDetailError.isNotBlank() -> Text(state.roomDetailError, color = MaterialTheme.colorScheme.error)
                        detail == null -> Text("Detail room belum tersedia.", color = MaterialTheme.colorScheme.onSurfaceVariant)
                        else -> {
                            detail.description?.takeIf { it.isNotBlank() }?.let {
                                Text(it, color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 13.sp)
                                Spacer(Modifier.height(8.dp))
                            }
                            DetailRow("Kategori", detail.name)
                            detail.tv_size_inch?.let { DetailRow("Ukuran TV", "$it inch") }
                            detail.playstation_count?.let { DetailRow("PlayStation", "$it unit") }
                            detail.controller_count?.let { DetailRow("Controller", "$it buah") }
                            detail.seat_type?.takeIf { it.isNotBlank() }?.let { DetailRow("Tipe kursi", it) }
                            detail.privacy_type?.takeIf { it.isNotBlank() }?.let { value ->
                                DetailRow("Privasi", value.replaceFirstChar { c -> if (c.isLowerCase()) c.titlecase(Locale("id", "ID")) else c.toString() })
                            }
                            detail.additional_facilities?.takeIf { it.isNotBlank() }?.let { DetailRow("Fasilitas tambahan", it) }
                            Spacer(Modifier.height(8.dp))
                            Text("Fasilitas", fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onSurface)
                            if (detail.facilities.isEmpty()) {
                                Text("Belum ada fasilitas untuk kategori ini.", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 13.sp, modifier = Modifier.padding(top = 4.dp))
                            } else {
                                detail.facilities.forEach { facility ->
                                    Row(Modifier.fillMaxWidth().padding(vertical = 6.dp), verticalAlignment = Alignment.CenterVertically) {
                                        Icon(facilityIcon(facility.icon), null, tint = MaterialTheme.colorScheme.secondary, modifier = Modifier.size(22.dp))
                                        Spacer(Modifier.width(10.dp))
                                        Column(Modifier.weight(1f)) {
                                            Text(facility.name, fontWeight = FontWeight.SemiBold)
                                            facility.description?.takeIf { it.isNotBlank() }?.let {
                                                Text(it, color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            },
            confirmButton = {
                TextButton(
                    onClick = {
                        vm.setRoom(room)
                        detailRoom = null
                        vm.clearRoomDetail()
                        showRoomPicker = false
                    },
                    enabled = !state.roomDetailLoading
                ) { Text("Pilih room ini") }
            },
            dismissButton = {
                TextButton(onClick = { detailRoom = null; vm.clearRoomDetail(); showRoomPicker = true }) { Text("Tutup") }
            }
        )
    }
}

@Composable private fun BundleScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) { Header("Paket bundling", "Lebih hemat untuk pengalaman lengkap", { nav.popBackStack() }); SectionTitle("Pilih paket")
        state.bundles.forEach { bundle -> Card(Modifier.padding(horizontal = 20.dp, vertical = 7.dp).fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = if (bundle.name == "Paket Perayaan") MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.secondaryContainer)) { Column(Modifier.padding(18.dp)) { Text(bundle.name, color = if (bundle.name == "Paket Perayaan") MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurface, fontSize = 19.sp, fontWeight = FontWeight.Bold); Text(bundle.detail, color = if (bundle.name == "Paket Perayaan") MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.8f) else MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 8.dp)); Text(rupiah(bundle.price), color = if (bundle.name == "Paket Perayaan") MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.Bold, modifier = Modifier.padding(top = 8.dp)); Button({ vm.chooseBundle(bundle.name); nav.navigate("ringkasan") }, Modifier.padding(top = 12.dp), colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) { Text("Gunakan paket") } } } }
}
}

@Composable private fun FoodScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    var selectedCategory by remember { mutableStateOf(MenuCategory.FOOD) }
    val visibleMenu = state.menuItems.filter { it.category == selectedCategory }
    val foodTotal = state.cart.entries.sumOf { (id, quantity) -> (state.menuItems.find { it.id == id }?.price ?: 0) * quantity }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Makanan & minuman", "Tambahkan ke bookingmu", { nav.popBackStack() })
        SectionTitle("Menu F&B")
        TabRow(selectedTabIndex = MenuCategory.values().indexOf(selectedCategory), modifier = Modifier.padding(horizontal = 20.dp)) { MenuCategory.values().forEach { category -> Tab(selected = selectedCategory == category, onClick = { selectedCategory = category }, text = { Text(category.title, fontWeight = FontWeight.SemiBold) }, selectedContentColor = MaterialTheme.colorScheme.secondary, unselectedContentColor = MaterialTheme.colorScheme.onSurfaceVariant) } }
        visibleMenu.forEach { item ->
            val count = state.cart[item.id] ?: 0
            Card(Modifier.padding(horizontal = 20.dp, vertical = 5.dp).fillMaxWidth()) { Row(Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) { Column(Modifier.weight(1f)) { Text(item.name, fontWeight = FontWeight.Bold); Text(rupiah(item.price), color = MaterialTheme.colorScheme.onSurfaceVariant) }; IconButton({ vm.removeMenu(item.id) }, enabled = count > 0) { Icon(Icons.Default.RemoveCircleOutline, "Kurangi") }; Text("$count", fontWeight = FontWeight.Bold); IconButton({ vm.addMenu(item.id) }) { Icon(Icons.Default.AddCircle, "Tambah") } } }
        }
        if (foodTotal > 0) { Card(Modifier.padding(horizontal = 20.dp, vertical = 12.dp).fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primaryContainer)) { Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) { Text("TOTAL F&B", color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.Bold, fontSize = 16.sp); Text(rupiah(foodTotal), color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.Bold, fontSize = 16.sp) } } }
        Button({ nav.navigate("ringkasan") }, Modifier.fillMaxWidth().padding(20.dp), colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) { Text(if (foodTotal > 0) "Lihat ringkasan · ${rupiah(foodTotal)}" else "Lihat ringkasan") }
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
    val bundle = state.bundles.find { it.name == state.selectedBundle }
    val total = roomPrice * state.duration + foodTotal + (bundle?.price ?: 0)
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Ringkasan booking", "Periksa pesanan sebelum disimpan", { nav.popBackStack() })
        Card(Modifier.padding(horizontal = 20.dp, vertical = 8.dp).fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primaryContainer), shape = MaterialTheme.shapes.extraLarge) { Column(Modifier.padding(18.dp)) { Text("Detail pesanan", color = MaterialTheme.colorScheme.onSurface, fontSize = 18.sp, fontWeight = FontWeight.SemiBold); Text("Pastikan ruangan, jadwal, dan tambahan sudah sesuai.", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 13.sp, modifier = Modifier.padding(top = 4.dp)); Spacer(Modifier.height(12.dp)); SummaryRow("Ruangan", state.selectedRoom); SummaryRow("Waktu", "${state.selectedDate}, ${state.selectedTime}"); SummaryRow("Durasi", "${state.duration} jam") } }
        Card(Modifier.padding(horizontal = 20.dp, vertical = 8.dp).fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface), border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant), shape = MaterialTheme.shapes.extraLarge) { Column(Modifier.padding(vertical = 10.dp)) { Text("Rincian biaya", color = MaterialTheme.colorScheme.onSurface, fontSize = 18.sp, fontWeight = FontWeight.SemiBold, modifier = Modifier.padding(horizontal = 20.dp, vertical = 8.dp)); SummaryRow("Ruangan (${rupiah(roomPrice)} × ${state.duration})", rupiah(roomPrice * state.duration)); SummaryRow("F&B", if (foodTotal == 0) "Tidak ada" else rupiah(foodTotal)); SummaryRow("Paket", if (bundle == null) "Tidak ada" else "${bundle.name} (${rupiah(bundle.price)})"); HorizontalDivider(Modifier.padding(horizontal = 20.dp, vertical = 8.dp)); SummaryRow("Total yang harus dibayar", rupiah(total), true) } }
        Card(Modifier.padding(horizontal = 20.dp, vertical = 8.dp).fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface), border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)) {
            Column(Modifier.padding(16.dp)) {
                Text("Metode pembayaran", fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                Spacer(Modifier.height(8.dp))
                Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.fillMaxWidth().clickable { paymentMethod = "midtrans" }) { RadioButton(selected = paymentMethod == "midtrans", onClick = { paymentMethod = "midtrans" }); Column { Text("Midtrans (QRIS, e-wallet, VA, kartu)", fontWeight = FontWeight.Medium); Text("Bayar online lewat Midtrans Payment Sheet", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp) } }
                Spacer(Modifier.height(4.dp))
                Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.fillMaxWidth().clickable { paymentMethod = "cash_at_counter" }) { RadioButton(selected = paymentMethod == "cash_at_counter", onClick = { paymentMethod = "cash_at_counter" }); Column { Text("Bayar di tempat (Cash)", fontWeight = FontWeight.Medium); Text("Konfirmasi oleh admin/kasir", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp) } }
                if (paymentMethod == "midtrans") {
                    Spacer(Modifier.height(10.dp))
                    Text("Kanal pembayaran", fontWeight = FontWeight.Medium, fontSize = 13.sp)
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
                        Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.fillMaxWidth().clickable { vm.setPaymentChannel(key) }) {
                            RadioButton(selected = state.paymentChannel == key, onClick = { vm.setPaymentChannel(key) })
                            Text(label, fontSize = 13.sp)
                        }
                    }
                }
            }
        }
        val busy = state.loading || state.paymentLoading
        Button({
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
        }, Modifier.fillMaxWidth().padding(20.dp), enabled = !busy && state.selectedRoomId != null, colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) {
            Text(when { state.paymentLoading -> "Menyiapkan pembayaran…"; state.loading -> "Menyimpan…"; paymentMethod == "midtrans" -> "Buat booking & bayar"; else -> "Simpan booking cash" })
        }
        if (busy) LinearProgressIndicator(Modifier.fillMaxWidth().padding(horizontal = 20.dp))
        state.message.takeIf { it.isNotBlank() }?.let { Text(it, color = if (it.contains("berhasil", true) || it.contains("Membuka", true) || it.contains("Menyiapkan", true)) SuccessGreen else ErrorRed, modifier = Modifier.padding(horizontal = 20.dp, vertical = 8.dp)) }
        TextButton({ nav.navigate("makanan") }, Modifier.align(Alignment.CenterHorizontally)) { Text("Ubah F&B") }
    }
}

@Composable private fun PaymentScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState, id: String) {
    val context = androidx.compose.ui.platform.LocalContext.current
    val activity = context as? Activity
    val booking = state.bookings.find { it.id == id || it.serverId.toString() == id }
    Column(Modifier.fillMaxSize().padding(20.dp).verticalScroll(rememberScrollState())) {
        Header("Pembayaran", "Status & metode pembayaran", { nav.popBackStack() })
        if (booking == null) {
            if (state.loading || state.paymentLoading) CircularProgressIndicator(Modifier.padding(20.dp))
            Text("Booking tidak ditemukan atau belum tersinkron.", color = MaterialTheme.colorScheme.onSurfaceVariant)
            Button({ vm.refreshServerData() }, Modifier.padding(top = 12.dp), colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) { Text("Muat ulang") }
        } else {
            Text("Nomor booking: ${booking.id}", fontWeight = FontWeight.Bold)
            Text(rupiah(booking.total), fontSize = 28.sp, fontWeight = FontWeight.Bold, modifier = Modifier.padding(vertical = 24.dp))
            val ps = booking.paymentStatus.lowercase(Locale.ROOT)
            val (statusLabel, statusColor) = when (ps) {
                "paid" -> "LUNAS" to SuccessGreen
                "pending" -> "MENUNGGU PEMBAYARAN" to WarningAmber
                "failed" -> "GAGAL" to Coral
                "expired" -> "KEDALUWARSA" to Coral
                "refunded" -> "REFUND" to MaterialTheme.colorScheme.onSurfaceVariant
                else -> ps.uppercase(Locale.ROOT) to Coral
            }
            Text("Status transaksi: $statusLabel", color = statusColor, fontWeight = FontWeight.Bold)
            Text("Metode: ${paymentMethodLabel(booking.paymentMethod)}", modifier = Modifier.padding(top = 8.dp))
            Text("Status booking: ${booking.bookingStatus}", modifier = Modifier.padding(top = 4.dp))
            Text("Tiket: ${if (booking.ticketStatus in setOf("paid", "active")) "AKTIF/TERBIT" else "BELUM AKTIF"}", modifier = Modifier.padding(top = 4.dp))
            Spacer(Modifier.height(12.dp))
            if (ps != "paid" && booking.paymentMethod == "cash_at_counter") {
                Text("Bayar cash di lokasi. Admin/operator akan memperbarui status setelah pembayaran diterima.", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 13.sp)
            }
            if (ps == "paid") {
                Text("Pembayaran telah dikonfirmasi. Tiket tersedia jika status tiket sudah aktif.", color = SuccessGreen, fontSize = 13.sp)
            }
            if (ps != "paid" && booking.paymentMethod != "cash_at_counter" && !booking.pendingSync) {
                Button({
                    if (activity != null && booking.serverId > 0) vm.startMidtransPayment(activity, booking.serverId, booking.id)
                }, enabled = !state.paymentLoading && activity != null, modifier = Modifier.fillMaxWidth().padding(top = 12.dp), colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) {
                    Text(if (state.paymentLoading) "Menyiapkan…" else "Bayar / Lanjutkan via Midtrans")
                }
                Text("Pilih metode (QRIS, e-wallet, VA, kartu, dll) di Payment Sheet Midtrans.", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp, modifier = Modifier.padding(top = 6.dp))
            }
            if (state.paymentLoading) LinearProgressIndicator(Modifier.fillMaxWidth().padding(top = 8.dp))
            state.message.takeIf { it.isNotBlank() }?.let { Text(it, color = if (it.contains("berhasil", true)) SuccessGreen else ErrorRed, modifier = Modifier.padding(top = 8.dp)) }
            Button({ vm.refreshServerData() }, Modifier.fillMaxWidth().padding(top = 16.dp), colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)) { Text("Perbarui status", color = MaterialTheme.colorScheme.onPrimary) }
            TextButton({ nav.navigate("transaksi") }, Modifier.align(Alignment.CenterHorizontally)) { Text("Kembali ke transaksi") }
        }
    }
}


@Composable private fun TransactionsScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    LaunchedEffect(Unit) { vm.refreshServerData() }
    var pendingCancel by remember { mutableStateOf<Booking?>(null) }
    var detailBooking by remember { mutableStateOf<Booking?>(null) }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Transaksi", "Riwayat booking kamu")
        if (state.loading) CircularProgressIndicator(Modifier.padding(20.dp))
        if (state.bookings.isEmpty() && !state.loading) Text("Belum ada transaksi.", color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(20.dp))
        state.message.takeIf { it.isNotBlank() }?.let { Text(it, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(horizontal = 20.dp)) }
        state.bookings.forEach { booking ->
            Card(Modifier.padding(horizontal = 20.dp, vertical = 7.dp).fillMaxWidth(), shape = MaterialTheme.shapes.extraLarge) {
                Column(Modifier.padding(16.dp)) {
                    Text(booking.id, fontWeight = FontWeight.Bold)
                    Text("${booking.room} · ${booking.date}, ${booking.time}")
                    Text(rupiah(booking.total), fontWeight = FontWeight.Bold, modifier = Modifier.padding(top = 6.dp))
                    val paymentStatus = booking.paymentStatus.lowercase(Locale.ROOT)
                    if (booking.pendingSync) Text("MENUNGGU SINKRONISASI", color = WarningAmber, fontWeight = FontWeight.Bold, fontSize = 12.sp)
                    else Text(when { paymentStatus == "paid" -> "LUNAS"; paymentStatus == "pending" && booking.paymentMethod == "cash_at_counter" -> "BELUM LUNAS"; paymentStatus == "pending" -> "MENUNGGU PEMBAYARAN"; else -> paymentStatus.uppercase(Locale.ROOT) }, color = if (paymentStatus == "paid") SuccessGreen else Coral, fontWeight = FontWeight.Bold, fontSize = 12.sp)
                    if (booking.pendingSync) {
                        Text("Tersimpan di perangkat. Akan dikirim otomatis saat online.", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp, modifier = Modifier.padding(top = 6.dp))
                    } else {
                        Column(verticalArrangement = Arrangement.spacedBy(6.dp), modifier = Modifier.padding(top = 8.dp)) {
                            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                Button({ nav.navigate("bayar/${booking.id}") }, colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) { Text("Detail / Bayar") }
                                if (booking.bookingStatus == "pending" && paymentStatus != "paid") TextButton({ pendingCancel = booking }) { Text("Batalkan") }
                                TextButton({ detailBooking = booking }) { Text("Rincian") }
                            }
                            if (paymentStatus != "paid" && booking.paymentMethod != "cash_at_counter") {
                                Text(if (paymentStatus in setOf("failed","expired")) "Pembayaran $paymentStatus. Buka detail untuk bayar ulang via Midtrans." else "Pembayaran online (Midtrans) - $paymentStatus.", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                            }
                            if (paymentStatus != "paid" && booking.paymentMethod == "cash_at_counter") {
                                Text("Bayar cash di lokasi, konfirmasi oleh admin.", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                            }
                        }
                    }
                }
            }
        }
    }
    pendingCancel?.let { booking -> AlertDialog(onDismissRequest = { pendingCancel = null }, title = { Text("Batalkan booking?") }, text = { Text("Booking ${booking.id} akan dihapus dari riwayat transaksi.") }, confirmButton = { TextButton({ vm.cancel(booking.serverId); pendingCancel = null }) { Text("Ya, batalkan") } }, dismissButton = { TextButton({ pendingCancel = null }) { Text("Tidak") } }) }
    detailBooking?.let { booking -> BookingDetailDialog(booking, state, vm, { detailBooking = null }) }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable private fun BookingDetailDialog(booking: Booking, state: UiState, vm: BookPlayViewModel, onDismiss: () -> Unit) {
    val foodItems = booking.food.split(";").mapNotNull { item ->
        val parts = item.split(":", limit = 2)
        val quantity = parts.getOrNull(1)?.toIntOrNull() ?: return@mapNotNull null
        parts.firstOrNull()?.takeIf { it.isNotBlank() }?.let { name ->
            val menuItem = state.menuItems.find { it.name == name }
            val itemTotal = menuItem?.price?.times(quantity)
            "$name × $quantity${itemTotal?.let { " · ${rupiah(it)}" } ?: ""}"
        }
    }
    var showReschedule by remember { mutableStateOf(false) }
    var rescheduleDate by remember(booking.id) { mutableStateOf(booking.date) }
    var rescheduleHour by remember(booking.id) { mutableStateOf(booking.time.substringBefore(':').toIntOrNull() ?: 12) }
    var rescheduleMinute by remember(booking.id) { mutableStateOf(booking.time.substringAfter(':').take(2).toIntOrNull() ?: 0) }
    var showRescheduleDatePicker by remember { mutableStateOf(false) }
    var showRescheduleTimePicker by remember { mutableStateOf(false) }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Rincian pesanan", fontWeight = FontWeight.SemiBold) },
        text = {
            Column(Modifier.verticalScroll(rememberScrollState())) {
                DetailRow("ID booking", booking.id)
                DetailRow("Ruangan", booking.room)
                DetailRow("Jadwal", "${booking.date}, ${booking.time}")
                DetailRow("Durasi", "${booking.duration} jam")
                HorizontalDivider(Modifier.padding(vertical = 10.dp))
                Text("Yang dipesan", fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                DetailRow("Booking ruangan", rupiah(booking.roomPrice * booking.duration))
                if (foodItems.isEmpty()) {
                    DetailRow("F&B", "Tidak ada")
                } else {
                    foodItems.forEachIndexed { index, item -> DetailRow(if (index == 0) "F&B" else "", item) }
                    DetailRow("Total F&B", rupiah(booking.foodTotal))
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
                state.rescheduleMessage.takeIf { it.isNotBlank() }?.let {
                    Text(
                        it,
                        color = if (it.contains("berhasil", true)) SuccessGreen else ErrorRed,
                        fontSize = 12.sp,
                        modifier = Modifier.padding(top = 4.dp)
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
                        )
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
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Tiket aktif", "Tunjukkan tiket ini saat datang")
        val active = state.bookings.filter { it.bookingStatus in setOf("pending", "confirmed") && it.paymentStatus == "paid" && it.ticketStatus == "paid" }
        if (active.isEmpty()) Text("Belum ada tiket aktif. Tiket tampil setelah pembayaran dikonfirmasi Admin.", color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(20.dp))
        active.forEach { b ->
            val paymentStatus = b.paymentStatus.lowercase(Locale.ROOT)
            val paymentLabel = when (paymentStatus) { "paid" -> "LUNAS"; "pending" -> "BELUM LUNAS"; "failed" -> "GAGAL"; "expired" -> "KEDALUWARSA"; else -> "STATUS TIDAK DIKETAHUI" }
            val paymentColor = when (paymentStatus) { "paid" -> SuccessGreen; "pending" -> WarningAmber; else -> ErrorRed }
            Card(Modifier.padding(20.dp).fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primary)) {
                Column(Modifier.padding(22.dp)) {
                    Text("TIKET TERBAYAR", color = MaterialTheme.colorScheme.secondary, fontWeight = FontWeight.Bold)
                    Text(b.id, color = MaterialTheme.colorScheme.onPrimary, fontSize = 24.sp, fontWeight = FontWeight.Bold, modifier = Modifier.padding(vertical = 12.dp))
                    Text("Ruangan: ${b.room}", color = MaterialTheme.colorScheme.onPrimary)
                    Text("Tanggal: ${b.date}", color = MaterialTheme.colorScheme.onPrimary)
                    Text("Jam: ${b.time}", color = MaterialTheme.colorScheme.onPrimary)
                    Text("Durasi: ${b.duration} jam", color = MaterialTheme.colorScheme.onPrimary)
                    Text("Status: $paymentLabel", color = paymentColor, fontWeight = FontWeight.Bold, modifier = Modifier.padding(top = 12.dp))
                    Text("Metode: ${paymentMethodLabel(b.paymentMethod)}", color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.8f), fontSize = 12.sp, modifier = Modifier.padding(top = 4.dp))
                    Spacer(Modifier.height(16.dp))
                    Box(
                        Modifier
                            .fillMaxWidth()
                            .background(Color.White, RoundedCornerShape(12.dp))
                            .padding(12.dp),
                        contentAlignment = Alignment.Center
                    ) {
                        QrCodeImage("BOOKPLAY:${b.id}", Modifier.size(180.dp))
                    }
                    Text(
                        "Tunjukkan QR ini kepada admin",
                        color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.8f),
                        fontSize = 12.sp,
                        modifier = Modifier.padding(top = 8.dp)
                    )
                    Text(
                        "Kode booking: ${b.id}",
                        color = MaterialTheme.colorScheme.onPrimary,
                        fontWeight = FontWeight.Bold,
                        modifier = Modifier.padding(top = 4.dp)
                    )
                }
            }
        }
    }
}

@Composable
private fun QrScannerScreen(
    nav: NavHostController,
    onScanned: (String) -> Unit = { }
) {
    val context = LocalContext.current
    val view = LocalView.current
    val scope = rememberCoroutineScope()

    var cameraPermissionGranted by remember {
        mutableStateOf(
            ContextCompat.checkSelfPermission(context, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED
        )
    }
    val cameraPermissionLauncher: ActivityResultLauncher<String> = rememberLauncherForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted ->
        cameraPermissionGranted = granted
    }

    var scanStatus by remember { mutableStateOf(ScanStatus.Scanning) }
    var isProcessing by remember { mutableStateOf(false) }
    var scannedCode by remember { mutableStateOf<String?>(null) }
    var errorMessage by remember { mutableStateOf<String?>(null) }
    var isTorchOn by remember { mutableStateOf(false) }
    var lastProcessedCode by remember { mutableStateOf<String?>(null) }
    var processLock by remember { mutableStateOf(false) }

    val mainHandler = Handler(Looper.getMainLooper())

    val barcodeView = remember { BarcodeView(context) }
    var resultHandler by remember { mutableStateOf<((BarcodeResult) -> Unit)?>(null) }

    val frameSize = 280.dp
    val frameCornerLengthPx = 28f
    val frameCornerThicknessPx = 4f

    fun requestCameraPermission() {
        cameraPermissionLauncher.launch(Manifest.permission.CAMERA)
    }

    fun startScanner() {
        if (!cameraPermissionGranted) {
            requestCameraPermission()
            return
        }
        val handler: (BarcodeResult) -> Unit = { result ->
            mainHandler.post {
                val code = result.text
                if (processLock || code == null || code.isBlank()) return@post
                if (lastProcessedCode == code) return@post

                if (code.contains("BOOKPLAY:", ignoreCase = true)) {
                    lastProcessedCode = code
                    processLock = true
                    scannedCode = code
                    errorMessage = null
                    scanStatus = ScanStatus.Detected
                    view.performHapticFeedback(HapticFeedbackConstants.CONFIRM)
                    scope.launch {
                        delay(900)
                        scanStatus = ScanStatus.Success
                        onScanned(code)
                        nav.popBackStack()
                    }
                } else {
                    lastProcessedCode = code
                    processLock = true
                    scanStatus = ScanStatus.Error
                    errorMessage = "QR Code tidak valid untuk check-in."
                    scope.launch {
                        delay(1500)
                        scanStatus = ScanStatus.Scanning
                        processLock = false
                        lastProcessedCode = null
                    }
                }
            }
        }
        resultHandler = handler
        barcodeView.decodeContinuous(handler)
    }

    fun stopScanner() {
        barcodeView.stopDecoding()
    }

    fun resetScanner() {
        scanStatus = ScanStatus.Scanning
        errorMessage = null
        scannedCode = null
        processLock = false
        lastProcessedCode = null
        mainHandler.postDelayed({ resultHandler?.let { barcodeView.decodeContinuous(it) } }, 300)
    }

    fun toggleTorch() {
        try {
            val target = if (isTorchOn) false else true
            barcodeView.setTorch(target)
            isTorchOn = target
        } catch (e: Exception) {
            isTorchOn = false
            errorMessage = "Flash tidak tersedia pada perangkat ini."
            scope.launch { delay(2000); errorMessage = null }
        }
    }

    DisposableEffect(Unit) {
        onDispose {
            stopScanner()
        }
    }

    LaunchedEffect(Unit) {
        if (cameraPermissionGranted) startScanner()
    }

    Box(Modifier.fillMaxSize()) {
            AndroidView(
                factory = { barcodeView },
                modifier = Modifier.fillMaxSize()
            )

            Box(
                Modifier
                    .fillMaxSize()
                    .clickable(onClick = {})
            ) {
                Canvas(modifier = Modifier.fillMaxSize()) {
                    val screenWidth = size.width
                    val screenHeight = size.height
                    val frameSizePx = min(screenWidth, screenHeight) * 0.72f
                    val frameLeft = (screenWidth - frameSizePx) / 2f
                    val frameTop = (screenHeight - frameSizePx) / 2f
                    val frameRight = frameLeft + frameSizePx
                    val frameBottom = frameTop + frameSizePx

                    val scrimColor = if (scanStatus == ScanStatus.Success) Color(0x8016A34A)
                    else if (scanStatus == ScanStatus.Error) Color(0x80DC2626)
                    else OverlayScrim

                    drawRect(
                        color = scrimColor,
                        size = Size(screenWidth, frameTop),
                        topLeft = Offset(0f, 0f)
                    )
                    drawRect(
                        color = scrimColor,
                        size = Size(screenWidth, screenHeight - frameBottom),
                        topLeft = Offset(0f, frameBottom)
                    )
                    drawRect(
                        color = scrimColor,
                        size = Size(frameLeft, frameBottom - frameTop),
                        topLeft = Offset(0f, frameTop)
                    )
                    drawRect(
                        color = scrimColor,
                        size = Size(screenWidth - frameRight, frameBottom - frameTop),
                        topLeft = Offset(frameRight, frameTop)
                    )
                }
            }

            Box(
                Modifier
                    .fillMaxSize()
            ) {
                val frameColor = when (scanStatus) {
                    ScanStatus.Success -> SuccessGreen
                    ScanStatus.Error -> ErrorRed
                    ScanStatus.Detected -> WarningAmber
                    else -> SuccessGreen
                }

                Column(
                    Modifier
                        .fillMaxSize()
                        .padding(horizontal = 20.dp, vertical = 16.dp)
                ) {
                    Row(
                        Modifier.fillMaxWidth(),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Text(
                            "Scan QR Tiket",
                            style = MaterialTheme.typography.headlineSmall,
                            color = MaterialTheme.colorScheme.onBackground
                        )
                        IconButton(onClick = { nav.popBackStack() }) {
                            Icon(Icons.Default.Close, "Tutup", tint = MaterialTheme.colorScheme.onBackground)
                        }
                    }

                    Spacer(Modifier.height(24.dp))

                    Box(
                        Modifier
                            .width(frameSize)
                            .height(frameSize)
                            .align(Alignment.CenterHorizontally)
                            .background(Color.Transparent, RoundedCornerShape(12.dp))
                    ) {
                        Canvas(
                            modifier = Modifier.fillMaxSize(),
                            onDraw = {
                                val cornerL = frameCornerLengthPx
                                val cornerT = frameCornerThicknessPx
                                val strokeWidth = cornerT

                                val topLeft = Offset(0f, 0f)
                                val topRight = Offset(size.width - strokeWidth, 0f)
                                val bottomLeft = Offset(0f, size.height - strokeWidth)
                                val bottomRight = Offset(size.width - strokeWidth, size.height - strokeWidth)

                                drawLine(
                                    color = frameColor,
                                    start = Offset(0f, cornerL),
                                    end = Offset(0f, 0f),
                                    strokeWidth = strokeWidth
                                )
                                drawLine(
                                    color = frameColor,
                                    start = Offset(0f, 0f),
                                    end = Offset(cornerL, 0f),
                                    strokeWidth = strokeWidth
                                )
                                drawLine(
                                    color = frameColor,
                                    start = Offset(size.width - cornerL, 0f),
                                    end = Offset(size.width, 0f),
                                    strokeWidth = strokeWidth
                                )
                                drawLine(
                                    color = frameColor,
                                    start = Offset(size.width, 0f),
                                    end = Offset(size.width, cornerL),
                                    strokeWidth = strokeWidth
                                )
                                drawLine(
                                    color = frameColor,
                                    start = Offset(0f, size.height - cornerL),
                                    end = Offset(0f, size.height),
                                    strokeWidth = strokeWidth
                                )
                                drawLine(
                                    color = frameColor,
                                    start = Offset(0f, size.height),
                                    end = Offset(cornerL, size.height),
                                    strokeWidth = strokeWidth
                                )
                                drawLine(
                                    color = frameColor,
                                    start = Offset(size.width - cornerL, size.height),
                                    end = Offset(size.width, size.height),
                                    strokeWidth = strokeWidth
                                )
                                drawLine(
                                    color = frameColor,
                                    start = Offset(size.width, size.height - cornerL),
                                    end = Offset(size.width, size.height),
                                    strokeWidth = strokeWidth
                                )

                                val lineY = size.height * 0.5f
                                drawLine(
                                    color = frameColor.copy(alpha = 0.9f),
                                    start = Offset(6f, lineY),
                                    end = Offset(size.width - 6f, lineY),
                                    strokeWidth = 3f
                                )
                                drawCircle(
                                    color = frameColor.copy(alpha = 0.9f),
                                    center = Offset(size.width - 6f, lineY),
                                    radius = 4f
                                )
                            }
                        )
                    }

                    Spacer(Modifier.height(20.dp))

                    when (scanStatus) {
                        ScanStatus.Scanning -> {
                            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                Icon(
                                    imageVector = Icons.Default.QrCodeScanner,
                                    contentDescription = "Scanner",
                                    tint = MaterialTheme.colorScheme.onSurfaceVariant,
                                    modifier = Modifier.size(32.dp)
                                )
                                Spacer(Modifier.height(8.dp))
                                Text(
                                    "Arahkan kamera ke QR Code",
                                    style = MaterialTheme.typography.bodyMedium,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                                Text(
                                    "Posisikan QR di dalam kotak pemindaian",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant.copy(alpha = 0.7f)
                                )
                            }
                        }
                        ScanStatus.Detected -> {
                            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                Icon(
                                    imageVector = Icons.Default.RemoveRedEye,
                                    contentDescription = "Terdeteksi",
                                    tint = WarningAmber,
                                    modifier = Modifier.size(32.dp)
                                )
                                Spacer(Modifier.height(8.dp))
                                Text(
                                    "QR Code terdeteksi, memproses…",
                                    style = MaterialTheme.typography.bodyMedium,
                                    color = WarningAmber,
                                    fontWeight = FontWeight.SemiBold
                                )
                            }
                        }
                        ScanStatus.Success -> {
                            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                Icon(
                                    imageVector = Icons.Default.CheckCircle,
                                    contentDescription = "Berhasil",
                                    tint = SuccessGreen,
                                    modifier = Modifier.size(40.dp)
                                )
                                Spacer(Modifier.height(8.dp))
                                Text(
                                    "QR Code berhasil dipindai",
                                    style = MaterialTheme.typography.bodyMedium,
                                    color = SuccessGreen,
                                    fontWeight = FontWeight.SemiBold
                                )
                                scannedCode?.let {
                                    Text(
                                        it,
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        modifier = Modifier.padding(top = 4.dp)
                                    )
                                }
                            }
                        }
                        ScanStatus.Error -> {
                            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                Icon(
                                    imageVector = Icons.Default.Error,
                                    contentDescription = "Error",
                                    tint = ErrorRed,
                                    modifier = Modifier.size(32.dp)
                                )
                                Spacer(Modifier.height(8.dp))
                                Text(
                                    errorMessage ?: "Gagal memindai QR Code",
                                    style = MaterialTheme.typography.bodyMedium,
                                    color = ErrorRed,
                                    fontWeight = FontWeight.SemiBold
                                )
                                Text(
                                    "Coba lagi atau geser ulang QR Code",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant.copy(alpha = 0.7f)
                                )
                            }
                        }
                    }

                    Spacer(Modifier.weight(1f))

                    if (scanStatus == ScanStatus.Error) {
                        Button(
                            onClick = { resetScanner() },
                            colors = ButtonDefaults.buttonColors(containerColor = ErrorRed)
                        ) {
                            Text("Coba Lagi", color = Color.White)
                        }
                    }

                    Row(
                        Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.End,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        val torchLabel = if (isTorchOn) "Matikan flash" else "Nyalakan flash"
                        IconButton(onClick = { toggleTorch() }) {
                            Icon(
                                imageVector = if (isTorchOn) Icons.Default.FlashlightOn else Icons.Default.FlashOff,
                                contentDescription = torchLabel,
                                tint = if (isTorchOn) WarningAmber else MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                    }
                }
            }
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

private fun paymentMethodLabel(method: String): String = when (method.lowercase(Locale.ROOT)) { "qris", "other_qris" -> "QRIS"; "gopay" -> "GoPay"; "shopeepay" -> "ShopeePay"; "bank_transfer", "bank transfer", "echannel", "bca_va", "bni_va", "bri_va", "permata_va", "other_va" -> "Virtual Account / Transfer"; "credit_card" -> "Kartu Kredit"; "cstore" -> "Convenience Store"; "akulaku" -> "Akulaku"; "kredivo" -> "Kredivo"; "midtrans" -> "Midtrans (Online)"; "cash", "cash_at_counter", "tunai di lokasi" -> "Bayar di Tempat"; else -> method.replace("_", " ").replaceFirstChar { if (it.isLowerCase()) it.titlecase(Locale("id", "ID")) else it.toString() }.ifBlank { "Belum dipilih" } }

@Composable private fun ProfileScreen(vm: BookPlayViewModel, state: UiState, logout: () -> Unit) {
    var name by remember(state.name) { mutableStateOf(state.name) }
    Column(Modifier.fillMaxSize().padding(20.dp).verticalScroll(rememberScrollState())) { Header("Profil pengguna"); Text("Informasi akun", fontWeight = FontWeight.Bold, fontSize = 20.sp); OutlinedTextField(name, { name = it }, label = { Text("Nama") }, modifier = Modifier.fillMaxWidth().padding(top = 14.dp)); OutlinedTextField(state.email, {}, label = { Text("Email") }, enabled = false, modifier = Modifier.fillMaxWidth().padding(top = 12.dp)); Button({ vm.saveProfile(name) }, Modifier.fillMaxWidth().padding(top = 20.dp), colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) { Text("Simpan profil") }; OutlinedButton(logout, Modifier.fillMaxWidth().padding(top = 12.dp)) { Text("Keluar") } }
}

@Composable private fun SectionTitle(s: String, color: Color = MaterialTheme.colorScheme.onBackground) = Text(s, color = color, fontWeight = FontWeight.Bold, fontSize = 18.sp, modifier = Modifier.padding(20.dp, 14.dp, 20.dp, 8.dp))
@Composable private fun ChoiceRow(options: List<String>, selected: String, onClick: (String) -> Unit) = Row(Modifier.horizontalScroll(rememberScrollState()).padding(horizontal = 20.dp), horizontalArrangement = Arrangement.spacedBy(8.dp)) { options.forEach { AssistChip(onClick = { onClick(it) }, label = { Text(it) }, colors = AssistChipDefaults.assistChipColors(containerColor = if (it == selected) MaterialTheme.colorScheme.secondary else MaterialTheme.colorScheme.surfaceVariant, labelColor = if (it == selected) MaterialTheme.colorScheme.onSecondary else MaterialTheme.colorScheme.onSurface)) } }
@Composable private fun SummaryRow(label: String, value: String, bold: Boolean = false) = Row(Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 8.dp), horizontalArrangement = Arrangement.SpaceBetween) { Text(label, fontWeight = if (bold) FontWeight.Bold else FontWeight.Normal); Text(value, fontWeight = if (bold) FontWeight.Bold else FontWeight.Normal, color = if (bold) MaterialTheme.colorScheme.secondary else MaterialTheme.colorScheme.onSurface) }
@Composable private fun DetailRow(label: String, value: String, emphasized: Boolean = false) = Row(Modifier.fillMaxWidth().padding(vertical = 4.dp), horizontalArrangement = Arrangement.SpaceBetween) { Text(label, color = MaterialTheme.colorScheme.onSurfaceVariant, fontWeight = if (emphasized) FontWeight.SemiBold else FontWeight.Normal); Text(value, color = if (emphasized) MaterialTheme.colorScheme.secondary else MaterialTheme.colorScheme.onSurface, fontWeight = if (emphasized) FontWeight.SemiBold else FontWeight.Normal) }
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

private fun rupiah(value: Int) = "Rp%,d".format(Locale("id", "ID"), value).replace(',', '.')
