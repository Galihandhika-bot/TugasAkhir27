package com.example.ukomp.data.admin

import android.content.Context

/**
 * Booking admin: daftar, detail, dan aksi.
 *
 * Semua penolakan aturan bisnis dijawab server dengan 422 + `message`, jadi
 * pesan itu langsung dipakai di layar tanpa penerjemahan ulang.
 */
class AdminBookingRepository(context: Context) {

    private val api = AdminApiClient.create(context)

    fun list(
        status: String? = null,
        paymentStatus: String? = null,
        query: String? = null,
        page: Int = 1,
        done: (List<AdminBooking>, Int, Int, Int, String?) -> Unit
    ) {
        api.bookings(
            status = status?.takeIf { it.isNotBlank() },
            paymentStatus = paymentStatus?.takeIf { it.isNotBlank() },
            q = query?.takeIf { it.isNotBlank() },
            page = page
        ).deliverAdmin { response, error ->
            val paginated = response?.data

            when {
                error != null -> done(emptyList(), 1, 1, 0, error)
                // Tanpa respons sama sekali berarti permintaan tidak sampai ke server
                // (kegagalan koneksi tidak dilaporkan sebagai galat); jangan mengarang
                // pesan galat, cukup kembalikan daftar kosong tanpa pesan.
                paginated == null -> done(
                    emptyList(),
                    1,
                    1,
                    0,
                    if (response == null) null else response.message ?: "Respons server tidak valid."
                )
                else -> done(paginated.data, paginated.current_page, paginated.last_page, paginated.total, null)
            }
        }
    }

    fun detail(id: Int, done: (AdminBooking?, String?) -> Unit) {
        api.booking(id).deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message.takeIf { response?.data == null })
        }
    }

    fun updateStatus(id: Int, status: String, done: (AdminBooking?, String?, String?) -> Unit) {
        api.updateBookingStatus(id, AdminBookingStatusRequest(status)).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun updatePayment(id: Int, paymentStatus: String, paymentMethod: String, done: (AdminBooking?, String?, String?) -> Unit) {
        api.updateBookingPayment(id, AdminBookingPaymentRequest(paymentStatus, paymentMethod))
            .deliverAdmin { response, error ->
                done(response?.data, response?.message, error)
            }
    }

    fun cancel(id: Int, done: (AdminBooking?, String?, String?) -> Unit) {
        api.cancelBooking(id).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun resendReceipt(id: Int, done: (String?, String?) -> Unit) {
        api.resendBookingReceipt(id).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }

    /** B1: pindahkan jadwal booking (tanggal + jam mulai, durasi tetap). */
    fun reschedule(id: Int, date: String, startTime: String, done: (AdminBooking?, String?, String?) -> Unit) {
        api.rescheduleBooking(id, AdminBookingRescheduleRequest(date, startTime)).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    /** B2: kirim daftar F&B baru; `quantity = 0` menghapus item. */
    fun updateItems(id: Int, rows: List<AdminBookingItemRequest>, done: (AdminBooking?, String?, String?) -> Unit) {
        api.updateBookingItems(id, AdminBookingItemsRequest(rows)).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    /** Katalog F&B cabang aktif, dipakai dialog "Ubah F&B". */
    fun fnbItems(done: (List<AdminFnbItem>?, String?) -> Unit) {
        api.fnbItems().deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message?.takeIf { response?.data == null })
        }
    }

    /** B3: ruangan cabang aktif untuk form booking walk-in. */
    fun rooms(done: (List<AdminRoom>?, String?) -> Unit) {
        api.rooms(page = 1).deliverAdmin { response, error ->
            done(response?.data?.data, error ?: response?.message?.takeIf { response?.data == null })
        }
    }

    /** B3: kirim booking walk-in. */
    fun createWalkIn(body: AdminWalkInBookingRequest, done: (AdminBooking?, String?, String?) -> Unit) {
        api.storeWalkInBooking(body).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    companion object {
        /** Status yang boleh diminta admin, sesuai UpdateBookingStatusRequest. */
        val STATUS_OPTIONS = listOf(
            "pending" to "Menunggu",
            "confirmed" to "Dikonfirmasi",
            "completed" to "Selesai",
            "cancelled" to "Dibatalkan"
        )

        /** Metode pembayaran yang dikenal (kolom bebas, ini pilihan umum). */
        val PAYMENT_METHODS = listOf("cash", "cash_at_counter", "qris", "transfer")
    }
}
