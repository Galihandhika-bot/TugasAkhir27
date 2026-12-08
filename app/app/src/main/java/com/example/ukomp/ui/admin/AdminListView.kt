package com.example.ukomp.ui.admin

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.material3.Card
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp

/**
 * Satu bentuk kepala daftar untuk semua layar operasional di tab "Lainnya".
 *
 * Sebelumnya tiap layar menaruh tombol teks berbeda di kanan judul
 * ("Muat ulang", "+ Baru", "+ Staf"), sehingga terbaca seperti beberapa aksi
 * utama yang setara. Sekarang kanan judul hanya berisi satu ikon muat ulang;
 * satu-satunya tombol tambah ada di bawah daftar ([AdminAddButton]).
 */
@Composable
fun AdminScreenHeader(
    title: String,
    subtitle: String? = null,
    loading: Boolean = false,
    onRefresh: (() -> Unit)? = null
) {
    Row(
        Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Column(Modifier.weight(1f)) {
            Text(title, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
            if (subtitle != null) {
                Text(
                    subtitle,
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }

        if (onRefresh != null) {
            val label = "Muat ulang"

            IconButton(
                onClick = onRefresh,
                enabled = !loading,
                modifier = Modifier.semantics { contentDescription = label }
            ) {
                if (loading) {
                    CircularProgressIndicator(Modifier.size(16.dp), strokeWidth = 2.dp)
                } else {
                    Icon(
                        Icons.Default.Refresh,
                        contentDescription = label,
                        tint = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.size(20.dp)
                    )
                }
            }
        }
    }
}

/**
 * Satu-satunya tombol tambah pada sebuah daftar, selalu diletakkan **di bawah
 * hasil** supaya urutan baca tetap: judul → data → tindakan.
 *
 * Dulu tombol ini menempel di atas daftar (atau di kanan judul), sehingga staf
 * harus menggulir melewatinya dan sempat menekannya saat berniat membuka baris.
 */
@Composable
fun AdminAddButton(
    text: String,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    onClick: () -> Unit
) {
    Button(
        onClick = onClick,
        enabled = enabled,
        shape = RoundedCornerShape(10.dp),
        modifier = modifier
            .fillMaxWidth()
            .height(46.dp)
    ) {
        Icon(Icons.Default.Add, contentDescription = null, modifier = Modifier.size(18.dp))
        Spacer(Modifier.size(8.dp))
        Text(text, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
    }
}

/**
 * Keterangan kecil di bawah tombol tambah: menjelaskan akibat tindakan tanpa
 * menambah tombol kedua.
 */
@Composable
fun AdminActionHint(text: String) {
    Text(
        text,
        fontSize = 11.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant,
        modifier = Modifier.padding(top = 6.dp)
    )
}

/**
 * Kartu kosong yang menyebut langkah berikutnya, dipakai ketika daftar belum
 * punya isi. Tombol tambah tidak digandakan di sini; letaknya tetap di bawah.
 */
@Composable
fun AdminEmptyCard(title: String, description: String? = null) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(16.dp)) {
            Text(title, fontSize = 13.sp, fontWeight = FontWeight.Medium)
            if (description != null) {
                Text(
                    description,
                    fontSize = 11.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
    }
}

/** Jarak standar antara daftar dan tombol tambah di bawahnya. */
val AdminAddButtonGap = 16.dp
