# Pemetaan 15 menu admin → layar → endpoint

Bahan **C2** untuk BAB 4–5. Path kode di bawah ini relatif terhadap `bookplay-backend/` kecuali yang diawali
`app/app/` (modul Android). Disusun dari kode, bukan dari rencana:
`routes/api.php` (76 route admin + 7 route auth), `app/Http/Controllers/Admin/*`,
`app/app/src/main/java/com/example/ukomp/ui/admin/*Screen.kt`, dan
`docs/screenshots/admin/` (15 tangkapan layar G6).

| | |
|---|---|
| Diverifikasi | 2026-12-04 dengan `php artisan route:list --path=api/v1/admin` |
| Jumlah route | **83** = 7 auth + 76 operasional |
| Prefix | `/api/v1/admin` (`app/Providers/RouteServiceProvider.php:33`) |
| Middleware | `auth:sanctum` + `admin` + `admin.2fa` + `api.branch.scope` |

## Tabel utama

| # | Menu (screenshot) | Komponen Compose | Endpoint API | Jml |
|---|---|---|---|---|
| — | Login admin | `AdminLoginScreen` | `POST /auth/login`, `POST /auth/two-factor`, `POST /auth/recovery`, `GET|POST /auth/setup`, `POST /auth/logout`, `POST /auth/logout-all` | 7 |
| 1 | Dashboard (`01-dashboard.png`) | `AdminDashboardScreen` | `GET /dashboard/summary` | 1 |
| 2 | Scan tiket (`02-scan.png`) | `AdminScanScreen` + `QrScanCamera` | `POST /check-in/lookup`, `POST /bookings/{id}/check-in`, `POST /bookings/{id}/allow-scan`, `POST /bookings/{id}/revoke-scan` | 4 |
| 3 | Booking (`03-booking.png`) | `AdminBookingsScreen` | `GET /bookings`, `GET /bookings/{id}`, `PATCH /bookings/{id}/status`, `PATCH /bookings/{id}/payment`, `POST /bookings/{id}/cancel`, `POST /bookings/{id}/resend-receipt`, `POST /bookings/{id}/reschedule` (B1), `PUT /bookings/{id}/items` (B2) | 8 |
| 4 | Tiket (`04-tiket.png`) | `AdminTicketsScreen` | `GET /tickets`, `GET /tickets/{id}`, `POST /tickets/{id}/check-out` | 3 |
| 5 | Menu Lainnya (`05-lainnya.png`) | `MoreTab` (di `AdminShell`) | `GET /branches`, `POST /branch/switch` (pemilih cabang super admin) | 2* |
| 6 | Ruangan (`06-ruangan.png`) | `AdminRoomsScreen` | `GET|POST /rooms`, `GET|PUT|DELETE /rooms/{id}`, `POST /rooms/{id}/photos`, `POST /rooms/{id}/photos/{foto}/cover`, `POST /rooms/{id}/photos/{foto}/move`, `DELETE /rooms/{id}/photos/{foto}` | 9 |
| 7 | Kategori ruangan (`07-kategori-ruangan.png`) | `AdminRoomCategoriesScreen` | `GET|POST /room-categories`, `PUT|DELETE /room-categories/{id}`, `GET|POST /room-categories/{id}/facilities`, `PUT|DELETE /room-categories/{id}/facilities/{f}`, `POST /room-categories/{id}/facilities/reorder` | 9 |
| 8 | F&B (`08-fnb.png`) | `AdminFnbScreen` | `GET|POST /fnb/categories`, `PUT|DELETE /fnb/categories/{id}`, `GET|POST /fnb/items`, `GET|PUT|DELETE /fnb/items/{id}` | 9 |
| 9 | Bundling (`09-bundling.png`) | `AdminBundlesScreen` | `GET|POST /bundles`, `GET|PUT|DELETE /bundles/{id}` | 5 |
| 10 | Jam operasional (`10-jam-operasional.png`) | `AdminOperatingHoursScreen` | `GET|POST /operating-hours`, `PUT|DELETE /operating-hours/{id}` | 4 |
| 11 | Laporan (`11-laporan.png`) | `AdminReportsScreen` | `GET /reports`, `GET /reports/export-csv`, `GET /reports/export-pdf` | 3 |
| 12 | Log aktivitas (`12-log-aktivitas.png`) | `AdminActivityLogsScreen` | `GET /activity-logs` | 1 |
| 13 | Cabang (`13-cabang.png`) | `AdminBranchesScreen` | `GET|POST /branches`, `GET|PUT|DELETE /branches/{id}`, `POST /branches/{id}/test-email` | 6 |
| 14 | Pengguna (`14-pengguna.png`) | `AdminUsersScreen` | `GET /users`, `GET|DELETE /users/{id}`, `PATCH /users/{id}/role`, `PATCH /users/{id}/status`, `GET|POST /staff`, `PATCH /staff/{id}`, `POST /staff/{id}/reset-two-factor` | 9 |
| 15 | Transaksi (`15-transaksi.png`) | `AdminTransactionsScreen` | `GET /transactions`, `GET /transactions/{id}`, `PATCH /transactions/{id}/status` | 3 |

Catatan: menu web **Operasional → Hari libur** (`GET/POST/DELETE /admin/closures`, B4) belum punya
layar Android; penutupan tetap berlaku di server untuk semua klien.

Catatan: halaman **Pengaturan aplikasi** (nama usaha, kontak CS, teks kebijakan) hanya ada di
**web admin** (`GET/PUT /admin/settings`, super admin) — tidak punya layar Android admin.
Nilainya dibaca aplikasi pelanggan lewat `GET /api/v1/app-settings` (publik). Lihat
`docs/tahap-pengerjaan.md` Tahap 8.19.

\* `GET /branches` dipakai dua tempat (pemilih cabang di menu Lainnya dan menu Cabang),
sehingga tidak dihitung dua kali. `POST /branch/switch` hanya dipakai pemilih cabang.
Jumlah unik = 77 − 1 = **76** route operasional.

## Cara membaca untuk BAB 4

- Satu menu bisa memakai beberapa endpoint (Booking 6, Ruangan 9, Kategori 9, F&B 9,
  Pengguna 9); sebaliknya satu endpoint dipakai lebih dari satu layar (`/branches`).
- Semua endpoint operasional melewati empat middleware yang sama, sehingga pembatasan
  cabang berlaku seragam: admin cabang A yang menebak ID cabang B mendapat **403**
  (dibuktikan `docs/bukti-uji-negatif.md` poin 3–4).
- Export laporan (`export-csv`, `export-pdf`) adalah endpoint terpisah, bukan tombol di
  klien — server yang membentuk berkasnya.

## Bukti jumlah route

```bash
cd bookplay-backend
php artisan route:list --path=api/v1/admin --json | python -c "import json,sys; d=json.load(sys.stdin); print(len(d))"
# 83  (7 auth + 76 operasional)
```
