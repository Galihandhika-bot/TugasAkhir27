package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler

import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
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
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminRoomCategory
import com.example.ukomp.data.admin.AdminRoomFacility

/**
 * Kategori ruangan + fasilitas (G4).
 *
 * Kategori global; fasilitas dikelola di dalam editor kategori (tambah, ubah,
 * geser ↑/↓, hapus). Hapus kategori = nonaktifkan.
 */
@Composable
fun AdminRoomCategoriesScreen(
    state: AdminRoomCategoriesUiState,
    onRefresh: () -> Unit,
    onCreate: () -> Unit,
    onEdit: (AdminRoomCategory) -> Unit,
    onCloseEditor: () -> Unit,
    onSave: (
        name: String,
        pricePerHour: Long,
        isActive: Boolean,
        tvSizeInch: Int?,
        playstationCount: Int?,
        controllerCount: Int?,
        seatType: String,
        description: String,
        privacyType: String
    ) -> Unit,
    onDelete: (Int) -> Unit,
    onAddFacility: (name: String, description: String, isActive: Boolean) -> Unit,
    onUpdateFacility: (facilityId: Int, name: String, description: String, isActive: Boolean) -> Unit,
    onDeleteFacility: (Int) -> Unit,
    onMoveFacility: (Int, String) -> Unit,
    onDismissMessages: () -> Unit
) {
    val editing = state.editing

    // Back sistem menutup detail/editor dulu, bukan keluar aplikasi.
    BackHandler(enabled = editing != null) { onCloseEditor() }

    if (editing != null) {
        CategoryEditor(
            state = state,
            category = editing,
            onBack = onCloseEditor,
            onSave = onSave,
            onDelete = onDelete,
            onAddFacility = onAddFacility,
            onUpdateFacility = onUpdateFacility,
            onDeleteFacility = onDeleteFacility,
            onMoveFacility = onMoveFacility,
            onDismissMessages = onDismissMessages
        )
        return
    }

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Kategori ruangan", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                if (state.categories.isNotEmpty()) "${state.categories.size} kategori" else "Belum ada kategori",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        TextButton(onClick = onRefresh, enabled = !state.loading) {
            Text(if (state.loading) "Memuat…" else "Muat ulang", fontSize = 13.sp)
        }
    }

    Spacer(Modifier.height(8.dp))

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

    Button(onClick = onCreate, enabled = !state.busy, modifier = Modifier.fillMaxWidth().height(46.dp)) {
        Text("Tambah kategori", fontWeight = FontWeight.SemiBold)
    }

    Spacer(Modifier.height(10.dp))

    when {
        state.loading && state.categories.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Memuat kategori…", fontSize = 13.sp)
            }
        }

        state.categories.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Text(
                "Belum ada kategori ruangan. Tambahkan kategori pertama.",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(16.dp)
            )
        }

        else -> {
            state.categories.forEach { category ->
                CategoryRow(category) { onEdit(category) }
                Spacer(Modifier.height(8.dp))
            }
        }
    }
}

