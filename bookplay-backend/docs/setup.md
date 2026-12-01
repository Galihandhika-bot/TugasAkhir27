# Setup & operasional

Ringkasan langkah yang harus ada di setiap mesin/server baru.

## 1. Backend (Laravel)

```bash
cd bookplay-backend
composer install
cp .env.example .env      # lalu isi DB_*, APP_URL, MIDTRANS_*, MAIL_*
php artisan key:generate
php artisan migrate
php artisan storage:link  # WAJIB untuk foto room & invoice
npm install && npm run build
php artisan serve
```

Cek cepat setelah deploy:

```bash
php artisan storage:link   # harus "link has been connected"
php artisan test           # 145 test hijau
```

Proses yang harus menyala saat development (sudah dijalankan otomatis oleh `run-all.bat`):

```bash
php artisan queue:work --tries=3 --timeout=120   # email struk booking
php artisan schedule:work                        # auto check-out tiap menit
```

Jika `storage:link` menolak karena symlink diblokir (Windows non-admin / shared hosting),
buat junction/symlink manual:

```powershell
New-Item -ItemType Junction -Path "public\storage" -Target "storage\app\public"
```

## 2. Foto room

- Batas & kompresi: `config/room_photos.php` (default 8 foto/room, 4 MB/file, resize lebar 1600px, JPEG q82).
- Upload bisa dari form **Tambah room** (foto ikut tersimpan) atau dari halaman **Edit room → Foto room**.
- Foto pertama otomatis menjadi cover; cover bisa diganti, urutan digeser, dan foto dihapus
  (file fisik ikut terhapus).
- Foto room asli (VVIP/DELUXE/REGULAR) tersedia di `database/seeders/photos/` dan dipasang dengan:

```bash
php artisan db:seed --class=RoomPhotoFromFilesSeeder
```

- Foto contoh (placeholder hasil GD) untuk development:

```bash
php artisan db:seed --class=RoomPhotoDemoSeeder
```

Seeder hanya mengisi room yang belum punya foto, jadi aman dijalankan berulang.

## 3. Atur ulang kata sandi

### Pelanggan (aplikasi Android)

- `POST /api/v1/auth/forgot-password` mengirim kode 6 digit ke email akun aktif.
  Respons selalu sama walau email tidak terdaftar.
- `POST /api/v1/auth/reset-password` memverifikasi kode lalu menyimpan sandi baru dan
  mencabut semua token lama, sehingga perangkat lain harus masuk ulang.
- Kode berlaku 10 menit, maksimal **3 percobaan** (percobaan ke-3 langsung menutup kode), kirim ulang dibatasi 60 detik.
- Di aplikasi: tautan **Lupa kata sandi?** pada layar Masuk.

### Admin (web)

- Halaman: `/admin/forgot-password` (tautan ada di halaman login).
- Hanya akun `role=admin` dan `status=active` yang dikirimi tautan; respons form selalu sama
  supaya tidak membocorkan email terdaftar.
- Masa berlaku tautan 60 menit (`config/auth.php` → `passwords.users.expire`), throttle 6 permintaan/menit.
- Agar email terkirim, isi `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`,
  `MAIL_FROM_ADDRESS` di `.env`. Untuk uji lokal: `MAIL_MAILER=log` lalu lihat `storage/logs/laravel.log`.

## 4. Multi-cabang

Dua cabang: **PlayBook Gedangan** (`PSB-GDG`, data lama) dan **PlayBook Sedati** (`PSB-BDR`).
Database tetap satu; pemisahan data memakai kolom `branch_id`.

Akun admin (kata sandi diatur oleh `MultiBranchSeeder`, hanya untuk lingkungan lokal):

| Email | Peran | Cabang |
|---|---|---|
| `galihsugeng03@gmail.com` | `super_admin` | semua cabang |
| `galihbudi202@gmail.com` | `admin` | PlayBook Sedati |
| admin lama (mis. `galihbebas48@gmail.com`) | `admin` | PlayBook Gedangan |

Jalankan seeder akun: `php artisan db:seed --class=MultiBranchSeeder`.
Isi alamat, kota, dan telepon tiap cabang dari menu **Cabang** di admin (tidak diisi otomatis).
Katalog Sedati disalin dari Gedangan saat migrasi backfill; penyesuaian harga/stok lewat admin cabang masing-masing.

