package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.clickable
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
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.RadioButton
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
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminClosure

/** `2026-12-24` → `24-12-2026` (gaya tanggal layar admin lain). */
private fun tanggalTutup(date: String?): String {
    val m = Regex("^(\\d{4})-(\\d{2})-(\\d{2})$").find(date ?: "") ?: return date ?: "-"

    val (tahun, bulan, hari) = m.destructured

    return "$hari-$bulan-$tahun"
}

/**
 * Tanggal tutup / hari libur (B4) — paritas halaman web `admin/closures`.
 *
 * Daftar menampilkan tanggal, cakupan (seluruh cabang atau satu room), dan alasan.
 * Form menambah satu tanggal; hapus memakai dialog konfirmasi.
 */
@Composable
fun AdminClosuresScreen(
    state: AdminClosuresUiState,
    onRefresh: () -> Unit,
    onOpenForm: () -> Unit,
    onCloseForm: () -> Unit,
    onDateChange: (String) -> Unit,
    onRoomChange: (Int?) -> Unit,
    onReasonChange: (String) -> Unit,
    onSave: () -> Unit,
    onDelete: (Int) -> Unit,
    onDismissMessages: () -> Unit
) {
    val form = state.form

    // Back sistem menutup form dulu, bukan keluar aplikasi.
    BackHandler(enabled = form != null) { onCloseForm() }

    if (form != null) {
        ClosureForm(
            state = state,
            form = form,
            onBack = onCloseForm,
            onDateChange = onDateChange,
            onRoomChange = onRoomChange,
            onReasonChange = onReasonChange,
            onSave = onSave
        )
        return
    }

    var hapus by remember { mutableStateOf<AdminClosure?>(null) }

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Hari tutup", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                "${state.closures.size} tanggal ditandai tutup",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        TextButton(onClick = onRefresh, enabled = !state.loading) {
            Text(if (state.loading) "Memuat…" else "Muat ulang", fontSize = 13.sp)
        }
    }

    Spacer(Modifier.height(6.dp))
    Text(
        "Pelanggan tidak bisa booking pada tanggal ini (seluruh cabang atau satu room saja).",
        fontSize = 11.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )
    Spacer(Modifier.height(10.dp))

    Button(onClick = onOpenForm, enabled = !state.busy, modifier = Modifier.fillMaxWidth()) {
        Text("+ Tambah tanggal tutup")
    }

    Spacer(Modifier.height(10.dp))

    if (state.notice != null) {
        Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(12.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text(state.notice ?: "", fontSize = 12.sp, color = MaterialTheme.colorScheme.primary, modifier = Modifier.weight(1f))
                TextButton(onClick = onDismissMessages) { Text("Tutup", fontSize = 11.sp) }
            }
        }
        Spacer(Modifier.height(8.dp))
    }

    if (state.error != null) {
        Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(12.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text(state.error ?: "", fontSize = 12.sp, color = MaterialTheme.colorScheme.error, modifier = Modifier.weight(1f))
                TextButton(onClick = onDismissMessages) { Text("Tutup", fontSize = 11.sp) }
            }
        }
        Spacer(Modifier.height(8.dp))
    }

    if (state.loading && state.closures.isEmpty()) {
        Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Memuat tanggal tutup…", fontSize = 13.sp)
            }
        }
        return
    }

    if (state.closures.isEmpty()) {
        Card(Modifier.fillMaxWidth()) {
            Column(Modifier.padding(16.dp)) {
                Text("Belum ada tanggal tutup", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                Text(
                    "Tambahkan tanggal libur atau perawatan supaya pelanggan tidak bisa booking.",
                    fontSize = 11.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
        return
    }

    state.sorted.forEach { closure ->
        Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(14.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column(Modifier.weight(1f)) {
                    Text(tanggalTutup(closure.date), fontSize = 14.sp, fontWeight = FontWeight.Medium)
                    Text(state.roomLabel(closure), fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    if (!closure.reason.isNullOrBlank()) {
                        Text(closure.reason ?: "", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
                TextButton(onClick = { hapus = closure }, enabled = !state.busy) {
                    Text("Hapus", fontSize = 12.sp, color = MaterialTheme.colorScheme.error)
                }
            }
        }
        Spacer(Modifier.height(8.dp))
    }

    val target = hapus
    if (target != null) {
        AlertDialog(
            onDismissRequest = { hapus = null },
            title = { Text("Hapus tanggal tutup?") },
            text = {
                Text("${tanggalTutup(target.date)} (${state.roomLabel(target)}) akan dihapus, booking kembali dibuka.")
            },
            confirmButton = {
                TextButton(onClick = {
                    hapus = null
                    onDelete(target.id)
                }) { Text("Hapus", color = MaterialTheme.colorScheme.error) }
            },
            dismissButton = {
                TextButton(onClick = { hapus = null }) { Text("Batal") }
            }
        )
    }
}

@Composable
private fun ClosureForm(
    state: AdminClosuresUiState,
    form: AdminClosureForm,
    onBack: () -> Unit,
    onDateChange: (String) -> Unit,
    onRoomChange: (Int?) -> Unit,
    onReasonChange: (String) -> Unit,
    onSave: () -> Unit
) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Text("Tanggal tutup baru", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
        TextButton(onClick = onBack) { Text("Kembali", fontSize = 13.sp) }
    }

    Spacer(Modifier.height(8.dp))

    Column(Modifier.fillMaxWidth()) {
        if (state.error != null) {
            Card(Modifier.fillMaxWidth()) {
                Text(state.error, fontSize = 12.sp, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(12.dp))
            }
            Spacer(Modifier.height(10.dp))
        }

        OutlinedTextField(
            value = form.date,
            onValueChange = onDateChange,
            label = { Text("Tanggal") },
            placeholder = { Text("YYYY-MM-DD") },
            singleLine = true,
            textStyle = MaterialTheme.typography.bodyLarge.copy(fontFamily = FontFamily.Monospace),
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(Modifier.height(6.dp))
        Text(
            "Contoh: 2026-12-24. Format lain seperti 24-12-2026 juga diterima.",
            fontSize = 11.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )

        Spacer(Modifier.height(10.dp))
        Text("Berlaku untuk", fontSize = 12.sp, fontWeight = FontWeight.Medium)
        Spacer(Modifier.height(4.dp))

        // Seluruh baris bisa diketuk, bukan hanya bulatan radio (ukuran sentuh lebih besar).
        Row(
            Modifier.fillMaxWidth().clickable { onRoomChange(null) },
            verticalAlignment = Alignment.CenterVertically
        ) {
            RadioButton(selected = form.roomId == null, onClick = { onRoomChange(null) })
            Text("Seluruh cabang", fontSize = 13.sp)
        }

        state.rooms.forEach { room ->
            Row(
                Modifier.fillMaxWidth().clickable { onRoomChange(room.id) },
                verticalAlignment = Alignment.CenterVertically
            ) {
                RadioButton(selected = form.roomId == room.id, onClick = { onRoomChange(room.id) })
                Text(room.name, fontSize = 13.sp)
            }
        }

        Spacer(Modifier.height(10.dp))

        OutlinedTextField(
            value = form.reason,
            onValueChange = onReasonChange,
            label = { Text("Alasan (opsional)") },
            placeholder = { Text("Libur Natal, servis AC, …") },
            singleLine = true,
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(Modifier.height(14.dp))

        Button(onClick = onSave, enabled = !state.busy, modifier = Modifier.fillMaxWidth()) {
            Text(if (state.busy) "Menyimpan…" else "Simpan tanggal tutup")
        }

        Spacer(Modifier.height(24.dp))
    }
}
