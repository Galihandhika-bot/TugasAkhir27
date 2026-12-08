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
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavHostController
import androidx.navigation.compose.*
import com.example.ukomp.data.BookPlayRepository
import com.example.ukomp.data.admin.AdminSessionStore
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

class MainActivity : AppCompatActivity() {
    lateinit var midtransLauncher: androidx.activity.result.ActivityResultLauncher<android.content.Intent>
    private val vmHolder: BookPlayViewModel by lazy { androidx.lifecycle.ViewModelProvider(this)[BookPlayViewModel::class.java] }

    override fun onResume() {
        super.onResume()
        // Segera periksa tiket saat aplikasi kembali aktif, jangan tunggu loop.
        vmHolder.pollTicketStatus()
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        // HP dengan mode gelap sistem dulu merusak layar login: Compose memakai
        // DarkColorScheme (teks hampir putih) sementara window tetap terang, dan
        // WebView Turnstile ikut dirender gelap. Karena desain PlayBook hanya punya
        // satu tema (terang), paksa mode terang supaya semua HP tampil sama.
        androidx.appcompat.app.AppCompatDelegate.setDefaultNightMode(
            androidx.appcompat.app.AppCompatDelegate.MODE_NIGHT_NO
        )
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
        setContent { UkompTheme { Surface(color = MaterialTheme.colorScheme.background) { PlayBookApp(vmHolder) } } }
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
    // Disimpan (rememberSaveable + prefs) supaya layar admin tidak hilang saat
    // rotasi atau app dibuka ulang di tengah demo.
    val appContext = LocalContext.current
    val adminSession = remember { AdminSessionStore(appContext) }
    var adminMode by rememberSaveable { mutableStateOf(adminSession.adminModeActive()) }
    LaunchedEffect(adminMode) { adminSession.setAdminModeActive(adminMode) }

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
            composable("beranda") {
                // Muat ulang saat Beranda dibuka: hari libur yang baru ditambahkan admin
                // langsung terlihat tanpa perlu menarik layar atau login ulang.
                LaunchedEffect(Unit) { vm.refreshServerData() }
                Shell(nav, "beranda", state, vm::refreshServerData) { HomeScreen(nav, state) }
            }
            composable("cabang") { Shell(nav, "cabang", state, vm::refreshServerData) { BranchScreen(nav, vm, state) } }
            composable("booking") { Shell(nav, "booking", state, vm::refreshServerData) { BookingScreen(nav, vm, state) } }
            composable("paket") { Shell(nav, "paket", state, vm::refreshServerData) { BundleScreen(nav, vm, state) } }
            composable("paket/{id}") { entry ->
                val bundleId = entry.arguments?.getString("id")?.toIntOrNull() ?: 0
                BundleDetailScreen(nav, vm, state, bundleId)
            }
            composable("makanan") { Shell(nav, "makanan", state, vm::refreshServerData) { FoodScreen(nav, vm, state) } }
            composable("transaksi") { Shell(nav, "transaksi", state, vm::refreshServerData) { TransactionsScreen(nav, vm, state) } }
            composable("tiket") { Shell(nav, "tiket", state, vm::refreshServerData) { TicketScreen(nav, vm, state) } }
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
