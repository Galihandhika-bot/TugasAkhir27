package com.example.ukomp

import android.app.Application
import android.app.Activity
import android.app.TimePickerDialog
import android.graphics.Bitmap
import androidx.compose.foundation.Image
import android.widget.Toast
import android.content.Context
import android.content.Intent
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.navigationBars
import androidx.compose.foundation.layout.statusBars
import androidx.compose.foundation.layout.windowInsetsPadding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import com.google.zxing.BarcodeFormat
import com.google.zxing.MultiFormatWriter
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.draw.clip
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.window.Dialog
import androidx.compose.ui.window.DialogProperties
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.platform.LocalContext
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavHostController
import androidx.navigation.compose.*
import com.example.ukomp.data.BookPlayRepository
import com.example.ukomp.data.model.*
import com.example.ukomp.ui.theme.Coral
import com.example.ukomp.ui.theme.ErrorRed
import com.example.ukomp.ui.theme.Navy
import com.example.ukomp.ui.theme.SuccessGreen
import com.example.ukomp.ui.theme.WarningAmber
import com.example.ukomp.ui.components.RoomImageCache
import com.example.ukomp.ui.components.RoomPhotoGallery
import com.example.ukomp.ui.components.RoomThumbnail
import com.example.ukomp.ui.components.CaptchaTapBox
import com.example.ukomp.ui.components.TurnstileCaptcha
import com.example.ukomp.ui.screens.RoomDetailScreen
import com.example.ukomp.ui.screens.RoomDetailView
import com.example.ukomp.ui.admin.AdminApp
import com.example.ukomp.ui.theme.UkompTheme
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.combine
import kotlinx.coroutines.flow.flatMapLatest
import kotlinx.coroutines.flow.flowOf
import kotlinx.coroutines.launch
import kotlinx.coroutines.delay
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.local.RoomEntity
import com.example.ukomp.data.local.FnbEntity
import com.example.ukomp.data.local.BundleEntity
import com.example.ukomp.data.local.BookingEntity
import com.example.ukomp.data.local.TicketEntity
import com.example.ukomp.data.local.BookingDraftEntity
import com.example.ukomp.data.local.OperatingHourEntity
import com.example.ukomp.data.FlushResult
import com.example.ukomp.data.NetworkMonitor
import com.example.ukomp.data.GoogleLoginHelper
import com.example.ukomp.BuildConfig
import java.text.SimpleDateFormat
import java.util.*
import java.util.Locale
import com.midtrans.sdk.uikit.api.model.CustomColorTheme
import com.midtrans.sdk.uikit.external.UiKitApi
import com.midtrans.sdk.uikit.internal.util.UiKitConstants

@Composable internal fun BranchScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header(
            "Pilih cabang",
            "Harga dan jadwal mengikuti cabang yang kamu pilih",
            if (state.selectedBranchId != null) ({ nav.popBackStack() }) else null
        )

        if (state.branches.isEmpty()) {
            EmptyStateCard(
                Icons.Default.Place,
                "Belum ada cabang aktif",
                "Cabang sedang tidak menerima booking. Coba muat ulang sebentar lagi.",
                "Coba lagi"
            ) { vm.refreshServerData() }
        } else {
            state.branches.forEach { branch ->
                val active = branch.id == state.selectedBranchId
                Surface(
                    color = MaterialTheme.colorScheme.surface,
                    shape = MaterialTheme.shapes.medium,
                    border = BorderStroke(
                        1.dp,
                        if (active) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outlineVariant
                    ),
                    modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp).fillMaxWidth()
                ) {
                    Column(Modifier.padding(16.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Text(
                                branch.name,
                                fontSize = 15.sp,
                                fontWeight = FontWeight.SemiBold,
                                color = MaterialTheme.colorScheme.onSurface,
                                modifier = Modifier.weight(1f)
                            )
                            StatusChip(
                                if (active) "Dipakai" else if (branch.isActive) "Buka" else "Tutup",
                                if (active) MaterialTheme.colorScheme.primary else if (branch.isActive) SuccessGreen else MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }

                        val location = listOf(branch.city, branch.address).filter { it.isNotBlank() }.joinToString(" · ")
                        if (location.isNotBlank()) {
                            Text(
                                location,
                                fontSize = 12.sp,
                                lineHeight = 18.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                modifier = Modifier.padding(top = 4.dp)
                            )
                        }

                        Button(
                            {
                                vm.selectBranch(branch)
                                nav.navigate("beranda") { popUpTo("beranda") { inclusive = true } }
                            },
                            Modifier.fillMaxWidth().padding(top = 12.dp).height(42.dp),
                            enabled = !active && branch.isActive,
                            shape = MaterialTheme.shapes.small,
                            colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                        ) {
                            Text(if (active) "Sedang dipakai" else "Gunakan cabang ini", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                        }
                    }
                }
            }

            Text(
                "Kamu bisa mengganti cabang kapan saja lewat menu Profil.",
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 8.dp)
            )
        }

        Spacer(Modifier.height(16.dp))
    }
}

