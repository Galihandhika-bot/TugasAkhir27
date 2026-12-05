package com.example.ukomp.ui.admin

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp

/**
 * Pengaturan aplikasi (super admin) — paritas halaman web `admin/settings`.
 *
 * Nilai di sini tampil di dialog “Tentang PlayBook” pada aplikasi pelanggan,
 * jadi tidak ada penyimpanan lokal: setiap Simpan langsung ke server.
 */
@Composable
fun AdminSettingsScreen(
    state: AdminSettingsUiState,
    onRefresh: () -> Unit,
    onNameChange: (String) -> Unit,
    onPhoneChange: (String) -> Unit,
    onEmailChange: (String) -> Unit,
    onCancellationPolicyChange: (String) -> Unit,
    onCheckinPolicyChange: (String) -> Unit,
    onSave: () -> Unit,
    onDismissMessages: () -> Unit
) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Pengaturan aplikasi", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text("Super admin · berlaku semua cabang", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }

        TextButton(onClick = onRefresh, enabled = !state.loading && !state.busy) {
            Text(if (state.loading) "Memuat…" else "Muat ulang", fontSize = 13.sp)
        }
    }

    Spacer(Modifier.height(8.dp))
    Text(
        "Nama usaha dan kontak tampil di Profil pelanggan (dialog “Tentang PlayBook”).",
        fontSize = 11.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )
    Spacer(Modifier.height(10.dp))

    if (state.loading) {
        Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Memuat pengaturan…", fontSize = 13.sp)
            }
        }
        return
    }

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

    OutlinedTextField(
        value = state.form.business_name,
        onValueChange = onNameChange,
        label = { Text("Nama usaha") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(10.dp))

    OutlinedTextField(
        value = state.form.contact_phone ?: "",
        onValueChange = onPhoneChange,
        label = { Text("Telepon / WA CS") },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(10.dp))

    OutlinedTextField(
        value = state.form.contact_email ?: "",
        onValueChange = onEmailChange,
        label = { Text("Email CS") },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(10.dp))

    OutlinedTextField(
        value = state.form.cancellation_policy ?: "",
        onValueChange = onCancellationPolicyChange,
        label = { Text("Kebijakan pembatalan") },
        minLines = 3,
        maxLines = 6,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(10.dp))

    OutlinedTextField(
        value = state.form.checkin_policy ?: "",
        onValueChange = onCheckinPolicyChange,
        label = { Text("Kebijakan check-in") },
        minLines = 3,
        maxLines = 6,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(14.dp))

    Button(onClick = onSave, enabled = !state.busy, modifier = Modifier.fillMaxWidth()) {
        Text(if (state.busy) "Menyimpan…" else "Simpan pengaturan")
    }

    Spacer(Modifier.height(24.dp))
}
