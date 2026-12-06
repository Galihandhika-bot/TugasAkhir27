# Rencana Polish — Seluruh Aplikasi Mobile (BookPlay)

Tanggal: 6 Desember 2026 · Perangkat uji: M2103K19PG 1080×2400 (density 401)
Metode: tangkapan layar perangkat (`adb exec-out screencap`), penilaian visual
(`look_at_image`), dan sweep kode Compose (`ui/` = 46 berkas, 13.746 baris).

Bukti: `docs/ux-visual/pages/mobile-*.png`, temuan lama di `docs/ux-visual/report.md`.
Dokumen ini **daftar pekerjaan**, bukan laporan audit ulang: item A1–A10 pada
laporan sebelumnya sudah selesai.

## Sudah baik — jangan diutak-atik

- Kerangka admin & pelanggan punya `Scaffold` + `NavigationBar` konsisten, label Indonesia.
- Design system nyata: `ui/theme/Color.kt` (permukaan lengkap), `Type.kt`, `Shapes` 6/8/10/16/20.
- Komponen bersama dipakai lintas layar: `ui/components/Surfaces.kt`
  (`SectionCard`, `SectionHeader`, `MenuGroup/MenuRow`, `StatTile`, `PrimaryAction`,
  `InitialsAvatar`, `BrandMark`).
- State bertingkat sudah ada: `LoadingRow`, `ProgressCard`, `ErrorCard` + "Coba lagi",
  `EmptyStateCard` (7 layar memakainya).
- Foto room punya cache 3 lapis + placeholder/error (`ui/components/RoomMedia.kt`).

## Ringkasan prioritas

| Batch | Isi | Efek | Perkiraan |
|---|---|---|---|
| **1** | ~~P1 M1–M4~~ **selesai** + M16 | rasa "hidup" & keandalan harian | ±4 jam |
| **2** | ~~M5, M6, M7, M9~~ **selesai**; sisa M8, M10 | rapi & setara antar layar | ±6 jam |
| **3** | M8, M10, M11, M13, M14, M16 **selesai**; sisa M12, M15 | kebersihan jangka panjang | ±1 hari |

---

## P1 — terasa setiap hari (Batch 1: SELESAI)

Semua bukti visual Batch 1 ada di `docs/ux-visual/pages/batch1-*.png`.

### M1. Dashboard admin 45% layar kosong — selesai
**Masalah:** setelah kartu "Belum bayar / Room terpakai" isinya berhenti; area
y≈1015–2090 kosong, padahal web menampilkan "Booking terbaru" + "Status room".
**Perbaikan:** seksi **"Booking terbaru"** (3 baris) di
`AdminDashboardScreen(recentBookings, onOpenBooking, onSeeAllBookings)`; datanya
diambil dari `AdminBookingsViewModel.state` yang memang sudah dimuat, jadi tanpa
endpoint baru. Tiap baris menampilkan kode, room · pelanggan · jam, dan satu
`StatusPill` bersama (Lunas / Menunggu / Belum lunas / Batal / Kedaluwarsa).
Ketuk baris → pindah ke tab Booking dan detail langsung terbuka.
**Bukti:** `batch1-admin-dashboard.png` (tiga baris + pill status),
`batch1-open-booking.png` (tab Booking aktif dengan detail `BK-B3CILZW1O1`).

### M2. Tidak ada tarik-untuk-muat-ulang — selesai
**Perbaikan:** `PullToRefreshBox` di kedua kerangka.
- Admin (`AdminShell`): aktif untuk tab Dashboard/Booking/Tiket; indikator memakai
  `loading && data sudah ada`, jadi muat pertama tetap memakai kartu progres.
- Pelanggan (`Shell` di `MainActivity`): parameter baru `onRefresh`, dipakai pada
  rute beranda, cabang, booking, paket, makanan, transaksi, tiket
  (`vm::refreshServerData`); indikator mengikuti `state.refreshing`.
**Bukti:** `batch1-pull-refresh.png` — konten tertarik ke bawah dan spinner muncul
di antara app bar dan judul "Ringkasan hari ini".

### M3. Keyboard menutupi isian — selesai
**Perbaikan:** `Modifier.imePadding()` pada `Scaffold` kedua shell, sehingga area
konten menyusut saat keyboard muncul (dialog tetap memakai perilaku bawaan).
**Bukti:** `batch1-keyboard.png` — keyboard Gboard terbuka, tombol "Simpan profil"
tetap terlihat utuh di atas keyboard, field aktif tidak tertutup.

