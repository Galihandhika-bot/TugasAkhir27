package com.example.ukomp.ui.admin

import android.Manifest
import android.content.pm.PackageManager
import android.graphics.Bitmap
import android.os.SystemClock
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.camera.core.Camera
import androidx.camera.core.CameraSelector
import androidx.camera.core.ImageAnalysis
import androidx.camera.core.ImageProxy
import androidx.camera.core.Preview
import androidx.camera.lifecycle.ProcessCameraProvider
import androidx.camera.view.PreviewView
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.BoxScope
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.core.content.ContextCompat
import androidx.lifecycle.compose.LocalLifecycleOwner
import kotlinx.coroutines.delay
import com.google.mlkit.vision.barcode.BarcodeScanner
import com.google.mlkit.vision.barcode.BarcodeScannerOptions
import com.google.mlkit.vision.barcode.BarcodeScanning
import com.google.mlkit.vision.barcode.common.Barcode
import com.google.mlkit.vision.common.InputImage
import java.util.concurrent.Executors
import java.util.concurrent.atomic.AtomicBoolean

/**
 * Pratinjau kamera + pembaca QR (CameraX + ML Kit).
 *
 * Hanya format QR yang dibaca dan kode yang sama diabaikan 3 detik supaya
 * satu tiket tidak memicu lookup berulang selama kamera masih mengarah ke QR.
 *
 * @param overlay konten yang ditumpuk di atas pratinjau (bingkai bidik, banner
 *   status). Dipakai layar scan agar tampilannya sama dengan scanner di web.
 * @param torchOn status flash; diubah lewat [onTorchAvailable] bila kamera
 *   benar-benar punya lampu.
 * @param previewHeight tinggi pratinjau. Layar scan memakai tinggi lebih kecil
 *   saat kamera mati supaya kotak hitam kosong tidak mendorong tombol utama
 *   ke bawah lipatan.
 */
