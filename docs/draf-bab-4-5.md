# Draf BAB 4–5 (BookPlay)

Dokumen kerja, bukan naskah final. Isinya kerangka BAB 4 (implementasi) dan BAB 5
(pengujian) yang sudah diisi dengan bukti nyata dari repo, supaya penulisan laporan
tinggal merapikan kalimat. Rujukan bukti: `docs/tahap-pengerjaan.md`,
`docs/bukti-uji-negatif.md`, `docs/verifikasi-fitur-mobile.md`,
`docs/api-admin.md`, `docs/screenshots/`.

---

# BAB 4 — Implementasi

## 4.1 Gambaran umum sistem

BookPlay adalah satu backend Laravel yang melayani dua klien: aplikasi Android
(pelanggan dan admin dalam satu APK, role-based) dan web admin berbasis Blade.
Pembayaran memakai Midtrans Snap (sandbox), tiket memakai QR.

```mermaid
flowchart LR
  A[Android pelanggan<br/>Jetpack Compose] -->|REST /api/v1| B[Laravel API<br/>Sanctum token]
  C[Android admin<br/>ui/admin] -->|REST /api/v1/admin| B
  D[Web admin<br/>Blade + Tailwind] --> B
  B --> E[(MySQL)]
  B -->|Snap create| F[Midtrans]
  F -->|webhook SHA-512| B
  B -->|SMTP / log| G[Email OTP, struk, notifikasi]
```

**Satu sumber logika.** Aksi bisnis dipusatkan di service yang dipakai web dan API:
`DashboardSummary`, `BookingActions`, `TransactionActions`, `BundleActions`,
`FnbCategoryActions`, `OperatingHourActions`, `RoomPhotoActions`, `BranchActions`,
`ReportSummary`. Otorisasi memakai Policy yang sama (`BookingPolicy`, `RoomPolicy`,
`TicketPolicy`, `UserPolicy`, `BranchPolicy`, `ActivityLogPolicy`).

## 4.2 Stack

| Lapisan | Teknologi |
|---|---|
| Mobile | Kotlin, Jetpack Compose, Gradle KTS, CameraX 1.7 + ML Kit barcode |
| Backend | Laravel 13, PHP 8, MySQL, Sanctum, REST `/api/v1` |
| Web admin | Blade, Tailwind, design system sendiri |
| Pembayaran | Midtrans Snap + webhook bertanda tangan SHA-512 |
| Pengujian | PHPUnit (feature test), JUnit + `ApiFeatureTest` (JVM → backend nyata) |

## 4.3 Modul backend

- **Auth pelanggan** — registrasi + OTP email, login captcha Turnstile, login Google,
  lupa kata sandi (kode sekali pakai, token lama dicabut).
- **Auth admin** — `POST /api/admin/auth/login` → challenge TOTP →
  `POST /api/admin/auth/two-factor`, token ability `admin` dengan `branch_id`,
  recovery code sekali pakai, `logout`/`logout-all`.
- **Katalog** — room + foto (cover/urutan), kategori + fasilitas, kategori & item F&B,
  bundling, jam operasional.
- **Booking & pembayaran** — ketersediaan slot, idempotency key, reschedule, batal,
  struk, webhook.
- **Operasional** — tiket QR, check-in/out, izin scan tiket belum lunas, auto check-out
  terjadwal, log aktivitas.
- **Multi-cabang** — `branches` + pivot, `BranchContext` untuk scope query, branch
  switcher super admin, staf per cabang.

Total route admin API: **79**.

## 4.4 Aplikasi Android admin

Aplikasi pelanggan tetap di `MainActivity.kt`; seluruh kode admin dipisah:

```
data/admin/   AdminApiClient, AdminApi, Admin*Repository, AdminModels, AdminSessionStore
ui/admin/     AdminApp, AdminLoginScreen, AdminShell, dan 15 layar operasional
```

Aturan yang dipegang: token admin disimpan terpisah dari token pelanggan, `AdminApiClient`
memakai interceptor challenge token hanya untuk endpoint `auth/two-factor|recovery|setup`,
dan tidak ada baris admin yang ditambahkan ke `MainActivity.kt`.

## 4.5 Catatan implementasi penting

| Masalah | Penyebab | Perbaikan |
|---|---|---|
| Verifikasi TOTP selalu 401 | token challenge tidak pernah dikirim | `AdminSessionStore.challengeToken()` + interceptor khusus 3 endpoint auth |
| Login admin gagal `Unknown column branch_id` | migrasi belum dijalankan | migrasi `add_branch_id_to_personal_access_tokens` |
| `DELETE /admin/room-categories/{id}` 500 | route menunjuk method yang belum ada | method ditulis ulang + nonaktifkan, tes regresi |
| `price_per_hour` kategori tidak tersimpan | field tidak ada di FormRequest web & API | ditambahkan di kedua jalur |
| `POST /admin/bundles` mengabaikan `fnb_items` | sinkronisasi hanya di web | `BundleActions` dipakai web + API |
| Item F&B menolak `category_id` | API hanya menerima `fnb_category_id` | dua nama diterima, tes kontrak |
| Hari operasional tampil kosong di Android | `day_names` terserialisasi sebagai array | `array_values` + model `List<String>` |
| Waktu tersimpan gagal validasi | API mengembalikan `HH:mm:ss` | normalisasi `H:i` di server + klien |
| Pencarian Pengguna tidak menyaring | `GET /admin/users` mengabaikan `?q=` | filter `name`/`email` LIKE untuk `q` dan `search` |
| Kapasitas okupansi negatif (`0/-1284 jam`) | `Carbon::diffInMinutes` bertanda di Carbon 3 | hitung buka→tutup, +24 jam bila lewat tengah malam, tes regresi |
| Back sistem keluar aplikasi dari layar admin | tombol kembali berada di area gulir | `BackHandler` di `AdminShell` + 10 layar admin |

