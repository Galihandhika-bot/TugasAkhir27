package com.example.ukomp.ui.admin

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardCapitalization
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.ukomp.data.admin.AdminCheckInBooking

/**
 * Layar scan + check-in. Kamera wajib untuk scan; input kode manual tetap ada
 * sebagai cadangan (docs/rencana-admin-mobile.md bagian 1 nomor 5).
 */
@Composable
fun AdminScanScreen(
    state: AdminScanUiState,
    onCodeChange: (String) -> Unit,
    onSubmit: () -> Unit,
    onCheckIn: (allowUnpaid: Boolean) -> Unit,
    onAllowScan: () -> Unit,
    onRevokeScan: () -> Unit,
    onReset: () -> Unit
) {
    Text("Scan tiket", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
    Spacer(Modifier.height(4.dp))
    Text(
        "Pindai QR tiket pelanggan, atau ketik kodenya bila kamera tidak bisa dipakai.",
        fontSize = 13.sp,
        color = MaterialTheme.colorScheme.onSurfaceVariant
    )

    Spacer(Modifier.height(14.dp))

    QrScanCamera(
        onCode = { code ->
            onCodeChange(code)
            onSubmit()
        },
        enabled = !state.loading
    )

    Spacer(Modifier.height(14.dp))

    OutlinedTextField(
        value = state.code,
        onValueChange = onCodeChange,
        label = { Text("Kode tiket / booking") },
        placeholder = { Text("BOOKPLAY:XXXXXX") },
        singleLine = true,
        textStyle = MaterialTheme.typography.bodyLarge.copy(fontFamily = FontFamily.Monospace),
        keyboardOptions = KeyboardOptions(
            capitalization = KeyboardCapitalization.Characters,
            imeAction = ImeAction.Search
        ),
        modifier = Modifier.fillMaxWidth()
    )

    Spacer(Modifier.height(10.dp))

    Button(
        onClick = onSubmit,
        enabled = !state.loading && state.code.isNotBlank(),
        modifier = Modifier.fillMaxWidth().height(48.dp)
    ) {
        if (state.loading && state.booking == null) {
            CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
        } else {
            Text("Cari tiket", fontWeight = FontWeight.SemiBold)
        }
    }

    if (state.notice != null) {
        Spacer(Modifier.height(12.dp))
        NoticeBox(state.notice, success = true)
    }

    if (state.error != null) {
        Spacer(Modifier.height(12.dp))
        NoticeBox(state.error, success = false)
    }

    state.booking?.let { booking ->
        Spacer(Modifier.height(16.dp))
        BookingResultCard(
            booking = booking,
            loading = state.loading,
            onCheckIn = onCheckIn,
            onAllowScan = onAllowScan,
            onRevokeScan = onRevokeScan
        )
    }

    if (state.hasResult) {
        Spacer(Modifier.height(8.dp))
        TextButton(onClick = onReset, modifier = Modifier.fillMaxWidth()) {
            Text("Bersihkan hasil & scan tiket berikutnya", fontSize = 13.sp)
        }
    }
}

@Composable
private fun NoticeBox(message: String, success: Boolean) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Text(
                message,
                fontSize = 13.sp,
                color = if (success) {
                    MaterialTheme.colorScheme.primary
                } else {
                    MaterialTheme.colorScheme.error
                }
            )
        }
    }
}

@Composable
private fun BookingResultCard(
    booking: AdminCheckInBooking,
    loading: Boolean,
    onCheckIn: (allowUnpaid: Boolean) -> Unit,
    onAllowScan: () -> Unit,
    onRevokeScan: () -> Unit
) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(16.dp)) {
            Text(
                booking.booking_code,
                fontFamily = FontFamily.Monospace,
                fontWeight = FontWeight.SemiBold,
                fontSize = 16.sp
            )
            Spacer(Modifier.height(10.dp))

            DetailRow("Pelanggan", booking.customer ?: "-")
            DetailRow("Ruangan", booking.room ?: "-")
            DetailRow("Tanggal", booking.booking_date ?: "-")
            DetailRow("Jam", "${booking.start_time ?: "-"} - ${booking.end_time ?: "-"}")
            DetailRow("Durasi", "${booking.duration_hours ?: 0} jam")
            DetailRow("Pembayaran", paymentLabel(booking.payment_status))
            DetailRow("Status booking", statusLabel(booking.status))

            Spacer(Modifier.height(10.dp))

            Text(
                ticketMessage(booking),
                fontSize = 13.sp,
                fontWeight = FontWeight.Medium,
                color = if (booking.already_used || booking.check_in_too_early) {
                    MaterialTheme.colorScheme.onSurfaceVariant
                } else {
                    MaterialTheme.colorScheme.primary
                }
            )

            Spacer(Modifier.height(14.dp))

            if (booking.already_used) {
                OutlinedButton(onClick = {}, enabled = false, modifier = Modifier.fillMaxWidth()) {
                    Text("Tiket sudah terpakai")
                }
            } else {
                if (booking.can_check_in) {
                    Button(
                        onClick = { onCheckIn(false) },
                        enabled = !loading,
                        modifier = Modifier.fillMaxWidth().height(48.dp)
                    ) {
                        if (loading) {
                            CircularProgressIndicator(Modifier.size(18.dp), strokeWidth = 2.dp)
                        } else {
                            Text("Check-in sekarang", fontWeight = FontWeight.SemiBold)
                        }
                    }
                }

                val unpaid = booking.payment_status != null && booking.payment_status != "paid"

                if (unpaid && !booking.can_scan_unpaid) {
                    Spacer(Modifier.height(8.dp))
                    OutlinedButton(
                        onClick = onAllowScan,
                        enabled = !loading,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text("Izinkan scan (belum lunas)", fontSize = 13.sp)
                    }
                }

                if (booking.can_scan_unpaid) {
                    Spacer(Modifier.height(8.dp))
                    OutlinedButton(
                        onClick = onRevokeScan,
                        enabled = !loading,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text("Cabut izin scan", fontSize = 13.sp)
                    }
                }
            }
        }
    }
}

@Composable
private fun DetailRow(label: String, value: String) {
    Row(
        Modifier.fillMaxWidth().padding(vertical = 2.dp),
        horizontalArrangement = Arrangement.SpaceBetween
    ) {
        Text(label, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Text(value, fontSize = 13.sp)
    }
}

private fun ticketMessage(booking: AdminCheckInBooking): String = when {
    booking.already_used -> booking.used_message ?: "Tiket sudah terpakai."
    booking.check_in_too_early -> booking.check_in_message ?: "Check-in belum dibuka."
    booking.can_check_in -> "Tiket siap check-in."
    booking.check_in_message != null -> booking.check_in_message
    booking.payment_status != null && booking.payment_status != "paid" ->
        "Booking belum dibayar. Konfirmasi pembayaran atau izinkan scan."
    else -> "Booking tidak dapat check-in (status tidak aktif)."
}

private fun paymentLabel(status: String?): String = when (status) {
    "paid" -> "Lunas"
    "pending" -> "Belum dibayar"
    "failed" -> "Gagal"
    "refunded" -> "Dikembalikan"
    "expired" -> "Kedaluwarsa"
    null, "" -> "-"
    else -> status
}

private fun statusLabel(status: String): String = when (status) {
    "pending" -> "Menunggu"
    "confirmed" -> "Terkonfirmasi"
    "completed" -> "Selesai"
    "cancelled" -> "Dibatalkan"
    else -> status
}
