package com.example.ukomp.data.admin

import com.example.ukomp.data.model.RoomPhotoItem

/** Model respons API admin mobile. Lihat docs/api-admin.md bagian 1. */

data class AdminEnvelope<T>(
    val success: Boolean? = null,
    val data: T? = null,
    val message: String? = null,
    val error: String? = null
)

data class AdminLoginRequest(
    val email: String,
    val password: String
)

data class AdminLoginData(
    val two_factor_required: Boolean = false,
    val two_factor_setup_required: Boolean = false,
    val challenge_token: String = "",
    val expires_in: Int = 0
)

data class AdminTwoFactorRequest(
    val code: String
)

data class AdminRecoveryRequest(
    val recovery_code: String
)

data class AdminSetupConfirmRequest(
    val code: String
)

data class AdminUser(
    val id: Int = 0,
    val name: String = "",
    val email: String = "",
    val role: String = "",
    val branch_id: Int? = null,
    val is_super_admin: Boolean = false
)

data class AdminTokenData(
    val token: String = "",
    val token_type: String = "Bearer",
    val branch_id: Int = 0,
    val user: AdminUser? = null,
    val recovery_codes: List<String>? = null
)

data class AdminSetupData(
    val secret: String = "",
    val otpauth_uri: String = "",
    val expires_in: Int = 0
)

/** Sesi admin yang tersimpan di perangkat. */
data class AdminSession(
    val token: String,
    val email: String,
    val name: String,
    val role: String,
    val branchId: Int,
    val isSuperAdmin: Boolean
)

/*
 * Check-in / scan — docs/api-admin.md bagian 4.
 *
 * CheckInController menjawab dengan { success, message, booking } (tidak
 * bersarang di `data`), mengikuti respons yang sudah dipakai web admin.
 */

data class AdminCheckInLookupRequest(
    val code: String
)

/** Body check-in. `allow_unpaid` = admin mengizinkan scan booking yang belum lunas. */
data class AdminCheckInActionRequest(
    val allow_unpaid: Boolean = false
)

data class AdminCheckInBooking(
    val id: Int = 0,
    val booking_code: String = "",
    val customer: String? = null,
    val room: String? = null,
    val booking_date: String? = null,
    val start_time: String? = null,
    val end_time: String? = null,
    val duration_hours: Int? = null,
    val status: String = "",
    val payment_status: String? = null,
    val can_scan_unpaid: Boolean = false,
    val scan_override_at: String? = null,
    val ticket_id: Int? = null,
    val checked_in_at: String? = null,
    val already_used: Boolean = false,
    val used_message: String? = null,
    val can_check_in: Boolean = false,
    val check_in_opens_at: String? = null,
    val check_in_too_early: Boolean = false,
    val check_in_message: String? = null
)

data class AdminCheckInResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val booking: AdminCheckInBooking? = null
)

/**
 * Satu baris daftar "Menunggu check-in" dari `GET /admin/check-in/ready`.
 *
 * Endpoint ini mengembalikan **booking** (bukan tiket), sama seperti daftar di web,
 * sehingga booking yang baru lunas dan belum punya baris tiket tetap muncul.
 */
data class AdminReadyBooking(
    val id: Int = 0,
    val booking_code: String = "",
    val customer: String? = null,
    val room: String? = null,
    val booking_date: String? = null,
    val start_time: String? = null,
    val payment_status: String? = null
)

data class AdminReadyResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminReadyBooking> = emptyList()
)

/**
 * Satu baris tabel "Ruangan sedang berjalan" dari `GET /admin/check-in/running`.
 *
 * Kolomnya sengaja sama dengan tabel di halaman Check-in web (ruangan, kode booking,
 * pelanggan, tanggal, mulai, selesai, jam check-in) — backend memakai satu query yang
 * sama, jadi daftar di aplikasi tidak bisa berbeda dari web.
 */
data class AdminRunningBooking(
    /** `ticket_id` null berarti baris tidak bisa di-check-out (sama seperti tombol disabled di web). */
    val ticket_id: Int? = null,
    val booking_code: String = "",
    val customer: String? = null,
    val room: String? = null,
    val booking_date: String? = null,
    val start_time: String? = null,
    val end_time: String? = null,
    /** Jam check-in (HH:mm); null bila tiket belum tercatat check-in. */
    val checked_in_at: String? = null
)

