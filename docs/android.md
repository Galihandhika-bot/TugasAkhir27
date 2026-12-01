# Dokumentasi Aplikasi Android — BookPlay

Aplikasi pelanggan BookPlay dibangun dengan **Kotlin + Jetpack Compose**, arsitektur **MVVM**
(ViewModel + StateFlow), navigasi **Navigation Compose**, HTTP **Retrofit/OkHttp**, cache lokal
**Room (skema 9)**, dan pembayaran **Midtrans UIKit (Snap, sandbox)**.

Dokumen ini mencakup cara build, konfigurasi, arsitektur, alur fitur, aturan tiket, notifikasi,
pengujian, dan troubleshooting.

---

## 1. Prasyarat

| Kebutuhan | Versi / catatan |
|---|---|
| Android Studio | Versi yang mendukung compileSdk 37 (AGP terbaru) |
| JDK | 17+ (mengikuti Android Studio) |
| Gradle wrapper | 9.6.0 (sudah disertakan) |
| Perangkat | Android 7.0+ (`minSdk 24`), target SDK 37 |
| Backend | Laravel berjalan di port 8000 (lihat `bookplay-backend/docs/setup.md`) |
| Koneksi | HP dan komputer di jaringan yang sama, atau ngrok / `adb reverse` |

Cek perangkat terpasang:

```bash
adb devices
```

---

## 2. Build & install

```bash
cd app
./gradlew assembleDebug
adb install -r app/build/outputs/apk/debug/app-debug.apk
```

Build debug menyertakan `SelfCheckActivity` (hanya ada di build debug) untuk menjalankan alur
fitur lewat ViewModel tanpa membuka UI:

```bash
adb shell am start -n com.example.ukomp/.SelfCheckActivity
adb logcat -s SELFCHECK
```

Build release:

```bash
./gradlew assembleRelease
```

Release memakai `allowCleartextTraffic=false` (wajib HTTPS) dan optimasi paket terbatas
(`androidx.**`, `kotlin.**`, `kotlinx.**`).

---

## 3. Konfigurasi

Semua nilai dibaca dari `local.properties` (prioritas pertama), lalu properti Gradle `-P`,
lalu nilai fallback di `app/build.gradle.kts`.

| Kunci | Kegunaan | Contoh |
|---|---|---|
| `BOOKPLAY_API_BASE_URL` | Base URL API, **harus diakhiri `/api/v1/`** | `https://xxxx.ngrok-free.dev/api/v1/` atau `http://192.168.1.10:8000/api/v1/` |
| `BOOKPLAY_ALLOW_CLEARTEXT` | Izinkan HTTP pada build **debug** | `true` |
| `MIDTRANS_CLIENT_KEY` | Client key Midtrans (sandbox) | `Mid-client-...` |
| `GOOGLE_WEB_CLIENT_ID` | Client ID Google Sign-In (di build.gradle) | `...apps.googleusercontent.com` |

Contoh `app/local.properties`:

```properties
BOOKPLAY_API_BASE_URL=https://xxxx.ngrok-free.dev/api/v1/
BOOKPLAY_ALLOW_CLEARTEXT=true
MIDTRANS_CLIENT_KEY=Mid-client-xxxxxxxx
```

Catatan:

- Base URL **wajib** berakhiran `/api/v1/`; `ApiClient` menambahkan `/` bila belum ada.
- Jika memakai **ngrok**, aplikasi otomatis mengirim header
  `ngrok-skip-browser-warning: true` untuk host yang mengandung `ngrok`, sehingga tidak
  terkena halaman peringatan ngrok.
- Jika memakai URL ngrok, URL berubah setiap tunnel dijalankan ulang → perbarui
  `local.properties`, lalu build ulang.

Menjalankan backend agar bisa diakses HP:

```bash
cd bookplay-backend
php artisan serve --host=0.0.0.0 --port=8000
```

Alternatif USB (tanpa Wi-Fi): jalankan `start-usb-tunnel.bat` di root project
(`adb reverse tcp:8000 tcp:8000`), lalu set base URL `http://127.0.0.1:8000/api/v1/`.

---

## 4. Struktur kode

