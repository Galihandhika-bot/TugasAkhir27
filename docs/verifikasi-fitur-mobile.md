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

## 5. Kalau ada yang gagal

1. Cek `adb logcat -s SELFCHECK` untuk melihat langkah pertama yang `FAIL`.
2. Pastikan `adb reverse --list` masih memuat `tcp:8000`.
3. Pastikan URL API di APK sesuai: `adb shell dumpsys package com.example.ukomp | grep -i version`
   tidak menampilkan URL, jadi cek dengan membuka aplikasi lalu lihat banner offline —
   jika langsung offline, URL/APK salah.
4. Untuk build tanpa `run-all.bat`, `local.properties` dipakai sebagai sumber
   `BOOKPLAY_API_BASE_URL`; nilainya harus bisa dijangkau dari HP.
