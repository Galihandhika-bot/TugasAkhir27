package com.example.ukomp

import com.example.ukomp.ui.components.RoomImageCache
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test

class RoomImageCacheTest {

    private val origin = BuildConfig.BOOKPLAY_API_BASE_URL.substringBefore("/api/").trimEnd('/')

    @Test
    fun relative_storage_path_uses_current_api_host() {
        assertEquals("$origin/storage/rooms/1/foto.jpg", RoomImageCache.absolute("/storage/rooms/1/foto.jpg"))
        assertEquals("$origin/storage/rooms/1/foto.jpg", RoomImageCache.absolute("storage/rooms/1/foto.jpg"))
    }

    @Test
    fun old_absolute_storage_url_is_moved_to_current_host() {
        val old = "https://old-tunnel.ngrok-free.dev/storage/rooms/13/foto.jpg"
        assertEquals("$origin/storage/rooms/13/foto.jpg", RoomImageCache.absolute(old))
    }

    @Test
    fun external_absolute_url_is_left_unchanged() {
        val external = "https://cdn.example.com/images/foto.jpg"
        assertEquals(external, RoomImageCache.absolute(external))
    }

    @Test
    fun api_base_points_to_v1() {
        assertTrue(BuildConfig.BOOKPLAY_API_BASE_URL.contains("/api/v1"))
    }
}
