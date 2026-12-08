package com.example.ukomp.data.model

data class ApiResponse<T>(val data: T?, val message: String? = null, val error: String? = null, val requires_otp: Boolean? = null, val retry_after: Int? = null)

data class AuthResponse(val user: AuthUser? = null, val token: String? = null)

data class GoogleLoginResponse(
    val user: AuthUser? = null,
    val token: String? = null,
    val email: String? = null,
    val expires_in: Int? = null,
    val resend_cooldown: Int? = null
)

data class RegisterPendingResponse(
    val email: String? = null,
    val expires_in: Int? = null,
    val resend_cooldown: Int? = null,
    val debug_code: String? = null
)

data class AuthUser(
    val id: Int,
    val name: String,
    val email: String,
    val role: String? = null,
    val status: String? = null
)

data class LogoutResponse(val message: String)

data class ResetPasswordResponse(val message: String? = null)

data class UserResponse(val id: Int, val name: String, val email: String, val role: String? = null, val status: String? = null)

data class RoomPhotoItem(
    val id: Int,
    val url: String? = null,
    val alt_text: String? = null,
    val is_cover: Boolean = false,
    val sort_order: Int? = null
)

data class BranchItem(
    val id: Int,
    val code: String,
    val name: String,
    val address: String? = null,
    val city: String? = null,
    val phone: String? = null,
    val is_active: Boolean = true,
    val timezone: String? = null
)

typealias BranchesResponse = List<BranchItem>

data class RoomItem(
    val id: Int,
    val name: String,
    val type: String,
    val price_per_hour: Int,
    val status: String,
    val is_closed: Boolean,
    val quantity: Int? = null,
    val remaining: Int? = null,
    // Nullable: Gson tidak memakai nilai default Kotlin saat field absen di JSON,
    // jadi payload lama/parsial bisa menghasilkan null. Pakai `.orEmpty()`.
    val photos: List<RoomPhotoItem>? = null,
    val cover_url: String? = null
)

data class RoomsResponse(
    val data: List<RoomItem>,
    val current_page: Int = 1,
    val last_page: Int = 1,
    val next_page_url: String? = null,
    val next_page: Int? = null
)

typealias AvailableRoomsResponse = List<RoomItem>

data class BookingsResponse(
    val data: List<BookingResponseItem>,
    val current_page: Int = 1,
    val last_page: Int = 1,
    val next_page_url: String? = null,
    val next_page: Int? = null
)

data class TransactionsResponse(
    val data: List<TransactionResponse>,
    val current_page: Int = 1,
    val last_page: Int = 1,
    val next_page_url: String? = null,
    val next_page: Int? = null
)

data class TicketsResponse(
    val data: List<TicketResponse>,
    val current_page: Int = 1,
    val last_page: Int = 1,
    val next_page_url: String? = null,
    val next_page: Int? = null
)

data class FnbItemResponse(
    val id: Int,
    val name: String,
    val price: Int,
    val is_available: Boolean = true,
    val category_id: Int? = null,
    val category: FnbCategoryResponse? = null
)

data class FnbCategoryResponse(
    val id: Int,
    val name: String,
    val items: List<FnbItemResponse>?,
    val is_active: Boolean
)

typealias FnbCategoriesResponse = List<FnbCategoryResponse>

data class BundleFnbItem(
    val id: Int,
    val name: String,
    val price: Int,
    val pivot: BundleFnbPivot? = null
)

data class BundleFnbPivot(val quantity: Int = 1)

data class BundleItem(
    val id: Int,
    val name: String,
    val included_description: String,
    val price: Int,
    val room_type: String,
    val duration_hours: Int,
    val is_active: Boolean,
    val fnb_items: List<BundleFnbItem> = emptyList()
)

typealias BundlesResponse = List<BundleItem>

data class OperatingHourItem(
    val id: Int,
    val day_of_week: Int,
    val open_time: String?,
    val close_time: String?,
    val is_open: Boolean
)

typealias OperatingHoursResponse = List<OperatingHourItem>

