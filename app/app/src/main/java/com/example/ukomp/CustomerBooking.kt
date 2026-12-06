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

@Composable internal fun BookingScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    val context = androidx.compose.ui.platform.LocalContext.current
    var showDatePicker by remember { mutableStateOf(false) }
    var showDurationPicker by remember { mutableStateOf(false) }
    var showRoomPicker by remember { mutableStateOf(false) }
    var pendingRoomId by remember(state.selectedRoomId) { mutableStateOf(state.selectedRoomId) }
    val datePickerState = rememberDatePickerState(initialSelectedDateMillis = System.currentTimeMillis())
    val selectedDayOfWeek = remember(state.selectedDate) { dayOfWeekFrom(state.selectedDate) }
    val hoursForDay = selectedDayOfWeek?.let { state.operatingHours[it] }
    val latestStart = remember(hoursForDay, state.duration) { latestStartTime(hoursForDay, state.duration) }
    val hoursMessage = when {
        state.selectedDate.isBlank() -> "Pilih tanggal untuk melihat jam operasional."
        hoursForDay != null && latestStart != null -> "Operasional ${hoursForDay.first}–${hoursForDay.second}. Pilih jam mulai antara ${hoursForDay.first} dan $latestStart."
        hoursForDay != null -> "Durasi ${state.duration} jam melebihi jam operasional ${hoursForDay.first}–${hoursForDay.second}."
        selectedDayOfWeek?.let { state.operatingDays[it] } == false -> "Tutup pada hari ini."
        else -> "Jam operasional belum diatur untuk hari ini."
    }
    // Form booking dibuka kosong: pelanggan memilih tanggal, jam, dan ruangan sendiri.
    LaunchedEffect(state.token) {
        if (state.roomCategories.isEmpty()) vm.loadRoomCategories()
    }
    LaunchedEffect(state.selectedDate, state.selectedTime, state.duration) { vm.refreshAvailability() }
    val snackCount = state.cart.values.sum()
    val roomsToShow = if (state.availableRoomsLoaded) state.availableRooms else state.rooms
    val selectedRoom = roomsToShow.firstOrNull { it.id == state.selectedRoomId }
        ?: roomsToShow.firstOrNull { it.name == state.selectedRoom }
    val selectedStillAvailable = !state.availableRoomsLoaded || roomsToShow.any { it.id == state.selectedRoomId }
    val slotPassed = state.selectedDate.isNotBlank() && state.selectedTime.isNotBlank() &&
        isStartTimeAlreadyPassed(state.selectedDate, state.selectedTime)
    val canContinue = state.selectedRoomId != null &&
        state.selectedDate.isNotBlank() &&
        state.selectedTime.isNotBlank() &&
        hoursForDay != null &&
        !slotPassed &&
        selectedStillAvailable
    val continueBlockReason = when {
        state.selectedRoomId == null -> "Pilih ruangan terlebih dahulu."
        state.selectedDate.isBlank() -> "Pilih tanggal bermain."
        state.selectedTime.isBlank() -> "Pilih jam mulai."
        hoursForDay == null -> "Tempat tutup atau jam operasional belum diatur pada tanggal ini."
        slotPassed -> "Jam mulai sudah lewat. Pilih jam yang masih akan datang."
        !selectedStillAvailable -> "Ruangan pilihanmu sudah penuh pada jadwal ini. Pilih ruangan lain."
        else -> ""
    }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Booking ruangan", "Pilih pengalaman bermainmu", { nav.popBackStack() })
        SectionTitle("Pilih ruangan", MaterialTheme.colorScheme.onSurface)
        if (state.availabilityNote.isNotBlank()) Text(state.availabilityNote, color = MaterialTheme.colorScheme.secondary, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
        else if (!state.availableRoomsLoaded && state.selectedDate.isNotBlank() && state.selectedTime.isNotBlank()) Text("Memeriksa ketersediaan ruangan…", color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
        when {
            roomsToShow.isEmpty() && state.availableRoomsLoaded -> Text("Tidak ada ruangan yang tersedia untuk tanggal dan jam ini. Coba jadwal lain.", color = MaterialTheme.colorScheme.secondary, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
            roomsToShow.isEmpty() -> Text("Inventaris ruangan belum tersedia. Minta admin menambahkan ruangan nyata sebelum booking.", color = MaterialTheme.colorScheme.secondary, modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp))
        }
        OutlinedButton({ showRoomPicker = true }, enabled = roomsToShow.isNotEmpty(), modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()) {
            Icon(Icons.Default.SportsEsports, null, tint = MaterialTheme.colorScheme.onSurface)
            Spacer(Modifier.width(8.dp))
            Column(Modifier.weight(1f)) {
                Text(selectedRoom?.name ?: "Pilih jenis ruangan", color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.SemiBold)
                Text(selectedRoom?.let { "${rupiah(it.price)} per jam" } ?: "Ketuk untuk memilih ruangan", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
            }
        }
        SectionTitle("Atur tanggal", MaterialTheme.colorScheme.onSurface)
        OutlinedButton({ showDatePicker = true }, Modifier.padding(horizontal = 20.dp).fillMaxWidth()) {
            Icon(Icons.Default.CalendarMonth, null, tint = MaterialTheme.colorScheme.onSurface)
            Spacer(Modifier.width(8.dp))
            Column(Modifier.weight(1f)) {
                Text("Pilih tanggal", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                Text(state.selectedDate.ifBlank { "Belum dipilih" }, color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.SemiBold)
            }
        }
        SectionTitle("Jam mulai", MaterialTheme.colorScheme.onSurface)
        Text(hoursMessage, color = if (hoursForDay == null && state.selectedDate.isNotBlank()) MaterialTheme.colorScheme.secondary else MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(horizontal = 20.dp))
        OutlinedButton({
            val initial = state.selectedTime.takeIf { it.length >= 5 } ?: hoursForDay?.first ?: "10:00"
            TimePickerDialog(
                context,
                { _, hour, minute ->
                    val value = "%02d:%02d".format(hour, minute)
                    if (!vm.setTime(value)) {
                        Toast.makeText(
                            context,
                            "Pilih jam mulai antara ${hoursForDay?.first} dan ${latestStart ?: "-"} agar selesai sebelum ${hoursForDay?.second}.",
                            Toast.LENGTH_SHORT
                        ).show()
                    }
                },
                initial.substringBefore(":").toIntOrNull() ?: 10,
                initial.substringAfter(":").take(2).toIntOrNull() ?: 0,
                true
            ).show()
        }, enabled = hoursForDay != null && latestStart != null, modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()) {
            Icon(Icons.Default.Schedule, null, tint = MaterialTheme.colorScheme.onSurface)
            Spacer(Modifier.width(8.dp))
            Column(Modifier.weight(1f)) {
                Text("Pilih jam mulai", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                Text(state.selectedTime.ifBlank { "Belum dipilih" }, color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.SemiBold)
            }
        }
        SectionTitle("Durasi main", MaterialTheme.colorScheme.onSurface)
        OutlinedButton({ showDurationPicker = true }, enabled = hoursForDay != null, modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()) {
            Icon(Icons.Default.Timer, null, tint = MaterialTheme.colorScheme.onSurface)
            Spacer(Modifier.width(8.dp))
            Column(Modifier.weight(1f)) {
                Text("Pilih durasi main", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                Text("${state.duration} jam", color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.SemiBold)
            }
        }
        SectionTitle("Tambah F&B", MaterialTheme.colorScheme.onSurface)
        OutlinedButton({ nav.navigate("makanan") }, Modifier.padding(horizontal = 20.dp).fillMaxWidth()) {
            Icon(Icons.Default.Add, null, tint = MaterialTheme.colorScheme.secondary, modifier = Modifier.size(18.dp))
            Spacer(Modifier.width(8.dp))
            Column(Modifier.weight(1f)) {
                Text("Tambah F&B", color = MaterialTheme.colorScheme.secondary, fontWeight = FontWeight.Medium)
                Text(if (snackCount == 0) "Belum ada item" else "$snackCount item dipilih", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
            }
        }
        if (!canContinue) {
            Text(
                continueBlockReason,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 12.sp,
                modifier = Modifier.padding(horizontal = 20.dp)
            )
        }
        Button({ nav.navigate("ringkasan") }, enabled = canContinue, modifier = Modifier.fillMaxWidth().padding(20.dp), colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.secondary)) { Text("Lanjut ke ringkasan  →") }
    }
    if (showDatePicker) {
        DatePickerDialog(onDismissRequest = { showDatePicker = false }, confirmButton = { TextButton({
            val millis = datePickerState.selectedDateMillis ?: return@TextButton
            val selected = Date(millis)
            val startOfToday = Calendar.getInstance().apply {
                set(Calendar.HOUR_OF_DAY, 0); set(Calendar.MINUTE, 0); set(Calendar.SECOND, 0); set(Calendar.MILLISECOND, 0)
            }
            val cal = Calendar.getInstance()
            cal.add(Calendar.DAY_OF_MONTH, 7)
            if (selected.time < startOfToday.timeInMillis || selected.time > cal.timeInMillis) {
                Toast.makeText(context, "Pilih tanggal antara hari ini dan 7 hari ke depan.", Toast.LENGTH_SHORT).show()
                return@TextButton
            }
            vm.setDate(SimpleDateFormat("dd MMMM yyyy", Locale("id", "ID")).format(selected))
            showDatePicker = false
        }) { Text("Pilih", color = MaterialTheme.colorScheme.secondary) } }, dismissButton = { TextButton({ showDatePicker = false }) { Text("Batal") } }) { DatePicker(state = datePickerState) }
    }
    if (showRoomPicker) {
        AlertDialog(
            onDismissRequest = { showRoomPicker = false },
            title = { Text("Pilih ruangan") },
            text = {
                Column(Modifier.verticalScroll(rememberScrollState())) {
                    roomsToShow.forEach { room ->
                        val selected = pendingRoomId == room.id
                        Row(
                            Modifier.fillMaxWidth().clickable { pendingRoomId = room.id }.padding(vertical = 10.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            RadioButton(selected = selected, onClick = { pendingRoomId = room.id })
                            RoomThumbnail(
                                url = room.photos.firstOrNull() ?: state.roomPhotos[room.id]?.firstOrNull(),
                                contentDescription = "Foto ${room.name}",
                                modifier = Modifier.size(52.dp, 52.dp).padding(end = 10.dp)
                            )
                            Column(Modifier.weight(1f)) {
                                Text(room.name, fontWeight = FontWeight.Bold, color = if (selected) MaterialTheme.colorScheme.secondary else MaterialTheme.colorScheme.onSurface)
                                Text("${room.type} · ${rupiah(room.price)} per jam", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                                room.remaining?.let { Text("Sisa $it ruangan tersedia", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp) }
                            }
                            TextButton(onClick = {
                                pendingRoomId = room.id
                                showRoomPicker = false
                                nav.navigate("room/${room.id}")
                            }) { Text("Detail") }
                        }
                    }
                    if (roomsToShow.isEmpty()) Text("Belum ada ruangan yang bisa dipilih.")
                }
            },
            confirmButton = {
                TextButton(
                    onClick = {
                        roomsToShow.firstOrNull { it.id == pendingRoomId }?.let { vm.setRoom(it) }
                        showRoomPicker = false
                    },
                    enabled = roomsToShow.any { it.id == pendingRoomId }
                ) { Text("Pilih", color = Coral) }
            },
            dismissButton = { TextButton({ showRoomPicker = false }) { Text("Batal") } }
        )
    }
    if (showDurationPicker) {
        AlertDialog(onDismissRequest = { showDurationPicker = false }, title = { Text("Pilih durasi main") }, text = { Column(Modifier.verticalScroll(rememberScrollState())) { (1..12).forEach { duration -> Row(Modifier.fillMaxWidth().clickable { vm.setDuration(duration); showDurationPicker = false }.padding(vertical = 4.dp), verticalAlignment = Alignment.CenterVertically) { RadioButton(selected = state.duration == duration, onClick = { vm.setDuration(duration); showDurationPicker = false }); Text("$duration jam") } } } }, confirmButton = {})
    }
}

@Composable internal fun BundleScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Paket bundling", "Room dan F&B dalam satu harga", { nav.popBackStack() })

        if (state.bundles.isEmpty()) {
            EmptyStateCard(
                icon = Icons.Default.CardGiftcard,
                title = "Belum ada paket",
                description = "Admin belum menambahkan paket bundling. Kamu tetap bisa booking room biasa.",
                actionLabel = "Booking room",
                onAction = { nav.navigate("booking") }
            )
        }

        state.bundles.forEach { bundle ->
            val featured = bundle.name == "Paket Perayaan"
            Surface(
                color = if (featured) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.surface,
                shape = MaterialTheme.shapes.medium,
                border = if (featured) null else BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp).fillMaxWidth()
            ) {
                Column(Modifier.padding(16.dp)) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Text(
                            bundle.name,
                            color = if (featured) MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurface,
                            fontSize = 16.sp,
                            fontWeight = FontWeight.SemiBold,
                            modifier = Modifier.weight(1f)
                        )
                        Text(
                            "${bundle.duration} jam",
                            fontSize = 11.sp,
                            color = if (featured) MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.75f) else MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                    Text(
                        bundle.detail,
                        color = if (featured) MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.8f) else MaterialTheme.colorScheme.onSurfaceVariant,
                        fontSize = 12.sp,
                        lineHeight = 18.sp,
                        modifier = Modifier.padding(top = 6.dp)
                    )
                    Row(Modifier.padding(top = 12.dp), verticalAlignment = Alignment.CenterVertically) {
                        Text(
                            rupiah(bundle.price),
                            color = if (featured) MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurface,
                            fontWeight = FontWeight.SemiBold,
                            fontSize = 16.sp,
                            modifier = Modifier.weight(1f)
                        )
                        Button(
                            { nav.navigate("paket/${bundle.id}") },
                            Modifier.height(38.dp),
                            shape = MaterialTheme.shapes.small,
                            colors = ButtonDefaults.buttonColors(
                                containerColor = if (featured) MaterialTheme.colorScheme.secondary else MaterialTheme.colorScheme.primary
                            )
                        ) {
                            Text("Lihat detail", fontSize = 12.sp, fontWeight = FontWeight.SemiBold)
                        }
                    }
                }
            }
        }
        Spacer(Modifier.height(16.dp))
    }
}

@Composable internal fun BundleDetailScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState, bundleId: Int) {
    val context = androidx.compose.ui.platform.LocalContext.current
    val bundle = state.bundles.firstOrNull { it.id == bundleId }
    var showDatePicker by remember { mutableStateOf(false) }
    var showFnbPicker by remember { mutableStateOf(false) }
    val datePickerState = rememberDatePickerState(initialSelectedDateMillis = System.currentTimeMillis())
    val chosenFnb = state.cart.entries.mapNotNull { (id, qty) ->
        state.menuItems.firstOrNull { it.id == id }?.let { it to qty }
    }
    val foodTotal = chosenFnb.sumOf { (item, qty) -> item.price * qty }
    val hoursForDay = remember(state.selectedDate) { dayOfWeekFrom(state.selectedDate)?.let { state.operatingHours[it] } }
    val timeSlots = remember(hoursForDay, bundle?.duration) { bundleTimeSlots(hoursForDay, bundle?.duration ?: 2) }
    val total = (bundle?.price ?: 0) + foodTotal
    val startTimeValid = state.selectedTime.isNotBlank() && isStartTimeValid(hoursForDay, state.selectedTime, bundle?.duration ?: 2)
    val startTimePassed = state.selectedTime.isNotBlank() && isStartTimeAlreadyPassed(state.selectedDate, state.selectedTime)
    val canContinue = bundle != null && state.selectedDate.isNotBlank() && hoursForDay != null && startTimeValid && !startTimePassed

    // Data bundling dari cache tidak menyimpan isi paket; ambil sekali dari server
    // supaya daftar "Isi paket" langsung terisi.
    LaunchedEffect(bundleId) {
        val current = state.bundles.firstOrNull { it.id == bundleId }
        if (current != null && current.includes.isEmpty() && !state.refreshing) {
            vm.refreshServerData()
        }
    }

    // Setiap tanggal dipilih, jam pertama yang masih tersedia langsung terpilih
    // supaya customer tidak mewarisi jam dari booking sebelumnya.
    LaunchedEffect(state.selectedDate, bundle?.id, bundle?.duration) {
        if (bundle != null && state.selectedDate.isNotBlank() && timeSlots.isNotEmpty()) {
            val firstOpen = timeSlots.firstOrNull { !isStartTimeAlreadyPassed(state.selectedDate, it) }
            if (firstOpen != null) vm.setBundleTime(firstOpen, bundle.duration)
        }
    }

    Column(Modifier.fillMaxSize()) {
        Column(Modifier.weight(1f).verticalScroll(rememberScrollState())) {
            Header("Detail paket", "Harga sudah termasuk room dan F&B", { nav.popBackStack() })

            if (bundle == null) {
                if (state.loading) LoadingRow("Memuat paket…")
                else EmptyStateCard(
                    icon = Icons.Default.CardGiftcard,
                    title = "Paket tidak ditemukan",
                    description = "Paket mungkin sudah tidak aktif. Lihat daftar paket terbaru.",
                    actionLabel = "Lihat paket",
                    onAction = { nav.popBackStack() }
                )
            } else {
                // Foto memakai room yang tipenya sesuai paket; sumbernya katalog cabang
                // (bukan ketersediaan tanggal) agar tetap tampil sebelum tanggal dipilih.
                val bundleRoom = state.catalogRooms.firstOrNull { it.type.equals(bundle.roomType, true) }
                    ?: state.rooms.firstOrNull { it.type.equals(bundle.roomType, true) }
                    ?: state.availableRooms.firstOrNull { it.type.equals(bundle.roomType, true) }
                val bundlePhotos = (bundleRoom?.photos.orEmpty() +
                    state.roomPhotos[bundleRoom?.id].orEmpty()).distinct()

                if (bundlePhotos.isNotEmpty()) {
                    RoomPhotoGallery(
                        urls = bundlePhotos,
                        contentDescription = "Foto paket ${bundle.name}",
                        modifier = Modifier.padding(horizontal = 16.dp, vertical = 10.dp)
                    )
                }

                Column(Modifier.padding(horizontal = 20.dp, vertical = 4.dp)) {
                    Text(bundle.name, fontSize = 20.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                    Row(Modifier.padding(top = 6.dp), verticalAlignment = Alignment.Bottom) {
                        Text(rupiah(bundle.price), fontSize = 24.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                        Text(
                            " · ${bundle.duration} jam",
                            fontSize = 13.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(start = 4.dp, bottom = 3.dp)
                        )
                    }
                    Text(
                        "Room ${bundle.roomType} sudah termasuk",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(top = 2.dp)
                    )
                    if (bundle.detail.isNotBlank()) {
                        Text(
                            bundle.detail,
                            fontSize = 13.sp,
                            lineHeight = 19.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(top = 10.dp)
                        )
                    }
                }

                SectionTitle("Isi paket", MaterialTheme.colorScheme.onSurface)
                Column(Modifier.padding(horizontal = 20.dp)) {
                    if (bundle.includes.isEmpty()) {
                        Text("Rincian isi paket belum diatur admin.", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    } else {
                        bundle.includes.forEachIndexed { index, include ->
                            if (index > 0) {
                                HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant)
                            }
                            Row(Modifier.fillMaxWidth().padding(vertical = 10.dp), verticalAlignment = Alignment.CenterVertically) {
                                Text(
                                    "${include.quantity}×",
                                    fontSize = 13.sp,
                                    fontWeight = FontWeight.Medium,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    modifier = Modifier.width(32.dp)
                                )
                                Text(include.name, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.weight(1f))
                            }
                        }
                    }
                }

                HorizontalDivider(
                    color = MaterialTheme.colorScheme.outlineVariant,
                    modifier = Modifier.padding(horizontal = 20.dp, vertical = 14.dp)
                )

                Text(
                    "Tanggal bermain",
                    fontSize = 13.sp,
                    fontWeight = FontWeight.SemiBold,
                    color = MaterialTheme.colorScheme.onSurface,
                    modifier = Modifier.padding(horizontal = 20.dp)
                )
                OutlinedButton(
                    { showDatePicker = true },
                    Modifier.padding(horizontal = 20.dp, vertical = 8.dp).fillMaxWidth()
                ) {
                    Icon(Icons.Default.CalendarMonth, null, tint = MaterialTheme.colorScheme.onSurface)
                    Spacer(Modifier.width(8.dp))
                    Text(
                        state.selectedDate.ifBlank { "Pilih tanggal" },
                        color = if (state.selectedDate.isBlank()) MaterialTheme.colorScheme.onSurfaceVariant else MaterialTheme.colorScheme.onSurface,
                        fontWeight = FontWeight.Medium,
                        modifier = Modifier.weight(1f)
                    )
                    Text("Ubah", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text(
                    when {
                        state.selectedDate.isBlank() -> "Pilih tanggal untuk melihat jam yang tersedia."
                        hoursForDay != null -> "Room ${bundle.roomType} dipilih otomatis sesuai paket."
                        else -> "Tempat tutup pada tanggal ini. Pilih tanggal lain."
                    },
                    fontSize = 12.sp,
                    lineHeight = 17.sp,
                    color = if (state.selectedDate.isNotBlank() && hoursForDay == null) MaterialTheme.colorScheme.error else MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(horizontal = 20.dp)
                )

                if (state.selectedDate.isNotBlank()) {
                    Text(
                        "Jam mulai",
                        fontSize = 13.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = MaterialTheme.colorScheme.onSurface,
                        modifier = Modifier.padding(start = 20.dp, end = 20.dp, top = 14.dp)
                    )
                    if (hoursForDay == null || timeSlots.isEmpty()) {
                        Text(
                            if (hoursForDay == null) "Jam operasional belum diatur untuk tanggal ini."
                            else "Durasi ${bundle.duration} jam tidak muat di jam operasional ${hoursForDay.first}–${hoursForDay.second}.",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.error,
                            modifier = Modifier.padding(horizontal = 20.dp, vertical = 4.dp)
                        )
                    }
                    val openHours = hoursForDay
                    val latestStart = latestStartTime(openHours, bundle.duration)
                    OutlinedButton(
                        {
                            val initial = state.selectedTime.takeIf { it.length >= 5 } ?: openHours?.first ?: "10:00"
                            TimePickerDialog(
                                context,
                                { _, hour, minute ->
                                    val value = "%02d:%02d".format(hour, minute)
                                    if (!vm.setBundleTime(value, bundle.duration)) {
                                        Toast.makeText(
                                            context,
                                            "Pilih jam mulai antara ${openHours?.first} dan ${latestStart ?: "-"} agar selesai sebelum ${openHours?.second}.",
                                            Toast.LENGTH_SHORT
                                        ).show()
                                    }
                                },
                                initial.substringBefore(":").toIntOrNull() ?: 10,
                                initial.substringAfter(":").take(2).toIntOrNull() ?: 0,
                                true
                            ).show()
                        },
                        enabled = latestStart != null,
                        modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp).fillMaxWidth()
                    ) {
                        Icon(Icons.Default.Schedule, null, tint = MaterialTheme.colorScheme.onSurface)
                        Spacer(Modifier.width(8.dp))
                        Column(Modifier.weight(1f)) {
                            Text("Pilih jam mulai", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                            Text(
                                state.selectedTime.ifBlank { "Belum dipilih" },
                                color = MaterialTheme.colorScheme.onSurface,
                                fontWeight = FontWeight.SemiBold
                            )
                        }
                        Text(
                            if (latestStart != null) "s/d $latestStart" else "-",
                            fontSize = 11.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }

                    if (timeSlots.isNotEmpty()) {
                        Text(
                            if (state.selectedTime.isBlank()) "Pilih jam mulai. Durasi paket ${bundle.duration} jam."
                            else "Main ${state.selectedTime}–${endSlot(state.selectedTime, bundle.duration) ?: state.selectedTime} · ${bundle.duration} jam.",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(horizontal = 20.dp)
                        )
                    }
                }

                Row(Modifier.padding(start = 20.dp, end = 20.dp, top = 18.dp), verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        "Makanan & minuman",
                        fontSize = 13.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = MaterialTheme.colorScheme.onSurface,
                        modifier = Modifier.weight(1f)
                    )
                    Text("Opsional", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }

                if (chosenFnb.isEmpty()) {
                    Text(
                        "Belum ada tambahan. Paket sudah termasuk minuman dan makanan ringan sesuai daftar di atas.",
                        fontSize = 12.sp,
                        lineHeight = 17.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp)
                    )
                    OutlinedButton(
                        { showFnbPicker = true },
                        Modifier.padding(horizontal = 20.dp).fillMaxWidth()
                    ) {
                        Icon(Icons.Default.Add, null, tint = MaterialTheme.colorScheme.secondary, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(6.dp))
                        Text("Tambah F&B", color = MaterialTheme.colorScheme.secondary, fontWeight = FontWeight.Medium)
                    }
                } else {
                    Column(Modifier.padding(horizontal = 20.dp, vertical = 4.dp)) {
                        chosenFnb.forEach { (item, qty) ->
                            Row(Modifier.fillMaxWidth().padding(vertical = 5.dp), verticalAlignment = Alignment.CenterVertically) {
                                Text("${qty}×", fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.width(32.dp))
                                Text(item.name, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.weight(1f))
                                Text(rupiah(item.price * qty), fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface)
                            }
                        }
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.End) {
                            TextButton({ showFnbPicker = true }, contentPadding = PaddingValues(horizontal = 4.dp)) {
                                Text("Ubah pilihan F&B", fontSize = 12.sp, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.secondary)
                            }
                        }
                    }
                }

                Spacer(Modifier.height(16.dp))
            }
        }

        if (bundle != null) {
            Surface(color = MaterialTheme.colorScheme.surface, tonalElevation = 6.dp) {
                Column(
                    Modifier.fillMaxWidth().windowInsetsPadding(WindowInsets.navigationBars)
                        .padding(horizontal = 20.dp, vertical = 12.dp)
                ) {
                    if (state.selectedDate.isNotBlank()) {
                        Text(
                            "${state.selectedDate} · ${state.selectedTime.ifBlank { "-" }}–${endSlot(state.selectedTime, bundle.duration) ?: "-"}",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(bottom = 6.dp)
                        )
                    }
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("Paket", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        Text(rupiah(bundle.price), fontSize = 13.sp)
                    }
                    if (foodTotal > 0) {
                        Row(Modifier.fillMaxWidth().padding(top = 2.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("F&B tambahan", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            Text(rupiah(foodTotal), fontSize = 13.sp)
                        }
                    }
                    HorizontalDivider(Modifier.padding(vertical = 8.dp), color = MaterialTheme.colorScheme.outlineVariant)
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                        Text("Total", fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        Text(rupiah(total), fontSize = 17.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                    }
                    Button(
                        {
                            vm.chooseBundle(bundle.id, bundle.name)
                            nav.navigate("ringkasan")
                        },
                        Modifier.fillMaxWidth().padding(top = 10.dp).height(48.dp),
                        enabled = canContinue && !state.loading,
                        shape = MaterialTheme.shapes.small,
                        colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                    ) {
                        Text("Pesan paket", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
                    }
                    // Jangan ulangi instruksi tanggal: sudah ada di bagian Tanggal bermain.
                    if (state.selectedDate.isNotBlank() && !canContinue) {
                        Text(
                            if (hoursForDay == null) "Tempat tutup pada tanggal ini." else "Pilih jam mulai dulu." ,
                            fontSize = 11.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            textAlign = TextAlign.Center,
                            modifier = Modifier.fillMaxWidth().padding(top = 6.dp)
                        )
                    }
                }
            }
        }
    }

    if (showFnbPicker) {
        FnbPickerDialog(
            items = state.menuItems,
            cart = state.cart,
            onAdd = vm::addMenu,
            onRemove = vm::removeMenu,
            onDismiss = { showFnbPicker = false }
        )
    }

    if (showDatePicker) {
        DatePickerDialog(
            onDismissRequest = { showDatePicker = false },
            confirmButton = {
                TextButton({
                    val millis = datePickerState.selectedDateMillis ?: return@TextButton
                    val selected = Date(millis)
                    val startOfToday = Calendar.getInstance().apply {
                        set(Calendar.HOUR_OF_DAY, 0); set(Calendar.MINUTE, 0); set(Calendar.SECOND, 0); set(Calendar.MILLISECOND, 0)
                    }
                    val limit = Calendar.getInstance().apply { add(Calendar.DAY_OF_MONTH, 7) }
                    if (selected.time < startOfToday.timeInMillis || selected.time > limit.timeInMillis) {
                        Toast.makeText(context, "Pilih tanggal antara hari ini dan 7 hari ke depan.", Toast.LENGTH_SHORT).show()
                        return@TextButton
                    }
                    vm.setDate(SimpleDateFormat("dd MMMM yyyy", Locale("id", "ID")).format(selected))
                    showDatePicker = false
                }) { Text("Pilih", color = MaterialTheme.colorScheme.secondary) }
            },
            dismissButton = { TextButton({ showDatePicker = false }) { Text("Batal") } }
        ) {
            DatePicker(state = datePickerState)
        }
    }
}

@Composable internal fun FnbPickerDialog(
    items: List<MenuItem>,
    cart: Map<Int, Int>,
    onAdd: (Int) -> Unit,
    onRemove: (Int) -> Unit,
    onDismiss: () -> Unit
) {
    var category by remember { mutableStateOf(MenuCategory.FOOD) }
    val visible = items.filter { it.category == category }
    val selectedTotal = cart.entries.sumOf { (id, qty) -> (items.firstOrNull { it.id == id }?.price ?: 0) * qty }

    Dialog(
        onDismissRequest = onDismiss,
        properties = DialogProperties(usePlatformDefaultWidth = false)
    ) {
        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = RoundedCornerShape(14.dp),
            modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp)
        ) {
            Column {
                Row(
                    Modifier.fillMaxWidth().padding(start = 18.dp, end = 8.dp, top = 10.dp, bottom = 4.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text(
                        "Tambah F&B",
                        fontSize = 16.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = MaterialTheme.colorScheme.onSurface,
                        modifier = Modifier.weight(1f)
                    )
                    IconButton(onDismiss, modifier = Modifier.size(36.dp)) {
                        Icon(
                            Icons.Default.Close,
                            "Tutup",
                            tint = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.size(18.dp)
                        )
                    }
                }

                Row(
                    Modifier.fillMaxWidth().padding(horizontal = 18.dp),
                    horizontalArrangement = Arrangement.spacedBy(20.dp)
                ) {
                    MenuCategory.values().forEach { option ->
                        val active = category == option
                        Text(
                            option.title,
                            fontSize = 13.sp,
                            fontWeight = if (active) FontWeight.SemiBold else FontWeight.Normal,
                            color = if (active) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier
                                .clickable { category = option }
                                .padding(vertical = 10.dp)
                        )
                    }
                }

                HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant)

                if (visible.isEmpty()) {
                    Text(
                        "Belum ada menu di kategori ini.",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(18.dp)
                    )
                } else {
                    // Tinggi daftar dihitung eksplisit supaya tombol Selesai tidak
                    // pernah menimpa baris terakhir.
                    val listHeight = (visible.size * 56).coerceAtMost(280).dp
                    Column(Modifier.height(listHeight).verticalScroll(rememberScrollState())) {
                        visible.forEach { item ->
                            val count = cart[item.id] ?: 0
                            Row(
                                Modifier.fillMaxWidth().padding(horizontal = 18.dp, vertical = 8.dp),
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Column(Modifier.weight(1f)) {
                                    Text(item.name, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface, maxLines = 1)
                                    Text(rupiah(item.price), fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                IconButton({ onRemove(item.id) }, enabled = count > 0, modifier = Modifier.size(32.dp)) {
                                    Icon(
                                        Icons.Default.Remove,
                                        "Kurangi ${item.name}",
                                        tint = if (count > 0) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.outlineVariant,
                                        modifier = Modifier.size(18.dp)
                                    )
                                }
                                Text(
                                    "$count",
                                    fontSize = 13.sp,
                                    fontWeight = FontWeight.Medium,
                                    textAlign = TextAlign.Center,
                                    modifier = Modifier.widthIn(min = 24.dp)
                                )
                                IconButton({ onAdd(item.id) }, modifier = Modifier.size(32.dp)) {
                                    Icon(
                                        Icons.Default.Add,
                                        "Tambah ${item.name}",
                                        tint = MaterialTheme.colorScheme.secondary,
                                        modifier = Modifier.size(18.dp)
                                    )
                                }
                            }
                            HorizontalDivider(Modifier.padding(horizontal = 18.dp), color = MaterialTheme.colorScheme.outlineVariant)
                        }
                    }
                }

                if (selectedTotal > 0) {
                    Row(
                        Modifier.fillMaxWidth().padding(horizontal = 18.dp, vertical = 12.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Text(
                            "Tambahan F&B",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.weight(1f)
                        )
                        Text(rupiah(selectedTotal), fontSize = 14.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                    }
                }

                Button(
                    onDismiss,
                    Modifier.fillMaxWidth().padding(horizontal = 18.dp).padding(bottom = 16.dp).height(44.dp),
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                ) {
                    Text("Selesai", fontSize = 14.sp, fontWeight = FontWeight.SemiBold)
                }
            }
        }
    }
}

@Composable internal fun FoodScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    var selectedCategory by remember { mutableStateOf(MenuCategory.FOOD) }
    val visibleMenu = state.menuItems.filter { it.category == selectedCategory }
    val foodTotal = state.cart.entries.sumOf { (id, quantity) -> (state.menuItems.find { it.id == id }?.price ?: 0) * quantity }
    val itemCount = state.cart.values.sum()

    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState())) {
        Header("Makanan & minuman", "Tambahan untuk sesi bermainmu", { nav.popBackStack() })

        Row(Modifier.fillMaxWidth().padding(horizontal = 20.dp), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            MenuCategory.values().forEach { category ->
                val active = selectedCategory == category
                Surface(
                    color = if (active) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.surface,
                    shape = CircleShape,
                    border = if (active) null else BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
                    modifier = Modifier.clickable { selectedCategory = category }
                ) {
                    Text(
                        category.title,
                        fontSize = 12.sp,
                        fontWeight = if (active) FontWeight.SemiBold else FontWeight.Normal,
                        color = if (active) MaterialTheme.colorScheme.onPrimary else MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(horizontal = 14.dp, vertical = 7.dp)
                    )
                }
            }
        }

        if (visibleMenu.isEmpty()) {
            Spacer(Modifier.height(8.dp))
            EmptyStateCard(
                icon = Icons.Default.Fastfood,
                title = "Menu belum tersedia",
                description = "Kategori ini masih kosong. Pilih kategori lain atau lanjut tanpa F&B."
            )
        }

        visibleMenu.forEach { item ->
            val count = state.cart[item.id] ?: 0
            Surface(
                color = MaterialTheme.colorScheme.surface,
                shape = MaterialTheme.shapes.medium,
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 5.dp).fillMaxWidth()
            ) {
                Row(Modifier.padding(horizontal = 14.dp, vertical = 10.dp), verticalAlignment = Alignment.CenterVertically) {
                    Column(Modifier.weight(1f)) {
                        Text(item.name, fontWeight = FontWeight.Medium, fontSize = 14.sp, color = MaterialTheme.colorScheme.onSurface, maxLines = 1)
                        Text(rupiah(item.price), color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp, modifier = Modifier.padding(top = 2.dp))
                    }
                    IconButton({ vm.removeMenu(item.id) }, enabled = count > 0, modifier = Modifier.size(32.dp)) {
                        Icon(Icons.Default.RemoveCircleOutline, "Kurangi", tint = if (count > 0) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.outlineVariant)
                    }
                    Text("$count", fontWeight = FontWeight.SemiBold, fontSize = 14.sp, modifier = Modifier.widthIn(min = 20.dp), textAlign = TextAlign.Center)
                    IconButton({ vm.addMenu(item.id) }, modifier = Modifier.size(32.dp)) {
                        Icon(Icons.Default.AddCircle, "Tambah", tint = MaterialTheme.colorScheme.secondary)
                    }
                }
            }
        }

        Spacer(Modifier.height(12.dp))

        Surface(color = MaterialTheme.colorScheme.surface, tonalElevation = 6.dp) {
            Column(Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 12.dp)) {
                if (foodTotal > 0) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("$itemCount item dipilih", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        Text(rupiah(foodTotal), fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
                    }
                }
                Button(
                    { nav.navigate("ringkasan") },
                    Modifier.fillMaxWidth().padding(top = 8.dp).height(46.dp),
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                ) {
                    Text(
                        if (foodTotal > 0) "Lanjut · ${rupiah(foodTotal)}" else "Lanjut ke ringkasan",
                        fontWeight = FontWeight.SemiBold,
                        fontSize = 14.sp
                    )
                }
            }
        }
    }
}

@Composable internal fun SummaryScreen(nav: NavHostController, vm: BookPlayViewModel, state: UiState) {
    val context = androidx.compose.ui.platform.LocalContext.current
    val activity = context as? Activity
    var paymentMethod by remember { mutableStateOf("midtrans") }
    val roomPool = if (state.availableRoomsLoaded) state.availableRooms else state.rooms
    val room = roomPool.firstOrNull { it.id == state.selectedRoomId }
        ?: roomPool.firstOrNull { it.name == state.selectedRoom }
        ?: state.rooms.firstOrNull { it.id == state.selectedRoomId }
    val roomPrice = room?.price ?: 0
    val foodTotal = state.cart.entries.sumOf { (id, quantity) -> (state.menuItems.find { it.id == id }?.price ?: 0) * quantity }
    val bundle = state.bundles.find { it.id == state.selectedBundleId } ?: state.bundles.find { it.name == state.selectedBundle }
    // Mode paket: room dan jam sudah termasuk harga paket, jadi tidak dihitung terpisah.
    val packageMode = bundle != null && state.selectedBundleId != null
    val total = if (packageMode) {
        (bundle?.price ?: 0) + foodTotal
    } else {
        roomPrice * state.duration + foodTotal + (bundle?.price ?: 0)
    }
    val busy = state.loading || state.paymentLoading
    val message = state.message

    Column(Modifier.fillMaxSize()) {
      Column(Modifier.weight(1f).verticalScroll(rememberScrollState())) {
        Header("Ringkasan booking", "Periksa pesanan sebelum dibayar", { nav.popBackStack() })

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(14.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    RoomThumbnail(
                        url = room?.photos?.firstOrNull(),
                        contentDescription = "Foto ${state.selectedRoom}",
                        modifier = Modifier.size(56.dp)
                    )
                    Column(Modifier.weight(1f).padding(horizontal = 12.dp)) {
                        Text(
                            if (packageMode) bundle?.name.orEmpty() else state.selectedRoom.ifBlank { "Room belum dipilih" },
                            fontWeight = FontWeight.SemiBold,
                            fontSize = 14.sp,
                            color = MaterialTheme.colorScheme.onSurface
                        )
                        Text(
                            if (packageMode) "${state.selectedDate} · ${state.selectedTime} · ${bundle?.duration ?: 0} jam"
                            else "${state.selectedDate} · ${state.selectedTime}",
                            fontSize = 12.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(top = 2.dp)
                        )
                        Text(
                            if (packageMode) "Room ${bundle?.roomType ?: "-"} · harga paket" else "${state.duration} jam · ${rupiah(roomPrice)}/jam",
                            fontSize = 11.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                    TextButton({ nav.navigate(if (packageMode) "paket/${bundle?.id ?: 0}" else "booking") }) {
                        Text("Ubah", fontSize = 12.sp, fontWeight = FontWeight.Medium)
                    }
                }
            }
        }

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp, vertical = 10.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(vertical = 6.dp)) {
                Text(
                    "Rincian biaya",
                    fontSize = 13.sp,
                    fontWeight = FontWeight.SemiBold,
                    color = MaterialTheme.colorScheme.onSurface,
                    modifier = Modifier.padding(horizontal = 16.dp, vertical = 6.dp)
                )
                if (packageMode) {
                    SummaryRow("Paket ${bundle?.name ?: ""}", rupiah(bundle?.price ?: 0))
                    SummaryRow("Termasuk", "Room ${bundle?.roomType ?: "-"} · ${bundle?.duration ?: 0} jam")
                } else {
                    SummaryRow("Room × ${state.duration} jam", rupiah(roomPrice * state.duration))
                    SummaryRow("Paket", if (bundle == null) "Tidak ada" else "${bundle.name} · ${rupiah(bundle.price)}")
                }
                SummaryRow("F&B tambahan", if (foodTotal == 0) "Tidak ada" else rupiah(foodTotal))
                SummaryRow("Cabang", state.branchName.ifBlank { "-" })
                HorizontalDivider(Modifier.padding(horizontal = 16.dp, vertical = 8.dp), color = MaterialTheme.colorScheme.outlineVariant)
                SummaryRow("Total dibayar", rupiah(total), true)
            }
        }

        Surface(
            color = MaterialTheme.colorScheme.surface,
            shape = MaterialTheme.shapes.medium,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
            modifier = Modifier.padding(horizontal = 20.dp).fillMaxWidth()
        ) {
            Column(Modifier.padding(14.dp)) {
                Text("Metode pembayaran", fontWeight = FontWeight.SemiBold, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface)

                listOf(
                    Triple("midtrans", "Bayar online", "QRIS, e-wallet, VA, atau kartu lewat Midtrans"),
                    Triple("cash_at_counter", "Bayar di tempat", "Dikonfirmasi admin atau kasir")
                ).forEach { (key, title, subtitle) ->
                    val active = paymentMethod == key
                    Row(
                        Modifier.fillMaxWidth().padding(top = 8.dp).clickable { paymentMethod = key },
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        RadioButton(selected = active, onClick = { paymentMethod = key })
                        Column(Modifier.weight(1f).padding(start = 4.dp)) {
                            Text(title, fontWeight = FontWeight.Medium, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface)
                            Text(subtitle, fontSize = 11.sp, lineHeight = 16.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                    }
                }

                if (paymentMethod == "midtrans") {
                    Text(
                        "Kanal pembayaran",
                        fontWeight = FontWeight.Medium,
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(top = 12.dp, bottom = 2.dp)
                    )
                    listOf(
                        "" to "Semua metode (pilih di Midtrans)",
                        "bca_va" to "BCA Virtual Account",
                        "bni_va" to "BNI Virtual Account",
                        "bri_va" to "BRI Virtual Account",
                        "permata_va" to "Permata Virtual Account",
                        "echannel" to "Mandiri Bill Payment",
                        "other_qris" to "QRIS (scan QR code)",
                        "shopeepay" to "ShopeePay",
                        "gopay" to "GoPay",
                        "dana" to "DANA",
                        "alfamart" to "Alfamart",
                        "indomaret" to "Indomaret",
                        "akulaku" to "Akulaku",
                        "kredivo" to "Kredivo",
                        "credit_card" to "Kartu Kredit"
                    ).forEach { (key, label) ->
                        Row(
                            Modifier.fillMaxWidth().clickable { vm.setPaymentChannel(key) },
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            RadioButton(selected = state.paymentChannel == key, onClick = { vm.setPaymentChannel(key) }, modifier = Modifier.size(36.dp))
                            Text(label, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurface, modifier = Modifier.padding(start = 6.dp))
                        }
                    }
                }
            }
        }

        if (message.isNotBlank()) {
            val positive = message.contains("berhasil", true) || message.contains("Membuka", true) || message.contains("Menyiapkan", true)
            if (positive) {
                Text(message, color = successTone(), fontSize = 12.sp, modifier = Modifier.padding(horizontal = 20.dp, vertical = 8.dp))
            } else {
                ErrorCard(message, onRetry = { vm.refreshServerData() })
            }
        }

        Spacer(Modifier.height(16.dp))
      }

        Surface(color = MaterialTheme.colorScheme.surface, tonalElevation = 6.dp) {
            Column(
                Modifier
                    .fillMaxWidth()
                    .windowInsetsPadding(WindowInsets.navigationBars)
                    .padding(horizontal = 20.dp, vertical = 12.dp)
            ) {
                Row(Modifier.fillMaxWidth().padding(bottom = 8.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Total", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    Text(rupiah(total), fontSize = 15.sp, fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.onSurface)
                }
                Button(
                    {
                        vm.createBooking(paymentMethod) { ok, code, serverId ->
                            if (ok) {
                                if (paymentMethod == "midtrans" && activity != null && serverId != null) {
                                    vm.startMidtransPayment(activity, serverId, code)
                                    nav.navigate("bayar/$code") { popUpTo("ringkasan") { inclusive = true } }
                                } else {
                                    nav.navigate("transaksi") { popUpTo("ringkasan") { inclusive = true } }
                                }
                            }
                        }
                    },
                    Modifier.fillMaxWidth().height(48.dp),
                    enabled = !busy && (packageMode || state.selectedRoomId != null),
                    shape = MaterialTheme.shapes.small,
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.primary)
                ) {
                    if (busy) CircularProgressIndicator(Modifier.size(18.dp), color = MaterialTheme.colorScheme.onPrimary, strokeWidth = 2.dp)
                    else Text(
                        if (paymentMethod == "midtrans") "Buat booking & bayar" else "Simpan booking (bayar di tempat)",
                        fontWeight = FontWeight.SemiBold,
                        fontSize = 14.sp
                    )
                }
                if (!packageMode && state.selectedRoomId == null) {
                    Text(
                        "Ruangan belum dipilih. Pilih ruangan dulu agar pesanan bisa dibuat.",
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        fontSize = 11.sp,
                        textAlign = TextAlign.Center,
                        modifier = Modifier.fillMaxWidth().padding(top = 6.dp)
                    )
                }
                TextButton(
                    { nav.navigate(if (!packageMode && state.selectedRoomId == null) "booking" else "makanan") },
                    Modifier.align(Alignment.CenterHorizontally)
                ) {
                    Text(
                        if (!packageMode && state.selectedRoomId == null) "Pilih ruangan" else "Atur ulang F&B",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
        }
    }
}
