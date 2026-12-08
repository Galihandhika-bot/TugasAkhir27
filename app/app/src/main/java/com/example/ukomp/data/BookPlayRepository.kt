package com.example.ukomp.data

import android.content.Context
import android.content.SharedPreferences
import androidx.room.withTransaction
import com.example.ukomp.data.local.BookPlayDatabase
import com.example.ukomp.data.local.ProfileEntity
import com.example.ukomp.data.local.RoomEntity
import com.example.ukomp.data.local.FnbEntity
import com.example.ukomp.data.local.BundleEntity
import com.example.ukomp.data.local.BookingEntity
import com.example.ukomp.data.local.TransactionEntity
import com.example.ukomp.data.local.TicketEntity
import com.example.ukomp.data.local.OperatingHourEntity
import com.example.ukomp.data.local.BookingDraftEntity
import com.example.ukomp.data.local.PendingSyncEntity
import java.util.UUID
import com.example.ukomp.data.model.ApiResponse
import com.example.ukomp.data.model.AppSettings
import com.example.ukomp.data.model.AuthResponse
import com.example.ukomp.data.model.AvailableRoomsResponse
import com.example.ukomp.data.model.BookingRequest
import com.example.ukomp.data.model.BookingResponse
import com.example.ukomp.data.model.BookingsResponse
import com.example.ukomp.data.model.BranchItem
import com.example.ukomp.data.model.BranchesResponse
import com.example.ukomp.data.model.ClosuresResponse
import com.example.ukomp.data.model.BundlesResponse
import com.example.ukomp.data.model.FnbCategoriesResponse
import com.example.ukomp.data.model.GoogleLoginResponse
import com.example.ukomp.data.model.LogoutResponse
import com.example.ukomp.data.model.MidtransSnapResponse
import com.example.ukomp.data.model.MidtransTransactionRequest
import com.example.ukomp.data.model.MidtransPaymentResult
import com.example.ukomp.data.model.OperatingHoursResponse
import com.example.ukomp.data.model.ProfileUpdateRequest
import com.example.ukomp.data.model.RegisterPendingResponse
import com.example.ukomp.data.model.ResetPasswordResponse
import com.example.ukomp.data.model.RescheduleBookingRequest
import com.example.ukomp.data.model.RoomCategoriesDetailResponse
import com.example.ukomp.data.model.RoomCategoryDetail
import com.example.ukomp.data.model.RoomsResponse
import com.example.ukomp.data.model.UserResponse
import com.example.ukomp.data.model.TransactionsResponse
import com.example.ukomp.data.model.TicketsResponse
import kotlinx.coroutines.flow.Flow

class BookPlayRepository(private val context: Context) {

    private val gson = com.google.gson.Gson()
    private val preferences: SharedPreferences = context.getSharedPreferences("playbook_data", Context.MODE_PRIVATE)
    private val apiService: BookPlayService = ApiClient.create(context)
    private val database = BookPlayDatabase.get(context)
    private val dao = database.bookPlayDao()

    fun observeRooms(): Flow<List<RoomEntity>> = dao.observeRooms()
    fun observeOperatingHours(): Flow<List<OperatingHourEntity>> = dao.observeOperatingHours()
    suspend fun getCachedProfile(userId: Int): ProfileEntity? = dao.getProfile(userId)
    fun observeFnb(): Flow<List<FnbEntity>> = dao.observeFnb()
    fun observeBundles(): Flow<List<BundleEntity>> = dao.observeBundles()
    fun observeBookings(userId: Int): Flow<List<BookingEntity>> = dao.observeBookings(userId)
    fun observeTransactions(userId: Int): Flow<List<TransactionEntity>> = dao.observeTransactions(userId)
    fun observeTickets(userId: Int): Flow<List<TicketEntity>> = dao.observeTickets(userId)
    fun observeProfile(userId: Int): Flow<ProfileEntity?> = dao.observeProfile(userId)

    suspend fun cacheProfile(user: com.example.ukomp.data.model.AuthUser) = dao.putProfile(ProfileEntity(user.id, user.email, user.name))
    suspend fun cacheProfile(user: com.example.ukomp.data.model.UserResponse) = dao.putProfile(ProfileEntity(user.id, user.email, user.name))

