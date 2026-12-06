package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler

import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.material3.AlertDialog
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
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminUserBooking
import com.example.ukomp.data.admin.AdminUserDetail
import com.example.ukomp.data.admin.AdminUserSummary

/**
 * Pengguna (G5): daftar + cari, detail, ubah peran/status, hapus.
 *
 * Tombol simpan tidak ada — perubahan peran/status langsung dikirim saat chip
 * ditekan, sama seperti aksi cepat di web.
 */
@Composable
fun AdminUsersScreen(
    state: AdminUsersUiState,
    /** Hanya super admin yang boleh menambah staf dan mengubah peran/cabang staf. */
    isSuperAdmin: Boolean,
    onRefresh: () -> Unit,
    onQueryChange: (String) -> Unit,
    onOpen: (Int) -> Unit,
    onCloseDetail: () -> Unit,
    onSetRole: (String) -> Unit,
    onSetStatus: (String) -> Unit,
    onDelete: (Int) -> Unit,
    onResetTwoFactor: () -> Unit,
    onStaffRole: (String) -> Unit,
    onStaffBranch: (Int) -> Unit,
    onStaffPassword: (String) -> Unit,
    onStaffCode: (String) -> Unit,
    onSaveStaff: () -> Unit,
    onCreateOpen: () -> Unit,
    onCreateClose: () -> Unit,
    onCreateName: (String) -> Unit,
    onCreateEmail: (String) -> Unit,
    onCreateRole: (String) -> Unit,
    onCreateBranch: (Int) -> Unit,
    onCreateSave: () -> Unit,
    onDismissCreatedPassword: () -> Unit,
    onDismissMessages: () -> Unit
) {
    val editing = state.editing

    val createdPassword = state.createdPassword

    if (createdPassword != null) {
        AlertDialog(
            onDismissRequest = onDismissCreatedPassword,
            title = { Text("Akun staf dibuat") },
            text = {
                Column {
                    Text("Kata sandi sementara (tampil sekali):", fontSize = 12.sp)
                    Spacer(Modifier.height(6.dp))
                    Text(createdPassword, fontSize = 18.sp, fontWeight = FontWeight.SemiBold)
                    Spacer(Modifier.height(8.dp))
                    Text(
                        "Serahkan ke pemilik akun, minta segera menggantinya, dan pastikan ia memindai QR Google Authenticator saat login pertama.",
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            },
            confirmButton = {
                TextButton(onClick = onDismissCreatedPassword) { Text("Tutup") }
            }
        )
    }

    // Back sistem menutup detail/editor dulu, bukan keluar aplikasi.
    BackHandler(enabled = editing != null) { onCloseDetail() }

    if (editing != null) {
        UserDetail(
            state = state,
            user = editing,
            onBack = onCloseDetail,
            onSetRole = onSetRole,
            onSetStatus = onSetStatus,
            onDelete = onDelete,
            onResetTwoFactor = onResetTwoFactor,
            onStaffRole = onStaffRole,
            onStaffBranch = onStaffBranch,
            onStaffPassword = onStaffPassword,
            onStaffCode = onStaffCode,
            onSaveStaff = onSaveStaff,
            isSuperAdmin = isSuperAdmin,
            onDismissMessages = onDismissMessages
        )
        return
    }

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Pengguna", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                if (state.users.isNotEmpty()) "${state.users.size} akun" else "Belum ada akun",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
            if (isSuperAdmin) {
                TextButton(onClick = onCreateOpen, enabled = !state.busy) { Text("+ Staf", fontSize = 13.sp) }
            }
            TextButton(onClick = onRefresh, enabled = !state.loading) {
                Text(if (state.loading) "Memuat…" else "Muat ulang", fontSize = 13.sp)
            }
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
        Spacer(Modifier.height(8.dp))
    }

    if (state.creating) {
        CreateStaffForm(
            state = state,
            onNameChange = onCreateName,
            onEmailChange = onCreateEmail,
            onRoleChange = onCreateRole,
            onBranchChange = onCreateBranch,
            onSave = onCreateSave,
            onClose = onCreateClose
        )
        Spacer(Modifier.height(10.dp))
    }

    OutlinedTextField(
        value = state.query,
        onValueChange = onQueryChange,
        label = { Text("Cari nama atau email") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(10.dp))

    when {
        state.loading && state.users.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Memuat pengguna…", fontSize = 13.sp)
            }
        }

        state.users.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Text(
                "Tidak ada akun yang cocok.",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(16.dp)
            )
        }

        else -> {
            state.users.forEach { user ->
                UserRow(user) { onOpen(user.id) }
                Spacer(Modifier.height(6.dp))
            }
        }
    }
}

