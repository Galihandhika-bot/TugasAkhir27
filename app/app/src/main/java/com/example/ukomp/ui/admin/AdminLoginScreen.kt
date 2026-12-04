package com.example.ukomp.ui.admin

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp

/**
 * Login admin dua langkah: kata sandi, lalu kode Google Authenticator.
 * Akun yang belum mengaktifkan TOTP diarahkan ke layar aktivasi.
 */
@OptIn(ExperimentalMaterial3Api::class)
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
    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Admin BookPlay", fontWeight = FontWeight.SemiBold) },
                navigationIcon = {
                    IconButton(onClick = onClose) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Kembali")
                    }
                }
            )
        }
    ) { padding ->
        Column(
            Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 20.dp, vertical = 16.dp)
        ) {
            when (state.stage) {
                AdminStage.PASSWORD -> PasswordStep(state, onLogin)
                AdminStage.TWO_FACTOR -> TwoFactorStep(state, onVerify, onRecovery, onStartOver)
                AdminStage.SETUP -> SetupStep(state, onConfirmSetup, onStartOver)
            }

            if (state.error != null) {
                Spacer(Modifier.height(12.dp))
                Text(
                    state.error,
                    color = MaterialTheme.colorScheme.error,
                    fontSize = 13.sp
                )
            }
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

    Text("Masuk sebagai admin", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
    Spacer(Modifier.height(6.dp))
    Text(
        "Gunakan akun admin cabang atau super admin. Setelah kata sandi, kamu akan diminta kode Google Authenticator.",
        fontSize = 13.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )
    Spacer(Modifier.height(20.dp))

    OutlinedTextField(
        value = email,
        onValueChange = { email = it.trim() },
        label = { Text("Email admin") },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
        modifier = Modifier.fillMaxWidth()
    )
    Spacer(Modifier.height(10.dp))
    OutlinedTextField(
        value = password,
        onValueChange = { password = it },
        label = { Text("Kata sandi") },
        singleLine = true,
        visualTransformation = PasswordVisualTransformation(),
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
        modifier = Modifier.fillMaxWidth()
    )
    Spacer(Modifier.height(20.dp))

    Button(
        onClick = { onLogin(email, password) },
        enabled = !state.loading && email.isNotBlank() && password.isNotBlank(),
        modifier = Modifier.fillMaxWidth().height(48.dp)
    ) {
        if (state.loading) {
            CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
        } else {
            Text("Lanjut", fontWeight = FontWeight.SemiBold)
        }
    }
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

    Text("Kode Google Authenticator", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
    Spacer(Modifier.height(6.dp))
    Text(
        "Buka aplikasi authenticator dan masukkan 6 digit yang tampil.",
        fontSize = 13.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )
    Spacer(Modifier.height(20.dp))

    if (!useRecovery) {
        OutlinedTextField(
            value = code,
            onValueChange = { input -> code = input.filter { it.isDigit() }.take(6) },
            label = { Text("6 digit kode") },
            singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.NumberPassword),
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(Modifier.height(16.dp))
        Button(
            onClick = { onVerify(code) },
            enabled = !state.loading && code.length == 6,
            modifier = Modifier.fillMaxWidth().height(48.dp)
        ) {
            if (state.loading) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
            } else {
                Text("Verifikasi", fontWeight = FontWeight.SemiBold)
            }
        }
        TextButton(onClick = { useRecovery = true }) {
            Text("Ponsel hilang? Pakai kode pemulihan", fontSize = 13.sp)
        }
    } else {
        OutlinedTextField(
            value = recoveryCode,
            onValueChange = { recoveryCode = it.uppercase().take(9) },
            label = { Text("Kode pemulihan (ABCD-EFGH)") },
            singleLine = true,
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(Modifier.height(16.dp))
        Button(
            onClick = { onRecovery(recoveryCode) },
            enabled = !state.loading && recoveryCode.length >= 8,
            modifier = Modifier.fillMaxWidth().height(48.dp)
        ) {
            if (state.loading) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
            } else {
                Text("Pakai kode pemulihan", fontWeight = FontWeight.SemiBold)
            }
        }
        TextButton(onClick = { useRecovery = false }) {
            Text("Kembali ke kode authenticator", fontSize = 13.sp)
        }
    }

    TextButton(onClick = onStartOver) {
        Text("Mulai ulang login", fontSize = 13.sp)
    }
}

@Composable
private fun SetupStep(
    state: AdminUiState,
    onConfirmSetup: (String) -> Unit,
    onStartOver: () -> Unit
) {
    var code by remember { mutableStateOf("") }

    Text("Aktifkan Google Authenticator", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
    Spacer(Modifier.height(6.dp))
    Text(
        "Akun ini belum punya 2FA. Tambahkan kunci berikut di aplikasi authenticator, lalu masukkan kode pertama.",
        fontSize = 13.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )
    Spacer(Modifier.height(16.dp))

    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(16.dp)) {
            Text("Kunci manual", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Spacer(Modifier.height(6.dp))
            Text(
                if (state.setupSecret.isBlank()) "Memuat kunci…" else state.setupSecret,
                fontSize = 18.sp,
                fontWeight = FontWeight.SemiBold,
                textAlign = TextAlign.Start,
                modifier = Modifier.fillMaxWidth()
            )
        }
    }

    Spacer(Modifier.height(16.dp))
    OutlinedTextField(
        value = code,
        onValueChange = { input -> code = input.filter { it.isDigit() }.take(6) },
        label = { Text("Kode pertama dari authenticator") },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.NumberPassword),
        modifier = Modifier.fillMaxWidth()
    )
    Spacer(Modifier.height(16.dp))
    Button(
        onClick = { onConfirmSetup(code) },
        enabled = !state.loading && code.length == 6 && state.setupSecret.isNotBlank(),
        modifier = Modifier.fillMaxWidth().height(48.dp)
    ) {
        if (state.loading) {
            CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
        } else {
            Text("Aktifkan & masuk", fontWeight = FontWeight.SemiBold)
        }
    }
    Spacer(Modifier.height(6.dp))
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.Center) {
        TextButton(onClick = onStartOver) {
            Text("Mulai ulang login", fontSize = 13.sp)
        }
    }
}
