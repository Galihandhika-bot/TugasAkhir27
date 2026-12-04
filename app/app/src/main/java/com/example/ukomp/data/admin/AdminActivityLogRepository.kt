package com.example.ukomp.data.admin

/**
 * Log aktivitas — docs/api-admin.md bagian 14.
 *
 * Hanya admin & super admin; daftar dibatasi cabang aktif di server.
 */
class AdminActivityLogRepository(context: android.content.Context) {

    private val api = AdminApiClient.create(context.applicationContext)

    fun list(
        action: String?,
        date: String?,
        query: String?,
        page: Int,
        done: (AdminActivityLogsData?, List<String>?, String?) -> Unit
    ) {
        api.activityLogs(
            action = action,
            date = date?.takeIf { it.length == 10 },
            q = query?.trim()?.ifBlank { null },
            page = page
        ).deliverAdmin { response, error ->
            done(
                response?.data,
                response?.actions,
                error ?: response?.message?.takeIf { response?.data == null }
            )
        }
    }
}
