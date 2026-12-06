# Kontrak API Admin Mobile

Dokumen ini melanjutkan `docs/rencana-admin-mobile.md`. Isinya kontrak untuk kelompok endpoint
admin yang dipakai aplikasi Android. Semua aturan diambil dari kode yang **sudah ada**
(`routes/api.php`, `app/Http/Controllers/Admin/*`, `app/Http/Requests/Admin/*`), bukan asumsi.

| | |
|---|---|
| Versi | 1.0 |
| Tanggal | 2026-12-03 |
| Prasyarat | `docs/rencana-admin-mobile.md` |
| Status | Implementasi selesai (G1–G5) — lihat status terkini di §19.1 |

---

## 0. Aturan umum

### 0.1 Base URL

Prefix dari `app/Providers/RouteServiceProvider.php:33` adalah `api/v1`.
Jadi seluruh endpoint di dokumen ini berawalan **`/api/v1/admin`**.

### 0.2 Autentikasi

| Grup | Middleware |
|---|---|
| `auth/*` | `throttle:admin-login`, `throttle:admin-2fa` |
| selain `auth/*` | `auth:sanctum`, `admin`, **`admin.2fa`**, **`branch.scope`** |

Dua middleware bercetak tebal **belum terpasang** di grup API saat ini
(`routes/api.php:60` hanya memakai `auth:sanctum` + `admin`). Ini perbaikan keamanan
yang harus selesai sebelum aplikasi admin dipakai.

- Header: `Authorization: Bearer <token>`
- Token ability: `admin`. Akun `role=user` tidak boleh menerima ability ini.
- Token admin disimpan terpisah dari token customer di perangkat.
- **Isolasi ability:** middleware `admin` wajib memeriksa `tokenCan('admin')`, bukan hanya
  keberadaan token. Token `two-factor:pending` harus **ditolak 403** di seluruh endpoint
  selain `auth/two-factor` dan `auth/recovery`.

### 0.3 Amplop respons

```json
{ "success": true, "data": {}, "message": "opsional" }
```

Error validasi memakai format Laravel standar:

```json
{ "message": "The given data was invalid.", "errors": { "field": ["pesan"] } }
```

### 0.4 Kode status

| Kode | Dipakai untuk |
|---|---|
| 200 | Sukses baca/ubah |
| 201 | Sukses membuat resource |
| 401 | Token tidak ada / kedaluwarsa |
| 403 | Role tidak berhak atau cabang tidak cocok |
| 404 | Resource tidak ada |
| 422 | Validasi gagal atau aturan bisnis ditolak |
| 429 | Rate limit login/2FA |

**409 Conflict tidak dipakai.** Semua penolakan aturan bisnis memakai 422 dengan
`{ "success": false, "message": "..." }`, mengikuti gaya `CheckInController` dan `TicketController`.

### 0.5 Aturan scope cabang

| Peran | Data yang boleh diakses |
|---|---|
| `super_admin` | semua cabang; boleh memilih satu cabang aktif |
| `admin` | hanya `branch_id` miliknya (pivot `branch_admin`) |
| `user` | ditolak 403 di seluruh `/admin/*` |

Aturan wajib:

1. Filter `branch_id` di **query**, memakai `BranchContext::scope()` / `scopeRelation()`.
2. `branch_id` untuk admin diambil dari token/sesi, **bukan** dari body request.
3. `branch_id` dari client hanya dihormati bila pemanggil `super_admin`.
4. Resource milik cabang lain yang diakses lewat route model binding → **403** (Policy),
   bukan 404. Jangan bocorkan keberadaan data.
5. Pencarian berdasarkan kode tanpa binding (`check-in/lookup`) → **422** dengan pesan
   "bukan cabang Anda", mengikuti kode yang sudah ada di `CheckInController`.
6. Pada endpoint tulis, `isAllBranches()` → 422 dengan pesan
   "Pilih salah satu cabang di menu atas." (mengikuti `CheckInController::allBranchesScanResponse`).

---

## 1. Autentikasi admin — semua **BARU**

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/auth/login` | Email + password → `challenge_token` |
| POST | `/auth/two-factor` | Kode TOTP → token Sanctum |
| POST | `/auth/recovery` | Kode pemulihan sekali pakai |
| GET | `/auth/setup` | Secret + URI `otpauth://` untuk enrollment |
| POST | `/auth/setup` | Konfirmasi enrollment |
| POST | `/auth/logout` | Cabut token aktif |
| POST | `/auth/logout-all` | Cabut semua token admin user |

**POST `/auth/login`**

```json
{ "email": "admin@bookplay.test", "password": "rahasia" }
```

- `200` → `{ "success": true, "data": { "two_factor_required": true, "challenge_token": "..." } }`
- `422` → `admin_requires_console` (bukan admin aktif / admin tanpa cabang)
- `401` → kredensial salah
- `429` → melebihi `throttle:admin-login`

**POST `/auth/two-factor`**

```json
{ "challenge_token": "...", "code": "123456" }
```

- `200` → `{ "success": true, "data": { "token": "...", "user": {} } }`
- `422` → kode salah, kedaluwarsa, atau sudah dipakai
  (`AdminAuthController.php:231` menolak TOTP dari slice waktu yang sama)

**POST `/auth/recovery`**

```json
{ "challenge_token": "...", "recovery_code": "xxxx-xxxx" }
```

**Bentuk `challenge_token` (dikunci):** token Sanctum ber-ability **`two-factor:pending`**,
berumur 5 menit, disimpan di tabel `personal_access_tokens`, dan **dihapus** (`delete()`)
tepat setelah dipakai untuk `two-factor` atau `recovery`.

Alur:

