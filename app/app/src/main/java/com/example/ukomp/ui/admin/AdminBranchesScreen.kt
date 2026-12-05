package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.material3.AssistChip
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
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminBranchSummary

/**
 * Cabang (G5, super admin): daftar, tambah/ubah, nonaktifkan/hapus, email tes,
 * dan jadikan cabang aktif.
 */
@Composable
fun AdminBranchesScreen(
    state: AdminBranchesUiState,
    onRefresh: () -> Unit,
    onNew: () -> Unit,
    onEdit: (AdminBranchSummary) -> Unit,
    onCloseEditor: () -> Unit,
    onCodeChange: (String) -> Unit,
    onNameChange: (String) -> Unit,
    onCityChange: (String) -> Unit,
    onAddressChange: (String) -> Unit,
    onPhoneChange: (String) -> Unit,
    onEmailChange: (String) -> Unit,
    onActiveChange: (Boolean) -> Unit,
    onSave: () -> Unit,
    onDelete: (AdminBranchSummary) -> Unit,
    onTestEmail: (AdminBranchSummary) -> Unit,
    onActivate: (AdminBranchSummary) -> Unit,
    onDismissMessages: () -> Unit
) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Cabang", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                "${state.branches.size} cabang · aktif: ${state.branches.firstOrNull { it.id == state.activeBranchId }?.code ?: "semua"}",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
            TextButton(onClick = onRefresh, enabled = !state.loading) {
                Text(if (state.loading) "Memuat…" else "Muat ulang", fontSize = 12.sp)
            }
            TextButton(onClick = onNew, enabled = !state.busy) { Text("+ Baru", fontSize = 12.sp) }
        }
    }

    Spacer(Modifier.height(8.dp))

    if (state.notice != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.notice ?: "", fontSize = 12.sp, color = MaterialTheme.colorScheme.primary, modifier = Modifier.padding(12.dp))
        }
        Spacer(Modifier.height(6.dp))
    }

    if (state.error != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.error ?: "", fontSize = 12.sp, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(12.dp))
        }
        Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
            TextButton(onClick = onDismissMessages) { Text("Tutup", fontSize = 12.sp) }
        }
    }

    val editing = state.editing

    // Back sistem menutup detail/editor dulu, bukan keluar aplikasi.
    BackHandler(enabled = editing != null) { onCloseEditor() }

    if (editing != null) {
        Card(Modifier.fillMaxWidth()) {
            Column(Modifier.padding(12.dp)) {
                Text(
                    if (state.isNew) "Cabang baru" else "Ubah ${editing.name}",
                    fontSize = 13.sp,
                    fontWeight = FontWeight.SemiBold
                )

                Spacer(Modifier.height(8.dp))
                OutlinedTextField(state.code, onCodeChange, label = { Text("Kode (mis. PSB-GDG)") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(6.dp))
                OutlinedTextField(state.name, onNameChange, label = { Text("Nama cabang") }, modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(6.dp))
                OutlinedTextField(state.city, onCityChange, label = { Text("Kota") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(6.dp))
                OutlinedTextField(state.address, onAddressChange, label = { Text("Alamat") }, modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(6.dp))
                OutlinedTextField(state.phone, onPhoneChange, label = { Text("Telepon") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(6.dp))
                OutlinedTextField(state.email, onEmailChange, label = { Text("Email notifikasi") }, singleLine = true, modifier = Modifier.fillMaxWidth())

                Spacer(Modifier.height(8.dp))
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                    Text("Cabang aktif", fontSize = 12.sp)
                    Switch(checked = state.isActive, onCheckedChange = onActiveChange)
                }

                Spacer(Modifier.height(10.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    Button(onClick = onSave, enabled = !state.busy, modifier = Modifier.height(44.dp)) {
                        Text(if (state.busy) "Menyimpan…" else "Simpan", fontSize = 13.sp)
                    }
                    OutlinedButton(onClick = onCloseEditor, modifier = Modifier.height(44.dp)) {
                        Text("Batal", fontSize = 13.sp)
                    }
                }
            }
        }

        Spacer(Modifier.height(10.dp))
    }

    if (state.loading && state.branches.isEmpty()) {
        Row(horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
            CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
            Text("Memuat cabang…", fontSize = 13.sp)
        }
        return
    }

    state.branches.forEach { branch ->
        BranchCard(
            branch = branch,
            isActiveBranch = branch.id == state.activeBranchId,
            busy = state.busy,
            onEdit = { onEdit(branch) },
            onDelete = { onDelete(branch) },
            onTestEmail = { onTestEmail(branch) },
            onActivate = { onActivate(branch) }
        )
        Spacer(Modifier.height(8.dp))
    }
}

@Composable
private fun BranchCard(
    branch: AdminBranchSummary,
    isActiveBranch: Boolean,
    busy: Boolean,
    onEdit: () -> Unit,
    onDelete: () -> Unit,
    onTestEmail: () -> Unit,
    onActivate: () -> Unit
) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(12.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Column {
                    Text(branch.name, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                    Text(branch.code + (branch.city?.let { " · $it" } ?: ""), fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                AssistChip(
                    onClick = {},
                    label = { Text(if (branch.is_active) "Aktif" else "Nonaktif", fontSize = 10.sp) }
                )
            }

            Text(
                "${branch.rooms_count} ruangan · ${branch.staff_count} staf · ${branch.bookings_count} booking",
                fontSize = 11.sp
            )
            Text(
                listOfNotNull(branch.phone, branch.email).joinToString(" · ").ifBlank { "Alamat/telepon belum diisi" },
                fontSize = 10.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            Spacer(Modifier.height(8.dp))
            // FlowRow: empat tombol aksi tidak lagi terpotong ("Non…") pada layar sempit.
            FlowRow(
                horizontalArrangement = Arrangement.spacedBy(6.dp),
                verticalArrangement = Arrangement.spacedBy(4.dp)
            ) {
                if (isActiveBranch) {
                    AssistChip(onClick = {}, label = { Text("Cabang aktif", fontSize = 10.sp) })
                } else {
                    OutlinedButton(onClick = onActivate, enabled = !busy && branch.is_active, modifier = Modifier.height(36.dp)) {
                        Text("Jadikan aktif", fontSize = 11.sp)
                    }
                }
                OutlinedButton(onClick = onEdit, enabled = !busy, modifier = Modifier.height(36.dp)) {
                    Text("Ubah", fontSize = 11.sp)
                }
                OutlinedButton(onClick = onTestEmail, enabled = !busy, modifier = Modifier.height(36.dp)) {
                    Text("Email tes", fontSize = 11.sp)
                }
                OutlinedButton(onClick = onDelete, enabled = !busy, modifier = Modifier.height(36.dp)) {
                    Text(if (branch.rooms_count + branch.bookings_count + branch.staff_count > 0) "Nonaktifkan" else "Hapus", fontSize = 11.sp)
                }
            }
        }
    }
}
