# Tangkapan layar admin (G6)

Diambil dari **Xiaomi M2103K19PG (Android 11)** pada 2026-12-04, build debug dengan
`BOOKPLAY_API_BASE_URL=http://127.0.0.1:8000/api/v1/` + `adb reverse tcp:8000 tcp:8000`.

| Berkas | Layar | Cara buka |
|---|---|---|
| `01-dashboard.png` | Dashboard (KPI hari ini, per cabang) | Tab **Dashboard** |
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

## Catatan

- Semua berkas 1080 × 2400. Diambil lewat `adb exec-out screencap -p` setelah layar
  dipastikan terbuka lewat `uiautomator dump`.
- `11-laporan.png` diverifikasi ulang setelah perbaikan kapasitas okupansi
  (Tahap 8.10): menampilkan `27 booking · 53/1284 jam`, bukan lagi `0/-1284 jam`.
- Berkas lain belum diperiksa satu per satu secara visual — lakukan pemeriksaan mata
  sekali sebelum menempelkannya ke lampiran laporan (syarat DoD: "tangkapan layar
  disimpan untuk lampiran laporan").

## Cara mengulang

```bash
adb reverse tcp:8000 tcp:8000
cd app
./gradlew :app:assembleDebug -PBOOKPLAY_API_BASE_URL=http://localhost:8000/api/v1/
adb install -r app/build/outputs/apk/debug/app-debug.apk

# login admin + TOTP, lalu per layar:
adb shell uiautomator dump /sdcard/ui.xml && adb exec-out cat /sdcard/ui.xml > .ui.xml
adb exec-out screencap -p > docs/screenshots/admin/NN-nama.png
```

Catatan koordinat perangkat ini: tab bawah ada di `y ≈ 2130` (bukan 2280);
tombol "← Kembali ke menu" pada layar sub-menu di `(226, 373)`; `KEYCODE_BACK` di
layar sub-menu menutup aplikasi ke launcher.