### M4. Umpan balik aksi tidak konsisten — fondasi selesai
**Perbaikan:** `ui/components/Feedback.kt` (`LocalMessageHost`, `AppSnackbarHost`,
`rememberMessageHost`, `showMessage`, `MessageEffect`) + satu `SnackbarHost` di
`AdminShell`. Penggunaan pertama: konfirmasi **pindah cabang**
("Cabang aktif: …" / "Menampilkan semua cabang") yang sebelumnya hanya menutup
dialog tanpa jejak.
**Sisa:** migrasi bertahap pesan inline di layar lain ke host yang sama
(lihat M16 di bawah).

### M16. Tombol bawah layar detail — diperiksa, bukan cacat
**Dugaan awal:** "Kirim ulang struk" terpotong navigation bar (`batch1-open-booking.png`).
**Pengujian:** detail digulir sampai bawah lalu diukur — `batch3-detail-bottom.png`
menunjukkan "Batalkan booking" (tombol terakhir) **utuh** dengan jarak ±85px ke bar
navigasi. Isi memang bisa digulir; `ScreenBottomPadding` 28dp sudah cukup.
**Kesimpulan:** tidak perlu perubahan kode.

---

## P2 — konsistensi & kerapian

### M5. Tipografi ditulis inline — selesai
**Masalah:** 801 ukuran `sp` literal; `Type.kt` nyaris tidak dipakai, 10sp muncul di
9 berkas. Ukuran untuk peran yang sama berbeda antar layar.
**Perbaikan:**
- `ui/theme/AppText.kt` — peran teks nyata (`sectionTitle`, `rowTitle`, `body`,
  `caption`, `value`, `pill`, `link`) sebagai satu sumber ukuran. Aturan: 22/18sp
  untuk angka, 13sp judul baris, 12sp isi, **11sp teks terkecil**.
- `Type.kt` `labelSmall` 10 → 11sp.
- Seluruh 19 pemakaian `10.sp` di layar diganti 11sp (`grep 10.sp → 0`).
- `ui/components/Surfaces.kt` (SectionHeader, MenuRow, StatTile, PrimaryAction,
  StatusPill) memakai `AppText`, jadi semua layar yang memakai komponen ini ikut rapi.

### M6. Ikon tidak satu keluarga — selesai
**Perbaikan:** `AppIcon.sm/md/lg` (16/20/24dp) di `ui/theme/AppText.kt`; komponen
bersama memakainya (ikon baris menu 17dp → 16dp, chevron 18dp → 16dp). Sisa ikon
14dp di layar hanya spinner (`CircularProgressIndicator`), bukan ikon semantik.
Satu ikon yang terbaca seperti glyph rusak (`HourglassEmpty`) sudah diganti `Schedule`
di Batch 1.

### M7. Target sentuh kecil — terukur, hampir tidak ada masalah
**Pengukuran di perangkat** (uiautomator, density 2,5× → ambang 48dp = 132px) pada
dashboard admin: 9 elemen klikabel, 6 di antaranya < 132px, dengan rincian:

| Elemen | Tinggi | Status |
|---|---|---|
| Baris "Booking terbaru" | 182px (73dp) | lolos |
| "Lihat semua" | 120px (48dp) | lolos |
| Ikon muat ulang | 120px (48dp) | lolos |
| Item navigation bar (4×) | 98px (39dp) | bawaan Material3, seluruh bar 80dp |

**Perbaikan:** `ChoiceRow` (chip filter) kini memakai
`Modifier.minimumInteractiveComponentSize()` sehingga area sentuhnya 48dp tanpa
mengubah tampilan. Catatan: `ChoiceRow` ternyata **tidak dipakai** layar mana pun —
masuk daftar hapus pada M11.

### M9. Mode gelap — diuji & diperbaiki
**Bukti:** `docs/ux-visual/pages/dark-*.png` (sebelum) dan `batch2-dark-*.png` (sesudah),
diambil dengan `adb shell cmd uimode night yes` lalu `... night no`.
**Temuan:** kerangka, kartu dan teks sudah benar di mode gelap. Yang gagal hanya
badge status: warna hijau/amber literal (`SuccessGreen`, `WarningAmber`,
`TextMutedDark`) dipakai untuk teks **dan** latar, sehingga pill "Menunggu" menyatu
dengan latar navy dan teksnya pudar.
**Perbaikan:**
- `ui/theme/Color.kt`: `SemanticColors` (success/warning/danger + container) untuk
  tema terang dan gelap, `StatusTone` enum, `statusColors(tone)`.