data class AdminRunningResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminRunningBooking> = emptyList()
)

/*
 * Dashboard — docs/api-admin.md bagian 2.
 */

data class AdminDashboardBranch(
    val id: Int = 0,
    val name: String = "",
    val code: String = ""
)

data class AdminDashboardToday(
    val date: String = "",
    val bookings: Int = 0,
    val pending_bookings: Int = 0,
    val occupied_rooms: Int = 0,
    val rooms_count: Int = 0,
    val active_rooms: Int = 0,
    val revenue: Long = 0,
    val bookings_delta: Double? = null,
    val revenue_delta: Double? = null
)

data class AdminBranchStat(
    val branch_id: Int = 0,
    val name: String = "",
    val code: String = "",
    val rooms: Int = 0,
    val bookings_today: Int = 0,
    val active_bookings: Int = 0,
    val revenue: Long = 0
)

data class AdminDashboardData(
    val branch: AdminDashboardBranch? = null,
    val today: AdminDashboardToday = AdminDashboardToday(),
    val branch_stats: List<AdminBranchStat> = emptyList()
)

data class AdminDashboardResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminDashboardData? = null
)

/*
 * Booking — docs/api-admin.md bagian 3.
 */

data class AdminBookingBranch(
    val id: Int = 0,
    val name: String = "",
    val code: String = ""
)

data class AdminBookingItem(
    val id: Int = 0,
    val fnb_item_id: Int = 0,
    val name: String? = null,
    val quantity: Int = 0,
    val price: Long = 0,
    val subtotal: Long = 0
)

data class AdminBooking(
    val id: Int = 0,
    val booking_code: String = "",
    val customer: String? = null,
    val customer_email: String? = null,
    val customer_phone: String? = null,
    /** Nama room (string) — payload API selalu mengirim nama, bukan objek. */
    val room: String? = null,
    val room_type: String? = null,
    val branch: AdminBookingBranch? = null,
    val booking_date: String? = null,
    val start_time: String? = null,
    val end_time: String? = null,
    val duration_hours: Int? = null,
    val status: String = "",
    val total_amount: Long = 0,
    val payment_status: String? = null,
    val payment_method: String? = null,
    val paid_at: String? = null,
    val ticket_status: String? = null,
    val checked_in_at: String? = null,
    val checked_out_at: String? = null,
    val bundle: String? = null,
    val items: List<AdminBookingItem> = emptyList(),
    val can_cancel: Boolean = false,
    val created_at: String? = null
)

/** Amplop paginasi Laravel (`data.data` = baris). */
data class AdminPaginated<T>(
    val current_page: Int = 1,
    val last_page: Int = 1,
    val per_page: Int = 20,
    val total: Int = 0,
    val data: List<T> = emptyList()
)

data class AdminBookingsResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminPaginated<AdminBooking>? = null
)

data class AdminBookingResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminBooking? = null
)

data class AdminBookingStatusRequest(
    val status: String
)

data class AdminBookingPaymentRequest(
    val payment_status: String,
    val payment_method: String
)

/** B1: ubah jadwal (tanggal + jam mulai; durasi tetap). */
data class AdminBookingRescheduleRequest(
    val booking_date: String,
    val start_time: String
)

/** B2: satu baris F&B pada booking; `quantity = 0` menghapus item. */
data class AdminBookingItemRequest(
    val fnb_item_id: Int,
    val quantity: Int
)

data class AdminBookingItemsRequest(
    val items: List<AdminBookingItemRequest>
)

/** B3: booking walk-in yang dibuat kasir. */
data class AdminWalkInBookingRequest(
    val customer_name: String,
    val customer_phone: String? = null,
    val room_id: Int,
    val booking_date: String,
    val start_time: String,
    val duration_hours: Int,
    val payment_status: String = "paid",
    val payment_method: String = "cash_at_counter",
    val check_in_now: Boolean = false,
    val items: List<AdminBookingItemRequest> = emptyList()
)

/*
 * Tiket — docs/api-admin.md bagian 5.
 */

data class AdminTicketBranch(
    val id: Int = 0,
    val name: String = "",
    val code: String = ""
)