    suspend fun enqueueDraft(draft: BookingDraftEntity) = dao.putBookingDraft(draft)
    suspend fun pendingDrafts(userId: Int): List<BookingDraftEntity> = dao.getBookingDrafts(userId)
    suspend fun pendingDraft(requestId: String): BookingDraftEntity? = dao.getBookingDraft(requestId)
    suspend fun removeDraft(requestId: String) = dao.removeBookingDraft(requestId)
    fun observePendingSync(userId: Int): Flow<List<PendingSyncEntity>> = dao.observePendingSync(userId)
    suspend fun enqueueCancellation(userId: Int, bookingId: Int) {
        val key = "cancel-$userId-$bookingId"
        dao.enqueueSync(PendingSyncEntity(key, userId, KIND_CANCEL, bookingId, "{}"))
    }
    suspend fun removePendingSync(operationId: String) = dao.removeSync(operationId)
    suspend fun recordSyncError(operationId: String, error: String) = dao.setSyncError(operationId, error)

    fun observeBookingDrafts(userId: Int): Flow<List<BookingDraftEntity>> = dao.observeBookingDrafts(userId)
    suspend fun pendingSyncCount(userId: Int): Int = dao.getPendingSync(userId).size

    suspend fun enqueueBooking(userId: Int, request: BookingRequest): String {
        val operationId = newOperationId()
        val payload = gson.toJson(request)
        dao.enqueueSync(PendingSyncEntity(operationId, userId, KIND_BOOKING, 0, payload))
        dao.putBookingDraft(BookingDraftEntity(operationId, userId, payload))
        return operationId
    }

    suspend fun enqueueProfileChange(userId: Int, name: String) {
        val operationId = newOperationId()
        dao.enqueueSync(PendingSyncEntity(operationId, userId, KIND_PROFILE, 0, name))
    }

    suspend fun flushPending(userId: Int, token: String): FlushResult {
        var sent = 0
        val errors = mutableListOf<String>()
        for (operation in dao.getPendingSync(userId)) {
            val result = runCatching {
                when (operation.kind) {
                    KIND_BOOKING -> storeBooking(token, gson.fromJson(operation.payloadJson, BookingRequest::class.java), operation.operationId)
                    KIND_CANCEL -> cancelBooking(token, operation.bookingId, operation.operationId)
                    KIND_PROFILE -> updateProfile(token, operation.payloadJson)
                    else -> null
                }
            }.getOrElse { ApiResponse(null, it.message ?: "Gagal menyinkronkan perubahan.") }

            if (result == null) {
                dao.removeSync(operation.operationId)
                continue
            }
            if (result.data != null) {
                dao.removeSync(operation.operationId)
                dao.removeBookingDraft(operation.operationId)
                sent++
            } else {
                val message = result.message ?: "Gagal menyinkronkan perubahan."
                dao.setSyncError(operation.operationId, message)
                errors += message
            }
        }
        return FlushResult(sent, errors.size, errors)
    }

