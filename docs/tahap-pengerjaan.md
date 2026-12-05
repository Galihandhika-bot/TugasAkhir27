# Tahap Pengerjaan BookPlay

Dokumen ini menulis ulang seluruh tahap pengerjaan proyek dari awal sampai kondisi
sekarang, dalam satu urutan yang bisa dipakai langsung untuk menyusun BAB 4 laporan.
Setiap tahap berisi: tujuan, pekerjaan yang dilakukan, berkas utama, dan bukti yang bisa
ditunjukkan.

Sumber acuan: `PRD.md`, `docs/rencana-admin-mobile.md`, `docs/api-admin.md`,
`docs/api.md`, `docs/android.md`, `bookplay-backend/docs/setup.md`, serta riwayat git
(12 commit, 27 Nov – 3 Des 2026).

Status yang dipakai: **Selesai** (ada kode + bukti uji), **Sebagian** (jalan tapi ada
butir yang belum ditutup), **Belum** (belum dikerjakan).

---

## Tahap 0 — Fondasi proyek dan lingkungan

| | |
|---|---|
| Tujuan | Satu backend, satu APK, satu repositori yang bisa dijalankan siapa pun |
| Status | Selesai |

**Pekerjaan**

1. Menyusun struktur `app/` (Android), `bookplay-backend/` (Laravel + web admin), `docs/`.
2. Backend Laravel 13 dengan REST `/api/v1`, MySQL, auth Sanctum, scheduler auto check-out.
3. Skrip operasional: `run-all.bat` (tunnel + backend + build + install) dan
   `start-usb-tunnel.bat` (HP mengakses `localhost:8000` lewat `adb reverse`).
4. Dokumentasi hidup: `docs/README.md` (arsitektur), `docs/api.md` (kontrak pelanggan),
   `docs/android.md` (aplikasi Android), `bookplay-backend/docs/setup.md` (cara jalan).

**Bukti**: `git log` commit `42a9ef7 Initial commit`; aplikasi debug bisa login dan memuat
data dari backend yang sama dengan web admin.

---

## Tahap 1 — Katalog: room, kategori, fasilitas, F&B, bundling, jam operasional

| | |
|---|---|
| Tujuan | Data yang dijual (ruangan dan menu) bisa dikelola admin web dan dibaca aplikasi |
| Status | Selesai |

**Pekerjaan**

1. Model + migrasi: `Room`, `RoomCategory`, `RoomFacility`, `FnbCategory`, `FnbItem`,
   `Bundle`, `OperatingHour`.
2. CRUD web admin: `RoomController`, `RoomCategoryController`, `RoomFacilityController`,
   `FnbCategoryController`, `FnbItemController`, `BundleController`, `OperatingHourController`.
3. Endpoint baca pelanggan: `/rooms`, `/rooms/available`, `/room-categories`,
   `/fnb/categories`, `/bundles`, `/operating-hours`.
4. Foto room: unggah multipart, penyimpanan per room (`/storage/rooms/{id}/…`), penanda
   cover, urutan foto, dan `cover_url`/`photos[].url` relatif agar tetap benar walau
   `APP_URL` berbeda (`RoomPhotoUploader`, `RoomPhotoController`).
5. Pencegahan hapus data bertransaksi: room/kategori/item yang punya riwayat dinonaktifkan,
   bukan dihapus.

**Bukti**: `tests/Feature/AdminRoomCrudTest.php`, `AdminRoomPhotoTest.php`,
`AdminCatalogCrudTest.php`, `AdminFnbGroupingTest.php`, `AdminFnbBundleCrudTest.php`,
`OperatingHourUpdateTest.php`; cek manual foto room di `docs/verifikasi-fitur-mobile.md`
bagian 4e.

---

## Tahap 2 — Booking, ketersediaan, dan pembayaran Midtrans

| | |
|---|---|
| Tujuan | Pelanggan bisa memesan slot, membayar, dan statusnya konsisten di semua klien |
| Status | Selesai (sandbox) |

**Pekerjaan**

1. Ketersediaan slot per ruangan dan tanggal (bentrok jam, jumlah unit, hari tutup).
2. Pembuatan booking + item F&B + bundling dalam satu transaksi database, dengan
   `IdempotencyKey` agar request ganda tidak membuat booking ganda.
3. Pembayaran Midtrans Snap (`MidtransPaymentController@createSnap`) + webhook
   bertanda tangan SHA-512, pemetaan status `pending/paid/failed/expired/refunded`.
4. Reschedule dan pembatalan booking oleh pelanggan, dengan aturan waktu.
5. Struk/invoice (`InvoiceService`) dan notifikasi email.

**Bukti**: `tests/Feature/ApiIntegrationTest.php`, `ApiBundlePackageBookingTest.php`,
`BookingRescheduleTest.php`, `PaymentFinishPageTest.php`,
`AdminTransactionStatusTest.php`, `BookingReceiptTest.php`; alur diuji lewat
`BookPlayViewModel` (`SelfCheckActivity`, 29 langkah PASS).

---

## Tahap 3 — Tiket, check-in, dan penutupan sesi otomatis

| | |
|---|---|
| Tujuan | Satu tiket = satu kali masuk, dan sesi berakhir tanpa perlu admin menutup manual |
| Status | Selesai |

**Pekerjaan**

1. Tiket berisi QR (`BOOKPLAY:XXXX`), status `paid/unpaid`, `checked_in_at`,
   `checked_out_at`.
2. Check-in di web admin: cari kode (scan kamera atau ketik manual), tampilkan rincian,
   tolak tiket yang sudah terpakai, dan tolak booking belum lunas kecuali admin memberi
   izin (`allow-scan` / `revoke-scan`).
3. Check-out tiket dan auto check-out terjadwal untuk sesi yang jamnya habis
   (`AutoCheckOut`, middleware `RunAutoCheckOut`).
4. Log aktivitas untuk aksi sensitif (`scan.allow`, `checkin`, `checkout`, perubahan status).

**Bukti**: `tests/Feature/AdminCheckInTest.php`, `AdminCheckInBranchGateTest.php`,
`AdminScanPermissionTest.php`, `AdminTicketStageTest.php`, `AdminAutoCheckOutTest.php`,
`AutoCheckOutMiddlewareTest.php`, `ActivityLogTest.php`.

---

## Tahap 4 — Multi-cabang dan peran

| | |
|---|---|
| Tujuan | Admin hanya menyentuh cabangnya sendiri; super admin bisa lintas cabang |
| Status | Selesai |

**Pekerjaan**

1. Tabel `branches` + pivot `branch_admin`, kolom `branch_id` pada data operasional.
2. Peran `user`, `admin`, `super_admin`; cabang aktif disimpan pada sesi (web) dan pada
   token (API, `personal_access_tokens.branch_id`).
3. Satu sumber scope: `BranchContext::scope()` dan `BranchContext::scopeRelation()`,
   dipanggil di query, bukan disembunyikan di UI.
4. Policy per model (`BookingPolicy`, `RoomPolicy`, `TicketPolicy`, `UserPolicy`,
   `BranchPolicy`, dan lainnya) dengan aturan "cabang lain = 403, bukan 404".
5. Super admin mode "semua cabang" bersifat pantau saja; aksi tulis wajib memilih cabang.

**Bukti**: `tests/Feature/BranchScopingTest.php`, `SuperAdminBranchTest.php`,
`AdminAuthorizationTest.php`, `ApiBranchTest.php`, `AdminLoginBranchTest.php`.

---

## Tahap 5 — Keamanan akun pelanggan dan admin

| | |
|---|---|
| Tujuan | Akun tidak bisa diambil alih; admin wajib 2FA |
| Status | Selesai |

**Pekerjaan**

1. Registrasi dengan kode OTP email, verifikasi, kirim ulang, dan batas percobaan
   (`throttle:otp-send`, `throttle:otp-verify`).
2. Captcha Cloudflare Turnstile saat login (`TurnstileService`, `TurnstileCaptcha` di
   Android, widget `turnstile/widget.blade.php`).
3. Login Google untuk pelanggan, dan penolakan akun admin di jalur pelanggan
   (`admin_requires_console`).
4. Lupa kata sandi: kode sekali pakai, semua token lama dicabut.
5. Login admin dua langkah: kata sandi → TOTP Google Authenticator, dengan
   enrollment (`setup`), 8 kode pemulihan sekali pakai, dan prosedur reset 2FA.
6. Middleware `admin`, `admin.2fa`, dan `api.branch.scope` menjaga seluruh grup
   `/api/v1/admin/*`; token `two-factor:pending` tidak boleh membuka endpoint admin.

**Bukti**: `tests/Feature/OtpRegistrationTest.php`, `LoginOtpTest.php`,
`AuthLoginCaptchaTest.php`, `GoogleLoginOtpTest.php`, `ApiPasswordResetTest.php`,
`AdminTwoFactorLoginTest.php`, `AdminPasswordResetTest.php`,
`tests/Feature/Api/AdminAuthApiTest.php` (14 tes).

---

## Tahap 6 — Fondasi admin mobile (G1)

| | |
|---|---|
| Tujuan | Admin bisa login dari HP dan mendarat di shell admin tanpa menyentuh alur pelanggan |
| Status | Selesai |

**Pekerjaan**

1. Kontrak ditulis lebih dulu: `docs/rencana-admin-mobile.md` (lingkup, aturan arsitektur
   A1–A8, DoD, milestone, 8 uji negatif) dan `docs/api-admin.md` (38 route admin: payload,
   status code, aturan scope).
2. Backend: `Api\AdminAuthController` (`login`, `two-factor`, `recovery`, `setup`,
   `logout`, `logout-all`), `TotpService`, `TwoFactorRecoveryCode`, migrasi
   `branch_id` pada `personal_access_tokens`.
3. Android dipisah dari `MainActivity.kt` (4.359 baris): paket `data/admin/`
   (`AdminApiClient`, `AdminAuthApi`, `AdminAuthRepository`, `AdminModels`,
   `AdminSessionStore`) dan `ui/admin/` (`AdminApp`, `AdminLoginScreen`,
   `AdminViewModel`, `AdminShell`).
4. Token admin disimpan terpisah dari token pelanggan; tombol "Masuk sebagai admin" di
   layar login pelanggan membuka mode admin tanpa logout pelanggan.

**Bukti**: `tests/Feature/Api/AdminAuthApiTest.php`; login admin + TOTP berhasil di HP
fisik M2103K19PG.

---

## Tahap 7 — Scan dan check-in dari HP admin (G2) — pekerjaan terbaru

| | |
|---|---|
| Tujuan | Admin cabang bisa memindai QR tiket pelanggan langsung dari HP |
| Status | Selesai (input manual & aksi check-in teruji di HP; decode QR kamera menunggu QR fisik) |

**Pekerjaan backend**

1. Empat endpoint admin dipasang pada grup ber-middleware
   `auth:sanctum + admin + admin.2fa + api.branch.scope`:
   `POST /admin/check-in/lookup`, `POST /admin/bookings/{id}/check-in`,
   `POST /admin/bookings/{id}/allow-scan`, `POST /admin/bookings/{id}/revoke-scan`.
2. Route menunjuk ke `App\Http\Controllers\Admin\CheckInController` yang sama dengan web,
   sehingga aturan bisnis, Policy, dan pesan error tidak bercabang dua (A1 + A6).
3. `CheckInController@checkIn` memuat ulang booking (`refresh()`) sebelum menyusun respons,
   supaya status dan izin scan yang baru diubah ikut terkirim ke aplikasi.
4. `tests/Feature/Api/AdminCheckInApiTest.php` — 14 tes / 59 asersi: lookup sukses, kode
   tidak dikenal (404), validasi kosong (422), booking cabang lain (422), double check-in,
   booking belum lunas (tolak, lalu lolos dengan `allow_unpaid`), allow/revoke sebelum
   check-in, revoke setelah check-in (422), super admin "semua cabang" (422), super admin
   setelah memilih cabang, token pelanggan (403), tamu (401).

**Pekerjaan Android**

1. `data/admin/AdminApi.kt` + model `AdminCheckInBooking`/`AdminCheckInResponse`.
2. `AdminCheckInRepository` untuk lookup, check-in, allow/revoke; `AdminHttp.kt` dipakai
   bersama untuk pemanggilan dan pembacaan pesan error Laravel.
3. `AdminScanViewModel` (loading, hasil, pesan sukses, error, reset) dan `AdminScanScreen`
   (pratinjau kamera, input kode manual, kartu rincian booking, tombol aksi sesuai status).
4. `QrScanCamera` — CameraX 1.7.0 + ML Kit barcode 17.3.0, hanya format QR, satu frame
   dianalisis pada satu waktu, kode sama diabaikan 3 detik; izin kamera diminta sekali dan
   input manual tetap tersedia bila izin ditolak.
5. Tab Scan di `AdminShell` memakai layar nyata (bukan lagi placeholder); dependency
   ditambahkan di `app/build.gradle.kts`, izin `CAMERA` di `AndroidManifest.xml`.

**Bukti di perangkat (M2103K19PG, build debug, `localhost:8000`)**

| Uji | Hasil |
|---|---|
| Login admin + TOTP | Masuk ke `AdminShell` sebagai "galih andhika · Cabang 1" |
| Buka tab Scan | Dialog izin kamera muncul sekali, pratinjau kamera hidup |
| Lookup `BK-C5NQ6JTDWJ` (input manual) | Kartu rincian: pelanggan, ruangan, tanggal, jam, durasi, pembayaran, status |
| `POST /admin/bookings/162/check-in` | `200`, banner "Check-in berhasil.", status menjadi "Tiket sudah terpakai." |
| Tombol check-in setelah dipakai | Nonaktif |

