# Sisa pekerjaan BookPlay

Daftar ini disusun ulang dari sumber yang ada di repo per **2026-12-04**, dengan pembaruan
**2026-12-05** (E7, C1, C2, C8 selesai; A6 dimulai):
`docs/tahap-pengerjaan.md`, `docs/rencana-admin-mobile.md` (Bagian 5–7, 12–13),
`PRD.md` (Development Roadmap + Keterbatasan), `docs/verifikasi-fitur-mobile.md`
(4m/4n), `docs/api-admin.md`, dan `git status`.

Gerbang yang belum lulus: **G5 selesai**, **G6 (pengujian/regresi)** dan
**G7 (APK final + demo)** belum. Urutan di bawah mengikuti gerbang, bukan selera.

---

## A. G6 — pengujian, regresi, bukti (prioritas tertinggi)

| # | Task | Kondisi sekarang | Bukti yang harus dikumpulkan |
|---|---|---|---|
| A1 | ~~Jalankan & rekam **8 uji negatif** wajib~~ **SELESAI 2026-12-04** | 8 lulus / 27 asersi, terangkum di `docs/bukti-uji-negatif.md` (pemetaan per poin + status code) | — |
| A2 | ~~Regresi **web admin** 5 alur~~ **SELESAI (otomatis)** | 30 lulus / 185 asersi (`AdminDashboardTest`, `AdminBookingManagementTest`, `AdminCheckInTest`, `AdminTransactionStatusTest`, `AdminPagesSmokeTest`, `AdminReportApiTest`). Klik manual browser belum | Tambah screenshot browser sebelum sidang |
| A3 | **Device matrix**: 2 HP fisik (Android lama + baru) + 1 emulator | **Sebagian** — dua HP fisik sudah diuji: M2103K19PG (Android 11) + **M2102J20SG** (Android 12 / SDK 31, MIUI 13 V130, back handler + tambah staf lulus). Emulator belum ada (`emulator -list-avds` kosong) | Tambah 1 emulator |
| A4 | Uji kamera QR **dengan tiket QR tercetak** | Hanya input manual yang terbukti; decode kamera belum (`verifikasi-fitur-mobile.md:201`) | Rekaman/screenshot hasil scan |
| A5 | Uji kamera kondisi **cahaya redup** | Belum | Catatan hasil (lolos/gagal + fallback input manual) |
| A6 | ~~Simpan **tangkapan layar 15 layar** untuk lampiran~~ **SELESAI 2026-12-05** | 15/15 diambil ulang di Poco M3 Pro dengan build final (E7 + FlowRow + E10) lewat `docs/screenshots/shoot-admin.py`; tiap layar diverifikasi teks `uiautomator` sebelum disimpan, 4 berkas diperiksa model penglihatan (`04`, `11`, `13`, `03-device`). `04-tiket.png` yang lama (duplikat layar Cabang) dihapus dan kini benar layar Tiket. Tiga cacat tampilan yang ditemukan langsung diperbaiki: E11 timestamp ISO, E12 chip “Dibatalkan” terpotong, E13 tanggal–nominal menempel (Tahap 8.18) | Opsional: pemeriksaan mata 12 berkas sisanya sebelum masuk lampiran |
| A7 | ~~Catat hasil `./gradlew :app:testDebugUnitTest`~~ **SELESAI** | **21 tes lulus / 0 gagal**, termasuk 8 langkah `ApiFeatureTest`; cara jalan (captcha nonaktif, `MAIL_MAILER=log`) dicatat di `docs/bukti-uji-negatif.md` | — |
| A10 | ~~**Paritas fungsi web admin di HP (A1–A3)**~~ **SELESAI 2026-12-05** | A1 ubah peran/cabang staf dari layar Pengguna (`PATCH /admin/staff/{user}`), A2 dikoreksi (kode pemulihan memang hanya tampil sekali di web; HP juga begitu), A3 keluar dari semua perangkat (`POST /admin/auth/logout-all`). Tahap 8.24–8.25 |
| A11 | ~~**Paritas pencarian/filter daftar (B)**~~ **SELESAI 2026-12-05** | Booking (`q`), Tiket (cari + tanggal + status), Transaksi (tanggal bayar + metode + cari; bug server `q` diperbaiki), Ruangan (`q` + status di API & layar), plus aturan admin cabang hanya melihat akun pelanggan. Tahap 8.26 |
| A8 | **Skrip demo 60 detik** end-to-end | **Sebagian** — skrip + timing ada di `docs/skrip-demo-60-detik.md`; latihan admin (scan → check-in → Tiket) lulus di M2102J20SG; bagian customer (HP A) & laptop belum dijalankan bersamaan | Latihan penuh 3× dengan dua HP + laptop |
| E9 | ~~Uji ulang **check-out tiket dari layar** setelah fix `Accept: application/json` + `expectsJson()`~~ **SELESAI 2026-12-05 (perangkat)** | Poco M3 Pro (M2103K19PG): `POST /admin/tickets/170/check-out` (0-byte body) → **200 OK** 487 ms, UI “Tiket sudah check-out.”, `activity_logs` `checkout`. Bukti `docs/verifikasi-fitur-mobile.md` §4s + `docs/screenshots/devices/04-M2103K19PG-checkout-200.png` | — |
| A9 | ~~Uji perangkat **header tetap** setelah E7~~ **SELESAI 2026-12-05** | `← Kembali ke menu` tetap di `y = 328` sebelum/sesudah 2× gulir pada layar Laporan; bukti `docs/screenshots/devices/03-M2103K19PG-laporan-header-tetap.png` | — |
| E10 | ~~**Pemilih cabang super admin tidak terbawa ke permintaan lain**~~ **SELESAI 2026-12-05 (kode + perangkat)** | Perbaikan: `AdminSessionStore` menyimpan `activeBranchId` + nama cabang, `AdminApiClient` menambahkan `branch_id` ke setiap request admin (kecuali `admin/auth/*`) bila super admin memilih satu cabang, dan label topbar ikut berubah. Bukti di Poco M3 Pro: topbar “Galih Sugeng · PlayBook Gedangan”; `GET /admin/bookings|tickets|transactions?page=1&branch_id=1` semuanya **200**; Scan → lookup `BK-1558783305` → “Tiket siap check-in.” → **check-in tercatat** (`activity_logs`: “Check-in BK-1558783305 (DELUXE)”). Balik ke **Semua cabang** → request tanpa `branch_id`, topbar “Semua cabang” | — |

