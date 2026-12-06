package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.filled.Search
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Icon
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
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
import com.example.ukomp.data.admin.AdminTicket
import com.example.ukomp.formatWaktu
import com.example.ukomp.rupiah
import com.example.ukomp.tanggalId
import com.example.ukomp.ui.components.StatusPill
import com.example.ukomp.ui.theme.StatusTone

/**
 * Daftar tiket cabang aktif + panel detail dengan check-out.
 *
 * Check-out selalu lewat dialog konfirmasi karena menutup sesi pelanggan.
 */
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun AdminTicketsScreen(
    state: AdminTicketsUiState,
    onRefresh: () -> Unit,
    onStage: (String) -> Unit,
    onQueryChange: (String) -> Unit,
    onStatusChange: (String) -> Unit,
    onVisitDateChange: (String) -> Unit,
    onLoadMore: () -> Unit,
    onOpen: (Int) -> Unit,
    onCloseDetail: () -> Unit,
    onCheckOut: () -> Unit,
    onDismissMessages: () -> Unit
) {
    // Back sistem menutup detail dulu, bukan keluar aplikasi.
    BackHandler(enabled = state.selected != null) { onCloseDetail() }

    if (state.selected != null) {
        TicketDetailPanel(
            state = state,
            onBack = onCloseDetail,
            onCheckOut = onCheckOut,
            onDismissMessages = onDismissMessages
        )
        return
    }

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Tiket", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                if (state.total > 0) "${state.total} tiket" else "Belum ada tiket",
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

    Spacer(Modifier.height(8.dp))

    OutlinedTextField(
        value = state.query,
        onValueChange = onQueryChange,
        label = { Text("Cari kode tiket/booking atau nama") },
        leadingIcon = {
            Icon(Icons.Default.Search, contentDescription = null, modifier = Modifier.size(18.dp))
        },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(6.dp))

    OutlinedTextField(
        value = state.visitDate,
        onValueChange = onVisitDateChange,
        label = { Text("Tanggal kunjungan (YYYY-MM-DD)") },
        placeholder = { Text("kosongkan = semua tanggal") },
        leadingIcon = {
            Icon(Icons.Default.CalendarMonth, contentDescription = null, modifier = Modifier.size(18.dp))
        },
        singleLine = true,
        textStyle = MaterialTheme.typography.bodyMedium.copy(fontFamily = FontFamily.Monospace),
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))

    FlowRow(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(8.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp)
    ) {
        listOf(
            "all" to "Semua",
            "ready" to "Siap main",
            "playing" to "Sedang main",
            "done" to "Selesai"
        ).forEach { (value, label) ->
            FilterChip(
                selected = state.stage == value || (state.stage.isBlank() && value == "all"),
                onClick = { onStage(if (value == "all") "" else value) },
                label = { Text(label, fontSize = 12.sp) }
            )
        }
    }

    Spacer(Modifier.height(6.dp))

    FlowRow(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(8.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp)
    ) {
        listOf(
            "" to "Semua status",
            "unpaid" to "Belum bayar",
            "paid" to "Lunas",
            "used" to "Terpakai"
        ).forEach { (value, label) ->
            FilterChip(
                selected = state.statusFilter == value,
                onClick = { onStatusChange(value) },
                label = { Text(label, fontSize = 12.sp) }
            )
        }
    }

    Spacer(Modifier.height(10.dp))

    if (state.notice != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.notice, fontSize = 12.sp, color = MaterialTheme.colorScheme.primary, modifier = Modifier.padding(12.dp))
        }
        Spacer(Modifier.height(8.dp))
    }

    if (state.error != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.error, fontSize = 12.sp, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(12.dp))
        }
        Spacer(Modifier.height(8.dp))
    }

    when {
        state.loading && state.tickets.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Memuat tiket…", fontSize = 13.sp)
            }
        }

        state.tickets.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Column(Modifier.padding(16.dp)) {
                Text("Tidak ada tiket", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                Spacer(Modifier.height(4.dp))
                Text(
                    if (state.stage.isBlank() && state.statusFilter.isBlank() &&
                        state.query.isBlank() && state.visitDate.isBlank()
                    ) {
                        "Belum ada tiket di cabang ini."
                    } else {
                        "Tidak ada tiket yang cocok dengan pencarian/filter."
                    },
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }

        else -> {
            state.tickets.forEach { ticket ->
                TicketRow(ticket) { onOpen(ticket.id) }
                Spacer(Modifier.height(8.dp))
            }

            if (state.hasMore) {
                OutlinedButton(onClick = onLoadMore, enabled = !state.loadingMore, modifier = Modifier.fillMaxWidth()) {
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
private fun TicketRow(ticket: AdminTicket, onClick: () -> Unit) {
    Card(
        onClick = onClick,
        modifier = Modifier.fillMaxWidth(),
        // Sama seperti kartu di tab Booking: putih + border tipis, bukan tint biru-abu
        // di atas latar biru-abu muda.
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
    ) {
        Column(Modifier.padding(14.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(
                    // Jangan tampilkan prefix protokol "BOOKPLAY:" ke pengguna; kode booking
                    // sudah cukup dikenali dan lebih pendek.
                    ticket.booking?.booking_code ?: ticket.ticket_code.orEmpty().removePrefix("BOOKPLAY:"),
                    fontFamily = FontFamily.Monospace,
                    fontSize = 13.sp,
                    fontWeight = FontWeight.SemiBold
                )
                StatusPill(bookingTicketLabel(ticket.status), ticketTone(ticket.status))
            }

            Spacer(Modifier.height(4.dp))
            Text(
                "${ticket.booking?.customer ?: "-"} · ${ticket.booking?.room ?: "-"}",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
            Text(
                "${tanggalId(ticket.booking?.booking_date)} · ${ticket.booking?.start_time ?: "-"}–${ticket.booking?.end_time ?: "-"}",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            if (ticket.checked_out_at != null) {
                Spacer(Modifier.height(4.dp))
                Text("Check-out ${formatWaktu(ticket.checked_out_at)}", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            } else if (ticket.checked_in_at != null) {
                Spacer(Modifier.height(4.dp))
                Text("Sedang bermain sejak ${formatWaktu(ticket.checked_in_at)}", fontSize = 11.sp, color = MaterialTheme.colorScheme.primary)
            }
        }
    }
}

@Composable
private fun TicketDetailPanel(
    state: AdminTicketsUiState,
    onBack: () -> Unit,
    onCheckOut: () -> Unit,
    onDismissMessages: () -> Unit
) {
    val ticket = state.selected ?: return
    var confirmCheckOut by remember { mutableStateOf(false) }

    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        TextButton(onClick = onBack) { Text("← Kembali", fontSize = 13.sp) }
        Spacer(Modifier.weight(1f))
        Text(bookingTicketLabel(ticket.status), fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    }

    Spacer(Modifier.height(6.dp))

    if (state.notice != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.notice, fontSize = 12.sp, color = MaterialTheme.colorScheme.primary, modifier = Modifier.padding(12.dp))
        }
        Spacer(Modifier.height(8.dp))
    }

    if (state.error != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.error, fontSize = 12.sp, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(12.dp))
        }
        TextButton(onClick = onDismissMessages) { Text("Tutup pesan", fontSize = 12.sp) }
    }

    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(16.dp)) {
            Text(
                ticket.ticket_code ?: "BOOKPLAY:${ticket.booking?.booking_code ?: "-"}",
                fontFamily = FontFamily.Monospace,
                fontSize = 16.sp,
                fontWeight = FontWeight.SemiBold
            )

            Spacer(Modifier.height(10.dp))
            DetailRow("Booking", ticket.booking?.booking_code ?: "-")
            DetailRow("Pelanggan", ticket.booking?.customer ?: "-")
            DetailRow("Email", ticket.booking?.customer_email ?: "-")
            DetailRow("Ruangan", ticket.booking?.room ?: "-")
            DetailRow("Cabang", ticket.booking?.branch?.name ?: "-")
            DetailRow("Tanggal", tanggalId(ticket.booking?.booking_date))
            DetailRow("Jam", "${ticket.booking?.start_time ?: "-"} – ${ticket.booking?.end_time ?: "-"}")
            DetailRow("Durasi", "${ticket.booking?.duration_hours ?: 0} jam")
            DetailRow("Total", rupiah(ticket.booking?.total_amount ?: 0))
            DetailRow("Pembayaran", ticketPaymentLabel(ticket.booking?.payment_status))
            DetailRow("Check-in", formatWaktu(ticket.checked_in_at))
            DetailRow("Check-out", formatWaktu(ticket.checked_out_at))
        }
    }

    Spacer(Modifier.height(14.dp))

    if (ticket.can_check_out) {
        Button(
            onClick = { confirmCheckOut = true },
            enabled = !state.busy,
            modifier = Modifier.fillMaxWidth().height(46.dp)
        ) {
            if (state.busy) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
            } else {
                Text("Check-out sekarang", fontWeight = FontWeight.SemiBold)
            }
        }
    } else {
        Text(
            when {
                ticket.checked_out_at != null -> "Tiket sudah check-out."
                ticket.checked_in_at == null -> "Tiket belum check-in. Pindai dulu di tab Scan."
                else -> "Tidak ada aksi untuk tiket ini."
            },
            fontSize = 12.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
    }

    if (confirmCheckOut) {
        AlertDialog(
            onDismissRequest = { confirmCheckOut = false },
            title = { Text("Check-out tiket?") },
            text = {
                Text(
                    "Sesi ${ticket.booking?.room ?: "ruangan"} untuk ${ticket.booking?.customer ?: "pelanggan"} akan ditutup dan ruangan siap dipakai booking berikutnya.",
                    fontSize = 13.sp
                )
            },
            confirmButton = {
                TextButton(onClick = { confirmCheckOut = false; onCheckOut() }) { Text("Check-out") }
            },
            dismissButton = {
                TextButton(onClick = { confirmCheckOut = false }) { Text("Batal") }
            }
        )
    }
}

@Composable
private fun DetailRow(label: String, value: String) {
    Row(Modifier.fillMaxWidth().padding(vertical = 2.dp), horizontalArrangement = Arrangement.SpaceBetween) {
        Text(label, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Text(value, fontSize = 12.sp)
    }
}


private fun ticketPaymentLabel(status: String?): String = when (status) {
    "paid" -> "Lunas"
    "pending" -> "Belum dibayar"
    "failed" -> "Gagal"
    "refunded" -> "Dikembalikan"
    "expired" -> "Kedaluwarsa"
    null, "" -> "-"
    else -> status
}

/** Warna pil status tiket: aktif/sedang main hijau, belum lunas kuning, sisanya netral. */
private fun ticketTone(status: String?): StatusTone = when (status?.lowercase()) {
    "paid", "checked_in" -> StatusTone.Success
    "unpaid" -> StatusTone.Warning
    else -> StatusTone.Neutral
}

private fun bookingTicketLabel(status: String?): String = when (status) {
    "paid" -> "Tiket aktif"
    "unpaid" -> "Belum lunas"
    "used" -> "Terpakai"
    "checked_in" -> "Sedang main"
    "checked_out" -> "Selesai"
    null, "" -> "-"
    else -> status
}
