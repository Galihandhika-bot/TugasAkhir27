package com.example.ukomp.data.admin

/**
 * Cabang — docs/api-admin.md bagian 15 (super admin saja).
 *
 * `switch(0)` = mode "semua cabang".
 */
class AdminBranchRepository(context: android.content.Context) {

    private val api = AdminApiClient.create(context.applicationContext)

    fun list(done: (List<AdminBranchSummary>?, Int?, String?) -> Unit) {
        api.adminBranches().deliverAdmin { response, error ->
            done(
                response?.data,
                response?.active_branch_id,
                error ?: response?.message?.takeIf { response?.data == null }
            )
        }
    }

    fun save(id: Int?, body: AdminBranchRequest, done: (AdminBranchSummary?, String?, String?) -> Unit) {
        val call = if (id == null) api.storeBranch(body) else api.updateBranch(id, body)

        call.deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun delete(id: Int, done: (String?, Boolean?, String?) -> Unit) {
        api.deleteBranch(id).deliverAdmin { response, error ->
            done(response?.message, response?.deactivated, error)
        }
    }

    fun testEmail(id: Int, done: (String?, String?) -> Unit) {
        api.testEmailBranch(id).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }

    /**
     * Ganti cabang aktif (super admin). Server mewajibkan kata sandi + kode 2FA
     * karena aksi ini diperlakukan sebagai login ulang.
     */
    fun switch(
        branchId: Int,
        password: String,
        code: String,
        done: (Int?, String?, String?) -> Unit
    ) {
        api.switchBranch(AdminBranchSwitchRequest(branchId, password.trim(), code.trim()))
            .deliverAdmin { response, error ->
                done(response?.active_branch_id, response?.message, error)
            }
    }
}
