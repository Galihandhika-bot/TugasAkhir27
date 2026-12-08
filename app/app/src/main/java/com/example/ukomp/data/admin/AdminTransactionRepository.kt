package com.example.ukomp.data.admin

import android.content.Context

/**
 * Transaksi admin: daftar, detail, dan ubah status pembayaran.
 *
 * Efek samping status `paid` (booking confirmed, tiket paid) dijalankan server
 * lewat TransactionActions yang sama dengan web admin.
 */
class AdminTransactionRepository(context: Context) {

    private val api = AdminApiClient.create(context)

    fun list(
        paymentStatus: String? = null,
        paymentMethod: String? = null,
        dateFrom: String? = null,
        dateTo: String? = null,
        query: String? = null,
        page: Int = 1,
        done: (List<AdminTransaction>, Int, Int, Int, String?) -> Unit
    ) {
        api.transactions(
            paymentStatus = paymentStatus?.takeIf { it.isNotBlank() },
            paymentMethod = paymentMethod?.takeIf { it.isNotBlank() },
            dateFrom = dateFrom?.takeIf { it.isNotBlank() },
            dateTo = dateTo?.takeIf { it.isNotBlank() },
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

    fun detail(id: Int, done: (AdminTransaction?, String?) -> Unit) {
        api.transaction(id).deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message.takeIf { response?.data == null })
        }
    }

    fun updateStatus(
        id: Int,
        paymentStatus: String,
        paymentMethod: String,
        done: (AdminTransaction?, String?, String?) -> Unit
    ) {
        api.updateTransactionStatus(id, AdminTransactionStatusRequest(paymentStatus, paymentMethod))
            .deliverAdmin { response, error ->
                done(response?.data, response?.message, error)
            }
    }
}