    suspend fun syncRemoteBookings(userId: Int, bookings: List<com.example.ukomp.data.model.BookingResponseItem>) = database.withTransaction {
        if (bookings.isEmpty() && dao.bookingCount(userId) > 0) return@withTransaction
        val bookingEntities = bookings.map { b ->
            val lines = b.items.orEmpty().map { com.example.ukomp.data.model.BookingItemLine(it.item_name, it.quantity, it.subtotal) }
            BookingEntity(userId, b.id, b.booking_code, b.room?.id, b.room?.name ?: "", b.booking_date, b.start_time, b.end_time, b.duration_hours, b.room_price_per_hour, b.total_amount, b.status, b.transaction?.payment_status ?: "pending", b.transaction?.payment_method ?: "cash_at_counter", b.ticket?.status ?: "unpaid", b.fnb_subtotal, b.bundle_price, b.bundle?.name ?: "", updatedAt = b.updated_at, itemsJson = com.google.gson.Gson().toJson(lines), branchName = b.branch?.name ?: "", branchId = b.branch?.id ?: 0)
        }
        val transactions = bookings.mapNotNull { b -> b.transaction?.let { TransactionEntity(userId, it.id, b.id, it.payment_status, it.payment_method, it.amount, it.paid_at, it.midtrans_transaction_id, null, it.snap_token, it.midtrans_redirect_url) } }
        val tickets = bookings.mapNotNull { b -> b.ticket?.let { TicketEntity(userId, it.id, b.id, it.status, it.checked_in_at, it.checked_out_at) } }
        dao.putBookings(bookingEntities); if (bookingEntities.isNotEmpty()) dao.deleteBookingsNotIn(userId, bookingEntities.map { it.id })
        dao.putTransactions(transactions); if (transactions.isNotEmpty()) dao.deleteTransactionsNotIn(userId, transactions.map { it.id })
        dao.putTickets(tickets); if (tickets.isNotEmpty()) dao.deleteTicketsNotIn(userId, tickets.map { it.id })
    }

    suspend fun cacheOperatingHours(hours: List<OperatingHourEntity>) = database.withTransaction { if (hours.isNotEmpty() || dao.operatingHourCount() == 0) { dao.clearOperatingHours(); dao.putOperatingHours(hours) } }

    suspend fun applyRemoteBookings(userId: Int, bookings: List<com.example.ukomp.data.model.BookingResponseItem>) = database.withTransaction {
        val bookingEntities = bookings.map { b ->
            val lines = b.items.orEmpty().map { com.example.ukomp.data.model.BookingItemLine(it.item_name, it.quantity, it.subtotal) }
            BookingEntity(userId, b.id, b.booking_code, b.room?.id, b.room?.name ?: "", b.booking_date, b.start_time, b.end_time, b.duration_hours, b.room_price_per_hour, b.total_amount, b.status, b.transaction?.payment_status ?: "pending", b.transaction?.payment_method ?: "cash_at_counter", b.ticket?.status ?: "unpaid", b.fnb_subtotal, b.bundle_price, b.bundle?.name ?: "", updatedAt = b.updated_at, itemsJson = com.google.gson.Gson().toJson(lines), branchName = b.branch?.name ?: "", branchId = b.branch?.id ?: 0)
        }
        val transactions = bookings.mapNotNull { b -> b.transaction?.let { TransactionEntity(userId, it.id, b.id, it.payment_status, it.payment_method, it.amount, it.paid_at, it.midtrans_transaction_id, null, it.snap_token, it.midtrans_redirect_url) } }
        val tickets = bookings.mapNotNull { b -> b.ticket?.let { TicketEntity(userId, it.id, b.id, it.status, it.checked_in_at, it.checked_out_at) } }
        if (bookingEntities.isNotEmpty() || dao.bookingCount(userId) == 0) { dao.putBookings(bookingEntities); if (bookingEntities.isEmpty()) dao.clearBookings(userId) else dao.deleteBookingsNotIn(userId, bookingEntities.map { it.id }) }
        if (transactions.isNotEmpty() || dao.transactionCount(userId) == 0) { dao.putTransactions(transactions); if (transactions.isEmpty()) dao.clearTransactions(userId) else dao.deleteTransactionsNotIn(userId, transactions.map { it.id }) }
        if (tickets.isNotEmpty() || dao.ticketCount(userId) == 0) { dao.putTickets(tickets); if (tickets.isEmpty()) dao.clearTickets(userId) else dao.deleteTicketsNotIn(userId, tickets.map { it.id }) }
    }

    suspend fun cacheCatalog(rooms: List<RoomEntity>, fnb: List<FnbEntity>, bundles: List<BundleEntity>) {
        database.withTransaction {
            if (rooms.isNotEmpty() || dao.roomCount() == 0) { dao.putRooms(rooms); if (rooms.isEmpty()) dao.clearRooms() else dao.deleteRoomsNotIn(rooms.map { it.id }) }
            if (fnb.isNotEmpty() || dao.fnbCount() == 0) { dao.putFnb(fnb); if (fnb.isEmpty()) dao.clearFnb() else dao.deleteFnbNotIn(fnb.map { it.id }) }
            if (bundles.isNotEmpty() || dao.bundleCount() == 0) { dao.putBundles(bundles); if (bundles.isEmpty()) dao.clearBundles() else dao.deleteBundlesNotIn(bundles.map { it.id }) }
        }
    }