- `LocalSemanticColors` dipasang di `UkompTheme`.
- `StatusPill` menerima `StatusTone` (bukan `Color` mentah); dashboard memakai
  `Lunas → Success`, `Menunggu/Belum lunas → Warning`, `Batal → Danger`,
  `Kedaluwarsa → Neutral`.
- Tautan "Lihat semua" memakai `colorScheme.secondary` (coral terang di mode gelap).
**Hasil:** `batch2-dark-dashboard.png` — tiga pill tampil dengan latar ternilai dan
teks kontras tinggi; mode terang tidak berubah (`batch2-light-dashboard.png`).

### M8. Empty vs error + pesan galat — selesai
**Masalah:** (a) tidak semua galat punya aksi "Coba lagi", (b) kartu galat dan kartu
"belum ada data" nyaris sama, (c) pesan galat menampilkan teks mentah OkHttp
("Failed to connect to /127.0.0.1:8000").
**Perbaikan:**
- `ui/components/Surfaces.kt`: **`ErrorNotice(message, onRetry)`** — ikon peringatan,
  latar danger dari token tema, tombol "Coba lagi" opsional. `ErrorCard` di dashboard
  admin dan di app pelanggan kini hanya membungkus komponen ini, jadi satu bentuk.
- Retry ditambahkan pada tiga galat pelanggan yang belum punya (`SummaryScreen`,
  `PaymentScreen`, `TransactionsScreen` → `vm.refreshServerData()`).
- `data/admin/AdminHttp.kt`: `friendlyNetworkError()` memetakan `SocketTimeout`,
  `UnknownHost/Connect`, dan `IOException` ke kalimat Indonesia; app pelanggan
  memakai pemetaan yang sama di `apiCall`.
- Teks sukses memakai `statusColors(Success)` (ikut tema), bukan `SuccessGreen` literal.
**Bukti:** `batch3-error-notice.png` — "Tidak bisa terhubung ke server. Periksa
koneksi internet." + ikon + "Coba lagi", terbaca penuh (diambil dengan
`adb reverse --remove tcp:8000` supaya backend benar-benar tidak terjangkau).

### M9. Mode gelap belum pernah diuji
**Bukti:** `DarkColorScheme` ada di `Color.kt:95`, tetapi 50 `Color(0x…)` hardcoded
di layar; belum ada satu tangkapan layar mode gelap.
**Dampak:** risiko teks gelap di atas gelap pada layar yang memakai warna literal.
**Rekomendasi:** jalankan `adb shell cmd uimode night yes` lalu tangkap 6 layar
utama; ganti literal yang gagal dengan token.

### M10. CTA di atas lipatan (Beranda pelanggan) — diperiksa, tidak perlu diubah
**Dugaan awal:** lima aksi (Ganti cabang, "Cari room", Booking, Bundling, F&B) mendorong
"Booking terakhir" ke bawah lipatan.
**Pengujian:** `batch3-customer-home.png` pada 1080×2400 — "Booking terakhir" dan
kartunya **tampil utuh tanpa menggulir**, dengan sisa ruang kosong di bawahnya.
Kartu aksi sudah 64dp sehingga tidak memakan ruang berlebih.
**Kesimpulan:** tidak ada perubahan; mengecilkan kartu aksi hanya akan mengurangi
target sentuh tanpa manfaat.

---

## P3 — kebersihan jangka panjang

