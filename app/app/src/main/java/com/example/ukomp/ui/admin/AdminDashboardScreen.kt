package com.example.ukomp.ui.admin

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material.icons.filled.EventAvailable
import androidx.compose.material.icons.filled.MeetingRoom
import androidx.compose.material.icons.filled.Payments
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.Schedule
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminBranchStat
import com.example.ukomp.data.admin.AdminBooking
import com.example.ukomp.data.admin.AdminDashboardData
import com.example.ukomp.ui.components.ErrorNotice
import com.example.ukomp.ui.components.SectionCard
import com.example.ukomp.ui.components.SectionHeader
import com.example.ukomp.ui.components.StatTile
import com.example.ukomp.ui.components.StatusPill
import com.example.ukomp.ui.theme.AppText
import com.example.ukomp.ui.theme.StatusTone
import com.example.ukomp.rupiah

/**
 * Ringkasan hari ini untuk admin.
 *
 * Susunannya: satu kartu utama berisi dua angka yang paling dipakai
 * (pendapatan & booking hari ini), lalu dua angka operasional kecil
 * (belum bayar, room terpakai), lalu rincian per cabang dalam satu kartu.
 * Angka besar untuk yang dipantau tiap hari; sisanya dibuat ringkas supaya
 * layar tidak menjadi tumpukan kartu identik.
 */
@Composable
fun AdminDashboardScreen(
    state: AdminDashboardUiState,
    onRefresh: () -> Unit,
    /** Tiga booking terakhir, dipakai supaya layar tidak berhenti di angka saja. */
    recentBookings: List<AdminBooking> = emptyList(),
    onOpenBooking: (AdminBooking) -> Unit = {},
    onSeeAllBookings: () -> Unit = {}
) {
    val data = state.data

    SectionHeader(
        title = "Ringkasan hari ini",
        subtitle = data?.branch?.let { "${it.name} · ${it.code}" } ?: "Semua cabang"
    ) {
        IconButton(onClick = onRefresh, enabled = !state.loading) {
            if (state.loading) {
                CircularProgressIndicator(Modifier.size(16.dp), strokeWidth = 2.dp)
            } else {
                Icon(
                    Icons.Default.Refresh,
                    contentDescription = "Muat ulang ringkasan",
                    tint = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.size(20.dp)
                )
            }
        }
    }

    Spacer(Modifier.height(10.dp))

    when {
        state.loading && data == null -> ProgressCard("Memuat ringkasan…")

        data == null -> ErrorCard(
            message = state.error ?: "Ringkasan belum bisa dimuat.",
            onRetry = onRefresh
        )

        else -> {
            if (state.error != null) {
                ErrorCard(message = state.error, onRetry = onRefresh)
                Spacer(Modifier.height(10.dp))
            }

            TodayCard(data)
            Spacer(Modifier.height(10.dp))

            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                StatTile(
                    label = "Belum bayar",
                    value = data.today.pending_bookings.toString(),
                    icon = Icons.Default.Schedule,
                    caption = if (data.today.pending_bookings > 0) "perlu ditindaklanjuti" else "tidak ada tunggakan",
                    modifier = Modifier.weight(1f)
                )
                StatTile(
                    label = "Room terpakai",
                    value = "${data.today.occupied_rooms}/${data.today.rooms_count}",
                    icon = Icons.Default.MeetingRoom,
                    caption = "${data.today.active_rooms} room aktif",
                    modifier = Modifier.weight(1f)
                )
            }

            if (data.branch_stats.isNotEmpty()) {
                Spacer(Modifier.height(18.dp))
                SectionHeader("Per cabang")
                Spacer(Modifier.height(8.dp))

                SectionCard {
                    data.branch_stats.forEachIndexed { index, row ->
                        if (index > 0) {
                            HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant)
                        }
                        BranchStatRow(row)
                    }
                }
            }

            // Angka saja tidak cukup: admin perlu tahu booking mana yang baru masuk
            // tanpa berpindah tab. Baris ini membuka detail di tab Booking.
            if (recentBookings.isNotEmpty()) {
                Spacer(Modifier.height(18.dp))
                SectionHeader("Booking terbaru", subtitle = "Ketuk untuk membuka detail") {
                    TextButton(onClick = onSeeAllBookings) {
                        Text(
                            "Lihat semua",
                            style = AppText.link,
                            // secondary: coral gelap di tema terang, coral terang di tema gelap.
                            color = MaterialTheme.colorScheme.secondary
                        )
                    }
                }
                Spacer(Modifier.height(8.dp))

                SectionCard {
                    recentBookings.forEachIndexed { index, booking ->
                        if (index > 0) {
                            HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant)
                        }
                        RecentBookingRow(booking, onClick = { onOpenBooking(booking) })
                    }
                }
            }
        }
    }
}

