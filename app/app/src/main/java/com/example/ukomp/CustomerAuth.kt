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

@Composable
internal fun Splash() = Box(Modifier.fillMaxSize().background(MaterialTheme.colorScheme.primary), contentAlignment = Alignment.Center) {
    Column(horizontalAlignment = Alignment.CenterHorizontally) {
        Icon(Icons.Default.SportsEsports, null, tint = MaterialTheme.colorScheme.onPrimary, modifier = Modifier.size(72.dp))
        Text("PLAYBOOK", color = MaterialTheme.colorScheme.onPrimary, fontSize = 32.sp, fontWeight = FontWeight.Black)
        Text("Main. Santai. Ulangi.", color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.8f))
    }
}

/** Label pendek untuk kode error captcha Cloudflare. */
internal fun captchaErrorLabel(code: String): String = when {
    code == "captcha_unreachable" -> "tidak dapat menghubungi Cloudflare"
    code == "captcha_timeout" -> "waktu verifikasi habis"
    code == "captcha_expired" -> "verifikasi kedaluwarsa"
    code.startsWith("captcha_error_") -> "ditolak Cloudflare"
    else -> "coba lagi"
}

@Composable internal fun AuthScreen(
    state: UiState,
    onAuth: (String, String, String, Boolean, String, (String) -> Unit) -> Unit,
    onGoogleAuth: () -> Unit,
    onVerifyOtp: (String, (String) -> Unit) -> Unit,
    onResendOtp: ((String) -> Unit) -> Unit,
    onCancelOtp: () -> Unit,
    onRequestReset: (String, (Boolean, String) -> Unit) -> Unit,
    onSubmitReset: (String, String, String, (Boolean, String) -> Unit) -> Unit,
    onAdminLogin: () -> Unit
) {
    val pendingEmail = state.pendingOtpEmail
    if (pendingEmail != null) { OtpVerificationScreen(pendingEmail, state.otpResendAvailableAt, state.loading, onVerifyOtp, onResendOtp, onCancelOtp); return }

    var register by remember { mutableStateOf(false) }
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var nickname by remember { mutableStateOf("") }
    var error by remember { mutableStateOf("") }
    var showPassword by remember { mutableStateOf(false) }
    var showResetDialog by remember { mutableStateOf(false) }
    // Captcha hanya untuk masuk; pendaftaran tetap memakai OTP di email.
    var captchaToken by remember { mutableStateOf("") }
    var captchaSession by remember { mutableIntStateOf(0) }
    var captchaLoading by remember { mutableStateOf(false) }
    // Verifikasi baru dimulai setelah pengguna mengetuk kotak "Saya bukan robot".
    var captchaStarted by remember { mutableStateOf(false) }
    // Backend bisa mematikan captcha (secret key kosong); widget akan mengabarinya.
    var captchaDisabled by remember { mutableStateOf(false) }
    var captchaError by remember { mutableStateOf("") }
    val emailInvalid = error.isNotEmpty() && email.isBlank()
    val passwordInvalid = error.isNotEmpty() && password.length < 8
    val canSubmit = email.contains("@") && password.length >= 8 && (!register || nickname.trim().length >= 2) &&
        (register || captchaToken.isNotBlank() || captchaDisabled)

    Column(
        Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(horizontal = 24.dp),
        verticalArrangement = Arrangement.Center
    ) {
        Spacer(Modifier.height(28.dp))

        // Penanda merek yang sama dengan login admin, tanpa lencana teks kecil.
        Row(verticalAlignment = Alignment.CenterVertically) {
            com.example.ukomp.ui.components.BrandMark(size = 34.dp)
            Text(
                "PlayBook",
                fontSize = 15.sp,
                fontWeight = FontWeight.SemiBold,
                color = MaterialTheme.colorScheme.onBackground,
                modifier = Modifier.padding(start = 10.dp)
            )
        }

        Text(
            if (register) "Buat akun baru" else "Masuk ke PlayBook",
            fontSize = 22.sp,
            fontWeight = FontWeight.SemiBold,
            color = MaterialTheme.colorScheme.onBackground,
            modifier = Modifier.padding(top = 18.dp)
        )
        Text(
            if (register) "Satu akun untuk booking room, F&B, dan tiket." else "Lanjutkan booking dan lihat tiket kamu.",
            fontSize = 13.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.padding(top = 2.dp, bottom = 18.dp)
        )

        // Segmented switch instead of two separate forms.
        Row(Modifier.fillMaxWidth().clip(MaterialTheme.shapes.small).background(MaterialTheme.colorScheme.surfaceVariant).padding(3.dp)) {
            listOf(false to "Masuk", true to "Daftar").forEach { (value, label) ->
                val active = register == value
                Surface(
                    color = if (active) MaterialTheme.colorScheme.surface else Color.Transparent,
                    shape = MaterialTheme.shapes.small,
                    shadowElevation = if (active) 1.dp else 0.dp,
                    modifier = Modifier.weight(1f).clickable {
                        register = value
                        error = ""
                        captchaToken = ""
                        captchaStarted = false
                        captchaLoading = !value
                        captchaSession++
                    }
                ) {
                    Text(
                        label,
                        textAlign = TextAlign.Center,
                        fontSize = 13.sp,
                        fontWeight = if (active) FontWeight.SemiBold else FontWeight.Medium,
                        color = if (active) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.fillMaxWidth().padding(vertical = 9.dp)
                    )
                }
            }
        }

        Spacer(Modifier.height(18.dp))

        if (register) {
            OutlinedTextField(
                nickname,
                { input -> nickname = input.take(30); error = "" },
                label = { Text("Nama panggilan") },
                singleLine = true,
                isError = error.isNotEmpty() && nickname.trim().length < 2,
                supportingText = { Text("Nama ini tampil di beranda dan struk.") },
                shape = MaterialTheme.shapes.small,
                modifier = Modifier.fillMaxWidth()
            )
            Spacer(Modifier.height(8.dp))
        }

        OutlinedTextField(
            email,
            { email = it.trim(); error = "" },
            label = { Text("Email") },
            singleLine = true,
            isError = emailInvalid,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
            shape = MaterialTheme.shapes.small,
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(Modifier.height(8.dp))

        OutlinedTextField(
            password,
            { password = it; error = "" },
            label = { Text("Kata sandi") },
            singleLine = true,
            isError = passwordInvalid,
            visualTransformation = if (showPassword) VisualTransformation.None else PasswordVisualTransformation(),
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
            trailingIcon = {
                IconButton({ showPassword = !showPassword }) {
                    Icon(if (showPassword) Icons.Default.VisibilityOff else Icons.Default.Visibility, if (showPassword) "Sembunyikan kata sandi" else "Tampilkan kata sandi")
                }
            },
            supportingText = if (register) { { Text("Minimal 8 karakter.") } } else null,
            shape = MaterialTheme.shapes.small,
            modifier = Modifier.fillMaxWidth()
        )

        if (error.isNotEmpty()) {
            Text(error, color = MaterialTheme.colorScheme.error, fontSize = 12.sp, modifier = Modifier.padding(top = 6.dp))
        }

        if (!register && !captchaDisabled) {
            Row(
                Modifier.fillMaxWidth().padding(top = 12.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text(
                    "Verifikasi keamanan",
                    fontSize = 12.sp,
                    fontWeight = FontWeight.Medium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.weight(1f)
                )
                // Spinner hanya tampil saat tantangan benar-benar sedang berjalan.
                if (captchaLoading && captchaToken.isBlank() && captchaStarted) {
                    CircularProgressIndicator(Modifier.size(14.dp), strokeWidth = 2.dp, color = MaterialTheme.colorScheme.primary)
                }
                if (captchaToken.isNotBlank() && captchaError.isEmpty()) {
                    Text("Terverifikasi", fontSize = 12.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.primary)
                } else {
                    TextButton(
                        onClick = {
                            // Muat ulang = kembali ke kotak "Saya bukan robot" yang harus diketuk lagi.
                            captchaToken = ""
                            captchaError = ""
                            captchaStarted = false
                            captchaLoading = false
                            captchaSession++
                        },
                        contentPadding = PaddingValues(horizontal = 6.dp, vertical = 0.dp)
                    ) {
                        Text("Muat ulang", fontSize = 12.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.secondary)
                    }
                }
            }

            // Satu area tetap: kotak ketuk → tantangan Cloudflare → centang selesai.
            when {
                captchaToken.isNotBlank() -> CaptchaTapBox(verified = true, loading = false, onClick = {})
                captchaStarted -> TurnstileCaptcha(
                    sessionKey = captchaSession,
                    onToken = { token -> captchaToken = token; captchaLoading = false; captchaError = ""; error = "" },
                    onError = { message ->
                        captchaToken = ""
                        captchaLoading = false
                        captchaError = message
                        captchaStarted = false
                        if (message != "captcha_expired") error = ""
                    },
                    onLoading = { loading -> captchaLoading = loading },
                    onDisabled = { captchaDisabled = true; captchaLoading = false }
                )
                else -> CaptchaTapBox(
                    verified = false,
                    loading = false,
                    onClick = {
                        captchaError = ""
                        captchaLoading = true
                        captchaStarted = true
                    }
                )
            }

            if (captchaToken.isBlank()) {
                Text(
                    if (captchaError.isNotEmpty()) "Verifikasi gagal (${captchaErrorLabel(captchaError)}). Ketuk kotak di atas untuk mencoba lagi."
                    else "Ketuk kotak di atas untuk verifikasi sekali saja.",
                    fontSize = 11.sp,
                    color = if (captchaError.isNotEmpty()) MaterialTheme.colorScheme.error
                    else MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(top = 6.dp)
                )
            }
        }

        if (!register) {
            TextButton(
                onClick = { showResetDialog = true },
                modifier = Modifier.align(Alignment.End).padding(top = 2.dp)
            ) {
                Text(
                    "Lupa kata sandi?",
                    fontSize = 12.sp,
                    fontWeight = FontWeight.Medium,
                    color = MaterialTheme.colorScheme.secondary
                )
            }
        }

        Button(
            {
                // Token captcha sekali pakai: setelah dikirim, widget dimuat ulang.
                onAuth(email, password, nickname, register, if (register) "" else captchaToken) { message ->
                    error = message
                    captchaToken = ""
                    captchaStarted = false
                    captchaLoading = false
                    captchaSession++
                }
            },
            Modifier.fillMaxWidth().padding(top = 18.dp).height(48.dp),
            enabled = canSubmit && !state.loading,
            shape = MaterialTheme.shapes.small,
            colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
        ) {
            if (state.loading) CircularProgressIndicator(Modifier.size(18.dp), color = MaterialTheme.colorScheme.onPrimary, strokeWidth = 2.dp)
            else Text(if (register) "Buat akun" else "Masuk", fontWeight = FontWeight.SemiBold)
        }

        Row(Modifier.fillMaxWidth().padding(vertical = 14.dp), verticalAlignment = Alignment.CenterVertically) {
            HorizontalDivider(Modifier.weight(1f), color = MaterialTheme.colorScheme.outlineVariant)
            Text("atau", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(horizontal = 10.dp))
            HorizontalDivider(Modifier.weight(1f), color = MaterialTheme.colorScheme.outlineVariant)
        }

        OutlinedButton(
            { onGoogleAuth() },
            Modifier.fillMaxWidth().height(46.dp),
            shape = MaterialTheme.shapes.small,
            colors = ButtonDefaults.outlinedButtonColors(contentColor = MaterialTheme.colorScheme.onSurface)
        ) {
            Icon(Icons.Default.AccountCircle, "Google", tint = Color(0xFF4285F4), modifier = Modifier.size(18.dp))
            Spacer(Modifier.width(8.dp))
            Text("Lanjut dengan Google", fontWeight = FontWeight.Medium, fontSize = 14.sp)
        }

        TextButton(
            onClick = onAdminLogin,
            modifier = Modifier.fillMaxWidth().padding(top = 6.dp)
        ) {
            Text(
                "Masuk sebagai admin",
                fontSize = 13.sp,
                fontWeight = FontWeight.Medium,
                color = MaterialTheme.colorScheme.secondary
            )
        }

        Text(
            "Dengan melanjutkan, kamu setuju data akun dipakai untuk keperluan booking.",
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            fontSize = 11.sp,
            lineHeight = 16.sp,
            textAlign = TextAlign.Center,
            modifier = Modifier.fillMaxWidth().padding(top = 18.dp, bottom = 28.dp)
        )
    }

    if (showResetDialog) {
        PasswordResetDialog(
            initialEmail = email,
            loading = state.loading,
            onDismiss = { showResetDialog = false },
            onRequestCode = { address, done -> onRequestReset(address, done) },
            onSubmit = { address, code, newSecret, done -> onSubmitReset(address, code, newSecret, done) }
        )
    }
}

/**
 * Alur lupa kata sandi dua langkah: minta kode ke email, lalu simpan sandi baru.
 * Memakai OTP yang sama dengan pendaftaran supaya tidak perlu halaman web.
 */
@Composable internal fun PasswordResetDialog(
    initialEmail: String,
    loading: Boolean,
    onDismiss: () -> Unit,
    onRequestCode: (String, (Boolean, String) -> Unit) -> Unit,
    onSubmit: (String, String, String, (Boolean, String) -> Unit) -> Unit
) {
    var step by remember { mutableStateOf(1) }
    var address by remember { mutableStateOf(initialEmail) }
    var code by remember { mutableStateOf("") }
    var newSecret by remember { mutableStateOf("") }
    var showSecret by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf("") }
    var errorTitle by remember { mutableStateOf("") }
    var info by remember { mutableStateOf("") }
    var success by remember { mutableStateOf(false) }

    // Konfirmasi singkat setelah sandi benar-benar tersimpan. Hijau hanya sebagai
    // aksen kecil; aksi utama tetap memakai warna primary supaya tidak berteriak.
    if (success) {
        AlertDialog(
            onDismissRequest = onDismiss,
            containerColor = MaterialTheme.colorScheme.surface,
            title = {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(
                        Icons.Default.Check,
                        contentDescription = null,
                        tint = SuccessGreen,
                        modifier = Modifier.size(18.dp)
                    )
                    Spacer(Modifier.width(8.dp))
                    Text(
                        "Kata sandi diperbarui",
                        fontSize = 16.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = MaterialTheme.colorScheme.onSurface
                    )
                }
            },
            text = {
                Column {
                    Text(
                        "Masuk lagi dengan kata sandi baru untuk melanjutkan.",
                        fontSize = 12.sp,
                        lineHeight = 18.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )

                    Column(
                        Modifier.fillMaxWidth().padding(top = 14.dp),
                        verticalArrangement = Arrangement.spacedBy(6.dp)
                    ) {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("Akun", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            Text(maskEmail(address), fontSize = 12.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface)
                        }
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("Sesi lain", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            Text("Dikeluarkan", fontSize = 12.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface)
                        }
                    }
                }
            },
            confirmButton = {
                Button(
                    onClick = onDismiss,
                    modifier = Modifier.height(40.dp),
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                ) {
                    Text("Kembali ke masuk", fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                }
            }
        )
        return
    }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text(if (step == 1) "Lupa kata sandi" else "Masukkan kode") },
        text = {
            Column {
                Text(
                    if (step == 1) "Masukkan email akun. Kami kirim kode 6 digit untuk mengatur ulang kata sandi."
                    else "Periksa email ${maskEmail(address)}, lalu masukkan kode beserta kata sandi baru.",
                    fontSize = 12.sp,
                    lineHeight = 18.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )

                OutlinedTextField(
                    address,
                    { input -> address = input.trim(); error = ""; errorTitle = "" },
                    label = { Text("Email") },
                    singleLine = true,
                    enabled = step == 1,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                    shape = MaterialTheme.shapes.small,
                    modifier = Modifier.fillMaxWidth().padding(top = 10.dp)
                )

                if (step == 2) {
                    OutlinedTextField(
                        code,
                        { input -> if (input.length <= 6 && input.all { it.isDigit() }) { code = input; error = ""; errorTitle = "" } },
                        label = { Text("Kode 6 digit") },
                        singleLine = true,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.NumberPassword),
                        textStyle = MaterialTheme.typography.titleMedium.copy(letterSpacing = 4.sp, fontWeight = FontWeight.SemiBold),
                        shape = MaterialTheme.shapes.small,
                        modifier = Modifier.fillMaxWidth().padding(top = 8.dp)
                    )
                    OutlinedTextField(
                        newSecret,
                        { input -> newSecret = input; error = ""; errorTitle = "" },
                        label = { Text("Kata sandi baru") },
                        singleLine = true,
                        visualTransformation = if (showSecret) VisualTransformation.None else PasswordVisualTransformation(),
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                        trailingIcon = {
                            IconButton({ showSecret = !showSecret }) {
                                Icon(
                                    if (showSecret) Icons.Default.VisibilityOff else Icons.Default.Visibility,
                                    if (showSecret) "Sembunyikan kata sandi" else "Tampilkan kata sandi"
                                )
                            }
                        },
                        supportingText = { Text("Minimal 8 karakter.") },
                        shape = MaterialTheme.shapes.small,
                        modifier = Modifier.fillMaxWidth().padding(top = 8.dp)
                    )
                }

                if (error.isNotBlank()) {
                    Surface(
                        color = MaterialTheme.colorScheme.errorContainer,
                        shape = MaterialTheme.shapes.small,
                        modifier = Modifier.fillMaxWidth().padding(top = 10.dp)
                    ) {
                        Row(Modifier.padding(10.dp), verticalAlignment = Alignment.Top) {
                            Icon(
                                Icons.Default.ErrorOutline,
                                contentDescription = null,
                                tint = MaterialTheme.colorScheme.onErrorContainer,
                                modifier = Modifier.size(16.dp)
                            )
                            Spacer(Modifier.width(8.dp))
                            Column {
                                Text(
                                    errorTitle.ifBlank { "Ganti kata sandi gagal" },
                                    fontSize = 12.sp,
                                    fontWeight = FontWeight.SemiBold,
                                    color = MaterialTheme.colorScheme.onErrorContainer
                                )
                                Text(
                                    error,
                                    fontSize = 12.sp,
                                    lineHeight = 17.sp,
                                    color = MaterialTheme.colorScheme.onErrorContainer,
                                    modifier = Modifier.padding(top = 2.dp)
                                )
                            }
                        }
                    }
                } else if (info.isNotBlank()) {
                    Text(info, color = SuccessGreen, fontSize = 12.sp, modifier = Modifier.padding(top = 6.dp))
                }
            }
        },
        confirmButton = {
            if (step == 1) {
                TextButton(
                    onClick = {
                        onRequestCode(address) { ok, message ->
                            if (ok) {
                                step = 2
                                info = "Kode sudah dikirim. Periksa email dan folder spam."
                                error = ""
                                errorTitle = ""
                            } else {
                                errorTitle = "Kode gagal dikirim"
                                error = message
                            }
                        }
                    },
                    enabled = !loading && address.contains("@")
                ) { Text("Kirim kode") }
            } else {
                TextButton(
                    onClick = {
                        onSubmit(address, code, newSecret) { ok, message ->
                            if (ok) {
                                success = true
                            } else {
                                errorTitle = "Ganti kata sandi gagal"
                                error = message
                            }
                        }
                    },
                    enabled = !loading && code.length == 6 && newSecret.length >= 8
                ) { Text(if (loading) "Menyimpan…" else "Simpan kata sandi") }
            }
        },
        dismissButton = {
            Row {
                if (step == 2) {
                    TextButton({ step = 1; error = ""; errorTitle = ""; info = "" }) { Text("Ubah email") }
                }
                TextButton(onDismiss) { Text("Batal") }
            }
        }
    )
}

