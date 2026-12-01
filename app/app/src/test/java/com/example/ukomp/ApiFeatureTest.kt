package com.example.ukomp

import com.example.ukomp.data.BookPlayService
import com.example.ukomp.data.model.ApiResponse
import com.example.ukomp.data.model.AuthResponse
import com.example.ukomp.data.model.AvailableRoomsResponse
import com.example.ukomp.data.model.BookingRequest
import com.example.ukomp.data.model.BookingResponse
import com.example.ukomp.data.model.BookingsResponse
import com.example.ukomp.data.model.BundlesResponse
import com.example.ukomp.data.model.FnbCategoriesResponse
import com.example.ukomp.data.model.OperatingHoursResponse
import com.example.ukomp.data.model.RoomCategoriesDetailResponse
import com.example.ukomp.data.model.RoomCategoryDetail
import com.example.ukomp.data.model.RegisterPendingResponse
import com.example.ukomp.data.model.RoomsResponse
import com.example.ukomp.data.model.TicketsResponse
import com.example.ukomp.data.model.TransactionsResponse
import com.google.gson.GsonBuilder
import okhttp3.OkHttpClient
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertTrue
import org.junit.BeforeClass
import org.junit.FixMethodOrder
import org.junit.Test
import org.junit.runner.RunWith
import org.junit.runners.JUnit4
import org.junit.runners.MethodSorters
import retrofit2.Response
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Locale
import java.util.UUID
import java.util.concurrent.TimeUnit

/**
 * Menjalankan alur fitur aplikasi langsung ke backend nyata memakai model & service
 * yang sama dengan aplikasi. Berjalan di JVM, jadi tidak butuh HP.
 *
 * Jalankan:
 *   adb reverse tcp:8000 tcp:8000
 *   ./gradlew :app:connectedDebugAndroidTest \
 *     -PBOOKPLAY_API_BASE_URL=http://localhost:8000/api/v1/ \
 *     -Pandroid.testInstrumentationRunnerArguments.class=com.example.ukomp.ApiFeatureTest
 */
@RunWith(JUnit4::class)
@FixMethodOrder(MethodSorters.NAME_ASCENDING)
class ApiFeatureTest {

    companion object {
        private const val EMAIL = "hp-test@playbook.local"
        private const val PASSWORD = "password123"

        private lateinit var api: BookPlayService
        private var token: String = ""
        private var roomId: Int = 0
        private var bookingId: Int = 0
        private var bookingCode: String = ""

        @BeforeClass
        @JvmStatic
        fun setUp() {
            val client = OkHttpClient.Builder()
                .connectTimeout(20, TimeUnit.SECONDS)
                .readTimeout(30, TimeUnit.SECONDS)
                .build()

            api = Retrofit.Builder()
                .baseUrl(BuildConfig.BOOKPLAY_API_BASE_URL)
                .client(client)
                .addConverterFactory(GsonConverterFactory.create(GsonBuilder().setLenient().create()))
                .build()
                .create(BookPlayService::class.java)
        }

        private fun <T> unwrap(response: Response<ApiResponse<T>>, label: String): T {
            assertTrue("$label: HTTP ${response.code()}", response.isSuccessful)
            val body = response.body()
            assertNotNull("$label: body kosong", body)
            assertNotNull("$label: error = ${body?.error} / ${body?.message}", body?.data)
            return body!!.data!!
        }

        private fun auth() = "Bearer $token"
    }

    @Test
    fun step01_login() {
        // Login pelanggan kini dua langkah: kata sandi (+captcha bila aktif) lalu OTP email.
        // Kode OTP dibaca dari log backend, jadi jalankan backend dengan MAIL_MAILER=log dan
        // TURNSTILE_SECRET_KEY kosong saat menjalankan uji E2E ini.
        val loginResponse = api.login(EMAIL, PASSWORD, "").execute()
        if (loginResponse.code() == 422 && loginResponse.body()?.error == "captcha_required") {
            throw AssertionError("Backend memakai captcha Turnstile. Kosongkan TURNSTILE_SECRET_KEY untuk menjalankan uji E2E ini.")
        }
        val pending: RegisterPendingResponse = unwrap(loginResponse, "login")
        assertEquals(EMAIL, pending.email ?: EMAIL)

        val parsed: AuthResponse = unwrap(api.verifyOtp(EMAIL, otpCodeFromBackendLog()).execute(), "verify-otp")
        token = parsed.token ?: ""
        assertTrue("login: token kosong", token.isNotBlank())
        assertEquals(EMAIL, parsed.user?.email)
    }

    /** Kode OTP terakhir untuk EMAIL, dibaca dari log backend (MAIL_MAILER=log). */
    private fun otpCodeFromBackendLog(): String {
        val log = listOf(
            java.io.File("../bookplay-backend/storage/logs/laravel.log"),
            java.io.File("../../bookplay-backend/storage/logs/laravel.log")
        ).firstOrNull { it.exists() }
            ?: throw AssertionError("Log backend tidak ditemukan. Jalankan backend dengan MAIL_MAILER=log.")

        return log.readLines().asReversed().firstNotNullOfOrNull { line ->
            Regex("Kode verifikasi masuk PlayBook: (\\d{6})").find(line)?.groupValues?.get(1)
        } ?: throw AssertionError("Kode OTP tidak ditemukan di log backend. Pastikan MAIL_MAILER=log.")
    }

