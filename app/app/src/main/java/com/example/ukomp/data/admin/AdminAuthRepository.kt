package com.example.ukomp.data.admin

import android.content.Context

/**
 * Jembatan antara UI admin dan API. Semua panggilan memakai callback
 * supaya tidak menambah dependensi coroutine adapter di Retrofit.
 */
class AdminAuthRepository(context: Context) {

    private val api = AdminApiClient.create(context)

    private val store = AdminSessionStore(context)

    val session: AdminSession? get() = store.current()

    fun login(email: String, password: String, done: (AdminLoginData?, String?) -> Unit) {
        api.login(AdminLoginRequest(email.trim().lowercase(), password))
            .deliverAdmin { envelope, error ->
                if (error != null) {
                    done(null, error)
                    return@deliverAdmin
                }

                // Token challenge dipakai endpoint 2FA berikutnya; disimpan terpisah
                // supaya sesi admin/customer yang lain tidak tertimpa.
                envelope?.data?.challenge_token
                    ?.takeIf { it.isNotBlank() }
                    ?.let(store::saveChallenge)

                done(envelope?.data, null)
            }
    }

    fun twoFactor(code: String, done: (AdminSession?, String?) -> Unit) {
        api.twoFactor(AdminTwoFactorRequest(code.trim()))
            .deliverAdmin { envelope, error ->
                store.clearChallenge()

                when {
                    error != null -> done(null, error)
                    envelope?.data == null -> done(null, "Respons server tidak valid.")
                    else -> done(persist(envelope.data), null)
                }
            }
    }

    fun recovery(recoveryCode: String, done: (AdminSession?, String?) -> Unit) {
        api.recovery(AdminRecoveryRequest(recoveryCode.trim().uppercase()))
            .deliverAdmin { envelope, error ->
                store.clearChallenge()

                when {
                    error != null -> done(null, error)
                    envelope?.data == null -> done(null, "Respons server tidak valid.")
                    else -> done(persist(envelope.data), null)
                }
            }
    }

    fun loadSetup(done: (AdminSetupData?, String?) -> Unit) {
        api.setup().deliverAdmin { envelope, error ->
            if (error != null) {
                done(null, error)
            } else {
                done(envelope?.data, null)
            }
        }
    }

    fun confirmSetup(code: String, done: (AdminSession?, List<String>, String?) -> Unit) {
        api.confirmSetup(AdminSetupConfirmRequest(code.trim()))
            .deliverAdmin { envelope, error ->
                store.clearChallenge()

                val data = envelope?.data
                when {
                    error != null -> done(null, emptyList(), error)
                    data == null -> done(null, emptyList(), "Respons server tidak valid.")
                    else -> done(persist(data), data.recovery_codes.orEmpty(), null)
                }
            }
    }

    /** Dipakai tombol "mulai ulang login": challenge token lama tidak boleh menempel. */
    fun cancelChallenge() {
        store.clearChallenge()
    }

    /**
     * Buang sesi lokal tanpa memanggil server. Dipakai saat server menjawab 401
     * (token dicabut/kedaluwarsa) supaya pengguna langsung kembali ke login.
     */
    fun clearSession() {
        store.clear()
    }

    fun logout(done: (String?) -> Unit) {
        // Token lokal tetap dihapus walau server tidak bisa dihubungi.
        api.logout().deliverAdmin { _, _ ->
            store.clear()
            done(null)
        }
    }

    /**
     * Cabut semua token staf ini di semua perangkat, lalu bersihkan sesi lokal.
     * Dipakai saat ponsel hilang atau akun dipakai di perangkat lain.
     */
    fun logoutAll(done: (String?) -> Unit) {
        api.logoutAll().deliverAdmin { _, error ->
            store.clear()
            done(error)
        }
    }

    private fun persist(data: AdminTokenData): AdminSession {
        store.clearChallenge()
        store.save(data.token, data)
        return store.current()
            ?: AdminSession(
                token = data.token,
                email = data.user?.email.orEmpty(),
                name = data.user?.name.orEmpty(),
                role = data.user?.role.orEmpty(),
                branchId = data.branch_id,
                isSuperAdmin = data.user?.is_super_admin == true
            )
    }
}
