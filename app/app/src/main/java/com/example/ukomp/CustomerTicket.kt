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

@Composable internal fun TicketScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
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
        // Subjudul mengikuti isi layar: saat belum ada tiket, kalimat "Tunjukkan QR ini"
        // menjanjikan sesuatu yang tidak ada di layar.
        Header(
            "Tiket",
            if (active.isEmpty()) "Tiket aktif muncul setelah pembayaran dikonfirmasi"
            else "Tunjukkan QR ini saat check-in"
        )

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
                            fontSize = 11.sp, fontWeight = FontWeight.SemiBold, letterSpacing = 1.2.sp,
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
                                fontSize = 11.sp, fontWeight = FontWeight.SemiBold, letterSpacing = 1.2.sp,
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

internal fun facilityIcon(icon: String?): ImageVector = when (icon?.trim()?.lowercase(Locale.ROOT)) {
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
