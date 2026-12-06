package com.example.ukomp.data.admin

import okhttp3.MultipartBody
import okhttp3.ResponseBody
import retrofit2.Call
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.Multipart
import retrofit2.http.PATCH
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Part
import retrofit2.http.Path
import retrofit2.http.Query
import retrofit2.http.Streaming

/**
 * Endpoint operasional admin mobile. Ditambah bertahap per menu di
 * docs/rencana-admin-mobile.md; kontrak rinci ada di docs/api-admin.md.
 *
 * AdminAuthApi tetap terpisah supaya layar login tidak ikut bergantung pada
 * endpoint operasional.
 */
interface AdminApi : AdminAuthApi {

    /** Bagian 4: lookup tiket berdasarkan kode hasil scan. */
    @POST("admin/check-in/lookup")
    fun lookupCheckIn(@Body body: AdminCheckInLookupRequest): Call<AdminCheckInResponse>

    /** Booking yang menunggu scan (pintasan input manual, sama dengan daftar di web). */
    @GET("admin/check-in/ready")
    fun readyCheckIn(): Call<AdminReadyResponse>

    /** Ruangan yang sedang berjalan (kolom sama dengan tabel di halaman Check-in web). */
    @GET("admin/check-in/running")
    fun runningCheckIn(): Call<AdminRunningResponse>

    @POST("admin/bookings/{booking}/check-in")
    fun checkIn(
        @Path("booking") booking: Int,
        @Body body: AdminCheckInActionRequest
    ): Call<AdminCheckInResponse>

    @POST("admin/bookings/{booking}/allow-scan")
    fun allowScan(@Path("booking") booking: Int): Call<AdminCheckInResponse>

    @POST("admin/bookings/{booking}/revoke-scan")
    fun revokeScan(@Path("booking") booking: Int): Call<AdminCheckInResponse>

    /** Bagian 2: ringkasan dashboard. `branch_id` hanya dihormati untuk super admin. */
    @GET("admin/dashboard/summary")
    fun dashboardSummary(
        @Query("date") date: String? = null,
        @Query("branch_id") branchId: Int? = null
    ): Call<AdminDashboardResponse>

    /* Bagian 3: booking. */

    @GET("admin/bookings")
    fun bookings(
        @Query("status") status: String? = null,
        @Query("payment_status") paymentStatus: String? = null,
        @Query("q") q: String? = null,
        @Query("page") page: Int? = null
    ): Call<AdminBookingsResponse>

    @GET("admin/bookings/{booking}")
    fun booking(@Path("booking") booking: Int): Call<AdminBookingResponse>

    @PATCH("admin/bookings/{booking}/status")
    fun updateBookingStatus(
        @Path("booking") booking: Int,
        @Body body: AdminBookingStatusRequest
    ): Call<AdminBookingResponse>

    @PATCH("admin/bookings/{booking}/payment")
    fun updateBookingPayment(
        @Path("booking") booking: Int,
        @Body body: AdminBookingPaymentRequest
    ): Call<AdminBookingResponse>

    @POST("admin/bookings/{booking}/cancel")
    fun cancelBooking(@Path("booking") booking: Int): Call<AdminBookingResponse>

    @POST("admin/bookings/{booking}/resend-receipt")
    fun resendBookingReceipt(@Path("booking") booking: Int): Call<AdminBookingResponse>

    @POST("admin/bookings/{booking}/reschedule")
    fun rescheduleBooking(
        @Path("booking") booking: Int,
        @Body body: AdminBookingRescheduleRequest
    ): Call<AdminBookingResponse>

    @PUT("admin/bookings/{booking}/items")
    fun updateBookingItems(
        @Path("booking") booking: Int,
        @Body body: AdminBookingItemsRequest
    ): Call<AdminBookingResponse>

    /** B3: booking walk-in (kasir). */
    @POST("admin/bookings")
    fun storeWalkInBooking(@Body body: AdminWalkInBookingRequest): Call<AdminBookingResponse>

    /* Bagian 5: tiket. */