    @Test
    fun step02_rooms_and_photos() {
        val rooms = unwrap(api.rooms(auth()).execute(), "rooms")
        assertTrue("rooms kosong", rooms.data.isNotEmpty())
        val withPhoto = rooms.data.firstOrNull { !it.cover_url.isNullOrBlank() }
        assertNotNull("tidak ada room dengan cover_url", withPhoto)
        roomId = withPhoto!!.id
        assertTrue("photos tidak terparsing", (withPhoto.photos?.size ?: 0) >= 1)
    }

    @Test
    fun step03_catalog() {
        val categories: RoomCategoriesDetailResponse = unwrap(api.roomCategories(auth()).execute(), "room-categories")
        assertTrue("kategori room kosong", categories.isNotEmpty())

        val detail: RoomCategoryDetail = unwrap(
            api.roomCategoryDetail(auth(), categories.first().id).execute(),
            "room-category detail"
        )
        assertNotNull("detail kategori kosong", detail)

        val fnb: FnbCategoriesResponse = unwrap(api.fnbCategories(auth()).execute(), "fnb")
        assertTrue("kategori F&B kosong", fnb.isNotEmpty())

        val bundles: BundlesResponse = unwrap(api.bundles(auth()).execute(), "bundles")
        assertTrue("bundles kosong", bundles.isNotEmpty())

        val hours: OperatingHoursResponse = unwrap(api.operatingHours(auth()).execute(), "operating-hours")
        assertTrue("jam operasional kosong", hours.isNotEmpty())
    }

    @Test
    fun step04_availability() {
        val date = SimpleDateFormat("yyyy-MM-dd", Locale.US).apply {
            val cal = Calendar.getInstance()
            cal.add(Calendar.DAY_OF_YEAR, 1)
        }.format(Calendar.getInstance().apply { add(Calendar.DAY_OF_YEAR, 1) }.time)

        val available: AvailableRoomsResponse = unwrap(
            api.availableRooms(auth(), date, "10:00", 2).execute(),
            "available rooms"
        )
        assertTrue("semua room penuh pada slot uji", available.isNotEmpty())
    }

    @Test
    fun step05_create_booking() {
        assertTrue("login gagal, token kosong", token.isNotBlank())
        val date = SimpleDateFormat("yyyy-MM-dd", Locale.US)
            .format(Calendar.getInstance().apply { add(Calendar.DAY_OF_YEAR, 2) }.time)

        var created: BookingResponse? = null
        var lastError = ""
        // coba beberapa slot supaya test tidak gagal hanya karena bentrok jadwal
        for (start in listOf("08:00", "10:00", "13:00", "16:00", "19:00")) {
            val endHour = start.substring(0, 2).toInt() + 2
            val body = BookingRequest(
                room_id = roomId,
                booking_date = date,
                start_time = start,
                end_time = String.format(Locale.US, "%02d:00", endHour),
                duration_hours = 2,
                payment_method = "cash_at_counter"
            )
            val response = api.storeBooking(auth(), UUID.randomUUID().toString(), body).execute()
            if (response.isSuccessful && response.body()?.data != null) {
                created = response.body()!!.data
                break
            }
            lastError = "HTTP ${response.code()} ${response.body()?.message ?: ""} ${response.body()?.error ?: ""}"
        }
        assertNotNull("booking gagal dibuat: $lastError", created)
        bookingId = created!!.id ?: 0
        bookingCode = created.booking_code
        assertTrue("booking id kosong", bookingId > 0)
        assertNotNull("booking tanpa data room", created.room)
    }

    @Test
    fun step06_booking_list_contains_photo() {
        val bookings: BookingsResponse = unwrap(api.bookings(auth()).execute(), "bookings")
        val found = bookings.data.firstOrNull { it.id == bookingId }
        assertNotNull("booking baru tidak muncul di daftar", found)
        assertNotNull("booking tanpa foto room", found!!.room?.cover_url)
    }

    @Test
    fun step07_transactions_and_tickets() {
        val transactions: TransactionsResponse = unwrap(api.transactions(auth()).execute(), "transactions")
        assertNotNull("transactions null", transactions.data)

        val tickets: TicketsResponse = unwrap(api.tickets(auth()).execute(), "tickets")
        assertNotNull("tickets null", tickets.data)
    }

    @Test
    fun step08_profile_and_logout() {
        val profile = api.profile(auth()).execute()
        assertTrue("profile HTTP ${profile.code()}", profile.isSuccessful)
        assertEquals(EMAIL, profile.body()?.data?.email)

        val logout = api.logout(auth()).execute()
        assertTrue("logout HTTP ${logout.code()}", logout.isSuccessful)

        val afterLogout = api.bookings(auth()).execute()
        assertTrue("token masih valid setelah logout (HTTP ${afterLogout.code()})", afterLogout.code() == 401)
    }
}
