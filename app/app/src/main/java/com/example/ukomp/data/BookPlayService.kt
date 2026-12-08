package com.example.ukomp.data

import com.example.ukomp.data.model.ApiResponse
import com.example.ukomp.data.model.AppSettings
import com.example.ukomp.data.model.AuthResponse
import com.example.ukomp.data.model.AvailableRoomsResponse
import com.example.ukomp.data.model.BookingRequest
import com.example.ukomp.data.model.BookingResponse
import com.example.ukomp.data.model.BookingsResponse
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
import com.example.ukomp.data.model.TransactionsResponse
import com.example.ukomp.data.model.TicketsResponse
import com.example.ukomp.data.model.TransactionItemResponse
import com.example.ukomp.data.model.TicketItemResponse
import com.example.ukomp.data.model.UserResponse
import retrofit2.Call
import retrofit2.http.Query
import retrofit2.http.HeaderMap
import retrofit2.http.Body
import retrofit2.http.Field
import retrofit2.http.FormUrlEncoded
import retrofit2.http.GET
import retrofit2.http.Header
import retrofit2.http.PATCH
import retrofit2.http.POST
import retrofit2.http.Path

interface BookPlayService {

    @POST("auth/register")
    @FormUrlEncoded
    fun register(
        @Field("name") name: String,
        @Field("email") email: String,
        @Field("password") password: String,
        @Field("password_confirmation") passwordConfirmation: String,
        @Field("branch_id") branchId: Int?
    ): Call<ApiResponse<RegisterPendingResponse>>

    @POST("auth/verify-otp")
    @FormUrlEncoded
    fun verifyOtp(
        @Field("email") email: String,
        @Field("code") code: String
    ): Call<ApiResponse<AuthResponse>>

    @POST("auth/resend-otp")
    @FormUrlEncoded
    fun resendOtp(
        @Field("email") email: String
    ): Call<ApiResponse<RegisterPendingResponse>>

    @POST("auth/forgot-password")
    @FormUrlEncoded
    fun forgotPassword(
        @Field("email") email: String
    ): Call<ApiResponse<RegisterPendingResponse>>

    @POST("auth/reset-password")
    @FormUrlEncoded
    fun resetPassword(
        @Field("email") email: String,
        @Field("code") code: String,
        @Field("password") password: String
    ): Call<ApiResponse<ResetPasswordResponse>>

    @POST("auth/login")
    @FormUrlEncoded
    fun login(
        @Field("email") email: String,
        @Field("password") password: String,
        @Field("cf-turnstile-response") captchaToken: String
    ): Call<ApiResponse<RegisterPendingResponse>>

    @POST("auth/google")
    @FormUrlEncoded
    fun googleLogin(
        @Field("id_token") idToken: String
    ): Call<ApiResponse<GoogleLoginResponse>>

    @POST("auth/logout")
    fun logout(
        @Header("Authorization") authHeader: String
    ): Call<ApiResponse<LogoutResponse>>

    @GET("branches")
    fun branches(
        @Header("Authorization") authHeader: String
    ): Call<ApiResponse<BranchesResponse>>

    @GET("rooms")
    fun rooms(
        @Header("Authorization") authHeader: String,
        @Query("branch_id") branchId: Int? = null,
        @Query("page") page: Int = 1
    ): Call<ApiResponse<RoomsResponse>>

    @GET("rooms/available")
    fun availableRooms(
        @Header("Authorization") authHeader: String,
        @Query("booking_date") bookingDate: String,
        @Query("start_time") startTime: String,
        @Query("duration_hours") durationHours: Int,
        @Query("branch_id") branchId: Int? = null
    ): Call<ApiResponse<AvailableRoomsResponse>>

    @GET("room-categories")
    fun roomCategories(
        @Header("Authorization") authHeader: String
    ): Call<ApiResponse<RoomCategoriesDetailResponse>>

    @GET("room-categories/{id}")
    fun roomCategoryDetail(
        @Header("Authorization") authHeader: String,
        @Path("id") id: Int
    ): Call<ApiResponse<RoomCategoryDetail>>

