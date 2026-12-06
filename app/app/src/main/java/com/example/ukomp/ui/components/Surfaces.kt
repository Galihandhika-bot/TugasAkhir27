package com.example.ukomp.ui.components

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ColumnScope
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material.icons.filled.Info
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import com.example.ukomp.ui.theme.AppIcon
import com.example.ukomp.ui.theme.AppText
import com.example.ukomp.ui.theme.StatusTone
import com.example.ukomp.ui.theme.statusColors
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp

/**
 * Satu bahasa visual untuk seluruh aplikasi:
 *
 * - permukaan putih dengan garis rambut 1dp (bukan kartu abu-abu tanpa arti),
 * - sudut 14dp, tanpa bayangan,
 * - satu judul bagian per kelompok, ikon di depan baris menu,
 * - jarak 16dp di dalam kartu, 8dp antar baris.
 *
 * Semua layar memakai komponen ini supaya tidak ada lagi "tumpukan kartu
 * identik" hasil menempel komponen bawaan.
 */

/** Kartu dasar: putih, garis rambut, sudut 14dp. */
@Composable
fun SectionCard(
    modifier: Modifier = Modifier,
    content: @Composable ColumnScope.() -> Unit
) {
    Surface(
        modifier = modifier.fillMaxWidth(),
        color = MaterialTheme.colorScheme.surface,
        shape = RoundedCornerShape(14.dp),
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
        content = { Column(content = content) }
    )
}

