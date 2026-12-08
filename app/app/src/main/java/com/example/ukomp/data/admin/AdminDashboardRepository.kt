package com.example.ukomp.data.admin

import android.content.Context

/**
 * Ringkasan dashboard admin. Satu panggilan, satu payload — angka dihitung
 * server (App\Services\DashboardSummary) supaya sama dengan web admin.
 */
class AdminDashboardRepository(context: Context) {

    private val api = AdminApiClient.create(context)

    /**
     * @param date `YYYY-MM-DD`, null = hari ini.
     * @param branchId hanya dihormati server bila pemanggil super admin.
     */
    fun load(date: String? = null, branchId: Int? = null, done: (AdminDashboardData?, String?) -> Unit) {
        api.dashboardSummary(date = date, branchId = branchId)
            .deliverAdmin { response, error ->
                when {
                    error != null -> done(null, error)
                    response?.data == null -> done(
                        null,
                        // Tanpa respons = koneksi gagal; tidak perlu pesan galat.
                        if (response == null) null else response.message ?: "Respons server tidak valid."
                    )
                    else -> done(response.data, null)
                }
            }
    }
}