    suspend fun cacheBookings(userId: Int, bookings: List<com.example.ukomp.data.model.BookingResponseItem>) = applyRemoteBookings(userId, bookings)

    suspend fun clearCatalog() {
        database.withTransaction { dao.clearRooms(); dao.clearFnb(); dao.clearBundles(); dao.clearOperatingHours() }
    }

    suspend fun clearUserCache(userId: Int) {
        database.withTransaction { dao.clearProfile(userId); dao.clearBookings(userId); dao.clearTransactions(userId); dao.clearTickets(userId); dao.clearPendingSync(userId); dao.clearBookingDrafts(userId) }
    }

    private val PREF_TOKEN = "apiToken"
    private val PREF_EMAIL = "email"
    private val PREF_NAME = "name"

    fun getToken(): String = preferences.getString(PREF_TOKEN, "") ?: ""

    fun selectedBranchId(): Int = preferences.getInt("branchId", 0)

    fun saveSelectedBranch(branch: BranchItem) {
        preferences.edit()
            .putInt("branchId", branch.id)
            .putString("branchCode", branch.code)
            .putString("branchName", branch.name)
            .putString("branchCity", branch.city.orEmpty())
            .putString("branchAddress", branch.address.orEmpty())
            .putString("branchPhone", branch.phone.orEmpty())
            .apply()
    }

    fun clearSelectedBranch() {
        preferences.edit()
            .remove("branchId").remove("branchCode").remove("branchName")
            .remove("branchCity").remove("branchAddress").remove("branchPhone")
            .apply()
    }

    fun selectedBranchName(): String = preferences.getString("branchName", "") ?: ""
    fun selectedBranchCity(): String = preferences.getString("branchCity", "") ?: ""
    fun selectedBranchAddress(): String = preferences.getString("branchAddress", "") ?: ""

    fun saveToken(token: String, email: String, name: String) {
        preferences.edit()
            .putString(PREF_TOKEN, token)
            .putString(PREF_EMAIL, email)
            .putString(PREF_NAME, name)
            .apply()
    }

    fun clearToken() {
        preferences.edit()
            .remove(PREF_TOKEN)
            .remove(PREF_EMAIL)
            .remove(PREF_NAME)
            .remove("userId")
            .remove("branchId").remove("branchCode").remove("branchName")
            .remove("branchCity").remove("branchAddress").remove("branchPhone")
            .apply()
    }

    fun register(email: String, password: String, name: String, branchId: Int? = null): ApiResponse<RegisterPendingResponse> = response(apiService.register(name, email, password, password, branchId), "Registrasi gagal.")

    fun verifyOtp(email: String, code: String): ApiResponse<AuthResponse> = response(apiService.verifyOtp(email, code), "Verifikasi gagal.")

    fun resendOtp(email: String): ApiResponse<RegisterPendingResponse> = response(apiService.resendOtp(email), "Gagal mengirim ulang kode.")

    fun forgotPassword(email: String): ApiResponse<RegisterPendingResponse> = response(apiService.forgotPassword(email), "Gagal mengirim kode atur ulang.")

    fun resetPassword(email: String, code: String, password: String): ApiResponse<ResetPasswordResponse> = response(apiService.resetPassword(email, code, password), "Gagal mengubah kata sandi.")

    fun login(email: String, password: String, captchaToken: String = ""): ApiResponse<RegisterPendingResponse> =
        response(apiService.login(email, password, captchaToken), "Login gagal.")

    fun googleLogin(idToken: String): ApiResponse<GoogleLoginResponse> = response(apiService.googleLogin(idToken), "Login Google gagal.")

    fun logout(token: String): ApiResponse<LogoutResponse> = response(apiService.logout("Bearer $token"), "Logout gagal.")

