# Tangkapan layar admin (G6 / A6)

Diambil **2026-12-05** dari **Poco M3 Pro 5G (M2103K19PG, Android 11, MIUI 12.5)**
dengan build final sesudah E7 (`SubScreen` header tetap), perbaikan `FlowRow` kartu cabang,
E10 (cabang aktif super admin), dan perbaikan format waktu.
`BOOKPLAY_API_BASE_URL=http://127.0.0.1:8000/api/v1/` + `adb reverse tcp:8000 tcp:8000`,
sesi admin super admin dengan cabang aktif **PlayBook Gedangan**.

| Berkas | Layar | Cara buka |
|---|---|---|
| `01-dashboard.png` | Dashboard (KPI hari ini, ringkasan per cabang) | Tab **Dashboard** |
| `02-scan.png` | Scan tiket (kamera + input kode) | Tab **Scan** |
| `03-booking.png` | Booking (filter status, cari) | Tab **Booking** |
| `04-tiket.png` | Tiket (Siap main / Sedang main / Selesai) | Tab **Tiket** |
| `05-lainnya.png` | Menu Lainnya (akun, 10 menu operasional) | Tab **Lainnya** |
| `06-ruangan.png` | Ruangan (CRUD + foto) | Lainnya → Ruangan |
| `07-kategori-ruangan.png` | Kategori ruangan + fasilitas | Lainnya → Kategori ruangan |
| `08-fnb.png` | F&B (kategori + item + stok) | Lainnya → F&B |
| `09-bundling.png` | Bundling (paket room + F&B) | Lainnya → Bundling |
| `10-jam-operasional.png` | Jam operasional per hari | Lainnya → Jam operasional |
| `11-laporan.png` | Laporan (pendapatan, okupansi, export) | Lainnya → Laporan |
| `12-log-aktivitas.png` | Log aktivitas admin | Lainnya → Log aktivitas |
| `13-cabang.png` | Cabang (super admin) | Lainnya → Cabang |
| `14-pengguna.png` | Pengguna (akun, peran, status) | Lainnya → Pengguna |
| `15-transaksi.png` | Transaksi (daftar pembayaran) | Lainnya → Transaksi |
| `16-hari-tutup.png` | Hari tutup (tanggal libur per cabang/room) | Lainnya → Hari tutup |
| `17-pengaturan-aplikasi.png` | Pengaturan aplikasi (super admin) | Lainnya → Pengaturan aplikasi |
| `18-peran-staf.png` | Detail akun staf (ubah peran & cabang) | Pengguna → akun staf |
| `19-filter-transaksi.png` | Transaksi + filter tanggal/metode/cari | Lainnya → Transaksi |
| `20-filter-tiket.png` | Tiket + cari, tanggal kunjungan, status | Tab Tiket |
| `21-filter-ruangan.png` | Ruangan + cari & filter status | Lainnya → Ruangan |

Semua berkas **1080 × 2400**.

## Cara mengulang

```bash
adb reverse tcp:8000 tcp:8000
cd app
./gradlew :app:assembleDebug -PBOOKPLAY_API_BASE_URL=http://localhost:8000/api/v1/
adb install -r app/build/outputs/apk/debug/app-debug.apk

# dari akar repo (login admin + pilih cabang dulu di aplikasi)
python docs/screenshots/shoot-admin.py        # semua 15 layar
python docs/screenshots/shoot-admin.py 04 11  # hanya nomor tertentu
```

Skrip memeriksa dulu bahwa judul layar yang diharapkan benar-benar muncul
(`uiautomator dump`) sebelum menyimpan gambar, jadi tidak ada lagi berkas yang isinya
layar lain.

## Catatan

- **Berkas lama `04-tiket.png` (2026-12-04) dihapus**: ternyata duplikat layar Cabang
  (beda piksel rata-rata 0,01 dari `13-cabang.png`). Versi sekarang benar-benar layar Tiket.
- Diperiksa dengan model penglihatan pada 2026-12-05: `04-tiket.png` dan `11-laporan.png`
  (format & tata letak), `13-cabang.png` (label tombol utuh), serta
  `docs/screenshots/devices/03-*.png` (header tetap). 12 berkas lain diverifikasi lewat
  teks `uiautomator`; pemeriksaan mata menyeluruh tetap dianjurkan sebelum masuk lampiran.
- Temuan yang **sudah diperbaiki** setelah pemeriksaan itu:
  - label tombol kartu cabang terpotong “Non…” → `FlowRow` (`AdminBranchesScreen`);
  - timestamp ISO mentah di tiket/booking (`2026-12-05T01:13:26+07:00`) → `formatWaktu()`
    di `ui/admin/AdminFormat.kt` → `05-12-2026 01:13`;
  - chip **Dibatalkan** terpotong di tepi kanan → `FlowRow` dua baris (`AdminReportsScreen`);
  - baris “Pendapatan per hari”: tanggal dan nominal menempel → `Row.fillMaxWidth()`
    sehingga `SpaceBetween` bekerja.
- `11-laporan.png` versi sebelumnya (2026-12-04) dipakai untuk memverifikasi perbaikan
  kapasitas okupansi (Tahap 8.10): `27 booking · 53/1284 jam`, bukan `0/-1284 jam`.
- Foto/tangkapan layar pelanggan tidak ada di folder ini; lihat `docs/screenshots/devices/`.