```
app/app/src/main/java/com/example/ukomp/
├── MainActivity.kt          # Satu Activity, NavHost, BookPlayViewModel, semua layar Compose
├── CheckInNotifier.kt       # Channel + notifikasi lokal "Check-in berhasil"
├── data/
│   ├── ApiClient.kt         # Retrofit + OkHttp (auth header, ngrok header)
│   ├── BookPlayRepository.kt# API + cache Room + antrean offline + prefs cabang
│   ├── BookPlayService.kt   # Interface endpoint Retrofit
│   ├── GoogleLoginHelper.kt # Google Sign-In
│   ├── NetworkMonitor.kt    # Pemantauan konektivitas
│   ├── local/
│   │   ├── BookPlayDatabase.kt   # Room v9 + DAO
│   │   └── Converters.kt         # Type converter
│   └── model/
│       └── ApiModels.kt        # Model respons API (null-safe)
└── ui/
    ├── components/          # RoomMedia (loader gambar + cache bitmap), komponen lain
    ├── screens/             # RoomDetailScreen/RoomDetailView
    └── theme/               # Warna, tipografi, bentuk
```

Debug-only: `app/src/debug/java/com/example/ukomp/SelfCheckActivity.kt`.

---

## 5. Arsitektur & alur data

```
Compose Screen ──► BookPlayViewModel (StateFlow<UiState>)
                        │  apiCall (thread)
                        ▼
                 BookPlayRepository ──► Retrofit (API /api/v1)
                        │                        │
                        ▼                        ▼
                  Room DAO (cache)          Laravel + MySQL
                        │
                        └─► PendingSyncEntity (antrean offline)
```

- **Satu `UiState`** menyimpan login, cabang aktif, katalog, cart, booking, tiket, status sync.
- Semua panggilan jaringan berjalan di thread terpisah (`apiCall`), hasilnya diposting ke main.
- Repository menyimpan katalog ke Room setelah sinkronisasi; UI membaca cache saat offline.
- Ganti cabang → `clearCatalog()` + muat ulang katalog cabang tersebut.

### Navigasi utama

`login` → `otp` (bila perlu) → `branch` (bila belum pilih) → `home` / `booking` / `paket` /
`makanan` / `tiket` / `transaksi` / `profil`, plus `ringkasan`, `bayar/{id}`, `detail/{id}`.

### Room (versi 9)

Entitas: `ProfileEntity`, `OperatingHourEntity`, `RoomEntity`, `FnbEntity`, `BundleEntity`,
`BookingEntity`, `TransactionEntity`, `TicketEntity`, `PendingSyncEntity`, `BookingDraftEntity`.

Sejak skema 8→9 ditambahkan `branchId` pada room/F&B/bundle/jam operasional serta
`branchName` + `branchId` pada booking, agar label cabang tetap tampil dari cache.
Migrasi didefinisikan di `MIGRATION_8_9` (tanpa destructive migration).

---

## 6. Alur fitur

1. **Splash & Bootstrap** — memuat sesi. Belum login → layar masuk; belum pilih cabang → pilih cabang.
2. **Login / Register** — email + sandi (min. 8), Login Google.
   Login dua langkah: captcha **Cloudflare Turnstile** yang harus **diketuk** lebih dulu
   (`ui/components/TurnstileCaptcha.kt`), lalu kode OTP 6 digit dari email.
   Pendaftaran tetap memakai OTP email tanpa captcha.
3. **Lupa / Reset sandi** — email → OTP → sandi baru.
4. **Pilih Cabang** — Sedati / Gedangan; cabang aktif tampil di Beranda dan Profil.
5. **Beranda** — sapaan, kartu **CABANG AKTIF** + tombol **Ganti**, aksi cepat, dan
   **Booking terakhir** (booking paling baru, lengkap dengan nama cabang).