    fun branches(token: String): ApiResponse<BranchesResponse> = response(apiService.branches("Bearer $token"), "Gagal memuat cabang.")

    private fun branchArgs(branchId: Int?): Int? = branchId?.takeIf { it > 0 }

    fun rooms(token: String, branchId: Int? = null): ApiResponse<RoomsResponse> {
        val first = response(apiService.rooms("Bearer $token", branchArgs(branchId), 1), "Gagal memuat ruangan.")
        val initial = first.data ?: return first
        val all = initial.data.toMutableList()
        for (page in 2..initial.last_page) {
            val next = response(apiService.rooms("Bearer $token", branchArgs(branchId), page), "Gagal memuat ruangan.")
            val payload = next.data ?: return ApiResponse(null, next.message)
            if (payload.current_page != page) return ApiResponse(null, "Pagination ruangan tidak konsisten.")
            all += payload.data
        }
        return ApiResponse(RoomsResponse(all, 1, 1))
    }

    fun roomCategories(token: String): ApiResponse<RoomCategoriesDetailResponse> = response(apiService.roomCategories("Bearer $token"), "Gagal memuat kategori ruangan.")

    fun roomCategoryDetail(token: String, categoryId: Int): ApiResponse<RoomCategoryDetail> = response(apiService.roomCategoryDetail("Bearer $token", categoryId), "Gagal memuat detail ruangan.")

    fun fnbCategories(token: String, branchId: Int? = null): ApiResponse<FnbCategoriesResponse> = response(apiService.fnbCategories("Bearer $token", branchArgs(branchId)), "Gagal memuat menu.")

    fun bundles(token: String, branchId: Int? = null): ApiResponse<BundlesResponse> = response(apiService.bundles("Bearer $token", branchArgs(branchId)), "Gagal memuat paket.")

    fun operatingHours(token: String, branchId: Int? = null): ApiResponse<OperatingHoursResponse> = response(apiService.operatingHours("Bearer $token", branchArgs(branchId)), "Gagal memuat jam operasional.")

    /** Tanggal tutup mendatang (Beranda pelanggan). */
    fun closures(token: String, branchId: Int? = null): ApiResponse<ClosuresResponse> = response(apiService.closures("Bearer $token", branchArgs(branchId)), "Gagal memuat tanggal tutup.")

    /** Pengaturan aplikasi untuk halaman Tentang; publik sehingga tidak butuh token. */
    fun appSettings(): ApiResponse<AppSettings> = response(apiService.appSettings(), "Gagal memuat pengaturan aplikasi.")

    fun availableRooms(token: String, bookingDate: String, startTime: String, durationHours: Int, branchId: Int? = null): ApiResponse<AvailableRoomsResponse> = response(apiService.availableRooms("Bearer $token", bookingDate, startTime, durationHours, branchArgs(branchId)), "Gagal memeriksa ketersediaan ruangan.")

    fun bookings(token: String): ApiResponse<BookingsResponse> {
        val first = response(apiService.bookings("Bearer $token", 1), "Gagal memuat booking.")
        val initial: BookingsResponse = first.data ?: return first
        val all = initial.data.toMutableList()
        for (page in 2..initial.last_page) {
            val next = response(apiService.bookings("Bearer $token", page), "Gagal memuat booking.")
            val payload: BookingsResponse = next.data ?: return ApiResponse(null, next.message)
            if (payload.current_page != page) return ApiResponse(null, "Pagination booking tidak konsisten.")
            all += payload.data
        }
        return ApiResponse(BookingsResponse(all, 1, 1))
    }

    fun storeBooking(token: String, request: BookingRequest, idempotencyKey: String): ApiResponse<BookingResponse> = response(apiService.storeBooking("Bearer $token", idempotencyKey, request), "Gagal membuat booking.")
    fun storeBooking(token: String, request: BookingRequest): ApiResponse<BookingResponse> = storeBooking(token, request, UUID.randomUUID().toString())

    fun rescheduleBooking(token: String, id: Int, request: RescheduleBookingRequest, idempotencyKey: String): ApiResponse<BookingResponse> = response(apiService.rescheduleBooking("Bearer $token", id, idempotencyKey, request), "Reschedule gagal.")

