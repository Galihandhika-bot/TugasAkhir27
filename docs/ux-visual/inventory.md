# Inventory — permukaan yang diaudit

Perangkat: HP fisik 1080×2400 (density 401). Semua state diambil dari build debug
yang terpasang, terhubung ke backend lokal lewat `adb reverse`.

## Pelanggan

| Layar | Cara mencapai | State yang diperiksa |
|---|---|---|
| Beranda | tab Beranda | sesi aktif dengan 1 booking lunas (`customer/01-dashboard.png`, `customer/home-after.png`) |
| Booking | tab Booking | daftar jadwal (`customer/booking.png`) |
| Tiket | tab Tiket | kosong/riwayat (`customer/tiket.png`) |
| Profil | tab Profil | akun + baris "Buka panel admin" (`customer/profil.png`, `profil-after.png`, `profil-after2.png`) |
| Login pelanggan | belum (keluar akun pelanggan tidak dilakukan) | hanya dibaca dari kode `AuthScreen` |

## Admin

| Layar | Cara mencapai | State yang diperiksa |
|---|---|---|
| Login langkah 1 | Profil → Buka panel admin (tanpa sesi) | kosong (`admin/10-login.png`), terisi (`admin/10-login-filled.png`), sesudah (`admin/23-login-after.png`) |
| Login langkah 2 (2FA) | setelah kata sandi | kosong (`admin/13-login-2fa.png`), terisi (`admin/13b-login-2fa-filled.png`) |
| Dashboard | tab Dashboard | sesi kedaluwarsa (`admin/15-dashboard-reload.png` sebelum), sesudah (`admin/20-dashboard-after.png`) |
| Scan tiket | tab Scan | kamera mati (deskripsi dari build sebelumnya) |
| Booking / Tiket | tab masing-masing | daftar terisi |
| Lainnya (menu) | tab Lainnya | atas (`admin/11-more.png`) & bawah (`admin/12-more-bottom.png`), sesudah (`admin/21-more-after.png`, `22-more-bottom-after.png`) |

## Layout & komponen

- Kerangka admin: `AdminShell` (TopAppBar + NavigationBar 5 tab + konten bergulir).
- Kerangka pelanggan: Scaffold di `MainActivity` + NavigationBar 5 tab.
- Komponen yang berulang dan menjadi sasaran: `Card` polos, `TextButton` sebagai aksi
  utama, `OutlinedTextField` tanpa state jelas, `NavigationBar` dengan warna bawaan.
- Design system: `ui/theme/Color.kt`, `Theme.kt` (shapes 6/8/10/16/20), `Type.kt`.

## Batasan

- 20 jatah `look_at_image` per hari habis sebelum verifikasi layar login admin dan
  profil pelanggan yang terakhir; kedua layar itu diperiksa lewat kompilasi dan
  pembacaan kode, bukan penilaian visual model.
- Aplikasi memakai satu sesi pelanggan nyata di perangkat; logout pelanggan tidak
  dilakukan agar data pengguna tidak hilang, sehingga layar login pelanggan tidak
  dapat difoto.

## Web admin (Blade)

Tangkapan headless Edge 1440×900 lewat `docs/ux-visual/tools/cdp-shots.mjs`
(login email + kata sandi + TOTP, lalu kunjungi tiap rute). Hasil di
`pages/web/` (sebelum) dan `pages/web-after/` (sesudah); tiap PNG punya JSON
berisi pengukuran DOM halaman itu.

| Halaman | Rute | State yang diperiksa |
|---|---|---|
| Login staf | `/admin/login` | kosong (`web/01-login.png`) |
| Verifikasi 2FA | `/admin/two-factor` | kosong (`web/02-login-2fa.png`) |
| Dashboard | `/admin/dashboard` | sesi super admin, semua cabang (`web/03-dashboard.png`) |
| Booking | `/admin/bookings` | daftar terisi, 8 baris (`web/04-bookings.png`) |
| Staf | `/admin/staff` | 3 akun, baris sendiri (`web/05-staff.png`) |
| Dialog pindah cabang | header dashboard | modal login ulang terbuka (`web/06-branch-switch.png`) |

Alat ukur yang dipakai di dalam halaman: overflow horizontal halaman, spill tabel,
lebar maksimum `<main>`, jumlah elemen `scrollWidth > clientWidth`, daftar target
sentuh < 24 px, dan histogram ukuran font. Rincian temuan: `docs/ux-visual/report-web.md`.

Tangkapan versi ponsel (390×844) ada di `pages/web-mobile/`. Alat ukur mencatat
`canScrollX` (hasil percobaan `window.scrollTo`) sebagai penentu overflow
horizontal, ditambah `widest` + rantai induknya untuk menunjukkan elemen mana yang
melebar; `documentElement.scrollWidth` saja bisa menyesatkan karena ikut menghitung
tabel yang sudah dipotong induk `overflow-x: auto`.