1. `auth/login` membuat token `two-factor:pending` → kembalikan sebagai `challenge_token`.
2. `auth/two-factor` memvalidasi TOTP, lalu **mencabut** token pending tersebut.
3. Token `admin` baru diterbitkan hanya jika langkah 2 sukses.

Konsekuensi keamanan: middleware `admin` harus menolak token `two-factor:pending` (lihat 0.2),
jika tidak, token setengah jadi bisa dipakai membuka endpoint admin.

**Catatan implementasi:** `AdminAuthController::store()` saat ini berbasis sesi
(`SESSION_USER`, `SESSION_BRANCH`). Versi API harus memakai token, bukan sesi.
Logika verifikasi TOTP di `TotpService` dapat dipakai ulang apa adanya.

---

## 2. Dashboard — **SUDAH**

| Method | Endpoint | Status |
|---|---|---|
| GET | `/dashboard/summary` | Sudah — `AdminDashboardApiTest` |

Query: `?date=YYYY-MM-DD` (default hari ini), `?branch_id=` (hanya superadmin).
```json
{
  "success": true,
  "data": {
    "branch": { "id": 1, "name": "Gedangan", "code": "PSB-GDG" },
    "today": {
      "date": "2026-12-03",
      "bookings": 12, "pending_bookings": 2, "occupied_rooms": 3,
      "rooms_count": 8, "active_rooms": 6, "revenue": 1250000,
      "bookings_delta": 3, "revenue_delta": -4.5
    },
    "branch_stats": [ { "branch_id": 1, "name": "Gedangan", "code": "PSB-GDG", "revenue": 900000 } ]
  }
}
```

Field mengikuti `DashboardController`: `revenueToday`, `bookingsToday`,
`pendingBookings`, `occupiedRooms`, `roomsCount`, `revenueDelta`, `branchStats`.
Angka dihitung satu sumber: `App\Services\DashboardSummary` (dipakai web + API).
`branch_stats` hanya terisi untuk `super_admin`; admin cabang menerima `[]`.

Tambahan dari kontrak awal (aditif, tidak mengubah field lama): `today.date`,
`today.active_rooms`, `today.revenue_delta`, serta `name`/`code` pada tiap baris
`branch_stats`. `branch` bernilai `null` saat super admin berada di mode semua cabang.

`branch_id` di query **hanya dihormati untuk super admin** (`0` = semua cabang);
admin cabang selalu memakai cabang dari token. Nilai yang tidak dikenal → `422`
"Cabang tidak ditemukan."

Di aplikasi mobile, pemilih tanggal dashboard menyusul di G5 bersama Laporan;
layar G3 menampilkan hari ini dan tombol muat ulang.

---

## 3. Booking

| Method | Endpoint | Status |
|---|---|---|
| GET | `/bookings` | Sudah — `AdminBookingApiTest` |
| GET | `/bookings/{booking}` | Sudah — `AdminBookingApiTest` |
| PATCH | `/bookings/{booking}/status` | Sudah — `AdminBookingApiTest` |
| PATCH | `/bookings/{booking}/payment` | Sudah — `AdminBookingApiTest` |
| POST | `/bookings/{booking}/cancel` | Sudah — `AdminBookingApiTest` |
| POST | `/bookings/{booking}/resend-receipt` | Sudah — `AdminBookingApiTest` |

Query list: `?status=`, `?payment_status=`, `?date_from=`, `?date_to=`, `?q=`, `?page=`, `?per_page=`.

**Status** — `UpdateBookingStatusRequest`:

```json
{ "status": "pending|confirmed|completed|cancelled" }
```

**Pembayaran** — `UpdateBookingPaymentRequest`:

```json
{ "payment_status": "pending|paid|failed|refunded|expired", "payment_method": "cash" }
```

`201` tidak dipakai di grup ini. `403` bila booking milik cabang lain.
`422` bila transisi tidak sah.

---

## 4. Check-in / scan

| Method | Endpoint | Status |
|---|---|---|
| GET | `/check-in/ready` | Baru — `AdminCheckInApiTest` |
| POST | `/check-in/lookup` | Sudah — `AdminCheckInApiTest` |
| POST | `/bookings/{booking}/check-in` | Sudah — `AdminCheckInApiTest` |
| POST | `/bookings/{booking}/allow-scan` | Sudah — `AdminCheckInApiTest` |
| POST | `/bookings/{booking}/revoke-scan` | Sudah — `AdminCheckInApiTest` |

`check-in/ready` mengembalikan booking yang menunggu scan (maks 5, query yang sama
dengan daftar "Menunggu check-in" di web):

```json
{
  "success": true,
  "data": [
    { "id": 175, "booking_code": "BK-ABC123", "customer": "Rina", "room": "REGULAR",
      "booking_date": "2026-12-06", "start_time": "00:14", "payment_status": "paid" }
  ]
}
```

Berbasis **booking**, bukan tiket, supaya booking yang baru lunas dan belum punya baris
tiket tetap tampil. Mode "semua cabang" → `data: []` + pesan "Pilih cabang…".

Route API menunjuk langsung ke `App\Http\Controllers\Admin\CheckInController` (controller
web yang sama), jadi aturan bisnis, Policy, dan pesan error tidak bercabang dua.

Bentuk respons (mengikuti controller, bukan amplop `data`):

```json
{ "success": true, "message": "Check-in berhasil.", "booking": { "id": 162, "booking_code": "BK-...", "already_used": false } }
```

`lookup` mengirim `{ "success": true, "booking": { ... } }` tanpa `message`.
Objek `booking` sama dengan `CheckInController::bookingPayload()` — termasuk
`can_check_in`, `check_in_too_early`, `check_in_message`, `can_scan_unpaid`,
`already_used`, dan `used_message`.