API pelanggan: `GET /api/v1/branches` untuk daftar cabang aktif, lalu kirim `?branch_id=<id>`
ke `rooms`, `rooms/available`, `bundles`, `fnb/categories`, `operating-hours`, dan `POST /bookings`.
Tanpa `branch_id`, server memakai cabang aktif pertama (kompatibilitas aplikasi lama).

## 5. Verifikasi OTP login admin

Setiap login admin memakai dua langkah: email + kata sandi, lalu kode OTP 6 digit yang dikirim
ke email admin (berlaku 10 menit, maksimal 3 percobaan, kirim ulang setelah 60 detik).

### Email notifikasi cabang

- Isi **Admin → Cabang → Email notifikasi cabang** (contoh Sedati: `galihbudi202@gmail.com`).
- Tombol **Tes email** di daftar cabang mengirim pesan percobaan ke alamat itu, sehingga
  kegagalan SMTP terlihat langsung di halaman.
- Saat pembayaran booking ditandai **paid**, sistem mengirim ringkasan booking
  (kode, pelanggan, ruangan, jadwal, metode bayar, total) ke email cabang tersebut.
- OTP login dan tautan reset kata sandi tetap dikirim ke email akun admin yang bersangkutan.

- Produksi: pastikan `MAIL_*` valid, jika tidak admin tidak bisa masuk.
- Sesi yang jam mainnya habis **otomatis check-out** tanpa admin menekan tombol:
  middleware `RunAutoCheckOut` berjalan pada request web/API (maksimal sekali per 10 detik),
  halaman Check-in/Tiket juga memanggil service yang sama, dan scheduler
  `bookings:auto-checkout` berjalan tiap menit jika `schedule:work` aktif.

- Lokal tanpa SMTP: set `MAIL_MAILER=log`, lalu ambil kode terakhir dari
  `storage/logs/laravel.log` (`php artisan config:clear` setelah mengubah `.env`).
- Halaman verifikasi: `/admin/otp`. Kode hanya bisa dipakai sekali.

## 6. Aplikasi Android

```bash
cd app
./gradlew assembleDebug
adb install -r app/build/outputs/apk/debug/app-debug.apk
```

Verifikasi semua fitur aplikasi (login, room, foto, booking, transaksi, tiket, profil):
lihat [`../../docs/verifikasi-fitur-mobile.md`](../../docs/verifikasi-fitur-mobile.md).

- Base URL API diambil dari `BOOKPLAY_API_BASE_URL` (default `http://10.68.17.50:8000/api/v1/`).
  Sesuaikan dengan IP mesin backend, dan pastikan HP berada di jaringan yang sama.
- URL gambar dari API memakai `APP_URL` di `.env`; kalau IP berubah, ubah `APP_URL` lalu
  `php artisan config:clear`.

## 7. Setelah deploy

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Scan tiket & notifikasi check-in

- Tiket dengan pembayaran **belum lunas** tidak bisa dipindai; pesan: "Booking belum dibayar. Konfirmasi pembayaran atau minta admin mengizinkan scan."
- Admin dapat memberi izin lewat halaman **Booking → detail → Izin scan tiket → "Izinkan scan sebelum bayar"** (tercatat waktu dan admin; bisa dicabut selama tiket belum dipindai). Izin tidak mengubah status pembayaran.
- Setelah admin memindai tiket, aplikasi pelanggan mengirim **notifikasi lokal "Check-in berhasil"** saat sinkronisasi (aplikasi memeriksa tiket tiap menit selama aplikasi berjalan). Ini bukan FCM: notifikasi muncul saat aplikasi aktif di latar/foreground, bukan saat aplikasi dimatikan total.


## Log aktivitas & login Google

- Menu **Pengaturan → Log Aktivitas** mencatat aksi admin: login, ubah pembayaran, izin/cabut scan,
  check-in, check-out, tambah/ubah cabang, dan ubah peran staf. Admin cabang hanya melihat log cabangnya.
- Login Google memerlukan `GOOGLE_CLIENT_ID` di `.env`. Bila kosong, aplikasi menampilkan pesan
  "Login Google belum diaktifkan admin" dan pengguna diarahkan memakai email + kata sandi.
