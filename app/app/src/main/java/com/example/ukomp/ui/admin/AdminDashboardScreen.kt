package com.example.ukomp.ui.admin

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminBranchStat
import com.example.ukomp.data.admin.AdminDashboardData

/**
 * Ringkasan hari ini untuk admin. Angka berasal dari `/admin/dashboard/summary`,
 * sumber yang sama dengan kartu KPI di web admin.
 */
@Composable
fun AdminDashboardScreen(
    state: AdminDashboardUiState,
    onRefresh: () -> Unit
) {
    val data = state.data

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Dashboard", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                data?.branch?.let { "${it.name} · ${it.code}" } ?: "Semua cabang",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        TextButton(onClick = onRefresh, enabled = !state.loading) {
            Text(if (state.loading) "Memuat…" else "Muat ulang", fontSize = 13.sp)
        }
    }

    Spacer(Modifier.height(12.dp))

    when {
        state.loading && data == null -> ProgressCard("Memuat ringkasan…")

        data == null -> ErrorCard(
            message = state.error ?: "Ringkasan tidak tersedia.",
            onRetry = onRefresh
        )

        else -> {
            if (state.error != null) {
                Spacer(Modifier.height(4.dp))
                ErrorCard(message = state.error, onRetry = onRefresh)
                Spacer(Modifier.height(12.dp))
            }

            SummaryGrid(data)

            if (data.branch_stats.isNotEmpty()) {
                Spacer(Modifier.height(18.dp))
                Text("Per cabang", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                Spacer(Modifier.height(8.dp))

                data.branch_stats.forEach { row ->
                    BranchStatCard(row)
                    Spacer(Modifier.height(8.dp))
                }
            }
        }
    }
}

@Composable
private fun SummaryGrid(data: AdminDashboardData) {
    val today = data.today

    MetricCard(
        label = "Booking hari ini",
        value = today.bookings.toString(),
        hint = deltaLabel(today.bookings_delta, "dari kemarin")
    )
    Spacer(Modifier.height(8.dp))
    MetricCard(
        label = "Pendapatan hari ini",
        value = rupiah(today.revenue),
        hint = deltaLabel(today.revenue_delta, "dari kemarin")
    )
    Spacer(Modifier.height(8.dp))

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        Box(Modifier.weight(1f)) {
            MetricCard(
                label = "Belum bayar",
                value = today.pending_bookings.toString(),
                hint = "booking menunggu"
            )
        }
        Box(Modifier.weight(1f)) {
            MetricCard(
                label = "Room terpakai",
                value = "${today.occupied_rooms}/${today.rooms_count}",
                hint = "${today.active_rooms} room aktif"
            )
        }
    }
}

@Composable
private fun MetricCard(label: String, value: String, hint: String) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Text(label, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Spacer(Modifier.height(4.dp))
            Text(value, fontSize = 20.sp, fontWeight = FontWeight.SemiBold)
            Spacer(Modifier.height(2.dp))
            Text(hint, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

@Composable
private fun BranchStatCard(row: AdminBranchStat) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(row.name.ifBlank { row.code }, fontSize = 13.sp, fontWeight = FontWeight.Medium)
                Text(rupiah(row.revenue), fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
            }
            Spacer(Modifier.height(4.dp))
            Text(
                "${row.rooms} room · ${row.bookings_today} booking hari ini · ${row.active_bookings} aktif",
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

@Composable
private fun ProgressCard(message: String) {
    Card(Modifier.fillMaxWidth()) {
        Row(
            Modifier.fillMaxWidth().padding(16.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
            Text(message, fontSize = 13.sp)
        }
    }
}

@Composable
private fun ErrorCard(message: String, onRetry: () -> Unit) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(16.dp)) {
            Text(message, fontSize = 13.sp, color = MaterialTheme.colorScheme.error)
            Spacer(Modifier.height(10.dp))
            OutlinedButton(onClick = onRetry) { Text("Coba lagi", fontSize = 13.sp) }
        }
    }
}

private fun deltaLabel(delta: Double?, suffix: String): String = when {
    delta == null -> "belum ada pembanding"
    delta > 0 -> "+${trimmed(delta)}% $suffix"
    delta < 0 -> "${trimmed(delta)}% $suffix"
    else -> "sama dengan kemarin"
}

private fun trimmed(value: Double): String =
    if (value % 1.0 == 0.0) value.toInt().toString() else value.toString()

private fun rupiah(value: Long): String = "Rp%,d".format(value).replace(',', '.')