data class AdminTicketBooking(
    val id: Int = 0,
    val booking_code: String = "",
    val customer: String? = null,
    val customer_email: String? = null,
    val room: String? = null,
    val branch: AdminTicketBranch? = null,
    val booking_date: String? = null,
    val start_time: String? = null,
    val end_time: String? = null,
    val duration_hours: Int? = null,
    val status: String = "",
    val total_amount: Long = 0,
    val payment_status: String? = null,
    val payment_method: String? = null
)

data class AdminTicket(
    val id: Int = 0,
    val ticket_code: String? = null,
    val status: String = "",
    val checked_in_at: String? = null,
    val checked_out_at: String? = null,
    val can_check_out: Boolean = false,
    val booking: AdminTicketBooking? = null
)

data class AdminTicketsResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminPaginated<AdminTicket>? = null
)

data class AdminTicketResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminTicket? = null
)

/*
 * Transaksi — docs/api-admin.md bagian 6.
 */

data class AdminTransactionBranch(
    val id: Int = 0,
    val name: String = "",
    val code: String = ""
)

data class AdminTransactionBooking(
    val id: Int = 0,
    val booking_code: String = "",
    val customer: String? = null,
    val customer_email: String? = null,
    val room: String? = null,
    val branch: AdminTransactionBranch? = null,
    val booking_date: String? = null,
    val start_time: String? = null,
    val end_time: String? = null,
    val duration_hours: Int? = null,
    val status: String = "",
    val total_amount: Long = 0,
    val ticket_status: String? = null,
    val items: List<AdminBookingItem> = emptyList()
)

data class AdminTransaction(
    val id: Int = 0,
    val amount: Long = 0,
    val payment_status: String = "",
    val payment_method: String? = null,
    val paid_at: String? = null,
    val receipt_sent_at: String? = null,
    val amount_matches: Boolean = true,
    val booking: AdminTransactionBooking? = null
)

data class AdminTransactionsResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminPaginated<AdminTransaction>? = null
)

data class AdminTransactionResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminTransaction? = null
)

data class AdminTransactionStatusRequest(
    val payment_status: String,
    val payment_method: String
)

/*
 * Katalog: ruangan & foto — docs/api-admin.md bagian 7.
 */

data class AdminRoomCategoryRef(
    val id: Int = 0,
    val name: String = "",
    val is_active: Boolean = true
)

data class AdminRoom(
    val id: Int = 0,
    val name: String = "",
    val type: String = "",
    val room_category_id: Int? = null,
    val category: AdminRoomCategoryRef? = null,
    val price_per_hour: Long = 0,
    val quantity: Int? = null,
    val status: String = "Available",
    val is_closed: Boolean = false,
    val photos: List<RoomPhotoItem>? = null,
    val cover_url: String? = null
)

data class AdminRoomsResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminPaginated<AdminRoom>? = null
)

data class AdminRoomResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminRoom? = null
)

/** Body create/update room. */
data class AdminRoomRequest(
    val name: String,
    val room_category_id: Int? = null,
    val type: String? = null,
    val price_per_hour: Long,
    val quantity: Int? = 1,
    val status: String? = "Available",
    val is_closed: Boolean? = false
)

data class AdminRoomPhotoData(
    val uploaded: Int? = null,
    val photos: List<RoomPhotoItem>? = null,
    val cover_url: String? = null
)

data class AdminRoomPhotosResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminRoomPhotoData? = null
)

data class AdminPhotoMoveRequest(
    val direction: String
)

data class AdminRoomCategoriesResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminRoomCategoryRef>? = null
)

/**
 * Kategori ruangan + fasilitas — docs/api-admin.md bagian 8.
 *
 * Kategori bersifat global (lintas cabang); yang dibatasi cabang adalah room-nya.
 */
data class AdminRoomCategory(
    val id: Int = 0,
    val name: String = "",
    val price_per_hour: Long = 0,
    val tv_size_inch: Int? = null,
    val playstation_count: Int? = null,
    val controller_count: Int? = null,
    val seat_type: String? = null,
    val description: String? = null,
    val privacy_type: String = "shared",
    val additional_facilities: String? = null,
    val is_active: Boolean = true,
    val rooms_count: Int? = null,
    val bundles_count: Int? = null,
    val facilities_count: Int? = null
)

data class AdminRoomCategoryListResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminRoomCategory>? = null
)

data class AdminRoomCategoryResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminRoomCategory? = null
)