- `lookup` body `{ "code": "PSB-XXXX" }`
  - `200` → data booking
  - `404` → "Booking tidak ditemukan."
  - `422` → booking ada tetapi milik cabang lain
- `check-in` tanpa body
  - `200` → tiket terpakai
  - `422` → sudah check-in / belum lunas tanpa izin / belum waktunya
- `allow-scan` / `revoke-scan` tanpa body
  - `200` → status izin terbaru
  - `422` → tiket sudah dipindai, izin tidak bisa diubah
- Semua endpoint menolak `isAllBranches()` dengan `422`.

Perilaku ini **sudah ada** di `CheckInController`; yang baru hanya pembungkus JSON-nya.

---

## 5. Tiket

| Method | Endpoint | Status |
|---|---|---|
| GET | `/tickets` | Sudah — `AdminTicketApiTest` |
| GET | `/tickets/{ticket}` | Sudah — `AdminTicketApiTest` |
| POST | `/tickets/{ticket}/check-out` | Sudah — `AdminTicketApiTest` |

Query: `?status=`, `?date_from=`, `?date_to=`, `?q=`.

`POST check-out` tanpa body:

- `200` sukses
- `422` "Tiket belum check-in." atau "Tiket sudah check-out."
  (`TicketController.php:105-116`)

Query tambahan yang dipakai aplikasi: `?stage=ready|playing|done|all`
(default aplikasi `all`, sedangkan web default `ready`).

Payload memakai `data.data` (paginasi Laravel) dengan tiap baris:
`id`, `ticket_code`, `status`, `checked_in_at`, `checked_out_at`,
`can_check_out`, dan `booking` (booking_code, customer, room, branch,
booking_date, start_time/end_time, payment_status).

---

## 6. Transaksi

| Method | Endpoint | Status |
|---|---|---|
| GET | `/transactions` | Sudah — `AdminTransactionApiTest` |
| GET | `/transactions/{transaction}` | Sudah — `AdminTransactionApiTest` |
| PATCH | `/transactions/{transaction}/status` | Sudah — `AdminTransactionApiTest` |

Query: `?payment_status=`, `?payment_method=`, `?date_from=`, `?date_to=`.

Payload mengikuti `TransactionController.php:98`:

```json
{ "payment_status": "pending|paid|failed|refunded|expired", "payment_method": "cash" }
```

Efek samping yang harus dipertahankan: saat `paid`,
booking menjadi `confirmed` dan tiket menjadi `paid`.

Efek samping itu sekarang ada di satu service `App\Services\TransactionActions`
(`reconcile`) yang dipakai web admin dan API — termasuk activity log, broadcast,
dan email notifikasi cabang saat transisi pertama ke `paid`.

Respons daftar/detail menambahkan `amount_matches` (nominal transaksi == total
booking) supaya aplikasi bisa menandai ketidakcocokan tanpa menghitung ulang.

---

**Pencarian transaksi:** `q` (aplikasi) dan `search` (web) sama-sama diterima dan menyaring
`booking_code`, nama pelanggan, dan email. Rentang tanggal memakai `date_from`/`date_to`
(alias web: `start_date`/`end_date`) dan **berdasarkan `paid_at`** — transaksi yang belum
lunas tidak ikut saat filter tanggal dipakai.

## 7. Ruangan

| Method | Endpoint | Status |
|---|---|---|
| GET | `/rooms` | Sudah — `AdminRoomApiTest` |
| POST | `/rooms` | Sudah — `AdminRoomApiTest` |
| GET | `/rooms/{room}` | Sudah — `AdminRoomApiTest` |
| PUT | `/rooms/{room}` | Sudah — `AdminRoomApiTest` |
| DELETE | `/rooms/{room}` | Sudah — `AdminRoomApiTest` |
| POST | `/rooms/{room}/photos` | Sudah — `AdminRoomPhotoApiTest` |
| POST | `/rooms/{room}/photos/{photo}/cover` | Sudah — `AdminRoomPhotoApiTest` |
| POST | `/rooms/{room}/photos/{photo}/move` | Sudah — `AdminRoomPhotoApiTest` |
| DELETE | `/rooms/{room}/photos/{photo}` | Sudah — `AdminRoomPhotoApiTest` |

Payload (`StoreRoomRequest` / `UpdateRoomRequest`):

```json
{
  "name": "VIP 1",
  "type": "Regular",
  "room_category_id": 1,
  "price_per_hour": 25000,
  "quantity": 1,
  "status": "Available|Maintenance|Unavailable",
  "is_closed": false
}
```

- `type` wajib bila `room_category_id` kosong. (Diuji: tanpa kategori dan tanpa `type`
  → `422` pada `name` + `type`.)
- `branch_id` diisi server dari token; `branch_id` dari body hanya dihormati untuk
  super admin (`AdminRoomApiTest`).
- Hapus room yang punya riwayat booking **tidak** menghapus baris: room dinonaktifkan
  (`is_closed = true`, status `Unavailable`) dan `200` mengembalikan room terbaru.
- Detail room mengembalikan `photos[]` + `cover_url` relatif, dan objek `category`.
- Upload foto: `multipart/form-data`, field `photos[]`,
  `mimes:jpg,jpeg,png,webp`, ukuran mengikuti `config` batas unggah.
- `201` untuk create, `200` untuk update.
- Unggah foto menjawab `201` `{ success, message, data: { uploaded, photos[], cover_url } }`;
  cover/geser/hapus menjawab `200` dengan `data.photos[]` terbaru. Foto pertama otomatis
  menjadi cover; menghapus cover memindahkan cover ke foto berikutnya.
- `move` body `{ "direction": "up|down" }`, selain itu `422`.
- Foto milik room lain lewat `{photo}` → `404`; room cabang lain → `403` (Policy).

---

