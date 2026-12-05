# Product Requirements Document (PRD)

## BookPlay

### Versi dokumen: 3.0
### Status: MVP terintegrasi, multi-cabang, siap demo operasional
### Tanggal pembaruan: 2026-11-30

## Daftar Isi

1. [Product Overview](#product-overview)
2. [Product Goals](#product-goals)
3. [Target Users](#target-users)
4. [Technology Stack](#technology-stack)
5. [Mobile Application Requirements](#mobile-application-requirements)
6. [Admin Web Requirements](#admin-web-requirements)
7. [Main User Flow](#main-user-flow)
8. [Payment Requirements](#payment-requirements)
9. [Business Rules](#business-rules)
10. [Non-Functional Requirements](#non-functional-requirements)
11. [Kondisi Pengujian](#kondisi-pengujian)
12. [Development Roadmap](#development-roadmap)
13. [Acceptance Criteria](#acceptance-criteria)
14. [Keterbatasan yang Diketahui](#keterbatasan-yang-diketahui)
15. [Future Development](#future-development)

## Product Overview

### Nama produk
BookPlay

### Deskripsi aplikasi
BookPlay adalah platform booking ruang PlayStation yang menghubungkan pelanggan (aplikasi Android) dan pengelola (web admin) dalam satu backend Laravel. Pelanggan dapat memilih cabang, melihat room beserta foto, memilih tanggal dan jam, menambah F&B atau memakai paket bundling, membayar (online atau di kasir), lalu menunjukkan tiket QR saat check-in. Admin mengelola katalog, booking, pembayaran, check-in/check-out, laporan, serta cabang dan staf.

### Latar belakang
Proses booking manual rawan bentrok jadwal, salah catat pembayaran, dan sulit dipantau ketika usaha punya lebih dari satu lokasi. BookPlay menyatukan katalog, jadwal, transaksi, tiket, dan laporan dalam satu sistem dengan dukungan **dua cabang** (Gedangan dan Sedati) dalam satu database.

### Permasalahan yang diselesaikan
- Ketersediaan room dan jam operasional tidak terlihat real-time.
- Booking dan pembayaran tercatat terpisah dari jadwal.
- F&B tidak terhubung ke transaksi booking.
- Sulit mencegah tiket dipakai dua kali.
- Data antar cabang bercampur atau justru tidak terlihat.
- Laporan pendapatan harus dihitung manual.

### Solusi
- Aplikasi pelanggan: pilih cabang, booking room/paket, F&B, pembayaran, tiket QR, reschedule, pembatalan, riwayat.
- Web admin: dashboard per cabang, katalog, booking, tiket, check-in/out, transaksi, laporan CSV/PDF, cabang, staf.
- Backend Laravel: REST API `/api/v1` + Sanctum, validasi stok/jadwal, idempotency, webhook Midtrans, email invoice/OTP.
- Pembatasan data per cabang di server (bukan hanya di tampilan).

### Kondisi project saat ini
- Mobile Android (**Kotlin, Jetpack Compose, MVVM**) terhubung ke API melalui Retrofit/OkHttp, dengan cache Room (versi skema 9) dan antrean sinkronisasi offline.
- Backend **Laravel 13 + MySQL** dengan API `/api/v1`, Sanctum, OTP email, Midtrans Snap + webhook, invoice email/PDF, dan scheduler auto check-out.
- Web admin Blade + Tailwind dengan **design system** (token warna, komponen `x-card`, `x-badge`, `x-stat`, `x-page-header`, dll).
- **Multi-cabang**: 2 cabang aktif (Gedangan `PSB-GDG`, Sedati `PSB-BDR`), role **super admin** dan **admin cabang**, pemisahan data di query + policy.
- **Login admin dua langkah**: kata sandi + OTP email.
- **Tiket QR**: terbit untuk booking apa pun (termasuk tunai), check-in lewat scan/kode, check-out, auto check-out.
- **Izin scan untuk tiket belum lunas**: ditolak secara default, admin dapat mengizinkan (tercatat siapa/kapan).
- **Laporan**: pendapatan, okupansi, F&B, rekap per cabang + total keseluruhan, export CSV/PDF.
- **Foto room** tersimpan di storage publik dan tampil di admin serta aplikasi.
- **Notifikasi lokal** “Check-in berhasil” pada perangkat pelanggan (polling tiket 8 detik); bukan FCM.
- **Audit log** aksi admin (login, pembayaran, izin scan, check-in/out, cabang, staf) di menu **Log Aktivitas**.

## Product Goals

- Menyediakan booking PlayStation yang cepat, jelas, dan terstruktur.
- Menampilkan ketersediaan room, jam operasional, dan harga secara akurat.
- Menggabungkan F&B dan paket bundling dalam satu transaksi.
- Memberi tiket digital (QR) yang aman dari pemakaian ganda.
- Memisahkan data dan kewenangan antar cabang tanpa menggandakan database.
- Menyediakan laporan keuangan per cabang dan total keseluruhan.
- Menjaga pengalaman tetap berguna saat koneksi terputus (cache + antrean).

## Target Users

### 1. Pelanggan (aplikasi Android)
Membuat akun (verifikasi OTP), memilih cabang, booking room/paket, memesan F&B, membayar, menunjukkan tiket QR, mengubah jadwal atau membatalkan sesuai aturan.

### 2. Admin cabang (web)
Mengelola operasional cabangnya: katalog, booking, tiket, check-in/out, transaksi, laporan. Tidak dapat melihat/mengubah data cabang lain (ditolak **403**).

### 3. Super admin (web)
Mengelola seluruh cabang: mode **“Semua cabang”** atau satu cabang, ringkasan per cabang + total, mengelola cabang dan staf, serta seluruh data lintas cabang.

### 4. Operator (rencana)
Role khusus petugas lokasi belum dibuat. Saat ini fungsi operasional (scan, check-in, check-out) dijalankan oleh admin cabang.

## Technology Stack

### Mobile (Android)
| Komponen | Teknologi | Status |
|---|---|---|
| Bahasa | Kotlin | Diterapkan |
| UI | Jetpack Compose + Material 3 | Diterapkan |
| Arsitektur | MVVM (ViewModel + StateFlow) | Diterapkan |
| Navigasi | Navigation Compose | Diterapkan |
| HTTP | Retrofit + OkHttp | Diterapkan |
| Auth | Email/password + OTP, Google Sign-In, token Sanctum | Diterapkan |
| Cache lokal | Room (skema 9) + SharedPreferences | Diterapkan |
| Offline | Cache katalog + antrean booking/batal/profil | Diterapkan |
| Pembayaran | Midtrans UIKit (Snap) | Diterapkan (sandbox) |
| QR tiket | QR dibuat di aplikasi dari kode booking | Diterapkan |
| Notifikasi | Notifikasi lokal saat check-in (polling 8 detik) | Diterapkan |
| Push FCM | FCM | Belum diterapkan |

### Web admin
| Komponen | Teknologi | Status |
|---|---|---|
| Framework | Laravel + Blade | Diterapkan |
| Styling | Tailwind + CSS token desain | Diterapkan |
| Data | MySQL via Eloquent | Diterapkan |
| Grafik | Chart.js | Diterapkan (laporan) |
| Export | CSV + PDF (DomPDF) | Diterapkan |
| Realtime | Reverb/Echo dikonfigurasi, tetapi `BROADCAST_CONNECTION=log` | Belum aktif |
| Multi-cabang | Scope query + policy + pemilih cabang | Diterapkan |
| Login admin | Kata sandi + OTP email (2 langkah) | Diterapkan |

### Backend
| Komponen | Teknologi | Status |
|---|---|---|
| API | Laravel REST `/api/v1` | Diterapkan |
| Database | MySQL (satu database, kolom `branch_id`) | Diterapkan |
| Auth API | Sanctum | Diterapkan |
| OTP | Tabel `email_verification_codes`, 6 digit, TTL 10 menit | Diterapkan |
| Idempotency | Tabel `idempotency_keys` | Diterapkan |
| Pembayaran | Midtrans Snap + webhook SHA-512 | Diterapkan |
| Email | Invoice (queue) + OTP (langsung) | Diterapkan |
| Scheduler | `bookings:auto-checkout` tiap menit | Diterapkan |
| Testing | PHPUnit feature tests (496 tes) | Diterapkan |

## Mobile Application Requirements

### 1. Splash & Bootstrap
- Menampilkan splash singkat lalu memuat sesi dari penyimpanan lokal.
- Jika belum login → layar masuk; jika login tetapi belum memilih cabang → layar pilih cabang.
- Status: diterapkan.

### 2. Login
- Email + kata sandi; tersedia juga **Login Google**.
- Validasi format email dan panjang kata sandi; pesan error jelas.
- Akun berstatus `pending` harus verifikasi OTP lebih dulu.
- Status: diterapkan.

### 3. Register & OTP
- Nama, email, kata sandi (min. 8), konfirmasi.
- Sistem mengirim OTP 6 digit; verifikasi membuat akun aktif.
- Kirim ulang OTP memiliki cooldown (60 detik).
- Status: diterapkan.

### 4. Lupa / Reset Kata Sandi
- Masukkan email → OTP → kata sandi baru.
- Status: diterapkan (aplikasi dan admin).

### 5. Pilih Cabang
- Layar cabang menampilkan nama, kota, alamat (jika diisi), status aktif.
- Cabang aktif tampil di Beranda (kartu “CABANG AKTIF”) dan Profil.
- Mengganti cabang mengosongkan cache katalog lalu memuat ulang katalog cabang tersebut.
- Status: diterapkan.

### 6. Beranda
- Sapaan, kartu cabang aktif + tombol **Ganti**, aksi cepat (Booking, Bundling, F&B), dan kartu **Booking terakhir**.
- Kartu booking terakhir memakai **booking paling baru** dan menampilkan **nama cabang**.
- Status: diterapkan.

### 7. Booking Room
- Pilih tanggal, jam mulai, durasi (1–12 jam), dan room.
- Jumlah unit per room diperhitungkan; jam di luar operasional ditolak.
- Perubahan tanggal/jam memuat ulang ketersediaan dari server.
- Status: diterapkan.

### 8. Ketersediaan & Operasional
- Server menghitung sisa unit untuk slot yang dipilih (overlap + jumlah unit).
- Jam operasional per hari per cabang; booking tidak boleh melewati tengah malam.
- Status: diterapkan.

### 9. Paket Bundling
- Paket memiliki durasi dan isi F&B; **room dipilih sistem** sesuai cabang.
- Pelanggan hanya memilih tanggal, jam, dan F&B tambahan.
- Status: diterapkan.

### 10. F&B
- Daftar menu per cabang/kategori, tombol tambah/kurang, total real-time.
- Item tidak tersedia (flag admin) atau stok kurang ditolak server.
- Stok dikurangi saat booking dibuat dan dikembalikan saat dibatalkan.
- Status: diterapkan.

### 11. Ringkasan Booking
- Menampilkan room/paket, cabang, tanggal, jam, durasi, rincian biaya, F&B, total.
- Metode pembayaran: **Bayar online** (Midtrans) atau **Bayar di tempat**.
- Untuk tunai, daftar kanal Midtrans disembunyikan dan tombol berubah menjadi “Simpan booking (bayar di tempat)”.
- Status: diterapkan.

### 12. Pembayaran
- Online: Midtrans Snap (QRIS, e-wallet, VA, kartu, convenience store, paylater).
- Tunai: transaksi `pending` sampai admin mengonfirmasi; tiket tetap terbit.
- Halaman `/payment/finish` milik BookPlay ditampilkan sebagai struk/ringkasan.
- Status: diterapkan (sandbox).

### 13. Tiket QR
- Tiket menampilkan QR (`BOOKPLAY:<kode>`), kode booking, cabang, room/paket, jadwal, status.
- **Semua tiket punya QR**, termasuk yang belum dibayar (label “Belum dibayar”).
- Urutan: **booking terbaru di atas** (bukan berdasarkan jam main).
- Tiket yang sudah dipakai tetap tampil dengan status **“Sedang bermain”**.
- Tiket hilang dari daftar setelah **jam main berakhir** (jam mulai + durasi), bukan sejak jam mulai.
- Status: diterapkan.

### 14. Riwayat Transaksi
- Daftar booking + status pembayaran; urutan **booking terbaru di atas**.
- Aksi: lihat pembayaran, rincian, bayar (jika pending), batalkan (sesuai aturan).
- Status: diterapkan.

### 15. Ubah Jadwal (Reschedule)
- Pelanggan dapat memilih tanggal/jam baru selama tiket belum dipindai.
- Server memeriksa ketersediaan room; bersifat idempoten.
- Status: diterapkan.

### 16. Pembatalan
- Dapat dibatalkan selama belum check-in; stok F&B dikembalikan.
- Status: diterapkan.

### 17. Profil
- Nama, email, cabang aktif, riwayat transaksi, tiket, tentang aplikasi, logout.
- Status: diterapkan.

### 18. Notifikasi Check-in
- Saat admin memindai tiket, perangkat pelanggan menampilkan notifikasi lokal
  **“Check-in berhasil”** (kode tiket + room).
- Aplikasi memeriksa status tiket tiap **8 detik** + saat aplikasi kembali aktif.
- Sinkronisasi katalog penuh tiap 120 detik.
- Status: diterapkan (bukan push FCM).

### 19. Offline Cache & Antrean
- Katalog (room, F&B, paket, jam operasional, foto) di-cache Room.
- Booking/batal/profil saat offline masuk antrean dan dikirim saat online.
- Perubahan yang tidak dikenal jenisnya diantrekan tanpa dibuang.
- Status: diterapkan.

## Admin Web Requirements

### 1. Login Admin (2 langkah)
- Kata sandi diverifikasi tanpa membuat sesi; OTP 6 digit dikirim ke email admin.
- OTP berlaku 10 menit, maksimal 3 percobaan, kirim ulang setelah 60 detik, sekali pakai.
- Setelah OTP benar, sesi dibuat.
- Status: diterapkan.

### 2. Dashboard
- Kartu ringkasan: pendapatan, booking hari ini, room aktif, tiket menunggu check-in.
- Super admin: tabel **Ringkasan per cabang** + baris **Total keseluruhan**.
- Status: diterapkan.

### 3. Pemilih Cabang
- Topbar: **Semua cabang** (super admin) atau cabang tertentu.
- Mode semua cabang menampilkan data gabungan; pembuatan katalog baru memerlukan cabang spesifik.
- Admin cabang terkunci pada cabangnya.
- Status: diterapkan.

### 4. Booking
- Daftar dengan filter/pencarian; kolom **Cabang** untuk super admin.
- Detail: pelanggan, jadwal, room/paket, F&B, pembayaran, tiket, timeline status.
- Aksi: ubah status, ubah pembayaran, kirim ulang invoice, batalkan.
- **Izin scan tiket** untuk booking belum lunas (tercatat waktu + admin, bisa dicabut).
- Status: diterapkan.

### 5. Tiket
- Daftar tiket dengan filter tahap (menunggu check-in, check-in, selesai).
- Detail tiket + QR, tombol check-in/check-out.
- Status: diterapkan.

### 6. Check-in
- Scan QR (kamera) atau input kode; mendukung prefix `BOOKPLAY:`.
- Validasi: cabang, pembayaran/izin, jendela 30 menit sebelum jam mulai, status booking, belum pernah check-in.
- Tiket unpaid: tombol **“Izinkan & check-in”** langsung pada banner hasil scan/panel manual.
- Check-in ganda dicegah; tiket yang sudah sukses tidak muncul lagi di daftar scan.
- Status: diterapkan.

### 7. Check-out & Auto Check-out
- Check-out manual dari tiket; room kembali tersedia.
- Scheduler menutup sesi yang melewati jam selesai.
- Status: diterapkan.

### 8. Transaksi
- Daftar + filter status/metode/tanggal/pencarian; kolom Cabang.
- Kartu **Laporan keuangan per cabang** (jumlah transaksi, lunas, menunggu, total lunas) + **Total keseluruhan**.
- Detail: ubah status pembayaran (paid/pending/failed/refunded/expired) dan metode.
- Mengubah ke `paid` mengonfirmasi booking + menerbitkan tiket; `paid_at` dipertahankan.
- Status: diterapkan.

### 9. Laporan
- Filter tanggal, room, status.
- KPI: total pendapatan, total booking, okupansi, pendapatan F&B, grafik per tanggal.
- Kartu **Laporan keuangan per cabang**: booking, lunas, pendapatan room, F&B, total + **Total keseluruhan**.
- Export **CSV** dan **PDF** (rekap per cabang + kolom cabang per transaksi).
- Status: diterapkan.

### 10. Katalog Room & Foto
- CRUD room (nama, tipe, harga/jam, jumlah unit, status), kategori, fasilitas.
- Unggah foto (resize + konversi JPEG, cover, urutan, hapus); tampil di aplikasi.
- Status: diterapkan.

### 11. F&B
- CRUD kategori dan item (harga, stok/quantity, ketersediaan).
- Status: diterapkan.

### 12. Paket Bundling
- CRUD paket (harga, durasi, isi F&B, cabang, aktif).
- Status: diterapkan.

### 13. Jam Operasional
- Pengaturan per hari per cabang (buka/tutup, jam buka, jam tutup).
- Status: diterapkan.

### 14. Pelanggan & Staf
- Daftar pengguna, detail, role, status, hapus.
- **Staf**: buat/ubah admin, tetapkan role dan cabang; guard super admin terakhir.
- Status: diterapkan.

### 15. Cabang
- CRUD cabang (kode, nama, kota, alamat, telepon, aktif).
- Cabang dengan booking mendatang tidak dapat dinonaktifkan.
- Status: diterapkan.

### 16. Pengaturan Sistem
- Halaman **Pengaturan aplikasi** (super admin): nama usaha, telepon/WhatsApp CS, email CS,
  teks kebijakan pembatalan dan kebijakan check-in. Tersimpan di tabel `settings` dan
  dikirim ke aplikasi pelanggan lewat `GET /api/v1/app-settings` (publik) untuk dialog
  **Tentang PlayBook** di Profil.
- Aturan yang mengubah perhitungan uang (pajak, service charge, deposit, buffer time)
  **belum ada** karena menunggu keputusan bisnis pemilik usaha.
- Status: **sebagian diterapkan** (informasi & kebijakan); pajak/deposit belum.

## Main User Flow

### Pelanggan
1. Daftar / login (OTP bila perlu).
2. Pilih cabang (Gedangan/Sedati).
3. Beranda → pilih room atau paket.
4. Pilih tanggal, jam mulai, durasi; lihat ketersediaan.
5. Tambah F&B (opsional).
6. Periksa ringkasan & total.
7. Pilih **Bayar online** atau **Bayar di tempat**.
8. Tiket + QR terbit (status mengikuti pembayaran).
9. Datang → tunjukkan QR → admin scan → check-in (bila tunai, admin dapat mengizinkan).
10. Bermain → admin check-out / auto check-out.

### Admin cabang
1. Login (kata sandi + OTP).
2. Dashboard cabang.
3. Pantau booking & tiket hari ini.
4. Konfirmasi pembayaran tunai bila pelanggan membayar di kasir.
5. Scan QR / input kode → check-in (dengan izin bila belum lunas).
6. Check-out setelah sesi selesai.
7. Kelola katalog cabang dan lihat laporan cabang.

### Super admin
1. Login (kata sandi + OTP).
2. Pilih mode **Semua cabang** atau cabang tertentu.
3. Pantau ringkasan per cabang + total.
4. Kelola cabang, staf, katalog lintas cabang.
5. Unduh laporan CSV/PDF.

## Payment Requirements

### Alur
- Booking disimpan → transaksi dibuat dengan status `pending`.
- Online: Snap token dibuat, pelanggan membayar di UI Midtrans, status diperbarui oleh webhook (signature SHA-512 diverifikasi).
- Tunai: transaksi `pending`; admin mengubah ke `paid` saat pelanggan membayar di kasir.
- Saat lunas: booking `confirmed`, tiket terbit/berstatus `paid`, email invoice dikirim.
- Gagal/kedaluwarsa: status transaksi diperbarui, tiket tidak dapat dipakai.

### Status implementasi
- Midtrans Snap + webhook: diterapkan (lingkungan sandbox).
- Invoice email + PDF + kirim ulang: diterapkan.
- Tunai + konfirmasi admin: diterapkan.
- Scan tiket tunai: **butuh izin admin** (tercatat).
- Refund/payment proof/split payment: belum ada.
- Verifikasi pembayaran Midtrans end-to-end dengan uang nyata belum diuji.

## Business Rules

- Satu slot room tidak boleh melebihi jumlah unit yang tersedia. **Diterapkan** (validasi server + lock).
- Overlap dihitung dari jam mulai + durasi, bukan hanya jam mulai. **Diterapkan.**
- Booking tidak boleh melewati tengah malam. **Diterapkan.**
- Harga room/paket + F&B dihitung server. **Diterapkan.**
- Stok F&B berkurang saat booking, kembali saat batal. **Diterapkan.**
- Tiket terbit untuk semua booking (termasuk tunai). **Diterapkan.**
- Scan tiket unpaid ditolak kecuali admin memberi izin. **Diterapkan.**
- Check-in hanya dalam jendela 30 menit sebelum jam mulai (dan belum lewat selesai). **Diterapkan.**
- Check-in ganda dicegah (tiket hilang dari daftar scan). **Diterapkan.**
- Tiket pelanggan tampil sampai jam selesai, lalu hilang. **Diterapkan.**
- Urutan tiket/transaksi: **booking terbaru di atas**. **Diterapkan.**
- Reschedule hanya sebelum check-in dan tunduk pada ketersediaan. **Diterapkan.**
- Pembatalan mengembalikan stok F&B. **Diterapkan.**
- Data antar cabang tidak boleh bocor; akses lintas cabang = **403**. **Diterapkan.**
- Admin cabang tidak dapat mengelola cabang/staf. **Diterapkan.**
- Super admin terakhir tidak dapat diturunkan. **Diterapkan.**

### Aturan yang belum ada
- Batas waktu pembayaran otomatis (expiry) untuk booking pending.
- Kebijakan pembatalan berbayar/deposit.
- Pajak, service charge, biaya admin, pembulatan.
- Buffer/cleaning time antar sesi.
- Dynamic pricing peak/off-peak.
- Closure/holiday per tanggal.
- Refund dan pengembalian dana.
- No-show policy.
- Audit log perubahan data.

## Non-Functional Requirements

### Performance
- Polling status tiket tiap 8 detik (ringan), katalog tiap 120 detik.
- Notifikasi check-in muncul ±6 detik setelah scan (diuji di perangkat).
- Halaman admin tetap responsif dengan pagination pada daftar besar.
- Catatan: mobile memuat seluruh halaman data katalog; cocok untuk dataset kecil (2 cabang).

### Security
- API memakai Sanctum; validasi Laravel di semua endpoint.
- Web admin: sesi + OTP dua langkah, throttle OTP (kirim/verifikasi), guard role + cabang di policy.
- Data cabang difilter di server; permintaan lintas cabang ditolak 403.
- Secret (Midtrans, mail, DB) hanya di `.env`, tidak di repo.
- Belum ada 2FA pelanggan atau manajemen sesi aktif (audit log admin sudah ada).

### Reliability
- Idempotency untuk pembuatan booking dan pembayaran (klik ganda tidak menggandakan data).
- Transaksi database + `lockForUpdate` untuk stok dan check-in.
- Auto check-out terjadwal tiap menit.
- Cache offline menjaga aplikasi tetap terbaca saat offline.

### Maintainability
- Backend: controller/service/model terpisah, policy per entitas, tes fitur per modul.
- Android: ViewModel + repository + Room; design token terpusat.
- Dokumentasi: `docs/setup.md`, `docs/ui-ux-audit.md`, `docs/qa-full-2026-11-30.md`, `docs/prompts/`.

### Scalability
- Satu database dengan `branch_id`; penambahan cabang tidak memerlukan database baru.
- Katalog dan laporan sudah difilter per cabang.
- Belum ada sharding/read replica; cocok untuk skala UMKM.

### UX & Accessibility
- Bahasa Indonesia konsisten; format Rupiah dan tanggal Indonesia.
- Target sentuh ≥48dp; kontras mengikuti WCAG AA; status memakai chip + label (bukan warna saja).
- Empty state, loading, error, dan konfirmasi tersedia di layar utama.

## Kondisi Pengujian

| Jenis | Hasil |
|---|---|
| PHPUnit backend | **496 tes lulus** (2.430 assertions) |
| Unit test Android | **12 tes lulus** |
| Uji alur API + web admin | **38/38 pemeriksaan lulus** |
| Uji UI perangkat | Beranda, Transaksi, Tiket, Profil sesuai |
| Bug terbuka | Tidak ada yang diketahui |

Laporan rinci: `docs/qa-full-2026-11-30.md` dan `docs/qa-e2e-2026-11-30.md`.

## Development Roadmap

| Tahap | Fokus | Status |
|---|---|---|
| 1 | UI Android pelanggan (Compose) | Selesai |
| 2 | Web admin (Blade/Tailwind + design system) | Selesai |
| 3 | Backend API + autentikasi + logika bisnis | Selesai |
| 4 | Database MySQL + integrasi | Selesai |
| 5 | Integrasi mobile ↔ backend | Selesai |
| 6 | Midtrans Snap + webhook + invoice | Selesai (sandbox) |
| 7 | Tiket QR, check-in/out, izin scan | Selesai |
| 8 | Laporan + export CSV/PDF per cabang | Selesai |
| 9 | Multi-cabang + super admin + staf | Selesai |
| 10 | Foto room end-to-end | Selesai |
| 11 | Reschedule, batal, reset kata sandi | Selesai |
| 12 | Notifikasi check-in (lokal) | Selesai |
| 13 | FCM push, refund, business rules | Belum |
| 14 | Deployment produksi + monitoring | Belum |

## Acceptance Criteria

### Pelanggan
- Dapat daftar/login dengan OTP dan memilih cabang. **Terpenuhi.**
- Dapat melihat room + foto dan memeriksa ketersediaan. **Terpenuhi.**
- Dapat booking room/paket + F&B dan melihat total. **Terpenuhi.**
- Dapat membayar online atau memilih bayar di kasir. **Terpenuhi.**
- Mendapat tiket QR, termasuk untuk pembayaran tunai. **Terpenuhi.**
- Dapat mengubah jadwal atau membatalkan sebelum check-in. **Terpenuhi.**
- Melihat riwayat transaksi dengan urutan terbaru. **Terpenuhi.**
- Menerima notifikasi saat tiket dipindai. **Terpenuhi (lokal).**

### Admin
- Login dua langkah dengan OTP. **Terpenuhi.**
- Dashboard dan ringkasan per cabang + total. **Terpenuhi.**
- Mengelola katalog, foto room, jam operasional. **Terpenuhi.**
- Mengonfirmasi pembayaran tunai dan menerbitkan tiket. **Terpenuhi.**
- Scan/kode check-in, izin scan tiket unpaid, check-out. **Terpenuhi.**
- Melihat transaksi dan laporan per cabang + total. **Terpenuhi.**
- Export CSV/PDF. **Terpenuhi.**
- Mengelola cabang dan staf (super admin). **Terpenuhi.**
- Pemisahan akses cabang (403). **Terpenuhi.**

### Backend
- Integritas stok/jadwal dan pencegahan booking ganda. **Terpenuhi.**
- Idempotensi transaksi/booking. **Terpenuhi.**
- Status booking/pembayaran/tiket konsisten. **Terpenuhi untuk alur utama.**
- Webhook Midtrans terverifikasi. **Terpenuhi (sandbox).**

## Keterbatasan yang Diketahui

- **Realtime** belum aktif: `BROADCAST_CONNECTION=log`; pembaruan admin bergantung refresh.
- **Push notification** memakai notifikasi lokal; tidak muncul jika aplikasi dimatikan total (butuh FCM).
- **Midtrans** baru diuji sandbox; webhook uang nyata belum diverifikasi.
- **Kamera QR** pada halaman check-in belum diuji otomatis (input kode sudah diuji).
- **Email OTP/Invoice** bergantung konfigurasi SMTP; saat pengujian dibaca dari log.
- Alamat/telepon cabang Sedati dapat kosong sampai diisi admin.
- Belum ada refund, pajak, deposit, kebijakan pembatalan berbayar, atau promo.
- Role **operator** belum ada; fungsi operasional dijalankan admin.

## Future Development

- FCM push notification (status pembayaran, check-in, pengingat jadwal).
- Aktifkan Reverb untuk dashboard realtime.
- Refund + rekonsiliasi pembayaran.
- Kebijakan pembatalan, deposit, pajak/service charge, buffer time.
- Role operator dengan akses terbatas ke check-in.
- Jadwal visual per room (timeline harian).
- Promo/voucher, loyalty, ulasan.
- Multi-cabang lebih dari 2 + laporan tren 30 hari.
- Deployment produksi (HTTPS tetap, backup DB, monitoring).

## Ringkasan

BookPlay kini merupakan MVP terintegrasi yang mencakup aplikasi pelanggan, web admin multi-cabang, backend API, pembayaran Midtrans, tiket QR dengan kontrol check-in, laporan keuangan per cabang + total, serta pengujian otomatis yang luas. Alur inti dari pemilihan cabang sampai check-out telah berjalan dan diuji end-to-end. Pengembangan berikutnya berfokus pada notifikasi push sungguhan (FCM), realtime dashboard, kebijakan bisnis (refund/pajak/deposit) dan deployment produksi.