/** Body create/update kategori ruangan. */
data class AdminRoomCategoryRequest(
    val name: String,
    val price_per_hour: Long? = 0,
    val is_active: Boolean? = true,
    val tv_size_inch: Int? = null,
    val playstation_count: Int? = null,
    val controller_count: Int? = null,
    val seat_type: String? = null,
    val description: String? = null,
    val privacy_type: String? = "shared",
    val additional_facilities: String? = null
)

data class AdminRoomFacility(
    val id: Int = 0,
    val room_category_id: Int = 0,
    val name: String = "",
    val description: String? = null,
    val icon: String? = null,
    val is_active: Boolean = true,
    val sort_order: Int = 0
)

data class AdminRoomFacilitiesResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminRoomFacility>? = null
)

data class AdminRoomFacilityResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminRoomFacility? = null
)

/** Body create/update fasilitas. */
data class AdminRoomFacilityRequest(
    val name: String,
    val description: String? = null,
    val icon: String? = null,
    val is_active: Boolean? = true
)

data class AdminFacilityReorderRequest(
    val order: List<Int>
)

/** Respons generik untuk aksi tanpa payload (hapus, geser). */
data class AdminActionResponse(
    val success: Boolean? = null,
    val message: String? = null
)

/**
 * F&B — docs/api-admin.md bagian 9.
 *
 * Foto item F&B **tidak** dibuat (keputusan dikunci); item dikelola tanpa gambar.
 */
data class AdminFnbItem(
    val id: Int = 0,
    val category_id: Int? = null,
    val fnb_category_id: Int? = null,
    val name: String = "",
    val subcategory: String? = null,
    val price: Long = 0,
    val quantity: Int? = null,
    val is_available: Boolean = true,
    val category: AdminRoomCategoryRef? = null
)

data class AdminFnbCategory(
    val id: Int = 0,
    val name: String = "",
    val is_active: Boolean = true,
    val items_count: Int? = null,
    val items: List<AdminFnbItem>? = null
)

data class AdminFnbCategoriesResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminFnbCategory>? = null
)

data class AdminFnbCategoryResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminFnbCategory? = null
)

data class AdminFnbItemsResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminFnbItem>? = null
)

data class AdminFnbItemResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminFnbItem? = null
)

/** Body create/update kategori F&B. */
data class AdminFnbCategoryRequest(
    val name: String,
    val is_active: Boolean? = true
)

/** Body create/update item F&B (`category_id` mengikuti kontrak & web). */
data class AdminFnbItemRequest(
    val category_id: Int?,
    val name: String,
    val price: Long,
    val quantity: Int? = 0,
    val is_available: Boolean? = true
)

/**
 * Bundling — docs/api-admin.md bagian 10.
 *
 * `room_type` diturunkan dari kategori room di server; aplikasi hanya mengirim
 * `room_category_id`. Item F&B dikirim lewat `fnb_items` (`fnb_item_id` + `quantity`)
 * dan disinkronkan server (`BundleActions`).
 */
data class AdminBundleFnbPivot(
    val bundle_id: Int? = null,
    val fnb_item_id: Int? = null,
    val quantity: Int? = null
)

data class AdminBundleFnbItem(
    val id: Int = 0,
    val name: String = "",
    val price: Long = 0,
    val quantity: Int = 1,
    val pivot: AdminBundleFnbPivot? = null
)

data class AdminBundle(
    val id: Int = 0,
    val name: String = "",
    val included_description: String = "",
    val price: Long = 0,
    val room_type: String = "",
    val room_category_id: Int? = null,
    val category: AdminRoomCategoryRef? = null,
    val duration_hours: Int = 1,
    val is_active: Boolean = true,
    val bookings_count: Int? = null,
    val fnb_items: List<AdminBundleFnbItem>? = null
)

data class AdminBundlesResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminBundle>? = null
)

data class AdminBundleResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminBundle? = null
)

/** Body create/update bundling. */
data class AdminBundleRequest(
    val name: String,
    val included_description: String,
    val price: Long,
    val room_category_id: Int?,
    val duration_hours: Int = 1,
    val is_active: Boolean? = true,
    val fnb_items: List<AdminBundleFnbRequest>? = null
)

data class AdminBundleFnbRequest(
    val fnb_item_id: Int,
    val quantity: Int
)

