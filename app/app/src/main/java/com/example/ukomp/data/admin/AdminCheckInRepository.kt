package com.example.ukomp.data.admin

import android.content.Context

/**
 * Aksi check-in / scan tiket. Setiap fungsi memanggil balik dengan
 * (booking, pesan sukses, pesan error) — salah satu pesan selalu null.
 *
 * Alur dan pesan mengikuti halaman Check-in web (`Admin\CheckInController`)
 * supaya admin di HP dan di browser melihat perilaku yang sama.
 */
class AdminCheckInRepository(context: Context) {

    private val api = AdminApiClient.create(context)

    fun lookup(code: String, done: (AdminCheckInBooking?, String?) -> Unit) {
        api.lookupCheckIn(AdminCheckInLookupRequest(normalize(code)))
            .deliverAdmin { response, error ->
                val booking = response?.booking

                when {
                    error != null -> done(null, error)
                    booking == null -> done(null, response?.message ?: "Booking tidak ditemukan.")
                    else -> done(booking, null)
                }
            }
    }

    fun checkIn(
        bookingId: Int,
        allowUnpaid: Boolean = false,
        done: (AdminCheckInBooking?, String?, String?) -> Unit
    ) {
        api.checkIn(bookingId, AdminCheckInActionRequest(allowUnpaid))
            .deliverAdmin { response, error ->
                done(response?.booking, response?.message, error)
            }
    }

    fun allowScan(bookingId: Int, done: (String?, String?) -> Unit) {
        api.allowScan(bookingId)
            .deliverAdmin { response, error -> done(response?.message, error) }
    }

    fun revokeScan(bookingId: Int, done: (String?, String?) -> Unit) {
        api.revokeScan(bookingId)
            .deliverAdmin { response, error -> done(response?.message, error) }
    }

    /** Ruangan yang sedang berjalan: sudah check-in, belum check-out (query sama dengan web). */
    fun running(done: (List<AdminRunningBooking>) -> Unit) {
        api.runningCheckIn().deliverAdmin { response, _ ->
            done(response?.data.orEmpty())
        }
    }

    /**
     * Booking yang menunggu scan (belum check-in) sebagai pintasan input manual.
     * Memakai endpoint yang sama dengan halaman web, jadi booking yang baru lunas
     * dan belum punya baris tiket tetap ikut tampil.
     */
    fun waiting(done: (List<AdminReadyBooking>) -> Unit) {
        api.readyCheckIn().deliverAdmin { response, _ ->
            done(response?.data.orEmpty())
        }
    }

    fun checkOut(ticketId: Int, done: (String?, String?) -> Unit) {
        api.checkOutTicket(ticketId).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }

    /**
     * QR tiket berisi "BOOKPLAY:XXXX". Admin juga boleh mengetik kode tanpa
     * prefix, jadi prefix dibuang sebelum dikirim — sama dengan normalizeCode
     * di CheckInController.
     */
    private fun normalize(code: String): String {
        val trimmed = code.trim()
        val withoutPrefix = if (trimmed.startsWith("BOOKPLAY:", ignoreCase = true)) {
            trimmed.substring("BOOKPLAY:".length).trim()
        } else {
            trimmed
        }

        return withoutPrefix.uppercase()
    }
}
