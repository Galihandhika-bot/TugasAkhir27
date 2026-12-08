package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ColumnScope
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.Logout
import androidx.compose.material.icons.filled.Assessment
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.filled.Category
import androidx.compose.material.icons.filled.Dashboard
import androidx.compose.material.icons.filled.Devices
import androidx.compose.material.icons.filled.EventBusy
import androidx.compose.material.icons.filled.Fastfood
import androidx.compose.material.icons.filled.History
import androidx.compose.material.icons.filled.Inventory2
import androidx.compose.material.icons.filled.MeetingRoom
import androidx.compose.material.icons.filled.MoreHoriz
import androidx.compose.material.icons.filled.People
import androidx.compose.material.icons.filled.Place
import androidx.compose.material.icons.filled.QrCodeScanner
import androidx.compose.material.icons.filled.ReceiptLong
import androidx.compose.material.icons.filled.Schedule
import androidx.compose.material.icons.filled.Settings
import androidx.compose.material.icons.filled.ConfirmationNumber
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.foundation.clickable
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.OutlinedTextField
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.material3.RadioButton
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.example.ukomp.R
import com.example.ukomp.data.admin.AdminSession
import com.example.ukomp.data.admin.AdminSessionStore
import com.example.ukomp.ui.components.AppSnackbarHost
import com.example.ukomp.ui.components.InitialsAvatar
import com.example.ukomp.ui.components.MenuGroup
import com.example.ukomp.ui.components.MenuRow
import com.example.ukomp.ui.components.PrimaryAction
import com.example.ukomp.ui.components.ScreenBottomPadding
import com.example.ukomp.ui.components.SectionCard
import com.example.ukomp.ui.components.SectionHeader
import com.example.ukomp.ui.components.rememberMessageHost
import com.example.ukomp.ui.components.showMessage

private enum class AdminTab(val label: String) {
    DASHBOARD("Dashboard"),
    SCAN("Scan"),
    BOOKING("Booking"),
    TICKET("Tiket"),
    MORE("Lainnya")
}