/**
 * Jam operasional - docs/api-admin.md bagian 11.
 *
 * Hari tutup tidak menyimpan jam (`open_time`/`close_time` null). Booking pada
 * hari yang belum diatur atau tutup akan ditolak server.
 */
data class AdminOperatingHour(
    val id: Int = 0,
    val branch_id: Int? = null,
    val day_of_week: Int = 0,
    val day_name: String = "",
    val open_time: String? = null,
    val close_time: String? = null,
    val is_open: Boolean = true
)

data class AdminOperatingHoursResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminOperatingHour>? = null,
    /** Index 0 = Minggu, 6 = Sabtu (JSON array, bukan objek). */
    val day_names: List<String>? = null
)

data class AdminOperatingHourResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminOperatingHour? = null
)

/** Body tambah/ubah jam operasional (`HH:mm`). */
data class AdminOperatingHourRequest(
    val day_of_week: Int? = null,
    val open_time: String? = null,
    val close_time: String? = null,
    val is_open: Boolean? = null
)

/**
 * Pengguna - docs/api-admin.md bagian 13.
 *
 * Admin cabang hanya boleh menyentuh akun pelanggan; peran/status diri sendiri
 * ditolak server (422) sama seperti web.
 */
data class AdminUserSummary(
    val id: Int = 0,
    val name: String = "",
    val email: String = "",
    val role: String = "user",
    val status: String = "active",
    val branch_id: Int? = null,
    val bookings_count: Int? = null
)

data class AdminUserBooking(
    val id: Int = 0,
    val booking_code: String = "",
    val booking_date: String? = null,
    val start_time: String? = null,
    val end_time: String? = null,
    val status: String = "",
    val payment_status: String? = null,
    val total_amount: Long? = null,
    val branch_id: Int? = null
)

data class AdminUserDetail(
    val id: Int = 0,
    val name: String = "",
    val email: String = "",
    val role: String = "user",
    val status: String = "active",
    val branch_id: Int? = null,
    val bookings_count: Int? = null,
    val bookings: List<AdminUserBooking>? = null
)

data class AdminUsersResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminUserSummary>? = null
)

data class AdminUserResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminUserDetail? = null
)

data class AdminUserRoleRequest(
    val role: String
)

data class AdminUserStatusRequest(
    val status: String
)

data class AdminStaffRequest(
    val name: String,
    val email: String,
    val role: String,
    val branch_id: Int? = null
)

/** Body ubah peran/cabang staf yang sudah ada (`PATCH /admin/staff/{user}`). */
data class AdminStaffUpdateRequest(
    val role: String,
    val branch_id: Int? = null,
    /** Wajib bila perubahan menyentuh peran super admin (aksi ini = login ulang). */
    val password: String? = null,
    val code: String? = null
)

/** Respons tambah staf: kata sandi sementara hanya dikirim sekali. */
data class AdminStaffCreatedResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminUserDetail? = null,
    val temporary_password: String? = null
)

/**
 * Laporan - docs/api-admin.md bagian 12.
 *
 * Angka dihitung `App\Services\ReportSummary` di server (sumber yang sama dengan
 * web), jadi aplikasi hanya menampilkan.
 */
data class AdminRevenueByDate(
    val date: String = "",
    val amount: Long = 0
)

data class AdminOccupancyRow(
    val room_id: Int = 0,
    val room_name: String = "",
    val bookings: Int = 0,
    val booked_hours: Int = 0,
    val capacity_hours: Int = 0,
    val occupancy_rate: Double = 0.0
)

data class AdminFnbTopRow(
    val fnb_item_id: Int? = null,
    val item_name: String = "",
    val total_qty: Int = 0,
    val total_subtotal: Long = 0
)

data class AdminBranchReportRow(
    val branch_id: Int = 0,
    val branch_name: String = "",
    val bookings: Int = 0,
    val paid: Int = 0,
    val revenue: Long = 0,
    val fnb: Long = 0
)

data class AdminReportData(
    val start_date: String = "",
    val end_date: String = "",
    val room_id: Int? = null,
    val status: String? = null,
    val revenue_total: Long = 0,
    val bookings_count: Int = 0,
    val paid_count: Int = 0,
    val pending_count: Int = 0,
    val fnb_total: Long = 0,
    val revenue_by_date: List<AdminRevenueByDate>? = null,
    val occupancy: List<AdminOccupancyRow>? = null,
    val fnb_top: List<AdminFnbTopRow>? = null,
    val branch_summary: List<AdminBranchReportRow>? = null
)