## B. G7 — rilis, APK, demo

| # | Task | Catatan |
|---|---|---|
| B1 | Kunci **satu URL ngrok** sebelum build final | Risiko "ngrok mati/URL berubah" (`rencana §9`) |
| B2 | Build **APK final** dengan `BOOKPLAY_API_BASE_URL` final | Pastikan bukan URL sementara |
| B3 | Simpan **APK cadangan** + rekaman **video demo 60 detik** | Untuk keadaan darurat sidang |
| B4 | Latihan demo **3×** sampai di bawah 60 detik tanpa membaca catatan | G7 |
| B5 | Cek `adb reverse`/tunnel di mesin demo | `run-all.bat`, `start-usb-tunnel.bat` |

## C. Dokumen laporan TA (BAB 4–5)

| # | Task |
|---|---|
| C1 | ~~**Diagram arsitektur**~~ **SELESAI 2026-12-05** — `docs/diagram-arsitektur.md` + `docs/diagrams/arsitektur-bookplay.svg` (+ PNG 2×), tata letak sudah diperiksa |
| C2 | ~~**Tabel 15 menu → layar → endpoint**~~ **SELESAI 2026-12-05** — `docs/pemetaan-menu-endpoint.md` (7 auth + 81 operasional = 88 route, dari `route:list`; diperbarui 2026-12-05) |
| C3 | ~~Lampiran **15 screenshot**~~ **SELESAI 2026-12-05** — `docs/lampiran-screenshots.md`: 15 gambar + caption + endpoint pemanggil (Gambar A.1–A.15) |
| C4 | ~~Lampiran **bukti uji**~~ **SELESAI 2026-12-05** — `docs/lampiran-bukti-uji.md`: ringkasan angka, tabel 8 uji negatif, bukti perangkat, perintah reproduksi, daftar “belum diuji” |
| C5 | **Skrip + video demo 60 detik** (hasil B3–B4) |
| C6 | ~~**Daftar batasan**~~ **SELESAI 2026-12-05** — `docs/batasan-sistem.md`: 20 butir dalam 3 kelompok (fungsional/teknis/pengujian) dengan alasan + dampak |
| C7 | **Sebagian** — kerangka BAB 4–5 sudah diisi bukti nyata di `docs/draf-bab-4-5.md`; tinggal merapikan kalimat, menempel screenshot, dan verifikasi angka final |
| C8 | ~~Rapikan catatan historis yang kedaluwarsa~~ **SELESAI 2026-12-05** — `docs/api-admin.md`: status di header, paragraf "yang belum ada" diberi penunjuk ke §19.1, keterbatasan nomor baris diperjelas; angka route 79 → 80 di `docs/README.md` |

## D. Celah fitur yang benar-benar belum ada

