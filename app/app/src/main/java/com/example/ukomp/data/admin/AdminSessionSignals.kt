package com.example.ukomp.data.admin

import kotlinx.coroutines.flow.MutableSharedFlow
import kotlinx.coroutines.flow.SharedFlow
import kotlinx.coroutines.flow.asSharedFlow

/**
 * Sinyal "token admin ditolak server" (401).
 *
 * Token bisa mati kapan saja: logout dari perangkat lain, "keluar dari semua
 * perangkat", kedaluwarsa, atau akunnya dinonaktifkan. Dulu layar admin hanya
 * menampilkan kartu error "Sesi admin berakhir…" sehingga pengguna terjebak di
 * panel yang semua tombolnya gagal. Sinyal ini membuat `AdminApp` langsung
 * membersihkan sesi dan membuka layar login, tempat kode authenticator diminta.
 */
object AdminSessionSignals {

    private val _expired = MutableSharedFlow<Unit>(extraBufferCapacity = 1)

    val expired: SharedFlow<Unit> = _expired.asSharedFlow()

    fun notifyExpired() {
        _expired.tryEmit(Unit)
    }
}
