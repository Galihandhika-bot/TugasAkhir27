package com.example.ukomp

import android.os.Bundle
import android.util.Log
import androidx.activity.viewModels
import androidx.lifecycle.lifecycleScope
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Locale

/**
 * Debug-only self check: menjalankan alur fitur aplikasi lewat ViewModel yang sama
 * dengan UI, lalu menulis hasilnya ke logcat dengan tag SELFCHECK.
 *
 * Jalankan:
 *   adb shell am start -n com.example.ukomp/.SelfCheckActivity
 *   adb logcat -s SELFCHECK
 *
 * Tidak membuka UI, jadi tetap bisa dipakai walau layar HP terkunci.
 */
class SelfCheckActivity : androidx.activity.ComponentActivity() {

    private val tag = "SELFCHECK"
    private val vm: BookPlayViewModel by viewModels()
    private val results = StringBuilder()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        lifecycleScope.launch { runChecks() }
    }

    private fun log(line: String) {
        results.append(line).append('\n')
        Log.i(tag, line)
    }

    private suspend fun await(timeoutMs: Long = 15_000, label: String, predicate: () -> Boolean): Boolean {
        val start = System.currentTimeMillis()
        while (System.currentTimeMillis() - start < timeoutMs) {
            if (predicate()) return true
            delay(150)
        }
        log("FAIL $label (timeout ${timeoutMs}ms)")
        return false
    }

    private suspend fun runChecks() {
        log("start url=${BuildConfig.BOOKPLAY_API_BASE_URL}")
        var pass = 0
        var fail = 0

        fun check(ok: Boolean, label: String, detail: String = "") {
            if (ok) { pass++; log("PASS $label") } else { fail++; log("FAIL $label $detail") }
        }

        // 1. Login (captcha dikosongkan: SelfCheck butuh backend tanpa Turnstile)
        vm.authenticate("hp-test@playbook.local", "password123", "", false, "") { ok, error ->
            if (!ok) log("login callback error=$error")
        }
        check(await(label = "login") { vm.state.value.loggedIn }, "login")

        // 2. Muat data server
        vm.refreshServerData()
        val loaded = await(timeoutMs = 30_000, label = "refreshServerData") {
            val st = vm.state.value
            st.rooms.isNotEmpty() && !st.loading && !st.refreshing && st.syncStatus != "syncing"
        }
        check(loaded, "muat room/katalog", "rooms=${vm.state.value.rooms.size}")
        check(vm.state.value.menuItems.isNotEmpty(), "katalog F&B", "items=${vm.state.value.menuItems.size}")
        check(vm.state.value.bundles.isNotEmpty(), "bundles", "n=${vm.state.value.bundles.size}")
        check(vm.state.value.operatingHours.isNotEmpty(), "jam operasional", "n=${vm.state.value.operatingHours.size}")

        val room = vm.state.value.rooms.firstOrNull { it.photos.isNotEmpty() } ?: vm.state.value.rooms.firstOrNull()
        if (room == null) {
            log("FAIL tidak ada room, berhenti")
            finishWith(pass, fail)
            return
        }
        check(room.photos.isNotEmpty(), "foto room dari API", "n=${room.photos.size} roomsWithPhotos=${vm.state.value.rooms.count { it.photos.isNotEmpty() }}/${vm.state.value.rooms.size}")

        // 3. Kategori room + detail room (fitur galeri foto)
        vm.loadRoomCategories()
        await(label = "loadRoomCategories") { vm.state.value.roomCategories.isNotEmpty() }
        val category = vm.state.value.roomCategories.firstOrNull { it.name.equals(room.type, true) }
        if (category != null) {
            vm.loadRoomDetail(category.id)
            check(
                await(label = "loadRoomDetail") {
                    vm.state.value.roomCategoryDetail != null || vm.state.value.roomDetailError.isNotBlank()
                },
                "detail kategori room",
                vm.state.value.roomDetailError
            )
        }

        // 4. Pilih jadwal
        vm.setRoom(room)
        // Format tanggal yang dipakai layar Booking (bukan ISO) supaya validasi ViewModel lolos.
        val date = SimpleDateFormat("dd MMMM yyyy", Locale("id", "ID"))
            .format(Calendar.getInstance().apply { add(Calendar.DAY_OF_YEAR, 3) }.time)
        vm.setDate(date)
        val timeOk = vm.setTime("19:00")
        if (!timeOk) vm.setTime("10:00")
        vm.setDuration(2)
        check(vm.state.value.selectedRoomId == room.id, "pilih room")
        check(vm.state.value.duration == 2, "atur durasi")

        vm.refreshAvailability()
        check(await(label = "refreshAvailability") { vm.state.value.loading.not() }, "cek ketersediaan")

        // 5. Buat booking
        var bookingOk = false
        var bookingMsg = ""
        vm.createBooking("cash_at_counter") { ok, message, id -> bookingOk = ok; bookingMsg = "ok=$ok msg=$message id=$id" }
        check(await(timeoutMs = 30_000, label = "createBooking") { bookingOk }, "buat booking", "$bookingMsg | state=${vm.state.value.message}")
        log("debug bookings=${vm.state.value.bookings.size} userId=${vm.state.value.userId} sync=${vm.state.value.syncStatus} msg=${vm.state.value.message}")
        val created = vm.state.value.bookings.firstOrNull()
        check(created != null && !created.room.isNullOrBlank(), "booking tersimpan", "n=${vm.state.value.bookings.size}")

        // 6. Muat ulang data (transaksi & tiket)
        vm.refreshServerData()
        check(
            await(timeoutMs = 30_000, label = "refresh setelah booking") {
                val st = vm.state.value
                !st.loading && !st.refreshing && st.syncStatus != "syncing"
            },
            "muat transaksi & tiket"
        )
        check(vm.state.value.bookings.isNotEmpty(), "daftar booking/transaksi", "n=${vm.state.value.bookings.size}")
        check(vm.state.value.syncStatus != "error", "status sinkron", vm.state.value.syncStatus)

        // 6b. Alur bundle + F&B: pilih paket & item, lalu booking dengan keduanya
        val bundle = vm.state.value.bundles.firstOrNull { it.price > 0 }
        val menu = vm.state.value.menuItems.firstOrNull()
        if (bundle != null && menu != null) {
            vm.chooseBundle(bundle.name)
            vm.addMenu(menu.id)
            vm.addMenu(menu.id)
            check(vm.state.value.selectedBundle == bundle.name, "pilih bundling")
            check(vm.state.value.cart[menu.id] == 2, "tambah item F&B", "cart=${vm.state.value.cart}")

            var bundleBookingOk = false
            var bundleBookingMsg = ""
            var bundleBookingId = 0
            vm.createBooking("cash_at_counter") { ok, message, id ->
                bundleBookingOk = ok; bundleBookingMsg = message; bundleBookingId = id ?: 0
            }
            check(await(timeoutMs = 30_000, label = "booking bundle+F&B") { bundleBookingOk }, "booking dengan bundling & F&B", bundleBookingMsg)
            check(vm.state.value.cart.isEmpty() && vm.state.value.selectedBundle.isBlank(), "keranjang dibersihkan setelah booking")
            check(bundleBookingId > 0, "id booking bundling", "id=$bundleBookingId")

            await(timeoutMs = 30_000, label = "refresh setelah booking bundling") {
                val st = vm.state.value
                !st.loading && !st.refreshing && st.syncStatus != "syncing"
            }
            val created = vm.state.value.bookings.firstOrNull { it.serverId == bundleBookingId }
            val expected = (created?.roomPrice ?: 0) * (created?.duration ?: 0) + (created?.foodTotal ?: 0) + (created?.bundlePrice ?: 0)
            check(
                created != null && created.total == expected && expected > 0,
                "total app = total server",
                "app=${created?.total} hitung=$expected bundle=${created?.bundlePrice} fnb=${created?.foodTotal}"
            )

            // 6c. Reschedule
            val newDate = SimpleDateFormat("yyyy-MM-dd", Locale.US)
                .format(Calendar.getInstance().apply { add(Calendar.DAY_OF_YEAR, 4) }.time)
            vm.rescheduleBooking(bundleBookingId, newDate, "20:00")
            check(
                await(timeoutMs = 25_000, label = "reschedule") { !vm.state.value.rescheduleLoading && vm.state.value.rescheduleMessage.isNotBlank() },
                "reschedule booking",
                vm.state.value.rescheduleMessage
            )
            check(vm.state.value.rescheduleMessage.contains("berhasil", true), "reschedule tersimpan", vm.state.value.rescheduleMessage)

            // 6d. Cancel
            vm.cancel(bundleBookingId)
            check(
                await(timeoutMs = 25_000, label = "cancel") {
                    vm.state.value.bookings.firstOrNull { it.serverId == bundleBookingId }?.bookingStatus == "cancelled"
                },
                "batalkan booking",
                vm.state.value.message
            )
        } else {
            log("SKIP alur bundle/F&B (data bundling atau menu kosong)")
        }

        // 6e. Validasi form lupa kata sandi (tanpa mengirim email)
        var resetInvalidEmail = false
        vm.requestPasswordReset("bukan-email") { ok, _ -> resetInvalidEmail = !ok }
        check(await(label = "validasi email reset") { resetInvalidEmail }, "lupa sandi: email tidak valid ditolak")

        var resetShortSecret = false
        vm.submitPasswordReset("hp-test@playbook.local", "123", "pendek") { ok, _ -> resetShortSecret = !ok }
        check(await(label = "validasi sandi baru") { resetShortSecret }, "lupa sandi: kode/sandi tidak valid ditolak")

        // 7. Simpan profil
        vm.saveProfile("HP Tester")
        check(await(label = "saveProfile") { vm.state.value.name == "HP Tester" }, "simpan profil", vm.state.value.message)

        // 8. Logout
        vm.logout()
        check(await(label = "logout") { !vm.state.value.loggedIn }, "logout")

        finishWith(pass, fail)
    }

    private fun finishWith(pass: Int, fail: Int) {
        Log.i(tag, "RESULT pass=$pass fail=$fail")
        Log.i(tag, "REPORT-BEGIN\n$results\nREPORT-END")
        finish()
    }
}
