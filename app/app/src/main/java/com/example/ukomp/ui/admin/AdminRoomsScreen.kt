@file:OptIn(androidx.compose.foundation.layout.ExperimentalLayoutApi::class)

package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler

import android.content.Context
import android.net.Uri
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.PickVisualMediaRequest
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.FilterChip
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.content.FileProvider
import com.example.ukomp.data.admin.AdminRoom
import com.example.ukomp.data.model.RoomPhotoItem
import com.example.ukomp.ui.components.LocalRoomImage
import com.example.ukomp.ui.components.RoomImageCache
import com.example.ukomp.ui.components.RoomThumbnail
import java.io.File
import com.example.ukomp.rupiah

/**
 * Katalog ruangan: daftar, form tambah/ubah, dan pengelolaan foto
 * (unggah dari galeri atau kamera, jadikan cover, geser, hapus).
 */
@Composable
fun AdminRoomsScreen(
    state: AdminRoomsUiState,
    onRefresh: () -> Unit,
    onQueryChange: (String) -> Unit,
    onStatusChange: (String) -> Unit,
    onCreate: () -> Unit,
    onEdit: (Int) -> Unit,
    onCloseEditor: () -> Unit,
    onSave: (name: String, categoryId: Int?, pricePerHour: Long, quantity: Int, status: String, isClosed: Boolean) -> Unit,
    onDelete: (Int) -> Unit,
    onUploadPhotos: (List<Uri>) -> Unit,
    onRemovePendingPhoto: (Uri) -> Unit,
    onSetCover: (Int) -> Unit,
    onMovePhoto: (Int, String) -> Unit,
    onDeletePhoto: (Int) -> Unit,
    onDismissMessages: () -> Unit
) {
    val editing = state.editing

    // Back sistem menutup detail/editor dulu, bukan keluar aplikasi.
    BackHandler(enabled = editing != null) { onCloseEditor() }

    if (editing != null) {
        RoomEditor(
            state = state,
            room = editing,
            pendingPhotos = state.pendingPhotos,
            onSave = onSave,
            onDelete = onDelete,
            onUploadPhotos = onUploadPhotos,
            onRemovePendingPhoto = onRemovePendingPhoto,
            onSetCover = onSetCover,
            onMovePhoto = onMovePhoto,
            onDeletePhoto = onDeletePhoto,
            onDismissMessages = onDismissMessages
        )
        return
    }

    AdminScreenHeader(
        title = "Ruangan",
        subtitle = if (state.rooms.isNotEmpty()) "${state.rooms.size} room" else "Belum ada room",
        loading = state.loading,
        // Muat ulang = kesempatan kedua untuk foto yang sempat gagal dimuat.
        onRefresh = {
            RoomImageCache.refresh()
            onRefresh()
        }
    )

    Spacer(Modifier.height(12.dp))

    if (state.notice != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.notice ?: "", fontSize = 12.sp, color = MaterialTheme.colorScheme.primary, modifier = Modifier.padding(12.dp))
        }
        Spacer(Modifier.height(8.dp))
    }

    if (state.error != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.error ?: "", fontSize = 12.sp, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(12.dp))
        }
        Spacer(Modifier.height(8.dp))
    }

    OutlinedTextField(
        value = state.query,
        onValueChange = onQueryChange,
        label = { Text("Cari room (nama atau tipe)") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(6.dp))

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        listOf(
            "" to "Semua",
            "available" to "Tersedia",
            "maintenance" to "Perbaikan",
            "unavailable" to "Tidak tersedia"
        ).forEach { (value, label) ->
            FilterChip(
                selected = state.statusFilter == value,
                onClick = { onStatusChange(value) },
                label = { Text(label, fontSize = 11.sp) }
            )
        }
    }

    Spacer(Modifier.height(10.dp))

    when {
        state.loading && state.rooms.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Memuat room…", fontSize = 13.sp)
            }
        }

        state.rooms.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Text(
                if (state.query.isNotBlank() || state.statusFilter.isNotBlank()) {
                    "Tidak ada room yang cocok dengan pencarian/filter. Kosongkan filter untuk melihat semua room."
                } else {
                    "Belum ada room di cabang ini. Tambahkan room pertama."
                },
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(16.dp)
            )
        }

        else -> {
            // Urutkan menurut tingkatan harga (REGULAR → DELUXE → VVIP), supaya
            // daftar terbaca sebagai tangga kelas room. Server mengirim sesuai urutan
            // pembuatan, sehingga DELUXE bisa tampil sebelum REGULAR.
            state.rooms
                .sortedWith(compareBy({ it.price_per_hour }, { it.name }))
                .forEach { room ->
                    RoomRow(room) { onEdit(room.id) }
                    Spacer(Modifier.height(8.dp))
                }
        }
    }

    // Tombol tambah di bawah hasil: staf melihat isi daftar lebih dulu, lalu
    // menemukan satu tindakan menambah di tempat yang sama pada semua layar.
    Spacer(Modifier.height(AdminAddButtonGap))
    AdminAddButton(text = "Tambah room", enabled = !state.busy, onClick = onCreate)
}