**Filter daftar ruangan (paritas web)**

`GET /admin/rooms` menerima `q` (atau `search`) untuk nama/tipe dan `status`
(`available|maintenance|unavailable`, huruf besar juga diterima). Status lain → **422**.
Contoh: `GET /admin/rooms?q=vvip&status=available`.

## 8. Kategori ruangan & fasilitas

| Method | Endpoint | Status |
|---|---|---|
| GET/POST | `/room-categories` | Sudah — `AdminRoomCategoryApiTest` |
| PUT/DELETE | `/room-categories/{roomCategory}` | Sudah — `AdminRoomCategoryApiTest` |
| GET/POST | `/room-categories/{roomCategory}/facilities` | Sudah — `AdminRoomCategoryApiTest` |
| PUT/DELETE | `.../facilities/{facility}` | Sudah — `AdminRoomCategoryApiTest` |
| POST | `.../facilities/reorder` | Sudah — `AdminRoomCategoryApiTest` |

Payload kategori (`StoreRoomCategoryRequest`):
`name`, `is_active`, `tv_size_inch`, `playstation_count`, `controller_count`,
`seat_type`, `description`, `privacy_type` (`shared|private`), `additional_facilities`.

Payload fasilitas (`StoreRoomFacilityRequest`): `name`, `description`, `icon`, `is_active`.

`reorder`: `{ "ids": [3,1,2] }`.

Catatan perilaku:

- Kategori bersifat **global** (tidak per cabang), jadi tidak ada `branch_id` dan tetap bisa
  dikelola dalam mode "semua cabang".
- Respons `GET /room-categories` menyertakan `rooms_count`, `bundles_count`, `facilities_count`
  — angka yang sama dengan kolom di web.
- `DELETE /room-categories/{id}` **tidak menghapus baris**: kategori dinonaktifkan
  (`is_active = false`, `200`) dan pesannya menyebut berapa room/bundling yang tetap memakainya.
  Ini perbaikan G4 — sebelumnya route ini menunjuk method yang belum ada (500).
- `price_per_hour` kategori kini **tersimpan** saat create/update (sebelumnya diabaikan
  karena tidak ada di aturan validasi, baik web maupun API) — `AdminRoomCategoryTest`.
- Fasilitas baru otomatis memperoleh `sort_order = max + 1`; `PUT`/`DELETE` fasilitas milik
  kategori lain → `404`.

---

## 9. F&B

| Method | Endpoint | Status |
|---|---|---|
| GET/POST | `/fnb/categories` | Sudah — `AdminFnbApiTest` |
| PUT | `/fnb/categories/{category}` | Baru (G4) — `AdminFnbApiTest` |
| DELETE | `/fnb/categories/{category}` | Sudah — `AdminFnbApiTest` (nonaktifkan) |
| GET/POST | `/fnb/items` | Sudah — `AdminFnbApiTest` |
| GET | `/fnb/items/{item}` | Baru (G4) — `AdminFnbApiTest` |
| PUT/DELETE | `/fnb/items/{item}` | Sudah — `AdminFnbApiTest` |

Payload item (`StoreFnbItemRequest`):
`category_id`, `name`, `price`, `quantity`, `is_available`.

**Keputusan (dikunci): foto item F&B tidak dibuat.** Hanya foto ruangan yang masuk scope
mobile. Item F&B dikelola tanpa gambar; jika suatu saat perlu, tambahkan endpoint terpisah
`POST /fnb/items/{item}/photo` di luar TA ini.

Perbaikan G4 (paritas web):

- `DELETE /fnb/categories/{id}` dulu **hard delete** kategori + item dan `422` bila ada
  riwayat, sedangkan web selalu **menonaktifkan**. Sekarang keduanya memakai
  `App\Services\FnbCategoryActions`: kategori `is_active = false`, semua item
  `is_available = false`, `200` + pesan "Category X deactivated. N menu item(s) were also
  deactivated."
- Body item menerima **`category_id`** (kontrak & form web). Sebelumnya API hanya menerima
  `fnb_category_id` sehingga payload `category_id` ditolak `422`.
- `DELETE /fnb/items/{id}` memeriksa riwayat lebih dulu lalu `authorize('deactivate')`,
  sama dengan web — item beriwayat dinonaktifkan (`200`), bukan `403`.

---

## 10. Bundling

| Method | Endpoint | Status |
|---|---|---|
| GET/POST | `/bundles` | Sudah — `AdminBundleApiTest` |
| GET | `/bundles/{bundle}` | Baru (G4) — `AdminBundleApiTest` |
| PUT | `/bundles/{bundle}` | Baru (G4) — `AdminBundleApiTest` |
| DELETE | `/bundles/{bundle}` | Sudah — `AdminBundleApiTest` (nonaktifkan bila beriwayat) |

Payload (`StoreBundleRequest`): `name`, `included_description`, `price`,
`room_category_id`, `duration_hours`, `is_active`, `fnb_items[]`.

`fnb_items`: `[{ "fnb_item_id": 1, "quantity": 2 }]`.
`room_type` wajib bila `room_category_id` kosong.

Perbaikan G4 (paritas web):

- Logika bundling dipindah ke `App\Services\BundleActions` (`withCategory`, `syncFnbItems`),
  dipakai web `BundleController` **dan** API — tipe room & daftar item F&B tidak bisa lagi
  berbeda antara dua kanal.
- `storeBundle` di API dulu **mengabaikan `fnb_items`** sehingga item yang dicentang di form
  mobile hilang tanpa pesan. Sekarang disinkronkan (`bundle_fnb_items`, beserta `quantity`).
