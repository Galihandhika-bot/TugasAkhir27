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

@Composable internal fun PaymentScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState, id: String) {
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
                Text(state.message, color = successTone(), fontSize = 12.sp, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
            } else {
                ErrorCard(state.message, onRetry = { vm.refreshServerData() })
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

@Composable internal fun TransactionsScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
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
            if (positive) Text(state.message, color = successTone(), fontSize = 12.sp, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
            else ErrorCard(state.message, onRetry = { vm.refreshServerData() })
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
@Composable internal fun BookingDetailDialog(booking: Booking, state: UiState, vm: BookPlayViewModel, onDismiss: () -> Unit) {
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

internal fun canRescheduleBooking(booking: Booking): Boolean {
    val startAt = runCatching {
        SimpleDateFormat("yyyy-MM-dd HH:mm", Locale("id", "ID")).parse("${booking.date} ${booking.time.take(5)}")?.time
    }.getOrNull() ?: return false
    return booking.bookingStatus in listOf("pending", "confirmed") &&
        booking.paymentStatus != "refunded" &&
        System.currentTimeMillis() <= startAt - 3 * 60 * 60 * 1000L
}

@Composable internal fun QrCodeImage(content: String, modifier: Modifier = Modifier) {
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

internal fun paymentMethodLabel(method: String): String = when (method.lowercase(Locale.ROOT)) {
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
