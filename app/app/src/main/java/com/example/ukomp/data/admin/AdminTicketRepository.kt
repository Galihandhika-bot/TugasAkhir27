package com.example.ukomp.data.admin

import android.content.Context

/**
 * Tiket admin: daftar, detail, check-out.
 *
 * Check-out memakai endpoint web yang sama, jadi aturan "harus sudah check-in"
 * dan "tidak boleh dua kali" tetap dijaga server.
 */
class AdminTicketRepository(context: Context) {

    private val api = AdminApiClient.create(context)

    fun list(
        stage: String? = null,
        status: String? = null,
        query: String? = null,
        dateFrom: String? = null,
        dateTo: String? = null,
        page: Int = 1,
        done: (List<AdminTicket>, Int, Int, Int, String?) -> Unit
    ) {
        api.tickets(
            stage = stage?.takeIf { it.isNotBlank() },
            status = status?.takeIf { it.isNotBlank() },
            q = query?.takeIf { it.isNotBlank() },
            dateFrom = dateFrom?.takeIf { it.isNotBlank() },
            dateTo = dateTo?.takeIf { it.isNotBlank() },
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

    fun detail(id: Int, done: (AdminTicket?, String?) -> Unit) {
        api.ticket(id).deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message.takeIf { response?.data == null })
        }
    }

    /** Check-out menjawab pesan sukses; detail dimuat ulang oleh pemanggil. */
    fun checkOut(id: Int, done: (String?, String?) -> Unit) {
        api.checkOutTicket(id).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }
}