- `PUT /bundles/{id}` dan `GET /bundles/{id}` ditambahkan (web sudah punya form ubah).
- `DELETE /bundles/{id}` dulu `authorize('delete')` lebih dulu → bundle beriwayat `403`,
  padahal web menonaktifkan. Sekarang cek riwayat dulu lalu `authorize('deactivate')` →
  `200` dengan `is_active = false` + pesan "Bundle X was deactivated because it has booking
  history." Ekspektasi tes lama yang mengunci `403` ikut diperbaiki.
- `GET /bundles` menyertakan `fnb_items[]`, `category`, dan `bookings_count`.

**Keputusan (dikunci): foto item F&B tidak dibuat.** Hanya foto ruangan yang masuk scope
mobile. Item F&B dikelola tanpa gambar; jika suatu saat perlu, tambahkan endpoint terpisah
`POST /fnb/items/{item}/photo` di luar TA ini.

---

## 11. Jam operasional

| Method | Endpoint | Status |
|---|---|---|
| GET | `/operating-hours` | Sudah — `AdminOperatingHourApiTest` |
| POST | `/operating-hours` | Sudah — `AdminOperatingHourApiTest` |
| PUT | `/operating-hours/{operatingHour}` | Sudah — `AdminOperatingHourApiTest` |
| DELETE | `/operating-hours/{operatingHour}` | Sudah — `AdminOperatingHourApiTest` |

Payload (`StoreOperatingHourRequest`): `day_of_week` (0–6), `open_time` (`H:i`),
`close_time` (`H:i`), `is_open`.

Unik per cabang pada `(branch_id, day_of_week)` → `422` bila duplikat.
Validasi ini sudah memakai `BranchContext` di FormRequest — pertahankan.

Perbaikan G5 (paritas web):

- Aturan hari & penghapusan dipindah ke `App\Services\OperatingHourActions`
  (`DAY_NAMES`, `normalize`, `duplicateExists`, `delete`) — dipakai web
  `OperatingHourController` **dan** API.
- `POST`/`DELETE` belum ada di API → ditambahkan. Hari tutup menyimpan
  `open_time`/`close_time` null; hapus baris = booking hari itu ditolak dengan pesan
  yang sama dengan web.
- `day_names` dikirim sebagai **array** (`array_values`) — tanpa itu PHP
  men-serialisasi kunci 0..6 menjadi list dan klien gagal parse.
- Waktu di respons dipangkas ke `H:i` (`hoursPayload`), karena kolom `time`
  mengembalikan `10:00:00` sehingga form mobile menolak nilai lama.

---

## 12. Laporan

| Method | Endpoint | Status |
|---|---|---|
| GET | `/reports` | Sudah — `AdminReportApiTest` |
| GET | `/reports/export-csv` | Sudah — `AdminReportApiTest` |
| GET | `/reports/export-pdf` | Sudah — `AdminReportApiTest` |

Query: `?date_from=`, `?date_to=`, `?branch_id=` (superadmin).
Export: `200` dengan `Content-Type: text/csv` / `application/pdf` dan
`Content-Disposition: attachment` (`ReportController.php:189`, `:250`).

Di Android: unduh ke cache → buka lewat share sheet. Jangan render PDF di WebView.

Perbaikan G5 (paritas web):

- Logika ringkasan dipindah ke `App\Services\ReportSummary` (`filters`, `data`,
  `csvRows`, `pdfData`) — dipakai web `ReportController` **dan** API, jadi angka,
  isi CSV, dan PDF tidak bisa berbeda.
- **Bug rentang tanggal**: `bookings.booking_date` bertipe **datetime**, sedangkan filter
  membandingkannya dengan string tanggal (`2026-12-04`) sehingga booking **hari itu
  terbuang** (pendapatan hari berjalan selalu 0, di web juga). Sekarang memakai
  `Y-m-d H:i:s` di kedua ujung rentang.
- Filter `status` hanya memengaruhi hitungan booking/okupansi; pendapatan tetap dari
  transaksi `paid` di rentang yang sama (perilaku web dipertahankan).
- Export API memakai respons streaming dengan header `Content-Disposition` sama
  seperti web (`laporan-<awal>_<akhir>.csv|pdf`).

---

## 13. Pengguna (superadmin)

| Method | Endpoint | Status |
|---|---|---|
| GET | `/users` | Sudah — `AdminUserApiTest` (`?q=` + `bookings_count`) |
| GET | `/users/{user}` | Sudah — `AdminUserApiTest` (booking ter-scope cabang) |
| PATCH | `/users/{user}/role` | Sudah — `AdminUserApiTest` |
| PATCH | `/users/{user}/status` | Sudah — `AdminUserApiTest` |
| DELETE | `/users/{user}` | Sudah — `AdminUserApiTest` (ikut hapus booking) |

Cakupan daftar: **admin cabang hanya melihat akun `role=user`** (sama seperti halaman web
Pengguna); super admin melihat semua akun termasuk staf.

Payload role: `{ "role": "user|admin|super_admin" }`.
Payload status: `{ "status": "pending|active|inactive" }`.
Guard superadmin terakhir → `422` (`StaffController.php:52-59` memakai pola yang sama).

---

## 14. Log aktivitas (superadmin)

| Method | Endpoint | Status |
|---|---|---|
| GET | `/activity-logs` | Sudah — `AdminActivityLogApiTest` |

Query: `?action=`, `?actor_id=`, `?date_from=`, `?date_to=`, `?page=`, `?per_page=`.
`ActivityLogController.php:19` memakai `abort_unless(isAdmin(), 403)`; di API harus
dipersempit menjadi superadmin saja.

Perbaikan G5 (paritas web):

- **Bug otorisasi**: tidak ada `App\Policies\ActivityLogPolicy`, sehingga
  `Gate::authorize('viewAny', ActivityLog::class)` selalu `403` di API (web lolos karena
  memakai `abort_unless(isAdmin)` langsung). Policy ditambahkan + didaftarkan di
  `AppServiceProvider`; web kini memakai Gate yang sama.
