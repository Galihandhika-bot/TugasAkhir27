package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminOperatingHour

/**
 * Jam operasional (G5): tujuh hari, tambah/ubah/hapus.
 *
 * Hari yang belum diatur ditampilkan "Belum diatur" dan menolak booking sampai
 * diisi. Hari tutup menyimpan jam kosong.
 */
@Composable
fun AdminOperatingHoursScreen(
    state: AdminOperatingHoursUiState,
    onRefresh: () -> Unit,
    onEdit: (Int) -> Unit,
    onCloseEditor: () -> Unit,
    onSave: (isOpen: Boolean, openTime: String, closeTime: String) -> Unit,
    onDelete: (Int) -> Unit,
    onDismissMessages: () -> Unit
) {
    val editing = state.editing

    // Back sistem menutup detail/editor dulu, bukan keluar aplikasi.
    BackHandler(enabled = editing != null) { onCloseEditor() }

    if (editing != null) {
        HourEditor(
            state = state,
            hour = editing,
            onSave = onSave,
            onDelete = onDelete,
            onDismissMessages = onDismissMessages
        )
        return
    }

    AdminScreenHeader(
        title = "Jam operasional",
        subtitle = "${state.configuredCount} / 7 hari diatur",
        loading = state.loading,
        onRefresh = onRefresh
    )

    Spacer(Modifier.height(8.dp))
    Text(
        "Jam inilah yang boleh dipesan pelanggan. Ketuk satu hari untuk mengubah jam buka/tutupnya.",
        fontSize = 11.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )
    Spacer(Modifier.height(10.dp))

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
        Spacer(Modifier.height(8.dp))
    }

    if (state.loading && state.hours.isEmpty()) {
        Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Memuat jam operasional…", fontSize = 13.sp)
            }
        }
    }

    (0..6).forEach { day ->
        DayRow(
            day = day,
            label = state.dayNames[day] ?: "Hari $day",
            hour = state.hourFor(day)
        ) { onEdit(day) }
        Spacer(Modifier.height(6.dp))
    }

    Spacer(Modifier.height(8.dp))

    // Legenda satu baris supaya arti "Tutup" dan "Belum diatur" tidak perlu ditebak.
    Text(
        "Tutup = hari itu sengaja libur. Belum diatur = pelanggan juga tidak bisa booking sampai jamnya diisi.",
        fontSize = 11.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )
}

