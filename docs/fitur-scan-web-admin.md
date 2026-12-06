# Fitur Scan Tiket — Web Admin (spesifikasi mekanisme & tampilan)

Berlaku untuk halaman `GET /admin/check-in` (`resources/views/admin/check-in/index.blade.php`)
dan controller `App\Http\Controllers\Admin\CheckInController`.
Sumber kebenaran: kode + `tests/Feature/AdminCheckInTest.php`,
`AdminCheckInBranchGateTest.php`, `AdminScanPermissionTest.php`,
`AdminTicketStageTest.php`, `tests/Feature/Api/AdminCheckInApiTest.php`.

Dokumen ini menjelaskan **apa yang terjadi** saat admin memindai tiket, **aturan** yang
menentukan hasilnya, dan **tampilan** setiap keadaan. Mobile memakai controller yang sama,
jadi aturan di sini otomatis berlaku di aplikasi (lihat bagian 12).

---

## 1. Tujuan

1. Mencatat kehadiran pelanggan (`ticket.checked_in_at`) dari QR tiket atau kode booking.
2. Mencegah tiket dipakai dua kali.
3. Mencegah check-in tiket cabang lain, tiket belum lunas, dan tiket di luar jendela waktu.
4. Memberi jalan keluar yang aman untuk kasus nyata: pelanggan bayar tunai di kasir,
   tiket sudah terpakai, kamera rusak/izin ditolak.
5. Mencatat siapa melakukan apa (activity log) dan menyiarkan perubahan ke layar admin lain.

## 2. Aktor & hak akses

| Aktor | Bisa scan? | Catatan |
|---|---|---|
| `admin` cabang | Ya, hanya tiket cabangnya | Cabang dari `branch_admin`, bukan pilihan menu |
| `super_admin` dengan cabang aktif | Ya, hanya tiket cabang itu | Cabang aktif dari session `admin_active_branch_id` |
| `super_admin` mode **Semua cabang** | **Tidak** | Halaman hanya memantau; area scan disembunyikan dan server menolak dengan 422 |
| Pelanggan / tamu | Tidak | `auth` + `admin` + `admin.2fa` + `branch.scope` |

Penegakan berlapis:

- Middleware grup: `auth`, `admin`, `branch.scope`, `admin.2fa`.
- `Gate::authorize('viewAny', Booking::class)` untuk membuka halaman dan `lookup`.
- `Gate::authorize('update', $booking)` sebelum check-in / izin scan.
- `BranchContext` menyaring semua query dan menolak booking di luar cabang.

Ganti cabang (super admin) **wajib login ulang**: kata sandi + kode Google Authenticator
(`App\Services\AdminReauth`). Jadi tidak ada jalan "pindah cabang lalu scan" tanpa verifikasi.

## 3. Tampilan

### 3.1 Struktur halaman

```
┌───────────────────────────────────────────────────────────────┐
│ Check-in                          [Daftar tiket]              │  page header
│ Pindai QR tiket yang sudah dibayar, atau masukkan kode…       │
├───────────────────────────────────────────────────────────────┤
│ (hanya mode semua cabang)                                     │
│ ⚠ Pilih cabang untuk melakukan check-in                       │
├───────────────────────────────┬───────────────────────────────┤
│ Scanner QR                    │ Input manual                  │
│ [Mulai kamera] [Stop] [Flash] │ [ BK-ABC123        ] [Cari]   │
│ (status pill: Kamera siap)    │ 1 … 2 … 3 … (langkah)         │
│ ┌───────────────────────────┐ │ Menunggu check-in (n)         │
│ │  kamera / placeholder      │ │  BK-XXX · Nama · 14:00        │
│ │  ┌─────────────┐           │ │  …                            │
│ │  │  bingkai QR │           │ │                               │
│ │  └─────────────┘           │ │ ┌ Booking (hasil Cari) ─────┐ │
│ │  banner status (bawah)     │ │ │ BK-…, pelanggan, room,    │ │
│ │  (strip hasil + Selesai)   │ │ │ tanggal, jam, pembayaran  │ │
│ └───────────────────────────┘ │ │ [ Check-in ]              │ │
│ hint: tanpa kamera?           │ └───────────────────────────┘ │
├───────────────────────────────┴───────────────────────────────┤
│ Ruangan sedang berjalan (n aktif)                             │
│ Ruangan | Kode | Pelanggan | Tanggal | Mulai | Selesai | … | [Check-out] │
└───────────────────────────────────────────────────────────────┘
```