@Composable
private fun TodayCard(data: AdminDashboardData) {
    val today = data.today

    SectionCard {
        Row(Modifier.fillMaxWidth()) {
            PrimaryMetric(
                label = "Pendapatan",
                value = rupiah(today.revenue),
                caption = deltaLabel(today.revenue_delta),
                icon = Icons.Default.Payments,
                modifier = Modifier.weight(1f)
            )

            Surface(
                color = MaterialTheme.colorScheme.outlineVariant,
                modifier = Modifier
                    .align(Alignment.CenterVertically)
                    .size(width = 1.dp, height = 56.dp)
            ) {}

            PrimaryMetric(
                label = "Booking",
                value = today.bookings.toString(),
                caption = deltaLabel(today.bookings_delta),
                icon = Icons.Default.EventAvailable,
                modifier = Modifier.weight(1f)
            )
        }
    }
}

@Composable
private fun PrimaryMetric(
    label: String,
    value: String,
    caption: String?,
    icon: androidx.compose.ui.graphics.vector.ImageVector,
    modifier: Modifier = Modifier
) {
    Column(modifier.padding(horizontal = 16.dp, vertical = 14.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Icon(
                icon,
                contentDescription = null,
                tint = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.size(16.dp)
            )
            Text(
                label,
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(start = 6.dp)
            )
        }
        Spacer(Modifier.height(6.dp))
        Text(value, fontSize = 22.sp, fontWeight = FontWeight.SemiBold, maxLines = 1)
        if (caption != null) {
            Spacer(Modifier.height(2.dp))
            Text(caption, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

@Composable
private fun BranchStatRow(row: AdminBranchStat) {
    Row(
        Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 12.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Column(Modifier.weight(1f)) {
            Text(
                row.name.ifBlank { row.code },
                fontSize = 13.sp,
                fontWeight = FontWeight.Medium
            )
            Text(
                "${row.rooms} room · ${row.bookings_today} booking hari ini · ${row.active_bookings} aktif",
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
        Text(
            rupiah(row.revenue),
            fontSize = 13.sp,
            fontWeight = FontWeight.SemiBold
        )
    }
}

@Composable
private fun ProgressCard(message: String) {
    SectionCard {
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
    // Satu bentuk galat untuk seluruh app: ikon peringatan + "Coba lagi".
    ErrorNotice(message = message, onRetry = onRetry)
}

/**
 * Angka pembanding hanya ditampilkan bila memang ada datanya. Dulu teks
 * "belum ada pembanding" muncul di dua kartu sekaligus dan terbaca seperti
 * data, padahal itu placeholder.
 */
private fun deltaLabel(delta: Double?): String? = when {
    delta == null -> null
    delta > 0 -> "+${trimmed(delta)}% dari kemarin"
    delta < 0 -> "${trimmed(delta)}% dari kemarin"
    else -> "sama dengan kemarin"
}

private fun trimmed(value: Double): String =
    if (value % 1.0 == 0.0) value.toInt().toString() else value.toString()


/**
 * Status yang paling berguna bagi admin: "Lunas" lebih penting daripada status
 * booking, karena itu yang menentukan boleh check-in atau belum.
 */
private fun bookingTone(booking: AdminBooking): Pair<String, StatusTone> = when {
    booking.payment_status.equals("paid", true) -> "Lunas" to StatusTone.Success
    booking.status.equals("cancelled", true) -> "Batal" to StatusTone.Danger
    booking.status.equals("expired", true) || booking.status.equals("failed", true) ->
        "Kedaluwarsa" to StatusTone.Neutral
    booking.status.equals("completed", true) -> "Selesai" to StatusTone.Success
    booking.status.equals("pending", true) -> "Menunggu" to StatusTone.Warning
    else -> "Belum lunas" to StatusTone.Warning
}

@Composable
private fun RecentBookingRow(booking: AdminBooking, onClick: () -> Unit) {
    val (label, tone) = bookingTone(booking)
    val time = listOfNotNull(
        booking.start_time?.take(5),
        booking.end_time?.take(5)
    ).joinToString("–")
    val detail = listOfNotNull(
        booking.room?.takeIf { it.isNotBlank() },
        booking.customer?.takeIf { it.isNotBlank() } ?: booking.customer_email,
        time.takeIf { it.isNotBlank() }
    ).joinToString(" · ")

    Surface(
        color = MaterialTheme.colorScheme.surface,
        onClick = onClick
    ) {
        Row(
            Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 12.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Column(Modifier.weight(1f)) {
                Text(
                    booking.booking_code,
                    fontSize = 13.sp,
                    fontWeight = FontWeight.Medium,
                    color = MaterialTheme.colorScheme.onSurface
                )
                if (detail.isNotBlank()) {
                    Text(
                        detail,
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        maxLines = 1
                    )
                }
            }
            StatusPill(label, tone)
            Spacer(Modifier.size(6.dp))
            Icon(
                Icons.AutoMirrored.Filled.KeyboardArrowRight,
                contentDescription = null,
                tint = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.size(16.dp)
            )
        }
    }
}