    @GET("admin/tickets")
    fun tickets(
        @Query("stage") stage: String? = null,
        @Query("status") status: String? = null,
        @Query("q") q: String? = null,
        @Query("date_from") dateFrom: String? = null,
        @Query("date_to") dateTo: String? = null,
        @Query("page") page: Int? = null
    ): Call<AdminTicketsResponse>

    @GET("admin/tickets/{ticket}")
    fun ticket(@Path("ticket") ticket: Int): Call<AdminTicketResponse>

    @POST("admin/tickets/{ticket}/check-out")
    fun checkOutTicket(@Path("ticket") ticket: Int): Call<AdminTicketResponse>

    /* Bagian 6: transaksi. */

    @GET("admin/transactions")
    fun transactions(
        @Query("payment_status") paymentStatus: String? = null,
        @Query("payment_method") paymentMethod: String? = null,
        @Query("date_from") dateFrom: String? = null,
        @Query("date_to") dateTo: String? = null,
        @Query("q") q: String? = null,
        @Query("page") page: Int? = null
    ): Call<AdminTransactionsResponse>

    @GET("admin/transactions/{transaction}")
    fun transaction(@Path("transaction") transaction: Int): Call<AdminTransactionResponse>

    @PATCH("admin/transactions/{transaction}/status")
    fun updateTransactionStatus(
        @Path("transaction") transaction: Int,
        @Body body: AdminTransactionStatusRequest
    ): Call<AdminTransactionResponse>

    /* Bagian 7: ruangan & foto. */

    @GET("admin/rooms")
    fun rooms(
        @Query("q") q: String? = null,
        @Query("status") status: String? = null,
        @Query("page") page: Int? = null
    ): Call<AdminRoomsResponse>

    @GET("admin/rooms/{room}")
    fun room(@Path("room") room: Int): Call<AdminRoomResponse>

    @POST("admin/rooms")
    fun storeRoom(@Body body: AdminRoomRequest): Call<AdminRoomResponse>

    @PUT("admin/rooms/{room}")
    fun updateRoom(@Path("room") room: Int, @Body body: AdminRoomRequest): Call<AdminRoomResponse>

    @DELETE("admin/rooms/{room}")
    fun deleteRoom(@Path("room") room: Int): Call<AdminRoomResponse>

    @Multipart
    @POST("admin/rooms/{room}/photos")
    fun uploadRoomPhotos(
        @Path("room") room: Int,
        @Part photos: List<MultipartBody.Part>
    ): Call<AdminRoomPhotosResponse>

    @POST("admin/rooms/{room}/photos/{photo}/cover")
    fun setRoomPhotoCover(
        @Path("room") room: Int,
        @Path("photo") photo: Int
    ): Call<AdminRoomPhotosResponse>

    @POST("admin/rooms/{room}/photos/{photo}/move")
    fun moveRoomPhoto(
        @Path("room") room: Int,
        @Path("photo") photo: Int,
        @Body body: AdminPhotoMoveRequest
    ): Call<AdminRoomPhotosResponse>

    @DELETE("admin/rooms/{room}/photos/{photo}")
    fun deleteRoomPhoto(
        @Path("room") room: Int,
        @Path("photo") photo: Int
    ): Call<AdminRoomPhotosResponse>

    @GET("admin/room-categories")
    fun roomCategoriesForForm(): Call<AdminRoomCategoriesResponse>

    // Kategori ruangan + fasilitas — docs/api-admin.md bagian 8.

    @GET("admin/room-categories")
    fun roomCategories(): Call<AdminRoomCategoryListResponse>

    @POST("admin/room-categories")
    fun storeRoomCategory(@Body body: AdminRoomCategoryRequest): Call<AdminRoomCategoryResponse>

    @PUT("admin/room-categories/{roomCategory}")
    fun updateRoomCategory(
        @Path("roomCategory") roomCategory: Int,
        @Body body: AdminRoomCategoryRequest
    ): Call<AdminRoomCategoryResponse>

    @DELETE("admin/room-categories/{roomCategory}")
    fun deleteRoomCategory(@Path("roomCategory") roomCategory: Int): Call<AdminRoomCategoryResponse>

