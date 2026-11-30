# Prompt: Fitur Multi-Cabang PlayBook (Gedangan & Buduran)

Status: **Selesai (Tahap 1–6)**: migrasi + backfill + akun, middleware `branch.scope`, scoping admin,
CRUD Cabang, halaman Staf, pemilih cabang, lock check-in, API `branches` + `branch_id`,
invoice email/PDF menyebut cabang, dan aplikasi mobile dengan layar Pilih Cabang (cache v9).

---

```markdown
# PROMPT UNTUK AI AGENT — Fitur Multi-Cabang PlayBook (Gedangan & Buduran)

Kamu bekerja di repo ini:
- `bookplay-backend/` — Laravel (Blade admin, REST API `/api/v1`, MySQL `bookplay`, Midtrans).
- `app/` — Android Kotlin + Jetpack Compose (file utama `app/src/main/java/com/example/ukomp/MainActivity.kt`).
- Design system: `bookplay-backend/docs/design-system.md` + token di `resources/css/app.css`.
- Audit/backlog: `bookplay-backend/docs/ui-ux-audit.md`.

Bahasa semua UI: **Indonesia**. Ikuti komponen & token yang SUDAH ADA. **Jangan** menambah warna,
radius, gradient, glassmorphism, ikon emoji, shadow berwarna, atau copy bergaya marketing.
Semua halaman baru harus terlihat seperti halaman yang sudah ada
(page-header + card + tabel/empty-state yang sama).

## 1. Tujuan
1. Dua cabang: **PlayBook Gedangan** (`PSB-GDG`, data lama) dan **PlayBook Buduran** (`PSB-BDR`, baru).
2. Tiga jenis akun: `super_admin`, `admin` (per cabang), `user` (customer).
3. Customer memilih cabang di app; katalog, jadwal, harga, stok, booking, tiket, invoice mengikuti cabang.
4. Tampilan admin & mobile konsisten dengan yang sudah ada (tidak ada gaya baru).

## 2. Non-goals
- Jangan ubah alur Midtrans (snap token, order id, webhook, finish URL).
- Jangan ubah format QR tiket `BOOKPLAY:{booking_code}`.
- Jangan ubah aturan: check-in dibuka 30 menit sebelum jam mulai, reschedule maks 3 jam,
  auto check-out, lowongan stok F&B, invoice email setelah lunas.
- Jangan rename route/kolom/field API yang sudah dipakai.
- Jangan membuat 2 database. Tetap satu DB + `branch_id`.
- Jangan hardcode kredensial di view/JS; kredensial hanya di seeder dev.

## 3. Data
### 3.1 Tabel `branches` (SUDAH ADA)
`id`, `code` (unik), `name`, `address` (nullable), `city` (nullable), `phone` (nullable),
`is_active`, `timezone`, timestamps.

| code | name | address/phone |
|---|---|---|
| `PSB-GDG` | `PlayBook Gedangan` | kosong, diisi admin |
| `PSB-BDR` | `PlayBook Buduran` | kosong, diisi admin |

### 3.2 Kolom `branch_id` (SUDAH ADA, nullable, FK `branches`)
`rooms`, `bundles`, `fnb_items`, `operating_hours`, `bookings`, `users`.
- `operating_hours` unik `(branch_id, day_of_week)`.
- index `bookings (branch_id, booking_date, start_time)`.
- Master global: `room_categories`, `room_facilities`, `fnb_categories`.

### 3.3 Backfill (SUDAH ADA, idempotent)
Data lama → `PSB-GDG`; admin lama → admin Gedangan; katalog Gedangan disalin ke Buduran
(room, bundle + pivot F&B, item F&B, jam buka), tanpa menyalin booking/transaksi/tiket.

### 3.4 Akun (SUDAH ADA di `MultiBranchSeeder`, dev saja)
- `galihsugeng03@gmail.com` — `super_admin`, `branch_id = null`.
- `galihbudi202@gmail.com` — `admin`, `branch_id = PSB-BDR`.
- admin lama (mis. `galihbebas48@gmail.com`) — `admin`, `branch_id = PSB-GDG`.
Password di-hash, tidak dicetak ke log/dokumentasi.

## 4. Peran & otorisasi (BELUM)
| Aksi | super_admin | admin cabang | customer |
|---|---|---|---|
CRUD cabang & staf | ya | tidak | tidak |
Room/bundle/F&B/jam buka | semua cabang (switcher) | hanya cabangnya | baca cabang aktif |
Booking/check-in/tiket/transaksi | semua cabang | hanya cabangnya | miliknya |
Dashboard & laporan | per cabang + gabungan | hanya cabangnya | tidak |
Users | semua | customer cabangnya | tidak |

- Middleware baru `branch.scope`:
  - `super_admin`: session `admin_active_branch_id`, fallback cabang pertama.
  - `admin`: paksa `branch_id` miliknya; input/query diabaikan.
- Semua Policy memberi cek `branch_id`; akses lintas cabang → **404**.
- Route baru: `admin.branches.*` + `POST admin/branch/switch` (super_admin saja).

## 5. Backend — pekerjaan Tahap 2–5
- `BranchController`, `admin/branches/*` (index/create/store/edit/update/destroy).
- `StaffController` + `admin/staff/*` (super_admin): ubah cabang & peran staf.
- Filter `branch_id` di: `DashboardController`, `RoomController`, `RoomPhotoController`,
  `FnbItemController`, `BundleController`, `OperatingHourController`, `CheckInController`,
  `BookingController`, `TicketController`, `TransactionController`, `ReportController`, `UserController`.
- `CheckInController::lookup/checkIn`: tolak tiket cabang lain →
  `Tiket ini milik <nama cabang>. Scan di cabang tersebut.` (422).
- `ReportController` CSV/PDF: kolom **Cabang**, filter cabang, header PDF menyebut cabang + periode.
- `InvoiceService` + `BookingReceiptMail` + `emails/booking-receipt*`: tampilkan
  `PlayBook <Cabang>` + alamat/telepon bila ada.
- Semua route/field lama tetap; tambahkan yang baru saja.

## 6. API (additive, pesan Indonesia)
Baru:
- `GET /api/v1/branches` → hanya `is_active = true`:
  `[{id, code, name, address, city, phone, is_active}]`
- `GET /api/v1/branches/{branch}` → detail + `operating_hours` ringkas.

Perubahan:
- `GET /rooms?branch_id=`
- `GET /rooms/available?branch_id=&booking_date=&start_time=&duration_hours=`
- `GET /bundles?branch_id=`
- `GET /fnb/categories?branch_id=`
- `GET /operating-hours?branch_id=`
- `POST /bookings` menerima `branch_id`; room & bundle harus satu cabang.
- `GET /bookings`, `/transactions`, `/tickets`: item menyertakan `branch {id, name, city}`.

Fallback: tanpa `branch_id` + hanya 1 cabang aktif → pakai itu; lebih dari 1 → 422
`Pilih cabang terlebih dahulu.`

Pesan validasi (persis):
- Cabang nonaktif: `Cabang ini sedang tidak menerima booking.`
- Room beda cabang: `Ruangan bukan milik cabang yang dipilih.`
- Bundle beda cabang: `Paket bukan milik cabang yang dipilih.`
- Tiket cabang lain: `Tiket ini milik <nama cabang>. Scan di cabang tersebut.`

## 7. Admin web — tampilan
Komponen: `x-page-header`, `x-card`, `x-stat`, `x-badge`, `x-field`, `x-app-button`, `x-empty-state`,
`x-icon`. Tanpa hex baru, tanpa gradient.

- Topbar: super_admin melihat `select` cabang aktif (label `Cabang`); admin cabang melihat
  `Cabang: PlayBook Buduran` statis.
- Sidebar: grup `CABANG` (super_admin) → `Cabang`, `Staf`.
- Page header operasional: chip netral `Cabang · <nama>`.
- `admin/branches/index` tabel: Nama, Kode, Kota, Room aktif, Status (`Buka`/`Nonaktif`), Aksi.
  Empty state: `Belum ada cabang` / `Tambahkan cabang pertama untuk mulai menerima booking.` /
  tombol `Tambah cabang`.
- Form cabang: Nama cabang, Kode, Kota, Alamat, Telepon, Aktif. Tombol `Simpan` / `Batal`.
- `admin/staff/index`: Nama, Email, Cabang, Status, Aksi.
- Dashboard: admin cabang → statistik cabangnya; super_admin → cabang aktif + blok `Semua cabang`.
- Laporan: filter `Cabang` hanya untuk super_admin.
- Check-in: header menampilkan cabang + pesan tolak lintas cabang.
- Empty/error state punya satu aksi jelas; tanpa emoji, tanpa tanda seru.

## 8. Mobile app
Komponen: `Header`, `SectionTitle`, kartu `Surface`, `StatusChip`, `EmptyStateCard`, `LoadingRow`,
`ErrorCard`, `OutlinedButton`, `Button`.

State & cache:
- `UiState`: `branches`, `selectedBranchId`, `branchName`, `branchCity`, `branchAddress`.
- Simpan `branchId` di `SharedPreferences`.
- Room DB **v9**: `branchId` di `RoomEntity`, `BundleEntity`, `FnbEntity`, `OperatingHourEntity`,
  `BookingEntity` + `MIGRATION_8_9`; query cache difilter `branchId`.
- Repository: semua call katalog mengirim `branch_id`.

Layar **Pilih Cabang** (setelah login; bisa dibuka dari Profil):
- `Header("Pilih cabang", "Harga dan jadwal mengikuti cabang yang kamu pilih")`.
- Kartu cabang: nama, kota, jam buka hari ini, chip `Buka`/`Tutup`, tombol `Gunakan cabang ini`.
- Cabang aktif: chip `Sedang dipakai`, tombol nonaktif.
- Empty: `Belum ada cabang aktif` + `Coba lagi`. Tanpa hero/ilustrasi/teks marketing.

Layar lain:
- Beranda: chip `Cabang · <nama>` (klik → Pilih Cabang).
- Room/Bundling/F&B/Jadwal: hanya cabang aktif; kosong → `Belum ada room di cabang ini` + `Ganti cabang`.
- Detail paket & Ringkasan: baris `Cabang`.
- Tiket: baris `Cabang`; QR tidak berubah.
- Transaksi: nama cabang kecil (`onSurfaceVariant`).
- Profil: `Cabang aktif` + chevron; ganti cabang mereset `cart`, `selectedRoomId`,
  `selectedBundleId`, lalu reload katalog.
- Format `Rp1.250.000`, `28 Nov 2026`, target sentuh ≥ 48dp.

Logika: paket kirim `branch_id`; reschedule/cancel tidak boleh pindah cabang; offline payload
menyertakan `branch_id`; gagal `GET /branches` → `ErrorCard` + `Coba lagi` (tanpa fallback acak).

## 9. Tes wajib
Backend:
1. `BranchScopingTest` — admin Gedangan hanya Gedangan (404 lintas cabang), super_admin semua.
2. `BranchApiTest` — `/branches` aktif saja; filter `branch_id`; payload `branch`.
3. `BookingBranchTest` — room/bundle beda cabang → 422; `branch_id` tersimpan; paket pilih room cabang benar.
4. `CheckInBranchTest` — tiket Buduran ditolak di scanner Gedangan (dan sebaliknya).
5. `ReportBranchTest` — CSV/PDF memuat kolom cabang & hanya data cabang aktif.
6. `SuperAdminAccessTest` — hanya super_admin buka `admin/branches/*` & `admin/staff/*`.
7. Regresi semua tes lama hijau.

Android:
8. `ApiFeatureTest` — `branch_id` & `/branches` ter-parse.
9. Manual: pilih Gedangan → katalog Gedangan; booking paket → tiket `Cabang · PlayBook Gedangan`;
   ganti Buduran → katalog berubah, keranjang/room reset, booking Gedangan tidak muncul.

## 10. Urutan
1. (SUDAH) Migrasi + model + backfill + seeder.
2. Middleware `branch.scope`, policy, route cabang & staf.
3. Filter controller admin + dashboard + laporan/export + check-in lock.
4. API `branch_id` + `/branches` + payload `branch`.
5. Email invoice menyebut cabang.
6. Mobile: prefs/state/cache v9, layar Pilih Cabang, label cabang.
7. Tes + QA manual 3 akun + customer.

## 11. Acceptance criteria
- 2 cabang aktif; katalog Buduran identik dengan Gedangan saat dibuat.
- Super admin bisa berpindah cabang + rekap gabungan; admin cabang hanya cabangnya (404).
- Customer memilih cabang; seluruh alur konsisten dengan cabang itu.
- Tidak ada kebocoran lintas cabang lewat URL/query.
- Tampilan halaman baru identik gayanya dengan halaman lama; copy Bahasa Indonesia.
- Semua tes hijau; Midtrans & QR tidak berubah.

## 12. Guardrail
- Migrasi additive & idempotent; jangan drop/rename kolom.
- Jangan commit `.env`/kredensial produksi.
- Tanpa dependency UI baru.
- Halaman baru wajib: judul, satu aksi utama, empty state beraksi, error state `Coba lagi`.
- Teks singkat, faktual, tanpa emoji/tanda seru.