@Composable internal fun OtpVerificationScreen(email: String, resendAvailableAt: Long, loading: Boolean, onVerify: (String, (String) -> Unit) -> Unit, onResend: ((String) -> Unit) -> Unit, onCancel: () -> Unit) {
    var code by remember { mutableStateOf("") }
    var error by remember { mutableStateOf("") }
    var now by remember { mutableStateOf(System.currentTimeMillis()) }
    LaunchedEffect(resendAvailableAt) { while (true) { now = System.currentTimeMillis(); kotlinx.coroutines.delay(1000) } }
    val remaining = ((resendAvailableAt - now) / 1000).coerceAtLeast(0L).toInt()

    Column(
        Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(horizontal = 24.dp),
        verticalArrangement = Arrangement.Center
    ) {
        Text("Verifikasi email", fontSize = 24.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onBackground)
        Text(
            "Masukkan 6 digit kode yang kami kirim ke ${maskEmail(email)}.",
            fontSize = 14.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            lineHeight = 20.sp,
            modifier = Modifier.padding(top = 6.dp, bottom = 20.dp)
        )

        OutlinedTextField(
            code,
            { input -> if (input.length <= 6 && input.all { it.isDigit() }) { code = input; error = "" } },
            label = { Text("Kode verifikasi") },
            singleLine = true,
            isError = error.isNotEmpty(),
            textStyle = MaterialTheme.typography.titleLarge.copy(letterSpacing = 6.sp, fontWeight = FontWeight.SemiBold),
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.NumberPassword),
            shape = MaterialTheme.shapes.small,
            modifier = Modifier.fillMaxWidth()
        )

        if (error.isNotEmpty()) {
            Text(error, color = MaterialTheme.colorScheme.error, fontSize = 12.sp, modifier = Modifier.padding(top = 6.dp))
        }

        Button(
            { onVerify(code) { error = it } },
            Modifier.fillMaxWidth().padding(top = 18.dp).height(48.dp),
            enabled = code.length == 6 && !loading,
            shape = MaterialTheme.shapes.small,
            colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
        ) {
            if (loading) CircularProgressIndicator(Modifier.size(18.dp), color = MaterialTheme.colorScheme.onPrimary, strokeWidth = 2.dp)
            else Text("Verifikasi", fontWeight = FontWeight.SemiBold)
        }

        if (remaining > 0) {
            Text(
                "Kirim ulang dalam ${remaining / 60}:${(remaining % 60).toString().padStart(2, '0')}",
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 12.sp,
                textAlign = TextAlign.Center,
                modifier = Modifier.fillMaxWidth().padding(top = 12.dp)
            )
        } else {
            TextButton({ if (!loading) onResend { error = it } }, Modifier.align(Alignment.CenterHorizontally), enabled = !loading) {
                Text("Kirim ulang kode", fontWeight = FontWeight.Medium)
            }
        }

        TextButton({ error = ""; onCancel() }, Modifier.align(Alignment.CenterHorizontally)) {
            Text("Gunakan email lain", color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

internal fun maskEmail(email: String): String {
    val name = email.substringBefore("@")
    val domain = email.substringAfter("@", "")
    return if (name.length <= 1 || domain.isEmpty()) email else "${name.first()}***@$domain"
}