**Dua bug yang ditemukan saat uji ini dan sudah ditutup**

1. Verifikasi TOTP selalu `401 Unauthenticated.` karena token challenge tidak pernah
   dikirim. Perbaikan: `AdminSessionStore.challengeToken()` (kunci terpisah) dan
   interceptor `AdminApiClient` memakai token itu hanya untuk
   `admin/auth/two-factor`, `admin/auth/recovery`, dan `admin/auth/setup`.
2. Login admin gagal `Unknown column 'branch_id'` karena migrasi belum dijalankan di
   database dev. Perbaikan: `php artisan migrate` (migrasi
   `2026_12_03_000000_add_branch_id_to_personal_access_tokens_table`).

---

## Tahap 8 — Rencana lanjutan (G3–G7)

G3 sudah berjalan; bagian yang selesai dicatat di Tahap 8.1.

| Gerbang | Isi | Status |
|---|---|---|
| G3 | Dashboard, Booking, Tiket, Transaksi | Selesai |
| G4 | Ruangan + foto, Kategori ruangan + fasilitas, Kategori F&B, Item F&B, Bundling | Belum |
| G5 | Jam operasional, Pengguna, Log aktivitas, Laporan + export CSV/PDF, Cabang, Staf, branch switcher super admin | Belum |
| G6 | 8 uji negatif, regresi web admin, device matrix | Belum |
| G7 | APK final + cadangan, video demo 60 detik, latihan 3× | Belum |

Koreksi catatan: saat diperiksa ulang, `Api\AdminController` ternyata **sudah** memanggil
`Gate::authorize` pada semua methodnya. Yang belum ada adalah scope cabang pada query list
dan pengisian `branch_id` saat membuat data baru — keduanya ditutup pada G3 bagian 1
(lihat Tahap 8.1).

---

## Tahap 8.1 — G3 bagian 1: Dashboard (2026-12-03)

| | |
|---|---|
| Tujuan | Angka ringkasan di HP sama persis dengan web admin |
| Status | Selesai (dashboard). Booking, Tiket, Transaksi menyusul |

**Backend**

1. `App\Services\DashboardSummary` — satu tempat menghitung KPI (revenue, booking,
   pending, room terpakai, room aktif, delta harian) dan ringkasan per cabang.
   Dipakai `Admin\DashboardController` (web) **dan** API, jadi angka tidak bercabang dua.
2. `GET /api/v1/admin/dashboard/summary` (`Api\AdminController@dashboardSummary`) dengan
   `?date=YYYY-MM-DD` dan `?branch_id=` (khusus super admin).
3. `SetApiActiveBranch` kini menghormati `branch_id` dari request **hanya untuk super admin**
   (`0` = semua cabang, id tak dikenal → 422). Admin cabang selalu memakai cabang dari token.
4. Penutupan celah scope: list room/F&B item/bundle/jam operasional/booking ter-scope
   `BranchContext`; pembuatan room/F&B item/bundle mengisi `branch_id` dari konteks;
   endpoint tulis menolak super admin mode semua cabang dengan 422.
5. `tests/Feature/Api/AdminDashboardApiTest.php` (9 tes) + `AdminScopeApiTest.php` (10 tes).

**Android**

1. `AdminApi.dashboardSummary`, model `AdminDashboardData`/`AdminDashboardToday`/
   `AdminBranchStat`, `AdminDashboardRepository`, `AdminDashboardViewModel`.
2. `AdminDashboardScreen` — identitas cabang, 4 kartu KPI (booking, pendapatan, belum bayar,
   room terpakai), daftar per cabang untuk super admin, tombol muat ulang, state loading/
   error/sukses.
3. Tab Dashboard di `AdminShell` tidak lagi placeholder.

**Bukti**

- `php artisan test` → **326 tes hijau / 1.639 asersi** (13 tes baru).
- `./gradlew assembleDebug` sukses.
- HP M2103K19PG: tab Dashboard menampilkan *Booking hari ini 5 · Pendapatan Rp0 ·
  Belum bayar 25 · Room terpakai 0/3* untuk *PlayBook Gedangan · PSB-GDG* (sesuai data dev).

---

## Tahap 8.2 — G3 bagian 2: Booking, Tiket, Transaksi (2026-12-03)

| | |
|---|---|
| Tujuan | Alur operasional harian lengkap dari HP |
| Status | Selesai — G3 tuntas |

**Backend (satu sumber perilaku dengan web)**

1. `App\Services\BookingActions` — ubah status, tandai pembayaran (booking jadi
   confirmed + tiket paid), batalkan, kirim ulang struk, plus broadcast. Web
   `BookingController` dan API memakai service yang sama.
2. `App\Services\TransactionActions` — filter daftar transaksi dan `reconcile`
   (paid → booking confirmed, tiket paid, activity log, broadcast, email cabang).
   Web `TransactionController` dirampingkan memakai service ini.
3. Endpoint baru: `GET/POST admin/bookings` (detail, status, payment, cancel,
   resend-receipt), `GET admin/tickets` + detail + `check-out` (reuse controller web),
   `GET admin/transactions` + detail + `PATCH status`.
4. Payload daftar/detail seragam `data.data` (paginasi Laravel), tiap baris memuat
   relasi booking/room/branch/transaction/ticket dan penanda `can_cancel`,
   `can_check_out`, `amount_matches`.
5. Tes: `AdminBookingApiTest` (9), `AdminTicketApiTest` (9),
   `AdminTransactionApiTest` (8) — scope cabang, filter, aksi, efek samping,
   uji negatif 403/401/422.

**Android**

1. `AdminBookingsScreen` + `AdminBookingsViewModel`: daftar + filter status +
   pencarian halaman + panel detail dengan aksi konfirmasi/selesaikan, tandai lunas,
   kirim ulang struk, dan batalkan (dialog konfirmasi).
2. `AdminTicketsScreen` + `AdminTicketsViewModel`: tahap ready/playing/done,
   detail tiket, check-out dengan konfirmasi.
3. `AdminTransactionsScreen` + `AdminTransactionsViewModel`: daftar + filter status
   pembayaran, detail, dan dialog ubah status/metode.
4. Akses Transaksi lewat tab **Lainnya → Transaksi**; tab Dashboard/Scan/Booking/Tiket
   tetap lima tab bawah sesuai rencana.

**Bukti di perangkat (M2103K19PG)**

| Aksi | Hasil |
|---|---|
| Booking → filter Menunggu → detail BK-C1UYLOYHNP → Konfirmasi | `PATCH …/status` 200, notice "Status booking diperbarui.", tombol berubah jadi "Selesaikan booking", DB `confirmed` |
| Tiket → Sedang main → detail → Check-out | `POST …/check-out` 200, DB `checked_out_at` terisi |
| Lainnya → Transaksi → Belum dibayar → detail → Lunas + Simpan | `PATCH …/transactions/164/status` 200, DB transaksi `paid`, booking `confirmed`, tiket `paid`, notice "Status pembayaran diperbarui." |

Gerbang global: `php artisan test` **352 tes hijau / 1.801 asersi**,
`./gradlew assembleDebug` sukses, web admin tidak regresi.

---

## Tahap 8.3 — G4 bagian 1: Ruangan + foto (2026-12-03)

| | |
|---|---|
| Tujuan | Katalog room bisa dikelola utuh dari HP, termasuk foto dari kamera |
| Status | Selesai untuk menu Ruangan; 4 menu katalog lain menyusul |

**Backend**

1. `GET /admin/rooms/{room}` — detail room (sebelumnya hanya list), dipakai form ubah.
2. Endpoint foto: unggah multipart `photos[]`, jadikan cover, geser urutan, hapus
   (`Api\AdminController`), memakai `RoomPhotoUploader` (sama dengan web).
3. `App\Services\RoomPhotoActions` — cover/geser/hapus dipakai web `RoomPhotoController`
   **dan** API, termasuk aturan "cover otomatis pindah" saat foto cover dihapus.
4. Validasi unggah identik dengan web: `mimes:jpg,jpeg,png,webp`, batas ukuran dan
   jumlah dari `config/room_photos.php` (pesan Bahasa Indonesia).
5. Tes: `AdminRoomApiTest` (8) + `AdminRoomPhotoApiTest` (8) — scope cabang, validasi,
   efek samping hapus, 403/404/401, super admin mode semua cabang.

**Android**

1. `AdminRoomRepository` (CRUD + multipart dari `Uri`, menyalin ke cache dulu),
   `AdminRoomsViewModel`, `AdminRoomsScreen`.
2. Form room: nama, kategori (chip), harga/jam, jumlah unit, status, toggle tutup room.
3. Foto: unggah dari **galeri** (photo picker multi) atau **kamera** (`FileProvider`
   `cache/camera`), tombol cover, geser ↑/↓, hapus (dengan konfirmasi).
4. Hapus room memakai dialog konfirmasi; room beriwayat otomatis dinonaktifkan server.
5. Menu diakses dari tab **Lainnya → Ruangan**.

**Bukti di perangkat (M2103K19PG)**