| # | Task | Temuan |
|---|---|---|
| D1 | ~~**Tambah akun staf admin baru** (web + API + Android)~~ **SELESAI 2026-12-04** | `POST /staff` (web) + `POST /api/v1/admin/staff` (API) lewat `StoreStaffRequest` + `StaffActions`; form "+ Staf" di layar Pengguna; kata sandi sementara 12 karakter hanya tampil sekali; tes `AdminStaffCreateTest` (5) + `AdminStaffApiTest` (5 create). Detail di `docs/tahap-pengerjaan.md` Tahap 8.12 |
| D2 | ~~Verifikasi **hapus staf admin** lewat layar Pengguna~~ **SELESAI** | `DELETE /admin/users/45` **200**, "User deleted."; bukti di `docs/tahap-pengerjaan.md` Tahap 8.11. Hapus staf memakai endpoint users yang sama (policy super admin) — tidak perlu endpoint baru |
| D4 | ~~**Pengaturan Sistem** (PRD Admin §16)~~ **SELESAI UNTUK INFORMASI 2026-12-05** | Halaman web `Pengaturan aplikasi` (super admin) + paritas mobile menu **Lainnya → Pengaturan aplikasi** (`GET|PUT /api/v1/admin/settings`, 4 tes) + `GET /api/v1/app-settings` (publik) + dialog “Tentang PlayBook” di aplikasi pelanggan. Teruji di perangkat (simpan 200, validasi nama wajib). **Belum (keputusan bisnis)**: pajak/service charge, deposit, buffer time (Tahap 8.19 & 8.23) |
| D5 | ~~**B1 Ubah jadwal oleh admin**~~ **SELESAI 2026-12-05** | `POST /admin/bookings/{id}/reschedule` (web + API) + dialog di aplikasi admin; teruji di perangkat (200 OK, `booking_reschedules` + activity log) |
| D6 | ~~**B2 Ubah F&B pada booking**~~ **SELESAI 2026-12-05** | `PUT /admin/bookings/{id}/items` (web + API) + dialog stepper; stok & total menyesuaikan, selisih pada booking lunas menagih ulang; teruji di perangkat |
| D7 | ~~**B4 Hari libur per tanggal**~~ **SELESAI 2026-12-05 (web + API + aplikasi)** | Tabel `closures` + menu Operasional → Hari libur di web; memblokir ketersediaan, booking pelanggan, dan reschedule (6 tes). Paritas mobile 2026-12-05: `ClosureActions`/`StoreClosureRequest`/`ClosurePolicy` + `GET|POST|DELETE /api/v1/admin/closures` (11 tes) + menu **Lainnya → Hari tutup** di aplikasi admin (diuji di Poco M3: tambah, duplikat ditolak, room VVIP, hapus). Tahap 8.22 |
| D8 | ~~**B3 Booking walk-in oleh admin**~~ **SELESAI 2026-12-05** | `users.phone` + `WalkInBooking` service + form web `/admin/bookings/walk-in` + `POST /api/v1/admin/bookings` + form di aplikasi admin. Teruji di perangkat (**201**, pelanggan tamu + telepon, transaksi paid, tiket paid) |
| D9 | ~~**B5 Bukti pembayaran transfer manual**~~ **DIBATALKAN (keputusan pemilik, 2026-12-05)** | Pembayaran memakai Midtrans, jadi tidak ada transfer manual yang perlu dibuktikan |
| D3 | **Pagination katalog di Android** — **keputusan 2026-12-05: tidak dipaginasi** | Katalog pelanggan dimuat penuh secara sengaja karena cache Room harus lengkap agar aplikasi tetap berguna offline; untuk 2 cabang (6 room, puluhan item F&B) ukurannya kecil. Daftar admin yang bisa tumbuh sudah dipaginasi (`/admin/rooms`, booking, tiket, transaksi, pengguna, log). Bila katalog membesar: tambah `per_page` di endpoint lalu sinkron bertahap — catat sebagai pekerjaan lanjutan, bukan utang yang menghalangi demo |

## E. Utang teknis / housekeeping

