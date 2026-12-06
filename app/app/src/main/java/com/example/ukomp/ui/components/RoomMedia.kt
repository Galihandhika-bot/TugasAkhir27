package com.example.ukomp.ui.components

import android.content.Context
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Image
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.delay
import kotlinx.coroutines.withContext
import java.io.File
import java.net.HttpURLConnection
import com.example.ukomp.rupiah
import java.net.URL
import java.security.MessageDigest
import java.util.concurrent.ConcurrentHashMap

/**
 * Pemuatan foto ruangan tanpa dependency tambahan.
 *
 * Tiga lapis cache supaya foto selalu konsisten:
 * 1. memori (bitmap siap pakai),
 * 2. disk (bertahan saat aplikasi ditutup / offline),
 * 3. jaringan (dengan satu kali percobaan ulang).
 */
object RoomImageCache {
    private val memory = ConcurrentHashMap<String, Bitmap>()
    private var cacheDir: File? = null

    fun install(context: Context) {
        if (cacheDir == null) {
            cacheDir = File(context.applicationContext.cacheDir, "room-images").apply { mkdirs() }
        }
    }

    /** Bitmap tanpa memicu jaringan (mencegah kedip saat recomposition). */
    fun peek(url: String?): Bitmap? = url?.let { memory[it] }

    /**
     * Path relatif dari API diselesaikan ke host API saat ini.
     * URL absolut lama (mis. host ngrok sebelumnya) yang menunjuk /storage
     * dinormalisasi ke host aktif agar foto lama tetap tampil.
     */
    fun absolute(url: String): String {
        val base = com.example.ukomp.BuildConfig.BOOKPLAY_API_BASE_URL
        val origin = base.substringBefore("/api/", base).trimEnd('/')

        if (url.startsWith("http://") || url.startsWith("https://")) {
            val storageIndex = url.indexOf("/storage/")
            return if (storageIndex > 0) origin + url.substring(storageIndex) else url
        }

        return origin + (if (url.startsWith("/")) url else "/$url")
    }

    private fun key(url: String): String = MessageDigest.getInstance("MD5")
        .digest(url.toByteArray())
        .joinToString("") { "%02x".format(it) }

    private fun diskFile(url: String): File? = cacheDir?.let { File(it, key(url) + ".img") }

    private fun readDisk(url: String): Bitmap? {
        val file = diskFile(url) ?: return null
        if (!file.isFile || file.length() == 0L) return null
        return runCatching { BitmapFactory.decodeFile(file.absolutePath) }.getOrNull()
    }

    suspend fun load(url: String): Bitmap? {
        memory[url]?.let { return it }

        readDisk(url)?.let { bitmap ->
            memory[url] = bitmap
            return bitmap
        }

        val target = absolute(url)

        repeat(2) { attempt ->
            val bytes = withContext(Dispatchers.IO) {
                runCatching {
                    val connection = (URL(target).openConnection() as HttpURLConnection).apply {
                        connectTimeout = 10_000
                        readTimeout = 15_000
                        instanceFollowRedirects = true
                        setRequestProperty("Accept", "image/*")
                    }
                    connection.inputStream.use { stream -> stream.readBytes() }
                }.getOrNull()
            }

            if (bytes != null && bytes.size in 1..8_000_000) {
                val bitmap = withContext(Dispatchers.IO) {
                    BitmapFactory.decodeByteArray(bytes, 0, bytes.size)
                }
                if (bitmap != null) {
                    memory[url] = bitmap
                    withContext(Dispatchers.IO) {
                        runCatching { diskFile(url)?.writeBytes(bytes) }
                    }
                    return bitmap
                }
            }

            if (attempt == 0) delay(400)
        }

        return null
    }
}