- **M11. Selesai.** `MainActivity.kt` 4.461 baris → 262 baris (hanya `MainActivity` +
  `PlayBookApp`/NavHost). Sisanya dipindah per peran dengan paket yang sama
  (`com.example.ukomp`), semua import ikut disalin sehingga tidak ada perubahan API:

  | Berkas | Baris | Isi |
  |---|---|---|
  | `BookPlayModels.kt` | 175 | `UiState`, `Booking`, `RoomOption`, `MenuItem`, … |
  | `BookPlayViewModel.kt` | 1.074 | `BookPlayViewModel` (logika sesi, cache, API) |
  | `CustomerAuth.kt` | 712 | `AuthScreen`, `OtpVerificationScreen`, `PasswordResetDialog`, `Splash` |
  | `CustomerShell.kt` | 203 | `Shell` (nav bawah + pull-to-refresh + imePadding), `SyncStatusBar`, `Header` |
  | `CustomerHome.kt` | 341 | `HomeScreen`, `ActionCard`, `BookingMiniCard` |
  | `CustomerBooking.kt` | 1.183 | `BookingScreen`, `BundleScreen`, `BundleDetailScreen`, `FoodScreen`, `SummaryScreen`, `FnbPickerDialog` |
  | `CustomerPayment.kt` | 552 | `PaymentScreen`, `TransactionsScreen`, `BookingDetailDialog`, `QrCodeImage` |
  | `CustomerTicket.kt` | 314 | `TicketScreen` + pemetaan fasilitas |
  | `CustomerProfile.kt` | 378 | `ProfileScreen`, `ProfileRow`, `BranchScreen` |
  | `CustomerCommon.kt` | 276 | `EmptyStateCard`, `LoadingRow`, `ErrorCard`, `SectionTitle`, helper tanggal/jam |

  Deklarasi yang dipakai lintas berkas diubah dari `private` ke `internal`
  (0 sisa `private` top-level di berkas baru). `ChoiceRow` (komponen mati,
  tidak dipakai satu layar pun) dihapus. Verifikasi: `assembleDebug` sukses,
  APK dipasang, kelima tab dibuka tanpa `FATAL EXCEPTION`
  (`batch4-after-split.png`), unit test murni hijau.
- **M13. Selesai.** Satu berkas format untuk seluruh aplikasi
  (`app/src/main/java/com/example/ukomp/AppFormat.kt`):

  | Fungsi | Sebelum | Sesudah |
  |---|---|---|
  | `rupiah(Long/Int)` | 12 salinan: 9 `private fun` di layar admin dengan nama berbeda (`rupiahBundle`, `rupiahFnb`, `rupiahReport`, `rupiahKategori`, `transactionRupiah`), 1 di `CustomerCommon`, 1 di `RoomDetailScreen`, plus format inline di `RoomMedia.PriceLabel` | satu fungsi `"Rp" + titik ribuan` (sama dengan `number_format` web, tanpa spasi). Overload `Int` hanya meneruskan ke `Long` |
  | `tanggalId(iso)` | hanya di `CustomerCommon`, panggilan `booking_date ?: "-"` mentah di 4 layar admin | `"2026-12-07"` → `"7 Des 2026"` untuk pelanggan **dan** admin; `null` → `"-"` |
  | `formatWaktu(iso)` | `AdminFormat.kt` menulis `05-12-2026 01:13` (berbeda dari web dan dari tanggal pelanggan) | `5 Des 2026 01:13`, bentuk `d M Y H:i` seperti web |

  `AdminFormat.kt` dihapus (isinya pindah ke `AppFormat.kt`). Salah satu bug
  nyata yang ikut hilang: `RoomMedia.PriceLabel` dulu memakai `"%,d".format()`
  tanpa locale, jadi di perangkat berbahasa Inggris tampil `Rp11,000`.
  Test baru `AppFormatTest` (4 kasus) mengunci bentuk "Rp0", `d MMM yyyy`, dan
  `-` untuk nilai kosong.
  **Bukti perangkat:** tab Booking admin menampilkan `Rp22.000` +
  `7 Des 2026 · 08:00–10:00` (sebelumnya `2026-12-07`), dashboard `Rp0`, dan
  dialog pilih ruangan pelanggan `Rp11.000 per jam`.