    fun cancelBooking(token: String, id: Int, idempotencyKey: String): ApiResponse<BookingResponse> = response(apiService.cancelBooking("Bearer $token", id, idempotencyKey), "Pembatalan gagal.")
    fun cancelBooking(token: String, id: Int): ApiResponse<BookingResponse> = cancelBooking(token, id, newOperationId())

    fun newOperationId(): String = UUID.randomUUID().toString()

    fun profile(token: String): ApiResponse<UserResponse> = response(apiService.profile("Bearer $token"), "Gagal memuat profil.")

    fun transactions(token: String): ApiResponse<TransactionsResponse> {
        val first = response(apiService.transactions("Bearer $token", 1), "Gagal memuat transaksi.")
        val initial = first.data ?: return first
        val all = initial.data.toMutableList()
        for (page in 2..initial.last_page) {
            val next = response(apiService.transactions("Bearer $token", page), "Gagal memuat transaksi.")
            val payload = next.data ?: return ApiResponse(null, next.message)
            if (payload.current_page != page) return ApiResponse(null, "Pagination transaksi tidak konsisten.")
            all += payload.data
        }
        return ApiResponse(TransactionsResponse(all, 1, 1))
    }

    fun tickets(token: String): ApiResponse<TicketsResponse> {
        val first = response(apiService.tickets("Bearer $token", 1), "Gagal memuat tiket.")
        val initial = first.data ?: return first
        val all = initial.data.toMutableList()
        for (page in 2..initial.last_page) {
            val next = response(apiService.tickets("Bearer $token", page), "Gagal memuat tiket.")
            val payload = next.data ?: return ApiResponse(null, next.message)
            if (payload.current_page != page) return ApiResponse(null, "Pagination tiket tidak konsisten.")
            all += payload.data
        }
        return ApiResponse(TicketsResponse(all, 1, 1))
    }

    private fun <T> response(call: retrofit2.Call<ApiResponse<T>>, error: String): ApiResponse<T> {
        val result = call.execute()
        if (result.code() == 401) {
            clearToken()
            return ApiResponse(null, "Sesi berakhir. Silakan masuk kembali.", "unauthenticated")
        }
        return if (result.isSuccessful) result.body() ?: ApiResponse(null, "Respons kosong dari server.")
        else {
            val body = result.errorBody()?.string()
            val errorCode = runCatching { org.json.JSONObject(body ?: "{}").optString("error").takeIf { it.isNotBlank() } }.getOrNull()
            val message = runCatching {
                val json = org.json.JSONObject(body ?: "{}")
                val base = json.optString("message")
                val errors = json.optJSONObject("errors")
                val detail = errors?.keys()?.asSequence()?.mapNotNull { key -> errors.optJSONArray(key)?.optString(0) }?.firstOrNull().orEmpty()
                listOf(base, detail).filter { it.isNotBlank() }.distinct().joinToString(" ")
            }.getOrNull()
            ApiResponse(null, message?.takeIf { it.isNotBlank() } ?: "$error (HTTP ${result.code()})", errorCode)
        }
    }

    fun updateProfile(token: String, name: String): ApiResponse<UserResponse> = response(apiService.updateProfile("Bearer $token", ProfileUpdateRequest(name.trim())), "Gagal memperbarui profil.")

    // Midtrans Payment Methods
    fun createMidtransTransaction(token: String, request: MidtransTransactionRequest): ApiResponse<MidtransSnapResponse> = response(apiService.createMidtransTransaction("Bearer $token", request), "Gagal membuat transaksi Midtrans.")

    fun checkPaymentStatus(token: String, transactionId: String): ApiResponse<MidtransPaymentResult> = response(apiService.checkPaymentStatus("Bearer $token", transactionId), "Gagal memeriksa status pemb,midtrans.")

    companion object {
        const val KIND_BOOKING = "booking"
        const val KIND_CANCEL = "cancel"
        const val KIND_PROFILE = "profile"
    }
}

data class FlushResult(val sent: Int, val failed: Int, val errors: List<String>)