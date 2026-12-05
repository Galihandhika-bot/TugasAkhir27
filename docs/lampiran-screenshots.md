# Lampiran A — Tangkapan layar aplikasi admin (15 layar)

Bahan **C3** untuk BAB 4/5. Semua gambar diambil **2026-12-05** dari
**Poco M3 Pro 5G (M2103K19PG)**, Android 11 (SDK 30), MIUI 12.5, build final
(`assembleDebug`, `BOOKPLAY_API_BASE_URL=http://127.0.0.1:8000/api/v1/` + `adb reverse`),
sesi super admin dengan cabang aktif **PlayBook Gedangan**. Resolusi 1080 × 2400.

Cara mengulang pengambilan: `python docs/screenshots/shoot-admin.py`
(dokumentasi: `docs/screenshots/README.md`).

| Gambar | Layar | Yang ditunjukkan | Endpoint yang dipakai |
|---|---|---|---|
| ![Dashboard](screenshots/admin/01-dashboard.png) | **A.1 Dashboard** | KPI hari ini (booking, pendapatan, belum bayar, room terpakai) + tabel ringkasan per cabang untuk super admin | `GET /admin/dashboard/summary` |
| ![Scan](screenshots/admin/02-scan.png) | **A.2 Scan tiket** | Kamera QR + input kode manual, hasil pencarian tiket, tombol izin scan untuk tiket belum lunas | `POST /admin/check-in/lookup`, `POST /admin/bookings/{id}/check-in`, `…/allow-scan` |
| ![Booking](screenshots/admin/03-booking.png) | **A.3 Booking** | Daftar booking, filter status, pencarian, kolom cabang | `GET /admin/bookings` |
| ![Tiket](screenshots/admin/04-tiket.png) | **A.4 Tiket** | Tahap tiket (Siap main / Sedang main / Selesai), status “Sedang bermain sejak …”, tombol check-out | `GET /admin/tickets`, `POST /admin/tickets/{id}/check-out` |
| ![Lainnya](screenshots/admin/05-lainnya.png) | **A.5 Menu Lainnya** | Akun admin, 10 menu operasional, pemilih cabang, keluar | `GET /admin/branches`, `POST /admin/branch/switch` |
| ![Ruangan](screenshots/admin/06-ruangan.png) | **A.6 Ruangan** | Daftar room + harga/jam + jumlah unit + foto/cover | `GET/POST/PUT/DELETE /admin/rooms`, `…/photos` |
| ![Kategori ruangan](screenshots/admin/07-kategori-ruangan.png) | **A.7 Kategori ruangan** | Kategori + fasilitas berurutan | `GET/POST /admin/room-categories`, `…/facilities` |
| ![F&B](screenshots/admin/08-fnb.png) | **A.8 F&B** | Kategori dan item, stok, ketersediaan | `GET/POST /admin/fnb/categories`, `/admin/fnb/items` |
| ![Bundling](screenshots/admin/09-bundling.png) | **A.9 Bundling** | Paket room + durasi + isi F&B | `GET/POST/PUT/DELETE /admin/bundles` |
| ![Jam operasional](screenshots/admin/10-jam-operasional.png) | **A.10 Jam operasional** | Jam buka/tutup per hari per cabang | `GET/POST/PUT/DELETE /admin/operating-hours` |
| ![Laporan](screenshots/admin/11-laporan.png) | **A.11 Laporan** | KPI pendapatan/booking/okupansi, chip status, ekspor CSV & PDF, pendapatan per hari | `GET /admin/reports`, `…/export-csv`, `…/export-pdf` |
| ![Log aktivitas](screenshots/admin/12-log-aktivitas.png) | **A.12 Log aktivitas** | Jejak aksi admin (login, pembayaran, izin scan, check-in/out) | `GET /admin/activity-logs` |
| ![Cabang](screenshots/admin/13-cabang.png) | **A.13 Cabang** | Dua cabang aktif, tombol aktifkan/ubah/email tes/nonaktifkan | `GET/POST/PUT/DELETE /admin/branches`, `…/test-email` |
| ![Pengguna](screenshots/admin/14-pengguna.png) | **A.14 Pengguna** | Akun, peran, status, tambah staf (kata sandi sementara sekali tampil) | `GET /admin/users`, `PATCH /admin/users/{id}/role`, `GET/POST /admin/staff` |
| ![Transaksi](screenshots/admin/15-transaksi.png) | **A.15 Transaksi** | Daftar pembayaran, filter, ringkasan keuangan per cabang + total | `GET /admin/transactions`, `PATCH /admin/transactions/{id}/status` |

Pemetaan lengkap menu → layar → endpoint (73 endpoint operasional): `docs/pemetaan-menu-endpoint.md`.

## Catatan pemakaian di laporan

- Setiap gambar sudah diberi keterangan baris “Yang ditunjukkan”, jadi bisa dipakai langsung
  sebagai Gambar A.1–A.15 tanpa menulis ulang caption.
- Tiga cacat tampilan yang terlihat saat pemeriksaan gambar sudah diperbaiki sebelum
  pengambilan final (timestamp ISO, chip “Dibatalkan” terpotong, tanggal–nominal menempel);
  rinciannya di `docs/tahap-pengerjaan.md` Tahap 8.18.
- Lampiran B (bukti pengujian) ada di `docs/lampiran-bukti-uji.md`; batasan sistem di
  `docs/batasan-sistem.md`.