- **M14. Selesai (dengan koreksi temuan).** Layar Scan tidak punya tombol berikon
  saja, dan tidak ada tombol "Selesaikan sesi" — judul item ini tidak cocok dengan
  kode. Yang benar-benar hilang untuk TalkBack:

  | Elemen | Sebelum | Sesudah |
  |---|---|---|
  | Viewfinder kamera (300dp, `Canvas` + `PreviewView`) | node kosong tanpa deskripsi | `contentDescription = "Pratinjau kamera scanner. <status>."` dan ikut berubah saat fase berganti |
  | Banner hasil scan / chip status | muncul tanpa interaksi, tidak pernah diumumkan | `liveRegion = Polite` → "Tiket diterima"/"Gagal dipindai" dibacakan otomatis |
  | Tombol yang isinya hanya spinner (`Cari`, `Check-in sekarang`, `Check-out`) | tanpa label saat memproses | `contentDescription` "Mencari tiket" / "Memproses check-in" / "Memproses check-out" |
  | Tombol `Check-out` di daftar ruangan berjalan | semua berbunyi "Check-out" | menyebut ruangan + kode booking |

  **Bukti perangkat** (`uiautomator dump`): sebelum kamera aktif
  `desc="Pratinjau kamera scanner. Kamera siap."`, setelah "Mulai kamera"
  `desc="Pratinjau kamera scanner. Membaca kode."` — deskripsi hidup. Tangkapan
  layar: `docs/ux-visual/pages/batch5-scan-talkback.png`.
- **M12.** Teks hardcoded di Kotlin (tanpa `strings.xml`) → tidak bisa lokalisasi.
- **M15. Ditunda — terhalang lingkungan, bukan kode.** Sudah dicoba dua jalan:
  1. **Roborazzi + Robolectric (JVM).** Dependensi terpasang dan uji sempat
     dikompilasi, tetapi Windows Smart App Control di mesin ini memblokir DLL
     native Robolectric (`UnsatisfiedLinkError: libandroid_runtime.dll`,
     `... an Application Control policy has blocked this file`). Mengarahkan
     folder ekstraksi ke `build/` tidak menolong; `VerifiedAndReputablePolicyState=1`
     berarti SAC aktif, dan SAC **tidak bisa dinyalakan lagi setelah dimatikan**
     tanpa instal ulang Windows — jadi bukan pilihan yang wajar.
  2. **Uji instrumen di perangkat (`createAndroidComposeRule`).** Runner gagal
     membuka Activity di MIUI ini: `ActivityTaskManager` mencatat `START
     .../androidx.activity.ComponentActivity` tetapi activity tidak pernah tampil
     (fokus tetap di launcher) sehingga test menggantung. Activity biasa yang
     dibuka lewat `am start` berjalan normal, jadi ini batasan MIUI untuk
     aktivitas yang diluncurkan proses instrumentasi.

  Jalan yang masih mungkin: golden PNG dari Activity debug yang merender layar
  lalu membandingkannya di host (Pillow sudah tersedia), atau uji instrumen di
  emulator/CI. Belum dikerjakan.

---

## Putaran UX-visual: admin + pelanggan (bukti: `docs/ux-visual/pages/review/`)

Diperiksa ulang di perangkat dengan sesi nyata (admin cabang + akun pelanggan
`review.ux@playbook.test`), lalu diukur: `uiautomator dump` untuk posisi tiap
teks + sampel piksel untuk memastikan latar pil benar-benar tergambar, bukan
hanya dari kesan visual.

