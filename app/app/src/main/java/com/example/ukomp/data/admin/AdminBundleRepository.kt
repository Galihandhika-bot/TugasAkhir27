package com.example.ukomp.data.admin

/**
 * Bundling — docs/api-admin.md bagian 10.
 *
 * Tipe room diturunkan server dari kategori room, jadi aplikasi hanya mengirim
 * `room_category_id`. Item F&B dikirim lewat `fnb_items` dan disinkronkan server
 * (`BundleActions`) — aturan yang sama dengan web.
 */
class AdminBundleRepository(context: android.content.Context) {

    private val api = AdminApiClient.create(context.applicationContext)

    fun list(done: (List<AdminBundle>?, String?) -> Unit) {
        api.bundles().deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message.takeIf { response?.data == null })
        }
    }

    fun detail(id: Int, done: (AdminBundle?, String?) -> Unit) {
        api.bundle(id).deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message.takeIf { response?.data == null })
        }
    }

    fun create(request: AdminBundleRequest, done: (AdminBundle?, String?, String?) -> Unit) {
        api.storeBundle(request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun update(id: Int, request: AdminBundleRequest, done: (AdminBundle?, String?, String?) -> Unit) {
        api.updateBundle(id, request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun delete(id: Int, done: (AdminBundle?, String?, String?) -> Unit) {
        api.deleteBundle(id).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }
}