/**
 * Kerangka aplikasi admin. Layar operasional diisi pada G2–G3;
 * untuk sekarang setiap tab menampilkan status pekerjaannya.
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun AdminShell(
    session: AdminSession,
    onLogout: () -> Unit,
    onLogoutAll: () -> Unit,
    onClose: () -> Unit
) {
    var tab by remember { mutableStateOf(AdminTab.DASHBOARD) }
    // Satu host untuk seluruh shell admin (M4): pesan aksi muncul di tempat yang
    // sama, tidak lagi tersebar sebagai kotak inline per layar.
    val messageHost = rememberMessageHost()

    val context = LocalContext.current
    val sessionStore = remember { AdminSessionStore(context) }
    // Super admin: cabang aktif yang dipilih di menu "Lainnya" (0 = semua cabang).
    // Disimpan di SharedPreferences karena request lain mengirimnya sebagai `branch_id`.
    var activeBranchId by remember {
        mutableStateOf(if (session.isSuperAdmin) sessionStore.activeBranchId() else session.branchId)
    }
    var activeBranchName by remember {
        mutableStateOf(if (session.isSuperAdmin) sessionStore.activeBranchName() else "")
    }

    // Konfirmasi pindah cabang: sebelumnya dialog hanya menutup tanpa jejak.
    var announcedBranch by remember { mutableStateOf<Pair<Int, String>?>(null) }
    LaunchedEffect(activeBranchId, activeBranchName) {
        val current = activeBranchId to activeBranchName
        when {
            announcedBranch == null -> announcedBranch = current
            announcedBranch != current -> {
                announcedBranch = current
                messageHost.showMessage(
                    if (activeBranchId == 0) "Menampilkan semua cabang" else "Cabang aktif: $activeBranchName"
                )
            }
        }
    }
    val scanViewModel: AdminScanViewModel = viewModel()
    val dashboardViewModel: AdminDashboardViewModel = viewModel()
    val bookingsViewModel: AdminBookingsViewModel = viewModel()
    val ticketsViewModel: AdminTicketsViewModel = viewModel()
    val transactionsViewModel: AdminTransactionsViewModel = viewModel()

    // ViewModel hidup selama proses aplikasi, jadi error/data sesi lama bisa
    // tertinggal setelah logout lalu login akun lain (dulu muncul
    // "Unauthenticated." padahal token baru sudah sah). Muat ulang sekali tiap
    // token berganti supaya layar langsung sesuai sesi yang sedang aktif.
    LaunchedEffect(session.token) {
        dashboardViewModel.refresh()
        bookingsViewModel.refresh()
        ticketsViewModel.refresh()
        scanViewModel.refresh()
    }

    Scaffold(
        modifier = Modifier.imePadding(),
        snackbarHost = { AppSnackbarHost(messageHost) },
        topBar = {
            TopAppBar(
                title = {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        // Logo monogram dari pemilik produk (letter B/P). Diclip membulat
                        // supaya seragam dengan kartu & tombol lain di aplikasi.
                        Image(
                            painter = painterResource(R.drawable.admin_logo),
                            contentDescription = "PlayBook",
                            modifier = Modifier
                                .size(30.dp)
                                .clip(RoundedCornerShape(8.dp))
                        )
                        Column(Modifier.padding(start = 10.dp)) {
                            Text("PlayBook Admin", fontSize = 14.sp, fontWeight = FontWeight.SemiBold)
                            // Nama admin tidak ditampilkan lagi (permintaan pemilik produk);
                            // yang tetap perlu terlihat hanya konteks cabang untuk super admin.
                            if (session.isSuperAdmin) {
                                Text(
                                    if (activeBranchId == 0) "Semua cabang"
                                    else activeBranchName.ifBlank { "Cabang $activeBranchId" },
                                    fontSize = 11.sp,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                            }
                        }
                    }
                }
            )
        },
        bottomBar = {
            // Sama seperti shell pelanggan: permukaan rata tanpa tonal elevation,
            // supaya kedua sisi aplikasi tidak terlihat seperti dua produk.
            NavigationBar(containerColor = MaterialTheme.colorScheme.surface, tonalElevation = 0.dp) {
                AdminTab.entries.forEach { item ->
                    NavigationBarItem(
                        selected = tab == item,
                        onClick = {
                            if (tab != item) {
                                tab = item

                                // Muat ulang saat tab dipilih supaya perubahan dari layar lain
                                // (mis. check-in di tab Scan) langsung terlihat di Tiket/Booking.
                                when (item) {
                                    AdminTab.DASHBOARD -> dashboardViewModel.refresh()
                                    AdminTab.BOOKING -> bookingsViewModel.refresh()
                                    AdminTab.TICKET -> ticketsViewModel.refresh()
                                    AdminTab.MORE -> transactionsViewModel.refresh()
                                    AdminTab.SCAN -> scanViewModel.refresh()
                                }
                            }
                        },
                        icon = {
                            Icon(
                                when (item) {
                                    AdminTab.DASHBOARD -> Icons.Default.Dashboard
                                    AdminTab.SCAN -> Icons.Default.QrCodeScanner
                                    AdminTab.BOOKING -> Icons.Default.CalendarMonth
                                    AdminTab.TICKET -> Icons.Default.ConfirmationNumber
                                    AdminTab.MORE -> Icons.Default.MoreHoriz
                                },
                                contentDescription = item.label
                            )
                        },
                        label = { Text(item.label, fontSize = 11.sp) }
                    )
                }
            }
        }
    ) { padding ->
        // State dikumpulkan sekali di sini supaya kerangka bisa memutuskan apakah
        // layar sedang memuat ulang (indikator tarik-untuk-muat-ulang).
        val dashboardState by dashboardViewModel.state.collectAsState()
        val bookingsState by bookingsViewModel.state.collectAsState()
        val ticketsState by ticketsViewModel.state.collectAsState()

        val refreshAction: (() -> Unit)? = when (tab) {
            AdminTab.DASHBOARD -> dashboardViewModel::refresh
            AdminTab.BOOKING -> bookingsViewModel::refresh
            AdminTab.TICKET -> ticketsViewModel::refresh
            // Tab Scan punya kamera dan alurnya sendiri; tab Lainnya bergulir sendiri.
            else -> null
        }
        val refreshing = when (tab) {
            AdminTab.DASHBOARD -> dashboardState.loading && dashboardState.data != null
            AdminTab.BOOKING -> bookingsState.loading && bookingsState.bookings.isNotEmpty()
            AdminTab.TICKET -> ticketsState.loading && ticketsState.tickets.isNotEmpty()
            else -> false
        }

        Box(Modifier.fillMaxSize().padding(padding)) {
            if (tab == AdminTab.MORE) {
                // Tab "Lainnya" mengatur gulirannya sendiri supaya tombol kembali
                // tiap layar operasional menempel di atas (lihat SubScreen).
                MoreTab(
                    session = session,
                    onLogout = onLogout,
                    onLogoutAll = onLogoutAll,
                    onClose = onClose,
                    transactionsViewModel = transactionsViewModel,
                    activeBranchId = activeBranchId,
                    onBranchChanged = { id, name ->
                        activeBranchId = id
                        activeBranchName = name
                        sessionStore.saveActiveBranch(id, name)
                    }
                )
            } else {
                val body: @Composable () -> Unit = {
                    Column(
                        Modifier
                            .fillMaxSize()
                            .verticalScroll(rememberScrollState())
                            .padding(horizontal = 20.dp)
                            .padding(top = 20.dp, bottom = ScreenBottomPadding)
                    ) {
                        when (tab) {
                            AdminTab.DASHBOARD -> AdminDashboardScreen(
                                state = dashboardState,
                                onRefresh = dashboardViewModel::refresh,
                                recentBookings = bookingsState.bookings.take(3),
                                onOpenBooking = { booking ->
                                    tab = AdminTab.BOOKING
                                    bookingsViewModel.openDetail(booking.id)
                                },
                                onSeeAllBookings = { tab = AdminTab.BOOKING }
                            )
                            AdminTab.SCAN -> {
                                val scanState by scanViewModel.state.collectAsState()

                                AdminScanScreen(
                                    state = scanState,
                                    onCodeChange = scanViewModel::onCodeChange,
                                    onSearch = scanViewModel::submitManual,
                                    onScanned = scanViewModel::onScanned,
                                    onStartCamera = scanViewModel::startCamera,
                                    onStopCamera = scanViewModel::stopCamera,
                                    onToggleTorch = scanViewModel::toggleTorch,
                                    onTorchAvailable = scanViewModel::setTorchAvailable,
                                    onFrameAvailable = scanViewModel::setLastFrameVisible,
                                    onCheckIn = { allowUnpaid -> scanViewModel.checkIn(allowUnpaid) },
                                    onRevokeScan = scanViewModel::revokeScan,
                                    onFinish = scanViewModel::finish,
                                    onRetry = scanViewModel::retry,
                                    onDismissUsedDialog = scanViewModel::dismissUsedDialog,
                                    onCheckOut = scanViewModel::checkOut,
                                    onPickWaiting = scanViewModel::lookupWaiting,
                                    onRefresh = scanViewModel::refreshLists,
                                    onDismissMessages = scanViewModel::dismissMessages
                                )
                            }
                            AdminTab.BOOKING -> AdminBookingsScreen(
                                state = bookingsState,
                                onRefresh = bookingsViewModel::refresh,
                                onFilter = bookingsViewModel::setFilter,
                                onQueryChange = bookingsViewModel::setQuery,
                                onLoadMore = bookingsViewModel::loadMore,
                                onOpen = bookingsViewModel::openDetail,
                                onCloseDetail = bookingsViewModel::closeDetail,
                                onUpdateStatus = bookingsViewModel::updateStatus,
                                onMarkPaid = bookingsViewModel::markPaid,
                                onCancel = bookingsViewModel::cancel,
                                onResendReceipt = bookingsViewModel::resendReceipt,
                                onRescheduleOpen = bookingsViewModel::openReschedule,
                                onRescheduleClose = bookingsViewModel::closeReschedule,
                                onReschedule = bookingsViewModel::reschedule,
                                onItemsOpen = bookingsViewModel::openItems,
                                onItemsClose = bookingsViewModel::closeItems,
                                onItemQuantity = bookingsViewModel::setItemQuantity,
                                onItemsSave = bookingsViewModel::saveItems,
                                onWalkInOpen = bookingsViewModel::openWalkIn,
                                onWalkInClose = bookingsViewModel::closeWalkIn,
                                onWalkInQuantity = bookingsViewModel::setWalkInQuantity,
                                onWalkInSubmit = bookingsViewModel::submitWalkIn,
                                onDismissMessages = bookingsViewModel::dismissMessages
                            )
                            AdminTab.TICKET -> AdminTicketsScreen(
                                state = ticketsState,
                                onRefresh = ticketsViewModel::refresh,
                                onStage = ticketsViewModel::setStage,
                                onQueryChange = ticketsViewModel::setQuery,
                                onStatusChange = ticketsViewModel::setStatus,
                                onVisitDateChange = ticketsViewModel::setVisitDate,
                                onLoadMore = ticketsViewModel::loadMore,
                                onOpen = ticketsViewModel::openDetail,
                                onCloseDetail = ticketsViewModel::closeDetail,
                                onCheckOut = ticketsViewModel::checkOut,
                                onDismissMessages = ticketsViewModel::dismissMessages
                            )
                            AdminTab.MORE -> Unit
                        }
                    }
                }

                val refresh = refreshAction
                if (refresh == null) {
                    body()
                } else {
                    PullToRefreshBox(
                        isRefreshing = refreshing,
                        onRefresh = refresh,
                        modifier = Modifier.fillMaxSize()
                    ) {
                        body()
                    }
                }
            }
        }
    }
}

@Composable
private fun MoreTab(
    session: AdminSession,
    onLogout: () -> Unit,
    onLogoutAll: () -> Unit,
    onClose: () -> Unit,
    transactionsViewModel: AdminTransactionsViewModel,
    activeBranchId: Int,
    onBranchChanged: (Int, String) -> Unit
) {
    var showTransactions by remember { mutableStateOf(false) }
    var showRooms by remember { mutableStateOf(false) }
    var showCategories by remember { mutableStateOf(false) }
    var showFnb by remember { mutableStateOf(false) }
    var showBundles by remember { mutableStateOf(false) }
    var showHours by remember { mutableStateOf(false) }
    var showClosures by remember { mutableStateOf(false) }
    var showSettings by remember { mutableStateOf(false) }
    var showUsers by remember { mutableStateOf(false) }
    var showReports by remember { mutableStateOf(false) }
    var showLogs by remember { mutableStateOf(false) }
    var showBranchPicker by remember { mutableStateOf(false) }
    // Ganti cabang = login ulang: pilihan cabang ditahan di sini sampai admin
    // mengonfirmasi kata sandi + kode 2FA.
    var reauthBranch by remember { mutableStateOf<Pair<Int, String>?>(null) }
    val roomsViewModel: AdminRoomsViewModel = viewModel()
    val categoriesViewModel: AdminRoomCategoriesViewModel = viewModel()
    val fnbViewModel: AdminFnbViewModel = viewModel()
    val bundlesViewModel: AdminBundlesViewModel = viewModel()
    val hoursViewModel: AdminOperatingHoursViewModel = viewModel()
    val closuresViewModel: AdminClosuresViewModel = viewModel()
    val settingsViewModel: AdminSettingsViewModel = viewModel()
    val usersViewModel: AdminUsersViewModel = viewModel()
    val reportsViewModel: AdminReportsViewModel = viewModel()
    val logsViewModel: AdminActivityLogsViewModel = viewModel()
    val branchesViewModel: AdminBranchesViewModel = viewModel()

    // Tombol kembali kini menempel di header tiap layar (lihat SubScreen), tetapi
    // back sistem juga harus menutup layar operasional yang sedang terbuka, bukan
    // keluar dari aplikasi.
    BackHandler(
        enabled = showLogs || showReports || showUsers ||
            showHours || showClosures || showSettings || showBundles || showFnb || showCategories || showRooms ||
            showTransactions
    ) {
        when {
            showLogs -> showLogs = false
            showReports -> showReports = false
            showUsers -> showUsers = false
            showSettings -> showSettings = false
            showHours -> showHours = false
            showClosures -> showClosures = false
            showBundles -> showBundles = false
            showFnb -> showFnb = false
            showCategories -> showCategories = false
            showRooms -> showRooms = false
            showTransactions -> showTransactions = false
        }
    }

    if (reauthBranch != null) {
        val branchesState by branchesViewModel.state.collectAsState()
        val target = reauthBranch

        BranchReauthDialog(
            branchName = target?.second ?: "cabang lain",
            busy = branchesState.busy,
            error = branchesState.error,
            onDismiss = {
                reauthBranch = null
                branchesViewModel.dismissMessages()
            },
            onConfirm = { password, code ->
                val branchId = target?.first ?: 0
                val branchName = target?.second ?: "Semua cabang"

                branchesViewModel.switchTo(branchId, password, code) { resolved ->
                    reauthBranch = null
                    branchesViewModel.dismissMessages()
                    onBranchChanged(resolved, branchName)
                }
            }
        )
    }

    if (showBranchPicker) {
        val branchesState by branchesViewModel.state.collectAsState()

        AlertDialog(
            onDismissRequest = { showBranchPicker = false },
            title = { Text("Pilih cabang aktif") },
            text = {
                Column {
                    Text(
                        "Ganti cabang perlu login ulang: siapkan kata sandi dan kode Google Authenticator.",
                        fontSize = 12.sp,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                    Spacer(Modifier.height(8.dp))
                    listOf(0 to "Semua cabang").plus(
                        branchesState.branches.filter { it.is_active }.map { it.id to "${it.name} · ${it.code}" }
                    ).forEach { (id, label) ->
                        val branchName = if (id == 0) "Semua cabang" else label.substringBefore(" · ")
                        Row(
                            Modifier.fillMaxWidth().clickable {
                                showBranchPicker = false
                                reauthBranch = id to branchName
                            },
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            RadioButton(
                                selected = activeBranchId == id,
                                onClick = {
                                    showBranchPicker = false
                                    reauthBranch = id to branchName
                                }
                            )
                            Text(label, fontSize = 13.sp)
                        }
                    }
                }
            },
            confirmButton = {
                TextButton(onClick = { showBranchPicker = false }) { Text("Tutup") }
            }
        )
    }

    if (showLogs) {
        val logsState by logsViewModel.state.collectAsState()

        SubScreen(onBack = { showLogs = false }) {            AdminActivityLogsScreen(
                state = logsState,
                onRefresh = logsViewModel::refresh,
                onActionChange = logsViewModel::setAction,
                onDateChange = logsViewModel::setDate,
                onQueryChange = logsViewModel::setQuery,
                onLoadMore = logsViewModel::loadMore,
                onDismissMessages = logsViewModel::dismissMessages
            )
        }
        return
    }

    if (showReports) {
        val reportsState by reportsViewModel.state.collectAsState()

        SubScreen(onBack = { showReports = false }) {
            AdminReportsScreen(
                state = reportsState,
                onRefresh = reportsViewModel::refresh,
                onStartDateChange = reportsViewModel::setStartDate,
                onEndDateChange = reportsViewModel::setEndDate,
                onStatusChange = reportsViewModel::setStatus,
                onExportCsv = reportsViewModel::exportCsv,
                onExportPdf = reportsViewModel::exportPdf,
                onDismissMessages = reportsViewModel::dismissMessages
            )
        }
        return
    }

    if (showUsers) {
        val usersState by usersViewModel.state.collectAsState()
        val editing = usersState.editing != null || usersState.creating

        SubScreen(
            backLabel = if (editing) "Kembali ke daftar pengguna" else "Kembali ke menu",
            onBack = {
                if (editing) {
                    usersViewModel.closeDetail()
                    usersViewModel.closeCreate()
                } else {
                    showUsers = false
                }
            }
        ) {
            AdminUsersScreen(
                state = usersState,
                isSuperAdmin = session.isSuperAdmin,
                onRefresh = usersViewModel::refresh,
                onQueryChange = usersViewModel::setQuery,
                onOpen = usersViewModel::openDetail,
                onCloseDetail = usersViewModel::closeDetail,
                onSetRole = usersViewModel::setRole,
                onSetStatus = usersViewModel::setStatus,
                onDelete = usersViewModel::delete,
                onResetTwoFactor = usersViewModel::resetTwoFactor,
                onStaffRole = usersViewModel::setStaffRole,
                onStaffBranch = usersViewModel::setStaffBranch,
                onStaffPassword = usersViewModel::setStaffPassword,
                onStaffCode = usersViewModel::setStaffCode,
                onSaveStaff = usersViewModel::saveStaff,
                onCreateOpen = usersViewModel::openCreate,
                onCreateClose = usersViewModel::closeCreate,
                onCreateName = usersViewModel::setCreateName,
                onCreateEmail = usersViewModel::setCreateEmail,
                onCreateRole = usersViewModel::setCreateRole,
                onCreateBranch = usersViewModel::setCreateBranch,
                onCreateSave = usersViewModel::saveCreate,
                onDismissCreatedPassword = usersViewModel::dismissCreatedPassword,
                onDismissMessages = usersViewModel::dismissMessages
            )
        }
        return
    }

    if (showHours) {
        val hoursState by hoursViewModel.state.collectAsState()
        val editing = hoursState.editing != null

        SubScreen(
            backLabel = if (editing) "Kembali ke daftar hari" else "Kembali ke menu",
            onBack = {
                if (editing) hoursViewModel.closeEditor() else {
                    hoursViewModel.closeEditor()
                    showHours = false
                }
            }
        ) {
            AdminOperatingHoursScreen(
                state = hoursState,
                onRefresh = hoursViewModel::refresh,
                onEdit = hoursViewModel::openEdit,
                onCloseEditor = hoursViewModel::closeEditor,
                onSave = hoursViewModel::save,
                onDelete = hoursViewModel::delete,
                onDismissMessages = hoursViewModel::dismissMessages
            )
        }
        return
    }

    if (showSettings) {
        val settingsState by settingsViewModel.state.collectAsState()

        SubScreen(onBack = { showSettings = false }) {
            AdminSettingsScreen(
                state = settingsState,
                onRefresh = settingsViewModel::refresh,
                onNameChange = settingsViewModel::setName,
                onPhoneChange = settingsViewModel::setPhone,
                onEmailChange = settingsViewModel::setEmail,
                onCancellationPolicyChange = settingsViewModel::setCancellationPolicy,
                onCheckinPolicyChange = settingsViewModel::setCheckinPolicy,
                onSave = settingsViewModel::save,
                onDismissMessages = settingsViewModel::dismissMessages
            )
        }
        return
    }

    if (showClosures) {
        val closuresState by closuresViewModel.state.collectAsState()
        val editing = closuresState.form != null

        // Super admin memilih cabang mana yang ditutup; daftar cabang hanya boleh
        // diminta oleh super admin.
        LaunchedEffect(showClosures) {
            if (session.isSuperAdmin) closuresViewModel.loadBranches()
        }

        SubScreen(
            backLabel = if (editing) "Kembali ke daftar tanggal" else "Kembali ke menu",
            onBack = {
                if (editing) closuresViewModel.closeForm() else {
                    closuresViewModel.closeForm()
                    showClosures = false
                }
            }
        ) {
            AdminClosuresScreen(
                state = closuresState,
                isSuperAdmin = session.isSuperAdmin,
                onRefresh = closuresViewModel::refresh,
                onOpenForm = closuresViewModel::openForm,
                onCloseForm = closuresViewModel::closeForm,
                onDateChange = closuresViewModel::setDate,
                onBranchChange = closuresViewModel::setBranch,
                onReasonChange = closuresViewModel::setReason,
                onSave = closuresViewModel::save,
                onDelete = closuresViewModel::delete,
                onDismissMessages = closuresViewModel::dismissMessages
            )
        }
        return
    }

    if (showBundles) {
        val bundlesState by bundlesViewModel.state.collectAsState()
        val editing = bundlesState.editing != null

        SubScreen(
            backLabel = if (editing) "Kembali ke daftar bundling" else "Kembali ke menu",
            onBack = {
                if (editing) bundlesViewModel.closeEditor() else {
                    bundlesViewModel.closeEditor()
                    showBundles = false
                }
            }
        ) {
            AdminBundlesScreen(
                state = bundlesState,
                onRefresh = bundlesViewModel::refresh,
                onCreate = bundlesViewModel::openCreate,
                onEdit = bundlesViewModel::openEdit,
                onCloseEditor = bundlesViewModel::closeEditor,
                onSave = bundlesViewModel::save,
                onDelete = bundlesViewModel::delete,
                onDismissMessages = bundlesViewModel::dismissMessages
            )
        }
        return
    }

    if (showFnb) {
        val fnbState by fnbViewModel.state.collectAsState()
        val editing = fnbState.editingCategory != null || fnbState.editingItem != null

        SubScreen(
            backLabel = if (editing) "Kembali ke daftar F&B" else "Kembali ke menu",
            onBack = {
                when {
                    fnbState.editingItem != null -> fnbViewModel.closeItemEditor()
                    fnbState.editingCategory != null -> fnbViewModel.closeCategoryEditor()
                    else -> {
                        fnbViewModel.closeCategoryEditor()
                        fnbViewModel.closeItemEditor()
                        showFnb = false
                    }
                }
            }
        ) {
            AdminFnbScreen(
                state = fnbState,
                onRefresh = fnbViewModel::refresh,
                onFilterItems = fnbViewModel::setItemFilter,
                onCreateCategory = fnbViewModel::openCreateCategory,
                onEditCategory = fnbViewModel::openEditCategory,
                onCloseCategoryEditor = fnbViewModel::closeCategoryEditor,
                onSaveCategory = fnbViewModel::saveCategory,
                onDeleteCategory = fnbViewModel::deleteCategory,
                onCreateItem = fnbViewModel::openCreateItem,
                onEditItem = fnbViewModel::openEditItem,
                onCloseItemEditor = fnbViewModel::closeItemEditor,
                onSaveItem = fnbViewModel::saveItem,
                onToggleItem = fnbViewModel::toggleItemAvailability,
                onDeleteItem = fnbViewModel::deleteItem,
                onDismissMessages = fnbViewModel::dismissMessages
            )
        }
        return
    }

    if (showCategories) {
        val categoriesState by categoriesViewModel.state.collectAsState()
        val editing = categoriesState.editing != null

        SubScreen(
            backLabel = if (editing) "Kembali ke daftar kategori" else "Kembali ke menu",
            onBack = {
                if (editing) categoriesViewModel.closeEditor() else {
                    categoriesViewModel.closeEditor()
                    showCategories = false
                }
            }
        ) {
            AdminRoomCategoriesScreen(
                state = categoriesState,
                onRefresh = categoriesViewModel::refresh,
                onCreate = categoriesViewModel::openCreate,
                onEdit = categoriesViewModel::openEdit,
                onCloseEditor = categoriesViewModel::closeEditor,
                onSave = categoriesViewModel::save,
                onDelete = categoriesViewModel::delete,
                onAddFacility = categoriesViewModel::addFacility,
                onUpdateFacility = categoriesViewModel::updateFacility,
                onDeleteFacility = categoriesViewModel::deleteFacility,
                onMoveFacility = categoriesViewModel::moveFacility,
                onDismissMessages = categoriesViewModel::dismissMessages
            )
        }
        return
    }

    if (showRooms) {
        val roomsState by roomsViewModel.state.collectAsState()
        val editing = roomsState.editing != null

        SubScreen(
            backLabel = if (editing) "Kembali ke daftar room" else "Kembali ke menu",
            onBack = {
                if (editing) roomsViewModel.closeEditor() else {
                    roomsViewModel.closeEditor()
                    showRooms = false
                }
            }
        ) {
            AdminRoomsScreen(
                state = roomsState,
                onRefresh = roomsViewModel::refresh,
                onQueryChange = roomsViewModel::setQuery,
                onStatusChange = roomsViewModel::setStatus,
                onCreate = roomsViewModel::openCreate,
                onEdit = roomsViewModel::openEdit,
                onCloseEditor = roomsViewModel::closeEditor,
                onSave = roomsViewModel::save,
                onDelete = roomsViewModel::delete,
                onUploadPhotos = roomsViewModel::uploadPhotos,
                onRemovePendingPhoto = roomsViewModel::removePendingPhoto,
                onSetCover = roomsViewModel::setCover,
                onMovePhoto = roomsViewModel::movePhoto,
                onDeletePhoto = roomsViewModel::deletePhoto,
                onDismissMessages = roomsViewModel::dismissMessages
            )
        }
        return
    }

    if (showTransactions) {
        val transactionsState by transactionsViewModel.state.collectAsState()
        val editing = transactionsState.selected != null

        SubScreen(
            backLabel = if (editing) "Kembali ke daftar transaksi" else "Kembali ke menu",
            onBack = {
                if (editing) transactionsViewModel.closeDetail() else {
                    transactionsViewModel.closeDetail()
                    showTransactions = false
                }
            }
        ) {
            AdminTransactionsScreen(
                state = transactionsState,
                onRefresh = transactionsViewModel::refresh,
                onFilter = transactionsViewModel::setFilter,
                onMethodChange = transactionsViewModel::setMethod,
                onDateFromChange = transactionsViewModel::setDateFrom,
                onDateToChange = transactionsViewModel::setDateTo,
                onQueryChange = transactionsViewModel::setQuery,
                onLoadMore = transactionsViewModel::loadMore,
                onOpen = transactionsViewModel::openDetail,
                onCloseDetail = transactionsViewModel::closeDetail,
                onUpdateStatus = transactionsViewModel::updateStatus,
                onDismissMessages = transactionsViewModel::dismissMessages
            )
        }
        return
    }

    Column(
        Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(horizontal = 20.dp)
            .padding(top = 16.dp, bottom = ScreenBottomPadding)
    ) {
        // Identitas akun dulu: nama, email, peran. Aksi keluar dipisah di bawah
        // supaya tidak tercampur dengan menu operasional.
        Row(verticalAlignment = Alignment.CenterVertically) {
            InitialsAvatar(initials = session.name.ifBlank { session.email })
            Column(Modifier.weight(1f).padding(start = 12.dp)) {
                Text(
                    session.name.ifBlank { "Akun admin" },
                    fontSize = 15.sp,
                    fontWeight = FontWeight.SemiBold
                )
                Text(
                    session.email,
                    fontSize = 12.sp,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            Text(
                if (session.isSuperAdmin) "Super admin" else "Admin cabang",
                fontSize = 11.sp,
                fontWeight = FontWeight.Medium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier
                    .background(MaterialTheme.colorScheme.surfaceContainer, RoundedCornerShape(50))
                    .padding(horizontal = 10.dp, vertical = 4.dp)
            )
        }

        Spacer(Modifier.height(18.dp))

        SectionHeader("Operasional")
        Spacer(Modifier.height(8.dp))
        MenuGroup(
            rows = listOf(
                { MenuRow(Icons.Default.MeetingRoom, "Ruangan", subtitle = "Daftar, foto, status", onClick = { showRooms = true }) },
                { MenuRow(Icons.Default.Category, "Kategori ruangan", subtitle = "Kategori & fasilitas", onClick = { showCategories = true }) },
                { MenuRow(Icons.Default.Fastfood, "F&B", subtitle = "Kategori, item, stok", onClick = { showFnb = true }) },
                { MenuRow(Icons.Default.Inventory2, "Bundling", subtitle = "Paket room + durasi + F&B", onClick = { showBundles = true }) },
                { MenuRow(Icons.Default.Schedule, "Jam operasional", subtitle = "Buka & tutup tiap hari", onClick = { showHours = true }) },
                { MenuRow(Icons.Default.EventBusy, "Hari tutup", subtitle = "Libur & perawatan", onClick = { showClosures = true }) }
            )
        )

        Spacer(Modifier.height(18.dp))

        SectionHeader("Laporan & transaksi")
        Spacer(Modifier.height(8.dp))
        MenuGroup(
            rows = listOf(
                { MenuRow(Icons.Default.Assessment, "Laporan", subtitle = "Pendapatan, okupansi, ekspor", onClick = { showReports = true }) },
                { MenuRow(Icons.Default.ReceiptLong, "Transaksi", subtitle = "Pembayaran & status", onClick = { showTransactions = true }) },
                { MenuRow(Icons.Default.History, "Log aktivitas", subtitle = "Jejak aksi admin", onClick = { showLogs = true }) }
            )
        )

        Spacer(Modifier.height(18.dp))

        SectionHeader("Organisasi")
        Spacer(Modifier.height(8.dp))
        MenuGroup(
            rows = buildList {
                if (session.isSuperAdmin) {
                    add {
                        val currentBranch = branchesViewModel.state.value.branches
                            .firstOrNull { it.id == activeBranchId }
                            ?.name
                            ?: "Semua cabang"

                        MenuRow(
                            Icons.Default.Place,
                            "Cabang aktif",
                            subtitle = currentBranch,
                            trailingText = "Ganti",
                            onClick = { showBranchPicker = true }
                        )
                    }
                    add { MenuRow(Icons.Default.Settings, "Pengaturan aplikasi", subtitle = "Nama usaha, kontak, kebijakan", onClick = { showSettings = true }) }
                }
                add { MenuRow(Icons.Default.People, "Pengguna", subtitle = "Akun, peran, status", onClick = { showUsers = true }) }
            }
        )

        Spacer(Modifier.height(18.dp))

        SectionHeader("Sesi")
        Spacer(Modifier.height(8.dp))

        var confirmLogoutAll by remember { mutableStateOf(false) }
        var confirmLogout by remember { mutableStateOf(false) }

        // Tiga aksi keluar dibuat saling berbeda: keluar dari akun ini, cabut semua
        // sesi, atau sekadar menutup panel. Sebelumnya dua tombol lebar bertumpuk
        // dan satu tombol di bawahnya, sehingga mudah tertukar.
        MenuGroup(
            rows = listOf(
                {
                    MenuRow(
                        Icons.AutoMirrored.Filled.Logout,
                        "Keluar dari akun admin",
                        subtitle = "Sesi di HP ini berakhir",
                        onClick = { confirmLogout = true }
                    )
                },
                {
                    MenuRow(
                        Icons.Default.Devices,
                        "Keluar dari semua perangkat",
                        subtitle = "Cabut semua sesi admin akun ini",
                        onClick = { confirmLogoutAll = true }
                    )
                }
            )
        )

        Spacer(Modifier.height(12.dp))
        Text(
            "Hanya ingin melihat tampilan pelanggan? Tutup panel admin: akun tetap masuk dan tidak perlu kode 2FA lagi.",
            fontSize = 11.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
        Spacer(Modifier.height(8.dp))

        OutlinedButton(
            onClick = onClose,
            modifier = Modifier.fillMaxWidth().height(46.dp)
        ) {
            Text("Tutup panel admin", fontSize = 13.sp)
        }

        if (confirmLogout) {
            AlertDialog(
                onDismissRequest = { confirmLogout = false },
                title = { Text("Keluar dari akun admin?") },
                text = {
                    Text(
                        "Sesi admin di HP ini berakhir. Untuk masuk lagi siapkan kata sandi dan kode Google Authenticator.",
                        fontSize = 13.sp
                    )
                },
                confirmButton = {
                    TextButton(onClick = { confirmLogout = false; onLogout() }) { Text("Keluar") }
                },
                dismissButton = {
                    TextButton(onClick = { confirmLogout = false }) { Text("Batal") }
                }
            )
        }

        if (confirmLogoutAll) {
            AlertDialog(
                onDismissRequest = { confirmLogoutAll = false },
                title = { Text("Keluar dari semua perangkat?") },
                text = {
                    Text(
                        "Semua sesi admin akun ini di perangkat mana pun akan dicabut, termasuk sesi di HP ini. " +
                            "Pakai bila ponsel atau kata sandi dicurigai bocor.",
                        fontSize = 13.sp
                    )
                },
                confirmButton = {
                    TextButton(onClick = { confirmLogoutAll = false; onLogoutAll() }) { Text("Cabut semua sesi") }
                },
                dismissButton = {
                    TextButton(onClick = { confirmLogoutAll = false }) { Text("Batal") }
                }
            )
        }

        Spacer(Modifier.height(14.dp))
    }
}

/**
 * Dialog verifikasi ulang sebelum pindah cabang. Memakai kata sandi + kode
 * Google Authenticator supaya sesi yang tertinggal di meja admin tidak bisa
 * memindahkan data antar cabang hanya dengan satu ketukan.
 */