- Filter `action`, `date`, `q` (deskripsi/nama pengguna) + pagination `per_page`
  (default 30) mengikuti `Admin\ActivityLogController`.

---

## 15. Cabang & staf (superadmin)

| Method | Endpoint | Status |
|---|---|---|
| GET/POST | `/branches` | Baru |
| PUT/DELETE | `/branches/{branch}` | Baru |
| POST | `/branches/{branch}/test-email` | Baru |
| POST | `/branch/switch` | Sudah — `AdminBranchApiTest` |
| GET | `/staff` | Sudah — `AdminStaffApiTest` |
| POST | `/staff` | Baru — `AdminStaffApiTest`, `AdminStaffCreateTest` |
| PATCH | `/staff/{user}` | Baru |
| POST | `/staff/{user}/reset-two-factor` | Baru |

Payload tambah staf (`StoreStaffRequest.php`, dipakai web **dan** API):
`name` (max 100), `email` (unik, max 150), `role` (`admin|super_admin`),
`branch_id` (wajib bila `role=admin`, diabaikan/di-null-kan untuk `super_admin`).
Hanya `super_admin` (Policy `UserPolicy` lewat `StoreStaffRequest@authorize`);
`admin` cabang → 403, tamu → 401.

Respons `201`:

```json
{
  "data": { "id": 46, "name": "Staf Baru", "email": "staf@example.test", "role": "admin", "status": "active", "branch_id": 2 },
  "temporary_password": "Ab3dEf6hIj9k",
  "message": "Akun staf@example.test dibuat. Kata sandi sementara hanya tampil sekali — minta pemilik akun segera menggantinya dan memindai QR Google Authenticator saat login pertama."
}
```

`temporary_password` **hanya dikirim sekali** di respons ini; server menyimpan hash.
Akun baru langsung `status=active` + `email_verified_at` terisi, tetapi
`two_factor_secret` kosong sehingga login admin berhenti di langkah enrollment
(`admin.2fa` → setup) sampai pemilik memindai QR. Akun `admin` juga dicatat di pivot
`branch_admin`; web menampilkan kata sandi sementara sekali lewat flash `success`.
Tes: `AdminStaffApiTest` (5 tes create) + `AdminStaffCreateTest` (5 tes web).

Payload cabang (`BranchController.php:130`):
`code` (unik, max 20), `name` (max 100), `city`, `address`, `phone`, `email`, `is_active`.

`branch/switch`: `{ "branch_id": 2, "password": "…", "code": "123456" }` atau
`branch_id: 0` untuk semua cabang (`AdminController.php@switchBranch`). Hanya berlaku
untuk `super_admin`.

**Ganti cabang = login ulang.** Sesuai aturan produk, memindahkan cabang aktif
(web maupun mobile) wajib menyertakan kata sandi admin dan kode Google
Authenticator terbaru. Server memverifikasinya lewat `App\Services\AdminReauth`.
Tanpa kredensial → `422` dengan `error: reauth_required`; kode pemulihan sekali
pakai juga diterima. Di web, pilihan cabang di header membuka dialog verifikasi
dulu (`resources/views/layouts/admin.blade.php`).

Payload staf (`StaffController.php:41`): `role` (`admin|super_admin`),
`branch_id` (wajib bila `role=admin`). Perubahan yang menyentuh peran
`super_admin` (naik **atau** turun) juga wajib `password` + `code`, dengan alasan
yang sama: berpindah tingkat akses diperlakukan sebagai login ulang. Admin yang
ingin memakai hak superadmin harus login dengan akun superadmin + 2FA — peran
akun sendiri tidak bisa dinaikkan dari aplikasi.
Tes: `AdminReauthGateTest`, `AdminBranchApiTest`, `AdminStaffApiTest`.

---

## 16. Matriks peran

| Endpoint | admin | super_admin |
|---|---|---|
| `auth/*` | ✅ | ✅ |
| `dashboard/summary` | ✅ cabang sendiri | ✅ semua |
| `bookings`, `check-in`, `tickets`, `transactions` | ✅ cabang sendiri | ✅ semua |
| `rooms`, `room-categories`, `fnb`, `bundles`, `operating-hours` | ✅ cabang sendiri | ✅ semua |
| `reports` | ✅ cabang sendiri | ✅ semua + total |
| `users`, `activity-logs` | ❌ 403 | ✅ |
| `branches`, `staff` | ❌ 403 | ✅ |

---

## 17. Keputusan yang sudah dikunci

| # | Pertanyaan | Keputusan |
|---|---|---|
| 1 | Kode status transisi ditolak | **422.** 409 tidak dipakai. |
| 2 | Bentuk `challenge_token` | **Token Sanctum ber-ability `two-factor:pending`**, dicabut setelah dipakai. |
| 3 | Foto item F&B | **Tidak ada.** Hanya foto ruangan. |
| 4 | Sumber `branch_id` untuk admin | **Di dalam token** (kolom token + ability). Bukan sesi, bukan body request. |
| 5 | Superadmin tanpa cabang aktif | Dashboard mengembalikan **agregat semua cabang**; endpoint tulis menolak **422** sampai cabang dipilih. |

### 17.1 Konsekuensi teknis dari keputusan ini

**`branch_id` di token.** Token admin dibuat dengan `createToken('admin', ['admin'])`, lalu
cabang aktif disimpan pada kolom tambahan di `personal_access_tokens` (mis. `branch_id`)
atau di tabel `admin_active_branches` yang dipetakan per token. Middleware `branch.scope`
membaca dari token, bukan `session('admin_active_branch_id')`.

