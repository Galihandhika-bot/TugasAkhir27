package com.example.ukomp.ui.admin

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Visibility
import androidx.compose.material.icons.filled.VisibilityOff
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.draw.clip
import androidx.compose.ui.Modifier
import androidx.compose.ui.focus.FocusDirection
import androidx.compose.ui.platform.LocalFocusManager
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp

import com.example.ukomp.R
import com.example.ukomp.ui.components.PrimaryAction
import com.example.ukomp.ui.components.SectionCard

/**
 * Login admin dua langkah: kata sandi, lalu kode Google Authenticator.
 *
 * Tampilannya sengaja dibedakan dari aplikasi pelanggan (latar netral, monogram
 * PlayBook, keterangan keamanan) supaya staf langsung tahu ini pintu masuk
 * berhak istimewa, bukan layar pelanggan biasa.
 */
@Composable
fun AdminLoginScreen(
    state: AdminUiState,
    onLogin: (String, String) -> Unit,
    onVerify: (String) -> Unit,
    onConfirmSetup: (String) -> Unit,
    onRecovery: (String) -> Unit,
    onStartOver: () -> Unit,
    onClose: () -> Unit
) {
    Column(
        Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
    ) {
        Row(
            Modifier.fillMaxWidth().padding(horizontal = 8.dp, vertical = 4.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            IconButton(onClick = onClose) {
                Icon(
                    Icons.AutoMirrored.Filled.ArrowBack,
                    contentDescription = "Kembali ke aplikasi pelanggan",
                    tint = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            Text(
                "PlayBook Admin",
                fontSize = 13.sp,
                fontWeight = FontWeight.Medium,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        Column(Modifier.padding(horizontal = 24.dp)) {
            Spacer(Modifier.height(16.dp))

            Row(verticalAlignment = Alignment.CenterVertically) {
                // Logo yang sama dengan header panel admin, supaya layar masuk dan
                // layar utama memakai tanda merek identik.
                Image(
                    painter = painterResource(R.drawable.admin_logo),
                    contentDescription = "PlayBook",
                    modifier = Modifier
                        .size(40.dp)
                        .clip(RoundedCornerShape(10.dp))
                )
                Column(Modifier.padding(start = 12.dp)) {
                    Text(
                        when (state.stage) {
                            AdminStage.PASSWORD -> "Masuk sebagai admin"
                            AdminStage.TWO_FACTOR -> "Verifikasi dua langkah"
                            AdminStage.SETUP -> "Aktifkan 2FA"
                        },
                        fontSize = 20.sp,
                        fontWeight = FontWeight.SemiBold
                    )
                    Text(
                        when (state.stage) {
                            AdminStage.PASSWORD -> "Khusus staf cabang dan super admin"
                            AdminStage.TWO_FACTOR -> "Kode 6 digit dari Google Authenticator"
                            AdminStage.SETUP -> "Sekali saja, sebelum akun dipakai"
                        },
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }

            Spacer(Modifier.height(24.dp))

            when (state.stage) {
                AdminStage.PASSWORD -> PasswordStep(state, onLogin)
                AdminStage.TWO_FACTOR -> TwoFactorStep(state, onVerify, onRecovery, onStartOver)
                AdminStage.SETUP -> SetupStep(state, onConfirmSetup, onStartOver)
            }

            if (state.error != null) {
                Spacer(Modifier.height(14.dp))
                ErrorNote(state.error)
            }

            Spacer(Modifier.height(24.dp))

            SecurityNote()

            Spacer(Modifier.height(32.dp))
        }
    }
}

@Composable
private fun PasswordStep(
    state: AdminUiState,
    onLogin: (String, String) -> Unit
) {
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var showPassword by remember { mutableStateOf(false) }
    val focus = LocalFocusManager.current

    OutlinedTextField(
        value = email,
        onValueChange = { email = it.trim() },
        label = { Text("Email admin") },
        placeholder = { Text("nama@playbook.id") },
        singleLine = true,
        shape = RoundedCornerShape(10.dp),
        keyboardOptions = KeyboardOptions(
            keyboardType = KeyboardType.Email,
            imeAction = ImeAction.Next
        ),
        keyboardActions = KeyboardActions(onNext = { focus.moveFocus(FocusDirection.Down) }),
        modifier = Modifier.fillMaxWidth()
    )
    Spacer(Modifier.height(10.dp))
    OutlinedTextField(
        value = password,
        onValueChange = { password = it },
        label = { Text("Kata sandi") },
        singleLine = true,
        shape = RoundedCornerShape(10.dp),
        visualTransformation = if (showPassword) {
            VisualTransformation.None
        } else {
            PasswordVisualTransformation()
        },
        keyboardOptions = KeyboardOptions(
            keyboardType = KeyboardType.Password,
            imeAction = ImeAction.Done
        ),
        keyboardActions = KeyboardActions(
            onDone = { if (email.isNotBlank() && password.isNotBlank()) onLogin(email, password) }
        ),
        trailingIcon = {
            IconButton(onClick = { showPassword = !showPassword }) {
                Icon(
                    if (showPassword) Icons.Default.VisibilityOff else Icons.Default.Visibility,
                    contentDescription = if (showPassword) "Sembunyikan kata sandi" else "Tampilkan kata sandi",
                    tint = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        },
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(18.dp))

    PrimaryAction(
        text = "Lanjut",
        onClick = { onLogin(email, password) },
        enabled = email.isNotBlank() && password.isNotBlank(),
        loading = state.loading
    )

    Spacer(Modifier.height(10.dp))

    Text(
        "Langkah berikutnya meminta kode Google Authenticator.",
        fontSize = 11.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )
}

@Composable
private fun TwoFactorStep(
    state: AdminUiState,
    onVerify: (String) -> Unit,
    onRecovery: (String) -> Unit,
    onStartOver: () -> Unit
) {
    var code by remember { mutableStateOf("") }
    var useRecovery by remember { mutableStateOf(false) }
    var recoveryCode by remember { mutableStateOf("") }

    if (!useRecovery) {
        OutlinedTextField(
            value = code,
            onValueChange = { input -> code = input.filter { it.isDigit() }.take(6) },
            label = { Text("Kode authenticator") },
            placeholder = { Text("000000") },
            singleLine = true,
            shape = RoundedCornerShape(10.dp),
            textStyle = TextStyle(
                fontFamily = FontFamily.Monospace,
                fontSize = 20.sp,
                letterSpacing = 6.sp,
                fontWeight = FontWeight.Medium
            ),
            keyboardOptions = KeyboardOptions(
                keyboardType = KeyboardType.NumberPassword,
                imeAction = ImeAction.Done
            ),
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(Modifier.height(8.dp))
        Text(
            "Kode berganti tiap 30 detik. Pastikan jam ponsel otomatis.",
            fontSize = 11.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )

        Spacer(Modifier.height(16.dp))
        PrimaryAction(
            text = "Verifikasi",
            onClick = { onVerify(code) },
            enabled = code.length == 6,
            loading = state.loading
        )

        Spacer(Modifier.height(8.dp))
        TextButton(onClick = { useRecovery = true }) {
            Text("Ponsel hilang? Pakai kode pemulihan", fontSize = 12.sp)
        }
    } else {
        OutlinedTextField(
            value = recoveryCode,
            onValueChange = { recoveryCode = it.uppercase().take(9) },
            label = { Text("Kode pemulihan") },
            placeholder = { Text("ABCD-EFGH") },
            singleLine = true,
            shape = RoundedCornerShape(10.dp),
            textStyle = TextStyle(fontFamily = FontFamily.Monospace, fontSize = 16.sp),
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(Modifier.height(16.dp))
        PrimaryAction(
            text = "Pakai kode pemulihan",
            onClick = { onRecovery(recoveryCode) },
            enabled = recoveryCode.length >= 8,
            loading = state.loading
        )

        Spacer(Modifier.height(8.dp))
        TextButton(onClick = { useRecovery = false }) {
            Text("Kembali ke kode authenticator", fontSize = 12.sp)
        }
    }

    Spacer(Modifier.height(4.dp))
    TextButton(onClick = onStartOver) {
        Text("Mulai ulang login", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    }
}

@Composable
private fun SetupStep(
    state: AdminUiState,
    onConfirmSetup: (String) -> Unit,
    onStartOver: () -> Unit
) {
    var code by remember { mutableStateOf("") }

    Text(
        "Tambahkan kunci ini di aplikasi authenticator, lalu masukkan kode pertama yang muncul.",
        fontSize = 12.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )
    Spacer(Modifier.height(12.dp))

    SectionCard {
        Column(Modifier.padding(14.dp)) {
            Text(
                "Kunci manual",
                fontSize = 11.sp,
                fontWeight = FontWeight.Medium,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
            Spacer(Modifier.height(6.dp))
            Text(
                if (state.setupSecret.isBlank()) "Memuat kunci…" else state.setupSecret,
                fontSize = 15.sp,
                fontFamily = FontFamily.Monospace,
                fontWeight = FontWeight.Medium,
                modifier = Modifier.fillMaxWidth()
            )
        }
    }

    Spacer(Modifier.height(14.dp))
    OutlinedTextField(
        value = code,
        onValueChange = { input -> code = input.filter { it.isDigit() }.take(6) },
        label = { Text("Kode pertama") },
        placeholder = { Text("000000") },
        singleLine = true,
        shape = RoundedCornerShape(10.dp),
        textStyle = TextStyle(
            fontFamily = FontFamily.Monospace,
            fontSize = 20.sp,
            letterSpacing = 6.sp,
            fontWeight = FontWeight.Medium
        ),
        keyboardOptions = KeyboardOptions(
            keyboardType = KeyboardType.NumberPassword,
            imeAction = ImeAction.Done
        ),
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(16.dp))
    PrimaryAction(
        text = "Aktifkan & masuk",
        onClick = { onConfirmSetup(code) },
        enabled = code.length == 6 && state.setupSecret.isNotBlank(),
        loading = state.loading
    )

    Spacer(Modifier.height(4.dp))
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.Center) {
        TextButton(onClick = onStartOver) {
            Text("Mulai ulang login", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

@Composable
private fun ErrorNote(message: String) {
    Surface(
        color = MaterialTheme.colorScheme.errorContainer,
        shape = RoundedCornerShape(10.dp),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.error.copy(alpha = 0.25f)),
        modifier = Modifier.fillMaxWidth()
    ) {
        Row(Modifier.padding(horizontal = 12.dp, vertical = 10.dp), verticalAlignment = Alignment.CenterVertically) {
            Icon(
                Icons.Default.Lock,
                contentDescription = null,
                tint = MaterialTheme.colorScheme.error,
                modifier = Modifier.size(16.dp)
            )
            Text(
                message,
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.error,
                modifier = Modifier.padding(start = 8.dp)
            )
        }
    }
}

@Composable
private fun SecurityNote() {
    Surface(
        color = MaterialTheme.colorScheme.surfaceContainerLow,
        shape = RoundedCornerShape(10.dp),
        modifier = Modifier.fillMaxWidth()
    ) {
        Row(Modifier.padding(12.dp), verticalAlignment = Alignment.Top) {
            Icon(
                Icons.Default.Lock,
                contentDescription = null,
                tint = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.size(14.dp)
            )
            Text(
                "Akses ini tercatat di log aktivitas. Jangan bagikan kata sandi atau kode authenticator, " +
                    "dan selalu keluar setelah memakai perangkat bersama.",
                fontSize = 11.sp,
                lineHeight = 15.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(start = 8.dp),
                textAlign = TextAlign.Start
            )
        }
    }
}