---

# BAB 5 — Pengujian

## 5.1 Metode

1. **Feature test backend** — PHPUnit, database MySQL/`RefreshDatabase`, memakai route,
   middleware, Policy, dan FormRequest produksi.
2. **Uji negatif** — 8 skenario wajib dari rencana pengujian.
3. **Uji lapisan data Android** — `ApiFeatureTest` menembak backend nyata dari JVM dengan
   model & service Retrofit yang sama dengan aplikasi (8 langkah).
4. **Uji perangkat** — Xiaomi M2103K19PG (Android 11), build debug, `adb reverse` +
   `localhost:8000` (web: `run-all.bat`).

## 5.2 Hasil ringkas

| Pengujian | Hasil |
|---|---|
| Suite backend penuh | **515 tes lulus / 2.505 asersi** (34,3 detik) |
| 8 uji negatif (subset) | **8 lulus / 27 asersi** |
| Regresi web admin (6 berkas) | **30 lulus / 185 asersi** |
| Uji lapisan data Android | **21 lulus / 0 gagal** |
| Build | `./gradlew :app:assembleDebug` sukses |

## 5.3 Tabel 8 uji negatif

| # | Skenario | Status code | Tes |
|---|---|---|---|
| 1 | Admin login di jalur customer | 422 `admin_requires_console` | `AdminAuthApiTest` |
| 2 | Token admin tanpa enrollment 2FA | 403 | `AdminAuthApiTest` |
| 3 | Admin cabang A buka booking cabang B | 403 | `AdminBookingApiTest` |
| 4 | Endpoint cabang B dengan ID tebakan | 403 (bukan 404) | `AdminScopeApiTest`, `AdminCheckInApiTest` |
| 5 | Customer memanggil `/api/admin/*` | 403 | `AdminScopeApiTest`, `AdminCheckInApiTest` |
| 6 | Token setelah logout | 401 | `AdminAuthApiTest` |
| 7 | Tiket check-in dua kali | 422 | `AdminCheckInApiTest` |
| 8 | Tiket belum lunas tanpa izin | 422, lolos setelah `allow-scan` | `AdminCheckInApiTest` |

## 5.4 Cakupan perangkat

| Alur | Bukti |
|---|---|
| Login admin + TOTP | `verifikasi-fitur-mobile.md` 4l |
| Scan + check-in (input manual) | 4c, 4l |
| Dashboard, Booking, Tiket, Transaksi | 4g |
| Ruangan + foto kamera/galeri + cover | 4h |
| Kategori ruangan + fasilitas, F&B, Bundling | 4i–4k |
| Jam operasional, Pengguna (reset 2FA, hapus), Cabang, branch switcher | 4m–4o |
| Tangkapan layar 15 layar | `docs/screenshots/admin/` |

## 5.5 Temuan pengujian

1. **Kapasitas okupansi negatif** — ditemukan dari layar Laporan (`0/-1284 jam`),
   diperbaiki di `ReportSummary` + tes regresi.
2. **Pencarian Pengguna tidak berfungsi** — ditemukan saat uji perangkat, diperbaiki di
   `Api\AdminController@users` + tes diperkuat (`assertFalse` untuk akun tak cocok).
3. **Back sistem menutup aplikasi** — ditemukan saat otomasi tangkapan layar; diperbaiki
   dengan `BackHandler` per layar.
4. **Pola penomoran gerbang** — dokumen rencana dan `api-admin.md` sempat berbeda;
   disamakan lewat Change Control (2026-12-03).

## 5.6 Batasan yang diakui

- Notifikasi masih lokal; FCM belum.
- Realtime dashboard belum aktif (`BROADCAST_CONNECTION=log`).
- Midtrans baru sandbox; pembayaran uang nyata belum diuji.
- Decode QR lewat kamera belum diuji dengan QR tercetak; input manual sudah.
- Device matrix baru satu perangkat fisik.
- Katalog Android dimuat penuh (belum paginasi); aman untuk 2 cabang.
- Email OTP/struk bergantung SMTP; saat dev dibaca dari `storage/logs/laravel.log`.

## 5.7 Belum dikerjakan

Lihat `docs/sisa-pekerjaan.md` — ringkasnya: device matrix 2 HP + emulator, QR fisik,
kamera cahaya redup, verifikasi perangkat `BackHandler`, commit/rilis APK final,
video demo 60 detik, dan BAB final.