@Composable
private fun UserRow(user: AdminUserSummary, onClick: () -> Unit) {
    Card(onClick = onClick, modifier = Modifier.fillMaxWidth()) {
        Row(Modifier.padding(14.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
            Column(Modifier.weight(1f)) {
                Text(user.name.ifBlank { "-" }, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                Text(user.email, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                Text(
                    "${roleLabel(user.role)} · ${statusLabel(user.status)} · ${user.bookings_count ?: 0} booking",
                    fontSize = 11.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

@Composable
private fun UserDetail(
    state: AdminUsersUiState,
    user: AdminUserDetail,
    onBack: () -> Unit,
    onSetRole: (String) -> Unit,
    onSetStatus: (String) -> Unit,
    onDelete: (Int) -> Unit,
    onResetTwoFactor: () -> Unit,
    onStaffRole: (String) -> Unit,
    onStaffBranch: (Int) -> Unit,
    onStaffPassword: (String) -> Unit,
    onStaffCode: (String) -> Unit,
    onSaveStaff: () -> Unit,
    isSuperAdmin: Boolean,
    onDismissMessages: () -> Unit
) {
    var confirmDelete by remember(user.id) { mutableStateOf(false) }
    val isStaff = user.role != "user"
    // Perubahan peran yang menyentuh super admin = login ulang: tampilkan field
    // kata sandi + kode 2FA supaya admin tidak menebak-nebak saat server menolak.
    val needsReauth = isStaff && isSuperAdmin && state.staffRole != user.role &&
        (state.staffRole == "super_admin" || user.role == "super_admin")

    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        TextButton(onClick = onBack) { Text("← Kembali", fontSize = 13.sp) }
        Spacer(Modifier.weight(1f))
        Text("Pengguna #${user.id}", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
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

    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Text(user.name.ifBlank { "-" }, fontSize = 14.sp, fontWeight = FontWeight.SemiBold)
            Text(user.email, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Spacer(Modifier.height(6.dp))
            Text(
                "${roleLabel(user.role)} · ${statusLabel(user.status)} · ${user.bookings_count ?: 0} booking",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }

    Spacer(Modifier.height(8.dp))
    OutlinedButton(
        onClick = onResetTwoFactor,
        enabled = !state.busy,
        modifier = Modifier.fillMaxWidth().height(44.dp)
    ) {
        Text("Reset 2FA akun ini", fontSize = 13.sp)
    }

    Spacer(Modifier.height(10.dp))

    if (isStaff && isSuperAdmin) {
        // Akun staf: peran & cabang diatur lewat `PATCH /admin/staff/{user}` (sama seperti
        // halaman Staf di web). Menurunkan staf menjadi pelanggan tetap lewat web.
        Text("Peran staf", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Row(Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
            listOf("admin", "super_admin").forEach { role ->
                FilterChip(
                    selected = state.staffRole == role,
                    onClick = { onStaffRole(role) },
                    enabled = !state.savingStaff,
                    label = { Text(roleLabel(role), fontSize = 11.sp) }
                )
            }
        }

        if (state.staffRole == "admin") {
            Spacer(Modifier.height(6.dp))
            Text("Cabang", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Row(Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                state.branches.forEach { branch ->
                    FilterChip(
                        selected = state.staffBranchId == branch.id,
                        onClick = { onStaffBranch(branch.id) },
                        enabled = !state.savingStaff,
                        label = { Text(branch.name, fontSize = 11.sp) }
                    )
                }
            }
        }

        Spacer(Modifier.height(8.dp))
        if (needsReauth) {
            Card(Modifier.fillMaxWidth()) {
                Column(Modifier.padding(12.dp)) {
                    Text(
                        "Perubahan peran super admin perlu login ulang. Masukkan kata sandi dan kode Google Authenticator Anda.",
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                    Spacer(Modifier.height(8.dp))
                    OutlinedTextField(
                        value = state.staffPassword,
                        onValueChange = onStaffPassword,
                        label = { Text("Kata sandi Anda", fontSize = 12.sp) },
                        singleLine = true,
                        enabled = !state.savingStaff,
                        keyboardOptions = androidx.compose.foundation.text.KeyboardOptions(
                            keyboardType = androidx.compose.ui.text.input.KeyboardType.Password
                        ),
                        modifier = Modifier.fillMaxWidth()
                    )
                    Spacer(Modifier.height(6.dp))
                    OutlinedTextField(
                        value = state.staffCode,
                        onValueChange = onStaffCode,
                        label = { Text("Kode Google Authenticator", fontSize = 12.sp) },
                        placeholder = { Text("123456") },
                        singleLine = true,
                        enabled = !state.savingStaff,
                        keyboardOptions = androidx.compose.foundation.text.KeyboardOptions(
                            keyboardType = androidx.compose.ui.text.input.KeyboardType.Number
                        ),
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            }
            Spacer(Modifier.height(8.dp))
        }

        Button(
            onClick = onSaveStaff,
            enabled = !state.savingStaff,
            modifier = Modifier.fillMaxWidth().height(44.dp)
        ) {
            Text(if (state.savingStaff) "Menyimpan…" else "Simpan peran & cabang", fontSize = 13.sp)
        }
    } else if (isStaff) {
        Text(
            "Peran staf diatur super admin. Hubungi super admin untuk memindahkan cabang atau mengubah peran.",
            fontSize = 11.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
    } else {
        Text("Peran", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Row(Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
            listOf("user", "admin").forEach { role ->
                FilterChip(
                    selected = user.role == role,
                    onClick = { onSetRole(role) },
                    enabled = !state.busy,
                    label = { Text(roleLabel(role), fontSize = 11.sp) }
                )
            }
        }
    }

    Spacer(Modifier.height(8.dp))
    Text("Status", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    Row(Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        listOf("active", "inactive").forEach { status ->
            FilterChip(
                selected = user.status == status,
                onClick = { onSetStatus(status) },
                enabled = !state.busy,
                label = { Text(statusLabel(status), fontSize = 11.sp) }
            )
        }
    }

    Spacer(Modifier.height(10.dp))

    OutlinedButton(
        onClick = { confirmDelete = true },
        enabled = !state.busy,
        modifier = Modifier.fillMaxWidth().height(46.dp)
    ) {
        Text("Hapus pengguna", color = MaterialTheme.colorScheme.error)
    }

    Spacer(Modifier.height(10.dp))
    Text("Riwayat booking", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)

    if (user.bookings.isNullOrEmpty()) {
        Card(Modifier.fillMaxWidth()) {
            Text("Belum ada booking.", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(14.dp))
        }
    } else {
        user.bookings.forEach { booking ->
            BookingRow(booking)
            Spacer(Modifier.height(6.dp))
        }
    }

    if (confirmDelete) {
        AlertDialog(
            onDismissRequest = { confirmDelete = false },
            title = { Text("Hapus pengguna?") },
            text = {
                Text(
                    "Akun ${user.name} dan semua booking-nya akan dihapus permanen. Tindakan ini tidak bisa dibatalkan.",
                    fontSize = 13.sp
                )
            },
            confirmButton = {
                TextButton(onClick = { confirmDelete = false; onDelete(user.id) }) {
                    Text("Hapus", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = { confirmDelete = false }) { Text("Batal") }
            }
        )
    }
}

@Composable
private fun CreateStaffForm(
    state: AdminUsersUiState,
    onNameChange: (String) -> Unit,
    onEmailChange: (String) -> Unit,
    onRoleChange: (String) -> Unit,
    onBranchChange: (Int) -> Unit,
    onSave: () -> Unit,
    onClose: () -> Unit
) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Text("Staf baru", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)

            Spacer(Modifier.height(8.dp))
            OutlinedTextField(
                state.createName,
                onNameChange,
                label = { Text("Nama") },
                singleLine = true,
                modifier = Modifier.fillMaxWidth()
            )
            Spacer(Modifier.height(6.dp))
            OutlinedTextField(
                state.createEmail,
                onEmailChange,
                label = { Text("Email") },
                singleLine = true,
                modifier = Modifier.fillMaxWidth()
            )

            Spacer(Modifier.height(8.dp))
            Text("Peran", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                listOf("admin", "super_admin").forEach { role ->
                    FilterChip(
                        selected = state.createRole == role,
                        onClick = { onRoleChange(role) },
                        enabled = !state.savingCreate,
                        label = { Text(roleLabel(role), fontSize = 11.sp) }
                    )
                }
            }

            if (state.createRole == "admin") {
                Spacer(Modifier.height(8.dp))
                Text("Cabang", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                if (state.branches.isEmpty()) {
                    Text("Memuat cabang…", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                } else {
                    Row(
                        Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
                        horizontalArrangement = Arrangement.spacedBy(6.dp)
                    ) {
                        state.branches.forEach { branch ->
                            FilterChip(
                                selected = state.createBranchId == branch.id,
                                onClick = { onBranchChange(branch.id) },
                                enabled = !state.savingCreate && branch.is_active,
                                label = { Text(branch.name, fontSize = 11.sp) }
                            )
                        }
                    }
                }
            }

            Spacer(Modifier.height(10.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                Button(onClick = onSave, enabled = !state.savingCreate, modifier = Modifier.height(44.dp)) {
                    Text(if (state.savingCreate) "Menyimpan…" else "Simpan staf", fontSize = 13.sp)
                }
                OutlinedButton(onClick = onClose, modifier = Modifier.height(44.dp)) {
                    Text("Batal", fontSize = 13.sp)
                }
            }
        }
    }
}

@Composable
private fun BookingRow(booking: AdminUserBooking) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(booking.booking_code, fontSize = 12.sp, fontWeight = FontWeight.SemiBold)
                Text(statusLabel(booking.status), fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
            Text(
                listOfNotNull(booking.booking_date, booking.start_time?.take(5), booking.end_time?.take(5))
                    .joinToString(" · "),
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

private fun roleLabel(role: String): String = when (role) {
    "super_admin" -> "Super admin"
    "admin" -> "Admin cabang"
    else -> "Pelanggan"
}

private fun statusLabel(status: String): String = when (status) {
    "active" -> "Aktif"
    "inactive" -> "Nonaktif"
    "pending" -> "Menunggu"
    "confirmed" -> "Dikonfirmasi"
    "completed" -> "Selesai"
    "cancelled" -> "Dibatalkan"
    else -> status
}
