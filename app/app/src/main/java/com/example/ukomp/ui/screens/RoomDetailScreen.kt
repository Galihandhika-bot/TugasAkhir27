package com.example.ukomp.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AcUnit
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.EventSeat
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.SportsEsports
import androidx.compose.material.icons.filled.Tv
import androidx.compose.material.icons.filled.Wifi
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.model.RoomCategoryDetail
import com.example.ukomp.ui.components.RoomPhotoGallery
import java.util.Locale

/**
 * Full screen room detail: gallery first, then facts, facilities and a sticky CTA.
 * Photos come from the API; when a room has none we show an honest placeholder
 * instead of an empty grey block.
 */
@Composable
fun RoomDetailScreen(
    view: RoomDetailView,
    detail: RoomCategoryDetail?,
    loading: Boolean,
    error: String,
    onBack: () -> Unit,
    onSelect: () -> Unit,
    onRetry: () -> Unit
) {
    val photos = view.photoUrls

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        bottomBar = {
            Surface(
                color = MaterialTheme.colorScheme.surface,
                shadowElevation = 8.dp
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .navigationBarsPadding()
                        .padding(horizontal = 20.dp, vertical = 12.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column(Modifier.weight(1f)) {
                        Text(
                            text = rupiah(view.price) + " / jam",
                            fontWeight = FontWeight.SemiBold,
                            fontSize = 15.sp,
                            color = MaterialTheme.colorScheme.onSurface
                        )
                        view.remaining?.let {
                            Text(
                                text = if (it > 0) "$it unit tersedia" else "Tidak tersedia",
                                fontSize = 12.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                    }
                    Button(
                        onClick = onSelect,
                        colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                    ) {
                        Text("Pilih jam & booking", fontWeight = FontWeight.SemiBold)
                    }
                }
            }
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
        ) {
            Box {
                RoomPhotoGallery(
                    urls = photos,
                    contentDescription = "Foto ${view.name}",
                    modifier = Modifier.fillMaxWidth()
                )

                IconButton(
                    onClick = onBack,
                    modifier = Modifier
                        .statusBarsPadding()
                        .padding(8.dp)
                        .background(MaterialTheme.colorScheme.surface.copy(alpha = 0.9f), CircleShape)
                ) {
                    Icon(Icons.Default.ArrowBack, contentDescription = "Kembali")
                }
            }

            Column(Modifier.padding(horizontal = 20.dp, vertical = 16.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        text = view.name,
                        fontSize = 22.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = MaterialTheme.colorScheme.onSurface,
                        modifier = Modifier.weight(1f)
                    )
                    Surface(
                        color = if (view.remaining == null || view.remaining > 0) MaterialTheme.colorScheme.secondaryContainer
                        else MaterialTheme.colorScheme.errorContainer,
                        shape = CircleShape
                    ) {
                        Text(
                            text = if (view.remaining == null || view.remaining > 0) "Tersedia" else "Penuh",
                            fontSize = 11.sp,
                            fontWeight = FontWeight.Medium,
                            color = MaterialTheme.colorScheme.onSurface,
                            modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp)
                        )
                    }
                }

                Text(
                    text = view.type,
                    fontSize = 13.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(top = 2.dp)
                )

                detail?.description?.takeIf { it.isNotBlank() }?.let {
                    Text(
                        text = it,
                        fontSize = 14.sp,
                        lineHeight = 21.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(top = 12.dp)
                    )
                }

                Spacer(Modifier.height(18.dp))
                HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant)
                Spacer(Modifier.height(16.dp))

                when {
                    loading -> Row(verticalAlignment = Alignment.CenterVertically) {
                        CircularProgressIndicator(Modifier.size(16.dp), strokeWidth = 2.dp)
                        Spacer(Modifier.width(10.dp))
                        Text("Memuat detail ruangan…", fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }

                    error.isNotBlank() -> Column {
                        Text(error, fontSize = 13.sp, color = MaterialTheme.colorScheme.error)
                        TextButton(onClick = onRetry) { Text("Coba lagi") }
                    }

                    detail == null -> Text(
                        "Detail ruangan belum diatur admin.",
                        fontSize = 13.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )

                    else -> {
                        Text("Spesifikasi", fontWeight = FontWeight.SemiBold, fontSize = 15.sp, color = MaterialTheme.colorScheme.onSurface)
                        Spacer(Modifier.height(8.dp))
                        Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                            detail.tv_size_inch?.let { specRow(Icons.Default.Tv, "Ukuran TV", "$it inci") }
                            detail.playstation_count?.let { specRow(Icons.Default.SportsEsports, "PlayStation", "$it unit") }
                            detail.controller_count?.let { specRow(Icons.Default.CheckCircle, "Controller", "$it buah") }
                            detail.seat_type?.takeIf { it.isNotBlank() }?.let { specRow(Icons.Default.EventSeat, "Tempat duduk", it) }
                            detail.privacy_type?.takeIf { it.isNotBlank() }?.let {
                                specRow(Icons.Default.Lock, "Privasi", if (it == "private") "Private room" else "Area bersama")
                            }
                        }

                        if (detail.facilities.isNotEmpty()) {
                            Spacer(Modifier.height(18.dp))
                            Text("Fasilitas", fontWeight = FontWeight.SemiBold, fontSize = 15.sp, color = MaterialTheme.colorScheme.onSurface)
                            Spacer(Modifier.height(8.dp))
                            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                detail.facilities.forEach { facility ->
                                    Row(verticalAlignment = Alignment.CenterVertically) {
                                        Icon(
                                            imageVector = facilityIcon(facility.icon),
                                            contentDescription = null,
                                            tint = MaterialTheme.colorScheme.secondary,
                                            modifier = Modifier.size(18.dp)
                                        )
                                        Spacer(Modifier.width(10.dp))
                                        Column(Modifier.weight(1f)) {
                                            Text(facility.name, fontSize = 14.sp, color = MaterialTheme.colorScheme.onSurface)
                                            facility.description?.takeIf { it.isNotBlank() }?.let {
                                                Text(it, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        detail.additional_facilities?.takeIf { it.isNotBlank() }?.let {
                            Spacer(Modifier.height(18.dp))
                            Text("Catatan tambahan", fontWeight = FontWeight.SemiBold, fontSize = 15.sp, color = MaterialTheme.colorScheme.onSurface)
                            Text(
                                it,
                                fontSize = 13.sp,
                                lineHeight = 20.sp,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                modifier = Modifier.padding(top = 4.dp)
                            )
                        }
                    }
                }

                Spacer(Modifier.height(28.dp))
                Text(
                    text = "Jam operasional dan ketersediaan dicek ulang saat kamu memilih jadwal.",
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    textAlign = TextAlign.Start
                )
            }
        }
    }
}

@Composable
private fun specRow(icon: ImageVector, label: String, value: String) {
    Row(verticalAlignment = Alignment.CenterVertically) {
        Icon(icon, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(16.dp))
        Spacer(Modifier.width(10.dp))
        Text(label, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.weight(1f))
        Text(value, fontSize = 13.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface)
    }
}

private fun facilityIcon(icon: String?): ImageVector = when (icon?.trim()?.lowercase(Locale.ROOT)) {
    "wifi", "wi-fi", "internet" -> Icons.Default.Wifi
    "tv", "monitor", "screen" -> Icons.Default.Tv
    "ac", "aircon", "air conditioner" -> Icons.Default.AcUnit
    "game", "playstation", "console", "controller", "ps" -> Icons.Default.SportsEsports
    "seat", "sofa", "kursi" -> Icons.Default.EventSeat
    "private", "lock", "privacy" -> Icons.Default.Lock
    else -> Icons.Default.CheckCircle
}

private fun rupiah(value: Int): String = "Rp" + "%,d".format(value).replace(',', '.')
