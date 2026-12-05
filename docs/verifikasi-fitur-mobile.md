# Verifikasi fitur aplikasi mobile

Dokumen ini menjelaskan cara membuktikan bahwa semua fitur aplikasi Android benar-benar
bekerja terhadap backend, tanpa harus menebak dari tampilan.

## 1. Siapkan backend + tunnel

```bash
# Terminal 1 — backend
cd bookplay-backend
php artisan serve

# Terminal 2 — tunnel USB supaya HP bisa menghubungi localhost:8000
cd C:\ukomp
start-usb-tunnel.bat
```

Atau cukup jalankan `run-all.bat` (tunnel + backend + build + install sekaligus).

## 2. Uji lapisan data aplikasi (tanpa HP)

Memakai `BookPlayService` + model yang sama dengan aplikasi, jadi hasilnya mencerminkan
apa yang nanti dipakai UI. Butuh backend menyala dan satu user uji di database.

Buat sekali user uji (email `hp-test@playbook.local`, kata sandi `password123`):

```bash
cd bookplay-backend
php artisan tinker --execute='\App\Models\User::updateOrCreate(["email" => "hp-test@playbook.local"], ["name" => "HP Tester", "password" => \Illuminate\Support\Facades\Hash::make("password123"), "role" => "user", "status" => "active", "email_verified_at" => now()]);'
cd ../app
./gradlew :app:testDebugUnitTest \
  -PBOOKPLAY_API_BASE_URL=http://127.0.0.1:8000/api/v1/ \
  --tests "com.example.ukomp.ApiFeatureTest"
```

Yang diuji (8 langkah, urut):
1. `step01_login` — login email+password mengembalikan token.
2. `step02_rooms_and_photos` — daftar room terisi, `cover_url` dan `photos` terparsing.
3. `step03_catalog` — kategori room + detail, kategori F&B, bundle, jam operasional.
4. `step04_availability` — endpoint ketersediaan mengembalikan room.
5. `step05_create_booking` — booking baru berhasil dibuat.
6. `step06_booking_list_contains_photo` — booking baru muncul di daftar dan membawa foto room.
7. `step07_transactions_and_tickets` — daftar transaksi & tiket bisa dimuat.
8. `step08_profile_and_logout` — profil terbaca, logout membuat token tidak valid (401).

## 3. Uji alur lewat ViewModel di HP (butuh HP terbuka)

Build debug menyertakan `SelfCheckActivity` (hanya ada di build debug) yang menjalankan
alur fitur lewat `BookPlayViewModel` — sama persis dengan yang dipakai layar aplikasi.

```bash
cd app
./gradlew :app:assembleDebug -PBOOKPLAY_API_BASE_URL=http://localhost:8000/api/v1/
adb install -r app/build/outputs/apk/debug/app-debug.apk
adb logcat -c
adb shell am start -n com.example.ukomp/.SelfCheckActivity
adb logcat -s SELFCHECK
```

Keluaran yang diharapkan berakhir dengan `RESULT pass=29 fail=0` (terakhir dijalankan:
29 PASS, 0 FAIL di perangkat M2103K19PG). Setiap langkah menulis `PASS`/`FAIL` beserta alasannya
(`timeout`, ukuran data, pesan error).

Yang diperiksa: login → muat room/katalog/F&B/bundle/jam operasional → foto room → detail kategori
room → pilih room & durasi → cek ketersediaan → buat booking → daftar booking → pilih bundling +
tambah item F&B → booking dengan bundling & F&B → keranjang dibersihkan → total app == total server →
reschedule → batalkan booking → validasi form lupa sandi → simpan profil → logout.

Catatan: MIUI/Xiaomi menolak `adb install` selama layar terkunci
(`INSTALL_FAILED_USER_RESTRICTED`). Buka kunci HP dulu.

## 4. Checklist manual di HP

Jalankan `run-all.bat`, buka aplikasi, lalu periksa:

| Fitur | Langkah | Hasil yang benar |
|---|---|---|
| Masuk | Email + kata sandi ≥ 8 karakter → **Masuk** | Masuk ke Beranda, nama tampil |
| Lupa sandi | **Lupa kata sandi?** → email → **Kirim kode** → kode 6 digit + sandi baru → **Simpan kata sandi** | Sandi berubah, semua sesi lain keluar, bisa masuk dengan sandi baru |
| Lupa sandi: kode salah | Masukkan kode 6 digit yang salah lalu **Simpan kata sandi** | Dialog **tidak** tertutup; muncul kotak **Ganti kata sandi gagal** + "Kode OTP salah. Kata sandi belum diubah. Sisa percobaan: N." |
| Daftar + OTP | Tab **Daftar** → isi nama/email/sandi → **Buat akun** | Layar OTP 6 digit, kode masuk email (mailer `log` → `storage/logs/laravel.log`) |
| Kirim ulang OTP | Tunggu hitung mundur habis → **Kirim ulang kode** | Hitung mundur mulai lagi |
| Google | **Lanjut dengan Google** | Pemilih akun Google muncul |
| Beranda | Lihat kartu booking terakhir | Ada thumbnail room, chip status, tombol **Lihat tiket** |
| Booking | Pilih room → tanggal → jam → durasi | Tombol lanjut aktif, harga total berubah sesuai durasi |
| Ketersediaan | Ganti jam ke slot penuh | Muncul catatan ketersediaan / room ditandai penuh |
| Detail room | Tombol **Detail** pada pemilih room | Galeri foto bisa digeser, spesifikasi & fasilitas muncul |
| Bundling | Tab **Bundling** → **Pilih** | Pindah ke Ringkasan dengan paket terpilih |
| F&B | Tab **F&B** → tombol + / − | Jumlah dan total di Ringkasan ikut berubah |
| Ringkasan | Ganti metode **Bayar di tempat** → simpan | Booking dibuat, pindah ke Transaksi |
| Midtrans | Pilih **Bayar online** → buat booking | Halaman pembayaran Midtrans terbuka, lalu kembali ke detail pembayaran |
| Transaksi | **Bayar**, **Detail**, **Batalkan** | Status berubah, konfirmasi pembatalan muncul |
| Ubah jadwal | Detail transaksi → **Jadwalkan ulang** | Pilih tanggal/jam baru, jadwal berubah |
| Tiket | Tab **Tiket** → buka tiket | QR tampil, kode booking benar |
| Profil | Ubah nama → **Simpan profil** | Nama di Beranda ikut berubah |
| Profil → riwayat | **Riwayat transaksi** / **Tiket saya** | Pindah ke tab yang sesuai |
| Offline | Matikan data/Wi-Fi lalu tarik data | Banner "Offline · menampilkan data terakhir", data terakhir tetap tampil |
| Keluar | **Keluar dari akun** → **Ya** | Kembali ke layar masuk, token terhapus |

