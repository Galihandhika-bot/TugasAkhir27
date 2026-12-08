package com.example.ukomp.data.admin

import android.content.Context
import android.net.Uri
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.asRequestBody
import java.io.File

/**
 * Katalog ruangan: CRUD + foto.
 *
 * Unggah foto menerima `Uri` dari galeri/kamera, menyalinnya ke cache, lalu
 * mengirim multipart `photos[]` — bentuk yang sama dengan form web.
 */
class AdminRoomRepository(context: Context) {

    private val appContext = context.applicationContext

    private val api = AdminApiClient.create(appContext)

    fun list(
        query: String? = null,
        status: String? = null,
        page: Int = 1,
        done: (List<AdminRoom>, Int, Int, Int, String?) -> Unit
    ) {
        api.rooms(
            q = query?.takeIf { it.isNotBlank() },
            status = status?.takeIf { it.isNotBlank() },
            page = page
        ).deliverAdmin { response, error ->
            val paginated = response?.data

            when {
                error != null -> done(emptyList(), 1, 1, 0, error)
                // Tanpa respons sama sekali berarti permintaan tidak sampai ke server
                // (kegagalan koneksi tidak dilaporkan sebagai galat); jangan mengarang
                // pesan galat, cukup kembalikan daftar kosong tanpa pesan.
                paginated == null -> done(
                    emptyList(),
                    1,
                    1,
                    0,
                    if (response == null) null else response.message ?: "Respons server tidak valid."
                )
                else -> done(paginated.data, paginated.current_page, paginated.last_page, paginated.total, null)
            }
        }
    }

    fun detail(id: Int, done: (AdminRoom?, String?) -> Unit) {
        api.room(id).deliverAdmin { response, error ->
            done(response?.data, error ?: response?.message.takeIf { response?.data == null })
        }
    }

    fun create(request: AdminRoomRequest, done: (AdminRoom?, String?, String?) -> Unit) {
        api.storeRoom(request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun update(id: Int, request: AdminRoomRequest, done: (AdminRoom?, String?, String?) -> Unit) {
        api.updateRoom(id, request).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun delete(id: Int, done: (String?, String?) -> Unit) {
        api.deleteRoom(id).deliverAdmin { response, error ->
            done(response?.message, error)
        }
    }

    fun categories(done: (List<AdminRoomCategoryRef>?, String?) -> Unit) {
        api.roomCategoriesForForm().deliverAdmin { response, error ->
            done(response?.data, error)
        }
    }

    fun uploadPhotos(roomId: Int, uris: List<Uri>, done: (AdminRoomPhotoData?, String?, String?) -> Unit) {
        val parts = uris.mapNotNull(::partFor)

        if (parts.isEmpty()) {
            done(null, null, "Foto tidak dapat dibaca dari perangkat.")
            return
        }

        api.uploadRoomPhotos(roomId, parts).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun setCover(roomId: Int, photoId: Int, done: (AdminRoomPhotoData?, String?, String?) -> Unit) {
        api.setRoomPhotoCover(roomId, photoId).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun movePhoto(roomId: Int, photoId: Int, direction: String, done: (AdminRoomPhotoData?, String?, String?) -> Unit) {
        api.moveRoomPhoto(roomId, photoId, AdminPhotoMoveRequest(direction)).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    fun deletePhoto(roomId: Int, photoId: Int, done: (AdminRoomPhotoData?, String?, String?) -> Unit) {
        api.deleteRoomPhoto(roomId, photoId).deliverAdmin { response, error ->
            done(response?.data, response?.message, error)
        }
    }

    private fun partFor(uri: Uri): MultipartBody.Part? {
        val resolver = appContext.contentResolver
        val mime = resolver.getType(uri) ?: "image/jpeg"
        val extension = when (mime) {
            "image/png" -> "png"
            "image/webp" -> "webp"
            else -> "jpg"
        }
        val name = "foto-${System.currentTimeMillis()}-${uri.hashCode()}.$extension"
        val file = File(File(appContext.cacheDir, "room-upload"), name)

        return try {
            file.parentFile?.mkdirs()
            resolver.openInputStream(uri)?.use { input ->
                file.outputStream().use { output -> input.copyTo(output) }
            } ?: return null

            MultipartBody.Part.createFormData("photos[]", name, file.asRequestBody(mime.toMediaType()))
        } catch (_: Throwable) {
            null
        }
    }
}
