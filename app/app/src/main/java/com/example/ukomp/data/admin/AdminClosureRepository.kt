package com.example.ukomp.data.admin

/**
 * Tanggal tutup cabang/room — docs/api-admin.md bagian 20.
 *
 * Server menolak tanggal duplikat dan room milik cabang lain; aplikasi hanya
 * mengirim payload dan menampilkan pesan dari server (A1/A6).
 */
class AdminClosureRepository(context: android.content.Context) {

    private val api = AdminApiClient.create(context.applicationContext)

    fun list(month: String?, done: (List<AdminClosure>?, String?) -> Unit) {
        api.closures(month).deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message?.takeIf { response?.data == null })
        }
    }

    fun create(request: AdminClosureRequest, done: (AdminClosure?, String?, String?) -> Unit) {
        api.storeClosure(request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun delete(id: Int, done: (String?, String?) -> Unit) {
        api.deleteClosure(id).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }

    /** Daftar cabang (super admin) untuk pilihan "berlaku untuk cabang mana". */
    fun branches(done: (List<AdminBranchSummary>?, String?) -> Unit) {
        api.adminBranches().deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message?.takeIf { response?.data == null })
        }
    }

    /** Ruangan cabang aktif untuk pilihan "hanya room ini". */
    fun rooms(done: (List<AdminRoom>?, String?) -> Unit) {
        api.rooms(page = 1).deliverAdmin { response, error ->
            done(response?.data?.data, error ?: response?.message?.takeIf { response?.data == null })
        }
    }
}