/** Tanggal tutup cabang yang tampil di Beranda pelanggan (dari panel admin). */
data class ClosureNotice(
    val id: Int = 0,
    val date: String? = null,
    val reason: String? = null,
    val branch_id: Int? = null,
    val branch_name: String? = null
)

typealias ClosuresResponse = List<ClosureNotice>

// Room Facility Models
data class RoomFacilityItem(
    val id: Int,
    val name: String,
    val description: String?,
    val icon: String?,
    val sort_order: Int
)

data class RoomCategoryDetail(
    val id: Int,
    val name: String,
    val tv_size_inch: Int?,
    val playstation_count: Int?,
    val controller_count: Int?,
    val seat_type: String?,
    val description: String?,
    val privacy_type: String?, // "shared" or "private"
    val additional_facilities: String?,
    val facilities: List<RoomFacilityItem> = emptyList()
)

typealias RoomCategoriesDetailResponse = List<RoomCategoryDetail>

data class RoomCategoryDetailResponse(
    val data: RoomCategoryDetail
)

data class BookingResponseItem(
    val id: Int,
    val booking_code: String,
    val room: RoomItem?,
    val bundle: BundleItem?,
    val booking_date: String,
    val start_time: String,
    val end_time: String,
    val duration_hours: Int,
    val room_price_per_hour: Int,
    val fnb_subtotal: Int,
    val bundle_price: Int,
    val total_amount: Int,
    val status: String,
    val items: List<BookingItemResponse>?,
    val transaction: TransactionResponse?,
    val ticket: TicketResponse?,
    val branch: BranchItem? = null,
    val updated_at: String? = null
)

data class BookingItemResponse(
    val id: Int,
    val fnb_item_id: Int,
    val item_name: String,
    val unit_price: Int,
    val quantity: Int,
    val subtotal: Int
)

data class TransactionResponse(
    val id: Int,
    val payment_status: String,
    val payment_method: String,
    val amount: Int,
    val paid_at: String?,
    val midtrans_transaction_id: String? = null,
    val snap_token: String? = null,
    val midtrans_redirect_url: String? = null
)

data class TicketResponse(
    val id: Int,
    val status: String,
    val checked_in_at: String?,
    val checked_out_at: String?,
    val booking: BookingResponseItem? = null
)

data class TransactionItemResponse(val data: TransactionResponse)
data class TicketItemResponse(val data: TicketResponse)

typealias BookingResponse = BookingResponseItem

data class BookingItemLine(val name: String, val quantity: Int, val subtotal: Int)

data class BookingRequest(
    // Mode paket bundling tidak memilih room/jam: server yang menentukan.
    val room_id: Int? = null,
    val booking_date: String,
    val start_time: String? = null,
    val end_time: String? = null,
    val duration_hours: Int? = null,
    val payment_method: String,
    val bundle_id: Int? = null,
    val branch_id: Int? = null,
    val items: List<BookingItemRequest>? = null
)

data class BookingItemRequest(
    val fnb_item_id: Int,
    val quantity: Int
)

data class RescheduleBookingRequest(
    val booking_date: String,
    val start_time: String
)

data class ProfileUpdateRequest(
    val name: String
)

// Midtrans Payment Models
data class MidtransTransactionRequest(
    val booking_id: Int,
    val amount: Int? = null,
    val payment_method: String = "midtrans",
    val customer_name: String? = null,
    val customer_email: String? = null,
    val customer_phone: String? = null
)

data class MidtransSnapResponse(
    val snap_token: String,
    val redirect_url: String? = null,
    val transaction_id: String? = null,
    val order_id: String? = null,
    val message: String? = null
)

data class MidtransWebhookRequest(
    val transaction_id: String? = null,
    val order_id: String? = null,
    val status_code: String? = null,
    val gross_amount: String? = null,
    val transaction_status: String? = null,
    val payment_type: String? = null,
    val fraud_status: String? = null,
    val signature_key: String? = null
)

data class MidtransPaymentResult(
    val status: String,
    val transaction_id: String? = null,
    val order_id: String? = null,
    val message: String? = null
)
