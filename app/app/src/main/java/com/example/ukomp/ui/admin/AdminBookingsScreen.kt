package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler

import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.FilterChip
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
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

/**
 * Daftar booking cabang aktif + panel detail dengan aksi admin.
 *
 * Aksi yang mengubah keadaan (batalkan) selalu lewat dialog konfirmasi.
 */
@Composable
fun AdminBookingsScreen(
    state: AdminBookingsUiState,
    onRefresh: () -> Unit,
    onFilter: (String) -> Unit,
    onLoadMore: () -> Unit,
    onOpen: (Int) -> Unit,
    onCloseDetail: () -> Unit,
    onUpdateStatus: (String) -> Unit,
    onMarkPaid: () -> Unit,
    onCancel: () -> Unit,
    onResendReceipt: () -> Unit,
    onDismissMessages: () -> Unit
) {
    // Back sistem menutup detail dulu, bukan keluar aplikasi.
    BackHandler(enabled = state.selected != null) { onCloseDetail() }

    if (state.selected != null) {
        BookingDetailPanel(
            state = state,
            onBack = onCloseDetail,
            onUpdateStatus = onUpdateStatus,
            onMarkPaid = onMarkPaid,
            onCancel = onCancel,
            onResendReceipt = onResendReceipt,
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
            Text(if (state.loading) "Memuat…" else "Muat ulang", fontSize = 13.sp)
        }
    }

    Spacer(Modifier.height(8.dp))

    Row(Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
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
            description = if (state.statusFilter.isBlank()) {
                "Belum ada booking di cabang ini."
            } else {
                "Tidak ada booking dengan status ini. Coba filter lain."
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
    Card(onClick = onClick, modifier = Modifier.fillMaxWidth()) {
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
                "${booking.booking_date ?: "-"} · ${booking.start_time ?: "-"}–${booking.end_time ?: "-"}",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            Spacer(Modifier.height(6.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                StatusPill(bookingStatusLabel(booking.status), accent = true)
                StatusPill(bookingPaymentLabel(booking.payment_status), accent = booking.payment_status == "paid")
                if (booking.ticket_status != null) {
                    StatusPill(bookingTicketLabel(booking.ticket_status), accent = booking.ticket_status == "paid")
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
            DetailLine("Tanggal", booking.booking_date ?: "-")
            DetailLine("Jam", "${booking.start_time ?: "-"} – ${booking.end_time ?: "-"}")
            DetailLine("Durasi", "${booking.duration_hours ?: 0} jam")
            DetailLine("Bundling", booking.bundle ?: "-")
            DetailLine("Total", rupiah(booking.total_amount))
            DetailLine("Pembayaran", bookingPaymentLabel(booking.payment_status))
            DetailLine("Metode", booking.payment_method ?: "-")
            DetailLine("Dibayar", booking.paid_at ?: "-")
            DetailLine("Tiket", bookingTicketLabel(booking.ticket_status))
            DetailLine("Check-in", booking.checked_in_at ?: "-")
            DetailLine("Check-out", booking.checked_out_at ?: "-")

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
private fun StatusPill(label: String, accent: Boolean) {
    Text(
        label,
        fontSize = 10.sp,
        fontWeight = FontWeight.Medium,
        color = if (accent) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurfaceVariant
    )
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

private fun rupiah(value: Long): String = "Rp%,d".format(value).replace(',', '.')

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
