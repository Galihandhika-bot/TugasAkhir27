package com.example.ukomp.ui.components

import android.annotation.SuppressLint
import android.graphics.Color
import android.os.Handler
import android.os.Looper
import android.webkit.JavascriptInterface
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Check
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.key
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import com.example.ukomp.BuildConfig
import kotlinx.coroutines.delay

/**
 * Widget Cloudflare Turnstile untuk login. Turnstile tidak berjalan native di Android,
 * jadi halaman widget dari backend dimuat di WebView dan token dikirim balik lewat
 * jembatan JavaScript "AndroidTurnstile".
 *
 * Alur sengaja manual dan sekali jalan: pengguna mengetuk kotak "Saya bukan robot"
 * (ketukan native), baru tantangan Cloudflare dijalankan satu kali lewat
 * `turnstile.execute()`. Tidak ada lapisan yang menelan ketukan dan tidak ada
 * verifikasi berulang tanpa aksi pengguna.
 *
 * @param sessionKey ganti nilai ini untuk memuat ulang widget (token lama sudah terpakai).
 */
@SuppressLint("SetJavaScriptEnabled")
@Composable
fun TurnstileCaptcha(
    sessionKey: Int,
    onToken: (String) -> Unit,
    onError: (String) -> Unit,
    modifier: Modifier = Modifier,
    onLoading: (Boolean) -> Unit = {},
    onDisabled: () -> Unit = {}
) {
    val widgetUrl = BuildConfig.BOOKPLAY_API_BASE_URL.trimEnd('/') + "/auth/turnstile-widget"
    val mainHandler = Handler(Looper.getMainLooper())
    var resolved by remember(sessionKey) { mutableStateOf(false) }

    // Kalau Cloudflare tidak menjawab (jaringan lambat/blokir), beri tahu pengguna
    // supaya tidak berputar tanpa akhir. Bisa dicoba lagi lewat "Muat ulang".
    LaunchedEffect(sessionKey) {
        delay(25_000)
        if (!resolved) onError("captcha_timeout")
    }

    Box(modifier.fillMaxWidth().height(92.dp), contentAlignment = Alignment.Center) {
        key(sessionKey) {
            AndroidView(
                modifier = Modifier.fillMaxWidth().height(92.dp),
                factory = { context ->
                    WebView(context).apply {
                        setBackgroundColor(Color.TRANSPARENT)
                        settings.javaScriptEnabled = true
                        settings.domStorageEnabled = true
                        settings.loadWithOverviewMode = true
                        settings.useWideViewPort = true
                        settings.allowFileAccess = false
                        settings.allowContentAccess = false
                        addJavascriptInterface(
                            TurnstileBridge(
                                onToken = { token -> mainHandler.post { resolved = true; onToken(token) } },
                                onError = { message -> mainHandler.post { resolved = true; onError(message) } },
                                onDisabled = { mainHandler.post { onDisabled() } }
                            ),
                            "AndroidTurnstile"
                        )
                        webViewClient = object : WebViewClient() {
                            override fun onPageStarted(view: WebView?, url: String?, favicon: android.graphics.Bitmap?) {
                                mainHandler.post { onLoading(true) }
                            }

                            private var challengeStarted = false

                            override fun onPageFinished(view: WebView?, url: String?) {
                                mainHandler.post { onLoading(false) }
                                // Halaman siap: jalankan tantangan sekali saja untuk ketukan ini.
                                if (challengeStarted) return
                                challengeStarted = true
                                mainHandler.postDelayed({
                                    evaluateJavascript(
                                        "window.__executeTurnstile && window.__executeTurnstile()",
                                        null
                                    )
                                }, 300)
                            }

                            override fun onReceivedError(
                                view: WebView?,
                                request: WebResourceRequest?,
                                error: WebResourceError?
                            ) {
                                if (request?.isForMainFrame == true) {
                                    mainHandler.post { onLoading(false) }
                                    mainHandler.post { resolved = true; onError("captcha_unreachable") }
                                }
                            }
                        }
                        // Selalu dikirim: halaman widget dimuat WebView (User-Agent
                        // browser), jadi tanpa header ini ngrok bisa menyisipkan halaman
                        // peringatan dan captcha tidak pernah termuat.
                        val headers = mapOf("ngrok-skip-browser-warning" to "true")
                        loadUrl(widgetUrl, headers)
                    }
                },
                onRelease = { view ->
                    view.removeJavascriptInterface("AndroidTurnstile")
                    view.stopLoading()
                    view.destroy()
                }
            )
        }
    }
}

/**
 * Kotak "Saya bukan robot" (ketukan native). Mengetuknya memulai verifikasi Cloudflare
 * sekali saja; setelah token masuk, kotak ini diganti tanda centang.
 */
@Composable
fun CaptchaTapBox(
    verified: Boolean,
    loading: Boolean,
    onClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    val shape = RoundedCornerShape(6.dp)
    val borderColor = if (verified) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outlineVariant

    Row(
        modifier
            .fillMaxWidth()
            .height(56.dp)
            .border(1.dp, borderColor, shape)
            .background(MaterialTheme.colorScheme.surface, shape)
            .clickable(enabled = !verified && !loading, onClick = onClick)
            .padding(horizontal = 14.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        Box(
            Modifier
                .size(24.dp)
                .border(1.5.dp, if (verified) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outline, RoundedCornerShape(4.dp)),
            contentAlignment = Alignment.Center
        ) {
            when {
                verified -> Icon(Icons.Default.Check, "Terverifikasi", tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(18.dp))
                loading -> CircularProgressIndicator(Modifier.size(16.dp), strokeWidth = 2.dp)
            }
        }

        Text(
            if (verified) "Verifikasi selesai" else "Saya bukan robot",
            fontSize = 14.sp,
            fontWeight = if (verified) FontWeight.SemiBold else FontWeight.Medium,
            color = if (verified) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurface
        )

        Text(
            "Cloudflare",
            fontSize = 11.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.padding(start = 2.dp)
        )
    }
}

/** Jembatan JS -> Kotlin. Metode harus anotasi @JavascriptInterface agar bisa dipanggil WebView. */
private class TurnstileBridge(
    private val onToken: (String) -> Unit,
    private val onError: (String) -> Unit,
    private val onDisabled: () -> Unit
) {
    @JavascriptInterface
    fun postToken(token: String) {
        if (token.isNotBlank()) onToken(token)
    }

    @JavascriptInterface
    fun postError(message: String) {
        onError(message)
    }

    @JavascriptInterface
    fun postDisabled() {
        onDisabled()
    }
}