@Composable
private fun CategoryRow(category: AdminRoomCategory, onClick: () -> Unit) {
    Card(onClick = onClick, modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(category.name, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                Text(rupiahKategori(category.price_per_hour), fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
            }

            Text(
                buildString {
                    append(if (category.is_active) "Aktif" else "Nonaktif")
                    append(" · ")
                    append("${category.rooms_count ?: 0} room")
                    append(" · ")
                    append("${category.bundles_count ?: 0} bundling")
                    append(" · ")
                    append("${category.facilities_count ?: 0} fasilitas")
                },
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            val detail = listOfNotNull(
                category.tv_size_inch?.let { "$it inci" },
                category.playstation_count?.let { "$it PS" },
                category.controller_count?.let { "$it stik" },
                category.seat_type?.takeIf { it.isNotBlank() },
                if (category.privacy_type == "private") "Privat" else "Bersama"
            ).joinToString(" · ")

            if (detail.isNotBlank()) {
                Text(detail, fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }
    }
}

@Composable
private fun CategoryEditor(
    state: AdminRoomCategoriesUiState,
    category: AdminRoomCategory,
    onBack: () -> Unit,
    onSave: (
        name: String,
        pricePerHour: Long,
        isActive: Boolean,
        tvSizeInch: Int?,
        playstationCount: Int?,
        controllerCount: Int?,
        seatType: String,
        description: String,
        privacyType: String
    ) -> Unit,
    onDelete: (Int) -> Unit,
    onAddFacility: (name: String, description: String, isActive: Boolean) -> Unit,
    onUpdateFacility: (facilityId: Int, name: String, description: String, isActive: Boolean) -> Unit,
    onDeleteFacility: (Int) -> Unit,
    onMoveFacility: (Int, String) -> Unit,
    onDismissMessages: () -> Unit
) {
    var name by remember(category.id) { mutableStateOf(category.name) }
    var price by remember(category.id) {
        mutableStateOf(if (category.price_per_hour > 0) category.price_per_hour.toString() else "")
    }
    var tvSize by remember(category.id) { mutableStateOf(category.tv_size_inch?.toString() ?: "") }
    var playstation by remember(category.id) { mutableStateOf(category.playstation_count?.toString() ?: "") }
    var controller by remember(category.id) { mutableStateOf(category.controller_count?.toString() ?: "") }
    var seatType by remember(category.id) { mutableStateOf(category.seat_type ?: "") }
    var description by remember(category.id) { mutableStateOf(category.description ?: "") }
    var privacy by remember(category.id) { mutableStateOf(category.privacy_type.ifBlank { "shared" }) }
    var isActive by remember(category.id) { mutableStateOf(category.is_active) }
    var confirmDelete by remember { mutableStateOf(false) }

    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        TextButton(onClick = onBack) { Text("← Kembali", fontSize = 13.sp) }
        Spacer(Modifier.weight(1f))
        Text(
            if (category.id == 0) "Kategori baru" else "Kategori #${category.id}",
            fontSize = 12.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
    }

    Spacer(Modifier.height(6.dp))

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
        label = { Text("Nama kategori") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))

    OutlinedTextField(
        value = price,
        onValueChange = { price = it.filter(Char::isDigit).take(9) },
        label = { Text("Harga per jam") },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        OutlinedTextField(
            value = tvSize,
            onValueChange = { tvSize = it.filter(Char::isDigit).take(3) },
            label = { Text("TV (inci)") },
            singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.weight(1f)
        )
        OutlinedTextField(
            value = playstation,
            onValueChange = { playstation = it.filter(Char::isDigit).take(2) },
            label = { Text("PS") },
            singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.weight(1f)
        )
        OutlinedTextField(
            value = controller,
            onValueChange = { controller = it.filter(Char::isDigit).take(2) },
            label = { Text("Stik") },
            singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.weight(1f)
        )
    }

    Spacer(Modifier.height(8.dp))

    OutlinedTextField(
        value = seatType,
        onValueChange = { seatType = it.take(255) },
        label = { Text("Jenis tempat duduk") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))
    Text("Privasi", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        FilterChip(
            selected = privacy == "shared",
            onClick = { privacy = "shared" },
            label = { Text("Bersama", fontSize = 11.sp) }
        )
        FilterChip(
            selected = privacy == "private",
            onClick = { privacy = "private" },
            label = { Text("Privat", fontSize = 11.sp) }
        )
    }

    Spacer(Modifier.height(8.dp))

    OutlinedTextField(
        value = description,
        onValueChange = { description = it.take(500) },
        label = { Text("Deskripsi") },
        minLines = 2,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Text("Aktif (bisa dipilih saat tambah room)", fontSize = 12.sp)
        Switch(checked = isActive, onCheckedChange = { isActive = it })
    }

    Spacer(Modifier.height(8.dp))

    Button(
        onClick = {
            onSave(
                name,
                price.filter(Char::isDigit).toLongOrNull() ?: 0L,
                isActive,
                tvSize.toIntOrNull(),
                playstation.toIntOrNull(),
                controller.toIntOrNull(),
                seatType,
                description,
                privacy
            )
        },
        enabled = !state.busy,
        modifier = Modifier.fillMaxWidth().height(46.dp)
    ) {
        Text("Simpan perubahan", fontWeight = FontWeight.SemiBold)
    }

    Spacer(Modifier.height(8.dp))

    OutlinedButton(
        onClick = { confirmDelete = true },
        enabled = !state.busy && category.id != 0,
        modifier = Modifier.fillMaxWidth().height(46.dp)
    ) {
        Text("Hapus kategori", color = MaterialTheme.colorScheme.error)
    }

    Spacer(Modifier.height(10.dp))

    FacilityPanel(
        categoryId = category.id,
        facilities = state.facilities,
        busy = state.busy,
        onAdd = onAddFacility,
        onUpdate = onUpdateFacility,
        onDelete = onDeleteFacility,
        onMove = onMoveFacility
    )

    if (confirmDelete) {
        AlertDialog(
            onDismissRequest = { confirmDelete = false },
            title = { Text("Hapus kategori?") },
            text = {
                Text(
                    "Kategori ${category.name} akan dinonaktifkan. Room dan bundling yang memakainya tetap utuh.",
                    fontSize = 13.sp
                )
            },
            confirmButton = {
                TextButton(onClick = { confirmDelete = false; onDelete(category.id) }) {
                    Text("Nonaktifkan", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = { confirmDelete = false }) { Text("Batal") }
            }
        )
    }
}

@Composable
private fun FacilityPanel(
    categoryId: Int,
    facilities: List<AdminRoomFacility>,
    busy: Boolean,
    onAdd: (name: String, description: String, isActive: Boolean) -> Unit,
    onUpdate: (facilityId: Int, name: String, description: String, isActive: Boolean) -> Unit,
    onDelete: (Int) -> Unit,
    onMove: (Int, String) -> Unit
) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Text("Fasilitas", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
            Text(
                "Urutan di sini yang tampil di aplikasi pelanggan.",
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            if (categoryId == 0) {
                Spacer(Modifier.height(8.dp))
                Text("Simpan kategori dulu sebelum menambah fasilitas.", fontSize = 12.sp)
                return@Column
            }

            Spacer(Modifier.height(8.dp))

            if (facilities.isEmpty()) {
                Text("Belum ada fasilitas.", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            } else {
                facilities.forEachIndexed { index, facility ->
                    FacilityRow(
                        facility = facility,
                        first = index == 0,
                        last = index == facilities.lastIndex,
                        busy = busy,
                        onUpdate = onUpdate,
                        onDelete = onDelete,
                        onMove = onMove
                    )
                    Spacer(Modifier.height(6.dp))
                }
            }

            Spacer(Modifier.height(4.dp))

            var newName by remember { mutableStateOf("") }
            var newDescription by remember { mutableStateOf("") }
            var newActive by remember { mutableStateOf(true) }

            OutlinedTextField(
                value = newName,
                onValueChange = { newName = it.take(255) },
                label = { Text("Nama fasilitas baru") },
                singleLine = true,
                modifier = Modifier.fillMaxWidth()
            )
            Spacer(Modifier.height(6.dp))
            OutlinedTextField(
                value = newDescription,
                onValueChange = { newDescription = it.take(255) },
                label = { Text("Keterangan (opsional)") },
                singleLine = true,
                modifier = Modifier.fillMaxWidth()
            )
            Spacer(Modifier.height(6.dp))
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text("Tampilkan di aplikasi", fontSize = 12.sp)
                Switch(checked = newActive, onCheckedChange = { newActive = it })
            }
            Spacer(Modifier.height(6.dp))
            OutlinedButton(
                onClick = {
                    onAdd(newName, newDescription, newActive)
                    newName = ""
                    newDescription = ""
                    newActive = true
                },
                enabled = !busy && newName.isNotBlank(),
                modifier = Modifier.fillMaxWidth().height(42.dp)
            ) {
                Text("Tambah fasilitas", fontSize = 13.sp)
            }
        }
    }
}

@Composable
private fun FacilityRow(
    facility: AdminRoomFacility,
    first: Boolean,
    last: Boolean,
    busy: Boolean,
    onUpdate: (facilityId: Int, name: String, description: String, isActive: Boolean) -> Unit,
    onDelete: (Int) -> Unit,
    onMove: (Int, String) -> Unit
) {
    var editing by remember(facility.id) { mutableStateOf(false) }
    var confirmDelete by remember(facility.id) { mutableStateOf(false) }

    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        Column(Modifier.weight(1f)) {
            Text(facility.name, fontSize = 13.sp)
            Text(
                buildString {
                    append("Urutan ${facility.sort_order + 1}")
                    if (!facility.is_active) append(" · Nonaktif")
                    facility.description?.takeIf { it.isNotBlank() }?.let { append(" · $it") }
                },
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }

        TextButton(onClick = { onMove(facility.id, "up") }, enabled = !busy && !first) {
            Text("↑", fontSize = 13.sp)
        }
        TextButton(onClick = { onMove(facility.id, "down") }, enabled = !busy && !last) {
            Text("↓", fontSize = 13.sp)
        }
        TextButton(onClick = { editing = true }, enabled = !busy) { Text("Ubah", fontSize = 12.sp) }
        TextButton(onClick = { confirmDelete = true }, enabled = !busy) {
            Text("Hapus", fontSize = 12.sp, color = MaterialTheme.colorScheme.error)
        }
    }

    if (editing) {
        var name by remember(facility.id) { mutableStateOf(facility.name) }
        var description by remember(facility.id) { mutableStateOf(facility.description ?: "") }
        var isActive by remember(facility.id) { mutableStateOf(facility.is_active) }

        AlertDialog(
            onDismissRequest = { editing = false },
            title = { Text("Ubah fasilitas") },
            text = {
                Column {
                    OutlinedTextField(
                        value = name,
                        onValueChange = { name = it.take(255) },
                        label = { Text("Nama") },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                    Spacer(Modifier.height(8.dp))
                    OutlinedTextField(
                        value = description,
                        onValueChange = { description = it.take(255) },
                        label = { Text("Keterangan") },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                    Spacer(Modifier.height(8.dp))
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                        Text("Tampilkan di aplikasi", fontSize = 12.sp)
                        Switch(checked = isActive, onCheckedChange = { isActive = it })
                    }
                }
            },
            confirmButton = {
                TextButton(onClick = {
                    editing = false
                    onUpdate(facility.id, name, description, isActive)
                }) { Text("Simpan") }
            },
            dismissButton = {
                TextButton(onClick = { editing = false }) { Text("Batal") }
            }
        )
    }

    if (confirmDelete) {
        AlertDialog(
            onDismissRequest = { confirmDelete = false },
            title = { Text("Hapus fasilitas?") },
            text = { Text("Fasilitas ${facility.name} akan dihapus dari kategori ini.", fontSize = 13.sp) },
            confirmButton = {
                TextButton(onClick = { confirmDelete = false; onDelete(facility.id) }) {
                    Text("Hapus", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = { confirmDelete = false }) { Text("Batal") }
            }
        )
    }
}

private fun rupiahKategori(value: Long): String = "Rp%,d".format(value).replace(',', '.')
