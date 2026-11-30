package com.example.ukomp

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat

/**
 * Notifikasi lokal saat admin berhasil memindai tiket pelanggan.
 * Tidak memakai FCM: aplikasi mendeteksi perubahan status lewat sinkronisasi
 * berkala/latar, lalu menampilkan notifikasi di perangkat.
 */
object CheckInNotifier {

    private const val CHANNEL_ID = "playbook_checkin"
    private const val PREF_NOTIFIED = "notified_checkin_ids"
    private const val PREF_BASELINE = "checkin_baseline_done"

    fun ensureChannel(context: Context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val manager = context.getSystemService(NotificationManager::class.java) ?: return
        if (manager.getNotificationChannel(CHANNEL_ID) != null) return
        manager.createNotificationChannel(
            NotificationChannel(
                CHANNEL_ID,
                "Check-in tiket",
                NotificationManager.IMPORTANCE_HIGH,
            ).apply {
                description = "Pemberitahuan saat tiket berhasil dipindai admin."
                enableVibration(true)
            }
        )
    }

    /**
     * Bandingkan tiket yang sudah check-in dengan daftar yang pernah diberi tahu.
     * Sinkronisasi pertama hanya dijadikan patokan agar tiket lama tidak memicu notifikasi.
     */
    fun notifyNewCheckIns(context: Context, bookings: List<Booking>, userId: Int): List<Booking> {
        if (bookings.isEmpty()) return emptyList()
        ensureChannel(context)

        val prefs = context.getSharedPreferences("playbook_data", Context.MODE_PRIVATE)
        val notified = (prefs.getStringSet(PREF_NOTIFIED, emptySet()) ?: emptySet()).toMutableSet()
        val baselineKey = "${PREF_BASELINE}_$userId"
        val baselineDone = prefs.getBoolean(baselineKey, false)
        val toNotify = mutableListOf<Booking>()

        bookings.filter { it.checkedInAt != null }.forEach { booking ->
            if (notified.contains(booking.id)) return@forEach
            notified.add(booking.id)
            if (baselineDone) toNotify.add(booking)
        }

        prefs.edit()
            .putStringSet(PREF_NOTIFIED, notified)
            .putBoolean(baselineKey, true)
            .apply()

        toNotify.forEach { booking -> post(context, booking) }

        return toNotify
    }

    private fun post(context: Context, booking: Booking) {
        if (Build.VERSION.SDK_INT >= 33 &&
            context.checkSelfPermission(android.Manifest.permission.POST_NOTIFICATIONS) !=
            android.content.pm.PackageManager.PERMISSION_GRANTED
        ) {
            return
        }

        val openApp = PendingIntent.getActivity(
            context,
            booking.id.hashCode(),
            Intent(context, MainActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP
            },
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )

        val text = buildString {
            append("Tiket ${booking.id} berhasil dipindai admin.")
            if (booking.room.isNotBlank()) append(" Room ${booking.room}.")
            append(" Selamat bermain!")
        }

        val notification = NotificationCompat.Builder(context, CHANNEL_ID)
            .setSmallIcon(R.drawable.ic_launcher_foreground)
            .setContentTitle("Check-in berhasil")
            .setContentText(text)
            .setStyle(NotificationCompat.BigTextStyle().bigText(text))
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setAutoCancel(true)
            .setContentIntent(openApp)
            .build()

        runCatching {
            NotificationManagerCompat.from(context).notify(booking.id.hashCode(), notification)
        }
    }
}
