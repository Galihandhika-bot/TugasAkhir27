package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler

import androidx.compose.foundation.clickable
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.Search
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Icon
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Checkbox
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.FilterChip
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminBooking
import com.example.ukomp.formatWaktu
import com.example.ukomp.rupiah
import com.example.ukomp.tanggalId
import com.example.ukomp.ui.components.StatusPill
import com.example.ukomp.ui.theme.StatusTone

/**
 * Daftar booking cabang aktif + panel detail dengan aksi admin.
 *
 * Aksi yang mengubah keadaan (batalkan) selalu lewat dialog konfirmasi.
 */
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun AdminBookingsScreen(
    state: AdminBookingsUiState,
    onRefresh: () -> Unit,
    onFilter: (String) -> Unit,
    onQueryChange: (String) -> Unit,
    onLoadMore: () -> Unit,
    onOpen: (Int) -> Unit,
    onCloseDetail: () -> Unit,
    onUpdateStatus: (String) -> Unit,
    onMarkPaid: () -> Unit,
    onCancel: () -> Unit,
    onResendReceipt: () -> Unit,
    onRescheduleOpen: () -> Unit,
    onRescheduleClose: () -> Unit,
    onReschedule: (String, String) -> Unit,
    onItemsOpen: () -> Unit,
    onItemsClose: () -> Unit,
    onItemQuantity: (Int, Int) -> Unit,
    onItemsSave: () -> Unit,
    onWalkInOpen: () -> Unit,
    onWalkInClose: () -> Unit,
    onWalkInQuantity: (Int, Int) -> Unit,
    onWalkInSubmit: (String, String, String, String, Int, Int, Boolean, Boolean) -> Unit,
    onDismissMessages: () -> Unit
) {
    // Back sistem menutup form/detail dulu, bukan keluar aplikasi.
    BackHandler(enabled = state.selected != null || state.walkInOpen) {
        if (state.walkInOpen) onWalkInClose() else onCloseDetail()
    }

    if (state.walkInOpen) {
        WalkInForm(
            state = state,
            onBack = onWalkInClose,
            onQuantity = onWalkInQuantity,
            onSubmit = onWalkInSubmit
        )
        return
    }

    if (state.selected != null) {
        BookingDetailPanel(
            state = state,
            onBack = onCloseDetail,
            onUpdateStatus = onUpdateStatus,
            onMarkPaid = onMarkPaid,
            onCancel = onCancel,
            onResendReceipt = onResendReceipt,
            onRescheduleOpen = onRescheduleOpen,
            onRescheduleClose = onRescheduleClose,
            onReschedule = onReschedule,
            onItemsOpen = onItemsOpen,
            onItemsClose = onItemsClose,
            onItemQuantity = onItemQuantity,
            onItemsSave = onItemsSave,
            onDismissMessages = onDismissMessages
        )
        return
    }

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Booking", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                if (state.total > 0) "${state.total} booking" else "Belum ada booking",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        TextButton(onClick = onRefresh, enabled = !state.loading) {
            Icon(
                Icons.Default.Refresh,
                contentDescription = null,
                modifier = Modifier.size(16.dp)
            )
            Spacer(Modifier.width(6.dp))
            Text(if (state.loading) "Memuat…" else "Muat ulang", fontSize = 13.sp)
        }
    }

    Spacer(Modifier.height(4.dp))
    Button(onClick = onWalkInOpen, enabled = !state.busy, modifier = Modifier.fillMaxWidth()) {
        Icon(
            Icons.Default.Add,
            contentDescription = null,
            modifier = Modifier.size(16.dp)
        )
        Spacer(Modifier.width(6.dp))
        Text("Booking baru (walk-in)", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
    }

    Spacer(Modifier.height(8.dp))

    OutlinedTextField(
        value = state.query,
        onValueChange = onQueryChange,
        label = { Text("Cari kode booking, nama, atau email") },
        leadingIcon = {
            Icon(Icons.Default.Search, contentDescription = null, modifier = Modifier.size(18.dp))
        },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))

    // Lima filter sekaligus tampil: di layar 360dp "Dibatalkan" dulu terpotong di
    // tepi kanan dan tidak terlihat sama sekali (hanya huruf "D" yang tampak).
    FlowRow(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(8.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp)
    ) {
        FilterChip(
            selected = state.statusFilter.isBlank(),
            onClick = { onFilter("") },
            label = { Text("Semua", fontSize = 12.sp) }
        )
        listOf("pending" to "Menunggu", "confirmed" to "Dikonfirmasi", "completed" to "Selesai", "cancelled" to "Dibatalkan")
            .forEach { (value, label) ->
                FilterChip(
                    selected = state.statusFilter == value,
                    onClick = { onFilter(value) },
                    label = { Text(label, fontSize = 12.sp) }
                )
            }
    }

    Spacer(Modifier.height(10.dp))

    if (state.notice != null) {
        NoticeLine(state.notice, success = true)
        Spacer(Modifier.height(8.dp))
    }

    if (state.error != null) {
        NoticeLine(state.error, success = false)
        Spacer(Modifier.height(8.dp))
    }

    when {
        state.loading && state.bookings.isEmpty() -> LoadingCard()

        state.bookings.isEmpty() -> EmptyCard(
            title = "Tidak ada booking",
            description = if (state.statusFilter.isBlank() && state.query.isBlank()) {
                "Belum ada booking di cabang ini."
            } else {
                "Tidak ada booking yang cocok dengan pencarian/filter. Coba kata kunci atau filter lain."
            }
        )

        else -> {
            state.bookings.forEach { booking ->
                BookingRow(booking) { onOpen(booking.id) }
                Spacer(Modifier.height(8.dp))
            }

            if (state.hasMore) {
                OutlinedButton(
                    onClick = onLoadMore,
                    enabled = !state.loadingMore,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    if (state.loadingMore) {
                        CircularProgressIndicator(Modifier.size(16.dp), strokeWidth = 2.dp)
                    } else {
                        Text("Muat lagi", fontSize = 13.sp)
                    }
                }
            }
        }
    }
}