@Composable
private fun RoomRow(room: AdminRoom, onClick: () -> Unit) {
    Card(onClick = onClick, modifier = Modifier.fillMaxWidth()) {
        Row(Modifier.padding(14.dp), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            RoomThumbnail(
                url = room.cover_url,
                contentDescription = "Foto ${room.name}",
                modifier = Modifier.size(64.dp)
            )

            Column(Modifier.fillMaxWidth()) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text(room.name, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                    Text(rupiah(room.price_per_hour), fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                }
                Text(
                    "${room.type.ifBlank { room.category?.name ?: "-" }} · ${room.quantity ?: 0} unit",
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Text(
                    buildString {
                        append(if (room.is_closed) "Ditutup" else roomStatusLabel(room.status))
                        append(" · ")
                        append("${room.photos?.size ?: 0} foto")
                    },
                    fontSize = 11.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
    }
}

@Composable
private fun RoomEditor(
    state: AdminRoomsUiState,
    room: AdminRoom,
    pendingPhotos: List<Uri>,
    onSave: (name: String, categoryId: Int?, pricePerHour: Long, quantity: Int, status: String, isClosed: Boolean) -> Unit,
    onDelete: (Int) -> Unit,
    onUploadPhotos: (List<Uri>) -> Unit,
    onRemovePendingPhoto: (Uri) -> Unit,
    onSetCover: (Int) -> Unit,
    onMovePhoto: (Int, String) -> Unit,
    onDeletePhoto: (Int) -> Unit,
    onDismissMessages: () -> Unit
) {
    val context = LocalContext.current
    var name by remember(room.id) { mutableStateOf(room.name) }
    var price by remember(room.id) {
        mutableStateOf(if (room.price_per_hour > 0) room.price_per_hour.toString() else "")
    }
    var quantity by remember(room.id) { mutableStateOf(if (room.id == 0) "1" else (room.quantity ?: 1).toString()) }
    var status by remember(room.id) { mutableStateOf(room.status.ifBlank { "Available" }) }
    var isClosed by remember(room.id) { mutableStateOf(room.is_closed) }
    var categoryId by remember(room.id) { mutableStateOf(room.room_category_id ?: room.category?.id) }
    var confirmDelete by remember { mutableStateOf(false) }
    var photoToDelete by remember { mutableStateOf<RoomPhotoItem?>(null) }
    var cameraUri by remember { mutableStateOf<Uri?>(null) }

    val gallery = rememberLauncherForActivityResult(
        ActivityResultContracts.PickMultipleVisualMedia(8)
    ) { uris -> if (uris.isNotEmpty()) onUploadPhotos(uris) }

    val camera = rememberLauncherForActivityResult(
        ActivityResultContracts.TakePicture()
    ) { saved ->
        val uri = cameraUri

        if (saved && uri != null) {
            onUploadPhotos(listOf(uri))
        }
        cameraUri = null
    }

    // Tidak ada tombol kembali di sini: satu-satunya tombol kembali adalah baris
    // milik SubScreen di atas ("← Kembali ke daftar room"), supaya tidak ada dua
    // tombol yang terlihat sama tetapi menuju tempat berbeda.
    Text(
        if (room.id == 0) "Room baru" else "Ubah ${room.name}",
        fontSize = 15.sp,
        fontWeight = FontWeight.SemiBold
    )

    Spacer(Modifier.height(10.dp))

    if (state.notice != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.notice ?: "", fontSize = 12.sp, color = MaterialTheme.colorScheme.primary, modifier = Modifier.padding(12.dp))
        }
        Spacer(Modifier.height(8.dp))
    }

    if (state.error != null) {
        Card(Modifier.fillMaxWidth()) {
            Text(state.error ?: "", fontSize = 12.sp, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(12.dp))
        }
        TextButton(onClick = onDismissMessages) { Text("Tutup pesan", fontSize = 12.sp) }
    }

    OutlinedTextField(
        value = name,
        onValueChange = { name = it.take(255) },
        label = { Text("Nama room") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))

    if (state.categories.isNotEmpty()) {
        Text("Kategori", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        FlowRow(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(6.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp)
    ) {
            state.categories.forEach { category ->
                FilterChip(
                    selected = categoryId == category.id,
                    onClick = { categoryId = category.id },
                    label = { Text(category.name, fontSize = 11.sp) }
                )
            }
        }
        Spacer(Modifier.height(8.dp))
    }

    OutlinedTextField(
        value = price,
        onValueChange = { price = it.filter(Char::isDigit).take(9) },
        label = { Text("Harga per jam") },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))

    OutlinedTextField(
        value = quantity,
        onValueChange = { quantity = it.filter(Char::isDigit).take(3) },
        label = { Text("Jumlah unit") },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))
    Text("Status", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    FlowRow(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(6.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp)
    ) {
        listOf("Available", "Maintenance", "Unavailable").forEach { option ->
            FilterChip(
                selected = status == option,
                onClick = { status = option },
                label = { Text(roomStatusLabel(option), fontSize = 11.sp) }
            )
        }
    }

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Text("Tutup room (tidak bisa dipesan)", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Switch(checked = isClosed, onCheckedChange = { isClosed = it })
    }

    Spacer(Modifier.height(10.dp))

    Button(
        onClick = {
            onSave(
                name,
                categoryId,
                price.toLongOrNull() ?: 0L,
                quantity.toIntOrNull() ?: 1,
                status,
                isClosed
            )
        },
        enabled = !state.busy,
        modifier = Modifier.fillMaxWidth().height(46.dp)
    ) {
        if (state.busy) {
            CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
        } else {
            Text(if (room.id == 0) "Simpan room" else "Simpan perubahan", fontWeight = FontWeight.SemiBold)
        }
    }

    // Bagian foto tampil untuk room baru maupun room yang sudah ada. Dulu bagian
    // ini hanya muncul saat room.id != 0, sehingga tidak ada cara menambahkan foto
    // pada room yang baru dibuat.
    Spacer(Modifier.height(16.dp))
    Text("Foto room", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
    Spacer(Modifier.height(6.dp))

    Text(
        if (room.id == 0) {
            "Foto yang dipilih akan diunggah otomatis setelah room disimpan. Maksimal 8 foto."
        } else {
            "Foto pertama otomatis menjadi cover. Maksimal 8 foto per room."
        },
        fontSize = 11.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )
    Spacer(Modifier.height(8.dp))

    if (room.id == 0) {
        if (pendingPhotos.isEmpty()) {
            Text("Belum ada foto dipilih.", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        } else {
            pendingPhotos.forEach { uri ->
                Card(Modifier.fillMaxWidth()) {
                    Row(
                        Modifier.padding(10.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(10.dp)
                    ) {
                        LocalRoomImage(
                            uri = uri,
                            contentDescription = "Foto baru",
                            modifier = Modifier.size(56.dp)
                        )

                        Column(Modifier.weight(1f)) {
                            Text("Siap diunggah", fontSize = 12.sp)
                            Text(
                                "Foto baru",
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }

                        TextButton(onClick = { onRemovePendingPhoto(uri) }, enabled = !state.busy) {
                            Text("Hapus", fontSize = 11.sp, color = MaterialTheme.colorScheme.error)
                        }
                    }
                }
                Spacer(Modifier.height(6.dp))
            }
        }
    } else {
        val photos = room.photos.orEmpty()

        if (photos.isEmpty()) {
            Text("Belum ada foto.", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Spacer(Modifier.height(8.dp))
        } else {
            photos.forEach { photo ->
                Card(Modifier.fillMaxWidth()) {
                    Row(Modifier.padding(10.dp), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        RoomThumbnail(
                            url = photo.url,
                            contentDescription = photo.alt_text,
                            modifier = Modifier.size(56.dp)
                        )

                        Column(Modifier.weight(1f)) {
                            Text(
                                photo.alt_text ?: "Foto #${photo.id}",
                                fontSize = 12.sp,
                                maxLines = 1
                            )
                            Text(
                                if (photo.is_cover) "Cover" else "Urutan ${(photo.sort_order ?: 0) + 1}",
                                fontSize = 11.sp,
                                color = if (photo.is_cover) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }

                        Column(horizontalAlignment = Alignment.End) {
                            Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                                TextButton(onClick = { onMovePhoto(photo.id, "up") }, enabled = !state.busy) {
                                    Text("↑", fontSize = 13.sp)
                                }
                                TextButton(onClick = { onMovePhoto(photo.id, "down") }, enabled = !state.busy) {
                                    Text("↓", fontSize = 13.sp)
                                }
                            }
                            Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                                TextButton(
                                    onClick = { onSetCover(photo.id) },
                                    enabled = !state.busy && !photo.is_cover
                                ) { Text("Cover", fontSize = 11.sp) }

                                TextButton(
                                    onClick = { photoToDelete = photo },
                                    enabled = !state.busy
                                ) { Text("Hapus", fontSize = 11.sp, color = MaterialTheme.colorScheme.error) }
                            }
                        }
                    }
                }
                Spacer(Modifier.height(6.dp))
            }
        }
    }

    // Tombol menambah foto juga di bawah hasil: daftar foto lebih dulu,
    // baru dua cara menambahnya (galeri atau kamera).
    Spacer(Modifier.height(8.dp))

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        OutlinedButton(
            onClick = { gallery.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)) },
            enabled = !state.busy,
            modifier = Modifier.weight(1f)
        ) { Text("Tambah dari galeri", fontSize = 13.sp) }

        OutlinedButton(
            onClick = {
                val uri = createCameraUri(context)
                cameraUri = uri

                if (uri != null) {
                    camera.launch(uri)
                }
            },
            enabled = !state.busy,
            modifier = Modifier.weight(1f)
        ) { Text("Ambil foto", fontSize = 13.sp) }
    }

    if (room.id != 0) {
        Spacer(Modifier.height(12.dp))
        OutlinedButton(
            onClick = { confirmDelete = true },
            enabled = !state.busy,
            modifier = Modifier.fillMaxWidth()
        ) { Text("Hapus room", fontSize = 13.sp, color = MaterialTheme.colorScheme.error) }
    }

    if (confirmDelete) {
        AlertDialog(
            onDismissRequest = { confirmDelete = false },
            title = { Text("Hapus room?") },
            text = {
                Text(
                    "Room ${room.name} akan dihapus. Room dengan riwayat booking hanya dinonaktifkan.",
                    fontSize = 13.sp
                )
            },
            confirmButton = {
                TextButton(onClick = { confirmDelete = false; onDelete(room.id) }) {
                    Text("Hapus", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = { confirmDelete = false }) { Text("Batal") }
            }
        )
    }

    photoToDelete?.let { photo ->
        AlertDialog(
            onDismissRequest = { photoToDelete = null },
            title = { Text("Hapus foto?") },
            text = { Text("Foto ini akan dihapus dari room ${room.name}.", fontSize = 13.sp) },
            confirmButton = {
                TextButton(onClick = { photoToDelete = null; onDeletePhoto(photo.id) }) {
                    Text("Hapus", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = { photoToDelete = null }) { Text("Batal") }
            }
        )
    }
}

/** File sementara untuk kamera, dibagikan lewat FileProvider (`cache/camera`). */
private fun createCameraUri(context: Context): Uri? = try {
    val file = File(File(context.cacheDir, "camera"), "room-${System.currentTimeMillis()}.jpg")
    file.parentFile?.mkdirs()

    FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", file)
} catch (_: Throwable) {
    null
}


private fun roomStatusLabel(status: String): String = when (status) {
    "Available" -> "Tersedia"
    "Maintenance" -> "Perawatan"
    "Unavailable" -> "Tidak tersedia"
    else -> status
}
