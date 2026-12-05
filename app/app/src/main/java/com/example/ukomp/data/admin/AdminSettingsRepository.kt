package com.example.ukomp.data.admin

/**
 * Pengaturan aplikasi (super admin) — docs/api-admin.md bagian 21.
 *
 * Server yang memvalidasi (nama usaha wajib, email harus benar) dan menyimpan
 * sebagai key/value; aplikasi hanya mengirim payload.
 */
class AdminSettingsRepository(context: android.content.Context) {

    private val api = AdminApiClient.create(context.applicationContext)

    fun load(done: (AdminAppSettings?, String?) -> Unit) {
        api.appSettings().deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message?.takeIf { response?.data == null })
        }
    }

    fun save(settings: AdminAppSettings, done: (AdminAppSettings?, String?, String?) -> Unit) {
        api.updateAppSettings(settings).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }
}
