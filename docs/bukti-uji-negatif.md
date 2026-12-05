# Bukti 8 uji negatif (G6)

Dijalankan **2026-12-04** pada `bookplay-backend` (MySQL dev). Semua tes memakai
middleware dan Policy yang sama dengan web (`admin.2fa`, `api.branch.scope`,
`BranchContext`, `BookingPolicy`, `RoomPolicy`, `TicketPolicy`, `UserPolicy`,
`BranchPolicy`), sesuai A1/A2/A6.

## Perintah

```bash
cd bookplay-backend
php artisan test \
  tests/Feature/Api/AdminAuthApiTest.php \
  tests/Feature/Api/AdminScopeApiTest.php \
  tests/Feature/Api/AdminCheckInApiTest.php \
  tests/Feature/Api/AdminBookingApiTest.php \
  --filter="customer_account_is_rejected_on_admin_login|\
admin_token_without_enrollment_is_blocked|\
admin_cannot_open_booking_from_other_branch|\
admin_cannot_update_room_from_other_branch|\
customer_token_is_rejected_on_catalog_endpoints|\
logout_revokes_only_the_current_token|\
ticket_cannot_be_checked_in_twice|\
unpaid_booking_is_rejected_unless_admin_allows_scan"
```

Hasil: **8 lulus / 27 asersi** (1,78 detik).

## Pemetaan 8 poin wajib → tes

| # | Poin wajib (rencana §7) | Tes | Hasil |
|---|---|---|---|
| 1 | Akun admin ditolak di `POST /api/auth/login` customer → `admin_requires_console` | `AdminAuthApiTest::test_customer_account_is_rejected_on_admin_login` | ✅ |
| 2 | Admin tanpa TOTP ditolak di seluruh `/api/admin/*` | `AdminAuthApiTest::test_admin_token_without_enrollment_is_blocked` (+ `test_pending_token_cannot_open_admin_endpoints` di suite penuh) | ✅ 403 |
| 3 | Admin cabang A membuka booking cabang B → 403 | `AdminBookingApiTest::test_admin_cannot_open_booking_from_other_branch` | ✅ 403 |
| 4 | Admin cabang A memanggil endpoint cabang B dengan ID tebakan → 403, bukan 404 | `AdminScopeApiTest::test_admin_cannot_update_room_from_other_branch` (+ `test_admin_cannot_update_operating_hours_from_other_branch`, `AdminCheckInApiTest::test_check_in_rejects_booking_from_other_branch`) | ✅ 403 |
| 5 | Customer memanggil `/api/admin/*` → 403 | `AdminScopeApiTest::test_customer_token_is_rejected_on_catalog_endpoints` (+ `AdminCheckInApiTest::test_customer_token_cannot_scan`) | ✅ 403 |
| 6 | Token admin yang sudah logout → 401 | `AdminAuthApiTest::test_logout_revokes_only_the_current_token` | ✅ 401 |
| 7 | Tiket yang sudah check-in dipindai ulang → ditolak | `AdminCheckInApiTest::test_ticket_cannot_be_checked_in_twice` | ✅ 422 |
| 8 | Tiket belum lunas dipindai tanpa izin → ditolak | `AdminCheckInApiTest::test_unpaid_booking_is_rejected_unless_admin_allows_scan` | ✅ 422 → lolos setelah `allow-scan` |

## Regresi web admin (A2)

Perintah:

```bash
php artisan test tests/Feature/AdminDashboardTest.php \
  tests/Feature/AdminBookingManagementTest.php \
  tests/Feature/AdminCheckInTest.php \
  tests/Feature/AdminTransactionStatusTest.php \
  tests/Feature/AdminPagesSmokeTest.php \
  tests/Feature/Api/AdminReportApiTest.php
```

Hasil: **30 lulus / 185 asersi** (19 tes G3 + 11 tes halaman/laporan).

Satu tes regresi baru ditambahkan bersamaan: `AdminReportApiTest::test_occupancy_capacity_is_positive_and_rate_is_sane`
(kapasitas okupansi tidak boleh negatif — lihat Tahap 8.10 di `docs/tahap-pengerjaan.md`).

Mencakup 5 alur utama web: dashboard, booking (ubah status, pembayaran, batal,
kirim struk), check-in/scan, transaksi (ubah status), dan laporan (ringkasan +
export CSV/PDF).

**Catatan cakupan:** pengujian ini otomatis (HTTP + view). Klik manual di browser
pada mesin demo tetap disarankan sebelum sidang sebagai bukti tambahan, dan
tangkapan layar browser belum disimpan.

## Suite penuh

```bash
php artisan test
```

Hasil: **507 lulus / 2.467 asersi**.

## Uji lapisan data Android (A7)

`ApiFeatureTest` menembak backend nyata dari JVM. **Captcha harus nonaktif** dan email
harus ditulis ke log, jadi backend uji dijalankan terpisah:

```bash
cd bookplay-backend
TURNSTILE_SECRET_KEY= MAIL_MAILER=log QUEUE_CONNECTION=sync \
  php artisan serve --port=8010

# app/local.properties sementara diarahkan ke 127.0.0.1:8010 (gitignored, dipulihkan setelah uji)
cd ../app
./gradlew :app:testDebugUnitTest -PBOOKPLAY_API_BASE_URL=http://127.0.0.1:8010/api/v1/
```

Hasil: **21 tes lulus, 0 gagal** (termasuk 8 langkah `ApiFeatureTest`: login → OTP →
rooms+foto → katalog → ketersediaan → buat booking → daftar booking+foto → transaksi/tiket
→ profil+logout).

Susunan 21 tes: **13 unit murni** (`BundleTimeSlotTest` 3, `PersonNameValidationTest` 4,
`RoomImageCacheTest` 4, `TicketStatusMergeTest` 1, `ExampleUnitTest` 1) + **8 langkah
`ApiFeatureTest`** yang memanggil API sungguhan. Tanpa backend hidup, 8 langkah itu gagal
(`AssertionError` di `ApiFeatureTest`), jadi hasil “21 lulus” hanya sah bila langkah
“Perintah” di atas diikuti. `ExampleInstrumentedTest` di `androidTest/` terpisah dan butuh
perangkat (`connectedDebugAndroidTest`), tidak dihitung dalam 21.

Catatan: dengan `TURNSTILE_SECRET_KEY` terisi (seperti server dev saat ini), `step01_login`
gagal `422 captcha_required` — ini disengaja oleh keamanan, bukan bug. Karena
`local.properties` menang atas `-P`, arahkan file itu ke server uji lalu pulihkan.
