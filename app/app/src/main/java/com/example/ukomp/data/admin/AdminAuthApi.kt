package com.example.ukomp.data.admin

import retrofit2.Call
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST

/**
 * Endpoint auth admin mobile. Prefix `/api/v1` sudah termasuk di base URL.
 * Bearer token ditempel oleh interceptor di AdminApiClient.
 */
interface AdminAuthApi {

    @POST("admin/auth/login")
    fun login(@Body body: AdminLoginRequest): Call<AdminEnvelope<AdminLoginData>>

    @POST("admin/auth/two-factor")
    fun twoFactor(@Body body: AdminTwoFactorRequest): Call<AdminEnvelope<AdminTokenData>>

    @POST("admin/auth/recovery")
    fun recovery(@Body body: AdminRecoveryRequest): Call<AdminEnvelope<AdminTokenData>>

    @GET("admin/auth/setup")
    fun setup(): Call<AdminEnvelope<AdminSetupData>>

    @POST("admin/auth/setup")
    fun confirmSetup(@Body body: AdminSetupConfirmRequest): Call<AdminEnvelope<AdminTokenData>>

    @POST("admin/auth/logout")
    fun logout(): Call<AdminEnvelope<Unit>>

    /** Mencabut semua token perangkat lain sekaligus (fitur keamanan akun staf). */
    @POST("admin/auth/logout-all")
    fun logoutAll(): Call<AdminEnvelope<Unit>>
}
