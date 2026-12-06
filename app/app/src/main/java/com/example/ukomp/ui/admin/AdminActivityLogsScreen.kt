@file:OptIn(androidx.compose.foundation.layout.ExperimentalLayoutApi::class)

package com.example.ukomp.ui.admin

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
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.FilterChip
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminActivityLogEntry

/**
 * Log aktivitas (G5): daftar + filter aksi, tanggal, pencarian, muat lebih banyak.
 */
@Composable
fun AdminActivityLogsScreen(
    state: AdminActivityLogsUiState,
    onRefresh: () -> Unit,
    onActionChange: (String?) -> Unit,
    onDateChange: (String) -> Unit,
    onQueryChange: (String) -> Unit,
    onLoadMore: () -> Unit,
    onDismissMessages: () -> Unit
) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column {
            Text("Log aktivitas", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            Text(
                if (state.total > 0) "${state.total} catatan" else "Belum ada catatan",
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
        TextButton(onClick = onDismissMessages) { Text("Tutup pesan", fontSize = 12.sp) }
    }

    OutlinedTextField(
        value = state.query,
        onValueChange = onQueryChange,
        label = { Text("Cari deskripsi atau nama pengguna") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))
    OutlinedTextField(
        value = state.date,
        onValueChange = onDateChange,
        label = { Text("Tanggal (YYYY-MM-DD, opsional)") },
        singleLine = true,
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(8.dp))
    FlowRow(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(6.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp)
    ) {
        FilterChip(
            selected = state.action == null,
            onClick = { onActionChange(null) },
            label = { Text("Semua aksi", fontSize = 11.sp) }
        )
        state.actions.forEach { action ->
            FilterChip(
                selected = state.action == action,
                onClick = { onActionChange(action) },
                label = { Text(action, fontSize = 11.sp) }
            )
        }
    }

    Spacer(Modifier.height(10.dp))

    when {
        state.loading && state.entries.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                Text("Memuat log…", fontSize = 13.sp)
            }
        }

        state.entries.isEmpty() -> Card(Modifier.fillMaxWidth()) {
            Text(
                "Tidak ada catatan untuk filter ini.",
                fontSize = 12.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(16.dp)
            )
        }

        else -> {
            state.entries.forEach { entry ->
                EntryRow(entry)
                Spacer(Modifier.height(6.dp))
            }

            if (state.page < state.lastPage) {
                OutlinedButton(
                    onClick = onLoadMore,
                    enabled = !state.loadingMore,
                    modifier = Modifier.fillMaxWidth().height(44.dp)
                ) {
                    Text(if (state.loadingMore) "Memuat…" else "Muat lebih banyak", fontSize = 13.sp)
                }
                Spacer(Modifier.height(6.dp))
            }
        }
    }
}

@Composable
private fun EntryRow(entry: AdminActivityLogEntry) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(12.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(entry.action, fontSize = 12.sp, fontWeight = FontWeight.SemiBold)
                Text(formatDateTime(entry.created_at), fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
            Text(entry.description, fontSize = 11.sp)
            Text(
                listOfNotNull(
                    entry.user?.name?.takeIf { it.isNotBlank() },
                    entry.branch?.name?.takeIf { it.isNotBlank() },
                    entry.ip_address?.takeIf { it.isNotBlank() }
                ).joinToString(" · "),
                fontSize = 11.sp,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

/** `2026-12-04T08:57:17.000000Z` → `2026-12-04 08:57`. */
private fun formatDateTime(value: String?): String {
    if (value.isNullOrBlank()) return "-"

    return value.replace('T', ' ').take(16)
}
