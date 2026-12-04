package com.example.ukomp.data.admin

/**
 * Kategori ruangan + fasilitas — docs/api-admin.md bagian 8.
 *
 * Kategori global (tidak per cabang); fasilitas selalu milik satu kategori dan
 * bisa diurutkan. Hapus kategori = nonaktifkan, bukan delete.
 */
class AdminRoomCategoryRepository(context: android.content.Context) {

    private val api = AdminApiClient.create(context.applicationContext)

    fun list(done: (List<AdminRoomCategory>?, String?) -> Unit) {
        api.roomCategories().deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message.takeIf { response?.data == null })
        }
    }

    fun create(request: AdminRoomCategoryRequest, done: (AdminRoomCategory?, String?, String?) -> Unit) {
        api.storeRoomCategory(request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun update(id: Int, request: AdminRoomCategoryRequest, done: (AdminRoomCategory?, String?, String?) -> Unit) {
        api.updateRoomCategory(id, request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun delete(id: Int, done: (AdminRoomCategory?, String?, String?) -> Unit) {
        api.deleteRoomCategory(id).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun facilities(categoryId: Int, done: (List<AdminRoomFacility>?, String?) -> Unit) {
        api.roomFacilities(categoryId).deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message.takeIf { response?.data == null })
        }
    }

    fun createFacility(categoryId: Int, request: AdminRoomFacilityRequest, done: (String?, String?) -> Unit) {
        api.storeRoomFacility(categoryId, request).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }

    fun updateFacility(
        categoryId: Int,
        facilityId: Int,
        request: AdminRoomFacilityRequest,
        done: (String?, String?) -> Unit
    ) {
        api.updateRoomFacility(categoryId, facilityId, request).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }

    fun deleteFacility(categoryId: Int, facilityId: Int, done: (String?, String?) -> Unit) {
        api.deleteRoomFacility(categoryId, facilityId).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }

    fun reorderFacilities(categoryId: Int, order: List<Int>, done: (String?, String?) -> Unit) {
        api.reorderRoomFacilities(categoryId, AdminFacilityReorderRequest(order)).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }
}
