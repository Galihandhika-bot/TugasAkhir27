package com.example.ukomp.data.admin

/**
 * Pengguna — docs/api-admin.md bagian 13.
 *
 * Admin cabang hanya boleh menyentuh akun pelanggan; peran/status diri sendiri
 * ditolak server (`422`) dan pesannya ditampilkan apa adanya di layar.
 */
class AdminUserRepository(context: android.content.Context) {

    private val api = AdminApiClient.create(context.applicationContext)

    fun list(query: String, done: (List<AdminUserSummary>?, String?) -> Unit) {
        api.users(q = query.trim().ifBlank { null }).deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message?.takeIf { response?.data == null })
        }
    }

    fun detail(id: Int, done: (AdminUserDetail?, String?) -> Unit) {
        api.user(id).deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message?.takeIf { response?.data == null })
        }
    }

    fun updateRole(id: Int, role: String, done: (AdminUserDetail?, String?, String?) -> Unit) {
        api.updateUserRole(id, AdminUserRoleRequest(role)).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun updateStatus(id: Int, status: String, done: (AdminUserDetail?, String?, String?) -> Unit) {
        api.updateUserStatus(id, AdminUserStatusRequest(status)).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun resetTwoFactor(id: Int, done: (String?, String?) -> Unit) {
        api.resetStaffTwoFactor(id).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }

    fun delete(id: Int, done: (String?, String?) -> Unit) {
        api.deleteUser(id).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }
}
