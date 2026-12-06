package com.example.ukomp

import android.app.Application
import android.app.Activity
import android.app.TimePickerDialog
import android.graphics.Bitmap
import androidx.compose.foundation.Image
import android.widget.Toast
import android.content.Context
import android.content.Intent
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.navigationBars
import androidx.compose.foundation.layout.statusBars
import androidx.compose.foundation.layout.windowInsetsPadding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import com.google.zxing.BarcodeFormat
import com.google.zxing.MultiFormatWriter
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.draw.clip
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.window.Dialog
import androidx.compose.ui.window.DialogProperties
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.platform.LocalContext
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavHostController
import androidx.navigation.compose.*
import com.example.ukomp.data.BookPlayRepository
import com.example.ukomp.data.model.*
import com.example.ukomp.ui.theme.Coral
import com.example.ukomp.ui.theme.ErrorRed
import com.example.ukomp.ui.theme.Navy
import com.example.ukomp.ui.theme.SuccessGreen
import com.example.ukomp.ui.theme.WarningAmber
import com.example.ukomp.ui.components.RoomImageCache
import com.example.ukomp.ui.components.RoomPhotoGallery
import com.example.ukomp.ui.components.RoomThumbnail
import com.example.ukomp.ui.components.CaptchaTapBox
import com.example.ukomp.ui.components.TurnstileCaptcha
import com.example.ukomp.ui.screens.RoomDetailScreen
import com.example.ukomp.ui.screens.RoomDetailView
import com.example.ukomp.ui.admin.AdminApp
import com.example.ukomp.ui.theme.UkompTheme
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.combine
import kotlinx.coroutines.flow.flatMapLatest
import kotlinx.coroutines.flow.flowOf
import kotlinx.coroutines.launch
import kotlinx.coroutines.delay
import androidx.lifecycle.viewModelScope
import com.example.ukomp.data.local.RoomEntity
import com.example.ukomp.data.local.FnbEntity
import com.example.ukomp.data.local.BundleEntity
import com.example.ukomp.data.local.BookingEntity
import com.example.ukomp.data.local.TicketEntity
import com.example.ukomp.data.local.BookingDraftEntity
import com.example.ukomp.data.local.OperatingHourEntity
import com.example.ukomp.data.FlushResult
import com.example.ukomp.data.NetworkMonitor
import com.example.ukomp.data.GoogleLoginHelper
import com.example.ukomp.BuildConfig
import java.text.SimpleDateFormat
import java.util.*
import java.util.Locale
import com.midtrans.sdk.uikit.api.model.CustomColorTheme
import com.midtrans.sdk.uikit.external.UiKitApi
import com.midtrans.sdk.uikit.internal.util.UiKitConstants

@Composable internal fun StatusChip(label: String, tone: Color) {
    Surface(color = tone.copy(alpha = 0.12f), shape = CircleShape) {
        Row(Modifier.padding(horizontal = 9.dp, vertical = 4.dp), verticalAlignment = Alignment.CenterVertically) {
            Box(Modifier.size(5.dp).clip(CircleShape).background(tone))
            Spacer(Modifier.width(5.dp))
            Text(label, color = tone, fontSize = 11.sp, fontWeight = FontWeight.SemiBold, maxLines = 1)
        }
    }
}

@Composable internal fun EmptyStateCard(icon: ImageVector, title: String, description: String, actionLabel: String? = null, onAction: (() -> Unit)? = null) {
    Surface(
        color = MaterialTheme.colorScheme.surface,
        shape = MaterialTheme.shapes.medium,
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
        modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()
    ) {
        Column(Modifier.padding(20.dp), horizontalAlignment = Alignment.CenterHorizontally) {
            Surface(color = MaterialTheme.colorScheme.surfaceVariant, shape = CircleShape) {
                Box(Modifier.size(38.dp), contentAlignment = Alignment.Center) {
                    Icon(icon, null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(18.dp))
                }
            }
            Text(title, fontSize = 14.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.padding(top = 10.dp))
            Text(description, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, textAlign = TextAlign.Center, lineHeight = 17.sp, modifier = Modifier.padding(top = 3.dp))
            if (actionLabel != null && onAction != null) {
                TextButton(onAction) { Text(actionLabel, fontSize = 13.sp, fontWeight = FontWeight.Medium) }
            }
        }
    }
}

@Composable internal fun LoadingRow(text: String = "Memuat…") {
    Row(Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 12.dp), verticalAlignment = Alignment.CenterVertically) {
        CircularProgressIndicator(Modifier.size(14.dp), strokeWidth = 2.dp, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Spacer(Modifier.width(8.dp))
        Text(text, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    }
}

/** Hijau status yang ikut tema (terang/gelap). */
@Composable internal fun successTone(): Color = com.example.ukomp.ui.theme.statusColors(com.example.ukomp.ui.theme.StatusTone.Success).first

@Composable internal fun ErrorCard(message: String, onRetry: (() -> Unit)? = null) {
    com.example.ukomp.ui.components.ErrorNotice(
        message = message,
        onRetry = onRetry,
        modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp)
    )
}







