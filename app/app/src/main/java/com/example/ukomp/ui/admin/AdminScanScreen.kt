package com.example.ukomp.ui.admin

import android.media.AudioManager
import android.media.ToneGenerator
import android.os.Build
import android.os.VibrationEffect
import android.os.Vibrator
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.border
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.BoxScope
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.PhotoCamera
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.semantics.LiveRegionMode
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.liveRegion
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardCapitalization
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminCheckInBooking
import com.example.ukomp.data.admin.AdminReadyBooking
import com.example.ukomp.data.admin.AdminRunningBooking
import com.example.ukomp.tanggalId

/**
 * Layar scan + check-in mobile.
 *
 * Perilaku sengaja disamakan dengan halaman Check-in web
 * (`resources/views/admin/check-in/index.blade.php`):
 *
 * - kamera dengan bingkai bidik dan status (membaca / memeriksa / diterima / gagal);
 * - QR yang terbaca langsung divalidasi lalu check-in otomatis;
 * - tiket terpakai memunculkan dialog jelas;
 * - tiket belum lunas menawarkan "Izinkan & check-in" (bayar di kasir);
 * - input manual + pintasan tiket yang menunggu scan;
 * - daftar ruangan yang sedang berjalan beserta tombol check-out.
 */
@Composable
fun AdminScanScreen(
    state: AdminScanUiState,
    onCodeChange: (String) -> Unit,
    onSearch: () -> Unit,
    onScanned: (String) -> Unit,
    onStartCamera: () -> Unit,
    onStopCamera: () -> Unit,
    onToggleTorch: () -> Unit,
    onTorchAvailable: (Boolean) -> Unit,
    onFrameAvailable: (Boolean) -> Unit,
    onCheckIn: (allowUnpaid: Boolean) -> Unit,
    onRevokeScan: () -> Unit,
    onFinish: () -> Unit,
    onRetry: () -> Unit,
    onDismissUsedDialog: () -> Unit,
    onCheckOut: (Int) -> Unit,
    onPickWaiting: (AdminReadyBooking) -> Unit,
    onRefresh: () -> Unit,
    onDismissMessages: () -> Unit
) {
    val context = LocalContext.current
    val tone = remember {
        runCatching { ToneGenerator(AudioManager.STREAM_NOTIFICATION, 80) }.getOrNull()
    }

    val vibrator = remember {
        runCatching {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                context.getSystemService(Vibrator::class.java)
            } else {
                @Suppress("DEPRECATION")
                context.getSystemService(android.content.Context.VIBRATOR_SERVICE) as? Vibrator
            }
        }.getOrNull()
    }

    DisposableEffect(Unit) {
        onDispose { runCatching { tone?.release() } }
    }

    // Ruangan yang jamnya habis hilang dari daftar tanpa perlu muat ulang manual,
    // sama seperti auto-refresh 15 detik di halaman Check-in web.
    LaunchedEffect(Unit) {
        while (true) {
            kotlinx.coroutines.delay(15_000)
            onRefresh()
        }
    }

    // Umpan balik suara + getar, sama seperti playTone/vibrate di web.
    LaunchedEffect(state.phase) {
        val success = state.phase == ScanPhase.SUCCESS
        val failed = state.phase == ScanPhase.ERROR
        if (!success && !failed) return@LaunchedEffect

        runCatching {
            tone?.startTone(
                if (success) ToneGenerator.TONE_PROP_ACK else ToneGenerator.TONE_PROP_NACK,
                180
            )
        }
        runCatching {
            val pattern = if (success) longArrayOf(0, 45) else longArrayOf(0, 90, 60, 90)
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                vibrator?.vibrate(VibrationEffect.createWaveform(pattern, -1))
            } else {
                @Suppress("DEPRECATION")
                vibrator?.vibrate(pattern, -1)
            }
        }
    }

    var pendingCheckOut by remember { mutableStateOf<AdminRunningBooking?>(null) }

    pendingCheckOut?.let { ticket ->
        ConfirmCheckOutDialog(
            ticket = ticket,
            onDismiss = { pendingCheckOut = null },
            onConfirm = {
                pendingCheckOut = null
                ticket.ticket_id?.let(onCheckOut)
            }
        )
    }

    state.usedBooking?.let { booking ->
        UsedTicketDialog(booking = booking, onDismiss = onDismissUsedDialog)
    }

    Text("Scan tiket", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
    Spacer(Modifier.height(4.dp))
    Text(
        "Pindai QR tiket yang sudah dibayar, atau masukkan kode booking secara manual.",
        fontSize = 13.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )

    Spacer(Modifier.height(14.dp))

    if (!state.canScan) {
        Card(
        modifier = Modifier.fillMaxWidth(),
        // Putih bersih + border tipis, sama seperti kartu Booking/Tiket. Tint biru-abu
        // bawaan Material di atas latar biru-abu muda membuat batas kartu samar.
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
    ) {
            Column(Modifier.padding(14.dp)) {
                Text("Pilih cabang untuk melakukan check-in", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                Spacer(Modifier.height(4.dp))
                Text(
                    "Mode \"Semua cabang\" hanya untuk memantau ruangan yang sedang berjalan. " +
                        "Pilih cabang di menu Lainnya agar kamera dan input manual aktif.",
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
        Spacer(Modifier.height(14.dp))
    }

    ScannerCard(
        state = state,
        onScanned = onScanned,
        onStartCamera = onStartCamera,
        onStopCamera = onStopCamera,
        onToggleTorch = onToggleTorch,
        onTorchAvailable = onTorchAvailable,
        onFrameAvailable = onFrameAvailable,
        onFinish = onFinish,
        onRetry = onRetry,
        onAllowAndCheckIn = { onCheckIn(true) }
    )

    Spacer(Modifier.height(14.dp))

    ManualCard(
        state = state,
        onCodeChange = onCodeChange,
        onSearch = onSearch,
        onPickWaiting = onPickWaiting,
        onRefresh = onRefresh
    )

    if (state.notice != null) {
        Spacer(Modifier.height(12.dp))
        NoticeBox(state.notice ?: "", success = true)
        TextButton(onClick = onDismissMessages, modifier = Modifier.fillMaxWidth()) {
            Text("Tutup pesan", fontSize = 12.sp)
        }
    }

    if (state.error != null && state.banner == null) {
        Spacer(Modifier.height(12.dp))
        NoticeBox(state.error ?: "", success = false)
        TextButton(onClick = onDismissMessages, modifier = Modifier.fillMaxWidth()) {
            Text("Tutup pesan", fontSize = 12.sp)
        }
    }

    state.booking?.let { booking ->
        Spacer(Modifier.height(16.dp))
        BookingResultCard(
            booking = booking,
            loading = state.loading,
            phase = state.phase,
            onCheckIn = { onCheckIn(false) },
            onRevokeScan = onRevokeScan,
            onFinish = onFinish
        )
    }

    if (state.running.isNotEmpty() || state.checkingOutTicket != null) {
        Spacer(Modifier.height(16.dp))
        RunningCard(
            tickets = state.running,
            checkingOut = state.checkingOutTicket,
            onCheckOut = { ticketId ->
                pendingCheckOut = state.running.firstOrNull { it.ticket_id == ticketId }
            }
        )
    }
}

/** Konfirmasi check-out: satu ketukan tidak boleh langsung menutup sesi pelanggan. */
@Composable
private fun ConfirmCheckOutDialog(ticket: AdminRunningBooking, onDismiss: () -> Unit, onConfirm: () -> Unit) {
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Check-out ruangan?") },
        text = {
            Text(
                "${ticket.room ?: "-"} · ${ticket.booking_code}. " +
                    "Sesi pelanggan akan ditutup sekarang, bukan menunggu jam habis.",
                fontSize = 13.sp
            )
        },
        confirmButton = { TextButton(onClick = onConfirm) { Text("Check-out") } },
        dismissButton = { TextButton(onClick = onDismiss) { Text("Batal") } }
    )
}

/* -------------------------------- Scanner -------------------------------- */

@Composable
private fun ScannerCard(
    state: AdminScanUiState,
    onScanned: (String) -> Unit,
    onStartCamera: () -> Unit,
    onStopCamera: () -> Unit,
    onToggleTorch: () -> Unit,
    onTorchAvailable: (Boolean) -> Unit,
    onFrameAvailable: (Boolean) -> Unit,
    onFinish: () -> Unit,
    onRetry: () -> Unit,
    onAllowAndCheckIn: () -> Unit
) {
    Card(
        modifier = Modifier.fillMaxWidth(),
        // Putih bersih + border tipis, sama seperti kartu Booking/Tiket. Tint biru-abu
        // bawaan Material di atas latar biru-abu muda membuat batas kartu samar.
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
    ) {
        Column(Modifier.padding(14.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Column(Modifier.weight(1f)) {
                    Text("Scanner QR", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                    Text(
                        "Arahkan kamera ke QR pada tiket pelanggan.",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
                if (state.phase == ScanPhase.SCANNING || state.phase == ScanPhase.DETECTED) {
                    Chip(statusLabel(state.phase))
                } else if (state.cameraOn) {
                    Chip(statusLabel(state.phase))
                }
            }

            Spacer(Modifier.height(10.dp))

            // Kamera mati: pratinjau dipendekkan (300dp → 190dp). Kotak hitam kosong
            // setinggi 300dp mendorong tombol "Mulai kamera" dan kartu Input manual
            // terlalu jauh ke bawah, padahal belum ada apa pun yang bisa dipindai.
            val previewHeight = if (state.cameraOn) 300.dp else 190.dp

            Box(
                Modifier
                    .fillMaxWidth()
                    .height(previewHeight)
                    // `clip` wajib: pratinjau kamera (AndroidView) menggambar kotak
                    // sendiri, jadi tanpa clip sudutnya tetap tajam dan terlihat
                    // sebagai blok hitam di tengah kartu yang serba membulat.
                    .clip(RoundedCornerShape(12.dp))
                    .background(Color(0xFF0B1220), RoundedCornerShape(12.dp))
                    // Pratinjau kamera + bingkai bidik digambar sendiri, jadi tanpa
                    // deskripsi TalkBack hanya menemukan kotak kosong di sini.
                    .semantics {
                        contentDescription = "Pratinjau kamera scanner. ${statusLabel(state.phase)}."
                    }
            ) {
                QrScanCamera(
                    onCode = { raw ->
                        // Tahan scan berulang selama validasi atau saat hasil sukses tampil.
                        if (!state.loading && state.successDetail == null) onScanned(raw)
                    },
                    enabled = state.cameraOn,
                    previewHeight = previewHeight,
                    torchOn = state.torchOn,
                    onTorchAvailable = onTorchAvailable,
                    onFrame = onFrameAvailable,
                    statusText = statusLabel(state.phase),
                    overlay = {
                        val permission = state.permissionBooking != null

                        ScanOverlay(
                            phase = state.phase,
                            banner = state.banner,
                            bannerDetail = state.bannerDetail,
                            retryVisible = state.retryVisible || permission,
                            retryLabel = if (permission) "Izinkan & check-in" else "Coba lagi",
                            retryEnabled = !state.loading,
                            onRetry = if (permission) onAllowAndCheckIn else onRetry
                        )
                    }
                )

                // Placeholder hanya muncul bila belum ada cuplikan. Setelah kamera
                // dihentikan, bingkai terakhir tetap tampil agar posisi QR terakhir
                // tidak hilang (dulu kotaknya kosong).
                if (!state.cameraOn && !state.lastFrameVisible) {
                    CameraPlaceholder(compact = true)
                }
            }

            if (state.successDetail != null) {
                Spacer(Modifier.height(10.dp))
                SuccessStrip(detail = state.successDetail, onFinish = onFinish)
            }

            Spacer(Modifier.height(10.dp))

            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                if (state.cameraOn) {
                    OutlinedButton(
                        onClick = onStopCamera,
                        enabled = !state.loading,
                        modifier = Modifier.weight(1f)
                    ) { Text("Stop", fontSize = 13.sp) }

                    if (state.torchAvailable) {
                        OutlinedButton(
                            onClick = onToggleTorch,
                            enabled = !state.loading,
                            modifier = Modifier.weight(1f)
                        ) { Text(if (state.torchOn) "Flash aktif" else "Flash", fontSize = 13.sp) }
                    }
                } else {
                    Button(
                        onClick = onStartCamera,
                        enabled = state.canScan && !state.loading,
                        modifier = Modifier.weight(1f).height(44.dp)
                    ) { Text("Mulai kamera", fontSize = 13.sp, fontWeight = FontWeight.SemiBold) }
                }
            }

            Spacer(Modifier.height(8.dp))
            Text(
                "Tanpa kamera? Masukkan kode booking di kartu Input manual.",
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

/**
 * Keadaan kamera mati. Dulu ada kotak bergaris tipis sebagai "bingkai bidik", tetapi
 * di kondisi kamera belum aktif garis itu hanya menambah noise abu-abu di atas kotak
 * gelap. Sekarang cukup ikon kamera + satu baris teks: lebih tenang dan tetap jelas.
 */
@Composable
private fun BoxScope.CameraPlaceholder(compact: Boolean = false) {
    Column(
        Modifier
            .align(Alignment.Center)
            .padding(bottom = if (compact) 0.dp else 28.dp),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Icon(
            Icons.Default.PhotoCamera,
            contentDescription = null,
            tint = Color.White.copy(alpha = 0.55f),
            modifier = Modifier.size(if (compact) 26.dp else 34.dp)
        )
        Spacer(Modifier.height(if (compact) 6.dp else 10.dp))
        Text(
            "Kamera belum aktif",
            fontSize = 12.sp,
            fontWeight = FontWeight.Medium,
            color = Color.White
        )
        // Saat ringkas, petunjuk panjang dihapus: kartu di bawahnya sudah menjelaskan
        // cara memakai input manual, jadi tidak perlu diulang di dalam kotak.
        if (!compact) {
            Text(
                "Tekan Mulai kamera, lalu arahkan QR tiket ke dalam kotak.",
                fontSize = 11.sp,
                color = Color.White.copy(alpha = 0.7f),
                textAlign = TextAlign.Center,
                modifier = Modifier.padding(horizontal = 24.dp)
            )
        }
    }
}

@Composable
private fun BoxScope.ScanOverlay(
    phase: ScanPhase,
    banner: String?,
    bannerDetail: String?,
    retryVisible: Boolean,
    retryLabel: String,
    retryEnabled: Boolean,
    onRetry: () -> Unit
) {
    val accent = when (phase) {
        ScanPhase.SUCCESS -> Color(0xFF4ADE80)
        ScanPhase.ERROR -> Color(0xFFF87171)
        ScanPhase.DETECTED -> Color(0xFFFBBF24)
        else -> Color.White.copy(alpha = 0.85f)
    }

    // Bayangan gelap di luar bingkai supaya QR di tengah lebih menonjol.
    Canvas(Modifier.fillMaxSize()) {
        val side = size.minDimension * 0.62f
        val left = (size.width - side) / 2f
        val top = (size.height - side) / 2f

        drawRect(
            color = Color.Black.copy(alpha = 0.32f),
            topLeft = Offset(0f, 0f),
            size = androidx.compose.ui.geometry.Size(size.width, top)
        )
        drawRect(
            color = Color.Black.copy(alpha = 0.32f),
            topLeft = Offset(0f, top + side),
            size = androidx.compose.ui.geometry.Size(size.width, size.height - top - side)
        )
        drawRect(
            color = Color.Black.copy(alpha = 0.32f),
            topLeft = Offset(0f, top),
            size = androidx.compose.ui.geometry.Size(left, side)
        )
        drawRect(
            color = Color.Black.copy(alpha = 0.32f),
            topLeft = Offset(left + side, top),
            size = androidx.compose.ui.geometry.Size(size.width - left - side, side)
        )

        drawRect(
            color = accent.copy(alpha = 0.55f),
            topLeft = Offset(left, top),
            size = androidx.compose.ui.geometry.Size(side, side),
            style = Stroke(width = 2f)
        )

        // Empat sudut bidik.
        val corner = side * 0.16f
        listOf(
            Offset(left, top) to Offset(left + corner, top),
            Offset(left, top) to Offset(left, top + corner),
            Offset(left + side, top) to Offset(left + side - corner, top),
            Offset(left + side, top) to Offset(left + side, top + corner),
            Offset(left, top + side) to Offset(left + corner, top + side),
            Offset(left, top + side) to Offset(left, top + side - corner),
            Offset(left + side, top + side) to Offset(left + side - corner, top + side),
            Offset(left + side, top + side) to Offset(left + side, top + side - corner)
        ).forEach { (start, end) -> drawLine(color = accent, start = start, end = end, strokeWidth = 6f, cap = StrokeCap.Round) }
    }

    if (banner != null) {
        Card(
            Modifier
                .align(Alignment.BottomCenter)
                .fillMaxWidth()
                .padding(10.dp)
        ) {
            Column(Modifier.padding(10.dp)) {
                Text(
                    banner,
                    fontSize = 12.sp,
                    fontWeight = FontWeight.SemiBold,
                    // Hasil scan muncul tanpa interaksi pengguna; tanpa liveRegion
                    // TalkBack tidak pernah membacakan "Tiket diterima"/"Gagal dipindai".
                    modifier = Modifier.semantics { liveRegion = LiveRegionMode.Polite },
                    color = when (phase) {
                        ScanPhase.SUCCESS -> MaterialTheme.colorScheme.primary
                        ScanPhase.ERROR -> MaterialTheme.colorScheme.error
                        else -> MaterialTheme.colorScheme.onSurface
                    }
                )
                if (bannerDetail != null) {
                    Spacer(Modifier.height(2.dp))
                    Text(
                        bannerDetail,
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
                if (retryVisible) {
                    Spacer(Modifier.height(6.dp))
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        OutlinedButton(
                            onClick = onRetry,
                            enabled = retryEnabled
                        ) { Text(retryLabel, fontSize = 11.sp) }
                    }
                }
            }
        }
    }
}

@Composable
private fun SuccessStrip(detail: String, onFinish: () -> Unit) {
    Card(
        modifier = Modifier.fillMaxWidth(),
        // Putih bersih + border tipis, sama seperti kartu Booking/Tiket. Tint biru-abu
        // bawaan Material di atas latar biru-abu muda membuat batas kartu samar.
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
    ) {
        Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
            Column(Modifier.weight(1f)) {
                Text("Check-in berhasil", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                Text(detail, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
            TextButton(onClick = onFinish) { Text("Selesai", fontSize = 12.sp) }
        }
    }
}

@Composable
private fun Chip(text: String) {
    Text(
        text,
        fontSize = 11.sp,
        fontWeight = FontWeight.Medium,
        color = MaterialTheme.colorScheme.onSurfaceVariant,
        modifier = Modifier
            .background(MaterialTheme.colorScheme.surfaceVariant, RoundedCornerShape(50))
            .semantics { liveRegion = LiveRegionMode.Polite }
            .padding(horizontal = 10.dp, vertical = 4.dp)
    )
}

/* --------------------------------- Manual -------------------------------- */

@Composable
private fun ManualCard(
    state: AdminScanUiState,
    onCodeChange: (String) -> Unit,
    onSearch: () -> Unit,
    onPickWaiting: (AdminReadyBooking) -> Unit,
    onRefresh: () -> Unit
) {
    Card(
        modifier = Modifier.fillMaxWidth(),
        // Putih bersih + border tipis, sama seperti kartu Booking/Tiket. Tint biru-abu
        // bawaan Material di atas latar biru-abu muda membuat batas kartu samar.
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
    ) {
        Column(Modifier.padding(14.dp)) {
            Text("Input manual", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
            Text(
                "Masukkan kode booking, misalnya BK-ABC123.",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            Spacer(Modifier.height(10.dp))

            OutlinedTextField(
                value = state.code,
                onValueChange = onCodeChange,
                label = { Text("Kode tiket / booking", fontSize = 12.sp) },
                placeholder = { Text("BK-ABC123") },
                singleLine = true,
                textStyle = MaterialTheme.typography.bodyLarge.copy(fontFamily = FontFamily.Monospace),
                keyboardOptions = KeyboardOptions(
                    capitalization = KeyboardCapitalization.Characters,
                    imeAction = ImeAction.Search
                ),
                modifier = Modifier.fillMaxWidth()
            )

            Spacer(Modifier.height(8.dp))

            Button(
                onClick = onSearch,
                enabled = !state.loading && state.code.isNotBlank() && state.canScan,
                modifier = Modifier.fillMaxWidth().height(44.dp)
            ) {
                if (state.loading && state.booking == null) {
                    CircularProgressIndicator(
                        Modifier
                            .size(18.dp)
                            .semantics { contentDescription = "Mencari tiket" },
                        strokeWidth = 2.dp
                    )
                } else {
                    Text("Cari", fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                }
            }

            Spacer(Modifier.height(10.dp))

            Text(
                "1. Ketik/scan kode booking, lalu tekan Cari.\n" +
                    "2. Cocokkan nama pelanggan, ruangan, dan jam main.\n" +
                    "3. Tekan Check-in. Tiket yang sudah discan tidak bisa dipakai lagi.",
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            Spacer(Modifier.height(12.dp))

            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(
                    "Menunggu check-in (${state.waiting.size})",
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Medium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                TextButton(onClick = onRefresh) { Text("Muat ulang", fontSize = 11.sp) }
            }

            if (state.waiting.isEmpty()) {
                Text(
                    "Tidak ada tiket lain yang menunggu scan.",
                    fontSize = 11.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            } else {
                state.waiting.forEach { ready ->
                    TextButton(
                        onClick = { onPickWaiting(ready) },
                        enabled = !state.loading,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text(
                            "${ready.booking_code}  ·  ${ready.customer ?: "-"}  ·  ${ready.start_time ?: "-"}",
                            fontSize = 11.sp,
                            fontFamily = FontFamily.Monospace,
                            textAlign = TextAlign.Start,
                            modifier = Modifier.fillMaxWidth()
                        )
                    }
                }
            }
        }
    }
}

/* ------------------------------ Booking card ----------------------------- */

@Composable
private fun BookingResultCard(
    booking: AdminCheckInBooking,
    loading: Boolean,
    phase: ScanPhase,
    onCheckIn: (allowUnpaid: Boolean) -> Unit,
    onRevokeScan: () -> Unit,
    onFinish: () -> Unit
) {
    val done = phase == ScanPhase.SUCCESS && booking.checked_in_at != null

    Card(
        modifier = Modifier.fillMaxWidth(),
        // Putih bersih + border tipis, sama seperti kartu Booking/Tiket. Tint biru-abu
        // bawaan Material di atas latar biru-abu muda membuat batas kartu samar.
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
    ) {
        Column(Modifier.padding(16.dp)) {
            Text(
                booking.booking_code,
                fontFamily = FontFamily.Monospace,
                fontWeight = FontWeight.SemiBold,
                fontSize = 16.sp
            )
            Spacer(Modifier.height(10.dp))

            DetailRow("Pelanggan", booking.customer ?: "-")
            DetailRow("Ruangan", booking.room ?: "-")
            DetailRow("Tanggal", tanggalId(booking.booking_date))
            DetailRow("Jam", "${booking.start_time ?: "-"} - ${booking.end_time ?: "-"}")
            DetailRow("Durasi", "${booking.duration_hours ?: 0} jam")
            DetailRow("Pembayaran", paymentLabel(booking.payment_status))
            DetailRow("Status booking", statusLabel(booking.status))

            Spacer(Modifier.height(10.dp))

            Text(
                ticketMessage(booking),
                fontSize = 13.sp,
                fontWeight = FontWeight.Medium,
                color = when {
                    booking.already_used || booking.check_in_too_early -> MaterialTheme.colorScheme.onSurfaceVariant
                    booking.can_check_in -> MaterialTheme.colorScheme.primary
                    else -> MaterialTheme.colorScheme.error
                }
            )

            Spacer(Modifier.height(14.dp))

            when {
                done -> Button(
                    onClick = onFinish,
                    modifier = Modifier.fillMaxWidth().height(48.dp)
                ) { Text("Selesai", fontWeight = FontWeight.SemiBold) }

                booking.already_used -> OutlinedButton(
                    onClick = onFinish,
                    modifier = Modifier.fillMaxWidth().height(48.dp)
                ) { Text("Tiket terpakai — siap tiket berikutnya") }

                booking.can_check_in -> Button(
                    onClick = { onCheckIn(false) },
                    enabled = !loading,
                    modifier = Modifier.fillMaxWidth().height(48.dp)
                ) {
                    if (loading) {
                        CircularProgressIndicator(
                            Modifier
                                .size(18.dp)
                                .semantics { contentDescription = "Memproses check-in" },
                            strokeWidth = 2.dp
                        )
                    } else {
                        Text("Check-in sekarang", fontWeight = FontWeight.SemiBold)
                    }
                }

                missingPayment(booking) && !booking.can_scan_unpaid -> Button(
                    onClick = { onCheckIn(true) },
                    enabled = !loading,
                    modifier = Modifier.fillMaxWidth().height(48.dp)
                ) { Text("Izinkan & check-in", fontWeight = FontWeight.SemiBold) }

                else -> OutlinedButton(
                    onClick = {},
                    enabled = false,
                    modifier = Modifier.fillMaxWidth().height(48.dp)
                ) {
                    val opensAt = clockOf(booking.check_in_opens_at)

                    Text(
                        when {
                            // Sama dengan web: sebut jam buka check-in, bukan hanya "belum dibuka".
                            booking.check_in_too_early && opensAt != null -> "Dibuka $opensAt"
                            booking.check_in_too_early -> "Check-in belum dibuka"
                            else -> "Tidak dapat check-in"
                        }
                    )
                }
            }

            if (booking.can_scan_unpaid && booking.checked_in_at == null) {
                Spacer(Modifier.height(8.dp))
                OutlinedButton(
                    onClick = onRevokeScan,
                    enabled = !loading,
                    modifier = Modifier.fillMaxWidth()
                ) { Text("Cabut izin scan", fontSize = 13.sp) }
            }
        }
    }
}

/* ------------------------------- Running list ----------------------------- */

@Composable
private fun RunningCard(
    tickets: List<AdminRunningBooking>,
    checkingOut: Int?,
    onCheckOut: (Int) -> Unit
) {
    Card(
        modifier = Modifier.fillMaxWidth(),
        // Putih bersih + border tipis, sama seperti kartu Booking/Tiket. Tint biru-abu
        // bawaan Material di atas latar biru-abu muda membuat batas kartu samar.
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
    ) {
        Column(Modifier.padding(14.dp)) {
            // Isi kartu ini mengikuti tabel "Ruangan sedang berjalan" di halaman
            // Check-in web: ruangan, kode booking, pelanggan, tanggal, mulai–selesai,
            // dan jam check-in. Sumber datanya juga satu query yang sama
            // (`CheckInController::runningQuery`).
            Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                Column(Modifier.weight(1f)) {
                    Text("Ruangan sedang berjalan", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                    Text(
                        "Booking yang sudah check-in dan belum check-out.",
                        fontSize = 11.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
                Chip("${tickets.size} aktif")
            }

            Spacer(Modifier.height(10.dp))

            if (tickets.isEmpty()) {
                Text(
                    "Belum ada ruangan yang sedang berjalan.",
                    fontSize = 11.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            } else {
                tickets.forEach { ticket ->
                    Row(
                        Modifier.fillMaxWidth().padding(vertical = 6.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column(Modifier.weight(1f)) {
                            Text(
                                ticket.room ?: "-",
                                fontSize = 13.sp,
                                fontWeight = FontWeight.Medium
                            )
                            Text(
                                "${ticket.booking_code} · ${ticket.customer ?: "-"}",
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                            Text(
                                "${tanggalId(ticket.booking_date)} · ${ticket.start_time ?: "-"}–${ticket.end_time ?: "-"} · check-in ${ticket.checked_in_at ?: "-"}",
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }

                        Button(
                            onClick = { ticket.ticket_id?.let(onCheckOut) },
                            // Sama seperti web: tombol nonaktif bila baris tidak punya tiket.
                            enabled = ticket.ticket_id != null && checkingOut == null,
                            colors = ButtonDefaults.buttonColors(
                                containerColor = MaterialTheme.colorScheme.error,
                                contentColor = MaterialTheme.colorScheme.onError
                            ),
                            contentPadding = PaddingValues(horizontal = 12.dp),
                            modifier = Modifier
                                .height(34.dp)
                                // Semua baris punya label "Check-out"; sebutkan
                                // ruangan dan kodenya supaya tidak tertukar.
                                .semantics {
                                    contentDescription =
                                        "Check-out ${ticket.room ?: "ruangan"}, " +
                                            "kode ${ticket.booking_code}"
                                }
                        ) {
                            if (checkingOut == ticket.ticket_id) {
                                CircularProgressIndicator(
                                    Modifier
                                        .size(14.dp)
                                        .semantics { contentDescription = "Memproses check-out" },
                                    strokeWidth = 2.dp,
                                    color = MaterialTheme.colorScheme.onError
                                )
                            } else {
                                Text("Check-out", fontSize = 11.sp, fontWeight = FontWeight.Medium)
                            }
                        }
                    }
                }
            }
        }
    }
}

/* -------------------------------- Dialogues ------------------------------ */

@Composable
private fun UsedTicketDialog(booking: AdminCheckInBooking, onDismiss: () -> Unit) {
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Tiket sudah terpakai") },
        text = {
            Text(
                "${booking.booking_code} · ${booking.room ?: "-"} · check-in ${clock(booking.checked_in_at)}. " +
                    "Tiket ini sudah terpakai dan tidak dapat dipindai ulang.",
                fontSize = 13.sp
            )
        },
        confirmButton = { TextButton(onClick = onDismiss) { Text("Mengerti") } }
    )
}

@Composable
private fun NoticeBox(message: String, success: Boolean) {
    Card(
        modifier = Modifier.fillMaxWidth(),
        // Putih bersih + border tipis, sama seperti kartu Booking/Tiket. Tint biru-abu
        // bawaan Material di atas latar biru-abu muda membuat batas kartu samar.
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
    ) {
        Column(Modifier.padding(14.dp)) {
            Text(
                message,
                fontSize = 13.sp,
                color = if (success) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.error
            )
        }
    }
}

@Composable
private fun DetailRow(label: String, value: String) {
    Row(
        Modifier.fillMaxWidth().padding(vertical = 2.dp),
        horizontalArrangement = Arrangement.SpaceBetween
    ) {
        Text(label, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Text(value, fontSize = 13.sp)
    }
}

/* --------------------------------- Helpers ------------------------------- */

private fun statusLabel(phase: ScanPhase): String = when (phase) {
    ScanPhase.IDLE -> "Kamera siap"
    ScanPhase.SCANNING -> "Membaca kode"
    ScanPhase.DETECTED -> "Memeriksa tiket"
    ScanPhase.SUCCESS -> "Tiket diterima"
    ScanPhase.ERROR -> "Gagal dipindai"
}

private fun missingPayment(booking: AdminCheckInBooking): Boolean =
    booking.payment_status != null && booking.payment_status != "paid"

private fun ticketMessage(booking: AdminCheckInBooking): String = when {
    booking.already_used -> booking.used_message ?: "Tiket sudah terpakai."
    booking.check_in_too_early -> booking.check_in_message ?: "Check-in belum dibuka."
    booking.can_check_in -> "Tiket siap check-in."
    missingPayment(booking) -> "Booking belum dibayar. Konfirmasi pembayaran atau izinkan scan."
    booking.check_in_message != null -> booking.check_in_message
    else -> "Booking tidak dapat check-in (status tidak aktif)."
}

private fun paymentLabel(status: String?): String = when (status) {
    "paid" -> "Lunas"
    "pending" -> "Belum dibayar"
    "failed" -> "Gagal"
    "refunded" -> "Dikembalikan"
    "expired" -> "Kedaluwarsa"
    null, "" -> "-"
    else -> status
}

private fun statusLabel(status: String): String = when (status) {
    "pending" -> "Menunggu"
    "confirmed" -> "Terkonfirmasi"
    "completed" -> "Selesai"
    "cancelled" -> "Dibatalkan"
    else -> status
}

/** ISO-8601 dari server → "HH:mm" waktu lokal. */
private fun clockOf(iso: String?): String? {
    if (iso.isNullOrBlank()) return null
    return runCatching {
        val parsed = java.text.SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss", java.util.Locale.US)
            .parse(iso.take(19))
        java.text.SimpleDateFormat("HH:mm", java.util.Locale.US).format(parsed!!)
    }.getOrNull()
}

/** ISO-8601 dari server → "HH:mm" waktu lokal. */
private fun clock(iso: String?): String = clockOf(iso) ?: "-"