| # | Temuan | Perbaikan |
|---|---|---|
| V1 | Merek tidak konsisten: header admin "BookPlay Admin", layar login admin "Admin BookPlay", sementara aplikasi & layar pelanggan memakai "PlayBook" | Keduanya jadi **"PlayBook Admin"** (`AdminShell.kt`, `AdminLoginScreen.kt`) — sama dengan `app_name` yang muncul di dialog izin sistem |
| V2 | Filter di tab Booking admin terpotong: chip "Dibatalkan" hanya tampak huruf "D" di tepi kanan (deret `Row` + `horizontalScroll`) | `FlowRow`: kelima chip selalu tampil, membungkus ke baris kedua bila sempit |
| V2b | Pola yang sama (chip terpotong) masih ada di filter lain: Tiket (4 chip), Transaksi (6 chip status + 4 metode), Rooms (kategori + status), Bundles, F&B, dan Log aktivitas | Semua filter tingkat layar diubah ke `FlowRow` (membungkus, jarak baris 4dp). Chip di dalam dialog (pemilih peran/cabang, chip detail transaksi) sengaja tetap `horizontalScroll` karena dialog punya ruang sendiri dan tinggi terbatas |
| V3 | Status di kartu booking admin ditulis sebagai teks polos tanpa latar ("Menunggu  Belum dibayar  Tiket belum aktif"), beda dari pil Dashboard, jadi status pembayaran tidak terbaca sekilas | Dua `StatusPill` bersama (pembayaran + tiket) dengan warna semantik: lunas hijau, belum bayar kuning, gagal merah, tiket terpakai netral. Status booking dipindah ke baris jadwal ("7 Des 2026 · 08:00–10:00 · Menunggu"). Salinan `private fun StatusPill` lokal dihapus |
| V4 | Tab Tiket pelanggan tanpa tiket tetap berjudul "Tunjukkan QR ini saat check-in" padahal tidak ada QR | Subjudul mengikuti keadaan: "Tiket muncul setelah pembayaran dikonfirmasi" saat kosong |
| V5 | Branding bercampur "BookPlay" dan "PlayBook" | Seluruh teks yang dilihat pengguna memakai **PlayBook**: header & login admin, placeholder email admin, komentar kode; backend `APP_NAME="PlayBook"` dan fallback PDF struk (sebelumnya `Laravel`). Prefix QR `BOOKPLAY:` **tidak** diubah karena itu protokol data app↔server, bukan teks merek |
| V6 | Menekan "Stop" pada kamera Scan membuat pratinjau jadi hitam kosong, admin kehilangan posisi QR terakhir | `QrScanCamera` menyimpan bingkai terakhir lewat `PreviewView.bitmap` **sebelum** `unbindAll()`, lalu menampilkannya (diperduphan 45%) saat kamera mati. Placeholder "Kamera belum aktif" tetap tampil di atasnya |
| V7 | Layar Scan: kotak kamera kosong 300dp mendominasi separuh layar walau kamera belum aktif, sehingga tombol "Mulai kamera" dan kartu Input manual terdorong ke bawah lipatan (field input terpotong navbar) | Pratinjau dipendekkan menjadi 190dp saat kamera mati (`previewHeight` di `QrScanCamera`), bingkai bidik placeholder mengecil 170→96dp dan petunjuk panjangnya dihapus (sudah dijelaskan kartu di bawah), teks bantu dipendekkan jadi satu baris. Hasil ukur: "Mulai kamera" naik dari y≈1516 ke y≈1240 dan field Input manual kini terlihat penuh di atas navbar |
| V8 | Scan/Tiket/Booking terasa belum satu bahasa desain: status tiket berupa teks polos, kode tiket menampilkan prefix protokol `BOOKPLAY:`, kartu daftar tanpa border (batas kartu samar), kolom cari/tanggal tanpa ikon, tombol muat ulang berupa teks telanjang, dan aksi utama "Booking baru (walk-in)" justru tampil sebagai tombol outline (terbaca seperti sekunder) | Ditata ulang: (a) Tiket memakai `StatusPill` + warna semantik dan menampilkan kode booking tanpa prefix; (b) kartu daftar Tiket & Booking diberi border `outlineVariant` 1dp; (c) ikon Search/CalendarMonth di kolom isian; (d) "Muat ulang" jadi ikon + teks di Tiket & Booking; (e) walk-in jadi `Button` berisi dengan ikon `+`; (f) judul kartu Scan 14sp dan keterangan 12sp agar setara kartu lain |
| V9 | Kartu Booking & Tiket memakai tint biru-abu bawaan Material (`surfaceVariant`) di atas latar yang juga biru-abu muda (#F8FAFC) — batas kartu samar dan warnanya terbaca kotor. Tiap kartu booking juga memasang dua pil berwarna (pembayaran + tiket) sehingga maknanya kabur, terutama pil "Tiket belum aktif" yang putih/abu | Kartu daftar memakai `CardDefaults.cardColors(containerColor = surface)` = putih bersih + border 1dp, jadi satu-satunya warna di dalam kartu adalah status. Pil kedua (status tiket) dihapus dari kartu booking — informasinya sudah ada sebagai teks redup di baris jadwal; satu kartu = satu pil berwarna |
| V10 | Daftar "Ruangan sedang berjalan" di aplikasi memakai endpoint daftar tiket (`stage=playing`, urut & kolom berbeda) sehingga isinya tidak sama dengan tabel di web, dan jam check-in tidak tampil | Backend: query tabel web dipindah ke `CheckInController::runningQuery()` dan dipakai **dua-duanya** — halaman Check-in web dan endpoint baru `GET /api/v1/admin/check-in/running`. Aplikasi memakai endpoint itu (`AdminRunningBooking`): ruangan, kode booking, pelanggan, tanggal, mulai–selesai, dan jam check-in (HH:mm), plus badge "N aktif" dan tombol **Check-out** merah berisi (nonaktif bila baris tanpa tiket, sama seperti web). Diverifikasi: check-out dari aplikasi menutup sesi (ticket 178 `checked_out_at` terisi), baris hilang dari app, dan query web + endpoint mobile sama-sama kosong |
| V11 | Layar Scan masih memakai tint biru-abu bawaan Material untuk 7 kartunya (sama seperti masalah V9), kotak kamera bersudut tajam di tengah kartu yang serba membulat, dan "bingkai bidik" abu-abu tipis hanya menambah noise saat kamera belum aktif | Semua kartu Scan memakai `CardDefaults.cardColors(containerColor = surface)` + border 1dp (putih & tegas); pratinjau diberi `Modifier.clip(RoundedCornerShape(12.dp))` sehingga sudutnya membulat seperti kartu lain; placeholder kamera mati disederhanakan menjadi ikon kamera + satu baris teks (tanpa kotak garis) |
| V12 | Header panel admin memakai monogram huruf "B" buatan kode (`BrandMark`) dan menampilkan **nama admin** di bawah "PlayBook Admin" | Logo diganti gambar monogram PB milik pemilik produk (`res/drawable-nodpi/admin_logo.png`, 168×168, dipotong margin & dipadatkan dari JPEG 736×736), ditampilkan 30dp dengan sudut membulat 8dp. Nama admin dihapus dari header; untuk super admin baris kedua tetap ada karena berisi konteks cabang ("Semua cabang"/nama cabang). Logo yang sama dipakai layar masuk admin (40dp, radius 10dp) |






Yang diperiksa dan **tidak** diubah (sudah benar setelah diukur):

- Dashboard admin: pil status & panah tiap baris rata tengah vertikal, tepi kanan
  ketiga pil berada di kolom yang sama (x=915 pada tangkapan 2×), "Lihat semua"
  rata tengah dengan blok judul+subjudul.
- Tidak ada teks yang melewati tepi layar, bertabrakan, atau tertutup navigation
  bar di 9 layar yang dipindai (5 tab pelanggan + 4 tab admin).
- Layar kosong (Tiket/Transaksi) memang menaruh kartu di atas; bukan cacat, sama
  dengan pola `EmptyStateCard` di layar lain.

## Sudah dikerjakan di putaran ini (bukti: `mobile-admin-dashboard-after.png`)

| Item | Sebelum | Sesudah |
|---|---|---|
| Garis pemisah kartu ringkasan | menempel ke border atas/bawah kartu | berhenti 60–70 px dari tepi, sejajar vertikal |
| Ikon "Belum bayar" | `HourglassEmpty` 14dp, terbaca seperti glyph rusak | `Schedule` (jam) 16dp |
| Caption kartu ringkasan | 10sp | 11sp |
| `NavigationBar` admin | tonal elevation bawaan M3 | `surface` + `tonalElevation 0`, sama dengan shell pelanggan |

Verifikasi: `./gradlew assembleDebug --offline` sukses, APK dipasang ulang di
perangkat, layar dashboard diperiksa ulang lewat tangkapan layar
(`mobile-admin-dashboard-before.png` vs `mobile-admin-dashboard-after.png`).
`./gradlew testDebugUnitTest` untuk `BundleTimeSlotTest` + `ExampleUnitTest` hijau;
`ApiFeatureTest` gagal karena itu uji E2E ke backend nyata yang butuh akun demo
pelanggan (`DEMO_CUSTOMER_PASSWORD`) — gagal juga sebelum perubahan ini dan tidak
menyentuh UI.

## Urutan yang disarankan

1. ~~**Batch 1:** M2 (pull-to-refresh), M1 (isi dashboard), M3 (imePadding), M4 (snackbar).~~ selesai
2. ~~**Batch 2:** M5 (tipografi), M6 (ikon), M7 (target sentuh), M9 (mode gelap).~~ selesai
3. ~~**Batch 3:** M8, M10, M11, M13, M14, M16.~~ selesai
4. **Sisa:** M15 (snapshot test Compose — jaring pengaman untuk M11–M14) lalu
   M12 (`strings.xml`, pekerjaan terbesar dan paling berisiko: ratusan string di 15 berkas).