    @GET("admin/room-categories/{roomCategory}/facilities")
    fun roomFacilities(@Path("roomCategory") roomCategory: Int): Call<AdminRoomFacilitiesResponse>

    @POST("admin/room-categories/{roomCategory}/facilities")
    fun storeRoomFacility(
        @Path("roomCategory") roomCategory: Int,
        @Body body: AdminRoomFacilityRequest
    ): Call<AdminRoomFacilityResponse>

    @PUT("admin/room-categories/{roomCategory}/facilities/{roomFacility}")
    fun updateRoomFacility(
        @Path("roomCategory") roomCategory: Int,
        @Path("roomFacility") roomFacility: Int,
        @Body body: AdminRoomFacilityRequest
    ): Call<AdminRoomFacilityResponse>

    @DELETE("admin/room-categories/{roomCategory}/facilities/{roomFacility}")
    fun deleteRoomFacility(
        @Path("roomCategory") roomCategory: Int,
        @Path("roomFacility") roomFacility: Int
    ): Call<AdminActionResponse>

    @POST("admin/room-categories/{roomCategory}/facilities/reorder")
    fun reorderRoomFacilities(
        @Path("roomCategory") roomCategory: Int,
        @Body body: AdminFacilityReorderRequest
    ): Call<AdminActionResponse>

    // F&B — docs/api-admin.md bagian 9.

    @GET("admin/fnb/categories")
    fun fnbCategories(): Call<AdminFnbCategoriesResponse>

    @POST("admin/fnb/categories")
    fun storeFnbCategory(@Body body: AdminFnbCategoryRequest): Call<AdminFnbCategoryResponse>

    @PUT("admin/fnb/categories/{category}")
    fun updateFnbCategory(
        @Path("category") category: Int,
        @Body body: AdminFnbCategoryRequest
    ): Call<AdminFnbCategoryResponse>

    @DELETE("admin/fnb/categories/{category}")
    fun deleteFnbCategory(@Path("category") category: Int): Call<AdminFnbCategoryResponse>

    @GET("admin/fnb/items")
    fun fnbItems(): Call<AdminFnbItemsResponse>

    @POST("admin/fnb/items")
    fun storeFnbItem(@Body body: AdminFnbItemRequest): Call<AdminFnbItemResponse>

    @PUT("admin/fnb/items/{item}")
    fun updateFnbItem(@Path("item") item: Int, @Body body: AdminFnbItemRequest): Call<AdminFnbItemResponse>

    @DELETE("admin/fnb/items/{item}")
    fun deleteFnbItem(@Path("item") item: Int): Call<AdminFnbItemResponse>

    // Bundling — docs/api-admin.md bagian 10.

    @GET("admin/bundles")
    fun bundles(): Call<AdminBundlesResponse>

    @GET("admin/bundles/{bundle}")
    fun bundle(@Path("bundle") bundle: Int): Call<AdminBundleResponse>

    @POST("admin/bundles")
    fun storeBundle(@Body body: AdminBundleRequest): Call<AdminBundleResponse>

    @PUT("admin/bundles/{bundle}")
    fun updateBundle(@Path("bundle") bundle: Int, @Body body: AdminBundleRequest): Call<AdminBundleResponse>

    @DELETE("admin/bundles/{bundle}")
    fun deleteBundle(@Path("bundle") bundle: Int): Call<AdminBundleResponse>

    // Jam operasional — docs/api-admin.md bagian 11.

    @GET("admin/operating-hours")
    fun operatingHours(): Call<AdminOperatingHoursResponse>

    @POST("admin/operating-hours")
    fun storeOperatingHour(@Body body: AdminOperatingHourRequest): Call<AdminOperatingHourResponse>

    @PUT("admin/operating-hours/{operatingHour}")
    fun updateOperatingHour(
        @Path("operatingHour") operatingHour: Int,
        @Body body: AdminOperatingHourRequest
    ): Call<AdminOperatingHourResponse>

    @DELETE("admin/operating-hours/{operatingHour}")
    fun deleteOperatingHour(@Path("operatingHour") operatingHour: Int): Call<AdminOperatingHourResponse>

    // Pengguna — docs/api-admin.md bagian 13.