Desktop: dua kolom (`lg:grid-cols-2`), kartu scanner dan kartu input manual berdampingan;
tabel ruangan berjalan penuh di bawah. Mobile web: satu kolom bertumpuk.

### 3.2 Panel scanner

| Elemen | Keadaan / perilaku |
|---|---|
| Tombol **Mulai kamera** | Hanya saat kamera mati. Meminta izin kamera (sekali), lalu menampilkan pratinjau. |
| Tombol **Stop** | Aktif hanya saat kamera hidup; melepas kamera dari halaman. |
| Tombol **Flash** | Muncul hanya bila kamera melaporkan dukungan torch; label berubah "Flash aktif"; disabled + tooltip bila tidak didukung. |
| Status pill | `Kamera siap → Membaca kode → Memeriksa tiket → Tiket diterima / Gagal dipindai` (warna: netral, biru, kuning, hijau, merah). |
| Placeholder (kamera mati) | Bingkai bidik statis + "Kamera belum aktif" + petunjuk menekan "Mulai kamera". Bukan ilustrasi ikon QR besar. |
| Bingkai bidik (overlay) | Kotak 150–300 px (62% sisi terpendek pratinjau) + empat sudut putih; area luar digelapkan 45%; animasi getar saat error, kilau tipis saat terdeteksi. |
| Banner dalam kamera | Satu strip di bawah pratinjau: titik status + judul + detail (kode tiket) + maksimal satu tombol aksi (`Coba lagi` / `Izinkan & check-in`). |
| Strip hasil | Muncul di bawah kamera setelah sukses: "Check-in berhasil" + `KODE • Pelanggan • Ruangan` + tombol **Selesai**. |
| Hint | "Tanpa kamera? Masukkan kode booking lewat kartu Input manual." / petunjuk flash bila kamera punya lampu. |
| Dialog tiket terpakai | Modal "Tiket sudah terpakai" berisi kode, ruangan, waktu check-in, dan tombol **Mengerti** (fokus otomatis, bisa ditutup Esc/klik latar). |
| Umpan balik | Nada suara naik (sukses) / turun (gagal) + getar 50 ms (sukses) / pola 90-60-90 ms (gagal). |

### 3.3 Kartu input manual

- Field kode (placeholder `BK-ABC123`), tombol **Cari**.
- Kotak pesan (info/sukses/error) di bawah form.
- Tiga langkah singkat: ketik kode → cocokkan data → tekan **Check-in**.
- Daftar **Menunggu check-in (n)**: maksimal 5 booking hari ini/ke depan yang sudah dibayar
  (atau sudah diizinkan), belum punya `checked_in_at`. Klik satu item = isi kode + cari
  (kamera otomatis dimatikan). Setelah tiket sukses dipakai, item dihapus dan hitungan
  diperbarui.

### 3.4 Kartu hasil booking

Field: kode booking, status, pelanggan, ruangan, tanggal, jam, durasi, pembayaran,
waktu check-in. Satu tombol dengan lima mode:

| Mode | Kapan | Label | Aksi |
|---|---|---|---|
| `checkin` | `can_check_in = true` | Check-in | `POST /admin/bookings/{id}/check-in` |
| `allow` | belum lunas, belum ada izin | Izinkan & Check-in | kirim `allow_unpaid: true` (izin + check-in satu request) |
| `done` | baru saja sukses | Selesai | reset kartu + siap tiket berikutnya |
| `—` | tiket terpakai / belum waktunya / status tidak aktif | Tiket terpakai / Dibuka HH:MM / Tidak dapat check-in | disabled |

