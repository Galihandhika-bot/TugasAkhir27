package com.example.ukomp.data.admin

import com.google.gson.Gson
import com.google.gson.JsonObject
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

/**
 * Pemanggilan API admin yang seragam: callback biasa, tanpa coroutine adapter,
 * dan pesan error diambil dari amplop JSON Laravel (`message` / `errors`).
 */
internal fun <T> Call<T>.deliverAdmin(done: (T?, String?) -> Unit) {
    enqueue(object : Callback<T> {
        override fun onResponse(call: Call<T>, response: Response<T>) {
            val body = response.body()

            // 401 pada endpoint admin (bukan login/2FA) berarti token tidak berlaku
            // lagi: bersihkan sesi dan buka layar login, jangan hanya menampilkan error.
            if (response.code() == 401 && !call.isAuthCall()) {
                AdminSessionSignals.notifyExpired()
            }

            if (response.isSuccessful && body != null) {
                done(body, null)
                return
            }

            done(null, response.adminErrorMessage() ?: "Permintaan gagal (${response.code()}).")
        }

        override fun onFailure(call: Call<T>, throwable: Throwable) {
            done(null, friendlyNetworkError(throwable))
        }
    })
}

/**
 * Pesan jaringan yang bisa dibaca staf.
 *
 * Sebelumnya layar menampilkan teks mentah OkHttp ("Failed to connect to
 * /127.0.0.1:8000") yang tidak berguna bagi pengguna. Sekarang semua kegagalan
 * koneksi menjadi satu kalimat Indonesia; hanya jenis lain yang memakai pesan aslinya.
 */
internal fun friendlyNetworkError(throwable: Throwable): String = when (throwable) {
    is java.net.SocketTimeoutException -> "Server terlalu lama menjawab. Coba lagi."
    is java.net.UnknownHostException, is java.net.ConnectException ->
        "Tidak bisa terhubung ke server. Periksa koneksi internet."
    is java.io.IOException -> "Koneksi terputus. Periksa internet lalu coba lagi."
    else -> throwable.message?.takeIf { it.isNotBlank() } ?: "Tidak dapat menghubungi server."
}

/** Login, 2FA, recovery, dan setup memakai token challenge — 401 di sana bukan sesi mati. */
private fun Call<*>.isAuthCall(): Boolean =
    request().url.encodedPath.contains("/admin/auth/")

/**
 * Laravel mengirim { "message": "...", "errors": { "field": ["..."] } }.
 * Pesan validasi per-field lebih berguna di layar daripada pesan umum.
 *
 * Sanctum menjawab 401 dengan teks mentah "Unauthenticated.". Teks itu tidak
 * pernah ditampilkan apa adanya; khusus untuk itu (atau 401 tanpa body) pesannya
 * diganti "sesi berakhir". Pesan 401 lain — mis. "Email atau kata sandi salah."
 * dari endpoint login — tetap dipakai karena itu yang menjelaskan ke pengguna.
 */
internal fun Response<*>.adminErrorMessage(): String? {
    val sessionEnded = "Sesi admin berakhir. Masuk ulang untuk melanjutkan."
    val raw = errorBody()?.string().orEmpty()

    val json = try {
        if (raw.isBlank()) null else Gson().fromJson(raw, JsonObject::class.java)
    } catch (_: Throwable) {
        null
    }

    val firstError = json?.getAsJsonObject("errors")?.entrySet()?.firstOrNull()
        ?.value?.asJsonArray?.firstOrNull()?.asString
    val text = firstError ?: json?.get("message")?.asString

    return when {
        text.isNullOrBlank() -> if (code() == 401) sessionEnded else null
        text.equals("Unauthenticated.", ignoreCase = true) -> sessionEnded
        else -> text
    }
}
