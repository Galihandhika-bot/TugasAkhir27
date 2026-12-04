package com.example.ukomp.data.admin

/**
 * Jam operasional — docs/api-admin.md bagian 11.
 *
 * Server menolak hari duplikat dan menghapus jam saat hari ditutup; aplikasi
 * tidak menduplikasi aturan itu, hanya mengirim payload.
 */
class AdminOperatingHourRepository(context: android.content.Context) {

    private val api = AdminApiClient.create(context.applicationContext)

    fun list(done: (List<AdminOperatingHour>?, List<String>?, String?) -> Unit) {
        api.operatingHours().deliverAdmin { response, error ->
            done(
                response?.data,
                response?.day_names,
                error ?: response?.message?.takeIf { response?.data == null }
            )
        }
    }

    fun create(request: AdminOperatingHourRequest, done: (AdminOperatingHour?, String?, String?) -> Unit) {
        api.storeOperatingHour(request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun update(id: Int, request: AdminOperatingHourRequest, done: (AdminOperatingHour?, String?, String?) -> Unit) {
        api.updateOperatingHour(id, request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun delete(id: Int, done: (String?, String?) -> Unit) {
        api.deleteOperatingHour(id).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }
}