/** Judul kelompok + aksi di kanan (mis. "Muat ulang"). */
@Composable
fun SectionHeader(
    title: String,
    modifier: Modifier = Modifier,
    subtitle: String? = null,
    trailing: (@Composable () -> Unit)? = null
) {
    Row(
        modifier.fillMaxWidth(),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Column(Modifier.weight(1f)) {
            Text(
                title,
                style = AppText.sectionTitle,
                color = MaterialTheme.colorScheme.onBackground
            )
            if (subtitle != null) {
                Text(
                    subtitle,
                    style = AppText.sectionSubtitle,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
        trailing?.invoke()
    }
}

/** Satu baris menu: ikon, judul, subjudul opsional, chevron rata tengah. */
@Composable
fun MenuRow(
    icon: ImageVector,
    title: String,
    modifier: Modifier = Modifier,
    subtitle: String? = null,
    trailingText: String? = null,
    onClick: (() -> Unit)? = null
) {
    Surface(
        modifier = modifier.fillMaxWidth(),
        color = MaterialTheme.colorScheme.surface,
        onClick = onClick ?: {}
    ) {
        Row(
            Modifier.padding(horizontal = 16.dp, vertical = 12.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Surface(
                color = MaterialTheme.colorScheme.surfaceContainerLow,
                shape = RoundedCornerShape(9.dp),
                modifier = Modifier.size(32.dp)
            ) {
                Box(contentAlignment = Alignment.Center) {
                    Icon(
                        icon,
                        contentDescription = null,
                        tint = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.size(AppIcon.sm)
                    )
                }
            }

            Column(Modifier.weight(1f).padding(start = 12.dp)) {
                Text(title, style = AppText.rowTitle)
                if (subtitle != null) {
                    Text(
                        subtitle,
                        style = AppText.rowSubtitle,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }

            if (trailingText != null) {
                Text(
                    trailingText,
                    style = AppText.link,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }

            if (onClick != null) {
                Icon(
                    Icons.AutoMirrored.Filled.KeyboardArrowRight,
                    contentDescription = null,
                    tint = MaterialTheme.colorScheme.outline,
                    modifier = Modifier.size(AppIcon.sm)
                )
            }
        }
    }
}

/** Kelompok baris menu dengan pemisah tipis di antara baris. */
@Composable
fun MenuGroup(
    modifier: Modifier = Modifier,
    rows: List<@Composable () -> Unit>
) {
    SectionCard(modifier) {
        rows.forEachIndexed { index, row ->
            if (index > 0) {
                HorizontalDivider(
                    modifier = Modifier.padding(start = 60.dp),
                    color = MaterialTheme.colorScheme.outlineVariant
                )
            }
            row()
        }
    }
}

/** Monogram PlayBook: penanda merek kecil untuk layar login & header. */
@Composable
fun BrandMark(size: Dp = 44.dp, modifier: Modifier = Modifier) {
    Surface(
        color = MaterialTheme.colorScheme.primary,
        shape = RoundedCornerShape(size * 0.3f),
        modifier = modifier.size(size)
    ) {
        Box(contentAlignment = Alignment.Center) {
            Text(
                "B",
                color = MaterialTheme.colorScheme.onPrimary,
                fontSize = (size.value * 0.44f).sp,
                fontWeight = FontWeight.Bold
            )
        }
    }
}

/** Kartu angka ringkas untuk ringkasan operasional. */
@Composable
fun StatTile(
    label: String,
    value: String,
    icon: ImageVector,
    modifier: Modifier = Modifier,
    caption: String? = null,
    emphasis: Boolean = false
) {
    val container = if (emphasis) {
        MaterialTheme.colorScheme.primaryContainer
    } else {
        MaterialTheme.colorScheme.surface
    }

    Surface(
        modifier = modifier,
        color = container,
        shape = RoundedCornerShape(12.dp),
        border = if (emphasis) null else BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
    ) {
        Column(Modifier.padding(12.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Icon(
                    icon,
                    contentDescription = null,
                    tint = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.size(AppIcon.sm)
                )
                Spacer(Modifier.size(6.dp))
                Text(
                    label,
                    style = AppText.caption,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            Spacer(Modifier.height(6.dp))
            Text(
                value,
                style = if (emphasis) AppText.value else AppText.valueSmall,
                color = MaterialTheme.colorScheme.onSurface
            )
            if (caption != null) {
                Text(
                    caption,
                    style = AppText.caption,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
    }
}

/** Tombol utama dengan keadaan "memproses" bawaan supaya semua layar sama. */
@Composable
fun PrimaryAction(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    loading: Boolean = false
) {
    androidx.compose.material3.Button(
        onClick = onClick,
        enabled = enabled && !loading,
        shape = RoundedCornerShape(10.dp),
        modifier = modifier.fillMaxWidth().height(48.dp)
    ) {
        if (loading) {
            androidx.compose.material3.CircularProgressIndicator(
                Modifier.size(18.dp),
                strokeWidth = 2.dp,
                color = MaterialTheme.colorScheme.onPrimary
            )
        } else {
            Text(text, style = AppText.body.copy(fontWeight = FontWeight.SemiBold))
        }
    }
}

/** Lingkaran inisial untuk header akun. */
@Composable
fun InitialsAvatar(initials: String, size: Dp = 40.dp) {
    Surface(
        color = MaterialTheme.colorScheme.primary,
        shape = CircleShape,
        modifier = Modifier.size(size)
    ) {
        Box(contentAlignment = Alignment.Center) {
            Text(
                initials.take(2).uppercase(),
                color = MaterialTheme.colorScheme.onPrimary,
                fontSize = (size.value * 0.32f).sp,
                fontWeight = FontWeight.SemiBold
            )
        }
    }
}

/** Jarak antar kelompok di dalam layar yang bisa digulir. */
@Composable
fun SectionGap(height: Dp = 18.dp) {
    Spacer(Modifier.height(height))
}

/** Padding bawah supaya baris terakhir tidak menempel ke navigation bar. */
val ScreenBottomPadding: Dp = 28.dp

@Composable
fun RowGap(width: Dp = 10.dp) {
    Spacer(Modifier.size(width))
}

@Composable
fun VerticalGap(height: Dp = 10.dp) {
    Spacer(Modifier.height(height))
}

@Composable
fun ArrangementSpacer() {
    Spacer(Modifier.size(0.dp))
}

/** Daftar baris rapat untuk ringkasan label–nilai (mis. akun admin). */
@Composable
fun KeyValueRow(label: String, value: String, modifier: Modifier = Modifier) {    Row(
        modifier.fillMaxWidth().padding(vertical = 5.dp),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Text(label, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Text(
            value,
            fontSize = 12.sp,
            fontWeight = FontWeight.Medium,
            color = MaterialTheme.colorScheme.onSurface,
            maxLines = 1
        )
    }
}

/**
 * Penanda status kecil (mis. "Lunas", "Pending", "Aktif").
 *
 * Bentuknya satu untuk semua layar; warnanya mengikuti tema aktif lewat
 * [StatusTone], jadi badge tetap terbaca di mode gelap.
 */
@Composable
fun StatusPill(label: String, tone: StatusTone, modifier: Modifier = Modifier) {
    val (content, container) = statusColors(tone)

    Surface(modifier = modifier, color = container, shape = CircleShape) {
        Row(
            Modifier.padding(horizontal = 8.dp, vertical = 3.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Box(Modifier.size(5.dp).background(content, CircleShape))
            Spacer(Modifier.size(5.dp))
            Text(label, style = AppText.pill, color = content, maxLines = 1)
        }
    }
}

/**
 * Kotak galat dengan tindakan "Coba lagi" opsional.
 *
 * Dibedakan dari keadaan kosong ([EmptyStateCard] tidak ada di modul ini): galat
 * selalu memakai ikon peringatan + latar danger, plus tombol agar pengguna tidak
 * buntu saat jaringan bermasalah.
 */
@Composable
fun ErrorNotice(
    message: String,
    modifier: Modifier = Modifier,
    onRetry: (() -> Unit)? = null
) {
    val (content, container) = statusColors(StatusTone.Danger)

    Surface(
        modifier = modifier.fillMaxWidth(),
        color = container,
        shape = RoundedCornerShape(12.dp),
        border = BorderStroke(1.dp, content.copy(alpha = 0.25f))
    ) {
        Row(
            Modifier.padding(horizontal = 12.dp, vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Icon(
                androidx.compose.material.icons.Icons.Default.Info,
                contentDescription = null,
                tint = content,
                modifier = Modifier.size(AppIcon.sm)
            )
            Text(
                message,
                style = AppText.bodySmall,
                color = MaterialTheme.colorScheme.onSurface,
                modifier = Modifier.weight(1f).padding(horizontal = 8.dp)
            )
            if (onRetry != null) {
                androidx.compose.material3.TextButton(onClick = onRetry) {
                    Text("Coba lagi", style = AppText.link, color = content)
                }
            }
        }
    }
}
