package com.example.ukomp.ui.admin

import androidx.activity.compose.BackHandler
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
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.filled.Dashboard
import androidx.compose.material.icons.filled.MoreHoriz
import androidx.compose.material.icons.filled.QrCodeScanner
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
import androidx.compose.foundation.clickable
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.RadioButton
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.example.ukomp.data.admin.AdminSession
import com.example.ukomp.data.admin.AdminSessionStore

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
    val scanViewModel: AdminScanViewModel = viewModel()
    val dashboardViewModel: AdminDashboardViewModel = viewModel()
    val bookingsViewModel: AdminBookingsViewModel = viewModel()
    val ticketsViewModel: AdminTicketsViewModel = viewModel()
    val transactionsViewModel: AdminTransactionsViewModel = viewModel()

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Column {
                        Text("Admin BookPlay", fontWeight = FontWeight.SemiBold)
                        Text(
                            buildString {
                                append(session.name.ifBlank { session.email })
                                append(" · ")
                                append(
                                    when {
                                        !session.isSuperAdmin -> "Cabang ${session.branchId}"
                                        activeBranchId == 0 -> "Semua cabang"
                                        else -> activeBranchName.ifBlank { "Cabang $activeBranchId" }
                                    }
                                )
                            },
                            fontSize = 11.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                }
            )
        },
        bottomBar = {
            NavigationBar {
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
                                    AdminTab.SCAN -> Unit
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
                Column(
                    Modifier
                        .fillMaxSize()
                        .verticalScroll(rememberScrollState())
                        .padding(20.dp)
                ) {
                    when (tab) {
                        AdminTab.DASHBOARD -> {
                            val dashboardState by dashboardViewModel.state.collectAsState()

                            AdminDashboardScreen(
                                state = dashboardState,
                                onRefresh = dashboardViewModel::refresh
                            )
                        }
                        AdminTab.SCAN -> {
                            val scanState by scanViewModel.state.collectAsState()

                            AdminScanScreen(
                                state = scanState,
                                onCodeChange = scanViewModel::onCodeChange,
                                onSubmit = { scanViewModel.submit() },
                                onCheckIn = scanViewModel::checkIn,
                                onAllowScan = scanViewModel::allowScan,
                                onRevokeScan = scanViewModel::revokeScan,
                                onReset = scanViewModel::reset
                            )
                        }
                        AdminTab.BOOKING -> {
                            val bookingsState by bookingsViewModel.state.collectAsState()

                            AdminBookingsScreen(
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
                        }
                        AdminTab.TICKET -> {
                            val ticketsState by ticketsViewModel.state.collectAsState()

                            AdminTicketsScreen(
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
                        }
                        AdminTab.MORE -> Unit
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
    var showBranches by remember { mutableStateOf(false) }
    var showBranchPicker by remember { mutableStateOf(false) }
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
        enabled = showLogs || showReports || showBranches || showUsers ||
            showHours || showClosures || showSettings || showBundles || showFnb || showCategories || showRooms ||
            showTransactions
    ) {
        when {
            showLogs -> showLogs = false
            showReports -> showReports = false
            showBranches -> showBranches = false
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

    if (showBranchPicker) {
        val branchesState by branchesViewModel.state.collectAsState()

        AlertDialog(
            onDismissRequest = { showBranchPicker = false },
            title = { Text("Pilih cabang aktif") },
            text = {
                Column {
                    listOf(0 to "Semua cabang").plus(
                        branchesState.branches.filter { it.is_active }.map { it.id to "${it.name} · ${it.code}" }
                    ).forEach { (id, label) ->
                        val branchName = if (id == 0) "Semua cabang" else label.substringBefore(" · ")
                        Row(
                            Modifier.fillMaxWidth().clickable {
                                showBranchPicker = false
                                chooseBranch(branchesViewModel, id, branchName, onBranchChanged)
                            },
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            RadioButton(
                                selected = activeBranchId == id,
                                onClick = {
                                    showBranchPicker = false
                                    chooseBranch(branchesViewModel, id, branchName, onBranchChanged)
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

        SubScreen(onBack = { showLogs = false }) {
            AdminActivityLogsScreen(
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

    if (showBranches) {
        val branchesState by branchesViewModel.state.collectAsState()

        SubScreen(onBack = { showBranches = false }) {
            AdminBranchesScreen(
                state = branchesState,
                onRefresh = branchesViewModel::refresh,
                onNew = branchesViewModel::openNew,
                onEdit = branchesViewModel::openEdit,
                onCloseEditor = branchesViewModel::closeEditor,
                onCodeChange = branchesViewModel::setCode,
                onNameChange = branchesViewModel::setName,
                onCityChange = branchesViewModel::setCity,
                onAddressChange = branchesViewModel::setAddress,
                onPhoneChange = branchesViewModel::setPhone,
                onEmailChange = branchesViewModel::setEmail,
                onActiveChange = branchesViewModel::setActive,
                onSave = branchesViewModel::save,
                onDelete = branchesViewModel::delete,
                onTestEmail = branchesViewModel::testEmail,
                onActivate = { branch ->
                    branchesViewModel.activate(branch) {
                        onBranchChanged(branch.id, branch.name)
                    }
                },
                onDismissMessages = branchesViewModel::dismissMessages
            )
        }
        return
    }

    if (showUsers) {
        val usersState by usersViewModel.state.collectAsState()

        SubScreen(onBack = { usersViewModel.closeDetail(); showUsers = false }) {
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

        SubScreen(onBack = { hoursViewModel.closeEditor(); showHours = false }) {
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

        SubScreen(onBack = { closuresViewModel.closeForm(); showClosures = false }) {
            AdminClosuresScreen(
                state = closuresState,
                onRefresh = closuresViewModel::refresh,
                onOpenForm = closuresViewModel::openForm,
                onCloseForm = closuresViewModel::closeForm,
                onDateChange = closuresViewModel::setDate,
                onRoomChange = closuresViewModel::setRoom,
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

        SubScreen(onBack = { bundlesViewModel.closeEditor(); showBundles = false }) {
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

        SubScreen(
            onBack = {
                fnbViewModel.closeCategoryEditor()
                fnbViewModel.closeItemEditor()
                showFnb = false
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

        SubScreen(onBack = { categoriesViewModel.closeEditor(); showCategories = false }) {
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

        SubScreen(onBack = { roomsViewModel.closeEditor(); showRooms = false }) {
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

        SubScreen(onBack = { transactionsViewModel.closeDetail(); showTransactions = false }) {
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
            .padding(20.dp)
    ) {
        Text("Akun & pengaturan", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.SemiBold)
        Spacer(Modifier.height(12.dp))

        Card(Modifier.fillMaxWidth()) {
            Column(Modifier.padding(16.dp)) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Nama", fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    Text(session.name.ifBlank { "-" }, fontSize = 13.sp)
                }
                Spacer(Modifier.height(6.dp))
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Email", fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    Text(session.email, fontSize = 13.sp)
                }
                Spacer(Modifier.height(6.dp))
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Peran", fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    Text(if (session.isSuperAdmin) "Super admin" else "Admin cabang", fontSize = 13.sp)
                }
            }
        }

        Spacer(Modifier.height(16.dp))
        Text("Menu operasional", fontWeight = FontWeight.SemiBold, fontSize = 14.sp)
        Spacer(Modifier.height(8.dp))

        Card(onClick = { showRooms = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column {
                    Text("Ruangan", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    Text("Tambah, ubah, foto & cover", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Spacer(Modifier.height(8.dp))

        Card(onClick = { showCategories = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column {
                    Text("Kategori ruangan", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    Text("Kategori & fasilitas", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Spacer(Modifier.height(8.dp))

        Card(onClick = { showFnb = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column {
                    Text("F&B", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    Text("Kategori & item, stok", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Spacer(Modifier.height(8.dp))

        Card(onClick = { showBundles = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column {
                    Text("Bundling", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    Text("Paket room + durasi + F&B", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Spacer(Modifier.height(8.dp))

        Card(onClick = { showHours = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column {
                    Text("Jam operasional", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    Text("Jam buka & tutup tiap hari", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Spacer(Modifier.height(8.dp))

        Card(onClick = { showClosures = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column {
                    Text("Hari tutup", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    Text("Tanggal libur & perawatan", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Spacer(Modifier.height(8.dp))

        Card(onClick = { showReports = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column {
                    Text("Laporan", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    Text("Pendapatan, okupansi, export CSV/PDF", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Spacer(Modifier.height(8.dp))

        Card(onClick = { showLogs = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column {
                    Text("Log aktivitas", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    Text("Jejak aksi admin", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Spacer(Modifier.height(8.dp))

        if (session.isSuperAdmin) {
            Card(Modifier.fillMaxWidth()) {
                Row(
                    Modifier.fillMaxWidth().clickable { showBranchPicker = true }.padding(16.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column {
                        Text("Cabang aktif", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                        Text(
                            branchesViewModel.state.value.branches
                                .firstOrNull { it.id == activeBranchId }
                                ?.let { "${it.name} · ${it.code}" }
                                ?: "Semua cabang",
                            fontSize = 11.sp,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                    Text("Ganti ›", fontSize = 12.sp, color = MaterialTheme.colorScheme.primary)
                }
            }

            Spacer(Modifier.height(8.dp))

            Card(onClick = { showSettings = true }, modifier = Modifier.fillMaxWidth()) {
                Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                    Column {
                        Text("Pengaturan aplikasi", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                        Text("Nama usaha, kontak CS, kebijakan", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                    Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }
        }

        Spacer(Modifier.height(8.dp))

        Card(onClick = { showBranches = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column {
                    Text("Cabang", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    Text("Tambah, ubah, aktifkan cabang", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Spacer(Modifier.height(8.dp))

        Card(onClick = { showUsers = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column {
                    Text("Pengguna", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    Text("Akun, peran, status", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Spacer(Modifier.height(8.dp))

        Card(onClick = { showTransactions = true }, modifier = Modifier.fillMaxWidth()) {
            Row(Modifier.padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Column {
                    Text("Transaksi", fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    Text("Daftar pembayaran, ubah status", fontSize = 11.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("›", fontSize = 18.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Spacer(Modifier.height(16.dp))
        Text(
            "Menu katalog, laporan, dan pengguna sudah aktif. Semua layar bisa dibuka dari sini.",
            fontSize = 12.sp,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )

        Spacer(Modifier.height(20.dp))
        var confirmLogoutAll by remember { mutableStateOf(false) }

        OutlinedButton(onClick = { confirmLogoutAll = true }, modifier = Modifier.fillMaxWidth()) {
            Text("Keluar dari semua perangkat")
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
        Spacer(Modifier.height(8.dp))
        OutlinedButton(onClick = onLogout, modifier = Modifier.fillMaxWidth()) {
            Text("Keluar dari akun admin")
        }
        Spacer(Modifier.height(8.dp))
        Button(onClick = onClose, modifier = Modifier.fillMaxWidth()) {
            Text("Kembali ke aplikasi pelanggan")
        }
    }
}

/**
 * Layar operasional di dalam tab "Lainnya". Tombol kembali menempel di atas
 * (tidak ikut tergulung pada layar panjang seperti Laporan/Log aktivitas),
 * isi layar bergulir di bawahnya.
 */
@Composable
private fun SubScreen(
    onBack: () -> Unit,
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
                Text("← Kembali ke menu", fontSize = 13.sp)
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
 * Super admin memilih cabang. Server hanya membaca pilihan ini dari `branch_id`
 * di setiap request, jadi simpan ke sesi agar layar lain (Scan, Booking, Tiket)
 * ikut memakainya. `0` berarti mode semua cabang.
 */
private fun chooseBranch(
    viewModel: AdminBranchesViewModel,
    branchId: Int,
    branchName: String,
    onBranchChanged: (Int, String) -> Unit
) {
    viewModel.activateById(branchId) { resolved ->
        onBranchChanged(resolved, if (resolved == 0) "Semua cabang" else branchName)
    }
}
