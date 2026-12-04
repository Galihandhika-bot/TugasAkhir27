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
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Switch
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
            onBack = onCloseEditor,
            onSave = onSave,
            onDelete = onDelete,
            onDismissMessages = onDismissMessages
        )
        return
    }

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Jam operasional", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                "${state.configuredCount} / 7 hari diatur",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        TextButton(onClick = onRefresh, enabled = !state.loading) {
            Text(if (state.loading) "Memuat…" else "Muat ulang", fontSize = 13.sp)
        }
    }

    Spacer(Modifier.height(8.dp))
    Text(
        "Booking hanya bisa dibuat di dalam jam ini. Hari yang belum diatur menolak booking.",
        fontSize = 11.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )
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
}

@Composable
private fun DayRow(day: Int, label: String, hour: AdminOperatingHour?, onClick: () -> Unit) {
    Card(onClick = onClick, modifier = Modifier.fillMaxWidth()) {
        Row(Modifier.padding(14.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
            Column {
                Text(label, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                Text(
                    when {
                        hour == null -> "Belum diatur · booking ditolak"
                        !hour.is_open -> "Tutup · booking ditolak"
                        else -> "${hour.open_time ?: "-"} – ${hour.close_time ?: "-"}"
                    },
                    fontSize = 11.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }

            Text(
                when {
                    hour == null -> "Atur"
                    hour.is_open -> "Buka"
                    else -> "Tutup"
                },
                fontSize = 12.sp,
                fontWeight = FontWeight.Medium,
                color = when {
                    hour == null -> MaterialTheme.colorScheme.primary
                    hour.is_open -> MaterialTheme.colorScheme.primary
                    else -> MaterialTheme.colorScheme.error
                }
            )
        }
    }
}

@Composable
private fun HourEditor(
    state: AdminOperatingHoursUiState,
    hour: AdminOperatingHour,
    onBack: () -> Unit,
    onSave: (isOpen: Boolean, openTime: String, closeTime: String) -> Unit,
    onDelete: (Int) -> Unit,
    onDismissMessages: () -> Unit
) {
    var isOpen by remember(hour.id, hour.day_of_week) { mutableStateOf(hour.is_open) }
    var openTime by remember(hour.id, hour.day_of_week) { mutableStateOf(hour.open_time ?: "10:00") }
    var closeTime by remember(hour.id, hour.day_of_week) { mutableStateOf(hour.close_time ?: "22:00") }
    var confirmDelete by remember { mutableStateOf(false) }

    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        TextButton(onClick = onBack) { Text("← Kembali", fontSize = 13.sp) }
        Spacer(Modifier.weight(1f))
        Text(
            hour.day_name.ifBlank { "Hari ${hour.day_of_week}" },
            fontSize = 12.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
    }

    Spacer(Modifier.height(6.dp))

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

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Text("Buka pada hari ini", fontSize = 12.sp)
        Switch(checked = isOpen, onCheckedChange = { isOpen = it })
    }

    Spacer(Modifier.height(8.dp))

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        OutlinedTextField(
            value = openTime,
            onValueChange = { openTime = it.take(5) },
            label = { Text("Buka (HH:mm)") },
            singleLine = true,
            enabled = isOpen,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.weight(1f)
        )
        OutlinedTextField(
            value = closeTime,
            onValueChange = { closeTime = it.take(5) },
            label = { Text("Tutup (HH:mm)") },
            singleLine = true,
            enabled = isOpen,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.weight(1f)
        )
    }

    Spacer(Modifier.height(8.dp))

    Button(
        onClick = { onSave(isOpen, openTime, closeTime) },
        enabled = !state.busy,
        modifier = Modifier.fillMaxWidth().height(46.dp)
    ) {
        Text("Simpan perubahan", fontWeight = FontWeight.SemiBold)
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