## 4b. Perbaikan alur pada putaran ini

| Alur | Masalah sebelumnya | Sekarang |
|---|---|---|
| Beranda → kartu booking | Selalu membuka Tiket, sehingga booking yang belum dibayar berakhir di layar kosong | Membuka Tiket bila sudah lunas & tiket aktif, selain itu ke Transaksi; label tombol ikut berubah |
| Booking → Lanjut ke ringkasan | Bisa lanjut walau jam mulai sudah lewat, hari tutup, atau room yang dipilih sudah penuh | Tombol nonaktif + alasan jelas di bawahnya |
| Booking → pilih tanggal | Tanggal lampau bisa dipilih lalu gagal saat booking dibuat | Tanggal lampau dan lebih dari 7 hari ditolak dengan pesan |
| Ringkasan tanpa room | Tombol nonaktif tanpa penjelasan (buntu) | Ada keterangan "Ruangan belum dipilih" + tombol menuju Booking |
| Transaksi → Batalkan | Hanya muncul untuk status `pending`, padahal server mengizinkan `pending` dan `confirmed` | Muncul untuk keduanya selama belum lunas |
| Profil → baris menu | Baris "Riwayat transaksi"/"Tiket saya" tampak bisa ditekan tapi tidak bereaksi | Keduanya bernavigasi ke tab yang sesuai (chevron sebagai penanda) |
| Masuk / Daftar | Aturan kata sandi di form (6) berbeda dengan validasi aplikasi (8) | Disamakan jadi minimal 8 karakter |
| Navigasi antar tab | Tumpukan layar menumpuk sehingga tombol kembali berputar-putar | Tab memakai `popUpTo` sehingga kembali langsung ke Beranda |
| Data room dari API | Field `photos`/`url` bisa `null` saat payload lama → aplikasi berhenti memuat | Model dibuat null-safe (`.orEmpty()`/`mapNotNull`) |

## 4c. Uji alur lupa kata sandi (backend)

```bash
cd bookplay-backend
php artisan test tests/Feature/ApiPasswordResetTest.php   # 6 test, 31 assertion
```

Yang dijaga: kode hanya terkirim untuk akun aktif, respons selalu netral untuk email tak dikenal,
kode berlaku sekali, percobaan salah dihitung, kode kedaluwarsa ditolak, semua token lama dicabut,
dan sandi baru bisa dipakai masuk.

## 4d. Hasil verifikasi langsung di perangkat

Dijalankan pada Xiaomi M2103K19PG (layar terbuka), build debug `http://localhost:8000`:

| Layar | Hasil |
|---|---|
| Masuk | Layout rapi, tautan **Lupa kata sandi?** tampil, tombol nonaktif saat form kosong |
| Dialog lupa sandi | Judul, penjelasan, field email, tombol Batal/Kirim kode tampil benar |
| Beranda | Sapaan, hero, 3 aksi cepat, empty state booking, bottom nav 5 tab |
| Booking | Pemilih room + tanggal + jam + durasi; alasan "Pilih ruangan terlebih dahulu." muncul saat belum lengkap |
| Pemilih room | 3 room dengan harga & sisa unit, tombol Detail/Pilih/Batal sejajar |
| Ringkasan | Rincian biaya rata kanan, kanal pembayaran, **bar total + CTA selalu terlihat** |
| Transaksi | Booking baru muncul dengan status, aksi Detail/bayar, Rincian, Batalkan |
| Rincian pesanan | ID, ruangan, jadwal `28 Nov 2026, 19:00`, durasi, total, Reschedule |
| Pembayaran | Status, metode "Bayar di Tempat", keterangan bayar di kasir, Perbarui status |
| Tiket | Empty state "Belum ada tiket aktif" + CTA Buat booking |
| Profil | Data akun, form nama, baris Riwayat transaksi / Tiket saya / Tentang |
| Profil → Tiket saya | Navigasi tab berfungsi (chevron + onCLick) |
| Batalkan booking | Dialog konfirmasi, setelah konfirmasi tombol Batalkan hilang (status dibatalkan) |

Masalah yang ditemukan saat verifikasi ini dan sudah diperbaiki:

1. Banner "Menyinkronkan…" menabrak jam/ikon status bar → ditambah inset status bar.
2. Tombol bayar Ringkasan hanya terlihat setelah scroll → CTA dipindah keluar area scroll.
3. Pesan login gagal berbahasa Inggris → seluruh pesan API kini Bahasa Indonesia.
4. Tanggal di kartu transaksi masih `2026-11-28` → kini `28 Nov 2026`.

## 4e. Foto room asli

Foto dari folder `Downloads` sudah dipasang ke room yang sesuai:

| Room | Berkas | Path di storage |
|---|---|---|
| VVIP | `vvip.webp` | `/storage/rooms/13/vvip-*.webp` |
| DELUXE | `deluxe.jpg` | `/storage/rooms/12/deluxe-*.jpg` |
| REGULAR | `regular.jpg` | `/storage/rooms/11/regular-*.jpg` |

Pasang ulang kapan saja:

```bash
cd bookplay-backend
php artisan db:seed --class=RoomPhotoFromFilesSeeder
```

Seeder mengganti foto lama pada room tipe tersebut, jadi tidak menimbulkan duplikat.
API mengirim `photos[].url` dan `cover_url` sebagai **path relatif**; aplikasi
menyelesaikannya ke base URL yang sedang dipakai (`RoomImageCache.absolute()`), sehingga
foto tetap tampil walau `APP_URL` berbeda dari host yang dipakai HP.

