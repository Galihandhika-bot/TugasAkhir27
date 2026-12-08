package com.example.ukomp

import com.example.ukomp.data.admin.isNetworkProblem
import com.example.ukomp.data.admin.keepLoaded
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test
import java.net.ConnectException
import java.net.SocketTimeoutException
import java.net.UnknownHostException

/**
 * Perilaku data saat jaringan putus (lihat `AdminHttp.deliverAdmin`).
 *
 * Layar admin tidak lagi menampilkan pesan "tidak bisa terhubung ke server":
 * permintaan baca yang gagal karena koneksi selesai tanpa galat, dan daftar yang
 * sudah tampil harus tetap utuh.
 */
class AdminNetworkErrorTest {

    @Test
    fun `kegagalan koneksi dikenali sebagai masalah jaringan`() {
        assertTrue(ConnectException("refused").isNetworkProblem())
        assertTrue(SocketTimeoutException("timeout").isNetworkProblem())
        assertTrue(UnknownHostException("unknown").isNetworkProblem())
        assertTrue(java.io.IOException("putus").isNetworkProblem())
    }

    @Test
    fun `galat lain bukan masalah jaringan`() {
        assertFalse(IllegalStateException("bug").isNetworkProblem())
    }

    @Test
    fun `daftar lama dipertahankan saat muat ulang tanpa pesan galat`() {
        val cached = listOf("Room A", "Room B")

        assertEquals(cached, keepLoaded(cached, emptyList(), error = null))
    }

    @Test
    fun `daftar baru dipakai bila server mengirim data`() {
        val cached = listOf("Room A")
        val fresh = listOf("Room C")

        assertEquals(fresh, keepLoaded(cached, fresh, error = null))
    }

    @Test
    fun `daftar dikosongkan bila memang ada galat yang perlu ditampilkan`() {
        assertEquals(emptyList<String>(), keepLoaded(listOf("Room A"), emptyList(), error = "Gagal memuat."))
    }

    @Test
    fun `layar kosong tetap kosong tanpa galat`() {
        val empty = emptyList<String>()

        assertEquals(empty, keepLoaded(empty, emptyList(), error = null))
    }
}