| # | Task | Catatan |
|---|---|---|
| E1 | ~~**Commit pekerjaan G1–G5**~~ **SELESAI 2026-12-04** | `f284bc1` (G1–G5), `76f75b4` (fix okupansi + bukti G6), `eb6be06` (BackHandler). Idealnya tetap dipecah per menu sesudah ini |
| E2 | ~~Masukkan artefak uji ke `.gitignore`~~ **SELESAI** | `.ui.xml` diabaikan; `tap.sh` sudah di-commit |
| E3 | ~~Perbarui angka tes di dokumentasi~~ **SELESAI** | `docs/README.md:44`, `docs/rencana-admin-mobile.md:270`, `docs/bukti-uji-negatif.md`, `docs/draf-bab-4-5.md` sekarang **515 tes / 2.505 asersi** backend + 21 `@Test` Android; route admin API **88** |
| E4 | ~~Perbarui tabel status `rencana-admin-mobile.md` §13~~ **SELESAI** | Baris 10/11 → Selesai; baris 12 → Sebagian (device matrix & QR fisik belum) |
| E5 | Pertimbangkan **nilai absolut/`cover_url`** saat host berubah | Batasan (`docs/android.md:305`): URL foto relatif, mengikuti base URL — bukan bug, tapi perlu dicatat di laporan |
| E6 | ~~Uji perangkat **BackHandler** (Tahap 8.11)~~ **SELESAI 2026-12-04** | Lulus di M2102J20SG: Laporan → back sistem → menu Lainnya, app tetap fokus (`mCurrentActivity`). Bukti di `docs/tahap-pengerjaan.md` Tahap 8.13 |
| E8 | ~~Uji perangkat **form tambah staf** (Tahap 8.12)~~ **SELESAI 2026-12-04** | Lulus di M2102J20SG: "+ Staf" → Simpan → `POST /admin/staff` **201** (974 ms) + dialog kata sandi sementara; DB user #47 (admin, cabang Sedati, 2FA null, pivot ada); login akun baru berhenti di **enrollment QR**. Akun uji #46/#47 sudah dihapus |
| E11 | ~~Timestamp ISO mentah di tiket/booking~~ **SELESAI 2026-12-05** | `ui/admin/AdminFormat.kt` → `05-12-2026 01:13`; dipakai di kartu tiket, detail tiket, detail booking (Tahap 8.18) |
| E12 | ~~Chip “Dibatalkan” terpotong di tepi kanan~~ **SELESAI 2026-12-05** | Baris chip `AdminReportsScreen` diganti `FlowRow` → dua baris, semua label utuh |
| E14 | ~~Teks usang “menu … menyusul pada G4–G6” di menu Lainnya + komponen `Placeholder` tak terpakai~~ **SELESAI 2026-12-05** | Teks diganti menjadi keterangan bahwa semua menu aktif; `Placeholder` dihapus |
| E13 | ~~“Pendapatan per hari”: tanggal & nominal menempel~~ **SELESAI 2026-12-05** | `RevenueRow` memakai `Row.fillMaxWidth()` sehingga `SpaceBetween` bekerja |
| E7 | ~~Tombol "← Kembali ke menu" di dalam area gulir~~ **SELESAI 2026-12-05 (kode)** | Tombol dipindah ke header tetap lewat komponen `SubScreen` di `AdminShell.kt`; tab "Lainnya" tidak lagi memakai scroll induk. `:app:compileDebugKotlin` + `:app:assembleDebug` **BUILD SUCCESSFUL**. Uji mata di perangkat masuk daftar Fase 1 (A9) |

## F. Di luar lingkup MVP (belum, keputusan: tidak dikerjakan)

Dari `PRD.md` Future Development + `docs/rencana-admin-mobile.md` §2.2 — **jangan
dikerjakan** tanpa Change Control:

- FCM push notification nyata (sekarang notifikasi lokal).
- Realtime dashboard (Reverb/Echo; `BROADCAST_CONNECTION=log`).
- Refund + rekonsiliasi pembayaran.
- Kebijakan pembatalan berbayar, deposit, pajak/service charge, buffer time.
- Role `operator` atau role baru.
- Jadwal visual per room (timeline harian).
- Promo/voucher, loyalty, ulasan.
- Multi-cabang lebih dari 2 + laporan tren 30 hari.
- Midtrans produksi (sekarang sandbox), SMTP produksi (sekarang `MAIL_MAILER=log`).

---

## Ringkasan urutan kerja yang disarankan

1. ~~**E1** commit dulu~~ **selesai** (`f284bc1`).
2. ~~**A1, A2, A7** bukti otomatis~~ **selesai** (`docs/bukti-uji-negatif.md`).
3. ~~**E7, C1, C2, C8**~~ **selesai 2026-12-05** (`docs/tahap-pengerjaan.md` Tahap 8.15).
4. ~~**A9, E9** (header tetap + check-out di HP)~~ **selesai 2026-12-05 di Poco M3 Pro** (`docs/verifikasi-fitur-mobile.md` §4s).
6. **A4, A5, A3** (kamera QR tercetak, cahaya redup, emulator).
7. **C3–C7** (lampiran BAB 4–5: tempel 15 screenshot hasil A6, daftar batasan, demo).
6. ~~**D2** hapus staf~~ **selesai**; ~~**D1** tambah staf (web + API + Android)~~ **selesai 2026-12-04** (`docs/tahap-pengerjaan.md` Tahap 8.12).
7. **A8, B1–B5, C3–C7** (demo, APK final, sisa BAB 4–5).