@Composable
fun QrScanCamera(
    onCode: (String) -> Unit,
    modifier: Modifier = Modifier,
    previewHeight: Dp = 300.dp,
    enabled: Boolean = true,
    torchOn: Boolean = false,
    onTorchAvailable: (Boolean) -> Unit = {},
    statusText: String = "Arahkan kamera ke QR tiket",
    overlay: @Composable BoxScope.() -> Unit = {},
    onFrame: (Boolean) -> Unit = {}
) {
    val context = LocalContext.current

    var granted by remember {
        mutableStateOf(
            ContextCompat.checkSelfPermission(context, Manifest.permission.CAMERA) ==
                PackageManager.PERMISSION_GRANTED
        )
    }
    var askedOnce by remember { mutableStateOf(false) }
    var failure by remember { mutableStateOf<String?>(null) }

    val permissionLauncher = rememberLauncherForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { result -> granted = result }

    LaunchedEffect(Unit) {
        if (!granted && !askedOnce) {
            askedOnce = true
            permissionLauncher.launch(Manifest.permission.CAMERA)
        }
    }

    if (!granted) {
        Card(modifier.fillMaxWidth()) {
            Column(Modifier.padding(16.dp), horizontalAlignment = Alignment.CenterHorizontally) {
                Text("Izin kamera belum diberikan", fontWeight = FontWeight.SemiBold)
                Spacer(Modifier.height(6.dp))
                Text(
                    "Scan QR memakai kamera. Tanpa izin kamera, tiket masih bisa dicari lewat kode manual.",
                    fontSize = 13.sp,
                    textAlign = TextAlign.Center,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Spacer(Modifier.height(12.dp))
                Button(onClick = { permissionLauncher.launch(Manifest.permission.CAMERA) }) {
                    Text("Izinkan kamera")
                }
            }
        }
        return
    }

    val lifecycleOwner = LocalLifecycleOwner.current
    val executor = remember { Executors.newSingleThreadExecutor() }
    val scanner = remember {
        BarcodeScanning.getClient(
            BarcodeScannerOptions.Builder()
                .setBarcodeFormats(Barcode.FORMAT_QR_CODE)
                .build()
        )
    }
    val gate = remember { DuplicateGate() }

    val previewView = remember {
        PreviewView(context).apply {
            scaleType = PreviewView.ScaleType.FILL_CENTER
            implementationMode = PreviewView.ImplementationMode.COMPATIBLE
        }
    }

    var camera by remember { mutableStateOf<Camera?>(null) }

    // Bingkai terakhir yang terlihat. Tanpa ini, menghentikan kamera membuat
    // pratinjau hitam kosong dan admin kehilangan konteks posisi QR terakhir.
    var lastFrame by remember { mutableStateOf<Bitmap?>(null) }

    // Ambil cuplikan berkala selama kamera hidup, bukan hanya saat dilepas.
    // `previewView.bitmap` bisa kosong tepat pada saat unbind (surface sudah
    // dilepas), dan itulah yang membuat tombol Stop dulu menampilkan layar kosong.
    LaunchedEffect(enabled, previewView) {
        if (!enabled) return@LaunchedEffect

        while (true) {
            delay(1_200)
            previewView.bitmap?.let { frame -> lastFrame = frame }
        }
    }

    LaunchedEffect(enabled) {
        if (!enabled) failure = null
    }

    DisposableEffect(lifecycleOwner, enabled) {
        val providerFuture = ProcessCameraProvider.getInstance(context)

        if (enabled) {
            providerFuture.addListener({
                try {
                    val provider = providerFuture.get()
                    val preview = Preview.Builder().build().also {
                        it.setSurfaceProvider(previewView.surfaceProvider)
                    }
                    val analysis = ImageAnalysis.Builder()
                        .setBackpressureStrategy(ImageAnalysis.STRATEGY_KEEP_ONLY_LATEST)
                        .build()
                        .also {
                            it.setAnalyzer(
                                executor,
                                QrAnalyzer(scanner) { raw ->
                                    if (gate.accept(raw)) ContextCompat.getMainExecutor(context)
                                        .execute { onCode(raw) }
                                }
                            )
                        }

                    provider.unbindAll()
                    camera = provider.bindToLifecycle(
                        lifecycleOwner,
                        CameraSelector.DEFAULT_BACK_CAMERA,
                        preview,
                        analysis
                    )
                    onTorchAvailable(camera?.cameraInfo?.hasFlashUnit() == true)
                    failure = null
                } catch (throwable: Throwable) {
                    camera = null
                    onTorchAvailable(false)
                    failure = "Kamera tidak dapat dibuka: ${throwable.message ?: "tidak diketahui"}"
                }
            }, ContextCompat.getMainExecutor(context))
        }

        onDispose {
            // Ambil gambar sebelum kamera dilepas: sesudah unbindAll PreviewView
            // kembali hitam dan `bitmap` tidak lagi berisi apa pun.
            if (enabled) lastFrame = runCatching { previewView.bitmap }.getOrNull()
            runCatching { providerFuture.get().unbindAll() }
            camera = null
        }
    }

    // Flash mengikuti state layar; tidak semua kamera punya lampu.
    LaunchedEffect(torchOn, camera) {
        val bound = camera ?: return@LaunchedEffect
        if (bound.cameraInfo.hasFlashUnit()) {
            runCatching { bound.cameraControl.enableTorch(torchOn) }
        }
    }

    // Beri tahu layar pemanggil apakah ada cuplikan untuk menggantikan placeholder.
    LaunchedEffect(lastFrame) {
        onFrame(lastFrame != null)
    }

    DisposableEffect(Unit) {
        onDispose {
            scanner.close()
            executor.shutdown()
        }
    }

    Box(modifier.fillMaxWidth()) {
        AndroidView(
            factory = { previewView },
            modifier = Modifier
                .fillMaxWidth()
                .height(previewHeight)
                .background(Color.Black)
        )

        // Kamera berhenti: tampilkan bingkai terakhir yang sempat terbaca, diredupkan
        // sedikit supaya teks putih "Kamera belum aktif" tetap terbaca.
        if (!enabled) {
            lastFrame?.let { frame ->
                Image(
                    bitmap = frame.asImageBitmap(),
                    contentDescription = null,
                    contentScale = ContentScale.Crop,
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(previewHeight)
                )
                Box(
                    Modifier
                        .fillMaxWidth()
                        .height(previewHeight)
                        .background(Color.Black.copy(alpha = 0.45f))
                )
            }
        }

        if (enabled) {
            overlay()
        }

        // Saat kamera mati, layar pemanggil yang menampilkan placeholder (bingkai +
        // petunjuk), jadi jangan menulis label kedua di sini — kecuali ada cuplikan
        // terakhir: itu perlu keterangan bahwa yang terlihat adalah bingkai beku.
        if (enabled || failure != null) {
            Column(
                Modifier
                    .align(Alignment.BottomCenter)
                    .fillMaxWidth()
                    .padding(12.dp),
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                Text(
                    failure ?: statusText,
                    fontSize = 12.sp,
                    color = Color.White,
                    textAlign = TextAlign.Center
                )
            }
        } else if (lastFrame != null) {
            Column(
                Modifier
                    .align(Alignment.BottomCenter)
                    .fillMaxWidth()
                    .padding(12.dp),
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                Text(
                    "Cuplikan terakhir · kamera berhenti",
                    fontSize = 12.sp,
                    color = Color.White,
                    textAlign = TextAlign.Center
                )
            }
        }
    }
}

/** Abaikan kode yang sama selama 3 detik agar kamera tidak memicu API berulang. */
private class DuplicateGate {
    private var last: String? = null
    private var at = 0L

    @Synchronized
    fun accept(code: String): Boolean {
        val now = SystemClock.elapsedRealtime()
        val isNew = code != last || now - at > 3_000

        if (isNew) {
            last = code
            at = now
        }

        return isNew
    }
}

/** Satu gambar dianalisis pada satu waktu; kamera tetap jalan tanpa menumpuk frame. */
private class QrAnalyzer(
    private val scanner: BarcodeScanner,
    private val onCode: (String) -> Unit
) : ImageAnalysis.Analyzer {

    private val busy = AtomicBoolean(false)

    override fun analyze(image: ImageProxy) {
        val media = image.image

        if (media == null || !busy.compareAndSet(false, true)) {
            image.close()
            return
        }

        scanner.process(InputImage.fromMediaImage(media, image.imageInfo.rotationDegrees))
            .addOnSuccessListener { barcodes ->
                barcodes.firstOrNull { !it.rawValue.isNullOrBlank() }?.rawValue?.let(onCode)
            }
            .addOnCompleteListener {
                busy.set(false)
                image.close()
            }
    }
}