### 3.5 Tabel "Ruangan sedang berjalan"

Kolom: Ruangan, Kode booking, Pelanggan, Tanggal, Mulai, Selesai, Check-in, Aksi.
Isi: semua tiket `checked_in_at != null` dan `checked_out_at = null` di cabang aktif
(diurutkan tanggal lalu jam mulai). Tombol **Check-out** meminta konfirmasi lalu
`POST /admin/tickets/{ticket}/check-out`. Daftar ini juga disegarkan otomatis tiap 15 detik
dan setiap kali ada event realtime.

## 4. Mesin keadaan scanner

```
idle ──[Mulai kamera]──► scanning ──[QR terbaca]──► detected
  ▲                        │                          │
  │                        │                          ├─ tiket siap ─► success ─[Selesai]─► scanning
  │                        │                          ├─ belum lunas ─► error(+aksi Izinkan & check-in)
  │                        │                          ├─ sudah terpakai ─► error + dialog
  │                        │                          └─ gagal lain ─► error ─(auto 4,2 s)─► scanning
  └──[Stop kamera]─────────┴───────────────────────────────────────────────────────────────────┘
```

- `DUPLICATE_WINDOW_MS = 1500` — QR yang sama dalam 1,5 detik diabaikan.
- `RESUME_DELAY_MS.success = 2400`, `.error = 4200` — jeda sebelum pemindaian lanjut otomatis.
- Kamera **tidak dimatikan** setelah sukses; yang berhenti hanya analisis frame sampai
  admin menekan **Selesai**.
- `visibilitychange`: kamera dijeda saat tab disembunyikan, dilanjutkan saat kembali.
- `pagehide` / `beforeunload`: kamera dilepas supaya tidak menahan perangkat.

## 5. Mekanisme: jalur utama (scan)

```
Admin arahkan kamera ──► QR terbaca (html5-qrcode, hanya FORMAT_QR_CODE)
   │
   ├─ normalize: buang prefix "BOOKPLAY:" dan spasi
   ├─ jeda analisis, state → Memeriksa tiket
   │
   ├─ POST /admin/check-in/lookup { code }
   │     ├─ 404 → "Booking tidak ditemukan."
   │     ├─ 422 beda cabang → "Tiket ini milik <Cabang>. Scan di cabang tersebut."
   │     └─ 200 → payload booking
   │
   ├─ already_used? → dialog "Tiket sudah terpakai" + error
   ├─ !can_check_in?
   │     ├─ belum lunas tanpa izin → banner "Tiket belum dibayar" + [Izinkan & check-in]
   │     └─ lainnya → pesan sesuai (lihat tabel 6)
   └─ can_check_in? → POST /admin/bookings/{id}/check-in → 200 → sukses
```

## 6. Aturan bisnis & pesan

Urutan pemeriksaan di `CheckInController@checkIn` (semua penolakan `422` + `success:false`):

| # | Kondisi | Pesan |
|---|---|---|
| 1 | Mode semua cabang | "Pilih salah satu cabang di menu atas sebelum melakukan check-in." |
| 2 | Booking bukan cabang aktif | "Tiket ini milik <Cabang>. Scan di cabang tersebut." |
| 3 | Sebelum `check_in_opens_at` | "Check-in dibuka 30 menit sebelum jam mulai, yaitu HH:MM." (nilai dari `config('booking.check_in_lead_minutes')`) |
| 4 | Belum lunas & belum ada izin & tanpa `allow_unpaid` | "Booking belum dibayar. Konfirmasi pembayaran atau minta admin mengizinkan scan." |
| 5 | `ticket.checked_in_at` sudah terisi | "Tiket sudah terpakai." |
| 6 | Status booking bukan `pending`/`confirmed` | "Booking tidak dapat check-in (status tidak aktif)." |

Yang berhasil:

