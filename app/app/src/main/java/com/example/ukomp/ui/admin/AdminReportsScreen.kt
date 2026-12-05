package com.example.ukomp.ui.admin

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.FilterChip
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminBranchReportRow
import com.example.ukomp.data.admin.AdminFnbTopRow
import com.example.ukomp.data.admin.AdminOccupancyRow
import com.example.ukomp.data.admin.AdminReportData
import com.example.ukomp.data.admin.AdminRevenueByDate

/**
 * Laporan (G5): ringkasan pendapatan/booking, okupansi, F&B terlaris, per cabang,
 * plus export CSV/PDF.
 *
 * Tombol export menaruh berkas di folder aplikasi (`filesDir/laporan`) dan
 * menampilkan path-nya.
 */
@Composable
fun AdminReportsScreen(
    state: AdminReportsUiState,
    onRefresh: () -> Unit,
    onStartDateChange: (String) -> Unit,
    onEndDateChange: (String) -> Unit,
    onStatusChange: (String?) -> Unit,
    onExportCsv: () -> Unit,
    onExportPdf: () -> Unit,
    onDismissMessages: () -> Unit
) {
    val data = state.data

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Laporan", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                "${state.startDate} → ${state.endDate}",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        TextButton(onClick = onRefresh, enabled = !state.loading) {
            Text(if (state.loading) "Memuat…" else "Muat ulang", fontSize = 13.sp)
        }
    }

    Spacer(Modifier.height(8.dp))

    if (state.notice != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.notice ?: "", fontSize = 12.sp, color = MaterialTheme.colorScheme.primary, modifier = Modifier.padding(12.dp))
        }
        Spacer(Modifier.height(8.dp))
    }

    if (state.error != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.error ?: "", fontSize = 12.sp, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(12.dp))
        }
        TextButton(onClick = onDismissMessages) { Text("Tutup pesan", fontSize = 12.sp) }
    }

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        OutlinedTextField(
            value = state.startDate,
            onValueChange = onStartDateChange,
            label = { Text("Dari (YYYY-MM-DD)") },
            singleLine = true,
            modifier = Modifier.weight(1f)
        )
        OutlinedTextField(
            value = state.endDate,
            onValueChange = onEndDateChange,
            label = { Text("Sampai") },
            singleLine = true,
            modifier = Modifier.weight(1f)
        )
    }

    Spacer(Modifier.height(8.dp))
    Text("Status booking", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    // FlowRow: kelima chip muat dalam dua baris, sehingga "Dibatalkan" tidak
    // terpotong di tepi kanan seperti pada Row yang hanya bisa digeser.
    FlowRow(
        horizontalArrangement = Arrangement.spacedBy(6.dp),
        verticalArrangement = Arrangement.spacedBy(2.dp)
    ) {
        FilterChip(selected = state.status == null, onClick = { onStatusChange(null) }, label = { Text("Semua", fontSize = 11.sp) })
        listOf("pending", "confirmed", "completed", "cancelled").forEach { status ->
            FilterChip(
                selected = state.status == status,
                onClick = { onStatusChange(status) },
                label = { Text(reportStatusLabel(status), fontSize = 11.sp) }
            )
        }
    }

    Spacer(Modifier.height(10.dp))

    if (state.loading && data == null) {
        Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Menghitung laporan…", fontSize = 13.sp)
            }
        }
        return
    }

    if (data == null) {
        Card(Modifier.fillMaxWidth()) {
            Text(
                "Belum ada data laporan untuk filter ini.",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(16.dp)
            )
        }
        return
    }

    SummaryCards(data)

    Spacer(Modifier.height(10.dp))
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        Button(
            onClick = onExportCsv,
            enabled = !state.exporting,
            modifier = Modifier.weight(1f).height(46.dp)
        ) {
            Text(if (state.exporting) "Menyiapkan…" else "Export CSV", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
        }
        OutlinedButton(
            onClick = onExportPdf,
            enabled = !state.exporting,
            modifier = Modifier.weight(1f).height(46.dp)
        ) {
            Text("Export PDF", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
        }
    }

    Spacer(Modifier.height(12.dp))
    SectionTitle("Pendapatan per hari")
    data.revenue_by_date.orEmpty().forEach { row ->
        RevenueRow(row)
        Spacer(Modifier.height(4.dp))
    }

    Spacer(Modifier.height(10.dp))
    SectionTitle("Okupansi room")
    if (data.occupancy.isNullOrEmpty()) {
        EmptyCard("Belum ada room.")
    } else {
        data.occupancy.forEach { row ->
            OccupancyRow(row)
            Spacer(Modifier.height(4.dp))
        }
    }

    Spacer(Modifier.height(10.dp))
    SectionTitle("F&B terlaris")
    if (data.fnb_top.isNullOrEmpty()) {
        EmptyCard("Belum ada penjualan F&B.")
    } else {
        data.fnb_top.forEach { row ->
            FnbTopRowView(row)
            Spacer(Modifier.height(4.dp))
        }
    }

    Spacer(Modifier.height(10.dp))
    SectionTitle("Ringkasan per cabang")
    data.branch_summary.orEmpty().forEach { row ->
        BranchRow(row)
        Spacer(Modifier.height(4.dp))
    }
}