    @GET("fnb/categories")
    fun fnbCategories(
        @Header("Authorization") authHeader: String,
        @Query("branch_id") branchId: Int? = null
    ): Call<ApiResponse<FnbCategoriesResponse>>

    @GET("bundles")
    fun bundles(
        @Header("Authorization") authHeader: String,
        @Query("branch_id") branchId: Int? = null
    ): Call<ApiResponse<BundlesResponse>>

    @GET("operating-hours")
    fun operatingHours(
        @Header("Authorization") authHeader: String,
        @Query("branch_id") branchId: Int? = null
    ): Call<ApiResponse<OperatingHoursResponse>>

    /** Tanggal tutup mendatang untuk Beranda pelanggan. */
    @GET("closures")
    fun closures(
        @Header("Authorization") authHeader: String,
        @Query("branch_id") branchId: Int? = null
    ): Call<ApiResponse<ClosuresResponse>>

    /** Pengaturan aplikasi (nama usaha, kontak CS, kebijakan). Publik, tanpa token. */
    @GET("app-settings")
    fun appSettings(): Call<ApiResponse<AppSettings>>

    @GET("transactions")
    fun transactions(@Header("Authorization") authHeader: String, @Query("page") page: Int = 1): Call<ApiResponse<TransactionsResponse>>

    @GET("tickets")
    fun tickets(@Header("Authorization") authHeader: String, @Query("page") page: Int = 1): Call<ApiResponse<TicketsResponse>>

    @GET("tickets/{id}")
    fun ticket(@Header("Authorization") authHeader: String, @Path("id") id: Int): Call<ApiResponse<TicketItemResponse>>

    @GET("bookings/{id}/transaction")
    fun bookingTransaction(@Header("Authorization") authHeader: String, @Path("id") id: Int): Call<ApiResponse<TransactionItemResponse>>

    @GET("bookings/{id}/ticket")
    fun bookingTicket(@Header("Authorization") authHeader: String, @Path("id") id: Int): Call<ApiResponse<TicketItemResponse>>

    @GET("bookings")
    fun bookings(
        @Header("Authorization") authHeader: String,
        @Query("page") page: Int = 1
    ): Call<ApiResponse<BookingsResponse>>

    @POST("bookings")
    fun storeBooking(
        @Header("Authorization") authHeader: String,
        @Header("Idempotency-Key") idempotencyKey: String,
        @Body body: BookingRequest
    ): Call<ApiResponse<BookingResponse>>

    @POST("bookings/{id}/reschedule")
    fun rescheduleBooking(
        @Header("Authorization") authHeader: String,
        @Path("id") id: Int,
        @Header("Idempotency-Key") idempotencyKey: String,
        @Body request: RescheduleBookingRequest
    ): Call<ApiResponse<BookingResponse>>

    @POST("bookings/{id}/cancel")
    fun cancelBooking(
        @Header("Authorization") authHeader: String,
        @Path("id") id: Int,
        @Header("Idempotency-Key") idempotencyKey: String
    ): Call<ApiResponse<BookingResponse>>

    @GET("profile")
    fun profile(
        @Header("Authorization") authHeader: String
    ): Call<ApiResponse<UserResponse>>

    @PATCH("profile")
    fun updateProfile(
        @Header("Authorization") authHeader: String,
        @Body body: ProfileUpdateRequest
    ): Call<ApiResponse<UserResponse>>

    // Midtrans Payment Endpoints
    @POST("payments/midtrans/snap")
    fun createMidtransTransaction(
        @Header("Authorization") authHeader: String,
        @Body body: MidtransTransactionRequest
    ): Call<ApiResponse<MidtransSnapResponse>>

    @POST("payments/midtrans/webhook")
    fun receiveMidtransWebhook(
        @Body body: Map<String, Any>
    ): Call<ApiResponse<Map<String, Any>>>

    @GET("payments/midtrans/status/{transactionId}")
    fun checkPaymentStatus(
        @Header("Authorization") authHeader: String,
        @Path("transactionId") transactionId: String
    ): Call<ApiResponse<MidtransPaymentResult>>
}
