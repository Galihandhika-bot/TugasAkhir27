package com.example.ukomp

/*
 * Satu tempat untuk format uang dan tanggal yang tampil di layar.
 *
 * Sebelumnya tiap berkas admin punya salinan `rupiah()` sendiri (9 salinan
 * dengan nama berbeda) dan tanggal admin ditulis "05-12-2026" sementara
 * pelanggan memakai "5 Des 2026". Sekarang semuanya memakai fungsi di sini
 * supaya hasilnya sama dengan web dan tidak berbeda antar layar.
 */

/**
 * "Rp1.500.000" — sama dengan web (`Rp{{ number_format($x, 0, ',', '.') }}`):
 * tanpa spasi setelah "Rp" dan titik sebagai pemisah ribuan, apa pun locale
 * perangkat.
 */
internal fun rupiah(value: Long): String =
    "Rp" + "%,d".format(java.util.Locale("id", "ID"), value).replace(',', '.')

internal fun rupiah(value: Int): String = rupiah(value.toLong())

/**
 * "2026-11-28" -> "28 Nov 2026" (sama dengan `format('d M Y')` di web).
 * Nilai kosong jadi "-", nilai yang bukan tanggal dikembalikan apa adanya.
 */
internal fun tanggalId(iso: String?): String {
    if (iso.isNullOrBlank()) return "-"
    val parsed = runCatching { java.text.SimpleDateFormat("yyyy-MM-dd", java.util.Locale.US).parse(iso) }
        .getOrNull() ?: return iso
    return java.text.SimpleDateFormat("d MMM yyyy", java.util.Locale("id", "ID")).format(parsed)
}

/**
 * ISO-8601 dari server ("2026-12-05T01:13:26+07:00") -> "5 Des 2026 01:13",
 * bentuk yang sama dengan `format('d M Y H:i')` di web.
 */
internal fun formatWaktu(iso: String?): String {
    if (iso.isNullOrBlank()) return "-"

    val m = Regex("^(\\d{4})-(\\d{2})-(\\d{2})[T ](\\d{2}):(\\d{2})").find(iso) ?: return iso
    val (tahun, bulan, hari, jam, menit) = m.destructured

    val parsed = runCatching {
        java.text.SimpleDateFormat("yyyy-MM-dd", java.util.Locale.US).parse("$tahun-$bulan-$hari")
    }.getOrNull() ?: return "$hari-$bulan-$tahun $jam:$menit"

    val tanggal = java.text.SimpleDateFormat("d MMM yyyy", java.util.Locale("id", "ID")).format(parsed)
    return "$tanggal $jam:$menit"
}