@Composable internal fun SectionTitle(s: String, color: Color = MaterialTheme.colorScheme.onBackground) = Text(s, color = color, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, modifier = Modifier.padding(20.dp, 18.dp, 20.dp, 8.dp))
@Composable internal fun SummaryRow(label: String, value: String, bold: Boolean = false) = Row(Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = if (bold) 10.dp else 6.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) { Text(label, fontSize = if (bold) 14.sp else 13.sp, fontWeight = if (bold) FontWeight.SemiBold else FontWeight.Normal, color = if (bold) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.weight(1f, fill = false)); Text(value, fontSize = if (bold) 16.sp else 13.sp, fontWeight = if (bold) FontWeight.SemiBold else FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface, textAlign = TextAlign.End) }
@Composable internal fun DetailRow(label: String, value: String, emphasized: Boolean = false) = Row(Modifier.fillMaxWidth().padding(vertical = 4.dp), horizontalArrangement = Arrangement.SpaceBetween) { Text(label, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, fontWeight = if (emphasized) FontWeight.SemiBold else FontWeight.Normal); Text(value, fontSize = 12.sp, color = if (emphasized) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.onSurface, fontWeight = if (emphasized) FontWeight.SemiBold else FontWeight.Medium, textAlign = TextAlign.End) }
internal fun parseBookingDate(value: String): Date? = runCatching {
    SimpleDateFormat("dd MMMM yyyy", Locale("id", "ID")).apply { isLenient = false }.parse(value)
}.getOrNull()

internal fun dayOfWeekFrom(value: String): Int? = parseBookingDate(value)?.let {
    Calendar.getInstance().apply { time = it }.get(Calendar.DAY_OF_WEEK) - 1
}

internal fun isoDateOf(value: String): String? = parseBookingDate(value)?.let {
    SimpleDateFormat("yyyy-MM-dd", Locale.US).format(it)
}

internal fun endSlot(startTime: String, durationHours: Int): String? {
    if (startTime.isBlank() || durationHours <= 0) return null
    val start = runCatching {
        SimpleDateFormat("HH:mm", Locale.US).apply { isLenient = false }.parse(startTime)
    }.getOrNull() ?: return null
    return SimpleDateFormat("HH:mm", Locale.US).format(Date(start.time + durationHours * 3600000L))
}

internal fun timeToMinutes(value: String): Int? {
    if (value.length < 4) return null
    val hour = value.substringBefore(":").toIntOrNull() ?: return null
    val minute = value.substringAfter(":", "").take(2).toIntOrNull() ?: return null
    if (hour !in 0..23 || minute !in 0..59) return null
    return hour * 60 + minute
}

internal fun minutesToTime(minutes: Int): String = "%02d:%02d".format(minutes / 60, minutes % 60)

internal fun operatingWindow(hours: Pair<String, String>?): Pair<Int, Int>? {
    val (open, close) = hours ?: return null
    val start = timeToMinutes(open) ?: return null
    val end = timeToMinutes(close) ?: return null
    if (end <= start) return null
    return start to end
}

internal fun isStartTimeValid(hours: Pair<String, String>?, value: String, durationHours: Int): Boolean {
    val (open, close) = operatingWindow(hours) ?: return false
    val start = timeToMinutes(value) ?: return false
    return start >= open && start + durationHours * 60 <= close
}

internal fun bundleTimeSlots(hours: Pair<String, String>?, durationHours: Int): List<String> {
    val (open, close) = operatingWindow(hours) ?: return emptyList()
    val latest = close - durationHours * 60
    if (latest < open) return emptyList()
    val slots = mutableListOf<String>()
    var minute = open
    while (minute <= latest) {
        slots.add(minutesToTime(minute))
        minute += 60
    }
    return slots
}

internal fun latestStartTime(hours: Pair<String, String>?, durationHours: Int): String? {
    val (open, close) = operatingWindow(hours) ?: return null
    val latest = close - durationHours * 60
    if (latest < open) return null
    return minutesToTime(latest)
}

internal fun isStartTimeAlreadyPassed(dateStr: String, timeStr: String): Boolean {
        val date = parseBookingDate(dateStr) ?: return false
        val time = runCatching {
            SimpleDateFormat("HH:mm", Locale.US).apply { isLenient = false }.parse(timeStr)
        }.getOrNull() ?: return false
        val cal = Calendar.getInstance()
        cal.time = date
        val timeCal = Calendar.getInstance()
        timeCal.time = time
        cal.set(Calendar.HOUR_OF_DAY, timeCal.get(Calendar.HOUR_OF_DAY))
        cal.set(Calendar.MINUTE, timeCal.get(Calendar.MINUTE))
        cal.set(Calendar.SECOND, 0)
        cal.set(Calendar.MILLISECOND, 0)
        return cal.timeInMillis < System.currentTimeMillis()
    }

/** Nama orang: hanya huruf dan spasi, 2-30 karakter, diawali/diakhiri huruf. */
internal fun isValidPersonName(value: String): Boolean {
    if (value.length !in 2..30) return false
    if (!value.all { it.isLetter() || it == ' ' }) return false
    return value.first().isLetter() && value.last().isLetter()
}

/**
 * Menyatukan status tiket ke booking yang benar.
 * Ticket.id BUKAN Booking.id; pencocokan harus lewat ticket.booking.id.
 */
internal fun applyTicketStatus(
    bookings: List<Booking>,
    tickets: List<com.example.ukomp.data.model.TicketResponse>
): List<Booking> {
    val byBookingId = tickets.mapNotNull { ticket ->
        ticket.booking?.id?.let { id -> id to ticket }
    }.toMap()

    return bookings.map { booking ->
        val ticket = byBookingId[booking.serverId] ?: return@map booking
        booking.copy(
            checkedInAt = ticket.checked_in_at ?: booking.checkedInAt,
            checkedOutAt = ticket.checked_out_at ?: booking.checkedOutAt,
            ticketStatus = ticket.status
        )
    }
}