@Composable
private fun BranchReauthDialog(
    branchName: String,
    busy: Boolean,
    error: String?,
    onDismiss: () -> Unit,
    onConfirm: (password: String, code: String) -> Unit
) {
    var password by remember { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    val ready = password.isNotBlank() && code.isNotBlank() && !busy

    AlertDialog(
        onDismissRequest = { if (!busy) onDismiss() },
        title = { Text("Ganti cabang perlu login ulang") },
        text = {
            Column {
                Text(
                    "Konfirmasi kata sandi dan kode Google Authenticator sebelum pindah ke " +
                        "$branchName. Kode pemulihan juga diterima bila ponsel hilang.",
                    fontSize = 13.sp
                )
                Spacer(Modifier.height(12.dp))
                OutlinedTextField(
                    value = password,
                    onValueChange = { password = it },
                    label = { Text("Kata sandi") },
                    singleLine = true,
                    enabled = !busy,
                    keyboardOptions = KeyboardOptions(
                        keyboardType = KeyboardType.Password,
                        imeAction = ImeAction.Next
                    ),
                    modifier = Modifier.fillMaxWidth()
                )
                Spacer(Modifier.height(8.dp))
                OutlinedTextField(
                    value = code,
                    onValueChange = { input ->
                        code = input.filter { it.isLetterOrDigit() }.uppercase().take(32)
                    },
                    label = { Text("Kode Google Authenticator") },
                    placeholder = { Text("123456") },
                    singleLine = true,
                    enabled = !busy,
                    keyboardOptions = KeyboardOptions(
                        keyboardType = KeyboardType.Number,
                        imeAction = ImeAction.Done
                    ),
                    modifier = Modifier.fillMaxWidth()
                )
                if (error != null) {
                    Spacer(Modifier.height(8.dp))
                    Text(error, fontSize = 12.sp, color = MaterialTheme.colorScheme.error)
                }
            }
        },
        confirmButton = {
            TextButton(onClick = { onConfirm(password, code) }, enabled = ready) {
                Text(if (busy) "Memverifikasi…" else "Verifikasi & ganti")
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss, enabled = !busy) { Text("Batal") }
        }
    )
}

/**
 * Layar operasional di dalam tab "Lainnya". Tombol kembali menempel di atas
 * (tidak ikut tergulung pada layar panjang seperti Laporan/Log aktivitas),
 * isi layar bergulir di bawahnya.
 */
@Composable
private fun SubScreen(
    onBack: () -> Unit,
    backLabel: String = "Kembali ke menu",
    content: @Composable ColumnScope.() -> Unit
) {
    Column(Modifier.fillMaxSize()) {
        Row(
            Modifier
                .fillMaxWidth()
                .padding(horizontal = 12.dp, vertical = 2.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            TextButton(onClick = onBack) {
                Text("← $backLabel", fontSize = 13.sp)
            }
        }
        HorizontalDivider()
        Column(
            Modifier
                .fillMaxSize()
                .verticalScroll(rememberScrollState())
                .padding(20.dp),
            content = content
        )
    }
}

/**
 * Pemilihan cabang super admin kini lewat [BranchReauthDialog] (kata sandi + 2FA),
 * jadi tidak ada lagi jalur ganti cabang tanpa verifikasi. `0` berarti mode
 * semua cabang.
 */
