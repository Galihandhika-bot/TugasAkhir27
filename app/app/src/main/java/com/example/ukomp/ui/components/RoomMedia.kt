package com.example.ukomp.ui.components

import android.graphics.Bitmap
import android.graphics.BitmapFactory
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.Icon
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Image
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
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
import kotlinx.coroutines.withContext
import java.net.HttpURLConnection
import java.net.URL
import java.util.concurrent.ConcurrentHashMap

/**
 * Small image loader for room galleries. No new dependency: HTTP fetch on IO,
 * decoded bitmaps cached in memory so scrolling the gallery stays cheap.
 */
object RoomImageCache {
    private val cache = ConcurrentHashMap<String, Bitmap>()
    private val inFlight = ConcurrentHashMap<String, Boolean>()

    /** Cached bitmap without triggering a network call (avoids a flash on recomposition). */
    fun peek(url: String?): Bitmap? = url?.let { cache[it] }

    /** Path relatif dari API (mis. /storage/rooms/11/foto.jpg) diselesaikan ke host API. */
    fun absolute(url: String): String {
        if (url.startsWith("http://") || url.startsWith("https://")) return url
        val base = com.example.ukomp.BuildConfig.BOOKPLAY_API_BASE_URL
        val origin = base.substringBefore("/api/", base).trimEnd('/')
        return origin + (if (url.startsWith("/")) url else "/$url")
    }

    suspend fun load(url: String): Bitmap? {
        cache[url]?.let { return it }
        if (inFlight.putIfAbsent(url, true) != null) return null
        val target = absolute(url)
        val bitmap = withContext(Dispatchers.IO) {
            runCatching {
                val connection = (URL(target).openConnection() as HttpURLConnection).apply {
                    connectTimeout = 8_000
                    readTimeout = 8_000
                    instanceFollowRedirects = true
                }
                connection.inputStream.use { stream -> BitmapFactory.decodeStream(stream) }
            }.getOrNull()
        }
        inFlight.remove(url)
        if (bitmap != null) cache[url] = bitmap
        return bitmap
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

    LaunchedEffect(url) {
        if (url != null && bitmap == null) bitmap = RoomImageCache.load(url)
    }

    Box(modifier.background(MaterialTheme.colorScheme.surfaceVariant), contentAlignment = Alignment.Center) {
        val image = bitmap
        if (image != null) {
            Image(
                bitmap = image.asImageBitmap(),
                contentDescription = contentDescription,
                contentScale = contentScale,
                modifier = Modifier.fillMaxWidth().aspectRatio(16f / 9f)
            )
        } else {
            Text(
                text = "Foto belum tersedia",
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 12.sp,
                textAlign = TextAlign.Center,
                modifier = Modifier.padding(12.dp)
            )
        }
    }
}

/** 16:9 photo carousel with dot indicators and a graceful empty state. */@Composable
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
                "Foto room belum tersedia",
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
    text = "Rp" + "%,d".format(amount).replace(',', '.') + " $suffix",
    fontWeight = FontWeight.SemiBold,
    fontSize = 13.sp,
    color = MaterialTheme.colorScheme.onSurface
)
