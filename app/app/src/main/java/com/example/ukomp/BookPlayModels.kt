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
    val appSettings: AppSettings? = null,
    // Tanggal tutup (hari libur) cabang aktif, dari panel admin, tampil di Beranda.
    val closures: List<ClosureNotice> = emptyList()
)
