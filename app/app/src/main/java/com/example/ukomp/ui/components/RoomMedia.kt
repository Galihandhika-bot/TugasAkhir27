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

/**
 * Pemuatan foto ruangan tanpa dependency tambahan.
 *
 * Tiga lapis cache supaya foto selalu konsisten:
 * 1. memori (LruCache dibatasi 1/8 memori aplikasi),
 * 2. disk (bertahan saat aplikasi ditutup / offline),
 * 3. jaringan (dengan percobaan ulang bertahap).
 *
 * Bitmap selalu di-*downsample* sesuai ukuran pemakaian. Sebelumnya foto asli
 * 3-5 MP di-decode penuh hanya untuk thumbnail 56dp, sehingga daftar room
 * lambat dan sesekali gagal menampilkan gambar.
 */
object RoomImageCache {
    /** Ukuran target decode: thumbnail kecil vs foto besar di galeri/detail. */
    const val THUMB_PX = 320
    const val FULL_PX = 1080

    private val memory = object : android.util.LruCache<String, Bitmap>(
        (Runtime.getRuntime().maxMemory() / 1024 / 8).toInt()
    ) {
        override fun sizeOf(key: String, value: Bitmap): Int = value.byteCount / 1024
    }

    private var cacheDir: File? = null

    /** Naik setiap daftar dimuat ulang; memicu foto yang sempat gagal dicoba lagi. */
    var revision by mutableStateOf(0)
        private set

    fun install(context: Context) {
        if (cacheDir == null) {
            cacheDir = File(context.applicationContext.cacheDir, "room-images").apply { mkdirs() }
        }
    }

    /** Paksa semua foto yang tampil mencoba memuat ulang (dipanggil saat refresh). */
    fun refresh() {
        revision++
    }

    /** Bitmap tanpa memicu jaringan (mencegah kedip saat recomposition). */
    fun peek(url: String?, targetPx: Int = FULL_PX): Bitmap? =
        url?.let { memory.get(memoryKey(it, targetPx)) }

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

    private fun memoryKey(url: String, targetPx: Int): String = "${key(url)}@$targetPx"

    private fun diskFile(url: String): File? = cacheDir?.let { File(it, key(url) + ".img") }

    private fun readDisk(url: String, targetPx: Int): Bitmap? {
        val file = diskFile(url) ?: return null
        if (!file.isFile || file.length() == 0L) return null

        return runCatching { decodeSampled(file.absolutePath, targetPx) }.getOrNull()
    }

    /** Decode dengan `inSampleSize` supaya memori yang dipakai sebanding kebutuhan layar. */
    private fun decodeSampled(path: String, targetPx: Int): Bitmap? {
        val bounds = BitmapFactory.Options().apply { inJustDecodeBounds = true }
        BitmapFactory.decodeFile(path, bounds)

        val options = BitmapFactory.Options().apply {
            inSampleSize = sampleSizeFor(bounds.outWidth, bounds.outHeight, targetPx)
        }

        return BitmapFactory.decodeFile(path, options)
    }

    private fun decodeSampled(bytes: ByteArray, targetPx: Int): Bitmap? {
        val bounds = BitmapFactory.Options().apply { inJustDecodeBounds = true }
        BitmapFactory.decodeByteArray(bytes, 0, bytes.size, bounds)

        val options = BitmapFactory.Options().apply {
            inSampleSize = sampleSizeFor(bounds.outWidth, bounds.outHeight, targetPx)
        }

        return BitmapFactory.decodeByteArray(bytes, 0, bytes.size, options)
    }

    private fun sampleSizeFor(width: Int, height: Int, targetPx: Int): Int {
        if (width <= 0 || height <= 0) return 1

        var sample = 1

        while (width / (sample * 2) >= targetPx && height / (sample * 2) >= targetPx) {
            sample *= 2
        }

        return sample
    }

    suspend fun load(url: String, targetPx: Int = FULL_PX): Bitmap? {
        val memoryKey = memoryKey(url, targetPx)

        memory.get(memoryKey)?.let { return it }

        readDisk(url, targetPx)?.let { bitmap ->
            memory.put(memoryKey, bitmap)
            return bitmap
        }

        val target = absolute(url)

        repeat(3) { attempt ->
            val bytes = withContext(Dispatchers.IO) {
                runCatching {
                    val connection = (URL(target).openConnection() as HttpURLConnection).apply {
                        connectTimeout = 10_000
                        readTimeout = 15_000
                        instanceFollowRedirects = true
                        setRequestProperty("Accept", "image/*")
                    }
                    val code = connection.responseCode

                    if (code in 200..299) {
                        connection.inputStream.use { stream -> stream.readBytes() }
                    } else {
                        null
                    }
                }.getOrNull()
            }

            if (bytes != null && bytes.size in 1..8_000_000) {
                val bitmap = withContext(Dispatchers.IO) { decodeSampled(bytes, targetPx) }

                if (bitmap != null) {
                    memory.put(memoryKey, bitmap)
                    withContext(Dispatchers.IO) {
                        runCatching { diskFile(url)?.writeBytes(bytes) }
                    }
                    return bitmap
                }
            }

            if (attempt < 2) delay(400L * (attempt + 1))
        }

        return null
    }
}

@Composable
fun RemoteRoomImage(
    url: String?,
    contentDescription: String?,
    modifier: Modifier = Modifier,
    contentScale: ContentScale = ContentScale.Crop,
    targetPx: Int = RoomImageCache.FULL_PX
) {
    // Revision cache dipakai sebagai kunci: setiap daftar dimuat ulang, foto yang
    // sebelumnya gagal otomatis dicoba lagi tanpa perlu menutup layar.
    val revision = RoomImageCache.revision
    var bitmap by remember(url, targetPx) { mutableStateOf(RoomImageCache.peek(url, targetPx)) }
    var attempt by remember(url, targetPx) { mutableIntStateOf(0) }
    var failed by remember(url, targetPx) { mutableStateOf(false) }

    LaunchedEffect(url, targetPx, attempt, revision) {
        if (url.isNullOrBlank()) return@LaunchedEffect
        if (bitmap == null) {
            failed = false
            bitmap = RoomImageCache.load(url, targetPx)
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
                modifier = Modifier.fillMaxWidth().clip(MaterialTheme.shapes.large),
                targetPx = RoomImageCache.FULL_PX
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
    // Thumbnail cukup di-decode 320px: jauh lebih cepat dan tidak menghabiskan memori.
    val revision = RoomImageCache.revision
    var bitmap by remember(url) { mutableStateOf(RoomImageCache.peek(url, RoomImageCache.THUMB_PX)) }

    LaunchedEffect(url, revision) {
        if (url != null && bitmap == null) bitmap = RoomImageCache.load(url, RoomImageCache.THUMB_PX)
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

/**
 * Pratinjau foto lokal (baru dipilih dari galeri/kamera, belum terunggah).
 *
 * Dipakai editor room saat membuat room baru: foto sudah bisa dipilih sebelum
 * room punya id, lalu diunggah otomatis setelah room tersimpan.
 */
@Composable
fun LocalRoomImage(
    uri: android.net.Uri,
    contentDescription: String?,
    modifier: Modifier = Modifier
) {
    val context = androidx.compose.ui.platform.LocalContext.current
    var bitmap by remember(uri) { mutableStateOf<Bitmap?>(null) }

    LaunchedEffect(uri) {
        bitmap = withContext(Dispatchers.IO) {
            runCatching {
                context.contentResolver.openInputStream(uri)?.use { stream ->
                    BitmapFactory.decodeStream(stream)
                }
            }.getOrNull()
        }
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
