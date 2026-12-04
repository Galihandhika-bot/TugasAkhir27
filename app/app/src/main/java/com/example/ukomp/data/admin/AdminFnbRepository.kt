package com.example.ukomp.data.admin

/**
 * F&B — docs/api-admin.md bagian 9.
 *
 * Kategori F&B dan item dikelola bersama di satu repository karena layar F&B
 * memakai keduanya (filter item per kategori). Tanpa foto.
 */
class AdminFnbRepository(context: android.content.Context) {

    private val api = AdminApiClient.create(context.applicationContext)

    fun categories(done: (List<AdminFnbCategory>?, String?) -> Unit) {
        api.fnbCategories().deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message.takeIf { response?.data == null })
        }
    }

    fun createCategory(request: AdminFnbCategoryRequest, done: (AdminFnbCategory?, String?, String?) -> Unit) {
        api.storeFnbCategory(request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun updateCategory(
        id: Int,
        request: AdminFnbCategoryRequest,
        done: (AdminFnbCategory?, String?, String?) -> Unit
    ) {
        api.updateFnbCategory(id, request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    /** Hapus kategori = nonaktifkan kategori + itemnya (server yang memutuskan). */
    fun deleteCategory(id: Int, done: (AdminFnbCategory?, String?, String?) -> Unit) {
        api.deleteFnbCategory(id).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun items(done: (List<AdminFnbItem>?, String?) -> Unit) {
        api.fnbItems().deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message.takeIf { response?.data == null })
        }
    }

    fun createItem(request: AdminFnbItemRequest, done: (AdminFnbItem?, String?, String?) -> Unit) {
        api.storeFnbItem(request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun updateItem(id: Int, request: AdminFnbItemRequest, done: (AdminFnbItem?, String?, String?) -> Unit) {
        api.updateFnbItem(id, request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun deleteItem(id: Int, done: (AdminFnbItem?, String?, String?) -> Unit) {
        api.deleteFnbItem(id).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }
}
