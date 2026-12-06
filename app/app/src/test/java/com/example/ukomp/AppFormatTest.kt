package com.example.ukomp

import org.junit.Assert.assertEquals
import org.junit.Test

/**
 * M13: format uang dan tanggal dipakai bersama oleh layar pelanggan dan admin,
 * jadi bentuknya dikunci di sini supaya tidak berbeda lagi antar layar.
 */
class AppFormatTest {

    @Test
    fun rupiah_pakai_titik_dan_tanpa_spasi_sama_seperti_web() {
        assertEquals("Rp0", rupiah(0))
        assertEquals("Rp22.000", rupiah(22_000))
        assertEquals("Rp1.500.000", rupiah(1_500_000L))
    }

    @Test
    fun tanggal_iso_jadi_bulan_singkat_indonesia() {
        assertEquals("7 Des 2026", tanggalId("2026-12-07"))
        assertEquals("1 Nov 2026", tanggalId("2026-11-01"))
    }

    @Test
    fun tanggal_kosong_jadi_strip_dan_teks_lain_apa_adanya() {
        assertEquals("-", tanggalId(null))
        assertEquals("-", tanggalId("  "))
        assertEquals("1 Desember 2026", tanggalId("1 Desember 2026"))
    }

    @Test
    fun waktu_iso_jadi_tanggal_jam_seperti_web() {
        assertEquals("5 Des 2026 01:13", formatWaktu("2026-12-05T01:13:26+07:00"))
        assertEquals("5 Des 2026 01:13", formatWaktu("2026-12-05 01:13:26"))
        assertEquals("-", formatWaktu(null))
    }
}