@Composable
private fun DayRow(day: Int, label: String, hour: AdminOperatingHour?, onClick: () -> Unit) {
    // Status memakai satu label + satu keterangan saja. Sebelumnya "Tutup · booking
    // ditolak" di kiri berulang dengan tulisan "Tutup" di kanan, sehingga staf
    // mengira teks kanan adalah tombol.
    val opening = when {
        hour == null -> "Belum diatur"
        !hour.is_open -> "Tutup"
        else -> "${hour.open_time ?: "-"} – ${hour.close_time ?: "-"}"
    }

    val tone = when {
        hour == null -> MaterialTheme.colorScheme.onSurfaceVariant
        !hour.is_open -> MaterialTheme.colorScheme.error
        else -> MaterialTheme.colorScheme.primary
    }

    Card(onClick = onClick, modifier = Modifier.fillMaxWidth()) {
        Row(
            Modifier.padding(horizontal = 14.dp, vertical = 12.dp),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Column(Modifier.weight(1f)) {
                Text(label, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                Spacer(Modifier.height(2.dp))
                Text(
                    opening,
                    fontSize = 12.sp,
                    color = tone,
                    fontWeight = FontWeight.Medium
                )
                if (hour == null || !hour.is_open) {
                    Text("Booking tidak tersedia", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }

            Icon(
                Icons.AutoMirrored.Filled.KeyboardArrowRight,
                contentDescription = "Ubah jam $label",
                tint = MaterialTheme.colorScheme.outline,
                modifier = Modifier.size(20.dp)
            )
        }
    }
}

@Composable
private fun HourEditor(
    state: AdminOperatingHoursUiState,
    hour: AdminOperatingHour,
    onSave: (isOpen: Boolean, openTime: String, closeTime: String) -> Unit,
    onDelete: (Int) -> Unit,
    onDismissMessages: () -> Unit
) {
    var isOpen by remember(hour.id, hour.day_of_week) { mutableStateOf(hour.is_open) }
    var openTime by remember(hour.id, hour.day_of_week) { mutableStateOf(hour.open_time ?: "10:00") }
    var closeTime by remember(hour.id, hour.day_of_week) { mutableStateOf(hour.close_time ?: "22:00") }
    var confirmDelete by remember { mutableStateOf(false) }

    // Satu-satunya tombol kembali ada di baris SubScreen di atas layar.
    Text(
        hour.day_name.ifBlank { "Hari ${hour.day_of_week}" },
        fontSize = 15.sp,
        fontWeight = FontWeight.SemiBold
    )

    Spacer(Modifier.height(10.dp))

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

    // Pilihan dibuka/ditutup dibuat eksplisit (dua chip), bukan satu saklar berlabel
    // "Buka pada hari ini" yang mudah disalahartikan sebagai tombol jam buka.
    Text("Status hari ini", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    Spacer(Modifier.height(6.dp))

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        FilterChip(
            selected = isOpen,
            onClick = { isOpen = true },
            label = { Text("Buka", fontSize = 12.sp) }
        )
        FilterChip(
            selected = !isOpen,
            onClick = { isOpen = false },
            label = { Text("Tutup / libur", fontSize = 12.sp) }
        )
    }

    Spacer(Modifier.height(10.dp))

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        OutlinedTextField(
            value = openTime,
            onValueChange = { openTime = it.take(5) },
            label = { Text("Jam buka") },
            placeholder = { Text("10:00") },
            singleLine = true,
            enabled = isOpen,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.weight(1f)
        )
        OutlinedTextField(
            value = closeTime,
            onValueChange = { closeTime = it.take(5) },
            label = { Text("Jam tutup") },
            placeholder = { Text("22:00") },
            singleLine = true,
            enabled = isOpen,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.weight(1f)
        )
    }

    Spacer(Modifier.height(6.dp))
    Text(
        if (isOpen) {
            "Format 24 jam, mis. 10:00 dan 22:00. Booking di luar rentang ini ditolak."
        } else {
            "Hari ini dianggap libur: pelanggan tidak bisa booking, walau jam di atas terisi."
        },
        fontSize = 11.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )

    Spacer(Modifier.height(10.dp))

    Button(
        onClick = { onSave(isOpen, openTime, closeTime) },
        enabled = !state.busy,
        modifier = Modifier.fillMaxWidth().height(46.dp)
    ) {
        Text(
            if (state.busy) "Menyimpan…" else "Simpan jam ${hour.day_name.ifBlank { "" }}".trim(),
            fontWeight = FontWeight.SemiBold
        )
    }

    Spacer(Modifier.height(8.dp))

    OutlinedButton(
        onClick = { confirmDelete = true },
        enabled = !state.busy && hour.id != 0,
        modifier = Modifier.fillMaxWidth().height(46.dp)
    ) {
        Text("Hapus jam operasional", color = MaterialTheme.colorScheme.error)
    }

    if (confirmDelete) {
        AlertDialog(
            onDismissRequest = { confirmDelete = false },
            title = { Text("Hapus jam operasional?") },
            text = {
                Text(
                    "Jam untuk ${hour.day_name} dihapus. Booking pada hari itu akan ditolak sampai diatur lagi.",
                    fontSize = 13.sp
                )
            },
            confirmButton = {
                TextButton(onClick = { confirmDelete = false; onDelete(hour.id) }) {
                    Text("Hapus", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = { confirmDelete = false }) { Text("Batal") }
            }
        )
    }
}
