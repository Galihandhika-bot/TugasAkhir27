package com.example.ukomp.ui.admin

/**
 * Format waktu untuk layar admin.
 *
 * Server mengirim timestamp ISO-8601 (`2026-12-05T01:13:26+07:00`). Menampilkan
 * string mentah membuat kartu tiket/booking sulit dibaca dan berbeda dari baris
 * tanggal lain yang sudah memakai format Indonesia, jadi dirapikan di sini tanpa
 * menambah dependensi `java.time` (minSdk proyek belum memakai desugaring).
 */
internal fun formatWaktu(iso: String?): String {
    if (iso.isNullOrBlank()) return "-"

    val m = Regex("^(\\d{4})-(\\d{2})-(\\d{2})[T ](\\d{2}):(\\d{2})").find(iso) ?: return iso
    val (tahun, bulan, hari, jam, menit) = m.destructured

    return "$hari-$bulan-$tahun $jam:$menit"
}