data class AdminReportResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminReportData? = null
)

/**
 * Log aktivitas - docs/api-admin.md bagian 14.
 *
 * Hanya admin & super admin (lihat `ActivityLogPolicy`). Daftar dibatasi cabang
 * aktif dan bisa disaring per aksi/tanggal/pencarian.
 */
data class AdminActivityLogUser(
    val id: Int = 0,
    val name: String = ""
)

data class AdminActivityLogBranch(
    val id: Int = 0,
    val name: String = ""
)

data class AdminActivityLogEntry(
    val id: Int = 0,
    val action: String = "",
    val description: String = "",
    val created_at: String? = null,
    val ip_address: String? = null,
    val user: AdminActivityLogUser? = null,
    val branch: AdminActivityLogBranch? = null
)

data class AdminActivityLogsData(
    val current_page: Int = 1,
    val last_page: Int = 1,
    val total: Int = 0,
    val data: List<AdminActivityLogEntry>? = null
)

// Cabang & staf — docs/api-admin.md bagian 15 (super admin).

data class AdminBranchSummary(
    val id: Int = 0,
    val code: String = "",
    val name: String = "",
    val city: String? = null,
    val address: String? = null,
    val phone: String? = null,
    val email: String? = null,
    val is_active: Boolean = true,
    val rooms_count: Int = 0,
    val staff_count: Int = 0,
    val bookings_count: Int = 0
)

data class AdminBranchListResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminBranchSummary>? = null,
    val active_branch_id: Int? = null
)

data class AdminBranchResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminBranchSummary? = null,
    val active_branch_id: Int? = null,
    val deactivated: Boolean? = null
)

data class AdminBranchRequest(
    val code: String,
    val name: String,
    val city: String? = null,
    val address: String? = null,
    val phone: String? = null,
    val email: String? = null,
    val is_active: Boolean = true
)

data class AdminBranchSwitchRequest(
    val branch_id: Int,
    /** Ganti cabang = login ulang: kata sandi admin wajib dikirim ulang. */
    val password: String,
    /** Kode Google Authenticator terbaru (atau kode pemulihan sekali pakai). */
    val code: String
)

data class AdminActivityLogsResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminActivityLogsData? = null,
    val actions: List<String>? = null
)

/** Respons umum tanpa payload data (mis. reset 2FA staf). */
data class AdminMessageResponse(
    val success: Boolean? = null,
    val message: String? = null
)

/**
 * Tanggal tutup (B4) — docs/api-admin.md bagian 20.
 *
 * `room_id` null berarti seluruh cabang tutup pada tanggal itu; bila terisi
 * hanya room tersebut yang tutup. Booking pada tanggal tutup ditolak server.
 */
data class AdminClosure(
    val id: Int = 0,
    val date: String? = null,
    val reason: String? = null,
    val room_id: Int? = null,
    val room_name: String? = null,
    val branch_id: Int? = null,
    val branch_name: String? = null
)

data class AdminClosuresResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: List<AdminClosure>? = null
)

data class AdminClosureResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminClosure? = null
)

/** Body tambah tanggal tutup (`date` = `Y-m-d`).
 *
 * `branchId` = 0 berarti semua cabang (super admin). `null` = cabang aktif.
 * Room tidak lagi dipilih dari aplikasi: hari tutup berlaku untuk cabang,
 * sesuai permintaan pemilik produk.
 */
data class AdminClosureRequest(
    val date: String,
    val branch_id: Int? = null,
    val room_id: Int? = null,
    val reason: String? = null
)

/**
 * Pengaturan aplikasi (PRD Admin §16) — docs/api-admin.md bagian 21.
 *
 * Berlaku untuk semua cabang dan hanya super admin. Nilai ini juga yang tampil
 * di dialog “Tentang PlayBook” pada aplikasi pelanggan.
 */
data class AdminAppSettings(
    val business_name: String = "",
    val contact_phone: String? = null,
    val contact_email: String? = null,
    val cancellation_policy: String? = null,
    val checkin_policy: String? = null
)

data class AdminAppSettingsResponse(
    val success: Boolean? = null,
    val message: String? = null,
    val data: AdminAppSettings? = null
)