    @GET("admin/users")
    fun users(@Query("q") q: String? = null): Call<AdminUsersResponse>

    @GET("admin/users/{user}")
    fun user(@Path("user") user: Int): Call<AdminUserResponse>

    @PATCH("admin/users/{user}/role")
    fun updateUserRole(@Path("user") user: Int, @Body body: AdminUserRoleRequest): Call<AdminUserResponse>

    @PATCH("admin/users/{user}/status")
    fun updateUserStatus(@Path("user") user: Int, @Body body: AdminUserStatusRequest): Call<AdminUserResponse>

    @DELETE("admin/users/{user}")
    fun deleteUser(@Path("user") user: Int): Call<AdminUserResponse>

    // Laporan — docs/api-admin.md bagian 12.

    @GET("admin/reports")
    fun reports(
        @Query("start_date") startDate: String? = null,
        @Query("end_date") endDate: String? = null,
        @Query("room_id") roomId: Int? = null,
        @Query("status") status: String? = null
    ): Call<AdminReportResponse>

    @Streaming
    @GET("admin/reports/export-csv")
    fun exportReportCsv(
        @Query("start_date") startDate: String? = null,
        @Query("end_date") endDate: String? = null,
        @Query("room_id") roomId: Int? = null,
        @Query("status") status: String? = null
    ): Call<ResponseBody>

    // Cabang — docs/api-admin.md bagian 15.

    @GET("admin/branches")
    fun adminBranches(): Call<AdminBranchListResponse>

    @POST("admin/branches")
    fun storeBranch(@Body body: AdminBranchRequest): Call<AdminBranchResponse>

    @PUT("admin/branches/{id}")
    fun updateBranch(@Path("id") id: Int, @Body body: AdminBranchRequest): Call<AdminBranchResponse>

    @DELETE("admin/branches/{id}")
    fun deleteBranch(@Path("id") id: Int): Call<AdminBranchResponse>

    @POST("admin/branches/{id}/test-email")
    fun testEmailBranch(@Path("id") id: Int): Call<AdminBranchResponse>

    @POST("admin/branch/switch")
    fun switchBranch(@Body body: AdminBranchSwitchRequest): Call<AdminBranchResponse>

    @POST("admin/staff")
    fun storeStaff(@Body body: AdminStaffRequest): Call<AdminStaffCreatedResponse>

    @PATCH("admin/staff/{user}")
    fun updateStaff(@Path("user") user: Int, @Body body: AdminStaffUpdateRequest): Call<AdminUserResponse>

    @POST("admin/staff/{id}/reset-two-factor")
    fun resetStaffTwoFactor(@Path("id") id: Int): Call<AdminMessageResponse>

    // Log aktivitas — docs/api-admin.md bagian 14.

    @GET("admin/activity-logs")
    fun activityLogs(
        @Query("action") action: String? = null,
        @Query("date") date: String? = null,
        @Query("q") q: String? = null,
        @Query("page") page: Int? = null
    ): Call<AdminActivityLogsResponse>

    @Streaming
    @GET("admin/reports/export-pdf")
    fun exportReportPdf(
        @Query("start_date") startDate: String? = null,
        @Query("end_date") endDate: String? = null,
        @Query("room_id") roomId: Int? = null,
        @Query("status") status: String? = null
    ): Call<ResponseBody>

    // Tanggal tutup — docs/api-admin.md bagian 20.
    @GET("admin/closures")
    fun closures(@Query("month") month: String? = null): Call<AdminClosuresResponse>

    @POST("admin/closures")
    fun storeClosure(@Body body: AdminClosureRequest): Call<AdminClosureResponse>

    @DELETE("admin/closures/{closure}")
    fun deleteClosure(@Path("closure") closure: Int): Call<AdminClosureResponse>

    // Pengaturan aplikasi (super admin) — docs/api-admin.md bagian 21.

    @GET("admin/settings")
    fun appSettings(): Call<AdminAppSettingsResponse>

    @PUT("admin/settings")
    fun updateAppSettings(@Body body: AdminAppSettings): Call<AdminAppSettingsResponse>
}
