package com.example.ukomp.ui.theme

import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.sp

/**
 * Skala teks yang benar-benar dipakai layar.
 *
 * `Typography` Material3 tetap ada untuk komponen bawaan, tetapi 90% layar
 * menulis `fontSize = 12.sp` langsung sehingga ukuran antar layar melenceng
 * (10, 11, 13, 14 sp bercampur untuk peran yang sama). Peran di bawah adalah
 * satu-satunya sumber ukuran untuk komponen bersama dan layar baru.
 *
 * Aturan yang dipakai:
 * - 22sp untuk angka utama, 18sp untuk angka kartu,
 * - 13sp untuk judul baris/judul kartu, 12sp untuk isi,
 * - 11sp sebagai teks terkecil (10sp tidak lagi dipakai: terlalu kecil di HP),
 * - semua memakai `lineHeight` supaya baris dua-baris tidak menempel.
 */
object AppText {
    val screenTitle = TextStyle(fontSize = 20.sp, lineHeight = 26.sp, fontWeight = FontWeight.SemiBold)

    val sectionTitle = TextStyle(
        fontSize = 13.sp,
        lineHeight = 18.sp,
        fontWeight = FontWeight.SemiBold,
        letterSpacing = 0.2.sp
    )

    val sectionSubtitle = TextStyle(fontSize = 11.sp, lineHeight = 15.sp)

    val rowTitle = TextStyle(fontSize = 13.sp, lineHeight = 18.sp, fontWeight = FontWeight.Medium)

    val rowSubtitle = TextStyle(fontSize = 11.sp, lineHeight = 15.sp)

    val body = TextStyle(fontSize = 13.sp, lineHeight = 19.sp)

    val bodySmall = TextStyle(fontSize = 12.sp, lineHeight = 17.sp)

    val caption = TextStyle(fontSize = 11.sp, lineHeight = 15.sp)

    val value = TextStyle(fontSize = 22.sp, lineHeight = 28.sp, fontWeight = FontWeight.SemiBold)

    val valueSmall = TextStyle(fontSize = 18.sp, lineHeight = 24.sp, fontWeight = FontWeight.SemiBold)

    val pill = TextStyle(fontSize = 11.sp, lineHeight = 14.sp, fontWeight = FontWeight.Medium)

    val link = TextStyle(fontSize = 12.sp, lineHeight = 16.sp, fontWeight = FontWeight.Medium)
}

/** Ukuran ikon baku, supaya satu layar tidak memakai 14/15/17/19dp bercampur. */
object AppIcon {
    /** Ikon di dalam teks/label kecil. */
    val sm = androidx.compose.ui.unit.Dp(16f)

    /** Ikon baris menu dan aksi sekunder. */
    val md = androidx.compose.ui.unit.Dp(20f)

    /** Ikon navigasi dan aksi utama. */
    val lg = androidx.compose.ui.unit.Dp(24f)
}
