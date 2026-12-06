package com.example.ukomp.data

import android.content.Context
import android.content.SharedPreferences
import com.example.ukomp.BuildConfig
import com.example.ukomp.data.model.ApiResponse
import com.example.ukomp.data.model.AuthResponse
import com.example.ukomp.data.model.BookingRequest
import com.example.ukomp.data.model.BookingResponse
import com.example.ukomp.data.model.BundlesResponse
import com.example.ukomp.data.model.FnbCategoriesResponse
import com.example.ukomp.data.model.LogoutResponse
import com.example.ukomp.data.model.OperatingHoursResponse
import com.example.ukomp.data.model.ProfileUpdateRequest
import com.example.ukomp.data.model.RoomsResponse
import com.example.ukomp.data.model.UserResponse
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Call
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

object ApiClient {

    private const val PREF_NAME = "playbook_data"
    private const val PREF_TOKEN = "apiToken"

    private fun tokenProvider(context: Context): String {
        val prefs: SharedPreferences = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
        return prefs.getString(PREF_TOKEN, "") ?: ""
    }

    fun create(context: Context): BookPlayService {
        val loggingInterceptor = HttpLoggingInterceptor().apply {
            level = if (BuildConfig.DEBUG) HttpLoggingInterceptor.Level.BASIC else HttpLoggingInterceptor.Level.NONE
        }

        val okHttpClient = OkHttpClient.Builder()
            .addInterceptor { chain ->
                val token = tokenProvider(context)
                val request = chain.request().newBuilder().apply {
                    if (token.isNotBlank()) header("Authorization", "Bearer $token")
                    // Header ini tidak berbahaya untuk host non-ngrok; dikirim selalu
                    // supaya domain ngrok kustom (yang tidak mengandung "ngrok") tetap
                    // bebas dari halaman peringatan ngrok.
                    header("ngrok-skip-browser-warning", "true")
                }.build()
                chain.proceed(request)
            }
            .addInterceptor(loggingInterceptor)
            .connectTimeout(10000, TimeUnit.MILLISECONDS)
            .readTimeout(15000, TimeUnit.MILLISECONDS)
            .build()

        val retrofit = Retrofit.Builder()
            .baseUrl(BuildConfig.BOOKPLAY_API_BASE_URL.trimEnd('/') + "/")
            .client(okHttpClient)
            .addConverterFactory(GsonConverterFactory.create())
            .build()

        return retrofit.create(BookPlayService::class.java)
    }
}