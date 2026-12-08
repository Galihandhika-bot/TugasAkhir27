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
            // Jaringan putus bukan kesalahan pengguna dan tidak boleh muncul sebagai
            // galat layar: pesan "tidak bisa terhubung ke server" dulu menutupi daftar
            // setiap kali admin membuka tab Lainnya. Sekarang:
            //  - baca (GET): senyap, daftar tetap memakai data terakhir, dan tombol
            //    muat ulang / tarik-untuk-muat-ulang jadi cara mencoba lagi;
            //  - aksi (simpan/hapus): pesan singkat, karena pengguna perlu tahu
            //    tekanannya tidak diproses;
            //  - login/2FA: tetap dijelaskan, kalau tidak tombol masuk diam saja.
            val silent = !call.isAuthCall() && call.request().method == "GET" && throwable.isNetworkProblem()

            if (silent) {
                done(null, null)
                return
            }

            done(null, friendlyNetworkError(throwable))
        }
    })
}

/**
 * Kegagalan jaringan yang tidak perlu menjelaskan apa pun kepada staf: server
 * belum terjangkau atau koneksi terputus di tengah jalan.
 */
internal fun Throwable.isNetworkProblem(): Boolean = when (this) {
    is java.net.SocketTimeoutException,
    is java.net.UnknownHostException,
    is java.net.ConnectException,
    is java.io.IOException -> true

    else -> false
}

/**
 * Jaringan putus saat memuat daftar tidak boleh mengosongkan layar.
 *
 * Permintaan baca yang gagal karena koneksi sengaja tidak menghasilkan pesan galat
 * (lihat `deliverAdmin`), dan repository lalu mengirim daftar kosong. Helper ini
 * mempertahankan baris yang sudah tampil supaya admin tidak menyimpulkan datanya
 * hilang, dan cukup menekan muat ulang saat jaringan pulih.
 */
internal fun <T> keepLoaded(previous: List<T>, incoming: List<T>, error: String?): List<T> =
    if (error == null && incoming.isEmpty() && previous.isNotEmpty()) previous else incoming

/**
 * Pesan jaringan yang bisa dibaca staf.
 *
 * Sebelumnya layar menampilkan teks mentah OkHttp ("Failed to connect to
 * /127.0.0.1:8000") yang tidak berguna bagi pengguna. Kalimat "tidak bisa
 * terhubung ke server, periksa koneksi internet" juga dihapus: pesannya terlalu
 * panjang untuk masalah yang biasanya sementara, dan muncul berulang di setiap
 * layar. Yang tersisa hanya satu kalimat pendek yang menyebut apa yang harus
 * dilakukan, dan hanya untuk aksi yang memang ditekan pengguna.
 */
internal fun friendlyNetworkError(throwable: Throwable): String = when (throwable) {
    is java.net.SocketTimeoutException -> "Server terlalu lama menjawab. Coba lagi."
    is java.net.UnknownHostException, is java.net.ConnectException, is java.io.IOException ->
        "Belum tersambung ke server. Coba lagi."

    else -> throwable.message?.takeIf { it.isNotBlank() } ?: "Belum tersambung ke server. Coba lagi."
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
