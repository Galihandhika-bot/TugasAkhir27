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

            if (response.isSuccessful && body != null) {
                done(body, null)
                return
            }

            done(null, response.adminErrorMessage() ?: "Permintaan gagal (${response.code()}).")
        }

        override fun onFailure(call: Call<T>, throwable: Throwable) {
            done(null, throwable.message ?: "Tidak dapat menghubungi server.")
        }
    })
}

/**
 * Laravel mengirim { "message": "...", "errors": { "field": ["..."] } }.
 * Pesan validasi per-field lebih berguna di layar daripada pesan umum.
 */
internal fun Response<*>.adminErrorMessage(): String? {
    val raw = errorBody()?.string() ?: return null

    return try {
        val json = Gson().fromJson(raw, JsonObject::class.java)
        val message = json.get("message")?.asString
        val firstError = json.getAsJsonObject("errors")?.entrySet()?.firstOrNull()
            ?.value?.asJsonArray?.firstOrNull()?.asString

        firstError ?: message
    } catch (_: Throwable) {
        null
    }
}