@Composable internal fun ProfileScreen(vm: BookPlayViewModel, state: UiState, logout: () -> Unit, onOpenTransactions: () -> Unit, onOpenTickets: () -> Unit, onOpenBranch: () -> Unit, onOpenAdmin: () -> Unit) {
    val adminContext = androidx.compose.ui.platform.LocalContext.current
    val adminSession = remember(adminContext) {
        com.example.ukomp.data.admin.AdminSessionStore(adminContext).current()
    }

    var name by remember(state.name) { mutableStateOf(state.name) }
    var confirmLogout by remember { mutableStateOf(false) }
    var showAbout by remember { mutableStateOf(false) }
    val clean = name.trim()
    val valid = clean.length in 2..30
    val initials = state.name.trim().take(2).uppercase().ifBlank { "PB" }

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Profil")

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()
        ) {
            Row(Modifier.padding(16.dp), verticalAlignment = Alignment.CenterVertically) {
                Surface(color = MaterialTheme.colorScheme.primary, shape = CircleShape, modifier = Modifier.size(44.dp)) {
                    Box(contentAlignment = Alignment.Center) {
                        Text(initials, color = MaterialTheme.colorScheme.onPrimary, fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                    }
                }
                Column(Modifier.weight(1f).padding(start = 12.dp)) {
                    Text(state.name.ifBlank { "Belum ada nama" }, fontWeight = FontWeight.SemiBold, fontSize = 15.sp, color = MaterialTheme.colorScheme.onSurface)
                    Text(state.email, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1)
                }
            }
        }

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp, vertical = 10.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(16.dp)) {
                Text("Informasi akun", fontSize = 13.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)

                OutlinedTextField(
                    name,
                    { input -> name = input.take(30) },
                    label = { Text("Nama panggilan") },
                    singleLine = true,
                    isError = name.isNotEmpty() && !valid,
                    supportingText = {
                        Text(
                            if (name.isNotEmpty() && !valid) "Nama harus 2–30 karakter."
                            else "Nama ini tampil di beranda dan struk."
                        )
                    },
                    shape = MaterialTheme.shapes.small,
                    modifier = Modifier.fillMaxWidth().padding(top = 10.dp)
                )

                OutlinedTextField(
                    state.email,
                    {},
                    label = { Text("Email") },
                    enabled = false,
                    shape = MaterialTheme.shapes.small,
                    modifier = Modifier.fillMaxWidth().padding(top = 6.dp)
                )

                Button(
                    { vm.saveProfile(clean) },
                    Modifier.fillMaxWidth().padding(top = 12.dp).height(44.dp),
                    enabled = valid && !state.loading,
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                ) {
                    if (state.loading) CircularProgressIndicator(Modifier.size(16.dp), color = MaterialTheme.colorScheme.onPrimary, strokeWidth = 2.dp)
                    else Text("Simpan profil", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                }
            }
        }

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(vertical = 4.dp)) {
                ProfileRow(Icons.Default.Place, "Cabang aktif", state.branchName.ifBlank { "Pilih cabang" }) { onOpenBranch() }
                HorizontalDivider(Modifier.padding(horizontal = 16.dp), color = MaterialTheme.colorScheme.outlineVariant)
                ProfileRow(Icons.Default.ReceiptLong, "Riwayat transaksi", "Semua pembayaran dan struk") { onOpenTransactions() }
                HorizontalDivider(Modifier.padding(horizontal = 16.dp), color = MaterialTheme.colorScheme.outlineVariant)
                ProfileRow(Icons.Default.ConfirmationNumber, "Tiket saya", "Tiket aktif dan riwayat sesi") { onOpenTickets() }
                HorizontalDivider(Modifier.padding(horizontal = 16.dp), color = MaterialTheme.colorScheme.outlineVariant)
                ProfileRow(
                    Icons.Default.Info,
                    state.appSettings?.business_name?.ifBlank { null } ?: "Tentang PlayBook",
                    "Kebijakan, kontak CS, versi 1.0"
                ) { showAbout = true }
                HorizontalDivider(Modifier.padding(horizontal = 16.dp), color = MaterialTheme.colorScheme.outlineVariant)
                // Selalu tersedia: setelah keluar dari panel admin, staf harus bisa
                // kembali ke layar login admin tanpa mengeluarkan akun pelanggan.
                ProfileRow(
                    Icons.Default.AdminPanelSettings,
                    if (adminSession == null) "Masuk panel admin" else "Buka panel admin",
                    adminSession?.name?.ifBlank { null } ?: "Khusus staf, perlu kode authenticator"
                ) { onOpenAdmin() }
            }
        }

        OutlinedButton(
            { confirmLogout = true },
            Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 12.dp).height(44.dp),
            shape = MaterialTheme.shapes.small,
            colors = ButtonDefaults.outlinedButtonColors(contentColor = MaterialTheme.colorScheme.error)
        ) {
            Icon(Icons.Default.Logout, null, modifier = Modifier.size(16.dp))
            Spacer(Modifier.width(6.dp))
            Text("Keluar dari akun", fontSize = 13.sp, fontWeight = FontWeight.Medium)
        }

        Text(
            "Data booking tetap tersimpan di server walau kamu keluar.",
            fontSize = 11.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            textAlign = TextAlign.Center,
            modifier = Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 8.dp)
        )

        // Ruang bawah supaya baris terakhir ("Buka panel admin") tidak menempel
        // ke navigation bar saat daftar sudah penuh.
        Spacer(Modifier.height(28.dp))
    }

    if (showAbout) {
        val info = state.appSettings
        AlertDialog(
            onDismissRequest = { showAbout = false },
            title = { Text(info?.business_name?.ifBlank { null } ?: "Tentang PlayBook") },
            text = {
                Column(Modifier.verticalScroll(rememberScrollState())) {
                    Text("Booking room PlayStation, versi 1.0", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    if (!info?.contact_phone.isNullOrBlank() || !info?.contact_email.isNullOrBlank()) {
                        Spacer(Modifier.height(10.dp))
                        Text("Kontak CS", fontWeight = FontWeight.SemiBold, fontSize = 12.sp)
                        info?.contact_phone?.takeIf { it.isNotBlank() }?.let { Text("Telepon/WA: $it", fontSize = 12.sp) }
                        info?.contact_email?.takeIf { it.isNotBlank() }?.let { Text("Email: $it", fontSize = 12.sp) }
                    }
                    info?.cancellation_policy?.takeIf { it.isNotBlank() }?.let {
                        Spacer(Modifier.height(10.dp))
                        Text("Kebijakan pembatalan", fontWeight = FontWeight.SemiBold, fontSize = 12.sp)
                        Text(it, fontSize = 12.sp)
                    }
                    info?.checkin_policy?.takeIf { it.isNotBlank() }?.let {
                        Spacer(Modifier.height(10.dp))
                        Text("Kebijakan check-in", fontWeight = FontWeight.SemiBold, fontSize = 12.sp)
                        Text(it, fontSize = 12.sp)
                    }
                    if (info == null) {
                        Spacer(Modifier.height(10.dp))
                        Text("Pengaturan belum termuat. Periksa koneksi lalu buka lagi.", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
            },
            confirmButton = { TextButton({ showAbout = false }) { Text("Tutup") } }
        )
    }

    if (confirmLogout) {
        AlertDialog(
            onDismissRequest = { confirmLogout = false },
            title = { Text("Keluar dari akun?") },
            text = { Text("Kamu perlu masuk lagi untuk melihat tiket dan transaksi.") },
            confirmButton = { TextButton({ confirmLogout = false; logout() }) { Text("Keluar", color = ErrorRed) } },
            dismissButton = { TextButton({ confirmLogout = false }) { Text("Batal") } }
        )
    }
}

@Composable internal fun ProfileRow(icon: ImageVector, title: String, subtitle: String, onClick: (() -> Unit)? = null) {
    Row(
        Modifier
            .fillMaxWidth()
            .then(if (onClick != null) Modifier.clickable(onClick = onClick) else Modifier)
            .padding(horizontal = 16.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Icon(icon, null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(18.dp))
        Column(Modifier.weight(1f).padding(start = 12.dp)) {
            Text(title, fontSize = 13.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface)
            Text(subtitle, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
        if (onClick != null) {
            Icon(Icons.Default.ChevronRight, null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(18.dp))
        }
    }
}
