package com.example.ukomp.data.admin

import android.content.Context
import android.content.SharedPreferences

/**
 * Token admin disimpan terpisah dari token pelanggan supaya login admin
 * tidak pernah menimpa sesi customer di perangkat yang sama.
 */
class AdminSessionStore(context: Context) {

    private val prefs: SharedPreferences =
        context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)

    fun token(): String = prefs.getString(KEY_TOKEN, "").orEmpty()

    /**
     * Token sementara dari langkah kata sandi. Hanya dipakai endpoint
     * `admin/auth/two-factor`, `recovery`, dan `setup`; tidak pernah menimpa
     * token admin yang sudah aktif.
     */
    fun challengeToken(): String = prefs.getString(KEY_CHALLENGE, "").orEmpty()

    fun saveChallenge(token: String) {
        prefs.edit().putString(KEY_CHALLENGE, token).apply()
    }

    fun clearChallenge() {
        prefs.edit().remove(KEY_CHALLENGE).apply()
    }

    fun save(token: String, data: AdminTokenData) {
        val user = data.user
        prefs.edit()
            .putString(KEY_TOKEN, token)
            .putString(KEY_EMAIL, user?.email.orEmpty())
            .putString(KEY_NAME, user?.name.orEmpty())
            .putString(KEY_ROLE, user?.role.orEmpty())
            .putInt(KEY_BRANCH, data.branch_id)
            .putString(KEY_BRANCH_NAME, "")
            .putBoolean(KEY_SUPER, user?.is_super_admin == true)
            .apply()
    }

    fun current(): AdminSession? {
        val token = token()
        if (token.isBlank()) return null

        return AdminSession(
            token = token,
            email = prefs.getString(KEY_EMAIL, "").orEmpty(),
            name = prefs.getString(KEY_NAME, "").orEmpty(),
            role = prefs.getString(KEY_ROLE, "").orEmpty(),
            branchId = prefs.getInt(KEY_BRANCH, 0),
            isSuperAdmin = prefs.getBoolean(KEY_SUPER, false)
        )
    }

    /** Super admin: cabang aktif pilihan terakhir (`0` = semua cabang). */
    fun activeBranchId(): Int = prefs.getInt(KEY_BRANCH, 0)

    /** Nama cabang aktif terakhir, dipakai label topbar setelah berpindah cabang. */
    fun activeBranchName(): String = prefs.getString(KEY_BRANCH_NAME, "").orEmpty()

    fun saveActiveBranch(branchId: Int, name: String = "") {
        prefs.edit()
            .putInt(KEY_BRANCH, branchId)
            .putString(KEY_BRANCH_NAME, name)
            .apply()
    }

    /**
     * Mode admin yang terakhir dipakai. Disimpan perangkat supaya layar admin
     * tidak hilang saat rotasi/app dibuka ulang (mis. waktu demo 2 HP).
     * Nilai ini bukan kredensial: akses tetap ditentukan token admin.
     */
    fun adminModeActive(): Boolean = prefs.getBoolean(KEY_ADMIN_MODE, false)

    fun setAdminModeActive(active: Boolean) {
        prefs.edit().putBoolean(KEY_ADMIN_MODE, active).apply()
    }

    fun clear() {
        prefs.edit().clear().apply()
    }

    private companion object {
        const val PREF_NAME = "playbook_admin"
        const val KEY_TOKEN = "adminToken"
        const val KEY_CHALLENGE = "adminChallengeToken"
        const val KEY_EMAIL = "adminEmail"
        const val KEY_NAME = "adminName"
        const val KEY_ROLE = "adminRole"
        const val KEY_BRANCH = "adminBranchId"
        const val KEY_BRANCH_NAME = "adminBranchName"
        const val KEY_SUPER = "adminIsSuper"
        const val KEY_ADMIN_MODE = "adminModeActive"
    }
}