`branch/switch` untuk mobile **mengganti isi token**, bukan mengubah sesi:

1. Validasi `branch_id` milik superadmin atau `0`.
2. Cabut token lama, terbitkan token baru dengan `branch_id` baru.
3. Kembalikan token baru di respons `200` — klien wajib menyimpannya.

**Risiko yang harus diuji:** token lama yang sudah dicabut tidak boleh tetap bisa mengakses
data cabang sebelumnya. Masuk daftar uji negatif (Bagian 7 dokumen rencana).

**Middleware `admin`.** Wajib: `$request->user()->tokenCan('admin')` **dan**
`$request->user()->tokenCant('two-factor:pending')`.

**422 untuk semua penolakan aturan bisnis.** Termasuk: transisi status tidak sah,
check-out tiket yang belum check-in, `isAllBranches()` pada endpoint yang butuh satu cabang,
dan hasil `lookup` yang menemukan booking milik cabang lain.

**403 tetap dipakai** untuk pelanggaran otorisasi yang lewat Policy/Gate, yaitu resource
yang di-bind ke route (`/bookings/{booking}`, `/tickets/{ticket}`, `/rooms/{room}`) milik
cabang lain, dan untuk role yang tidak berhak (admin membuka `users`/`branches`).

**Foto F&B.** Tidak ada endpoint, tidak ada kolom tambahan, tidak ada layar.
Jika muncul permintaan menambahkannya, masuk Change Control.

---

## 18. Pemetaan ke milestone

| Gerbang | Endpoint yang harus selesai |
|---|---|
| G1 (minggu 1–2) | Bagian 1 (auth admin), middleware `admin.2fa` + `api.branch.scope` di API |
| G2 (minggu 3–4) | Bagian 4 (check-in/scan) |
| G3 (minggu 5–6) | Bagian 2 (dashboard), 3 (booking), 5 (tiket), 6 (transaksi) |
| G4 (minggu 7–8) | Bagian 7, 8, 9, 10 (katalog) |
| G5 (minggu 9–10) | Bagian 11 (jam operasional), 13 (pengguna), 14 (log), 12 (laporan + export), 15 (cabang, staf, branch switcher) |
| G6 (minggu 11) | Pengujian: 8 uji negatif, regresi web, device matrix |
| G7 (minggu 13) | APK final + APK cadangan, video demo 60 detik, latihan 3× |

**Koreksi 2026-12-03 (Change Control):** tabel ini sebelumnya memakai penomoran
gerbang yang berbeda dari `docs/rencana-admin-mobile.md` bagian 6, sehingga Dashboard
tidak masuk gerbang mana pun dan G6–G7 tidak muncul. Sekarang disamakan dengan
rencana (yang berlaku sebagai acuan): G3 = dashboard + booking + tiket + transaksi,
G4 = katalog, G5 = operasional + laporan + cabang/staf, G6 = pengujian,
G7 = APK + demo.

---

## 19. Catatan verifikasi

Yang **sudah ada di repo** (dibaca langsung):

- `app/Providers/RouteServiceProvider.php:33` — prefix `api/v1`.
- `routes/api.php:60-87` — 28 route admin, tanpa `admin.2fa` dan `branch.scope`.
- `AuthController.php:370` — penolakan akun admin di login customer.
- `CheckInController` — `lookup`, `checkIn`, `allowScan`, `revokeScan`,
  plus `allBranchesScanResponse`.
- `TicketController.php:90-140` — aturan check-out.
- `TransactionController.php:98-140` — payload dan efek samping status `paid`.
- `DashboardController` — field ringkasan yang dipakai Bagian 2.
- `app/Http/Requests/Admin/*` — seluruh aturan validasi di dokumen ini.
- `resources/views/layouts/admin.blade.php:28-58` — 15 menu dan pengelompokannya.

Yang **belum ada** saat dokumen ini ditulis (2026-12-03): seluruh endpoint bertanda "Baru",
middleware 2FA di API, serta mekanisme token admin.

> **Kedaluwarsa:** ketiga hal itu sudah dibangun. Untuk kondisi sekarang lihat
> **§19.1 “Status implementasi” (pembaruan 2026-12-04)**: 80 route admin aktif,
> middleware `admin.2fa` + `api.branch.scope` terpasang, 15 layar Android selesai.
> Bagian 0–18 tetap berlaku sebagai **kontrak** payload dan status code.

**Keterbatasan dokumen ini:** kontrak disusun dari kode web, belum dari implementasi API,
karena API admin memang belum ada. Nomor baris dapat bergeser setelah perubahan kode.
(Sejak 2026-12-04 API-nya sudah ada; nomor baris di bagian ini hanya berlaku untuk commit
2026-12-03.)

### 19.1 Status implementasi G1 (2026-12-03)

Sudah dikerjakan:

- `app/Http/Controllers/Api/AdminAuthController.php` — login, two-factor, recovery,
  setup, logout, logout-all.
- `app/Http/Middleware/SetApiActiveBranch.php` — cabang aktif dari token, bukan sesi.
- `EnsureUserIsAdmin` — menolak token tanpa ability `admin` dan token `two-factor:pending`.
- `EnsureTwoFactorIsEnrolled` — 403 JSON untuk API.
- Migrasi `2026_12_03_000000_add_branch_id_to_personal_access_tokens_table.php`.
- `tests/Feature/Api/AdminAuthApiTest.php` — 14 tes, seluruh suite 293 tes hijau.

Sudah dikerjakan (Android, 2026-12-03): `data/admin/*` (AdminApiClient, AdminAuthApi,
AdminAuthRepository, AdminSessionStore, model) dan `ui/admin/*` (AdminApp, AdminLoginScreen,
AdminShell, AdminViewModel). `compileDebugKotlin` dan `assembleDebug` lulus.