6. **Booking Room** — tanggal, jam mulai, durasi 1–12 jam, room; ketersediaan divalidasi server.
7. **Paket Bundling** — pelanggan memilih tanggal/jam/F&B; **room dipilih sistem**.
8. **F&B** — menu per cabang, tambah/kurang, total real-time; stok dikurangi server.
9. **Ringkasan** — rincian biaya, total, dan metode pembayaran.
10. **Pembayaran** — Midtrans Snap (online) atau bayar di tempat (transaksi `pending`).
11. **Tiket QR** — semua tiket punya QR, termasuk yang belum lunas.
12. **Transaksi** — riwayat booking + status; urutan booking terbaru di atas.
13. **Reset form otomatis** — setelah booking berhasil dibuat (online, tunai, paket, maupun
    antrean offline), form kembali ke kondisi awal: room kosong, tanggal kosong, jam `19:00`,
    durasi 2 jam, F&B dan paket dikosongkan.
14. **Reschedule** — sebelum check-in, ketersediaan dicek server (idempoten).
15. **Pembatalan** — sebelum check-in, stok F&B dikembalikan.
16. **Profil** — nama, email, cabang aktif, riwayat, tiket, logout.
17. **Notifikasi check-in** — saat admin memindai tiket.

---

## 7. Aturan tiket (penting)

- Tiket hanya muncul untuk booking berstatus `pending`/`confirmed`/`completed` dan
  `ticketStatus` `paid`/`unpaid`.
- **Tiket tunai (belum lunas) tetap punya QR** dan diberi label **“Belum dibayar”** dengan
  catatan bahwa scan menunggu pembayaran atau izin admin.
- Tiket yang **sudah discan** tampil di bagian **Tiket terpakai** tanpa QR; kartunya bisa diketuk untuk memunculkan dialog "Tiket sudah terpakai".
- Tiket yang **belum discan** tetap tampil sampai **jam main berakhir**
  (`jam mulai + durasi`), lalu hilang — bukan sejak jam mulai.
- Urutan daftar: **booking terbaru di atas** (`serverId` menurun), tidak terpengaruh jam main.
- Scan tiket unpaid ditolak server kecuali admin menekan **Izinkan scan** (di web admin).
- QR berisi `BOOKPLAY:<kode booking>`; admin boleh mengetik kode tanpa prefix.

---

## 8. Notifikasi check-in

- Channel: `playbook_checkin` (“Check-in tiket”, importance high, getar).
- Izin `POST_NOTIFICATIONS` diminta saat aplikasi dibuka di Android 13+.
- Status tiket dicocokkan lewat `ticket.booking.id` (bukan `ticket.id`) agar tidak menempel ke booking/cabang lain.
- Aplikasi memeriksa status tiket tiap **8 detik** (endpoint `/tickets`, ringan) dan
  langsung saat aplikasi kembali aktif (`onResume`).
- Sinkronisasi katalog penuh tetap berjalan tiap **120 detik**.
- Tiket yang sudah check-in sebelum sinkronisasi pertama hanya disimpan sebagai patokan
  (tidak memicu notifikasi lama).
- Notifikasi berisi kode tiket + nama room, dan membuka aplikasi saat diklik.
- **Bukan FCM**: jika aplikasi dimatikan total, notifikasi baru muncul saat aplikasi dibuka.

---

## 9. Offline cache & antrean

- Katalog (room + foto, F&B, paket, jam operasional) di-cache ke Room.
- Booking/batal/profil saat offline disimpan di `PendingSyncEntity` (dan draft booking).
- Saat online, `refreshServerData()` menjalankan `flushPending()` lebih dulu, lalu menarik data.
- Konflik yang ditolak server ditampilkan sebagai pesan; antrean tidak dihapus diam-diam.
- Ketersediaan room dan pembayaran Midtrans tetap membutuhkan internet.

---

## 10. Foto room

- API mengirim **path relatif** (`/storage/rooms/...jpg`).
- `RoomImageCache.absolute()` menyelesaikan path ke origin API (tanpa `/api/`),
  sehingga foto tetap tampil meski `APP_URL` berbeda.
- Loader memakai `HttpURLConnection` + `BitmapFactory` dengan cache bitmap di memori
  (tanpa library gambar tambahan).
- Foto diunggah dari admin dalam format **JPEG** (resize otomatis), sehingga aman untuk
  decoder bawaan Android.

---

## 11. Pembayaran

