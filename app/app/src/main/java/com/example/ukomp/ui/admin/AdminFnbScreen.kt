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
import com.example.ukomp.data.admin.AdminFnbCategory
import com.example.ukomp.data.admin.AdminFnbItem
import com.example.ukomp.rupiah

/**
 * F&B (G4): kategori dan item, tanpa foto.
 *
 * Dua panel di satu layar — "Kategori" dan "Item" — karena item selalu butuh
 * kategori, jadi admin tidak perlu mondar-mandir antar dua menu.
 */
@Composable
fun AdminFnbScreen(
    state: AdminFnbUiState,
    onRefresh: () -> Unit,
    onFilterItems: (Int?) -> Unit,
    onCreateCategory: () -> Unit,
    onEditCategory: (AdminFnbCategory) -> Unit,
    onCloseCategoryEditor: () -> Unit,
    onSaveCategory: (name: String, isActive: Boolean) -> Unit,
    onDeleteCategory: (Int) -> Unit,
    onCreateItem: () -> Unit,
    onEditItem: (AdminFnbItem) -> Unit,
    onCloseItemEditor: () -> Unit,
    onSaveItem: (categoryId: Int?, name: String, price: Long, quantity: Int, isAvailable: Boolean) -> Unit,
    onToggleItem: (AdminFnbItem) -> Unit,
    onDeleteItem: (Int) -> Unit,
    onDismissMessages: () -> Unit
) {
    val editingCategory = state.editingCategory
    val editingItem = state.editingItem

    // Back sistem menutup editor yang terbuka, bukan keluar aplikasi.
    BackHandler(enabled = editingCategory != null || editingItem != null) {
        if (editingItem != null) onCloseItemEditor() else onCloseCategoryEditor()
    }

    when {
        editingCategory != null -> {
            CategoryEditor(
                state = state,
                category = editingCategory,
                onBack = onCloseCategoryEditor,
                onSave = onSaveCategory,
                onDelete = onDeleteCategory,
                onDismissMessages = onDismissMessages
            )
            return
        }

        editingItem != null -> {
            ItemEditor(
                state = state,
                item = editingItem,
                onBack = onCloseItemEditor,
                onSave = onSaveItem,
                onDelete = onDeleteItem,
                onDismissMessages = onDismissMessages
            )
            return
        }
    }

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("F&B", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                "${state.categories.size} kategori · ${state.items.size} item",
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

    when {
        state.loading && state.categories.isEmpty() && state.items.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Memuat F&B…", fontSize = 13.sp)
            }
        }

        else -> {
            Text("Kategori F&B", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
            Spacer(Modifier.height(6.dp))

            Button(onClick = onCreateCategory, enabled = !state.busy, modifier = Modifier.fillMaxWidth().height(44.dp)) {
                Text("Tambah kategori F&B", fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
            }

            Spacer(Modifier.height(8.dp))

            if (state.categories.isEmpty()) {
                Card(Modifier.fillMaxWidth()) {
                    Text(
                        "Belum ada kategori F&B.",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(14.dp)
                    )
                }
            } else {
                state.categories.forEach { category ->
                    CategoryRow(category) { onEditCategory(category) }
                    Spacer(Modifier.height(6.dp))
                }
            }

            Spacer(Modifier.height(14.dp))
            Text("Item F&B", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
            Spacer(Modifier.height(6.dp))

            FlowRow(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(6.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp)
    ) {
                FilterChip(
                    selected = state.itemFilter == null,
                    onClick = { onFilterItems(null) },
                    label = { Text("Semua", fontSize = 11.sp) }
                )
                state.categories.forEach { category ->
                    FilterChip(
                        selected = state.itemFilter == category.id,
                        onClick = { onFilterItems(category.id) },
                        label = { Text(category.name, fontSize = 11.sp) }
                    )
                }
            }

            Spacer(Modifier.height(8.dp))

            Button(onClick = onCreateItem, enabled = !state.busy, modifier = Modifier.fillMaxWidth().height(44.dp)) {
                Text("Tambah item F&B", fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
            }

            Spacer(Modifier.height(8.dp))

            val visible = state.items.filter { state.itemFilter == null || it.fnb_category_id == state.itemFilter || it.category_id == state.itemFilter }

            if (visible.isEmpty()) {
                Card(Modifier.fillMaxWidth()) {
                    Text(
                        "Belum ada item F&B untuk filter ini.",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(14.dp)
                    )
                }
            } else {
                visible.forEach { item ->
                    ItemRow(
                        item = item,
                        busy = state.busy,
                        onClick = { onEditItem(item) },
                        onToggle = { onToggleItem(item) }
                    )
                    Spacer(Modifier.height(6.dp))
                }
            }
        }
    }
}

@Composable
private fun CategoryRow(category: AdminFnbCategory, onClick: () -> Unit) {
    Card(onClick = onClick, modifier = Modifier.fillMaxWidth()) {
        Row(Modifier.padding(14.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
            Column {
                Text(category.name, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                Text(
                    buildString {
                        append(if (category.is_active) "Aktif" else "Nonaktif")
                        category.items_count?.let { append(" · $it item") }
                    },
                    fontSize = 11.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

@Composable
private fun ItemRow(
    item: AdminFnbItem,
    busy: Boolean,
    onClick: () -> Unit,
    onToggle: () -> Unit
) {
    Card(onClick = onClick, modifier = Modifier.fillMaxWidth()) {
        Row(Modifier.padding(14.dp), horizontalArrangement = Arrangement.spacedBy(10.dp), verticalAlignment = Alignment.CenterVertically) {
            Column(Modifier.weight(1f)) {
                Text(item.name, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                Text(
                    buildString {
                        append(item.category?.name ?: "Tanpa kategori")
                        append(" · ")
                        append(rupiah(item.price))
                        append(" · stok ")
                        append(item.quantity ?: 0)
                    },
                    fontSize = 11.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }

            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                Switch(checked = item.is_available, onCheckedChange = { onToggle() }, enabled = !busy)
                Text(if (item.is_available) "Tersedia" else "Habis", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }
    }
}


@Composable
private fun CategoryEditor(
    state: AdminFnbUiState,
    category: AdminFnbCategory,
    onBack: () -> Unit,
    onSave: (name: String, isActive: Boolean) -> Unit,
    onDelete: (Int) -> Unit,
    onDismissMessages: () -> Unit
) {
    var name by remember(category.id) { mutableStateOf(category.name) }
    var isActive by remember(category.id) { mutableStateOf(category.is_active) }
    var confirmDelete by remember { mutableStateOf(false) }

    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        TextButton(onClick = onBack) { Text("← Kembali", fontSize = 13.sp) }
        Spacer(Modifier.weight(1f))
        Text(
            if (category.id == 0) "Kategori F&B baru" else "Kategori F&B #${category.id}",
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
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Text("Aktif", fontSize = 12.sp)
        Switch(checked = isActive, onCheckedChange = { isActive = it })
    }

    Spacer(Modifier.height(8.dp))

    Button(
        onClick = { onSave(name, isActive) },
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

    if (confirmDelete) {
        AlertDialog(
            onDismissRequest = { confirmDelete = false },
            title = { Text("Hapus kategori?") },
            text = {
                Text(
                    "Kategori ${category.name} akan dinonaktifkan beserta itemnya. Riwayat booking tetap utuh.",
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
private fun ItemEditor(
    state: AdminFnbUiState,
    item: AdminFnbItem,
    onBack: () -> Unit,
    onSave: (categoryId: Int?, name: String, price: Long, quantity: Int, isAvailable: Boolean) -> Unit,
    onDelete: (Int) -> Unit,
    onDismissMessages: () -> Unit
) {
    var categoryId by remember(item.id) { mutableStateOf(item.fnb_category_id ?: item.category_id) }
    var name by remember(item.id) { mutableStateOf(item.name) }
    var price by remember(item.id) { mutableStateOf(if (item.price > 0) item.price.toString() else "") }
    var quantity by remember(item.id) { mutableStateOf(if (item.id == 0) "" else (item.quantity ?: 0).toString()) }
    var isAvailable by remember(item.id) { mutableStateOf(item.is_available) }
    var confirmDelete by remember { mutableStateOf(false) }

    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        TextButton(onClick = onBack) { Text("← Kembali", fontSize = 13.sp) }
        Spacer(Modifier.weight(1f))
        Text(
            if (item.id == 0) "Item baru" else "Item #${item.id}",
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

    OutlinedTextField(
        value = name,
        onValueChange = { name = it.take(255) },
        label = { Text("Nama item") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))

    OutlinedTextField(
        value = price,
        onValueChange = { price = it.filter(Char::isDigit).take(9) },
        label = { Text("Harga") },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))

    OutlinedTextField(
        value = quantity,
        onValueChange = { quantity = it.filter(Char::isDigit).take(4) },
        label = { Text("Stok") },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Text("Tersedia (bisa dipesan)", fontSize = 12.sp)
        Switch(checked = isAvailable, onCheckedChange = { isAvailable = it })
    }

    Spacer(Modifier.height(8.dp))

    Button(
        onClick = {
            onSave(
                categoryId,
                name,
                price.filter(Char::isDigit).toLongOrNull() ?: 0L,
                quantity.toIntOrNull() ?: 0,
                isAvailable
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
        enabled = !state.busy && item.id != 0,
        modifier = Modifier.fillMaxWidth().height(46.dp)
    ) {
        Text("Hapus item", color = MaterialTheme.colorScheme.error)
    }

    if (confirmDelete) {
        AlertDialog(
            onDismissRequest = { confirmDelete = false },
            title = { Text("Hapus item?") },
            text = {
                Text(
                    "Item ${item.name} dihapus. Jika sudah pernah dipesan, item hanya akan dinonaktifkan.",
                    fontSize = 13.sp
                )
            },
            confirmButton = {
                TextButton(onClick = { confirmDelete = false; onDelete(item.id) }) {
                    Text("Hapus", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = { confirmDelete = false }) { Text("Batal") }
            }
        )
    }
}