Hasil cek di perangkat: ketiga thumbnail tampil di pemilih room, dan layar detail VVIP
menampilkan foto besar ruangan.

## 4f. Uji scan + check-in admin (G2)

Butuh backend menyala, akun admin cabang (`ADMIN_EMAIL`/`ADMIN_PASSWORD` di `.env`) dan
kode TOTP. Jalankan migrasi dulu — tabel token admin butuh kolom `branch_id`:

```bash
cd bookplay-backend
php artisan migrate
php artisan test tests/Feature/Api/AdminCheckInApiTest.php   # 14 test, 59 assertion
```

Di HP: Profil → **Keluar dari akun** → tombol **Masuk sebagai admin** → email + kata sandi
→ kode Google Authenticator → tab **Scan**.

| Langkah | Hasil yang diharapkan |
|---|---|
| Buka tab Scan | Pratinjau kamera tampil, dialog izin kamera muncul sekali |
| Ketik kode booking (mis. `BK-...`) lalu **Cari tiket** | Kartu rincian: pelanggan, ruangan, tanggal, jam, durasi, pembayaran, status |
| **Check-in sekarang** | Banner "Check-in berhasil.", status tiket berubah jadi terpakai, tombol check-in dinonaktifkan |
| Booking belum lunas | Muncul **Izinkan scan (belum lunas)**; setelah ditekan muncul **Cabut izin scan** |

Yang sudah terbukti di perangkat M2103K19PG (build debug, `localhost:8000`): login admin +
TOTP berhasil, pratinjau kamera hidup, lookup `BK-C5NQ6JTDWJ` menampilkan rincian lengkap,
dan `POST /admin/bookings/162/check-in` dijawab `200` dengan banner sukses.
Decode QR lewat kamera belum diuji dengan QR fisik — pakai input manual sebagai pembanding.

Bug yang ditemukan saat uji ini dan sudah diperbaiki:

1. Verifikasi TOTP selalu `401 Unauthenticated.` karena token challenge tidak pernah dikirim;
   kini `AdminSessionStore.challengeToken()` menyimpan token sementara dan `AdminApiClient`
   memakainya khusus untuk `auth/two-factor`, `auth/recovery`, dan `auth/setup`.
2. Tabel `personal_access_tokens` di database dev belum punya kolom `branch_id`
   (`php artisan migrate` belum dijalankan), sehingga login admin gagal saat menyimpan token.

## 4g. Uji Booking, Tiket, dan Transaksi (G3)

Butuh backend menyala dan admin cabang sudah login (token + TOTP).

```bash
cd bookplay-backend
php artisan test tests/Feature/Api/AdminBookingApiTest.php      # 9 tes
php artisan test tests/Feature/Api/AdminTicketApiTest.php       # 9 tes
php artisan test tests/Feature/Api/AdminTransactionApiTest.php  # 8 tes
```

| Layar | Langkah | Hasil yang diharapkan |
|---|---|---|
| Booking | Tab **Booking** → filter **Menunggu** → buka kartu | Header "N booking", chip filter, daftar kode booking |
| Booking detail | Tombol **Konfirmasi booking** | Notice "Status booking diperbarui.", tombol berubah jadi **Selesaikan booking** |
| Booking detail | **Batalkan booking** | Dialog konfirmasi dulu; setelah setuju status jadi Dibatalkan |
| Tiket | Tab **Tiket** → filter **Sedang main** → buka tiket → **Check-out sekarang** | Dialog konfirmasi, lalu `checked_out_at` terisi |
| Transaksi | Tab **Lainnya** → **Transaksi** → filter **Belum dibayar** → buka → **Ubah status pembayaran** | Dialog status + metode; pilih **Lunas** lalu **Simpan** → transaksi `paid`, booking `confirmed`, tiket `paid` |

Catatan: menandai lunas mengirim email invoice ke pelanggan dan notifikasi ke email
cabang (bila diisi). Di build debug keduanya bisa dilihat di `storage/logs/laravel.log`.

Angka yang diverifikasi pada putaran ini (M2103K19PG): Booking **26 booking**,
Tiket **26 tiket**, Transaksi **27 transaksi** — semuanya hanya data cabang aktif.

## 4h. Uji Ruangan + foto (G4)

```bash
cd bookplay-backend
php artisan test tests/Feature/Api/AdminRoomApiTest.php       # 8 tes
php artisan test tests/Feature/Api/AdminRoomPhotoApiTest.php  # 8 tes
```

| Langkah | Hasil yang diharapkan |
|---|---|
| Lainnya → **Ruangan** | Daftar room cabang aktif + cover, harga, unit, status |
| **Tambah room** / buka room | Form nama, kategori, harga, unit, status, toggle tutup |
| Ubah harga → **Simpan** | Notice "Room disimpan." dan angka di daftar ikut berubah |
| **Kamera** → ambil foto → Selesai | Notice "1 foto berhasil diunggah.", foto muncul di daftar foto |
| **Galeri** (pilih beberapa) | Semua foto terunggah; foto pertama menjadi cover |
| **Cover** / ↑ / ↓ / **Hapus** | Cover berpindah, urutan berubah, foto terhapus (dengan konfirmasi) |
| **Hapus room** | Dialog konfirmasi; room beriwayat dinonaktifkan, bukan dihapus |

Catatan: kamera memakai `FileProvider` (`${applicationId}.fileprovider`, path `cache/camera`).
Di build debug ukuran unggah maksimal mengikuti `ROOM_PHOTOS_MAX_KB` (default 4 MB).

## 4i. Uji Kategori ruangan + fasilitas (G4)

```bash
cd bookplay-backend
php artisan test tests/Feature/Api/AdminRoomCategoryApiTest.php   # 10 tes
php artisan test tests/Feature/AdminRoomCategoryTest.php          # termasuk tes harga tersimpan
```