@Composable
private fun BookingRow(booking: AdminBooking, onClick: () -> Unit) {
    Card(
        onClick = onClick,
        modifier = Modifier.fillMaxWidth(),
        // Permukaan kartu disamakan dengan putih `surface` + border tipis. Sebelumnya
        // kartu memakai tint biru-abu bawaan Material di atas latar yang juga biru-abu
        // muda, sehingga batas kartu samar dan warnanya terbaca "kotor".
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
    ) {
        Column(Modifier.padding(14.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(
                    booking.booking_code,
                    fontFamily = FontFamily.Monospace,
                    fontSize = 13.sp,
                    fontWeight = FontWeight.SemiBold
                )
                Text(rupiah(booking.total_amount), fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
            }

            Spacer(Modifier.height(4.dp))
            Text(
                "${booking.customer ?: "-"} · ${booking.room ?: "-"}",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
            Text(
                "${tanggalId(booking.booking_date)} · ${booking.start_time ?: "-"}–${booking.end_time ?: "-"} · ${bookingStatusLabel(booking.status)}",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            Spacer(Modifier.height(6.dp))
            // Satu pil saja per kartu (status pembayaran = yang paling perlu ditindak).
            // Status tiket dulu tampil sebagai pil kedua berwarna putih/abu sehingga
            // maknanya kabur; sekarang cukup teks redup di baris jadwal di atas.
            Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                if (!booking.payment_status.isNullOrBlank()) {
                    StatusPill(bookingPaymentLabel(booking.payment_status), paymentTone(booking.payment_status))
                }
            }
        }
    }
}

@Composable
private fun BookingDetailPanel(
    state: AdminBookingsUiState,
    onBack: () -> Unit,
    onUpdateStatus: (String) -> Unit,
    onMarkPaid: () -> Unit,
    onCancel: () -> Unit,
    onResendReceipt: () -> Unit,
    onRescheduleOpen: () -> Unit,
    onRescheduleClose: () -> Unit,
    onReschedule: (String, String) -> Unit,
    onItemsOpen: () -> Unit,
    onItemsClose: () -> Unit,
    onItemQuantity: (Int, Int) -> Unit,
    onItemsSave: () -> Unit,
    onDismissMessages: () -> Unit
) {
    val booking = state.selected ?: return
    var confirmCancel by remember { mutableStateOf(false) }

    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        TextButton(onClick = onBack) { Text("← Kembali", fontSize = 13.sp) }
        Spacer(Modifier.weight(1f))
        Text(booking.booking_code, fontFamily = FontFamily.Monospace, fontSize = 12.sp)
    }

    Spacer(Modifier.height(6.dp))

    if (state.notice != null) {
        NoticeLine(state.notice, success = true)
        Spacer(Modifier.height(8.dp))
    }

    if (state.error != null) {
        NoticeLine(state.error, success = false)
        TextButton(onClick = onDismissMessages) { Text("Tutup pesan", fontSize = 12.sp) }
    }

    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(16.dp)) {
            Text("Pelanggan", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Text(booking.customer ?: "-", fontSize = 14.sp, fontWeight = FontWeight.Medium)
            Text(booking.customer_email ?: "-", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            if (!booking.customer_phone.isNullOrBlank()) {
                Text(booking.customer_phone, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }

            Spacer(Modifier.height(10.dp))
            DetailLine("Ruangan", booking.room ?: "-")
            DetailLine("Cabang", booking.branch?.name ?: "-")
            DetailLine("Tanggal", tanggalId(booking.booking_date))
            DetailLine("Jam", "${booking.start_time ?: "-"} – ${booking.end_time ?: "-"}")
            DetailLine("Durasi", "${booking.duration_hours ?: 0} jam")
            DetailLine("Bundling", booking.bundle ?: "-")
            DetailLine("Total", rupiah(booking.total_amount))
            DetailLine("Pembayaran", bookingPaymentLabel(booking.payment_status))
            DetailLine("Metode", booking.payment_method ?: "-")
            DetailLine("Dibayar", formatWaktu(booking.paid_at))
            DetailLine("Tiket", bookingTicketLabel(booking.ticket_status))
            DetailLine("Check-in", formatWaktu(booking.checked_in_at))
            DetailLine("Check-out", formatWaktu(booking.checked_out_at))

            if (booking.items.isNotEmpty()) {
                Spacer(Modifier.height(10.dp))
                Text("Item F&B", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                booking.items.forEach { item ->
                    DetailLine("${item.quantity}× ${item.name ?: "-"}", rupiah(item.price))
                }
            }
        }
    }

    Spacer(Modifier.height(14.dp))

    when (booking.status) {
        "pending" -> ActionButton("Konfirmasi booking", state.busy) { onUpdateStatus("confirmed") }
        "confirmed" -> ActionButton("Selesaikan booking", state.busy) { onUpdateStatus("completed") }
        else -> Text(
            "Status ${bookingStatusLabel(booking.status)} tidak punya aksi lanjutan.",
            fontSize = 12.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
    }

    if (booking.payment_status != "paid" && booking.status != "cancelled") {
        Spacer(Modifier.height(8.dp))
        OutlinedButton(
            onClick = onMarkPaid,
            enabled = !state.busy,
            modifier = Modifier.fillMaxWidth()
        ) { Text("Tandai lunas (tunai)", fontSize = 13.sp) }
    }

    Spacer(Modifier.height(8.dp))
    OutlinedButton(
        onClick = onResendReceipt,
        enabled = !state.busy,
        modifier = Modifier.fillMaxWidth()
    ) { Text("Kirim ulang struk", fontSize = 13.sp) }

    // B1/B2: hanya selama tiket belum dipindai dan booking masih berjalan.
    val canEdit = booking.status != "cancelled" &&
        booking.status != "completed" &&
        booking.checked_in_at == null

    if (canEdit) {
        Spacer(Modifier.height(8.dp))
        OutlinedButton(
            onClick = onRescheduleOpen,
            enabled = !state.busy,
            modifier = Modifier.fillMaxWidth()
        ) { Text("Ubah jadwal", fontSize = 13.sp) }

        Spacer(Modifier.height(8.dp))
        OutlinedButton(
            onClick = onItemsOpen,
            enabled = !state.busy,
            modifier = Modifier.fillMaxWidth()
        ) { Text("Ubah F&B", fontSize = 13.sp) }
    }

    if (booking.can_cancel) {
        Spacer(Modifier.height(8.dp))
        OutlinedButton(
            onClick = { confirmCancel = true },
            enabled = !state.busy,
            modifier = Modifier.fillMaxWidth()
        ) {
            Text("Batalkan booking", fontSize = 13.sp, color = MaterialTheme.colorScheme.error)
        }
    }

    if (confirmCancel) {
        AlertDialog(
            onDismissRequest = { confirmCancel = false },
            title = { Text("Batalkan booking?") },
            text = {
                Text(
                    "Booking ${booking.booking_code} akan dibatalkan dan tidak bisa dikembalikan.",
                    fontSize = 13.sp
                )
            },
            confirmButton = {
                TextButton(onClick = { confirmCancel = false; onCancel() }) {
                    Text("Batalkan booking", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = { confirmCancel = false }) { Text("Tidak") }
            }
        )
    }

    // B1: pindahkan jadwal (durasi tetap).
    if (state.rescheduleOpen) {
        var date by remember(booking.id) { mutableStateOf(booking.booking_date.orEmpty()) }
        var time by remember(booking.id) { mutableStateOf(booking.start_time?.take(5).orEmpty()) }

        AlertDialog(
            onDismissRequest = onRescheduleClose,
            title = { Text("Ubah jadwal") },
            text = {
                Column {
                    Text(
                        "Durasi ${booking.duration_hours ?: 0} jam tetap. Jadwal harus di dalam jam operasional.",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                    Spacer(Modifier.height(8.dp))
                    OutlinedTextField(
                        value = date,
                        onValueChange = { date = it },
                        label = { Text("Tanggal (YYYY-MM-DD)") },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                    Spacer(Modifier.height(6.dp))
                    OutlinedTextField(
                        value = time,
                        onValueChange = { time = it },
                        label = { Text("Jam mulai (HH:MM)") },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            },
            confirmButton = {
                TextButton(onClick = { onReschedule(date, time) }) { Text("Pindahkan") }
            },
            dismissButton = {
                TextButton(onClick = onRescheduleClose) { Text("Batal") }
            }
        )
    }

    // B2: ubah F&B (0 = hapus item).
    if (state.itemsOpen) {
        AlertDialog(
            onDismissRequest = onItemsClose,
            title = { Text("Ubah F&B") },
            text = {
                when {
                    state.itemsLoading -> Text("Memuat item F&B…", fontSize = 12.sp)
                    state.fnbOptions.isEmpty() -> Text("Belum ada item F&B aktif di cabang ini.", fontSize = 12.sp)
                    else -> Column(Modifier.verticalScroll(rememberScrollState())) {
                        state.fnbOptions.forEach { item ->
                            val qty = state.itemQuantities[item.id] ?: 0

                            Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                                Column(Modifier.weight(1f)) {
                                    Text(item.name, fontSize = 12.sp)
                                    Text(
                                        "${rupiah(item.price)} · stok ${item.quantity ?: 0}" +
                                            if (item.is_available) "" else " · tidak tersedia",
                                        fontSize = 11.sp,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant
                                    )
                                }
                                TextButton(onClick = { onItemQuantity(item.id, qty - 1) }, enabled = qty > 0) {
                                    Text("−", fontSize = 16.sp)
                                }
                                Text("$qty", fontSize = 12.sp)
                                TextButton(
                                    onClick = { onItemQuantity(item.id, qty + 1) },
                                    enabled = qty < 100 && item.is_available
                                ) {
                                    Text("+", fontSize = 16.sp)
                                }
                            }
                        }
                    }
                }
            },
            confirmButton = {
                TextButton(onClick = onItemsSave, enabled = !state.itemsLoading) { Text("Simpan") }
            },
            dismissButton = {
                TextButton(onClick = onItemsClose) { Text("Batal") }
            }
        )
    }
}

@Composable
private fun ActionButton(label: String, busy: Boolean, onClick: () -> Unit) {
    Button(onClick = onClick, enabled = !busy, modifier = Modifier.fillMaxWidth().height(46.dp)) {
        if (busy) {
            CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
        } else {
            Text(label, fontWeight = FontWeight.SemiBold)
        }
    }
}

@Composable
private fun DetailLine(label: String, value: String) {
    Row(Modifier.fillMaxWidth().padding(vertical = 2.dp), horizontalArrangement = Arrangement.SpaceBetween) {
        Text(label, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Text(value, fontSize = 12.sp)
    }
}

@Composable
private fun NoticeLine(message: String, success: Boolean) {
    Card(Modifier.fillMaxWidth()) {
        Text(
            message,
            fontSize = 12.sp,
            color = if (success) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.error,
            modifier = Modifier.padding(12.dp)
        )
    }
}

@Composable
private fun LoadingCard() {
    Card(Modifier.fillMaxWidth()) {
        Row(Modifier.padding(16.dp), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
            Text("Memuat booking…", fontSize = 13.sp)
        }
    }
}

@Composable
private fun EmptyCard(title: String, description: String) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(16.dp)) {
            Text(title, fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
            Spacer(Modifier.height(4.dp))
            Text(description, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}


/** Warna pil pembayaran: lunas hijau, belum bayar kuning, gagal merah, sisanya netral. */
private fun paymentTone(status: String?): StatusTone = when (status?.lowercase()) {
    "paid" -> StatusTone.Success
    "pending", "unpaid" -> StatusTone.Warning
    "failed", "expired" -> StatusTone.Danger
    else -> StatusTone.Neutral
}

private fun bookingStatusLabel(status: String): String = when (status) {
    "pending" -> "Menunggu"
    "confirmed" -> "Dikonfirmasi"
    "completed" -> "Selesai"
    "cancelled" -> "Dibatalkan"
    else -> status
}

private fun bookingPaymentLabel(status: String?): String = when (status) {
    "paid" -> "Lunas"
    "pending" -> "Belum dibayar"
    "failed" -> "Gagal"
    "refunded" -> "Dikembalikan"
    "expired" -> "Kedaluwarsa"
    null, "" -> "-"
    else -> status
}

private fun bookingTicketLabel(status: String?): String = when (status) {
    "paid" -> "Tiket aktif"
    "unpaid" -> "Tiket belum aktif"
    "used" -> "Tiket terpakai"
    null, "" -> "-"
    else -> status
}

/**
 * B3: form booking walk-in untuk kasir.
 *
 * Tanggal/jam berupa teks (`YYYY-MM-DD`, `HH:MM`) supaya konsisten dengan dialog
 * "Ubah jadwal"; nilai awalnya hari ini dan jam sekarang.
 */
@Composable
private fun WalkInForm(
    state: AdminBookingsUiState,
    onBack: () -> Unit,
    onQuantity: (Int, Int) -> Unit,
    onSubmit: (String, String, String, String, Int, Int, Boolean, Boolean) -> Unit
) {
    val calendar = remember { java.util.Calendar.getInstance() }
    val today = remember {
        java.text.SimpleDateFormat("yyyy-MM-dd", java.util.Locale.US).format(calendar.time)
    }
    val nowTime = remember {
        java.text.SimpleDateFormat("HH:mm", java.util.Locale.US).format(calendar.time)
    }

    var name by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var date by remember { mutableStateOf(today) }
    var time by remember { mutableStateOf(nowTime) }
    var duration by remember { mutableStateOf("1") }
    var roomId by remember { mutableStateOf(0) }
    var paid by remember { mutableStateOf(true) }
    var checkIn by remember { mutableStateOf(false) }

    if (roomId == 0 && state.walkInRooms.isNotEmpty()) {
        roomId = state.walkInRooms.first().id
    }

    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        TextButton(onClick = onBack) { Text("← Kembali", fontSize = 13.sp) }
        Spacer(Modifier.weight(1f))
        Text("Booking walk-in", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    }

    if (state.walkInLoading) {
        Text("Memuat ruangan & F&B…", fontSize = 12.sp)
        return
    }

    OutlinedTextField(
        value = name,
        onValueChange = { name = it },
        label = { Text("Nama pelanggan") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )
    Spacer(Modifier.height(6.dp))
    OutlinedTextField(
        value = phone,
        onValueChange = { phone = it },
        label = { Text("Telepon / WA (opsional)") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )
    Spacer(Modifier.height(6.dp))

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        OutlinedTextField(
            value = date,
            onValueChange = { date = it },
            label = { Text("Tanggal") },
            singleLine = true,
            modifier = Modifier.weight(1.4f)
        )
        OutlinedTextField(
            value = time,
            onValueChange = { time = it },
            label = { Text("Jam") },
            singleLine = true,
            modifier = Modifier.weight(1f)
        )
        OutlinedTextField(
            value = duration,
            onValueChange = { input -> duration = input.filter { it.isDigit() }.take(2) },
            label = { Text("Durasi") },
            singleLine = true,
            modifier = Modifier.weight(1f)
        )
    }

    Spacer(Modifier.height(10.dp))
    Text("Ruangan", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    if (state.walkInRooms.isEmpty()) {
        Text("Belum ada ruangan di cabang ini.", fontSize = 12.sp)
    } else {
        Row(
            Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
            horizontalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            state.walkInRooms.forEach { room ->
                FilterChip(
                    selected = roomId == room.id,
                    onClick = { roomId = room.id },
                    label = { Text(room.name, fontSize = 11.sp) }
                )
            }
        }
    }

    Spacer(Modifier.height(10.dp))
    Text("Pembayaran", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        FilterChip(selected = paid, onClick = { paid = true }, label = { Text("Lunas di kasir", fontSize = 11.sp) })
        FilterChip(
            selected = !paid,
            onClick = { paid = false; checkIn = false },
            label = { Text("Belum dibayar", fontSize = 11.sp) }
        )
    }

    Row(
        Modifier.fillMaxWidth().clickable(enabled = paid) { checkIn = !checkIn },
        verticalAlignment = Alignment.CenterVertically
    ) {
        Checkbox(checked = paid && checkIn, onCheckedChange = { checkIn = it && paid }, enabled = paid)
        Text("Langsung check-in", fontSize = 12.sp)
    }

    if (state.walkInFnb.isNotEmpty()) {
        Spacer(Modifier.height(10.dp))
        Text("F&B (opsional)", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        state.walkInFnb.forEach { item ->
            val qty = state.walkInQuantities[item.id] ?: 0

            Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                Column(Modifier.weight(1f)) {
                    Text(item.name, fontSize = 12.sp)
                    Text(
                        "${rupiah(item.price)} · stok ${item.quantity ?: 0}",
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
                TextButton(onClick = { onQuantity(item.id, qty - 1) }, enabled = qty > 0) { Text("−", fontSize = 16.sp) }
                Text("$qty", fontSize = 12.sp)
                TextButton(
                    onClick = { onQuantity(item.id, qty + 1) },
                    enabled = qty < 100 && item.is_available
                ) {
                    Text("+", fontSize = 16.sp)
                }
            }
        }
    }

    if (state.error != null) {
        Spacer(Modifier.height(8.dp))
        NoticeLine(state.error, success = false)
    }

    Spacer(Modifier.height(12.dp))
    Button(
        onClick = { onSubmit(name, phone, date, time, duration.toIntOrNull() ?: 1, roomId, paid, checkIn) },
        enabled = !state.busy,
        modifier = Modifier.fillMaxWidth().height(46.dp)
    ) {
        Text(if (state.busy) "Menyimpan…" else "Simpan booking", fontWeight = FontWeight.SemiBold)
    }
    Spacer(Modifier.height(16.dp))
}
