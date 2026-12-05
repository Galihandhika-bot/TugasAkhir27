# Referensi REST API — BookPlay

Semua endpoint berada di bawah prefix `/api/v1` (diregistrasi di `bookplay-backend/routes/api.php`).

Format dasar:

- **Base URL:** `http://<host>:8000/api/v1` (disesuaikan via `BOOKPLAY_API_BASE_URL` di Android).
- **Body request:** `application/json`.
- **Response envelope:** `{ "data": ..., "message": ... }` atau `{ "error": ... }` pada gagal.
- **Autentikasi pelanggan:** Sanctum token (`Authorization: Bearer <token>`).
- **Autentikasi admin:** Sanctum + middleware `admin` (prefix `/admin`).
- **Multi-cabang:** sebagian besar endpoint pelanggan menerima query parameter `?branch_id=<id>`. Tanpa `branch_id`, server memakai cabang aktif pertama. Data antar cabang dipisahkan di server (`branch_id`); permintaan lintas cabang ditolak `403`.

---

## 1. Autentikasi pelanggan (publik)

| Metode | Endpoint | Body | Keterangan |
|--------|----------|------|------------|
| POST | `/auth/register` | `name`, `email`, `password`, `password_confirmation` | Daftar akun, status `pending`, kirim OTP 6 digit. Throttle `otp-send`. |
| POST | `/auth/verify-otp` | `email`, `code` | Langkah 2 login (dan aktivasi akun baru): verifikasi OTP, aktifkan akun bila masih `pending`, kembalikan token Sanctum. Throttle `otp-verify`. |
| POST | `/auth/resend-otp` | `email` | Kirim ulang OTP (cooldown 60 detik). Throttle `otp-send`. |
| POST | `/auth/login` | `email`, `password`, `cf-turnstile-response` | Langkah 1 login: cek captcha + kredensial, lalu kirim OTP ke email. Respons `data` berisi `email`/`resend_cooldown` (belum ada token). Captcha wajib bila `TURNSTILE_SECRET_KEY` diisi: `captcha_required` / `captcha_failed`. Throttle `otp-send`. |
| GET | `/auth/turnstile-widget` | — | Halaman HTML widget Turnstile untuk WebView aplikasi Android (tanpa autentikasi). |
| POST | `/auth/google` | `credential` (Google ID token) | Login via Google Sign-In. |
| POST | `/auth/logout` | — | Mencabut token saat ini. Butuh autentikasi. |
| POST | `/auth/forgot-password` | `email` | Kirim kode reset 6 digit ke akun aktif. Respons netral untuk email tak dikenal. |
| POST | `/auth/reset-password` | `email`, `code`, `password`, `password_confirmation` | Verifikasi kode, simpan sandi baru, cabut semua token lama. |

## 2. Katalog & cabang (pelanggan, butuh autentikasi)

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/rooms` | Daftar room. Terima `?branch_id=`. Sertakan `photos` (path relatif) + `cover_url`. |
| GET | `/rooms/available` | Ketersediaan room untuk tanggal/jam/durasi. |
| GET | `/room-categories` | Daftar kategori room. |
| GET | `/room-categories/{roomCategory}` | Detail kategori + galeri foto. |
| GET | `/fnb/categories` | Daftar kategori menu F&B per cabang. |
| GET | `/bundles` | Daftar paket bundling. |
| GET | `/operating-hours` | Jam operasional per hari per cabang. |
| GET | `/app-settings` | **Publik (tanpa token).** Nama usaha, telepon/email CS, teks kebijakan pembatalan & check-in (`settings`). Dipakai dialog “Tentang PlayBook”. |
| GET | `/branches` | Daftar cabang aktif. |
| GET | `/branches/{branch}` | Detail cabang. |

## 3. Booking (pelanggan, butuh autentikasi)

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/bookings` | Daftar booking pelanggan (urutan terbaru di atas). |
| POST | `/bookings` | Buat booking baru (idempoten via `idempotency_keys`). |
| POST | `/bookings/{booking}/cancel` | Batalkan booking (belum check-in; stok F&B dikembalikan). |
| POST | `/bookings/{booking}/reschedule` | Ubah jadwal (belum check-in, tunduk ketersediaan). |
| GET | `/bookings/{booking}/transaction` | Transaksi terkait booking. |
| GET | `/bookings/{booking}/ticket` | Tiket terkait booking. |

