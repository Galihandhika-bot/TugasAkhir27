package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler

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
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Card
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
import androidx.compose.ui.text.input.KeyboardCapitalization
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminTransaction
import com.example.ukomp.rupiah
import com.example.ukomp.tanggalId

/**
 * Daftar transaksi cabang aktif + panel detail dengan ubah status pembayaran.
 *
 * Menandai `paid` juga mengonfirmasi booking dan mengaktifkan tiket — efek
 * samping dijalankan server, bukan di aplikasi.
 */
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun AdminTransactionsScreen(
    state: AdminTransactionsUiState,
    onRefresh: () -> Unit,
    onFilter: (String) -> Unit,
    onMethodChange: (String) -> Unit,
    onDateFromChange: (String) -> Unit,
    onDateToChange: (String) -> Unit,
    onQueryChange: (String) -> Unit,
    onLoadMore: () -> Unit,
    onOpen: (Int) -> Unit,
    onCloseDetail: () -> Unit,
    onUpdateStatus: (String, String) -> Unit,
    onDismissMessages: () -> Unit
) {
    // Back sistem menutup detail dulu, bukan keluar aplikasi.
    BackHandler(enabled = state.selected != null) { onCloseDetail() }

    if (state.selected != null) {
        TransactionDetailPanel(
            state = state,
            onBack = onCloseDetail,
            onUpdateStatus = onUpdateStatus,
            onDismissMessages = onDismissMessages
        )
        return
    }

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Transaksi", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                if (state.total > 0) "${state.total} transaksi" else "Belum ada transaksi",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        TextButton(onClick = onRefresh, enabled = !state.loading) {
            Text(if (state.loading) "Memuat…" else "Muat ulang", fontSize = 13.sp)
        }
    }

    Spacer(Modifier.height(8.dp))

    FlowRow(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(8.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp)
    ) {
        listOf(
            "" to "Semua",
            "paid" to "Lunas",
            "pending" to "Belum dibayar",
            "failed" to "Gagal",
            "expired" to "Kedaluwarsa",
            "refunded" to "Dikembalikan"
        ).forEach { (value, label) ->
            FilterChip(
                selected = state.statusFilter == value,
                onClick = { onFilter(value) },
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
            "" to "Semua metode",
            "cash_at_counter" to "Tunai di kasir",
            "gopay" to "GoPay",
            "midtrans" to "Midtrans"
        ).forEach { (value, label) ->
            FilterChip(
                selected = state.methodFilter == value,
                onClick = { onMethodChange(value) },
                label = { Text(label, fontSize = 12.sp) }
            )
        }
    }

    Spacer(Modifier.height(6.dp))

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        OutlinedTextField(
            value = state.dateFrom,
            onValueChange = onDateFromChange,
            label = { Text("Dari tgl bayar") },
            placeholder = { Text("YYYY-MM-DD") },
            singleLine = true,
            textStyle = MaterialTheme.typography.bodyMedium.copy(fontFamily = FontFamily.Monospace),
            modifier = Modifier.weight(1f)
        )
        OutlinedTextField(
            value = state.dateTo,
            onValueChange = onDateToChange,
            label = { Text("Sampai tgl bayar") },
            placeholder = { Text("YYYY-MM-DD") },
            singleLine = true,
            textStyle = MaterialTheme.typography.bodyMedium.copy(fontFamily = FontFamily.Monospace),
            modifier = Modifier.weight(1f)
        )
    }

    Text(
        "Filter tanggal memakai tanggal bayar; transaksi yang belum lunas tidak ikut.",
        fontSize = 11.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )

    Spacer(Modifier.height(6.dp))

    OutlinedTextField(
        value = state.query,
        onValueChange = onQueryChange,
        label = { Text("Cari kode booking, nama, atau email") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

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
        state.loading && state.transactions.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Memuat transaksi…", fontSize = 13.sp)
            }
        }

        state.transactions.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Column(Modifier.padding(16.dp)) {
                Text("Tidak ada transaksi", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                Spacer(Modifier.height(4.dp))
                Text(
                    if (state.statusFilter.isBlank()) "Belum ada transaksi di cabang ini." else "Tidak ada transaksi dengan status ini.",
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }

        else -> {
            state.transactions.forEach { transaction ->
                TransactionRow(transaction) { onOpen(transaction.id) }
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
private fun TransactionRow(transaction: AdminTransaction, onClick: () -> Unit) {
    Card(onClick = onClick, modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(
                    transaction.booking?.booking_code ?: "-",
                    fontFamily = FontFamily.Monospace,
                    fontSize = 13.sp,
                    fontWeight = FontWeight.SemiBold
                )
                Text(rupiah(transaction.amount), fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
            }

            Spacer(Modifier.height(4.dp))
            Text(
                "${transaction.booking?.customer ?: "-"} · ${transaction.booking?.room ?: "-"}",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
            Text(
                "${tanggalId(transaction.booking?.booking_date)} · ${transaction.booking?.start_time ?: "-"}–${transaction.booking?.end_time ?: "-"}",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            Spacer(Modifier.height(6.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                Text(
                    transactionPaymentLabel(transaction.payment_status),
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Medium,
                    color = if (transaction.payment_status == "paid") {
                        MaterialTheme.colorScheme.primary
                    } else {
                        MaterialTheme.colorScheme.error
                    }
                )
                Text(transaction.payment_method ?: "-", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                if (!transaction.amount_matches) {
                    Text("nominal tidak cocok", fontSize = 11.sp, color = MaterialTheme.colorScheme.error)
                }
            }
        }
    }
}

@Composable
private fun TransactionDetailPanel(
    state: AdminTransactionsUiState,
    onBack: () -> Unit,
    onUpdateStatus: (String, String) -> Unit,
    onDismissMessages: () -> Unit
) {
    val transaction = state.selected ?: return
    var editing by remember { mutableStateOf(false) }

    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        TextButton(onClick = onBack) { Text("← Kembali", fontSize = 13.sp) }
        Spacer(Modifier.weight(1f))
        Text(transactionPaymentLabel(transaction.payment_status), fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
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
                "Transaksi #${transaction.id}",
                fontSize = 13.sp,
                fontWeight = FontWeight.SemiBold
            )
            Spacer(Modifier.height(10.dp))

            TransactionDetailRow("Booking", transaction.booking?.booking_code ?: "-")
            TransactionDetailRow("Pelanggan", transaction.booking?.customer ?: "-")
            TransactionDetailRow("Email", transaction.booking?.customer_email ?: "-")
            TransactionDetailRow("Ruangan", transaction.booking?.room ?: "-")
            TransactionDetailRow("Cabang", transaction.booking?.branch?.name ?: "-")
            TransactionDetailRow("Tanggal", tanggalId(transaction.booking?.booking_date))
            TransactionDetailRow("Jam", "${transaction.booking?.start_time ?: "-"} – ${transaction.booking?.end_time ?: "-"}")
            TransactionDetailRow("Total booking", rupiah(transaction.booking?.total_amount ?: 0))
            TransactionDetailRow("Jumlah dibayar", rupiah(transaction.amount))
            TransactionDetailRow("Status pembayaran", transactionPaymentLabel(transaction.payment_status))
            TransactionDetailRow("Metode", transaction.payment_method ?: "-")
            TransactionDetailRow("Dibayar", transaction.paid_at ?: "-")
            TransactionDetailRow("Struk dikirim", transaction.receipt_sent_at ?: "-")

            if (!transaction.amount_matches) {
                Spacer(Modifier.height(8.dp))
                Text(
                    "Nominal transaksi berbeda dengan total booking. Periksa sebelum menandai lunas.",
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.error
                )
            }
        }
    }

    Spacer(Modifier.height(14.dp))

    OutlinedButton(
        onClick = { editing = true },
        enabled = !state.busy,
        modifier = Modifier.fillMaxWidth().height(46.dp)
    ) {
        Text("Ubah status pembayaran", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
    }

    if (editing) {
        PaymentStatusDialog(
            currentStatus = transaction.payment_status,
            currentMethod = transaction.payment_method ?: "cash",
            busy = state.busy,
            onDismiss = { editing = false },
            onConfirm = { status, method -> editing = false; onUpdateStatus(status, method) }
        )
    }
}

@Composable
private fun PaymentStatusDialog(
    currentStatus: String,
    currentMethod: String,
    busy: Boolean,
    onDismiss: () -> Unit,
    onConfirm: (String, String) -> Unit
) {
    var status by remember { mutableStateOf(currentStatus.ifBlank { "pending" }) }
    var method by remember { mutableStateOf(currentMethod) }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Ubah status pembayaran") },
        text = {
            Column {
                Text(
                    "Menandai lunas juga mengonfirmasi booking dan mengaktifkan tiket.",
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Spacer(Modifier.height(10.dp))

                Row(Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                    listOf("pending", "paid", "failed", "expired", "refunded").forEach { option ->
                        FilterChip(
                            selected = status == option,
                            onClick = { status = option },
                            label = { Text(transactionPaymentLabel(option), fontSize = 11.sp) }
                        )
                    }
                }

                Spacer(Modifier.height(10.dp))
                OutlinedTextField(
                    value = method,
                    onValueChange = { method = it.take(50) },
                    label = { Text("Metode pembayaran") },
                    singleLine = true,
                    keyboardOptions = KeyboardOptions(capitalization = KeyboardCapitalization.None),
                    modifier = Modifier.fillMaxWidth()
                )
            }
        },
        confirmButton = {
            TextButton(
                onClick = { onConfirm(status, method.trim().ifBlank { "cash" }) },
                enabled = !busy
            ) { Text("Simpan") }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Batal") }
        }
    )
}

@Composable
private fun TransactionDetailRow(label: String, value: String) {
    Row(Modifier.fillMaxWidth().padding(vertical = 2.dp), horizontalArrangement = Arrangement.SpaceBetween) {
        Text(label, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Text(value, fontSize = 12.sp)
    }
}


private fun transactionPaymentLabel(status: String?): String = when (status) {
    "paid" -> "Lunas"
    "pending" -> "Belum dibayar"
    "failed" -> "Gagal"
    "refunded" -> "Dikembalikan"
    "expired" -> "Kedaluwarsa"
    null, "" -> "-"
    else -> status
}