Belum dikerjakan: layar operasional (scan, dashboard, booking, tiket) dan seluruh endpoint
selain `auth/*`.

**Status 2026-12-04 — bagian 19/19.1 di atas sudah kedaluwarsa, dipakai sebagai riwayat
perencanaan saja.** Kondisi sekarang:

- Seluruh endpoint bertanda "Baru" di dokumen ini sudah ada dan ber-tes: **88 route**
  `/api/v1/admin/*` (dashboard, booking, tiket, transaksi, katalog, operasional, cabang &
  staf, tanggal tutup). Rincian per bagian ada di tabel masing-masing, termasuk `POST /staff`
  di bagian 15 dan `closures` di bagian 20.
- Middleware 2FA API dan mekanisme token admin sudah terpasang
  (`admin.2fa`, `api.branch.scope`, `SetApiActiveBranch`, token ability `admin` +
  `two_factor:pending`).
- Seluruh 15 menu (plus sub-menu **Hari tutup** di Lainnya) sudah punya layar Android di
  `ui/admin/` (termasuk Dashboard, Scan, Booking, Tiket, Transaksi). `MainActivity.kt` tidak
  bertambah baris admin.
- Bukti pengujian: `docs/bukti-uji-negatif.md` (8 uji negatif + regresi web + Android),
  `docs/verifikasi-fitur-mobile.md` (uji perangkat), `docs/screenshots/admin/` (15 layar).
- Sisa pekerjaan yang benar-benar terbuka: `docs/sisa-pekerjaan.md` (device matrix,
  kamera QR fisik, APK final & video demo, pagination katalog, uji perangkat BackHandler
  dan form tambah staf).

## 20. Tanggal tutup / hari libur (B4)

Paritas halaman web `admin/closures`: tanggal di mana cabang (atau satu room) tutup,
sehingga pelanggan tidak bisa membuat booking pada tanggal itu. Logika, pesan, dan log
audit dipusatkan di `App\Services\ClosureActions` dan dipakai web + API (A1/A6).

| Method | URI | Keterangan |
| --- | --- | --- |
| GET | `/admin/closures?month=YYYY-MM` | Daftar tanggal tutup cabang aktif (filter bulan opsional) |
| POST | `/admin/closures` | Tambah tanggal tutup (201) |
| DELETE | `/admin/closures/{closure}` | Hapus tanggal tutup |

Body `POST /admin/closures`:

```json
{ "date": "2026-12-24", "room_id": null, "reason": "Libur Natal" }
```

- `date` wajib `Y-m-d`; `room_id` opsional (null = seluruh cabang); `reason` maks 120 karakter.
- Tanggal + cakupan yang sama dua kali → **422** `errors.date` "Tanggal ini sudah ditandai tutup."
- `room_id` milik cabang lain → **422** `errors.room_id`.
- Mode "semua cabang" (super admin tanpa cabang aktif) → **422** "Pilih salah satu cabang di menu atas."
- Hapus tanggal tutup cabang lain → **403** (Policy `ClosurePolicy`).
- Log audit: `closure.create`, `closure.delete`.

Contoh respons `GET`:

```json
{
  "data": [
    { "id": 4, "date": "2026-12-24", "reason": "Libur Natal", "room_id": null,
      "room_name": null, "branch_id": 1, "branch_name": "PlayBook Gedangan" },
    { "id": 5, "date": "2026-12-27", "reason": "Servis AC", "room_id": 7,
      "room_name": "VVIP", "branch_id": 1, "branch_name": "PlayBook Gedangan" }
  ]
}
```

Aplikasi Android: menu **Lainnya → Hari tutup** (`ui/admin/AdminClosures*.kt`), daftar +
form tambah (tanggal, seluruh cabang atau satu room, alasan) + hapus dengan konfirmasi.

Tes: `tests/Feature/AdminClosureTest.php` (web, 6) dan
`tests/Feature/Api/AdminClosureApiTest.php` (API, 11).

## 21. Pengaturan aplikasi (super admin)

Paritas halaman web `admin/settings` (PRD Admin §16). Nilainya tampil di aplikasi
pelanggan (dialog **Tentang PlayBook**) lewat endpoint publik `GET /api/v1/app-settings`.
Aturan validasi dipakai bersama web dan API (`App\Http\Requests\Admin\UpdateAppSettingsRequest`),
penyimpanan tetap di `App\Services\AppSettings` (tabel `settings` key/value).

| Method | URI | Keterangan |
| --- | --- | --- |
| GET | `/admin/settings` | Nilai sekarang (default dipakai bila baris belum ada) |
| PUT | `/admin/settings` | Simpan nama usaha, kontak CS, dua teks kebijakan |

Body `PUT /admin/settings`:

```json
{
  "business_name": "PlayBook",
  "contact_phone": "0812-3456-7890",
  "contact_email": "cs@playbook.local",
  "cancellation_policy": "Batal minimal 2 jam sebelum main.",
  "checkin_policy": "Tunjukkan QR tiket di kasir."
}
```

- `business_name` wajib (maks 80), `contact_email` harus email (maks 120), dua kebijakan
  maks 1000 karakter.
- Hanya **super admin**; admin cabang → **403** (pengaturan berlaku untuk semua cabang).
- Pajak/service charge, deposit, dan buffer time **tidak** ada di sini karena masih menunggu
  keputusan bisnis (lihat `docs/batasan-sistem.md`).
- Aplikasi Android: menu **Lainnya → Pengaturan aplikasi** (hanya muncul untuk super admin),
  form lima kolom + tombol Simpan.

Tes: `tests/Feature/AdminSettingsTest.php` (web, 5) dan
`tests/Feature/Api/AdminSettingsApiTest.php` (API, 4).
