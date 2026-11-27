package com.example.ukomp.data

import android.app.Activity
import android.util.Log
import androidx.credentials.CredentialManager
import androidx.credentials.GetCredentialRequest
import androidx.credentials.exceptions.NoCredentialException
import com.google.android.libraries.identity.googleid.GetGoogleIdOption
import com.google.android.libraries.identity.googleid.GoogleIdTokenCredential

class GoogleLoginHelper(
    private val activity: Activity,
    private val webClientId: String
) {
    private companion object {
        private const val TAG = "GoogleLoginHelper"
    }

    suspend fun signIn(): Result<String> {
        return try {
            val credentialManager = CredentialManager.create(activity)
            val getGoogleIdOption = GetGoogleIdOption.Builder()
                .setServerClientId(webClientId)
                .setFilterByAuthorizedAccounts(false)
                .build()
            val request = GetCredentialRequest.Builder()
                .addCredentialOption(getGoogleIdOption)
                .build()
            val result = credentialManager.getCredential(activity, request)
            val credential = result.credential as? GoogleIdTokenCredential
            val idToken = credential?.idToken
            if (idToken.isNullOrBlank()) {
                Result.failure<String>(IllegalStateException("ID Token tidak diterima dari Google."))
            } else {
                Result.success(idToken)
            }
        } catch (e: NoCredentialException) {
            Result.failure<String>(Exception("Tidak ada akun Google yang terdaftar di perangkat ini."))
        } catch (e: Exception) {
            val msg = e.message ?: ""
            if (msg.contains("cancel", ignoreCase = true) || msg.contains("batal", ignoreCase = true)) {
                Result.failure<String>(Exception("Login dibatalkan oleh pengguna."))
            } else {
                Log.e(TAG, "Google sign-in failed", e)
                Result.failure<String>(Exception("Gagal login dengan Google: ${e.message ?: "Kesalahan tidak diketahui"}"))
            }
        }
    }
}
