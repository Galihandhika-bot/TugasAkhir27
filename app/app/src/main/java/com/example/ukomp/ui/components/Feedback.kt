package com.example.ukomp.ui.components

import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.remember
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.Modifier

/**
 * Satu titik umpan balik untuk seluruh aplikasi.
 *
 * Sebelumnya tiap layar menampilkan pesan dengan caranya sendiri (kotak inline,
 * dialog, atau tidak sama sekali). Sekarang kerangka aplikasi memiliki satu
 * [SnackbarHostState]; layar cukup memanggil [showMessage] lewat CompositionLocal.
 */
val LocalMessageHost = staticCompositionLocalOf<SnackbarHostState?> { null }

/** Tampilkan pesan singkat di bawah layar; aman dipanggil walau host belum ada. */
suspend fun SnackbarHostState?.showMessage(text: String) {
    this ?: return
    currentSnackbarData?.dismiss()
    showSnackbar(text)
}

@Composable
fun AppSnackbarHost(hostState: SnackbarHostState, modifier: Modifier = Modifier) {
    SnackbarHost(hostState = hostState, modifier = modifier)
}

/** Tampilkan pesan sekali setiap kali [message] berubah dari null/kosong. */
@Composable
fun MessageEffect(message: String?, host: SnackbarHostState?, onShown: () -> Unit = {}) {
    if (message.isNullOrBlank()) return
    LaunchedEffect(message) {
        host?.currentSnackbarData?.dismiss()
        host?.showSnackbar(message)
        onShown()
    }
}

@Composable
fun rememberMessageHost(): SnackbarHostState = remember { SnackbarHostState() }