| Aksi | Hasil |
|---|---|
| Lainnya → Ruangan | "3 room", kartu memuat cover, harga, unit, status, jumlah foto |
| Buka room DELUXE (#12) → ubah harga 18000 → 19000 → Simpan | `PUT /admin/rooms/12` 200; DB `price_per_hour = 19000` |
| Kamera → ambil foto → Selesai | `POST /admin/rooms/12/photos` **201**, "1 foto berhasil diunggah.", foto muncul di daftar |
| Cover pada foto baru | `POST …/photos/18/cover` 200; DB foto 18 `is_cover = true`, foto 12 `false` |
| Hapus foto 18 | `DELETE …/photos/18` 200; DB tersisa 1 foto dan cover kembali ke foto 12 |

Gerbang: `php artisan test` **368 tes hijau / 1.884 asersi**, `assembleDebug` sukses.

---

## Tahap 8.4 — G4 bagian 2: Kategori ruangan + fasilitas (2026-12-03)

| | |
|---|---|
| Tujuan | Kategori ruangan dan daftar fasilitasnya bisa dikelola dari HP, sama dengan web |
| Status | Selesai; sisa G4: kategori F&B, item F&B, bundling |

**Bug yang ditemukan & diperbaiki**

1. `DELETE /admin/room-categories/{id}` menunjuk method `deleteRoomCategory` yang **belum ada**
   (route ada, method tidak) → `500`. Sekarang method ditulis ulang mengikuti web:
   kategori **dinonaktifkan**, pesan menyebut jumlah room & bundling yang tetap memakainya.
2. `price_per_hour` kategori **tidak pernah tersimpan** — tidak ada di aturan validasi
   `StoreRoomCategoryRequest`/`UpdateRoomCategoryRequest` (web) maupun validasi API, padahal
   form web punya field "Harga per jam". Sekarang ditambahkan di kedua request + API, dengan
   tes regresi di web (`AdminRoomCategoryTest`) dan API.

**Backend**

1. `Api\AdminController`: `roomCategories`, `storeRoomCategory`, `updateRoomCategory`,
   `deleteRoomCategory`, `roomFacilities`, `storeRoomFacility`, `updateRoomFacility`,
   `deleteRoomFacility`, `reorderRoomFacilities`.
2. Aturan: fasilitas baru `sort_order = max + 1`; `reorder` memakai `{ "order": [id,…] }`
   (array kosong → `422`); fasilitas milik kategori lain → `404`; kategori global, tidak
   terikat cabang.
3. Tes: `AdminRoomCategoryApiTest` (10) — list + counts, create/update (termasuk harga),
   nama duplikat 422, hapus = nonaktif, fasilitas urut & tambah, ubah/reorder/hapus,
   404 lintas kategori, customer 403, guest 401.

**Android**

1. `AdminRoomCategoryRepository` — CRUD kategori + CRUD fasilitas + reorder.
2. `AdminRoomCategoriesViewModel` + `AdminRoomCategoriesScreen` — daftar kategori (harga,
   jumlah room/bundling/fasilitas, ringkasan TV/PS/stik/privasi), editor lengkap, panel
   fasilitas di dalam editor (tambah, ubah, geser ↑/↓, hapus, toggle tampil).
3. Menu baru **Lainnya → Kategori ruangan**.

**Bukti di perangkat (M2103K19PG)**

| Aksi | Hasil |
|---|---|
| Lainnya → Kategori ruangan | "3 kategori" dengan harga, hitungan room/bundling/fasilitas, ringkasan atribut |
| Buka DELUXE (#5) → ubah harga 16000 → 17500 → Simpan | `PUT /admin/room-categories/5` 200; DB `price_per_hour = 17500` (dikembalikan ke 16000 setelah uji) |
| Fasilitas tampil 7 item berurutan | `GET …/5/facilities` 200, urutan sesuai `sort_order` |
| Tambah "Kipas Angin" | `POST …/5/facilities` 201 → DB id 24, `sort_order = 7` |
| Geser ↑ | `POST …/facilities/reorder` 200 → DB `sort_order` 6, Shared Area 7 |
| Ubah keterangan → "Angin sepoi" | `PUT …/facilities/24` 200 → DB keterangan berubah |
| Hapus fasilitas | `DELETE …/facilities/24` 200 → DB tersisa 6 fasilitas (data pulih) |

Catatan: tombol di bawah layar baru bisa ditekan setelah keyboard ditutup
(`adb shell input keyevent 4`) — jebakan uji otomatis, bukan bug aplikasi.

Gerbang: `php artisan test` **379 tes hijau / 1.935 asersi**, `assembleDebug` sukses.

---

## Tahap 8.5 — G4 bagian 3: F&B (kategori + item, stok) (2026-12-03)

| | |
|---|---|
| Tujuan | Kategori dan item F&B bisa dikelola dari HP, termasuk toggle stok |
| Status | Selesai; sisa G4: bundling |

**Bug yang ditemukan & diperbaiki**

1. `DELETE /admin/fnb/categories/{id}` **hard delete** kategori + item (422 jika ada riwayat),
   sedangkan web selalu **menonaktifkan**. Sekarang satu aturan `FnbCategoryActions`
   dipakai web & API: kategori `is_active = false`, item `is_available = false`.
2. `PUT /fnb/categories/{id}` belum ada padahal web punya form ubah → ditambahkan.
3. `GET /fnb/items/{id}` belum ada padahal dipakai form ubah → ditambahkan.
4. Body item hanya menerima `fnb_category_id`, sedangkan kontrak (`api-admin §9`) & form web
   mengirim `category_id` → `422`. Sekarang `category_id` diterima (dan `fnb_category_id`
   tetap jalan untuk kompatibilitas).
5. `DELETE /fnb/items/{id}` meng-authorize `delete` lebih dulu sehingga item beriwayat
   `403`; web memeriksa riwayat dulu lalu `authorize('deactivate')`. Urutan disamakan → `200`.
6. (Android) field angka default **"0"** membuat input baru menjadi "08000"/"015".
   Sekarang kosong untuk item/kategori/room baru (`AdminFnbScreen`, `AdminRoomCategoriesScreen`,
   `AdminRoomsScreen`).

**Backend**

1. `Api\AdminController`: `fnbCategories`, `storeFnbCategory`, `updateFnbCategory`,
   `deleteFnbCategory`, `fnbItems`, `fnbItem`, `storeFnbItem`, `updateFnbItem`, `deleteFnbItem`.
2. Tes `AdminFnbApiTest` (11): list kategori + item, create/update kategori, hapus = nonaktif
   (kategori + item), item ter-scope cabang + relasi kategori, create item (`category_id`)
   + stok, validasi (kategori wajib, harga ≥ 0), detail/update + toggle stok, item cabang
   lain 403, delete item (hapus vs nonaktif), customer 403, guest 401.

**Android**

1. `AdminFnbRepository`, `AdminFnbViewModel`, `AdminFnbScreen` — satu layar dua panel:
   "Kategori F&B" (nama, aktif, jumlah item) dan "Item F&B" (filter chip per kategori,
   nama, kategori, harga, stok, toggle tersedia).
2. Editor kategori: nama + toggle aktif + simpan + hapus (dialog "Nonaktifkan").
   Editor item: kategori (chip), nama, harga, stok, toggle tersedia, simpan, hapus.
3. Menu baru **Lainnya → F&B**.

**Bukti di perangkat (M2103K19PG)**

| Aksi | Hasil |
|---|---|
| Lainnya → F&B | "4 kategori · 39 item"; kategori Makanan/Minuman/Snack/Snacks + jumlah item |
| Toggle stok "Aqua 600 ml" | `PUT /admin/fnb/items/…` 200; DB `is_available = 0` (dikembalikan ke 1 setelah uji) |
| Tambah item "Es Jeruk" (Minuman, Rp8.000, stok 15) | `POST /admin/fnb/items` **201**; DB id 85 `price=8000 qty=15 cat=6 branch=1` |
| Hapus item #85 | `DELETE /admin/fnb/items/85` 200; DB item hilang (jumlah item 79) |
| Tambah kategori "Tes Kategori" | `POST /admin/fnb/categories` **201**; DB id 8 |
| Hapus kategori #8 → **Nonaktifkan** | `DELETE /admin/fnb/categories/8` 200; DB `is_active = 0` (baris dihapus setelah uji) |
| Filter chip (Semua/Makanan/Minuman/Snack/Snacks) | Daftar item mengikuti kategori terpilih |

Catatan uji: app mengembalikan sesi **pelanggan** tiap proses restart — masuk admin harus
lewat "Keluar dari akun" → "Masuk sebagai admin". Tekan tombol di bawah layar setelah
keyboard ditutup (`KEYCODE_BACK` sekali, atau `KEYCODE_ENTER` dari field single-line).

Gerbang: `php artisan test` **390 tes hijau / 1.984 asersi**, `assembleDebug` sukses.

---

## Tahap 8.6 — G4 bagian 4: Bundling (2026-12-04)

| | |
|---|---|
| Tujuan | Paket room + durasi + item F&B bisa dikelola utuh dari HP |
| Status | Selesai — **G4 (katalog) lengkap** |

**Bug yang ditemukan & diperbaiki**

1. `POST /admin/bundles` **mengabaikan `fnb_items`** — item yang dicentang admin di form
   mobile hilang tanpa pesan (`422`/galat tidak muncul). Sekarang disinkronkan lewat service.
2. `PUT /admin/bundles/{bundle}` dan `GET /admin/bundles/{bundle}` **belum ada** padahal web
   punya form ubah. Ditambahkan; `GET /bundles` kini menyertakan `fnb_items[]` + `bookings_count`.
3. `DELETE /admin/bundles/{id}` meng-authorize `delete` lebih dulu → bundle beriwayat `403`;
   web menonaktifkan. Urutan disamakan (`authorize('deactivate')` → `200`, `is_active = 0`).
   Tes lama `AdminScopeApiTest` yang **mengunci 403** ikut dikoreksi.
4. Logika tipe room (`room_type` diturunkan dari kategori) + sync item dipindah dari
   `Admin\BundleController` ke `App\Services\BundleActions`, dipakai web **dan** API (A1/A6).
5. (Android) tombol **Simpan/Hapus** dulu berada di bawah daftar item F&B; dengan 39 item
   daftar itu lebih tinggi dari layar sehingga tombol tak terjangkau. Dipindah ke atas panel
   item. Ditambah penjaga: field angka baru kosong (bukan "0"), `duration` minimal 1.

**Backend**

1. `Api\AdminController`: `bundles`, `bundle`, `storeBundle`, `updateBundle`, `deleteBundle`
   dengan validasi `category_id`-style (`room_category_id`) + `fnb_items[]`.
2. `App\Services\BundleActions` (`withCategory`, `syncFnbItems`) — dipakai
   `Admin\BundleController` dan API.
3. Tes `AdminBundleApiTest` (11): list ter-scope + `category`/`fnb_items`/`bookings_count`,
   detail, create (turunan `room_type` + sync item), validasi `room_type`,
   update + resync (item dibuang/diubah jumlahnya), ganti kategori → `room_type` ikut,
   bundle cabang lain 403, hapus = hapus vs nonaktif, super admin mode semua cabang 422,
   customer 403, guest 401.

**Android**

1. `AdminBundleRepository`, `AdminBundlesViewModel`, `AdminBundlesScreen`;
   menu **Lainnya → Bundling**.
2. Daftar: nama, harga, kategori/tipe room, durasi, jumlah item F&B, status aktif,
   jumlah booking.
3. Editor: nama, rincian, harga, durasi, chip kategori room, toggle aktif, pemilih item F&B
   (centang + jumlah −/+), simpan, hapus (dialog "Nonaktifkan" bila beriwayat).

**Bukti di perangkat (M2103K19PG)**

| Aksi | Hasil |
|---|---|
| Lainnya → Bundling | "5 bundling"; kartu memuat nama, harga, `VVIP · 3 jam · 3 item F&B`, `Aktif · 0 booking` |
| Buka "Me Time" (#8) | `GET /admin/bundles/8` 200; form terisi harga 28000, durasi 2, DELUXE, 2 item F&B |
| Ubah harga 28000 → 32000 → **Simpan perubahan** | `PUT /admin/bundles/8` 200; DB `price = 32000` (dikembalikan ke 28000 setelah uji) |
| **Muat ulang** setelah bundle baru dibuat | "6 bundling" (data ter-refresh) |
| Buka "Tes Bundling" (#19) → **Hapus bundling** → **Hapus** | `DELETE /admin/bundles/19` 200; DB baris hilang (tanpa riwayat = hard delete) |

Catatan uji: tombol simpan kini terlihat tanpa perlu menggulir daftar item F&B.

Gerbang: `php artisan test` **401 tes hijau / 2.027 asersi**, `assembleDebug` sukses.

---

## Tahap 8.7 — G5 bagian 1: Jam operasional + Pengguna (2026-12-04)

| | |
|---|---|
| Tujuan | Jam buka/tutup per hari dan akun pengguna bisa dikelola dari HP |
| Status | Selesai; sisa G5: laporan + export, log aktivitas, cabang & staf, branch switcher |

**Bug yang ditemukan & diperbaiki**

1. `POST /admin/operating-hours` dan `DELETE /admin/operating-hours/{id}` **belum ada** di API
   (web sudah punya) → ditambahkan lewat `App\Services\OperatingHourActions`.
2. `day_names` dikirim sebagai daftar ber-kunci 0..6 → PHP men-serialisasi jadi JSON **array**,
   klien mengharapkan objek → seluruh layar gagal parse dan semua hari tampil "Belum diatur".
   Sekarang `array_values` + model Kotlin `List<String>`.
3. Respons jam mengembalikan `10:00:00` (kolom `time`) sementara form mengirim `HH:mm` →
   menyimpan hari yang sudah ada gagal validasi. `hoursPayload` memangkas ke `H:i`, dan
   `normalizeTime` di aplikasi menerima `HH:mm:ss`.
4. `GET/PATCH/DELETE /admin/users/{id}...` **belum ada** di API → ditambahkan dengan aturan
   yang sama dengan web: tidak boleh mengubah peran/status diri sendiri (`422`), admin cabang
   hanya boleh menyentuh akun pelanggan (`403`), hapus ikut menghapus booking.
5. `GET /admin/users` belum menyertakan `bookings_count` → ditambahkan.

**Backend**

1. `App\Services\OperatingHourActions` — `DAY_NAMES`, `normalize`, `duplicateExists`,
   `delete`; dipakai web `OperatingHourController` **dan** API.
2. `Api\AdminController`: `storeOperatingHour`, `deleteOperatingHour`, `user`,
   `updateUserRole`, `updateUserStatus`, `deleteUser`, plus `hoursPayload`.
3. Tes: `AdminOperatingHourApiTest` (11), `AdminUserApiTest` (10) — total gerbang
   **422 tes hijau / 2.104 asersi**, route admin **65**.

**Android**

1. `AdminOperatingHourRepository`, `AdminOperatingHoursViewModel`, `AdminOperatingHoursScreen`
   — tujuh hari, "x / 7 hari diatur", editor jam (`HH:mm`), toggle buka/tutup, hapus.
2. `AdminUserRepository`, `AdminUsersViewModel`, `AdminUsersScreen` — daftar + cari,
   detail, chip peran/status, hapus (dialog), riwayat booking ter-scope cabang.
3. Menu baru **Lainnya → Jam operasional** dan **Lainnya → Pengguna**.

**Bukti di perangkat (M2103K19PG)**

| Aksi | Hasil |
|---|---|
| Lainnya → Jam operasional | "7 / 7 hari diatur"; tiap hari "00:00 – 23:00 · Buka" |
| Buka Senin → ubah buka 00:00 → 09:00 → Simpan | `PUT …/operating-hours/2` 200; DB `open_time = 09:00` (dikembalikan ke 00:00) |
| Hapus jam Selasa → Nonaktifkan/Hapus | `DELETE …/operating-hours/3` 200; DB hari 2 hilang; layar jadi "6 / 7 hari diatur" + pesan konsekuensi |
| Tambah lagi Selasa 00:00–23:00 | `POST …/operating-hours` **201**; DB kembali 7 hari |
| Lainnya → Pengguna | "5 akun" + pencarian; `GET /admin/users` 200 |
| Cari "Uji" → buka detail | "Pengguna #43", "Pelanggan · Aktif · 0 booking" |
| Chip status **Nonaktif** | `PATCH …/users/43/status` 200; DB `status = inactive` |
| Chip peran **Admin cabang** | `PATCH …/users/43/role` 200; DB `role = admin` |
| Hapus pengguna | **belum** diuji lewat UI (lihat catatan) |

Catatan jujur: hapus pengguna lewat layar belum sempat dieksekusi di perangkat karena
otomasi tap keluar-masuk layar; endpoint-nya hijau di `AdminUserApiTest` (termasuk
penghapusan booking turunan). Data uji (user #43, jam Selasa) sudah dipulihkan.

Gerbang: `php artisan test` **422 tes hijau / 2.104 asersi**, `assembleDebug` sukses.

---

## Ringkasan bukti saat ini

| Lapisan | Bukti |
|---|---|
| Backend | `php artisan test` → **469 tes hijau / 2.306 asersi**; 80 route `/api/v1/admin/*` |
| Android | `./gradlew assembleDebug` sukses; `ApiFeatureTest` (uji lapisan data) + `SelfCheckActivity` 29 langkah |
| Perangkat | Xiaomi M2103K19PG (Android 11): login admin + TOTP, scan (manual), check-in, Dashboard live, Booking (filter/detail/konfirmasi), Tiket (check-out), Transaksi (ubah status), Ruangan (CRUD + foto kamera/galeri + cover/geser/hapus), Kategori ruangan + fasilitas, F&B (kategori + item + stok), Bundling (CRUD + item F&B), Jam operasional (CRUD per hari), Pengguna (cari/detail/peran/status + reset 2FA + hapus), Cabang (tambah/ubah/nonaktifkan/hapus/email tes + branch switcher) |
| Dokumen | `docs/api-admin.md`, `docs/rencana-admin-mobile.md`, `docs/verifikasi-fitur-mobile.md` (bagian 4f + 4l–4n) |

## Cara mengulang verifikasi tahap terakhir

```bash
# 1. Backend + database
cd bookplay-backend
php artisan migrate
php artisan serve

# 2. Tunnel + build + install
cd ..
run-all.bat

# 3. Uji backend khusus check-in admin
cd bookplay-backend
php artisan test tests/Feature/Api/AdminCheckInApiTest.php

# 4. Di HP: Profil → Keluar dari akun → Masuk sebagai admin → kode TOTP → tab Scan
```

### Tahap 8.8 — Cabang & staf (API)

- API: `GET/POST /branches`, `GET/PUT/DELETE /branches/{id}`, `POST /branches/{id}/test-email`,
  `POST /branch/switch`, `GET /staff`, `PATCH /staff/{id}`, `POST /staff/{id}/reset-two-factor`
  (super admin saja lewat `BranchPolicy`).
- Logika nonaktifkan/hapus cabang + ganti cabang aktif + email tes dipindah ke
  `App\Services\BranchActions`, dipakai web **dan** API (paritas A1/A6).
- Tes: `AdminBranchApiTest` (10), `AdminStaffApiTest` (10).
- Total: **458 hijau / 2.229 asersi**, route admin API **79**.
- Catatan: API tidak memakai session (klien kirim `branch_id` tiap permintaan);
  layar Android Cabang & Staf + branch switcher menyusul di putaran berikutnya.
- Android: `AdminBranchRepository`, `AdminBranchesViewModel`, `AdminBranchesScreen`
  (daftar + chip Aktif/Nonaktif, tambah/ubah, "Jadikan aktif", "Email tes",
  "Nonaktifkan/Hapus"); menu **Lainnya → Cabang**. Reset 2FA staf ditambahkan di
  layar **Pengguna** (tombol di detail + `AdminUserRepository.resetTwoFactor`).
- `assembleDebug` sukses, APK terpasang di M2103K19PG.
- **Branch switcher**: baris "Cabang aktif" di tab **Lainnya** (super admin) + dialog
  "Pilih cabang aktif" (`Semua cabang` + cabang aktif) memakai `AdminBranchesViewModel.activateById`;
  pilihan disimpan ke `AdminSessionStore.saveActiveBranch`. Tombol "Jadikan aktif" di layar
  Cabang ikut memperbarui cabang aktif.
- **Bug**: pemilih cabang sempat ditulis di header `AdminShell` yang tidak punya akses
  ViewModel (`Unresolved reference branchesViewModel/activeBranchId`) dan blok `onActivate`
  kehilangan koma sehingga `No value passed for parameter 'onDismissMessages'` —
  dipindah ke tab Lainnya dan koma ditambahkan. `assembleDebug` sukses, APK terpasang.

---

## Tahap 8.9 — G5 tuntas: uji perangkat Cabang & Pengguna (2026-12-04)

| | |
|---|---|
| Tujuan | Menutup dua butir checklist G5 yang masih merah di `docs/verifikasi-fitur-mobile.md` (4m/4n) |
| Status | Selesai — **G5 tuntas** |

**Yang diuji di M2103K19PG (sesi super admin `galihsugeng03@gmail.com`, TOTP)**

| Langkah | Bukti |
|---|---|
| Lainnya → **Pengguna** | `GET /admin/users` **200**, "6 akun" (akun uji #44 dibuat lewat `tinker`) |
| Detail **Uji Hapus** (#44) → **Reset 2FA akun ini** | `POST /admin/staff/44/reset-two-factor` **200**; notice "2FA akun uji-hapus@playbook.local direset. Pemilik akun wajib memindai QR baru." |
| **Hapus pengguna** → konfirmasi **Hapus** | `DELETE /admin/users/44` **200**, "User deleted.", daftar 6 → 5 akun, DB `User::find(44)` = `null` |
| Dialog **"Cabang aktif … Ganti ›"** → **PlayBook Sedati** | `POST /admin/branch/switch` **200**, header `PlayBook Sedati · PSB-BDR` |
| Ganti lagi → **Semua cabang** | `200`, header balik `Semua cabang` |
| **+ Baru** → `PSB-TST` / `Uji Cabang` → **Simpan** | `POST /admin/branches` **201**, daftar 2 → 3 cabang |
| **Hapus** PSB-TST (belum berelasi) | `DELETE /admin/branches/3` **200**, "Cabang dihapus.", daftar 3 → 2 cabang |
| **Nonaktifkan** PlayBook Gedangan | `DELETE /admin/branches/1` **200** → chip "Nonaktif"; server hanya menolak **422** bila ada booking **mendatang**, sedangkan 28 booking dev sudah lewat |
| Pulihkan Gedangan → **Ubah** → toggle **Cabang aktif** → **Simpan** | `PUT /admin/branches/1` **200**, chip "Aktif"; DB kedua cabang `is_active = 1` |

**Temuan**

1. Harapan **422** pada "Nonaktifkan cabang berisi data" di checklist lama tidak tepat: aturannya
   hanya booking **mendatang**. Data dev tidak punya booking mendatang, jadi nonaktifkan lolos
   `200`. Perilaku server benar; checklist yang dikoreksi (bukan bug kode).
2. `KEYCODE_BACK` sekali saat tidak ada keyboard menutup aplikasi ke launcher. Bukan bug
   aplikasi — dicatat sebagai jebakan otomasi; pulihkan dengan
   `adb shell am start -n com.example.ukomp/.MainActivity`.
3. **Bug ditemukan saat uji: pencarian Pengguna tidak menyaring.** `GET /admin/users`
   mengabaikan parameter `q` (`AdminController@users` hanya `orderBy('name')->get()`), sehingga
   layar menampilkan semua akun walau kolom cari diisi. `docs/api-admin.md` sudah menjanjikan
   `?q=`. Perbaikan: filter `name`/`email` LIKE untuk `q` **dan** `search` (paritas dengan web
   `Admin\UserController@index`). Tes `AdminUserApiTest` diperkuat — sebelumnya hanya
   `assertTrue(contains(...))` yang selalu lolos; kini `assertFalse` untuk akun yang tidak cocok,
   jadi tes akan gagal bila filter hilang lagi.
   **Bukti perangkat:** Lainnya → Pengguna (5 akun) → ketik `tester` → `GET /admin/users?q=tester`
   **200**, layar berubah "1 akun" dan hanya **HP Tester** (`hp-test@playbook.local`) tampil.

**Data dev dipulihkan**: akun uji #44 dihapus, cabang `PSB-TST` dihapus, kedua cabang asli aktif.

Gerbang: `php artisan test` **470 hijau / 2.312 asersi**, `./gradlew assembleDebug` sukses.

---

## Tahap 8.12 — G6 bagian 2: tambah akun staf (2026-12-04)

| | |
|---|---|
| Tujuan | Menutup celah D1: lingkup Bagian 2.1 #15 menyebut "CRUD staf", tetapi baru ada list/ubah/reset/hapus |
| Status | Selesai — web + API + layar Android, tes hijau, build sukses |

**Keputusan**

1. Kata sandi **dibuat server** (12 karakter, tanpa simbol) dan **hanya dikirim sekali**:
   web menampilkannya di flash `success`, API mengembalikan `temporary_password` di body `201`.
   Server hanya menyimpan hash, jadi kata sandi tidak bisa dibaca ulang — super admin memakai
   tombol **Reset 2FA** bila pemilik akun kehilangannya (reset 2FA + minta ganti kata sandi
   lewat halaman profil).
2. Akun baru dibuat `status=active` + `email_verified_at` terisi (dibuat oleh super admin,
   bukan pendaftaran mandiri), tetapi `two_factor_secret` tetap kosong sehingga login pertama
   berhenti di enrollment QR (`admin.2fa`).
3. Peran `admin` wajib memilih cabang dan ikut dicatat di pivot `branch_admin`; peran
   `super_admin` selalu `branch_id = null` (sama dengan aturan `updateStaff`).
4. Validasi dipakai bersama lewat `App\Http\Requests\Admin\StoreStaffRequest` (A1/A6),
   logika pembuatan di `App\Services\StaffActions` (dipakai web **dan** API).

**Backend**

- `StoreStaffRequest` — `name`, `email` (unik), `role` (`admin|super_admin`), `branch_id`
  (wajib untuk admin, `exists:branches,id`); `authorize()` hanya `super_admin`.
- `StaffActions::create()` — buat user + pivot + `ActivityLogger` (`staff.store`),
  kembalikan `{ user, password }`.
- Web: `Admin\StaffController@store` + route `POST /staff` + form "Tambah staf" di
  `resources/views/admin/staff/index.blade.php` (nama, email, peran, cabang).
- API: `Api\AdminController@storeStaff` + route `POST /api/v1/admin/staff` → `201`,
  `data` + `temporary_password` + `message`.
- Tes: `AdminStaffApiTest` (+5: create admin, create super admin, validasi, admin cabang 403,
  tamu 401) dan `AdminStaffCreateTest` (5 tes web: sukses, super admin, validasi
  nama/email/peran/cabang/duplikat, admin cabang 403, tamu redirect login).

**Android**

- `AdminStaffRequest` / `AdminStaffCreatedResponse`, `AdminApi.storeStaff`,
  `AdminUserRepository.create` (callback membawa `temporary_password`).
- `AdminUsersViewModel`: state form (`creating`, `createName`, `createEmail`, `createRole`,
  `createBranchId`, `savingCreate`, `createdPassword`) + `branches` dari
  `AdminBranchRepository`; validasi klien sebelum kirim (nama/email wajib, cabang wajib untuk
  admin).
- `AdminUsersScreen`: tombol **+ Staf**, kartu form (nama, email, chip peran, chip cabang),
  dialog **"Akun staf dibuat"** yang menampilkan kata sandi sementara sekali + pengingat
  ganti kata sandi & enrollment QR.
- `assembleDebug` sukses.

**Bukti otomatis**

```bash
cd bookplay-backend
php artisan test tests/Feature/AdminStaffCreateTest.php   # 5 lulus / 36 asersi
php artisan test tests/Feature/Api/AdminStaffApiTest.php  # 15 lulus / 58 asersi (termasuk 5 create)
php artisan test                                          # 469 lulus / 2.306 asersi
```

Route admin API bertambah menjadi **80**. Uji perangkat form tambah staf belum bisa
(kabel USB terlepas) — tercatat sebagai E8 di `docs/sisa-pekerjaan.md`.

---

## Tahap 8.10 — G6 bagian 1: bukti uji, regresi, dan bug okupansi (2026-12-04)

| | |
|---|---|
| Tujuan | Mengumpulkan bukti gerbang G6 yang bisa diulang, bukan hanya "pernah lulus" |
| Status | Sebagian — bukti otomatis selesai; device matrix & kamera QR fisik menyusul |

**Yang dikerjakan**

1. `docs/bukti-uji-negatif.md` — 8 uji negatif wajib dipetakan satu per satu ke nama tes,
   dengan perintah persis, hasil 8 lulus / 27 asersi, dan status code yang diharapkan.
2. Regresi web admin (otomatis): 30 lulus / 185 asersi dari `AdminDashboardTest`,
   `AdminBookingManagementTest`, `AdminCheckInTest`, `AdminTransactionStatusTest`,
   `AdminPagesSmokeTest`, `AdminReportApiTest`.
3. Uji lapisan data Android (`ApiFeatureTest`) dijalankan ulang: **21 tes lulus / 0 gagal**.
   Prasyaratnya dicatat (captcha nonaktif + `MAIL_MAILER=log` + `QUEUE_CONNECTION=sync`
   pada server uji terpisah di port 8010) karena `local.properties` menang atas `-P`.
4. Tangkapan layar 15 layar admin disimpan di `docs/screenshots/admin/`
   (01-dashboard … 15-transaksi). Perlu pemeriksaan mata sekali sebelum masuk lampiran.

**Bug ditemukan & diperbaiki: kapasitas okupansi negatif**

- Layar Laporan menampilkan `0/-1284 jam` untuk setiap room. Penyebab:
  `ReportSummary::occupancy()` memakai `$close->diffInMinutes($open)`; di Carbon 3
  selisihnya **bertanda**, jadi 00:00–23:00 menghasilkan -1.380 menit/hari dan kapasitas
  total negatif. Efek samping: `occupancy_rate` selalu 0%.
- Perbaikan: hitung `$open->diffInMinutes($close)`, tambahkan 24 jam bila sesi melewati
  tengah malam (mis. 18:00–02:00).
- Tes regresi: `AdminReportApiTest::test_occupancy_capacity_is_positive_and_rate_is_sane`
  (7 hari × 00:00–23:00 → kapasitas **161 jam**, rate 0–100).
- **Bukti perangkat:** layar Laporan kini menampilkan `27 booking · 53/1284 jam`
  (sebelumnya `0/-1284 jam`); tangkapan layar `docs/screenshots/admin/11-laporan.png`.
- Dampak: web `Admin\ReportController` ikut benar karena memakai service yang sama (A1/A6).

**Catatan lingkungan**

- `local.properties` semula menunjuk domain ngrok yang sudah mati → aplikasi menampilkan
  "Sinkronisasi gagal". Dikembalikan ke alur resmi `http://127.0.0.1:8000/api/v1/`
  + `adb reverse tcp:8000 tcp:8000`, lalu APK di-build & dipasang ulang.
- Jebakan otomasi: koordinat bottom-nav yang benar pada perangkat ini adalah
  `y ≈ 2130` (bukan 2280); label nav ber-`bounds [0,0][0,0]`. `KEYCODE_BACK` pada layar
  sub-menu menutup aplikasi ke launcher.



---

## Tahap 8.11 — Hapus staf via layar & navigasi back (2026-12-04)

| | |
|---|---|
| Tujuan | Menutup butir D2 (hapus staf admin lewat UI) dan memperbaiki back sistem yang keluar aplikasi |
| Status | Hapus staf: **selesai di perangkat**. Back handler: **build sukses**, uji perangkat tertunda (HP terputus) |

**Hapus staf admin lewat layar Pengguna**

Akun uji `staf-hapus@playbook.local` (#45, `admin cabang`, cabang Gedangan) dibuat lewat
tinker, lalu dihapus dari HP:

| Langkah | Bukti |
|---|---|
| Lainnya → **Pengguna** → cari `staf` | `GET /admin/users?q=staf` **200**, "1 akun" (filter bekerja) |
| Buka **Staf Hapus** (#45) | Detail: `Admin cabang · Aktif · 0 booking`, tombol **Reset 2FA** & **Hapus pengguna** ada |
| **Hapus pengguna** → konfirmasi **Hapus** | `DELETE /admin/users/45` **200**, "User deleted.", hasil cari kosong |

Catatan: `UserPolicy@delete` + role `super_admin` mengizinkan hapus akun admin; tidak perlu
endpoint khusus staf. Data uji #45 sudah terhapus.

**Back sistem keluar aplikasi → diperbaiki**

- **Temuan:** tombol "← Kembali ke menu" berada **di dalam** kolom yang bisa digulung
  (`AdminShell` merender `TextButton` sebelum layar di dalam `Column.verticalScroll`), jadi
  pada layar panjang (Laporan, Log aktivitas) tombol itu tergulung keluar layar. Satu-satunya
  jalan keluar adalah back sistem — dan itu menutup aplikasi ke launcher (dijumpai berulang
  saat otomasi tangkapan layar).
- **Perbaikan:** `BackHandler` di `AdminShell.MoreTab` (menutup layar operasional yang terbuka)
  dan di tiap layar master-detail/editor: `AdminBookingsScreen`, `AdminTicketsScreen`,
  `AdminTransactionsScreen`, `AdminUsersScreen`, `AdminRoomsScreen`,
  `AdminRoomCategoriesScreen`, `AdminFnbScreen` (kategori & item), `AdminBundlesScreen`,
  `AdminOperatingHoursScreen`, `AdminBranchesScreen`. Back kini menutup detail/editor dulu,
  lalu layar, baru keluar aplikasi.
- `./gradlew :app:assembleDebug` sukses. Uji perangkat belum bisa dijalankan karena kabel
  USB terlepas (adb tanpa perangkat) — jalankan ulang saat HP tersambung.

Gerbang: `php artisan test` **470 hijau / 2.312 asersi**, `./gradlew assembleDebug` sukses.

---

## Tahap 8.12 — G6 bagian 2: tambah akun staf (2026-12-04)

| | |
|---|---|
| Tujuan | Menutup celah D1: lingkup Bagian 2.1 #15 menyebut "CRUD staf", tetapi baru ada list/ubah/reset/hapus |
| Status | Selesai — web + API + layar Android, tes hijau, build sukses |

**Keputusan**

1. Kata sandi **dibuat server** (12 karakter, tanpa simbol) dan **hanya dikirim sekali**:
   web menampilkannya di flash `success`, API mengembalikan `temporary_password` di body `201`.
   Server hanya menyimpan hash, jadi kata sandi tidak bisa dibaca ulang — super admin memakai
   tombol **Reset 2FA** bila pemilik akun kehilangannya (reset 2FA + minta ganti kata sandi
   lewat halaman profil).
2. Akun baru dibuat `status=active` + `email_verified_at` terisi (dibuat oleh super admin,
   bukan pendaftaran mandiri), tetapi `two_factor_secret` tetap kosong sehingga login pertama
   berhenti di enrollment QR (`admin.2fa`).
3. Peran `admin` wajib memilih cabang dan ikut dicatat di pivot `branch_admin`; peran
   `super_admin` selalu `branch_id = null` (sama dengan aturan `updateStaff`).
4. Validasi dipakai bersama lewat `App\Http\Requests\Admin\StoreStaffRequest` (A1/A6),
   logika pembuatan di `App\Services\StaffActions` (dipakai web **dan** API).

**Backend**

- `StoreStaffRequest` — `name`, `email` (unik), `role` (`admin|super_admin`), `branch_id`
  (wajib untuk admin, `exists:branches,id`); `authorize()` hanya `super_admin`.
- `StaffActions::create()` — buat user + pivot + `ActivityLogger` (`staff.store`),
  kembalikan `{ user, password }`.
- Web: `Admin\StaffController@store` + route `POST /staff` + form "Tambah staf" di
  `resources/views/admin/staff/index.blade.php` (nama, email, peran, cabang).
- API: `Api\AdminController@storeStaff` + route `POST /api/v1/admin/staff` → `201`,
  `data` + `temporary_password` + `message`.
- Tes: `AdminStaffApiTest` (+5: create admin, create super admin, validasi, admin cabang 403,
  tamu 401) dan `AdminStaffCreateTest` (5 tes web: sukses, super admin, validasi
  nama/email/peran/cabang/duplikat, admin cabang 403, tamu redirect login).

**Android**

- `AdminStaffRequest` / `AdminStaffCreatedResponse`, `AdminApi.storeStaff`,
  `AdminUserRepository.create` (callback membawa `temporary_password`).
- `AdminUsersViewModel`: state form (`creating`, `createName`, `createEmail`, `createRole`,
  `createBranchId`, `savingCreate`, `createdPassword`) + `branches` dari
  `AdminBranchRepository`; validasi klien sebelum kirim (nama/email wajib, cabang wajib untuk
  admin).
- `AdminUsersScreen`: tombol **+ Staf**, kartu form (nama, email, chip peran, chip cabang),
  dialog **"Akun staf dibuat"** yang menampilkan kata sandi sementara sekali + pengingat
  ganti kata sandi & enrollment QR.
- `assembleDebug` sukses.

**Bukti otomatis**

```bash
cd bookplay-backend
php artisan test tests/Feature/AdminStaffCreateTest.php   # 5 lulus / 36 asersi
php artisan test tests/Feature/Api/AdminStaffApiTest.php  # 15 lulus / 58 asersi (termasuk 5 create)
php artisan test                                          # 469 lulus / 2.306 asersi
```

Route admin API bertambah menjadi **80**. Uji perangkat form tambah staf belum bisa
(kabel USB terlepas) — tercatat sebagai E8 di `docs/sisa-pekerjaan.md`.

---

## Tahap 8.13 — G6 bagian 3: uji perangkat HP kedua (2026-12-04)

| | |
|---|---|
| Tujuan | Menjalankan bukti yang tertunda: BackHandler (E6) + form tambah staf (E8) di HP fisik kedua |
| Status | Selesai — keduanya lulus di **M2102J20SG** (Android 12 / SDK 31, MIUI 13 V130) |

**Persiapan**

- HP kedua tersambung; `adb reverse tcp:8000` & `tcp:8080` aktif, backend `127.0.0.1:8000`.
- APK terbaru dipasang ulang (`adb install -r`, build 13:35) karena perangkat masih memakai
  build sebelum fitur tambah staf.
- MIUI sempat memblokir `adb shell input` (`SecurityException: INJECT_EVENTS`). Setelah opsi
  developer **"USB debugging (Security settings)"** diaktifkan, injeksi tap/keyevent normal.
- Akun uji sementara: super admin `super.uji@playbook.local` (#46, TOTP aktif) supaya akun
  asli tidak tersentuh. Login: email + kata sandi → kode TOTP 6 digit.

**E6 — back sistem (bukti)**

| Langkah | Hasil |
|---|---|
| Lainnya → **Laporan** | Layar laporan tampil; okupansi `0/1284 jam` (kapasitas **positif**, fix Tahap 8.10 ikut terbukti di perangkat ini) |
| Tekan **back sistem** | Kembali ke menu Lainnya (F&B, Bundling, Jam operasional…) — **tidak** keluar ke launcher |
| `mCurrentFocus` | `com.example.ukomp/.MainActivity` (tetap di app) |

**E8 — tambah staf (bukti)**

| Langkah | Hasil |
|---|---|
| Lainnya → **Pengguna** → **"+ Staf"** | Form muncul: Nama, Email, chip peran (Admin cabang/Super admin), chip cabang, Simpan staf/Batal |
| Isi `Staf Uji` · `staf.uji@playbook.local` · Admin cabang · **PlayBook Sedati** → Simpan staf | `POST /api/v1/admin/staff` **201** (974 ms); dialog **"Akun staf dibuat"** + kata sandi sementara 12 karakter (tampil sekali) |
| Cek DB | user **#47**: `role=admin`, `status=active`, `branch_id=2` (Sedati), `email_verified_at` terisi, `two_factor_secret` **null**, pivot `branch_admin` → cabang 2, activity log `staff.store` |
| Login akun baru (email + kata sandi sementara) | `POST /admin/auth/login` **200**, lalu `GET /admin/auth/setup` **200** → layar **"Aktifkan Google Authenticator"** (QR + kunci manual). **Berhenti di enrollment**, bukan dashboard |

**Data dev dipulihkan**: akun uji #46 (super admin sementara) dan #47 (staf uji) dihapus
berikut token, recovery code, dan pivot-nya. Sisa akun admin: **3** (asli). Aplikasi
ditinggal di layar masuk admin.

Gerbang: `php artisan test` **470 hijau / 2.312 asersi**, `./gradlew assembleDebug` sukses,
uji perangkat E6 + E8 lulus.

---

## Tahap 8.14 — G6 bagian 4: skrip demo 60 detik + dua bug dari latihan (2026-12-04)

| | |
|---|---|
| Tujuan | Butir A8/B4: skrip demo 60 detik yang bisa dilatih, sekaligus menjalankan latihan pertama |
| Status | **Sebagian** — skrip + timing selesai (`docs/skrip-demo-60-detik.md`); latihan sisi admin (scan → check-in → Tiket) lulus di HP; latihan dua HP + laptop belum |

**Skrip**

- `docs/skrip-demo-60-detik.md`: prasyarat (backend, tunnel, akun uji, data demo), 5 babak
  dengan alokasi detik, titik risiko + cadangan, dan tabel catatan waktu.
- Data demo wajib memakai jadwal yang **sedang berjalan** (mis. 14:01–16:01). Kalau memakai
  jadwal yang sudah lewat, scheduler `AutoCheckOut` langsung menutup tiket sehingga layar
  **Sedang main** kosong — ini bukan bug tampilan, tapi kesalahan memilih data demo.

**Timing terukur (M2102J20SG, backend `127.0.0.1:8000` via `adb reverse`)**

| Babak | Aksi | Waktu server | Catatan |
|---|---|---|---|
| Login admin | `POST /admin/auth/login` | 885 ms | lalu `GET /admin/auth/setup` 536 ms untuk akun baru |
| TOTP | `POST /admin/auth/two-factor` | 200 | masuk dashboard |
| Cari tiket | `POST /admin/check-in/lookup` | 528–541 ms | detail + "Tiket siap check-in." tampil |
| Check-in | `POST /admin/bookings/{id}/check-in` | 563–590 ms | notice "Check-in berhasil." + "Tiket sudah terpakai." |
| Pindah tab Tiket | `GET /admin/tickets?stage=playing` | 538–547 ms | tiket muncul tanpa "Muat ulang" |
| Check-out | `POST /admin/tickets/{id}/check-out` | 200 (server) | klien sempat gagal parse — lihat bug 1 |

**Bug 1 — check-out dari layar memunculkan "Unauthenticated."**

- Penyebab: request POST check-out dari Android **tanpa body JSON**; `TicketController@checkOut`
  memutuskan bentuk respons lewat `$request->isJson() || $request->ajax()`. Klien hanya
  mengirim `Accept: application/json` (bukan `postJson`), jadi server menjawab **302** ke
  `/admin/check-in` (HTML web), Retrofit mengikuti redirect, lalu HTML itu dicoba di-parse
  Gson → "Use JsonReader.setLenient(true)…". Server sebenarnya sudah menyimpan check-out
  (`activity_logs: checkout`), jadi status di DB benar tetapi UI menampilkan error + tombol lama.
- Perbaikan server: `$wantsJson` sekarang juga memakai `$request->expectsJson()` (berlaku untuk
  `TicketController` dan `CheckInController::scanPermissionResponse`).
- Perbaikan klien: interceptor `AdminApiClient` selalu mengirim `Accept: application/json`.
- Tes regresi: `AdminTicketApiTest::test_check_out_with_accept_json_header_returns_json_not_redirect`
  (POST tanpa body + `Accept` JSON → 200 + `success=true`, bukan redirect).

**Bug 2 — tikete tidak muncul setelah check-in sampai "Muat ulang"**

- Penyebab: layar Tiket memuat sekali saat pertama dibuka; pindah tab tidak memuat ulang.
- Perbaikan: `AdminShell` memanggil `refresh()` milik ViewModel yang sesuai setiap tab
  dipilih (Dashboard, Booking, Tiket, Lainnya/Transaksi) — jadi hasil check-in langsung
  terlihat di Tiket.
- Bukti perangkat: setelah check-in, tap Tiket → **"1 tiket"** di **Sedang main** tanpa
  menekan "Muat ulang".

**Sisa**

1. Latihan penuh 3× dengan dua HP + laptop (A8/B4).
2. Uji ulang check-out dari layar setelah fix (E9) — kabel USB terlepas sebelum sempat.
3. Tangkapan layar ulang 15 layar (A6) di perangkat kedua.

Gerbang: `php artisan test` **470 hijau / 2.312 asersi**, `./gradlew assembleDebug` sukses.


## Tahap 8.15 — E7 header tetap + bahan BAB 4 (C1, C2, C8) (2026-12-05)

| | |
|---|---|
| Tujuan | Menutup utang UI E7 dan menyiapkan bahan gambar/tabel untuk BAB 4 tanpa menunggu perangkat |
| Status | **Selesai (kode + dokumen)** — uji mata di HP masuk A9 |

**E7 — tombol "← Kembali ke menu" jadi header tetap**

- Sebelumnya tombol berada di dalam `Column(...verticalScroll)` milik `AdminShell`, sehingga
  pada layar panjang (Laporan, Log aktivitas) tombol tergulung keluar layar; satu-satunya
  jalan keluar adalah back sistem.
- Perubahan `app/.../ui/admin/AdminShell.kt`:
  - Tab `MORE` tidak lagi memakai scroller induk (`Box` + cabang `if (tab == AdminTab.MORE)`),
    jadi tombol tidak ikut tergulir.
  - Komponen baru `SubScreen(onBack) { ... }`: baris tombol + `HorizontalDivider` tetap di atas,
    isi layar bergulir sendiri dengan padding 20 dp.
  - 10 layar operasional (Laporan, Log aktivitas, Ruangan, Kategori ruangan, F&B, Bundling,
    Jam operasional, Pengguna, Cabang, Transaksi) memakai `SubScreen`.
  - Menu "Lainnya" diberi scroller sendiri agar tetap bisa digulir.
  - Komentar `BackHandler` diperbarui (back sistem tetap menutup layar, bukan keluar aplikasi).
- Verifikasi: `./gradlew :app:compileDebugKotlin` dan `:app:assembleDebug`
  **BUILD SUCCESSFUL** (18 s, 39 task). Uji mata di perangkat belum → **A9**.

**Temuan A6 — label tombol terpotong di kartu cabang**

- Pemeriksaan visual `13-cabang.png` menunjukkan tombol keempat terpotong menjadi "Non…";
  penyebabnya `Row` berisi empat `OutlinedButton` ("Jadikan aktif", "Ubah", "Email tes",
  "Nonaktifkan") tanpa pembungkusan baris.
- Perbaikan `AdminBranchesScreen.kt`: baris tombol diganti `FlowRow` (spacing 6 dp / 4 dp)
  sehingga label turun ke baris berikutnya, bukan terpotong. `assembleDebug` sukses.
- Sekaligus: `04-tiket.png` terbukti duplikat layar Cabang (beda piksel rata-rata 0,01)
  dan dihapus; tangkapan layar Tiket yang benar belum ada → A6.

**C1 — diagram arsitektur**

- `docs/diagrams/arsitektur-bookplay.svg` (1200×900) + `arsitektur-bookplay.png` (render 2×
  lewat Chrome headless). Tata letak diperiksa dengan membaca hasil render: tiga kotak klien,
  kotak backend gelap berisi 4 pill middleware, panah berlabel, tiga kotak layanan/data —
  tidak ada teks terpotong atau tumpang tindih.
- `docs/diagram-arsitektur.md`: keterangan lapis, tiga poin untuk sidang (tiga mekanisme auth,
  pemisahan cabang di server, konsistensi transaksi), dan sumber mermaid untuk diedit.

**C2 — tabel 15 menu → layar → endpoint**

- `docs/pemetaan-menu-endpoint.md`: 15 baris menu + login; komponen Compose dan endpoint
  sebenarnya. Angka diverifikasi `php artisan route:list --path=api/v1/admin` → **80**
  (7 auth + 73 operasional). Satu endpoint (`GET /branches`) dipakai dua menu sehingga
  jumlah baris 74 − 1 = 73.

**C8 — catatan kedaluwarsa**

- `docs/api-admin.md`: status header → "implementasi selesai (G1–G5)"; paragraf
  "Yang belum ada" diberi penunjuk ke §19.1; keterbatasan nomor baris diperjelas.
- `docs/README.md`: 79 → 80 route admin; dua baris indeks baru (pemetaan menu, diagram).
- `docs/bukti-uji-negatif.md`: susunan 21 tes Android dijelaskan (13 unit murni + 8 langkah
  `ApiFeatureTest` yang butuh backend hidup, sehingga tanpa server 8 langkah itu gagal).

**Cek angka**

- `php artisan test` → **470 lulus / 2.312 asersi** (34,15 s).
- `./gradlew :app:assembleDebug` → sukses.
- `@Test` Android: **21** di `src/test` (13 unit murni + 8 langkah `ApiFeatureTest`).
  Selisih "22" pada pemeriksaan sebelumnya berasal dari `ExampleInstrumentedTest` di
  `src/androidTest` yang butuh perangkat, jadi **angka dokumen (21) tetap benar**.

## Tahap 8.16 — Uji perangkat Poco M3 Pro: A9 + E9, temuan E10 (2026-12-05)

| | |
|---|---|
| Tujuan | Menutup A9 (header tetap) dan E9 (check-out dari layar) langsung di perangkat |
| Perangkat | M2103K19PG (Poco M3 Pro 5G), Android 11 / SDK 30, MIUI 12.5, `adb reverse tcp:8000` |
| Status | **Selesai** — A9 dan E9 lulus; muncul temuan baru **E10** |

**A9 — header tetap (lulus)**

- Lainnya → Laporan → dua kali gulir. Bounds `← Kembali ke menu` tetap `y = 328`
  sebelum dan sesudah gulir (`uiautomator dump`), sedangkan isi bergeser dari KPI ke
  daftar okupansi.
- Pemeriksaan gambar: tombol menempel di bawah header, tidak ada teks bertumpuk;
  kartu pertama tergulir di bawah bar (wajar untuk sticky header).
- Bukti: `docs/screenshots/devices/03-M2103K19PG-laporan-header-tetap.png`.

**E9 — check-out dari layar (lulus)**

- Data uji dibuat sesuai `docs/skrip-demo-60-detik.md` §2: booking `BK-1986520772`
  (REGULAR, 00:54–02:54, lunas, tiket 170), lalu `checked_in_at` diisi supaya tiket
  muncul di tahap **Sedang bermain**.
- Aksi di HP: Tiket → kartu tiket → **Check-out sekarang** → **Check-out**.
- Logcat: `POST /api/v1/admin/tickets/170/check-out` **0-byte body** → **200 OK** (487 ms),
  lanjut `GET /admin/tickets/170` dan `GET /admin/tickets?page=1` keduanya 200.
- UI: baris Check-out terisi `2026-12-05T02:54:00+07:00`, notice “Tiket sudah check-out.”;
  `activity_logs` mencatat `checkout` “Check-out tiket BK-1986520772.”
- Ini kebalikan dari bug §4r (dulu 302 → HTML → “Unauthenticated.”), jadi perbaikan
  `expectsJson()` + `Accept: application/json` terbukti di perangkat.

**E10 — pemilih cabang super admin tidak terbawa (temuan)**

- Super admin (token `branch_id = 0`) memilih **Ganti → PlayBook Gedangan**; baris menu
  berubah, tetapi Scan tetap ditolak “Pilih salah satu cabang di menu atas sebelum
  melakukan check-in.” dan label topbar tetap “Semua cabang”.
- Sebab: `SetApiActiveBranch` membaca `branch_id` dari **request** untuk super admin,
  sedangkan klien hanya mengirimnya di `GET /dashboard/summary`. `POST /branch/switch`
  hanya mengubah pilihan lokal.
- Dampak: super admin tidak bisa check-in dan daftar booking/tiket/transaksi tetap
  gabungan; admin cabang tidak terpengaruh.
- Tercatat sebagai **E10** di `docs/sisa-pekerjaan.md` (belum diperbaiki).

## Tahap 8.17 — Perbaikan E10: cabang aktif super admin terbawa ke semua request (2026-12-05)

| | |
|---|---|
| Tujuan | Menutup E10 (temuan Tahap 8.16): super admin yang memilih satu cabang tetap tidak bisa check-in dan daftar transaksi tetap gabungan |
| Akar masalah | `SetApiActiveBranch` hanya membaca `branch_id` dari **request** untuk super admin; klien hanya mengirimnya di `GET /dashboard/summary`, dan `POST /branch/switch` tidak mengubah token (`branch_id` tetap 0) |
| Status | **Selesai** — diverifikasi di perangkat |

**Perubahan klien**

1. `AdminSessionStore`: tambah `activeBranchId()`, `activeBranchName()`, dan
   `saveActiveBranch(branchId, name)`; nama cabang direset saat login baru
   (`save(token, data)`).
2. `AdminApiClient`: interceptor menambahkan `branch_id` ke URL setiap request admin
   bila `session.isSuperAdmin && branchId > 0`, kecuali endpoint `admin/auth/*` dan bila
   parameter sudah dikirim pemanggil (mis. dashboard).
3. `AdminShell`: cabang aktif diangkat ke state shell + `AdminSessionStore`; topbar
   menampilkan **nama cabang** (bukan lagi selalu “Semua cabang”); pemilih cabang dan
   tombol “Jadikan aktif” memakai helper `chooseBranch(...)` sehingga pilihan tersimpan.

**Bukti perangkat (Poco M3 Pro, build `assembleDebug` lalu `adb install -r`)**

| Langkah | Hasil |
|---|---|
| Ganti → PlayBook Gedangan | topbar `Galih Sugeng · PlayBook Gedangan` |
| Booking / Tiket / Transaksi | `…?page=1&branch_id=1` → 200 (semua) |
| Scan `BK-1558783305` | “Tiket siap check-in.” (sebelumnya ditolak) |
| Check-in sekarang | sukses; `activity_logs` `checkin` “Check-in BK-1558783305 (DELUXE).” |
| Ganti → Semua cabang | request tanpa `branch_id`, topbar “Semua cabang” |

Gerbang: `:app:compileDebugKotlin` + `:app:assembleDebug` **BUILD SUCCESSFUL**.
Backend tidak berubah, jadi `php artisan test` tetap 470 hijau / 2.312 asersi.

## Tahap 8.18 — A6: 15 tangkapan layar ulang + 3 perbaikan tampilan (2026-12-05)

| | |
|---|---|
| Tujuan | A6: menyimpan 15 tangkapan layar final (build pasca-E7/FlowRow/E10) untuk lampiran BAB 4 |
| Perangkat | Poco M3 Pro 5G (M2103K19PG), Android 11, cabang aktif PlayBook Gedangan |
| Status | **Selesai** — 15/15 diambil, 4 berkas diperiksa dengan model penglihatan |

**Skrip pengambil gambar**

`docs/screenshots/shoot-admin.py`: membuka tiap layar lewat `adb`, memastikan judul yang
diharapkan muncul di `uiautomator dump`, baru menyimpan `screencap`. Bisa diulang
(`python docs/screenshots/shoot-admin.py [nomor…]`) sehingga lampiran bisa diperbarui
tanpa langkah manual. Skrip juga membuka panel admin dari Profil → “Buka panel admin”.

**Temuan dari pemeriksaan gambar → langsung diperbaiki**

| # | Temuan | Perbaikan |
|---|---|---|
| E11 | Tiket/booking menampilkan timestamp ISO mentah (`2026-12-05T01:13:26+07:00`) | `ui/admin/AdminFormat.kt` (`formatWaktu`) dipakai di kartu tiket, detail tiket, dan detail booking → `05-12-2026 01:13` |
| E12 | Chip **Dibatalkan** terpotong di tepi kanan (baris chip hanya bisa digeser) | `AdminReportsScreen`: baris chip diganti `FlowRow` → 4 chip + 1 chip dalam dua baris |
| E13 | “Pendapatan per hari”: tanggal dan nominal menempel (`2026-12-01Rp22.000`) | `RevenueRow`: `Row.fillMaxWidth()` supaya `SpaceBetween` bekerja |

**Verifikasi**

- `:app:compileDebugKotlin` + `:app:assembleDebug` **BUILD SUCCESSFUL**, lalu
  `adb install -r` dan ambil 15 layar ulang.
- Model penglihatan: `04-tiket.png` → waktu sudah `05-12-2026 01:13` /
  `Check-out 05-12-2026 02:54`; `11-laporan.png` → chip “Dibatalkan” utuh (2 baris) dan
  tanggal–nominal terpisah kiri/kanan; `13-cabang.png` → tombol “Nonaktifkan” utuh
  (turun baris), tidak ada teks terpotong.
- Semua 15 berkas lolos pemeriksaan teks `uiautomator` sebelum disimpan.

**Berkas**

- `docs/screenshots/admin/01-dashboard.png` … `15-transaksi.png` (15 berkas, 1080×2400).
- `docs/screenshots/README.md` diperbarui (tanggal, perangkat, cara mengulang, catatan
  `04-tiket.png` lama yang salah).

## Tahap 8.19 — Pengaturan Sistem (informasi & kebijakan) + bersih-bersih teks usang (2026-12-05)

| | |
|---|---|
| Tujuan | Menutup celah PRD Admin §16 pada bagian yang tidak memerlukan keputusan bisnis, dan menghapus teks “menyusul” yang masih tampil di aplikasi admin |
| Status | **Selesai** — backend + web admin + aplikasi pelanggan |

**Cakupan yang dipilih**

PRD §16 menyebut empat hal: pajak, deposit, kebijakan pembatalan, dan pengaturan lain.
Pajak/deposit/service charge mengubah total transaksi, struk, dan laporan sehingga tetap
menunggu keputusan bisnis (`docs/batasan-sistem.md` butir 2–3). Yang dikerjakan: **informasi
usaha, kontak CS, dan teks kebijakan** — tidak menyentuh perhitungan uang.

**Backend**

| Berkas | Isi |
|---|---|
| `database/migrations/2026_12_05_000000_create_settings_table.php` | tabel `settings` (key unik, value teks) |
| `app/Models/Setting.php` | model key/value |
| `app/Services/AppSettings.php` | nilai bawaan + `all()/get()/put()`; hanya kunci yang dikenal yang disimpan. **Tanpa cache di memori** — percobaan pertama memakai cache instance dan membuat halaman menampilkan nilai lama pada tes; pembacaan langsung lebih aman untuk tabel 5 baris |
| `resources/views/admin/settings/edit.blade.php` | form dua kartu + kotak “Belum termasuk” (pajak/deposit/buffer) |
| `app/Http/Controllers/Admin/SettingController.php` | `edit`/`update`, hanya super admin (403 untuk admin cabang) |
| `routes/web.php` + `resources/views/layouts/admin.blade.php` | `GET/PUT /admin/settings`, menu **Pengaturan aplikasi** pada grup Cabang (super admin) |
| `app/Http/Controllers/Api/PlayBookController@appSettings` + `routes/api.php` | `GET /api/v1/app-settings` **publik** untuk aplikasi pelanggan |

**Aplikasi pelanggan**

- `data/model/AppSettings.kt`, `BookPlayService.appSettings()`, `BookPlayRepository.appSettings()`.
- `UiState.appSettings` dimuat sekali saat ViewModel dibuat lewat `Thread` + `mainHandler`
  (percobaan pertama memakai `viewModelScope.launch` dan gagal `NetworkOnMainThreadException`
  karena Retrofit `.execute()` sinkron).
- Profil → baris **Tentang PlayBook** kini bisa diketuk dan membuka dialog berisi nama usaha,
  kontak CS, kebijakan pembatalan, dan kebijakan check-in.

**Bersih-bersih (E14)**

- Menu Lainnya tidak lagi menampilkan “Menu katalog, laporan, dan pengguna menyusul pada
  G4–G6.” (semua menu sudah aktif) dan komponen `Placeholder` yang tidak terpakai dihapus.

**Pengujian**

- `tests/Feature/AdminSettingsTest.php` (5 tes): tamu diarahkan ke login, super admin lihat +
  ubah (tersimpan di tabel + tampil lagi), admin cabang 403, nama usaha kosong/email salah
  ditolak, dan tautan menu hanya muncul untuk super admin.
- `tests/Feature/Api/AppSettingsApiTest.php` (2 tes): publik mengembalikan nilai bawaan dan
  mengikuti nilai yang tersimpan.
- Suite penuh: **477 lulus / 2.335 asersi** (sebelumnya 470/2.312).
- Perangkat (Poco M3 Pro): baris Profil berubah menjadi “PlayBook / Kebijakan, kontak CS,
  versi 1.0”, dialog menampilkan `Telepon/WA: 0812-3456-7890`, `Email: cs@playbook.local`,
  serta kedua teks kebijakan — bukti `docs/screenshots/devices/06-M2103K19PG-tentang-playbook.png`.

## Tahap 8.20 — B1/B2/B4: ubah jadwal, ubah F&B, hari libur (2026-12-05)

| | |
|---|---|
| Tujuan | Menutup tiga celah operasional yang tidak butuh keputusan bisnis: CS menerima telepon geser jam, kasir menambah minum, dan cabang libur pada tanggal tertentu |
| Status | **Selesai** (backend + web; B1/B2 juga di aplikasi admin dan diuji di perangkat) |

**B1 — ubah jadwal booking oleh admin**

- `BookingActions::reschedule()`: harus sebelum check-in, tanggal/jam tidak di masa lalu,
  tidak melewati tengah malam, di dalam jam operasional cabang, unit room tersedia
  (overlap dihitung tanpa booking itu sendiri), dan tanggal tidak sedang ditutup.
  Durasi tidak diubah supaya harga room/paket tidak dihitung ulang. Menulis
  `booking_reschedules` dengan `created_by` admin + `activity_logs` `booking.reschedule`.
- Endpoint: web `POST /admin/bookings/{id}/reschedule`, API `POST /api/v1/admin/bookings/{id}/reschedule`.
- Web: kartu **Ubah jadwal** pada detail booking (disabled bila tiket sudah check-in).
- Android: tombol **Ubah jadwal** di detail Booking + dialog tanggal/jam; hasil di perangkat:
  `POST .../bookings/172/reschedule` **200 OK** (641 ms), DB `start_time` 10:00 → 15:00,
  baris `booking_reschedules` 10:00→15:00 oleh admin, UI menampilkan 15:00–17:00.

**B2 — tambah/kurangi/hapus F&B pada booking yang sudah ada**

- `BookingActions::updateItems()`: stok dicek untuk penambahan dan dikembalikan untuk
  pengurangan, total dihitung ulang (`room + bundle + F&B`), transaksi ikut diperbarui.
  Bila pembayaran sudah **paid** dan total **naik**, transaksi kembali `pending` dan tiket
  `unpaid` karena selisihnya harus ditagih (refund belum ada, jadi penurunan total tidak
  mengubah status). Item yang sudah check-in tidak bisa diubah.
- Endpoint: web `PUT /admin/bookings/{id}/items`, API `PUT /api/v1/admin/bookings/{id}/items`.
- Payload booking API admin diperbaiki: item kini menyertakan `fnb_item_id`, `unit_price`
  (sebelumnya `$item->price` yang tidak ada sehingga harga tampil 0) dan `subtotal`.
- Android: tombol **Ubah F&B** + dialog stepper; tombol “+” dinonaktifkan untuk item
  `is_available = false` (temuan saat uji: server sudah menolak, UI harus ikut).
- Hasil di perangkat: `PUT .../bookings/172/items` **200 OK**; total 28.000 → 32.000,
  dua baris item (Mie Goreng 1×, Aqua 600 ml 1×), `transactions.amount` ikut 32.000.

**B4 — hari libur / penutupan per tanggal**

- Migrasi `closures` (`branch_id`, `room_id` nullable, `date`, `reason`; unik per cabang+room+tanggal).
- `ClosureService` dipakai di empat jalur: cek ketersediaan pelanggan, pembuatan booking,
  reschedule admin, dan (nanti) booking walk-in.
- Web: menu **Operasional → Hari libur** (tambah/hapus, admin cabang hanya cabangnya,
  mode “Semua cabang” diminta memilih cabang), `activity_logs` `closure.create`/`closure.delete`.

**Pengujian**

- `tests/Feature/AdminBookingEditTest.php` (7 tes): reschedule sukses + bukti reschedule row,
  tolak setelah check-in / di luar jam operasional / slot penuh, tambah-kurangi-hapus F&B
  dengan stok & total, tolak melebihi stok, dan pembayaran kembali `pending` saat total naik.
- `tests/Feature/AdminClosureTest.php` (6 tes): CRUD hari libur, duplikat ditolak, admin
  cabang tidak bisa menghapus milik cabang lain, libur memblokir ketersediaan + booking
  pelanggan, libur room hanya menyembunyikan room itu, dan libur memblokir reschedule.
- Suite penuh: **490 lulus / 2.395 asersi** (sebelumnya 484/2.369).

**Belum (sisa B)**

- **B3 booking walk-in oleh admin**: butuh kolom telepon pelanggan (tabel `users` belum punya
  `phone`) dan layar/form baru; belum dikerjakan.
- **B5 bukti pembayaran transfer manual**: butuh unggah berkas di aplikasi pelanggan;
  relevan hanya bila tidak memakai Midtrans; belum dikerjakan.

## Tahap 8.21 — B3: booking walk-in oleh admin (2026-12-05)

| | |
|---|---|
| Tujuan | Pelanggan yang datang langsung bisa dicatat di sistem (sebelumnya hanya bisa lewat aplikasi) |
| Status | **Selesai** — backend + web + API + aplikasi admin; teruji di perangkat |

**Data**

- Migrasi `2026_12_05_020000_add_phone_to_users_table.php`: kolom `users.phone`
  (tamu tanpa akun tetap bisa dihubungi/dicari kembali).
- `User` menerima `phone` di fillable.

**Logika (`App\Services\WalkInBooking`)**

- Satu transaksi DB: validasi jam operasional & larangan lewat tengah malam, hari libur
  (`ClosureService`), status/penutupan room, sisa unit (booking aktif + sesi berjalan),
  stok F&B (dikurangi), lalu membuat booking + item + transaksi + tiket sekaligus.
- Pelanggan: dicocokkan lewat **email** atau **telepon**; kalau tidak ada, dibuat akun tamu
  (`walkin+xxxx@walkin.playbook.local`, `role=user`, `status=active`, `email_verified_at` diisi)
  sehingga booking tetap punya pemilik dan muncul di riwayat.
- Pembayaran: `paid` → booking `confirmed`, transaksi `paid` + `paid_at`, tiket `paid`;
  `pending` → booking `pending`, tiket `unpaid`. `check_in_now` hanya berlaku bila lunas.
- Total = `room_price_per_hour × durasi + F&B`. Bundling belum didukung di jalur walk-in
  (dicatat sebagai batasan).
- `activity_logs` `booking.walkin`.

**Antarmuka**

- Web: tombol **Booking walk-in** di daftar booking → `admin/bookings/walk-in`
  (`GET` form, `POST` simpan, redirect ke detail booking). Rute walk-in diletakkan **di atas**
  `/bookings/{booking}` agar tidak tertangkap wildcard.
- API: `POST /api/v1/admin/bookings` → **201** dengan payload booking.
- Android: tombol **Booking baru (walk-in)** di layar Booking + form (nama, telepon, tanggal,
  jam, durasi, pilihan ruangan, lunas/belum, check-in langsung, stepper F&B).

**Pengujian**

- `tests/Feature/AdminWalkInBookingTest.php` (6 tes): booking lunas + pelanggan baru (stok,
  total, transaksi, tiket, phone, activity log), booking pending tanpa check-in, check-in
  langsung, pelanggan lama dipakai ulang lewat email (+phone terisi), slot penuh & hari libur
  ditolak, dan endpoint API admin **201**.
- Suite penuh: **496 lulus / 2.430 asersi**; route admin API **83** total (7 auth + 76).
- Perangkat (Poco M3 Pro): form tersimpan → `POST /api/v1/admin/bookings?branch_id=1`
  **201 Created** (637 ms); DB: `BK-TA3ZDYOIAO`, `confirmed`, total Rp19.000, pelanggan
  “Tamu Uji B3” + `phone 081200001111`, transaksi `paid`, tiket `paid`, tanpa check-in.

**B5 tidak dikerjakan (keputusan pemilik)**

Bukti pembayaran manual hanya relevan untuk transfer di luar gateway; alur pembayaran produk
ini memakai **Midtrans** (Snap + webhook), jadi tidak ada unggah bukti bayar.

## Tahap 8.22 — Paritas mobile: menu Hari tutup di aplikasi admin (2026-12-05)

| | |
|---|---|
| Tujuan | Menutup satu-satunya menu operasional web yang belum ada di aplikasi admin, supaya staf tidak perlu membuka laptop hanya untuk menandai tanggal libur |
| Status | **Selesai** (backend + aplikasi, diuji di perangkat Poco M3) |

**Backend**

- `App\Services\ClosureActions` (baru): aturan duplikat (per cabang + room + tanggal),
  pembuatan + `activity_logs` `closure.create`, penghapusan + `closure.delete`, dan bentuk
  payload JSON. Dipakai **web dan API** supaya tidak bercabang (A1/A6). Aturan yang tadinya
  ditulis langsung di `Admin\ClosureController` dipindah ke service ini.
- `App\Http\Requests\Admin\StoreClosureRequest` (baru): validasi bersama
  (`date` wajib `Y-m-d`, `room_id` opsional harus ada, `reason` maks 120).
- `App\Policies\ClosurePolicy` (baru): `viewAny`/`create` untuk admin, `delete` hanya cabang
  sendiri (super admin semua).
- API baru: `GET /api/v1/admin/closures?month=YYYY-MM`, `POST /api/v1/admin/closures`,
  `DELETE /api/v1/admin/closures/{closure}`. Ditolak 422 untuk duplikat, room cabang lain,
  dan mode “semua cabang”; 403 untuk hapus cabang lain (lihat `docs/api-admin.md` bagian 20).
- Route admin API menjadi **88**.

**Aplikasi**

- `data/admin/AdminClosureRepository.kt` + 3 endpoint di `AdminApi` + model
  `AdminClosure`/`AdminClosureRequest`.
- `ui/admin/AdminClosuresViewModel.kt`: daftar, form tambah (tanggal, cakupan, alasan),
  normalisasi tanggal (`2026-12-24`, `24-12-2026`, `20261224`), hapus, pesan server.
- `ui/admin/AdminClosuresScreen.kt`: daftar kartu (tanggal, cakupan, alasan, tombol Hapus +
  dialog konfirmasi) dan form tambah dengan radio “Seluruh cabang” atau satu room.
- Menu **Lainnya → Hari tutup** di `AdminShell` + `BackHandler` (form/daftar ditutup lebih
  dulu, bukan keluar aplikasi).

**Temuan saat uji perangkat (dan perbaikannya)**

1. **Crash** `IllegalStateException: Vertically scrollable component was measured with an
   infinity maximum height constraints` — form menambahkan `verticalScroll` di dalam
   `SubScreen` yang sudah scrollable. Perbaikan: hapus scroll bersarang.
2. **Radio room tidak bisa dipilih** karena hanya bulatan `RadioButton` yang bisa diketuk.
   Perbaikan: seluruh baris dibuat `clickable` (target sentuh lebih besar).

**Pengujian**

- `tests/Feature/Api/AdminClosureApiTest.php` (11 tes / 37 asersi): daftar ter-scope cabang,
  filter bulan, tambah seluruh cabang, tambah per room, duplikat 422, room cabang lain 422,
  format tanggal salah 422, mode semua cabang 422, hapus sendiri 200, hapus cabang lain 403,
  dan pelanggan 403.
- `tests/Feature/AdminClosureTest.php` (6 tes) tetap hijau setelah controller memakai service.
- Suite penuh: **511 lulus / 2.489 asersi**.
- Perangkat (M2103K19PG, Android 11): tambah “24-12-2026” (format Indonesia) → 201,
  tersimpan `2026-12-24` dan tampil `24-12-2026`; tambah ulang tanggal sama → pesan
  “Tanggal ini sudah ditandai tutup.”; tambah `27-12-2026` untuk room VVIP → kartu menampilkan
  `VVIP`; hapus lewat dialog → “Tanggal tutup dihapus.”, DB `closures` kembali 0. Bukti:
  `docs/screenshots/admin/16-hari-tutup.png`.

## Tahap 8.23 — Paritas mobile: Pengaturan aplikasi untuk super admin (2026-12-05)

| | |
|---|---|
| Tujuan | Menu web terakhir yang belum bisa dijalankan dari HP: super admin mengubah nama usaha, kontak CS, dan teks kebijakan langsung dari aplikasi |
| Status | **Selesai** (backend + aplikasi, diuji di perangkat Poco M3) |

**Backend**

- `App\Http\Requests\Admin\UpdateAppSettingsRequest` (baru): aturan validasi dipakai web +
  API (`business_name` wajib ≤ 80, `contact_email` email ≤ 120, dua kebijakan ≤ 1000),
  `authorize()` hanya super admin.
- `Admin\SettingController` memakai request itu (validasi inline dihapus).
- API baru: `GET /api/v1/admin/settings`, `PUT /api/v1/admin/settings` — memakai
  `App\Services\AppSettings` yang sama dengan web, jadi tidak ada logika ganda.
  Endpoint publik `GET /api/v1/app-settings` otomatis ikut berubah (dipakai dialog
  “Tentang PlayBook” di aplikasi pelanggan).
- Route admin API menjadi **88**.

**Aplikasi**

- `data/admin/AdminSettingsRepository.kt`, model `AdminAppSettings`, dua endpoint di `AdminApi`.
- `ui/admin/AdminSettingsViewModel.kt` + `ui/admin/AdminSettingsScreen.kt`: lima kolom
  (nama usaha, telepon/WA, email, kebijakan pembatalan, kebijakan check-in) + Simpan.
- Menu **Lainnya → Pengaturan aplikasi** hanya untuk super admin (`AdminShell`), ikut
  `BackHandler`.

**Pengujian**

- `tests/Feature/Api/AdminSettingsApiTest.php` (4 tes): super admin baca, super admin ubah
  dan endpoint publik ikut berubah, nama usaha kosong/email salah 422, admin cabang 403
  untuk baca dan tulis.
- `tests/Feature/AdminSettingsTest.php` (5 tes) tetap hijau setelah validasi pindah ke request.
- Suite penuh: **511 lulus / 2.489 asersi**.
- Perangkat (M2103K19PG): layar memuat nilai tersimpan (`PlayBook`, `0812-3456-7890`,
  `cs@playbook.local`); ubah nama → **“Pengaturan aplikasi disimpan.”** dan DB
  `settings.business_name` ikut berubah; nama dikosongkan → ditolak “Nama usaha wajib diisi.”;
  nama dikembalikan `PlayBook` → tersimpan lagi. Bukti:
  `docs/screenshots/admin/17-pengaturan-aplikasi.png`.

## Tahap 8.24 — Paritas A1: ubah peran & cabang staf dari aplikasi (2026-12-05)

| | |
|---|---|
| Tujuan | Menutup celah A1: peran/cabang staf admin tadinya hanya bisa diubah dari web; HP hanya bisa membuat staf + reset 2FA |
| Status | **Selesai** (aplikasi saja; backend & 15 tes sudah ada) |

**Aplikasi**

- `PATCH /api/v1/admin/staff/{user}` dipanggil dari HP (`AdminApi.updateStaff`,
  `AdminUserRepository.updateStaff`, model `AdminStaffUpdateRequest`).
- Layar **Pengguna → detail akun staf** kini punya blok **Peran staf**: chip
  `Admin cabang` / `Super admin`, chip **Cabang** (muncul hanya untuk admin cabang), dan
  tombol **Simpan peran & cabang**. Akun pelanggan tetap memakai chip peran lama.
- Draf peran/cabang disimpan di ViewModel (`staffRole`, `staffBranchId`) dan diisi ulang
  setiap detail dibuka; setelah simpan, daftar + detail dimuat ulang supaya cabang dan
  riwayat ikut segar.
- Tombol **+ Staf** dan blok peran staf hanya tampil untuk **super admin** (server memang
  menolak admin cabang dengan 403 lewat `BranchPolicy`); admin cabang melihat keterangan
  “Peran staf diatur super admin”.

**Pengujian**

- Backend tidak berubah: `tests/Feature/Api/AdminStaffApiTest.php` (15 tes) tetap hijau —
  termasuk promosi ke super admin, perpindahan cabang, tolak ubah peran sendiri, dan
  super admin terakhir tidak boleh diturunkan.
- Suite penuh: **511 lulus / 2.489 asersi**.
- Perangkat (M2103K19PG, super admin): Pengguna → cari staf uji #50 (admin cabang Sedati) →
  pindah ke **PlayBook Gedangan** → **Simpan** → `PATCH /admin/staff/50` sukses, DB
  `branch_id` 2 → 1, `activity_logs` “Peran uji.staf.a1@playbook.local diubah menjadi admin.”;
  ubah ke **Super admin** → DB `role=super_admin`, `branch_id=NULL`, blok Cabang otomatis
  hilang; **Hapus pengguna** → akun uji hilang, sisa 3 akun admin asli.
  Bukti: `docs/screenshots/admin/18-peran-staf.png`.

## Tahap 8.25 — Paritas A2/A3: kode pemulihan (ternyata sudah ada) + cabut semua sesi (2026-12-05)

| | |
|---|---|
| Tujuan | Menutup dua butir terakhir daftar A (keamanan akun staf) |
| Status | **A2 tidak perlu dikerjakan** (sudah paritas); **A3 selesai** |

**A2 — kode pemulihan 2FA: sudah paritas**

Diperiksa ulang: halaman web `admin/two-factor/recovery-codes` hanya menampilkan kode
**sekali**, tepat setelah aktivasi (`AdminAuthController::showRecoveryCodes` membaca sesi
`SESSION_RECOVERY_CODES`). Aplikasi sudah melakukan hal yang sama:
`AdminAuthRepository.confirmSetup` meneruskan `data.recovery_codes` dari
`POST /api/v1/admin/auth/setup`, lalu `AdminApp` menampilkan dialog “Simpan kode pemulihan”
dengan tombol “Sudah saya simpan”. Login memakai kode pemulihan juga sudah ada
(`POST /admin/auth/recovery` + kolom “Ponsel hilang? Pakai kode pemulihan”).
Jadi **tidak ada celah**; catatan sebelumnya dikoreksi.

**A3 — keluar dari semua perangkat**

- Endpoint `POST /api/v1/admin/auth/logout-all` (sudah ada di server) kini dipakai aplikasi:
  `AdminAuthApi.logoutAll`, `AdminAuthRepository.logoutAll`, `AdminViewModel.logoutAll`.
- Menu **Lainnya → Keluar dari semua perangkat** dengan dialog konfirmasi
  (“Cabut semua sesi”); setelah sukses sesi lokal dibersihkan dan layar login admin muncul.
- Catatan: fitur ini **tidak ada di web**, jadi ini kelebihan aplikasi, bukan paritas.

**Pengujian**

- Perangkat (M2103K19PG, super admin): sebelum uji 3 token aktif →
  tekan **Cabut semua sesi** → layar login admin muncul, `personal_access_tokens` untuk akun
  itu **0**, `activity_logs` mencatat `admin.logout_all`.
- Backend tidak berubah (511 tes tetap hijau).

## Tahap 8.26 — Paritas B: pencarian & filter daftar di aplikasi (2026-12-05)

| | |
|---|---|
| Tujuan | Menutup butir B: daftar Booking, Tiket, Transaksi, Pengguna, dan Ruangan di HP kini punya pencarian/filter yang sama dengan web |
| Status | **Selesai** (1 bug server ditemukan lewat uji ini) |

**Booking**

- Kolom **Cari kode booking, nama, atau email** di atas chip status; nilai dikirim sebagai `q`
  (server juga mencocokkan nama pelanggan, lebih luas daripada web yang hanya email).
- Hasil di perangkat: “34 booking” → “1 booking” saat mencari `BK-TA3Z`.

**Tiket**

- Tambah **pencarian** (`q`), **tanggal kunjungan** (satu kolom → `date_from`+`date_to` hari
  yang sama), dan chip **status pembayaran** (`unpaid/paid/used`) di samping chip tahap.
- Hasil di perangkat: 34 → **3 tiket** untuk `2026-12-06`, lalu **1 tiket** setelah chip
  **Lunas** ditekan.

**Transaksi**

- Tambah **rentang tanggal bayar**, chip **metode** (`cash_at_counter`, `gopay`, `midtrans`),
  dan **pencarian**; label dibuat eksplisit (“Dari/Sampai tgl bayar”) + catatan bahwa filter
  tanggal memakai `paid_at` sehingga transaksi belum lunas tidak ikut.
- **Bug server ditemukan**: `TransactionActions::filteredQuery()` hanya membaca `search`,
  padahal API memvalidasi `q` — akibatnya pencarian dari HP tidak menyaring apa pun.
  Perbaikan: `q` dan `search` sama-sama dipakai (`AdminTransactionApiTest` +1 tes).
- Hasil di perangkat: 34 → **3 transaksi** (05-12-2026), chip **Tunai di kasir** tetap 3
  (sesuai DB), pencarian `ZZZ` → **0**.

**Pengguna**

- Tidak ada filter peran/status di web (nama `role`/`status` pada halaman web adalah form
  ubah per baris), jadi tidak ditambah di HP. Yang diperbaiki justru **aturan cakupan**:
  `GET /admin/users` untuk admin cabang kini hanya mengembalikan `role=user`, sama seperti
  web, sehingga daftar staf tidak lagi terlihat oleh admin cabang (`AdminUserApiTest` +2 tes).

**Ruangan**

- `GET /admin/rooms` menerima `q`/`search` (nama atau tipe) dan `status`; status tak dikenal
  ditolak **422** supaya tidak diam-diam mengembalikan semua data.
- Aplikasi: kolom **Cari room** + chip status (Semua/Tersedia/Perbaikan/Tidak tersedia).
- Hasil di perangkat: 6 → **2 room** saat mencari `VVIP`, dan chip **Perbaikan** → 0 room.
  Pesan kosong dibedakan: “Belum ada room di cabang ini” vs “Tidak ada room yang cocok dengan
  pencarian/filter”.

**Pesan kosong yang lebih jujur**

Kartu kosong di Booking dan Tiket kini membedakan “belum ada data” dari “tidak ada yang cocok
dengan filter”, supaya staf tidak menyimpulkan cabangnya kosong padahal filternya menyala.

**Pengujian**

- Backend: **515 lulus / 2.505 asersi** (sebelumnya 511/2.489). Tes baru:
  `AdminTransactionApiTest::test_search_parameter_q_filters_transactions`,
  `AdminRoomApiTest::test_list_supports_search_and_status_filters`,
  `AdminUserApiTest::test_branch_admin_list_excludes_staff_accounts`,
  `AdminUserApiTest::test_super_admin_list_still_includes_staff_accounts`.
- Perangkat (M2103K19PG): angka-angka di atas; bukti
  `docs/screenshots/admin/19-filter-transaksi.png`, `20-filter-tiket.png`,
  `21-filter-ruangan.png`.