@Composable
fun RemoteRoomImage(
    url: String?,
    contentDescription: String?,
    modifier: Modifier = Modifier,
    contentScale: ContentScale = ContentScale.Crop
) {
    var bitmap by remember(url) { mutableStateOf(RoomImageCache.peek(url)) }
    var attempt by remember(url) { mutableIntStateOf(0) }
    var failed by remember(url) { mutableStateOf(false) }

    LaunchedEffect(url, attempt) {
        if (url.isNullOrBlank()) return@LaunchedEffect
        if (bitmap == null) {
            failed = false
            bitmap = RoomImageCache.load(url)
            failed = bitmap == null
        }
    }

    Box(modifier.background(MaterialTheme.colorScheme.surfaceVariant), contentAlignment = Alignment.Center) {
        val image = bitmap
        when {
            image != null -> Image(
                bitmap = image.asImageBitmap(),
                contentDescription = contentDescription,
                contentScale = contentScale,
                modifier = Modifier.fillMaxWidth().aspectRatio(16f / 9f)
            )

            url.isNullOrBlank() -> Text(
                text = "Foto belum tersedia",
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 12.sp,
                textAlign = TextAlign.Center
            )

            failed -> Column(horizontalAlignment = Alignment.CenterHorizontally) {
                Text(
                    text = "Foto gagal dimuat",
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    fontSize = 12.sp,
                    textAlign = TextAlign.Center
                )
                TextButton({ attempt++ }) { Text("Coba lagi", fontSize = 12.sp) }
            }

            else -> Text(
                text = "Memuat foto…",
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 12.sp,
                textAlign = TextAlign.Center
            )
        }
    }
}

/** 16:9 photo carousel with dot indicators and a graceful empty state. */
@Composable
fun RoomPhotoGallery(
    urls: List<String>,
    contentDescription: String,
    modifier: Modifier = Modifier
) {
    if (urls.isEmpty()) {
        Box(
            modifier = modifier.fillMaxWidth().aspectRatio(16f / 9f).background(MaterialTheme.colorScheme.surfaceVariant),
            contentAlignment = Alignment.Center
        ) {
            Text(
                "Foto ruangan belum tersedia",
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 13.sp
            )
        }
        return
    }

    val pagerState = rememberPagerState(pageCount = { urls.size })

    Box(modifier = modifier.fillMaxWidth()) {
        HorizontalPager(state = pagerState, modifier = Modifier.fillMaxWidth()) { page ->
            RemoteRoomImage(
                url = urls[page],
                contentDescription = "$contentDescription ${page + 1}",
                modifier = Modifier.fillMaxWidth().clip(MaterialTheme.shapes.large)
            )
        }

        if (urls.size > 1) {
            Row(
                modifier = Modifier
                    .align(Alignment.BottomCenter)
                    .padding(bottom = 10.dp)
                    .clip(CircleShape)
                    .background(MaterialTheme.colorScheme.scrim.copy(alpha = 0.35f))
                    .padding(horizontal = 8.dp, vertical = 5.dp),
                horizontalArrangement = Arrangement.spacedBy(5.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                urls.indices.forEach { index ->
                    Box(
                        modifier = Modifier
                            .size(if (index == pagerState.currentPage) 7.dp else 5.dp)
                            .clip(CircleShape)
                            .background(
                                if (index == pagerState.currentPage) MaterialTheme.colorScheme.onPrimary
                                else MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.5f)
                            )
                    )
                }
            }
        }
    }
}

/** Thumbnail used in lists: fixed size, rounded, silent fallback. */
@Composable
fun RoomThumbnail(
    url: String?,
    contentDescription: String?,
    modifier: Modifier = Modifier
) {
    var bitmap by remember(url) { mutableStateOf(RoomImageCache.peek(url)) }

    LaunchedEffect(url) {
        if (url != null && bitmap == null) bitmap = RoomImageCache.load(url)
    }

    Box(
        modifier = modifier.clip(MaterialTheme.shapes.small).background(MaterialTheme.colorScheme.surfaceVariant),
        contentAlignment = Alignment.Center
    ) {
        val image = bitmap
        if (image != null) {
            Image(
                bitmap = image.asImageBitmap(),
                contentDescription = contentDescription,
                contentScale = ContentScale.Crop,
                modifier = Modifier.fillMaxSize()
            )
        } else {
            Icon(
                imageVector = Icons.Default.Image,
                contentDescription = null,
                tint = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.size(16.dp)
            )
        }
    }
}

@Composable
fun PriceLabel(amount: Int, suffix: String = "per jam") = Text(
    text = "${rupiah(amount)} $suffix",
    fontWeight = FontWeight.SemiBold,
    fontSize = 13.sp,
    color = MaterialTheme.colorScheme.onSurface
)