@Composable
private fun SummaryCards(data: AdminReportData) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        StatCard("Pendapatan", rupiahReport(data.revenue_total), Modifier.weight(1f))
        StatCard("Booking", "${data.bookings_count}", Modifier.weight(1f))
    }
    Spacer(Modifier.height(6.dp))
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        StatCard("Lunas", "${data.paid_count}", Modifier.weight(1f))
        StatCard("Belum bayar", "${data.pending_count}", Modifier.weight(1f))
    }
    Spacer(Modifier.height(6.dp))
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        StatCard("Penjualan F&B", rupiahReport(data.fnb_total), Modifier.weight(1f))
        StatCard("Hari", "${data.revenue_by_date?.size ?: 0}", Modifier.weight(1f))
    }
}

@Composable
private fun StatCard(label: String, value: String, modifier: Modifier = Modifier) {
    Card(modifier) {
        Column(Modifier.padding(12.dp)) {
            Text(label, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Text(value, fontSize = 14.sp, fontWeight = FontWeight.SemiBold)
        }
    }
}

@Composable
private fun SectionTitle(title: String) {
    Text(title, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
    Spacer(Modifier.height(6.dp))
}

@Composable
private fun EmptyCard(message: String) {
    Card(Modifier.fillMaxWidth()) {
        Text(message, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(14.dp))
    }
}

@Composable
private fun RevenueRow(row: AdminRevenueByDate) {
    Card(Modifier.fillMaxWidth()) {
        Row(Modifier.fillMaxWidth().padding(12.dp), horizontalArrangement = Arrangement.SpaceBetween) {
            Text(row.date, fontSize = 12.sp)
            Text(rupiahReport(row.amount), fontSize = 12.sp, fontWeight = FontWeight.Medium)
        }
    }
}

@Composable
private fun OccupancyRow(row: AdminOccupancyRow) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(12.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(row.room_name, fontSize = 12.sp, fontWeight = FontWeight.SemiBold)
                Text("${row.occupancy_rate}%", fontSize = 12.sp, fontWeight = FontWeight.SemiBold)
            }
            Text(
                "${row.bookings} booking · ${row.booked_hours}/${row.capacity_hours} jam",
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

@Composable
private fun FnbTopRowView(row: AdminFnbTopRow) {
    Card(Modifier.fillMaxWidth()) {
        Row(Modifier.padding(12.dp), horizontalArrangement = Arrangement.SpaceBetween) {
            Text(row.item_name, fontSize = 12.sp)
            Text("${row.total_qty}× · ${rupiahReport(row.total_subtotal)}", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

@Composable
private fun BranchRow(row: AdminBranchReportRow) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(12.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(row.branch_name, fontSize = 12.sp, fontWeight = FontWeight.SemiBold)
                Text(rupiahReport(row.revenue), fontSize = 12.sp, fontWeight = FontWeight.SemiBold)
            }
            Text(
                "${row.bookings} booking · ${row.paid} lunas · F&B ${rupiahReport(row.fnb)}",
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

private fun reportStatusLabel(status: String): String = when (status) {
    "pending" -> "Menunggu"
    "confirmed" -> "Dikonfirmasi"
    "completed" -> "Selesai"
    "cancelled" -> "Dibatalkan"
    else -> status
}

private fun rupiahReport(value: Long): String = "Rp%,d".format(value).replace(',', '.')
