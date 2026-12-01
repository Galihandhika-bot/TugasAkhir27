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

## 5. Login admin: kata sandi + Google Authenticator (2FA)

Setiap login administrator (super admin maupun admin cabang) memakai dua langkah:

1. **Email + kata sandi.** Akses (super admin atau cabang) ditentukan otomatis dari akun.
2. **Kode 6 digit dari Google Authenticator (TOTP).** Tidak ada sesi dasbor sebelum kode ini benar.

OTP lewat email **tidak lagi dipakai** untuk login admin (email tetap dipakai untuk reset kata sandi,
notifikasi cabang, dan OTP pelanggan di aplikasi Android).

### Aktivasi (wajib sekali per akun)

- Halaman `GET /admin/two-factor/setup` menampilkan QR (URI `otpauth://`) dan kunci manual;
  admin memindai QR di Google Authenticator lalu memasukkan kode pertama untuk konfirmasi.
- Secret disimpan **terenkripsi** (cast `encrypted` di kolom `users.two_factor_secret`) dan tidak
  pernah ditampilkan lagi setelah aktivasi.
- Setelah konfirmasi, 8 **kode pemulihan** ditampilkan sekali; di database hanya hash-nya
  (`two_factor_recovery_codes`) dan setiap kode hanya bisa dipakai satu kali.
- Administrator lama yang belum punya TOTP otomatis diarahkan ke halaman aktivasi saat login
  (dan middleware `admin.2fa` memaksa enrollment untuk sesi yang masih berjalan).

### Keamanan

- Rate limit: `throttle:admin-login` (8/menit per email+IP) dan `throttle:admin-2fa` (10/menit).
- Kode salah maksimal 5 kali per sesi, lalu sesi verifikasi dibatalkan.
- Anti-replay: kolom `users.two_factor_last_used_at` menyimpan time-slice terakhir yang dipakai,
  jadi kode yang sama tidak bisa dipakai dua kali.
- Akun admin tidak bisa login lewat endpoint Google pelanggan (`/api/v1/auth/google` menolak
  dengan `admin_requires_console`) sehingga tidak ada jalur yang melewati 2FA.

### Reset 2FA (prosedur terotorisasi)

- Super admin: menu **Staf → kolom 2FA → Reset** (akun tanpa 2FA wajib aktivasi ulang).
- Jika super admin juga kehilangan akses, reset lewat server (prosedur operator terotorisasi):

  ```bash
  php artisan tinker --execute="App\Models\User::where('email','admin@domain')->update(['two_factor_secret'=>null,'two_factor_confirmed_at'=>null,'two_factor_last_used_at'=>null]);"
  ```

  Akun tersebut wajib memindai QR baru pada login berikutnya.

Akun admin dibuat lewat **Daftar akun admin** (`/admin/register`): isi nama, email, kata sandi,
lalu pilih akses **Admin cabang** (beserta cabangnya) atau **Super admin**. Setelah terdaftar,
masuk lewat halaman login lalu aktivasi Google Authenticator. Satu email boleh didaftarkan ke
beberapa cabang (gunakan kata sandi akun yang sama); login otomatis memakai cabang tempat email
itu didaftarkan. Super admin otomatis masuk dengan mode semua cabang.

Seeder demo tidak menyimpan kata sandi di kode. Isi `DEMO_ADMIN_PASSWORD` (dan opsional
`DEMO_SUPER_ADMIN_EMAIL`, `DEMO_SEDATI_ADMIN_EMAIL`, `DEMO_GEDANGAN_ADMIN_EMAIL`)
sebelum menjalankan `php artisan db:seed --class=MultiBranchSeeder`.

### Email notifikasi cabang

- Isi **Admin → Cabang → Email notifikasi cabang** (contoh Sedati: `galihbudi202@gmail.com`).
- Tombol **Tes email** di daftar cabang mengirim pesan percobaan ke alamat itu, sehingga
  kegagalan SMTP terlihat langsung di halaman.
- Saat pembayaran booking ditandai **paid**, sistem mengirim ringkasan booking
  (kode, pelanggan, ruangan, jadwal, metode bayar, total) ke email cabang tersebut.
- OTP pelanggan (aplikasi Android) dan tautan reset kata sandi tetap memakai email;
  login admin memakai Google Authenticator dan tidak mengirim email.

- Produksi: pastikan `MAIL_*` valid untuk email reset kata sandi, notifikasi cabang, dan OTP pelanggan.
  Login admin tidak bergantung pada email karena memakai Google Authenticator.
- Sesi yang jam mainnya habis **otomatis check-out** tanpa admin menekan tombol:
  middleware `RunAutoCheckOut` berjalan pada request web/API (maksimal sekali per 10 detik),
  halaman Check-in/Tiket juga memanggil service yang sama, dan scheduler
  `bookings:auto-checkout` berjalan tiap menit jika `schedule:work` aktif.

- Lokal tanpa SMTP: set `MAIL_MAILER=log`, lalu ambil kode terakhir dari
  `storage/logs/laravel.log` (`php artisan config:clear` setelah mengubah `.env`).
  Ini berlaku untuk OTP pelanggan, bukan login admin.
- Halaman verifikasi admin: `/admin/two-factor` (kode Google Authenticator) dan
  `/admin/two-factor/setup` (aktivasi QR).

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

### Captcha Turnstile saat login

Login pelanggan di aplikasi memakai **captcha Cloudflare Turnstile + OTP email**; pendaftaran tetap memakai OTP email.

Alur login: kata sandi dikirim bersama token captcha → server kirim kode OTP → aplikasi menampilkan layar “Verifikasi email” → token Sanctum terbit setelah kode benar.

1. Isi kredensial di `.env` lalu `php artisan config:clear`:

   ```
   TURNSTILE_SITE_KEY=0x4AAAAAAGakZtRMM-jt9kJq
   TURNSTILE_SECRET_KEY=0x4AAAAAAGakZgxfF7-IFGayQk1uJ1fPVO8
   TURNSTILE_HOSTNAMES=subrictal-shiftable-colette.ngrok-free.dev
   ```

   `TURNSTILE_SECRET_KEY` kosong = captcha nonaktif (dipakai untuk uji lokal/E2E).
2. Di dashboard Cloudflare → Turnstile → widget tersebut, tambahkan **domain halaman widget**.
   Widget dimuat dari `GET /api/v1/auth/turnstile-widget` di host backend, jadi host itulah yang
   harus terdaftar (mis. `subrictal-shiftable-colette.ngrok-free.dev`; hostname ngrok gratis
   berubah setiap sesi baru, jadi perbarui daftar domain saat URL berganti).
3. Alur: app menampilkan kotak **“Saya bukan robot”** → pengguna mengetuknya sekali →
   WebView memuat halaman widget dan menjalankan tantangan **sekali** (`execution: execute`,
   `retry: never`, dijaga flag `executed`) → token langsung diteruskan ke form, tombol Masuk aktif →
   `POST /api/v1/auth/login` dengan `cf-turnstile-response` → backend memverifikasi ke `siteverify`.
   Karena tantangan tidak pernah berjalan sendiri dan tidak pernah diulang tanpa aksi, tidak ada
   verifikasi berulang. Token sekali pakai, jadi widget dimuat ulang setiap percobaan login.
4. `TURNSTILE_HOSTNAMES` (opsional, pisah koma) membatasi hostname yang diterima dari respons
   siteverify; kosong berarti semua hostname diterima.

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
