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

    fun create(
        name: String,
        email: String,
        role: String,
        branchId: Int?,
        done: (AdminUserDetail?, String?, String?, String?) -> Unit
    ) {
        api.storeStaff(AdminStaffRequest(name, email, role, branchId)).deliverAdmin { response, error ->
            // Response JSON berisi data user + temporary_password (tanpa `success`);
            // deliverAdmin menganggap body tanpa `success` sebagai sukses jika HTTP 2xx.
            val user = response?.data
            done(user, response?.temporary_password, response?.message, error)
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

    /**
     * Ubah peran/cabang staf admin (`PATCH /admin/staff/{user}`); super admin saja.
     * Perubahan yang menyentuh peran super admin wajib menyertakan kata sandi +
     * kode 2FA karena server memperlakukannya sebagai login ulang.
     */
    fun updateStaff(
        id: Int,
        role: String,
        branchId: Int?,
        password: String? = null,
        code: String? = null,
        done: (AdminUserDetail?, String?, String?) -> Unit
    ) {
        api.updateStaff(id, AdminStaffUpdateRequest(role, branchId, password, code))
            .deliverAdmin { response, error ->
                done(response?.data, response?.message, error)
            }
    }

    fun resetTwoFactor(id: Int, done: (String?, String?) -> Unit) {        api.resetStaffTwoFactor(id).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }

    fun delete(id: Int, done: (String?, String?) -> Unit) {
        api.deleteUser(id).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }
}