- `ticket.checked_in_at = now()`; tiket tanpa baris ticket dibuat (`status = paid`).
- Booking `pending` dinaikkan menjadi `confirmed`.
- Activity log `checkin`, `Log::info` dengan `admin_id`, event `ticket.checked-in` +
  `booking.updated` disiarkan ke channel privat admin.

Payload `booking` yang dikembalikan (dipakai UI untuk memutuskan tombol):

```json
{
  "id": 175, "booking_code": "BK-ABC123", "customer": "Nama", "room": "REGULAR",
  "booking_date": "2026-12-05", "start_time": "14:00", "end_time": "15:00",
  "duration_hours": 1, "status": "confirmed", "payment_status": "paid",
  "can_scan_unpaid": false, "scan_override_at": null,
  "ticket_id": 91, "checked_in_at": "2026-12-05T14:02:11+07:00",
  "already_used": false, "used_message": null,
  "can_check_in": true, "check_in_opens_at": "2026-12-05T13:30:00+07:00",
  "check_in_too_early": false, "check_in_message": null
}
```

## 7. Belum lunas: izin scan kasir

Kasus: pelanggan membayar tunai di kasir sementara transaksi masih menunggu.

1. Scan/ketik kode → `lookup` menunjukkan `payment_status != paid` dan `can_scan_unpaid=false`.
2. Banner menampilkan **Izinkan & check-in** (satu tombol, satu request):
   `POST /check-in` dengan `{ "allow_unpaid": true }` → server menulis
   `scan_override_at`, `scan_override_by` lalu langsung check-in. Activity log `scan.allow`.
3. Alternatif dari kartu booking: **Izinkan scan** (`POST /bookings/{id}/allow-scan`) lalu
   **Check-in**; izin bisa dicabut lewat **Cabut izin scan**
   (`POST /bookings/{id}/revoke-scan`, log `scan.revoke`). Izin tidak bisa dicabut bila tiket
   sudah terpakai ("Tiket sudah dipindai, izin tidak bisa dicabut.").

## 8. Check-in manual

1. Ketik kode (dengan/tanpa `BOOKPLAY:`, huruf besar/kecil sama) → **Cari**.
2. Kamera dimatikan, `POST /check-in/lookup` dipanggil, kartu booking tampil.
3. Tombol pada kartu mengikuti tabel 3.4. Tiket terpakai langsung memunculkan dialog.
4. Klik item pada daftar "Menunggu check-in" = jalan pintas yang sama (isi + cari).

## 9. Jendela waktu & penutupan otomatis

- Check-in dibuka `check_in_lead_minutes` (default **30**) menit sebelum `start_time`.
- Sebelum itu: `can_check_in=false`, `check_in_too_early=true`, tombol disabled
  "Dibuka HH:MM", banner memberi tahu jam buka.
- Saat halaman dibuka, `AutoCheckOut::run()` menutup tiket yang `start + duration_hours`
  sudah lewat: `checked_out_at = end_time`, booking → `completed` (log + event).
  Tiket seperti itu tetap menjawab **"Tiket sudah terpakai"** saat dipindai ulang.

## 10. Endpoint

| Method | Rute | Fungsi | Sukses | Gagal |
|---|---|---|---|---|
| GET | `/admin/check-in` | Halaman + daftar ruangan berjalan + 5 tiket menunggu | 200 HTML | 403 |
| GET | `/admin/check-in/ready` | Daftar booking yang menunggu scan (dipakai mobile) | 200 `{success,data[]}` | 403 |
| POST | `/admin/check-in/lookup` | Validasi kode, kembalikan payload booking | 200 `{success, booking}` | 404 / 422 |
| POST | `/admin/bookings/{booking}/check-in` | Check-in (opsional `allow_unpaid`) | 200 `{success,message,booking}` | 422 |
| POST | `/admin/bookings/{booking}/allow-scan` | Izinkan scan belum lunas | 200 | 422 |
| POST | `/admin/bookings/{booking}/revoke-scan` | Cabut izin | 200 | 422 |
| POST | `/admin/tickets/{ticket}/check-out` | Tutup sesi lebih awal | 200 | 422 ("Tiket belum check-in." / "Tiket sudah check-out.") |

