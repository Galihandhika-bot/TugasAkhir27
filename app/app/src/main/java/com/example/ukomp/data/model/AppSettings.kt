package com.example.ukomp.data.model

/**
 * Pengaturan aplikasi dari `GET /api/v1/app-settings` (publik).
 *
 * Dipakai halaman "Tentang PlayBook" di Profil: nama usaha, kontak CS, dan teks
 * kebijakan. Semua field nullable supaya aplikasi tetap jalan bila server lama
 * belum mengirim salah satu kunci.
 */
data class AppSettings(
    val business_name: String? = null,
    val contact_phone: String? = null,
    val contact_email: String? = null,
    val cancellation_policy: String? = null,
    val checkin_policy: String? = null
)