## 4. Transaksi & tiket (pelanggan, butuh autentikasi)

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/transactions` | Daftar transaksi pelanggan. |
| GET | `/tickets` | Daftar tiket pelanggan. |
| GET | `/tickets/{ticket}` | Detail tiket + QR (`BOOKPLAY:<kode>`). |

## 5. Pembayaran Midtrans (pelanggan, butuh autentikasi)

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| POST | `/payments/midtrans/snap` | Buat Snap token untuk pembayaran online. |
| GET | `/payments/midtrans/status/{transactionId}` | Cek status transaksi Midtrans. |
| match GET/POST | `/payments/midtrans/webhook` | Webhook Midtrans (signature SHA-512 diverifikasi). Tidak butuh autentikasi. |

## 6. Profil (pelanggan, butuh autentikasi)

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/profile` | Data profil pelanggan (`id`, `name`, `email`, `role`, `status`). |
| PATCH | `/profile` | Update profil (nama). |
| GET | `/user` | Data user yang terautentikasi. |

---

## 7. Admin web (butuh autentikasi + role admin)

Prefix `/admin`. Semuabutuh middleware `admin`. Data difilter per cabang sesuai role (admin cabang = cabangnya; super admin = semua cabang).

### Room

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/admin/rooms` | Daftar room (kolom Cabang untuk super admin). |
| POST | `/admin/rooms` | Buat room baru. |
| PUT | `/admin/rooms/{room}` | Update room. |
| DELETE | `/admin/rooms/{room}` | Hapus room. |

### Kategori room

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/admin/room-categories` | Daftar kategori. |
| POST | `/admin/room-categories` | Buat kategori. |
| PUT | `/admin/room-categories/{roomCategory}` | Update kategori. |
| DELETE | `/admin/room-categories/{roomCategory}` | Hapus kategori. |

### Fasilitas room

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/admin/room-categories/{roomCategory}/facilities` | Daftar fasilitas. |
| POST | `/admin/room-categories/{roomCategory}/facilities` | Tambah fasilitas. |
| PUT | `/admin/room-categories/{roomCategory}/facilities/{roomFacility}` | Update fasilitas. |
| DELETE | `/admin/room-categories/{roomCategory}/facilities/{roomFacility}` | Hapus fasilitas. |
| POST | `/admin/room-categories/{roomCategory}/facilities/reorder` | Urutkan fasilitas. |

### F&B

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/admin/fnb/categories` | Daftar kategori F&B. |
| POST | `/admin/fnb/categories` | Buat kategori F&B. |
| DELETE | `/admin/fnb/categories/{category}` | Hapus kategori F&B. |
| GET | `/admin/fnb/items` | Daftar item F&B. |
| POST | `/admin/fnb/items` | Buat item F&B. |
| PUT | `/admin/fnb/items/{item}` | Update item F&B. |
| DELETE | `/admin/fnb/items/{item}` | Hapus item F&B. |

### Paket bundling

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/admin/bundles` | Daftar paket. |
| POST | `/admin/bundles` | Buat paket. |
| DELETE | `/admin/bundles/{bundle}` | Hapus paket. |

### Jam operasional

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/admin/operating-hours` | Daftar jam operasional. |
| PUT | `/admin/operating-hours/{operatingHour}` | Update jam operasional. |

### Booking & pengguna (admin)

| Metode | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/admin/bookings` | Daftar booking semua pelanggan (filter cabang). |
| GET | `/admin/users` | Daftar pengguna. |

---

## 8. Format respons & error

Respons sukses:

```json
{
  "data": { ... },
  "message": "Operasi berhasil"
}
```

Respons error validasi (`422`):

```json
{
  "message": "Validasi gagal",
  "errors": {
    "email": ["Format email tidak valid."]
  }
}
```

Respons error umum:

```json
{
  "error": "Unauthorized",
  "message": "Tidak terautentikasi"
}
```

Kode status: `200` OK, `201` Created, `400` Bad Request, `401` Unauthorized, `403` Forbidden (lintas cabang), `404` Not Found, `422` Validasi, `500` Server Error.

---

## 9. Contoh pemanggilan (curl)

Daftar cabang:

```bash
curl -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  http://localhost:8000/api/v1/branches
```

Buat booking:

```bash
curl -X POST http://localhost:8000/api/v1/bookings \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"branch_id":1,"room_id":5,"booking_date":"2026-12-01","start_time":"18:00","duration":2}'
```

## 10. Catatan lingkungan

- Midtrans berjalan di **sandbox** (belum diuji uang nyata).
- Email OTP/invoice lokal pakai `MAIL_MAILER=log` (tulis ke `storage/logs/laravel.log`).
- Foto room dikirim sebagai path relatif (`/storage/rooms/{id}/...`); aplikasi menyelesaikan ke base URL API.
- Webhook Midtrans memverifikasi signature SHA-512 sebelum memproses pembayaran.