| Langkah | Hasil yang diharapkan |
|---|---|
| Lainnya → **Kategori ruangan** | Daftar kategori (global, bukan per cabang) + harga, jumlah room/bundling/fasilitas |
| Buka **DELUXE** (#5) | Form terisi: nama, harga, TV, PS, stik, tempat duduk, privasi, deskripsi, aktif |
| Ubah harga → **Simpan perubahan** | `PUT /admin/room-categories/{id}` 200, DB `price_per_hour` berubah |
| Panel **Fasilitas** | Daftar fasilitas urut `sort_order`, tombol ↑/↓/Ubah/Hapus per baris |
| Isi nama → **Tambah fasilitas** | `POST …/facilities` 201, fasilitas baru di urutan terakhir |
| **↑** / **↓** | `POST …/facilities/reorder` 200, urutan berubah dan tersimpan |
| **Ubah** → simpan | `PUT …/facilities/{id}` 200, nama/keterangan/aktif berubah |
| **Hapus** → konfirmasi | `DELETE …/facilities/{id}` 200, hilang dari daftar |
| **Hapus kategori** → **Nonaktifkan** | `DELETE /admin/room-categories/{id}` 200, kategori nonaktif, room & bundling tetap |

Jebakan uji otomatis: keyboard menutupi tombol di bawah layar. Tutup dulu dengan
`adb shell input keyevent 4` sebelum mengetuk tombol (cek `dumpsys input_method |
grep mInputShown` harus `false`).

## 4j. Uji F&B — kategori + item + stok (G4)

```bash
cd bookplay-backend
php artisan test tests/Feature/Api/AdminFnbApiTest.php   # 11 tes
```

| Langkah | Hasil yang diharapkan |
|---|---|
| Lainnya → **F&B** | "4 kategori · 39 item"; chip filter Semua/Makanan/Minuman/Snack/Snacks |
| **Tambah kategori F&B** → isi nama → Simpan | `POST /admin/fnb/categories` **201**, kategori muncul di daftar |
| Buka kategori → **Hapus kategori** → **Nonaktifkan** | `DELETE …/categories/{id}` 200, kategori `is_active = 0`, itemnya `is_available = 0` |
| **Tambah item F&B** (kategori + nama + harga + stok) | `POST /admin/fnb/items` **201**, item muncul di daftar dengan kategorinya |
| Toggle **Tersedia** di daftar item | `PUT …/fnb/items/{id}` 200, `is_available` berubah |
| Buka item → ubah harga/stok → Simpan | `PUT …/fnb/items/{id}` 200, angka di daftar ikut berubah |
| **Hapus item** → konfirmasi | `DELETE …/fnb/items/{id}` 200; item beriwayat hanya dinonaktifkan |

Catatan: field angka pada item/kategori/room **baru** sengaja kosong (bukan "0") supaya
angka yang diketik tidak menjadi "08000". Foto item F&B tidak ada — keputusan dikunci.

## 4k. Uji Bundling (G4)

```bash
cd bookplay-backend
php artisan test tests/Feature/Api/AdminBundleApiTest.php   # 11 tes
php artisan test tests/Feature/Api/AdminScopeApiTest.php    # regresi scope + hapus = nonaktif
```

| Langkah | Hasil yang diharapkan |
|---|---|
| Lainnya → **Bundling** | "5 bundling"; kartu memuat nama, harga, `VVIP · 3 jam · 3 item F&B`, `Aktif · 0 booking` |
| Buka **Me Time** (#8) | `GET /admin/bundles/8` 200; form terisi harga/durasi/kategori/2 item F&B |
| Ubah harga → **Simpan perubahan** | `PUT /admin/bundles/{id}` 200; DB `price` berubah |
| **Tambah bundling** → isi nama, rincian, harga, durasi | `POST /admin/bundles` **201**; `room_type` diturunkan dari kategori |
| Centang item F&B + atur jumlah → Simpan | Pivot `bundle_fnb_items` menyimpan `quantity` |
| Ganti kategori room → Simpan | `room_type` ikut berubah (sama dengan web) |
| **Hapus bundling** → **Nonaktifkan** | Bundle beriwayat: `200`, `is_active = 0` (bukan `403`) |
| **Hapus bundling** tanpa riwayat | `DELETE …/bundles/{id}` 200, baris hilang |

Catatan: tombol simpan/hapus sengaja diletakkan **di atas** daftar item F&B — daftar bisa
puluhan baris sehingga tombol di bawahnya tidak terjangkau.

## 5. Kalau ada yang gagal

1. Cek `adb logcat -s SELFCHECK` untuk melihat langkah pertama yang `FAIL`.
2. Pastikan `adb reverse --list` masih memuat `tcp:8000`.
3. Pastikan URL API di APK sesuai: `adb shell dumpsys package com.example.ukomp | grep -i version`
   tidak menampilkan URL, jadi cek dengan membuka aplikasi lalu lihat banner offline —
   jika langsung offline, URL/APK salah.
4. Untuk build tanpa `run-all.bat`, `local.properties` dipakai sebagai sumber
   `BOOKPLAY_API_BASE_URL`; nilainya harus bisa dijangkau dari HP.

### 4l. Cabang, Staf, dan branch switcher (super admin)

Akun uji: `galihsugeng03@gmail.com` (id 26, super_admin, 2FA aktif).

| Langkah | Hasil |
|---|---|
| Login super admin (Profil → Keluar → Masuk sebagai admin → email/password → kode TOTP) | Berhasil; header "Galih Sugeng · Semua cabang" |
| Tab **Lainnya** | Cabang, Jam operasional, Pengguna, Laporan, Log aktivitas tampil + baris "Cabang aktif … Ganti ›" |
| Buka **Cabang** | `GET /api/v1/admin/branches` → **200** (561 ms) di `logcat` — tidak lagi 403 |

**Temuan (bug UX, belum diperbaiki):** setiap aplikasi dijalankan ulang, app selalu membuka
**sesi pelanggan**; menu admin hanya bisa dicapai lewat "Keluar dari akun" → "Masuk sebagai
admin" → login + TOTP. Token admin sebenarnya masih tersimpan di `AdminSessionStore`,
tetapi tidak ada jalan masuk langsung, jadi admin harus login ulang tiap restart.
Usulan: tombol "Buka panel admin" di Profil bila `AdminSessionStore.current()` masih ada.

### 4m. Rekap verifikasi perangkat G5 (M2103K19PG)

| Fitur | Bukti perangkat | Status |
|---|---|---|
| Buka panel admin tanpa login ulang | Tombol di Profil → panel admin "Galih Sugeng · Semua cabang" | ✅ |
| Jam operasional | "7 / 7 hari diatur"; ubah Senin, hapus/tambah Selasa | ✅ |
| Pengguna (daftar, cari, detail) | "5 akun", buka daftar. Cari `tester` → `GET /admin/users?q=tester` **200**, "1 akun" (HP Tester). Detail akun menampilkan riwayat booking. Catatan: filter `q` sempat diabaikan server → diperbaiki di Tahap 8.9 | ✅ |
| Pengguna (ubah peran/status) | PATCH 200 → DB berubah | ✅ |
| Pengguna (reset 2FA, hapus) | `POST /admin/staff/44/reset-two-factor` **200** + notice; `DELETE /admin/users/44` **200** "User deleted.", daftar 6 → 5 akun | ✅ |
| Laporan + export CSV/PDF | Berkas 2.257 B & 883 KB tersimpan | ✅ |
| Log aktivitas | GET 200, entri tampil | ✅ |
| Cabang (daftar, email tes) | 2 cabang; `POST /branches/1/test-email` 200 + toast | ✅ |
| Cabang (nonaktifkan berisi data) | `DELETE /branches/2` 200 `deactivated:true` (via API/ngrok); `DELETE /branches/1` 200 → tombol kartu berubah "Nonaktif" (data dev 28 booking lama, bukan booking mendatang) | ✅ |
| Cabang (tombol Jadikan aktif/Nonaktifkan di UI, form) | Switch dialog → `POST /admin/branch/switch` **200** header `PlayBook Sedati · PSB-BDR`; "+ Baru" → `POST /admin/branches` **201**; "Hapus" cabang kosong → **200** | ✅ |
| Branch switcher | Dialog → PSB-BDR 200 → Semua cabang 200 | ✅ |

Catatan alat: label bottom-nav ber-`bounds [0,0][0,0]` sehingga `tap.sh <teks>` gagal di sana
(pakai koordinat `(972, 2280)`); `KEYCODE_BACK` berlebih membuat app keluar ke launcher.

### 4n. Checklist sisa G5 — selesai (2026-12-04)

Prasyarat: login super admin `galihsugeng03@gmail.com` (2FA), app di Beranda pelanggan.
Akun uji pengguna dibuat lewat tinker (`uji-hapus@playbook.local`, id 44) supaya data dev
lain tidak tersentuh.

**A. Pengguna — reset 2FA & hapus**

| Langkah | Hasil |
|---|---|
| Profil → "Buka panel admin" → Lainnya → **Pengguna** | `GET /admin/users` **200**, "6 akun" |
| Isi cari `uji` → buka **Uji Hapus** (#44) | Kartu detail tampil: `Pelanggan · Aktif · 0 booking`, riwayat "Belum ada booking." |
| Tap **"Reset 2FA akun ini"** | `POST /admin/staff/44/reset-two-factor` **200** (623 ms); notice "2FA akun uji-hapus@playbook.local direset. Pemilik akun wajib memindai QR baru." |
| Tap **"Hapus pengguna"** → konfirmasi **Hapus** | `DELETE /admin/users/44` **200**; notice "User deleted.", daftar 6 → 5 akun; DB `User::find(44)` = `null` |

**B. Cabang — tombol & form**

| Langkah | Hasil |
|---|---|
| Lainnya → **Cabang** | `GET /admin/branches` **200**; kartu memuat chip status, 3 tombol aksi, jumlah ruangan/staf/booking |
| Dialog **"Cabang aktif … Ganti ›"** → pilih **PlayBook Sedati** | `POST /admin/branch/switch` **200** (826 ms); header jadi `PlayBook Sedati · PSB-BDR` |
| Ganti lagi → **Semua cabang** | `200`, header balik `Semua cabang` (tombol "Jadikan aktif" di kartu memakai endpoint yang sama) |
| **+ Baru** → kode `PSB-TST`, nama `Uji Cabang`, kota/alamat/telepon/email → **Simpan** | `POST /admin/branches` **201**, daftar 2 → 3 cabang, notice "Cabang Uji Cabang dibuat. Lengkapi alamat…" |
| **Hapus** pada PSB-TST (belum ada data) | `DELETE /admin/branches/3` **200**, notice "Cabang dihapus.", daftar 3 → 2 cabang |
| **Nonaktifkan** pada PlayBook Gedangan | `DELETE /admin/branches/1` **200** → chip "Nonaktif" (server hanya menolak 422 bila ada booking **mendatang**; 28 booking dev sudah lewat) |
| Pulihkan Gedangan → **Ubah** → toggle **Cabang aktif** → **Simpan** | `PUT /admin/branches/1` **200**, chip kembali "Aktif"; DB `is_active = 1` untuk kedua cabang |

Cek `adb logcat -d | grep -E "reset-two-factor|admin/users|branch/switch|admin/branches"` setelah tiap langkah.

Catatan alat: `KEYCODE_BACK` sekali saat tidak ada keyboard menutup aplikasi ke launcher
(bukan bug aplikasi); setelah itu `adb shell am start -n com.example.ukomp/.MainActivity`
membuka lagi di Beranda pelanggan. Data uji (#44, PSB-TST) sudah dihapus, Gedangan aktif lagi.

### 4o. Pengguna — hapus staf admin & back sistem (2026-12-04)

Akun uji dibuat lewat tinker: `staf-hapus@playbook.local` (#45, `admin cabang`,
cabang Gedangan), supaya data asli tidak tersentuh.

| Langkah | Hasil |
|---|---|
| Lainnya → **Pengguna** → cari `staf` | `GET /admin/users?q=staf` **200**, "1 akun" — filter bekerja |
| Buka **Staf Hapus** (#45) | Detail: `Admin cabang · Aktif · 0 booking`, tombol **Reset 2FA** & **Hapus pengguna** tampil |
| **Hapus pengguna** → konfirmasi **Hapus** | `DELETE /admin/users/45` **200**, "User deleted.", hasil cari kosong; DB `User::find(45)` = `null` |

**Temuan UX: back sistem menutup aplikasi.**

- Tombol "← Kembali ke menu" berada di dalam area yang bisa digulung; pada layar panjang
  (Laporan, Log aktivitas) tombol itu tidak terlihat, dan back sistem keluar ke launcher.
- Perbaikan (`AdminShell` + 10 layar admin): `BackHandler` menutup detail/editor → layar →
  baru keluar aplikasi. `assembleDebug` sukses; **uji perangkat tertunda** karena kabel USB
  terlepas saat akan diverifikasi.

### 4p. Pengguna — tambah staf (Tahap 8.12, uji perangkat tertunda)

Prasyarat: login super admin (2FA), app di Beranda pelanggan.

1. `Lainnya` → **Pengguna** → tap **"+ Staf"**.
2. Isi **Nama** `Staf Baru`, **Email** `staf.baru@playbook.local`, chip peran
   **Admin cabang**, chip cabang **PlayBook Sedati** → **Simpan staf**.
3. Harapan: `POST /api/v1/admin/staff` **201**; dialog **"Akun staf dibuat"** menampilkan
   kata sandi sementara (12 karakter, hanya tampil sekali); daftar pengguna bertambah.
4. Verifikasi DB: `users` baris baru `role=admin`, `branch_id` = id Sedati,
   `two_factor_secret` null, dan baris pivot `branch_admin` ada.
5. Login dengan akun baru (email + kata sandi sementara) → berhenti di halaman
   **enrollment QR** (2FA belum aktif), bukan langsung masuk dashboard.

Validasi yang harus ditolak: nama/email kosong, email duplikat, peran admin tanpa cabang
(server `422`), akun admin cabang membuka menu Pengguna (`403`).

Cek `adb logcat -d | grep -E "admin/staff"` setelah Simpan. Status: **belum dijalankan**
(kabel USB terlepas); endpoint & tes otomatis sudah hijau (`AdminStaffCreateTest`,
`AdminStaffApiTest`).

### 4q. Catatan lingkungan perangkat kedua (M2102J20SG, 2026-12-04)

HP kedua untuk device matrix: **M2102J20SG**, Android 12 (SDK 31), MIUI 13 (V130),
terhubung lewat USB (`adb reverse` 8000/8080 aktif). Login screen tersimpan di
`docs/screenshots/devices/02-M2102J20SG-login.png` (screencap berfungsi).

**Blocker:** `adb shell input tap`/`keyevent` ditolak
(`java.lang.SecurityException: Injecting to another application requires INJECT_EVENTS permission`).
Di MIUI ini berarti opsi developer **"USB debugging (Security settings)"** belum aktif.
Aktifkan: Setelan → Setelan tambahan → Opsi developer → **"Debugging USB (Keamanan)"**
+ **"Instal via USB"**, lalu cabut-pasang kabel. Setelah itu E6 (BackHandler) dan
E8 (form tambah staf) bisa dijalankan seperti di M2103K19PG.

**Update 2026-12-04 (setelah opsi developer dibuka):** blokir `INJECT_EVENTS` hilang setelah
**"USB debugging (Security settings)"** + **"Instal via USB"** diaktifkan, lalu kabel
dicabut-pasang. `adb shell input tap/keyevent` normal kembali.

Hasil di M2102J20SG:

| Uji | Hasil |
|---|---|
| E6 — Laporan → back sistem | Kembali ke menu Lainnya, bukan launcher; `mCurrentActivity` tetap app |
| Kapasitas okupansi di HP kedua | `0/1284 jam` (positif) — fix Tahap 8.10 ikut terbukti |
| E8 — Pengguna → "+ Staf" → Staf Uji (admin, Sedati) → Simpan | `POST /admin/staff` **201**; dialog "Akun staf dibuat" + kata sandi sementara sekali |
| Cek DB user #47 | `role=admin`, `branch_id=2`, `two_factor_secret` null, pivot `branch_admin` ada |
| Login akun baru | `POST /admin/auth/login` 200 → `GET /admin/auth/setup` 200 → layar **Aktifkan Google Authenticator** (berhenti di enrollment) |

Akun uji sementara #46 (super admin) dan #47 (staf) sudah dihapus; aplikasi ditinggal di
layar masuk admin. Emulator untuk device matrix belum tersedia (`emulator -list-avds` kosong).

### 4r. Check-out dari layar menemukan bug parse (2026-12-04, M2102J20SG)

Latihan demo menemukan dua bug nyata. Keduanya sudah diperbaiki + tes regresi.

**Bug 1 — "Unauthenticated." setelah check-out**

| Langkah | Hasil sebelum perbaikan |
|---|---|
| Tiket → **Sedang main** → buka tiket → **Check-out sekarang** → **Check-out** | `POST /api/v1/admin/tickets/168/check-out` diproses server (activity log `checkout`, DB `checked_out_at` terisi), lalu klien **mengikuti 302** ke `GET /admin/check-in` (HTML web) → `401 Unauthenticated` → Gson gagal parse: `Use JsonReader.setLenient(true) to accept malformed JSON at line 1 column 1` |

- Sebab: klien mengirim POST **tanpa body JSON**; server memilih bentuk respons lewat
  `$request->isJson() || $request->ajax()`. Header `Accept: application/json` saja tidak
  dihitung sebagai JSON, jadi server menjawab redirect ke web.
- Perbaikan: `TicketController@checkOut` + `CheckInController::scanPermissionResponse`
  memakai `$request->expectsJson()`; interceptor `AdminApiClient` selalu mengirim
  `Accept: application/json`.
- Tes: `AdminTicketApiTest::test_check_out_with_accept_json_header_returns_json_not_redirect`
  (POST tanpa body + `Accept` JSON → **200** + `success=true`, bukan redirect).

**Bug 2 — hasil check-in tidak tampil di Tiket sampai "Muat ulang"**

- Sebab: layar Tiket hanya memuat sekali; pindah tab tidak memuat ulang.
- Perbaikan: `AdminShell` memanggil `refresh()` ViewModel tab yang dipilih (Dashboard,
  Booking, Tiket, Transaksi).
- Bukti perangkat: check-in `BK-1430130483` → tap **Tiket** → **Sedang main** menampilkan
  "1 tiket" tanpa menekan **Muat ulang** (`GET /admin/tickets?stage=playing` 200, 538 ms).

Uji ulang check-out lewat layar **tertunda** karena HP terputus; tercatat sebagai E9 di
`docs/sisa-pekerjaan.md`.

### 4s. Uji perangkat Poco M3 Pro (M2103K19PG) — A9 + E9 (2026-12-05)

Perangkat: **M2103K19PG (Poco M3 Pro 5G)**, Android 11 (SDK 30), MIUI 12.5 (V125),
adb id `gminzdqoz9o745w4`. Backend `php artisan serve` di `127.0.0.1:8000` +
`adb reverse tcp:8000 tcp:8000`. APK debug dari `local.properties`
(`BOOKPLAY_API_BASE_URL=http://127.0.0.1:8000/api/v1/`), dipasang `adb install -r`
(sesi admin lama tetap ada).

**A9 — header tetap setelah E7 (lulus)**

Skenario: Lainnya → Laporan, lalu digulir dua kali.

| Pengamatan | Sebelum gulir | Setelah 2× gulir |
|---|---|---|
| Posisi vertikal `← Kembali ke menu` (`uiautomator` bounds) | `y = 328` | **`y = 328` (tidak bergeser)** |
| Isi teratas | KPI laporan | kartu okupansi DELUXE/REGULAR/VVIP |
| Tombol kembali terlihat | ya | ya |

Bukti: `docs/screenshots/devices/03-M2103K19PG-laporan-header-tetap.png`
(pemeriksaan gambar: tombol menempel di bawah header, konten bergulir di bawahnya,
tidak ada teks bertumpuk). Sebelum perbaikan tombol ini ikut tergulir keluar layar.

**E9 — check-out dari layar setelah fix `expectsJson()` (lulus)**

| Langkah | Hasil |
|---|---|
| Data uji: booking `BK-1986520772` (REGULAR, 00:54–02:54, lunas) | dibuat lewat tinker sesuai `docs/skrip-demo-60-detik.md` §2 |
| Tiket 170 diset `checked_in_at` | tampil di Tiket → **Sedang bermain** |
| Tiket → kartu `BOOKPLAY:BK-1986520772` → **Check-out sekarang** → **Check-out** | `POST /api/v1/admin/tickets/170/check-out` (**0-byte body**) → **200 OK** (487 ms) |
| Tampilan setelah aksi | baris Check-out terisi `2026-12-05T02:54:00+07:00`, tombol berganti notice **“Tiket sudah check-out.”** |
| Bukti server | `activity_logs`: `checkout` — “Check-out tiket BK-1986520772.” |
| Logcat | `--> POST .../tickets/170/check-out (0-byte body)` lalu `<-- 200 OK` (bukan 302/HTML seperti bug §4r) |

Bukti: `docs/screenshots/devices/04-M2103K19PG-checkout-200.png`.

**E10 — temuan baru: pemilih cabang super admin tidak terbawa ke permintaan lain**

| Langkah | Hasil |
|---|---|
| Masuk sebagai super admin (`galihsugeng03@gmail.com`) | token `branch_id = 0` (mode semua cabang) |
| Lainnya → Cabang aktif → **Ganti** → `PlayBook Gedangan · PSB-GDG` | baris menu berubah menjadi “PlayBook Gedangan · PSB-GDG” |
| Scan → ketik `BK-1986520772` → **Cari tiket** | **ditolak**: “Pilih salah satu cabang di menu atas sebelum melakukan check-in.” |
| Cek DB | token tetap `branch_id = 0`; label topbar tetap “Semua cabang” |
| Sebab | server (`SetApiActiveBranch`) hanya membaca `branch_id` dari **request** untuk super admin, sedangkan klien hanya mengirimnya di `GET /dashboard/summary`; `POST /branch/switch` mengubah pilihan lokal, bukan token |

Akibatnya super admin yang memilih satu cabang tetap tidak bisa check-in dan daftar
booking/tiket/transaksi tetap gabungan. Admin cabang (token ber-`branch_id`) tidak
terpengaruh. Perbaikan yang disarankan: simpan cabang aktif di `AdminSessionStore` lalu
kirim `branch_id` pada setiap permintaan admin (interceptor) atau pada layar yang
memerlukannya. Dicatat sebagai E10 di `docs/sisa-pekerjaan.md`.

**Perbaikan E10 (2026-12-05, setelah temuan di atas)**

| Berkas | Perubahan |
|---|---|
| `data/admin/AdminSessionStore.kt` | `activeBranchId()` / `activeBranchName()` baru; `saveActiveBranch(id, name)`; nama cabang direset saat login baru |
| `data/admin/AdminApiClient.kt` | interceptor menambahkan `branch_id` ke setiap request admin bila super admin memilih satu cabang (dilewati untuk `admin/auth/*` dan bila parameter sudah ada) |
| `ui/admin/AdminShell.kt` | cabang aktif diangkat ke state `AdminShell`; topbar menampilkan nama cabang (`Galih Sugeng · PlayBook Gedangan`), pemilih cabang & “Jadikan aktif” menyimpan pilihan ke sesi lewat `chooseBranch(...)` |

Hasil di Poco M3 Pro (build ulang + `adb install -r`):

| Uji | Hasil |
|---|---|
| Ganti → `PlayBook Gedangan · PSB-GDG` | topbar berubah menjadi **“Galih Sugeng · PlayBook Gedangan”** |
| Buka Booking, Tiket, Lainnya | `GET /admin/bookings?page=1&branch_id=1`, `…/tickets?page=1&branch_id=1`, `…/transactions?page=1&branch_id=1` → **200** semua |
| Scan `BK-1558783305` → Cari tiket | tidak lagi ditolak; muncul detail + **“Tiket siap check-in.”** |
| **Check-in sekarang** | sukses; tombol berubah “Tiket sudah terpakai”, `activity_logs`: *checkin — “Check-in BK-1558783305 (DELUXE).”* |
| Ganti → **Semua cabang** | topbar “Semua cabang”; request kembali tanpa `branch_id` (`…/bookings?page=1`) |

Catatan: pilihan cabang disimpan di perangkat, sedangkan `personal_access_tokens.branch_id`
tetap `0`. Itu sesuai desain `SetApiActiveBranch` (super admin memilih cabang per request),
jadi tidak ada perubahan skema/token.

### 4t. Hari tutup — paritas menu web di aplikasi admin (2026-12-05, M2103K19PG)

Menu **Lainnya → Hari tutup** baru (Tahap 8.22). Build `assembleDebug` + `adb install -r`,
`adb reverse tcp:8000 tcp:8000`, sesi super admin dengan cabang aktif PlayBook Gedangan.

| Uji | Hasil |
|---|---|
| Buka menu | 0 kartu → empty state “Belum ada tanggal tutup” |
| Tambah `24-12-2026` (format Indonesia), cakupan **Seluruh cabang**, alasan “Libur Natal” | `POST /admin/closures` **201**; kartu tampil `24-12-2026 / Seluruh cabang / Libur Natal`, pesan “Tanggal tutup ditambahkan.”; DB `date = 2026-12-24` (normalisasi format berhasil) |
| Tambah ulang tanggal sama | **422**; form tetap terbuka dan menampilkan “Tanggal ini sudah ditandai tutup.” |
| Tambah `27-12-2026` untuk room **VVIP**, alasan “Servis AC” | **201**; kartu cakupan `VVIP` (bukan seluruh cabang) |
| Hapus lewat kartu → dialog konfirmasi | “Tanggal tutup dihapus.”; jumlah kartu berkurang, DB `closures` kembali **0** |

**Dua bug ditemukan dan diperbaiki saat uji ini**

1. Menekan **+ Tambah tanggal tutup** membuat aplikasi **crash**:
   `IllegalStateException: Vertically scrollable component was measured with an infinity
   maximum height constraints` — form menambahkan `verticalScroll` di dalam `SubScreen`
   yang sudah scrollable. Perbaikan: scroll bersarang dihapus.
2. Radio “Seluruh cabang / room” **tidak bisa dipilih** karena hanya bulatan `RadioButton`
   yang menerima ketukan; hasilnya semua tanggal tutup tersimpan sebagai seluruh cabang.
   Perbaikan: seluruh baris dibuat `clickable`.

Bukti: `docs/screenshots/admin/16-hari-tutup.png`.

### 4u. Pengaturan aplikasi dari HP (super admin) — 2026-12-05, M2103K19PG

Menu baru **Lainnya → Pengaturan aplikasi** (hanya muncul untuk super admin), Tahap 8.23.

| Uji | Hasil |
|---|---|
| Buka menu | form terisi nilai tersimpan: `PlayBook`, `0812-3456-7890`, `cs@playbook.local`, dua teks kebijakan |
| Ubah nama usaha → Simpan | **200**; pesan “Pengaturan aplikasi disimpan.”, DB `settings.business_name` = nilai baru |
| Kosongkan nama usaha → Simpan | ditolak di aplikasi: “Nama usaha wajib diisi.” (tanpa request) |
| Kembalikan nama `PlayBook` → Simpan | tersimpan, DB kembali `PlayBook` (data uji tidak tertinggal) |

Catatan: setelah Simpan, satu kali muncul dialog sistem “Simpan sandi ke Google?”
(bukan bagian aplikasi) — dipilih **Lain kali**.
Bukti: `docs/screenshots/admin/17-pengaturan-aplikasi.png`.

### 4v. Peran & cabang staf dari HP (A1) — 2026-12-05, M2103K19PG

| Uji | Hasil |
|---|---|
| Buka Pengguna → akun staf (`Galih Budi`, admin cabang) | blok **Peran staf** tampil: chip `Admin cabang`/`Super admin` + chip Cabang + tombol **Simpan peran & cabang** |
| Staf uji #50 (Sedati) dipindah ke **PlayBook Gedangan** → Simpan | `PATCH /admin/staff/50` sukses; DB `branch_id` 2 → 1; log “Peran uji.staf.a1@playbook.local diubah menjadi admin.” |
| Ubah ke **Super admin** → Simpan | DB `role=super_admin`, `branch_id=NULL`; chip Cabang otomatis hilang dari layar |
| Hapus akun uji lewat layar | akun terhapus, tersisa 3 akun admin asli |

Catatan: tombol **+ Staf** dan blok peran staf hanya tampil untuk super admin (admin cabang
melihat keterangan “Peran staf diatur super admin”), sesuai `BranchPolicy` di server.
Bukti: `docs/screenshots/admin/18-peran-staf.png`.

### 4w. Pencarian & filter daftar (B) — 2026-12-05, M2103K19PG

| Layar | Uji | Hasil |
|---|---|---|
| Booking | cari `BK-TA3Z` | 34 booking → **1 booking** |
| Tiket | tanggal kunjungan `2026-12-06` | 34 → **3 tiket** |
| Tiket | lanjut chip **Lunas** | 3 → **1 tiket** |
| Transaksi | rentang tgl bayar `2026-12-05`..`2026-12-05` | 34 → **3 transaksi** |
| Transaksi | chip **Tunai di kasir** | tetap 3 (sesuai DB: 3 transaksi tunai pada tanggal itu) |
| Transaksi | cari `ZZZ` | **0** (dulu tidak menyaring — bug server `q` sudah diperbaiki) |
| Ruangan | cari `VVIP` | 6 → **2 room** |
| Ruangan | chip **Perbaikan** | **0 room** + pesan “Tidak ada room yang cocok dengan pencarian/filter” |

Catatan: filter tanggal transaksi memakai `paid_at` (tanggal bayar), jadi transaksi yang belum
lunas tidak muncul saat filter tanggal aktif — sekarang tertulis di layar.

Bukti: `docs/screenshots/admin/19-filter-transaksi.png`, `20-filter-tiket.png`,
`21-filter-ruangan.png`.
