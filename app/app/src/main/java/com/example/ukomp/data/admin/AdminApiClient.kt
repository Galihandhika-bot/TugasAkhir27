package com.example.ukomp.data.admin

import android.content.Context
import com.example.ukomp.BuildConfig
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

/**
 * Klien HTTP khusus admin. Dipisah dari [com.example.ukomp.data.ApiClient] karena
 * memakai token yang berbeda (playbook_admin, bukan playbook_data).
 */
object AdminApiClient {

    fun create(context: Context): AdminApi {
        val store = AdminSessionStore(context)

        val logging = HttpLoggingInterceptor().apply {
            level = if (BuildConfig.DEBUG) {
                HttpLoggingInterceptor.Level.BASIC
            } else {
                HttpLoggingInterceptor.Level.NONE
            }
        }

        val client = OkHttpClient.Builder()
            .addInterceptor { chain ->
                val request = chain.request()
                // Endpoint 2FA memakai token challenge sementara, bukan token admin
                // yang tersimpan. Kalau tertukar, semua verifikasi ditolak 401.
                val isChallenge = CHALLENGE_PATHS.any { request.url.encodedPath.endsWith(it) }
                val token = if (isChallenge) store.challengeToken() else store.token()

                // Super admin memilih cabang di menu "Lainnya". Server hanya membaca
                // pilihan itu dari `branch_id` di request (bukan dari token), jadi
                // sertakan pada setiap permintaan admin selain auth. Tanpa ini
                // check-in ditolak "Pilih salah satu cabang di menu atas…".
                val session = store.current()
                val branchId = if (session?.isSuperAdmin == true) session.branchId else 0
                val needsBranch = branchId > 0 &&
                    !isChallenge &&
                    !request.url.encodedPath.contains("/admin/auth/")

                val targetUrl = if (needsBranch && request.url.queryParameter("branch_id") == null) {
                    request.url.newBuilder()
                        .addQueryParameter("branch_id", branchId.toString())
                        .build()
                } else {
                    request.url
                }

                val authorized = request.newBuilder().url(targetUrl).apply {
                    // Wajib: tanpa `Accept: application/json`, endpoint POST tanpa body
                    // (mis. check-out tiket) dibalas redirect HTML oleh Laravel dan
                    // Gson gagal parse ("malformed JSON at line 1 column 1").
                    header("Accept", "application/json")
                    if (token.isNotBlank()) header("Authorization", "Bearer $token")
                    // Selalu dikirim: aman untuk host lain, dan perlu untuk domain
                    // ngrok kustom yang namanya tidak mengandung "ngrok".
                    header("ngrok-skip-browser-warning", "true")
                }.build()

                chain.proceed(authorized)
            }
            .addInterceptor(logging)
            .connectTimeout(15000, TimeUnit.MILLISECONDS)
            .readTimeout(20000, TimeUnit.MILLISECONDS)
            .build()

        return Retrofit.Builder()
            .baseUrl(BuildConfig.BOOKPLAY_API_BASE_URL.trimEnd('/') + "/")
            .client(client)
            .addConverterFactory(GsonConverterFactory.create())
            .build()
            .create(AdminApi::class.java)
    }

    private val CHALLENGE_PATHS = listOf(
        "/admin/auth/two-factor",
        "/admin/auth/recovery",
        "/admin/auth/setup"
    )
}
