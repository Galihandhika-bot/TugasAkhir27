@file:OptIn(androidx.compose.foundation.layout.ExperimentalLayoutApi::class)

package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler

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
import androidx.compose.material3.Checkbox
import androidx.compose.material3.FilterChip
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateMapOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminBundle
import com.example.ukomp.data.admin.AdminBundleFnbItem
import com.example.ukomp.rupiah

/**
 * Bundling (G4): daftar, form tambah/ubah, pilih kategori room + durasi dan
 * item F&B beserta jumlahnya. Hapus = nonaktifkan bila bundle sudah beriwayat.
 */
@Composable
fun AdminBundlesScreen(
    state: AdminBundlesUiState,
    onRefresh: () -> Unit,
    onCreate: () -> Unit,
    onEdit: (Int) -> Unit,
    onCloseEditor: () -> Unit,
    onSave: (
        name: String,
        includedDescription: String,
        price: Long,
        roomCategoryId: Int?,
        durationHours: Int,
        isActive: Boolean,
        fnbItems: List<Pair<Int, Int>>
    ) -> Unit,
    onDelete: (Int) -> Unit,
    onDismissMessages: () -> Unit
) {
    val editing = state.editing

    // Back sistem menutup detail/editor dulu, bukan keluar aplikasi.
    BackHandler(enabled = editing != null) { onCloseEditor() }

    if (editing != null) {
        BundleEditor(
            state = state,
            bundle = editing,
            onBack = onCloseEditor,
            onSave = onSave,
            onDelete = onDelete,
            onDismissMessages = onDismissMessages
        )
        return
    }

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Bundling", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                if (state.bundles.isNotEmpty()) "${state.bundles.size} bundling" else "Belum ada bundling",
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
        Text("Tambah bundling", fontWeight = FontWeight.SemiBold)
    }

    Spacer(Modifier.height(10.dp))

    when {
        state.loading && state.bundles.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Memuat bundling…", fontSize = 13.sp)
            }
        }

        state.bundles.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Text(
                "Belum ada bundling di cabang ini. Tambahkan bundling pertama.",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(16.dp)
            )
        }

        else -> {
            state.bundles.forEach { bundle ->
                BundleRow(bundle) { onEdit(bundle.id) }
                Spacer(Modifier.height(8.dp))
            }
        }
    }
}

