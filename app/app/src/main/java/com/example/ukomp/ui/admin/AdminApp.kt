package com.example.ukomp.ui.admin

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Card
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.example.ukomp.data.admin.AdminSessionSignals

/**
 * Titik masuk mode admin. Dipanggil dari halaman login pelanggan.
 * `onClose` mengembalikan pengguna ke aplikasi pelanggan tanpa logout.
 */
@Composable
fun AdminApp(
    onClose: () -> Unit,
    vm: AdminViewModel = viewModel()
) {
    val state by vm.state.collectAsState()

    // Token ditolak server di layar mana pun → kembali ke login dengan pesan jelas.
    LaunchedEffect(Unit) {
        AdminSessionSignals.expired.collect { vm.sessionExpired() }
    }

    val session = state.session

    if (session != null) {
        AdminShell(session = session, onLogout = vm::logout, onLogoutAll = vm::logoutAll, onClose = onClose)
    } else {
        AdminLoginScreen(
            state = state,
            onLogin = vm::login,
            onVerify = vm::verifyCode,
            onConfirmSetup = vm::confirmSetup,
            onRecovery = vm::useRecoveryCode,
            onStartOver = vm::startOver,
            onClose = onClose
        )
    }

    if (state.recoveryCodes.isNotEmpty()) {
        AlertDialog(
            onDismissRequest = vm::dismissRecoveryCodes,
            title = { Text("Simpan kode pemulihan") },
            text = {
                Column(Modifier.verticalScroll(rememberScrollState())) {
                    Text(
                        "Kode ini hanya ditampilkan sekali. Pakai jika ponsel hilang.",
                        fontSize = 13.sp
                    )
                    Spacer(Modifier.height(12.dp))
                    Card {
                        Column(Modifier.padding(12.dp)) {
                            state.recoveryCodes.forEach { code ->
                                Text(
                                    code,
                                    fontFamily = FontFamily.Monospace,
                                    fontSize = 14.sp,
                                    color = MaterialTheme.colorScheme.onSurface
                                )
                            }
                        }
                    }
                }
            },
            confirmButton = {
                TextButton(onClick = vm::dismissRecoveryCodes) { Text("Sudah saya simpan") }
            }
        )
    }
}