Semua endpoint menerima JSON (`Accept: application/json`) dan mengembalikan JSON;
klien API memakai rute yang sama supaya aturan tidak bercabang dua.

## 11. Realtime & audit

- Channel privat `channel.admin.tickets` (hanya `role=admin`/`super_admin` aktif):
  - `ticket.checked-in` → daftar ruangan berjalan dimuat ulang + toast.
  - `ticket.checked-out` → idem (termasuk check-out otomatis).
- Activity log: `checkin`, `checkout`, `scan.allow`, `scan.revoke`.
- `Log::info` mencatat `booking_id`, `booking_code`, `admin_id` untuk investigasi.

## 12. Paritas aplikasi mobile

Aplikasi admin memakai `POST check-in/lookup`, `GET check-in/ready`,
`POST bookings/{id}/check-in`, `allow-scan`, `revoke-scan`, dan
`tickets?stage=playing` dari controller yang sama, dengan tampilan setara: bingkai bidik,
banner status, dialog tiket terpakai, izin scan, daftar menunggu scan, daftar ruangan
berjalan, serta suara + getar. Mode "Semua cabang" juga memblokir scan di mobile.

`check-in/ready` sengaja mengembalikan **booking**, bukan tiket, karena daftar "Menunggu
check-in" di web juga berbasis booking: booking yang baru lunas dan belum punya baris
tiket tetap harus muncul. Endpoint ini memakai query yang sama (`readyQuery()`), jadi
kedua klien tidak mungkin menampilkan daftar berbeda. Di mode semua cabang endpoint
mengembalikan `data: []` + pesan agar klien meminta admin memilih cabang.

Perbedaan yang disengaja di mobile: tabel diganti daftar ringkas, tidak ada CSRF
(token Sanctum), check-out memakai dialog konfirmasi (bukan `confirm()` browser), dan
label tombol menampilkan jam buka check-in ("Dibuka 13:30") seperti di kartu web.

## 13. Jaminan uji (test yang harus tetap lulus)

- `AdminCheckInTest` — alur sukses, tiket terpakai, status tidak aktif, lookup tidak ditemukan.
- `AdminCheckInApiTest` — kontrak endpoint mobile, termasuk `GET check-in/ready`
  (booking tanpa baris tiket tetap muncul, cabang lain tidak ikut, mode semua cabang kosong).
- `AdminCheckInBranchGateTest` — super admin mode semua cabang tidak bisa scan; setelah
  pilih cabang bisa; tiket cabang lain ditolak.
- `AdminScanPermissionTest` — belum lunas butuh izin; izin + check-in satu request; cabut izin.
- `AdminTicketStageTest` — filter `ready`/`playing`/`done` untuk daftar.
- `Api/AdminCheckInApiTest` — kontrak endpoint yang dipakai mobile.
- `AdminReauthGateTest` — ganti cabang wajib kata sandi + 2FA.

## 14. Checklist QA manual

1. Kamera belum aktif → placeholder tampil, tombol Mulai aktif.
2. Tolak izin kamera → pesan jelas + saran input manual; scan manual tetap bisa.
3. Scan tiket lunas & dalam jendela → banner hijau + strip "Check-in berhasil", baris muncul
   di ruangan berjalan, item hilang dari daftar menunggu.
4. Scan ulang tiket yang sama → dialog "Tiket sudah terpakai", bukan tombol check-in.
5. Scan tiket belum lunas → banner kuning + tombol **Izinkan & check-in** berhasil.
6. Scan tiket cabang lain → pesan menyebut cabang yang benar.
7. Scan tiket 45 menit sebelum jam mulai → pesan "Check-in dibuka 30 menit…" dan tombol
   "Dibuka HH:MM".
8. Mode Semua cabang → peringatan di atas, area scan tersembunyi, API menolak 422.
9. Kode manual dengan prefix `BOOKPLAY:` → tetap dikenali.
10. Check-out manual & otomatis → baris hilang dari daftar, event/toast muncul.