@Composable
private fun BundleRow(bundle: AdminBundle, onClick: () -> Unit) {
    Card(onClick = onClick, modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(bundle.name, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                Text(rupiah(bundle.price), fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
            }

            Text(
                buildString {
                    append(bundle.category?.name ?: bundle.room_type.ifBlank { "-" })
                    append(" · ")
                    append("${bundle.duration_hours} jam")
                    append(" · ")
                    append("${bundle.fnb_items?.size ?: 0} item F&B")
                },
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            Text(
                buildString {
                    append(if (bundle.is_active) "Aktif" else "Nonaktif")
                    append(" · ")
                    append("${bundle.bookings_count ?: 0} booking")
                },
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

@Composable
private fun BundleEditor(
    state: AdminBundlesUiState,
    bundle: AdminBundle,
    onBack: () -> Unit,
    onSave: (
        name: String,
        includedDescription: String,
        price: Long,
        roomCategoryId: Int?,
        durationHours: Int,
        isActive: Boolean,
        fnbItems: List<Pair<Int, Int>>
    ) -> Unit,
    onDelete: (Int) -> Unit,
    onDismissMessages: () -> Unit
) {
    var name by remember(bundle.id) { mutableStateOf(bundle.name) }
    var included by remember(bundle.id) { mutableStateOf(bundle.included_description) }
    var price by remember(bundle.id) { mutableStateOf(if (bundle.price > 0) bundle.price.toString() else "") }
    var duration by remember(bundle.id) { mutableStateOf(bundle.duration_hours.toString()) }
    var isActive by remember(bundle.id) { mutableStateOf(bundle.is_active) }
    var categoryId by remember(bundle.id) { mutableStateOf(bundle.room_category_id ?: bundle.category?.id) }
    var confirmDelete by remember { mutableStateOf(false) }

    // fnb_item_id -> quantity (0 = tidak dipilih)
    val picked = remember(bundle.id) {
        mutableStateMapOf<Int, Int>().apply {
            bundle.fnb_items?.forEach { item ->
                put(item.id, item.pivot?.quantity ?: item.quantity.coerceAtLeast(1))
            }
        }
    }

    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        TextButton(onClick = onBack) { Text("← Kembali", fontSize = 13.sp) }
        Spacer(Modifier.weight(1f))
        Text(
            if (bundle.id == 0) "Bundling baru" else "Bundling #${bundle.id}",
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
        label = { Text("Nama bundling") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))

    OutlinedTextField(
        value = included,
        onValueChange = { included = it.take(2000) },
        label = { Text("Rincian yang termasuk") },
        minLines = 2,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        OutlinedTextField(
            value = price,
            onValueChange = { price = it.filter(Char::isDigit).take(9) },
            label = { Text("Harga") },
            singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.weight(1f)
        )
        OutlinedTextField(
            value = duration,
            onValueChange = { duration = it.filter(Char::isDigit).take(2) },
            label = { Text("Durasi (jam)") },
            singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.weight(1f)
        )
    }

    Spacer(Modifier.height(8.dp))
    Text("Kategori room", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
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
    Text(
        "Tipe room mengikuti kategori yang dipilih.",
        fontSize = 11.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )

    Spacer(Modifier.height(8.dp))
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Text("Aktif (bisa dipesan)", fontSize = 12.sp)
        Switch(checked = isActive, onCheckedChange = { isActive = it })
    }

    Spacer(Modifier.height(10.dp))

    // Tombol simpan/hapus diletakkan SEBELUM daftar item F&B: daftar menu bisa
    // puluhan baris, dan tombol di bawahnya jadi tidak terjangkau.
    Button(
        onClick = {
            onSave(
                name,
                included,
                price.filter(Char::isDigit).toLongOrNull() ?: 0L,
                categoryId,
                duration.toIntOrNull() ?: 1,
                isActive,
                picked.entries.map { it.key to it.value }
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
        enabled = !state.busy && bundle.id != 0,
        modifier = Modifier.fillMaxWidth().height(46.dp)
    ) {
        Text("Hapus bundling", color = MaterialTheme.colorScheme.error)
    }

    Spacer(Modifier.height(10.dp))

    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Text("Item F&B termasuk", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
            Text(
                "Centang item lalu atur jumlahnya. Hanya item tersedia yang tampil.",
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
            Spacer(Modifier.height(8.dp))

            if (state.fnbItems.isEmpty()) {
                Text("Belum ada item F&B tersedia.", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            } else {
                state.fnbItems.forEach { item ->
                    val quantity = picked[item.id] ?: 0

                    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                        Checkbox(
                            checked = quantity > 0,
                            onCheckedChange = { checked ->
                                if (checked) picked[item.id] = 1 else picked.remove(item.id)
                            }
                        )
                        Column(Modifier.weight(1f)) {
                            Text(item.name, fontSize = 12.sp)
                            Text(
                                "${item.category?.name ?: "-"} · ${rupiah(item.price)}",
                                fontSize = 11.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                        TextButton(
                            onClick = { picked[item.id] = (quantity - 1).coerceAtLeast(1) },
                            enabled = quantity > 1
                        ) { Text("−", fontSize = 14.sp) }
                        Text("$quantity", fontSize = 12.sp)
                        TextButton(
                            onClick = { picked[item.id] = (quantity + 1).coerceAtMost(99) },
                            enabled = quantity > 0
                        ) { Text("+", fontSize = 14.sp) }
                    }
                }
            }
        }
    }

    if (confirmDelete) {
        AlertDialog(
            onDismissRequest = { confirmDelete = false },
            title = { Text("Hapus bundling?") },
            text = {
                Text(
                    "Bundling ${bundle.name} dihapus. Jika sudah pernah dipesan, bundling hanya akan dinonaktifkan.",
                    fontSize = 13.sp
                )
            },
            confirmButton = {
                TextButton(onClick = { confirmDelete = false; onDelete(bundle.id) }) {
                    Text("Hapus", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = { confirmDelete = false }) { Text("Batal") }
            }
        )
    }
}