- Midtrans UIKit diinisialisasi di `MainActivity` dengan client key sandbox dan tema
  (`#FF725E`, `#102A43`).
- Alur online: tombol bayar → Snap token dari backend → UI Snap → hasil dikembalikan ke
  aplikasi → status diperbarui lewat webhook/refresh.
- Deep link `ukomp://payment` menangani kembali dari halaman pembayaran.
- Bayar di tempat: transaksi `pending`; admin mengonfirmasi di web; tiket tetap terbit.

---

## 12. Pengujian

```bash
cd app
./gradlew testDebugUnitTest      # 12 tes unit (JVM)
```

Mencakup `ApiFeatureTest` (alur data), `BundleTimeSlotTest` (slot paket), dan tes dasar lain.

Uji manual ringkas di HP:

1. Login/daftar + OTP, lupa sandi.
2. Ganti cabang (katalog berubah, cart/room direset).
3. Booking room + F&B, ringkasan, bayar di tempat.
4. Tiket: QR tampil, label belum dibayar; setelah admin izin + scan → “Sedang bermain”.
5. Transaksi: urutan terbaru di atas.
6. Notifikasi muncul setelah admin scan (≤ ~8 detik).
7. Offline: matikan data → katalog tetap tampil; antrean terkirim saat online.

`SelfCheckActivity` (debug) menjalankan alur ViewModel otomatis:

```bash
adb shell am start -n com.example.ukomp/.SelfCheckActivity
adb logcat -s SELFCHECK
```

Panduan manual lengkap: `docs/verifikasi-fitur-mobile.md`.

---

## 13. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Aplikasi “Offline · menampilkan data terakhir” | Base URL salah, backend mati, atau ngrok berubah | Cek `local.properties`, jalankan backend di port 8000, perbarui URL ngrok |
| Halaman peringatan ngrok muncul di browser | Belum ada header | Aplikasi sudah mengirim `ngrok-skip-browser-warning`; untuk browser tambahkan header manual |
| Login selalu gagal | Email belum diverifikasi | Selesaikan OTP; cek log email bila `MAIL_MAILER=log` |
| Foto room kosong | File hilang / `storage:link` belum dibuat | `php artisan storage:link`, cek `/storage/rooms/...` di browser |
| HTTP diblokir (cleartext) | Base URL `http://` pada build release | Gunakan HTTPS, atau build debug dengan `BOOKPLAY_ALLOW_CLEARTEXT=true` |
| Pembayaran Snap tidak terbuka | Client key salah / tidak ada internet | Periksa `MIDTRANS_CLIENT_KEY`, koneksi, dan `BASE_URL` backend |
| `adb: device not found` | Driver/USB debugging | `adb devices`, izinkan debugging di HP |
| Notifikasi tidak muncul | Aplikasi dimatikan / izin ditolak | Buka aplikasi, izinkan notifikasi; FCM belum dipakai |
| Tiket tunai tidak bisa discan | Belum dibayar & belum diizinkan | Admin: **Check-in → Izinkan & check-in** |

---

## 14. Batasan yang diketahui

- Notifikasi check-in = **lokal**, bukan push FCM.
- Real-time dashboard admin belum aktif (`BROADCAST_CONNECTION=log`).
- Midtrans baru diuji sandbox; pembayaran uang nyata belum diverifikasi.
- Kamera QR belum diuji otomatis; input kode sudah diuji.
- Katalog dimuat penuh (belum ada pagination mobile); cocok untuk dataset 2 cabang.
- URL gambar disimpan relatif; jika host backend berubah, gambar mengikuti base URL baru.

---

## 15. Contoh model data (ringkas)

- `Booking` — id, room, date, time, duration, harga, F&B, bundle, status pembayaran,
  tiket (check-in/out), **cabang**.
- `BranchOption` — id, kode, nama, kota, alamat, telepon, aktif.
- `RoomOption` — id, nama, tipe, harga/jam, sisa unit, foto.
- `BundleOption` — id, nama, deskripsi, harga, tipe room, durasi, isi F&B.
- `MenuItem` — id, nama, harga, kategori.
- `UiState` — state tunggal ViewModel (login, cabang, bookings, rooms, cart, sync status).
