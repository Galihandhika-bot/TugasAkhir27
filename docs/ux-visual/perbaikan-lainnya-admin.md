# Perbaikan UX tab "Lainnya" — BookPlay Admin (Android)

Tanggal pengerjaan: 8 Desember 2026
Lingkup: `app/app/src/main/java/com/example/ukomp/{ui/admin,data/admin}` — tanpa perubahan backend.
Status: **selesai dan diverifikasi di HP** (kecuali 1 layar, lihat bagian Verifikasi).

---

## 1. Permintaan

1. Tombol-tombol di tab **Lainnya** jangan membingungkan.
2. Tombol **tambah** apa pun diletakkan **di bawah hasil**, bukan di atas berdiri sendiri.
3. Hilangkan dialog/pesan **"Tidak bisa terhubung ke server. Periksa koneksi internet."**

---

## 2. Rencana kerja (dikerjakan berurutan)

| # | Tahap | Hasil |
|---|---|---|
| 1 | Hentikan pesan galat koneksi di lapisan data | `AdminHttp` + `keepLoaded` + repository |
| 2 | Buat komponen daftar bersama | `AdminListView.kt` (header, tombol tambah, kartu kosong) |
| 3 | Pindahkan semua tombol tambah ke bawah daftar | 7 layar + foto room |
| 4 | Hapus tombol kembali ganda, beri label sesuai tujuan | `SubScreen` + 9 editor |
| 5 | Rapikan bagian Sesi & pengelompokan menu | `AdminShell` |
| 6 | Build, uji unit, pasang di HP, tangkap layar | 8 tangkapan layar |

---

## 3. Yang dikerjakan

### 3.1 Satu tombol kembali, satu tujuan

Sebelumnya layar editor punya baris **"← Kembali"** sendiri, sementara kerangka layar
menampilkan **"← Kembali ke menu"** di atasnya. Dua tombol yang terlihat sama tetapi
menuju tempat berbeda.

- `AdminShell.SubScreen` sekarang menerima `backLabel` dan keputusan kembali dibuat
  berdasarkan keadaan layar:
  - di daftar → **"← Kembali ke menu"**
  - di editor/detail → **"← Kembali ke daftar room / kategori / bundling / F&B /
    hari / tanggal / pengguna / transaksi / cabang"**, dan tombol itu menutup editor
    lebih dulu (isian tidak hilang karena langsung keluar ke menu).
- Baris kembali di dalam editor dihapus: `RoomEditor`, `CategoryEditor` (kategori),
  `BundleEditor`, `CategoryEditor` + `ItemEditor` (F&B), `HourEditor`, `ClosureForm`,
  `UserDetail`, `TransactionDetailPanel`. Sebagai gantinya tiap editor punya judul
  kecil konteks ("Ubah DELUXE", "Kategori baru", …).

### 3.2 Satu bentuk kepala layar, satu tombol tambah

Komponen baru `ui/admin/AdminListView.kt`:

| Komponen | Guna |
|---|---|
| `AdminScreenHeader(title, subtitle, loading, onRefresh)` | judul + jumlah data + **satu ikon muat ulang** (tidak ada lagi tombol teks "Muat ulang" bersaing dengan "+ Baru" / "+ Staf") |
| `AdminAddButton(text, enabled, onClick)` | tombol tambah selebar layar berikon `+`, dipakai **di bawah daftar** |
| `AdminEmptyCard(title, description)` | keadaan kosong tanpa tombol ganda |
| `AdminAddButtonGap` | jarak tetap 16dp antara daftar dan tombol tambah |

Diterapkan pada:

| Layar | Tombol tambah | Posisi baru |
|---|---|---|
| Ruangan | "Tambah room" | bawah daftar room |
| Ruangan → editor | "Tambah dari galeri" / "Ambil foto" | bawah daftar foto |
| Kategori ruangan | "Tambah kategori" | bawah daftar kategori |
| Kategori ruangan → editor | "Tambah fasilitas" | bawah daftar fasilitas (sudah begitu) |
| Bundling | "Tambah bundling" | bawah daftar bundling |
| F&B | "Tambah kategori F&B" | bawah daftar kategori |
| F&B | "Tambah item F&B" | bawah daftar item |
| Hari tutup | "Tambah tanggal tutup" | bawah daftar tanggal |
| Cabang | "Tambah cabang" | bawah daftar cabang |
| Pengguna | "Tambah staf" | bawah daftar akun |

Form tetap (Cabang baru, Staf baru) **menggantikan posisi tombol tambah di bawah**,
jadi setelah tombol ditekan layar tidak melompat ke atas.

### 3.3 Pesan galat koneksi dihapus

`data/admin/AdminHttp.kt`:

- `Throwable.isNetworkProblem()` mengenali `ConnectException`, `UnknownHostException`,
  `SocketTimeoutException`, `IOException`.
- `deliverAdmin` tidak lagi melaporkan kegagalan **baca (GET)** ke layar:
  - daftar tetap memakai data terakhir, tanpa kotak merah;
  - aksi tulis (simpan/hapus) tetap diberi tahu, dengan kalimat pendek
    **"Belum tersambung ke server. Coba lagi."**;
  - login/2FA tetap diberi tahu (kalau tidak, tombol masuk diam saja).
- Kalimat **"Tidak bisa terhubung ke server. Periksa koneksi internet."** dihapus dari
  seluruh aplikasi (`friendlyNetworkError`).
- `keepLoaded(previous, incoming, error)` menjaga daftar yang sudah tampil saat muat
  ulang gagal. Dipakai di 11 ViewModel: rooms, room-categories, bundles, F&B, jam
  operasional, hari tutup, cabang (lewat `?:`), pengguna, booking, tiket, transaksi,
  log aktivitas; dashboard memakai aturan yang sama secara eksplisit.
- Repository daftar (booking, room, tiket, transaksi, ringkasan dashboard) tidak lagi
  mengarang pesan "Respons server tidak valid." ketika memang tidak ada respons.

### 3.4 Menu Lainnya

- Grup **"Laporan"** → **"Laporan & transaksi"**: Laporan, **Transaksi**, Log
  aktivitas. Transaksi pindah dari grup Organisasi supaya data keuangan tidak
  bercampur dengan data organisasi.
- Bagian **Sesi** tidak lagi dua tombol lebar yang nyaris sama. Kini tiga aksi yang
  jelas berbeda:
  1. baris menu **"Keluar dari akun admin"** — subteks "Sesi di HP ini berakhir",
     memakai dialog konfirmasi;
  2. baris menu **"Keluar dari semua perangkat"** — subteks "Cabut semua sesi admin
     akun ini", memakai dialog konfirmasi;
  3. tombol outline **"Tutup panel admin"** — kembali ke sisi pelanggan tanpa keluar
     akun, didahului satu kalimat penjelas.

---

## 4. Berkas yang diubah

Baru:

- `app/app/src/main/java/com/example/ukomp/ui/admin/AdminListView.kt`
- `app/app/src/test/java/com/example/ukomp/AdminNetworkErrorTest.kt`
- `docs/ux-visual/perbaikan-lainnya-admin.md` (dokumen ini)
- `docs/ux-visual/pages/lainnya-*.png` (bukti tangkapan layar)

Diubah (lapisan data):

- `data/admin/AdminHttp.kt` — pemetaan galat jaringan + `keepLoaded`
- `data/admin/AdminBookingRepository.kt`, `AdminRoomRepository.kt`,
  `AdminTicketRepository.kt`, `AdminTransactionRepository.kt`,
  `AdminDashboardRepository.kt` — pesan "respons tidak valid" hanya bila ada respons

Diubah (ViewModel): `AdminRoomsViewModel`, `AdminRoomCategoriesViewModel`,
`AdminBundlesViewModel`, `AdminFnbViewModel`, `AdminOperatingHoursViewModel`,
`AdminClosuresViewModel`, `AdminUsersViewModel`, `AdminBookingsViewModel`,
`AdminTicketsViewModel`, `AdminTransactionsViewModel`, `AdminActivityLogsViewModel`,
`AdminDashboardViewModel` — daftar tidak dikosongkan oleh kegagalan jaringan

Diubah (UI): `AdminShell.kt`, `AdminRoomsScreen.kt`, `AdminRoomCategoriesScreen.kt`,
`AdminBundlesScreen.kt`, `AdminFnbScreen.kt`, `AdminOperatingHoursScreen.kt`,
`AdminClosuresScreen.kt`, `AdminBranchesScreen.kt`, `AdminUsersScreen.kt`,
`AdminTransactionsScreen.kt`, `AdminReportsScreen.kt`, `AdminActivityLogsScreen.kt`,
`AdminSettingsScreen.kt`

---

## 5. Verifikasi

| Cek | Hasil |
|---|---|
| `./gradlew assembleDebug` | BUILD SUCCESSFUL |
| `./gradlew testDebugUnitTest --tests com.example.ukomp.AdminNetworkErrorTest` | 6 tes lulus (kenali masalah jaringan, daftar lama dipertahankan, daftar baru dipakai, galat nyata tetap mengosongkan) |
| `./gradlew testDebugUnitTest` (seluruh suite) | lulus, kecuali `ApiFeatureTest` yang memang butuh backend + akun uji `hp-test@playbook.local` (HTTP 422/401 — sudah begitu sebelum perubahan ini) |
| APK dipasang di HP (1080×2400, density 401) | `adb install` sukses, aplikasi jalan tanpa crash |
| Menu Lainnya | `pages/lainnya-01-menu.png` — grup Operasional / Laporan & transaksi / Organisasi, **tanpa** tombol tambah |
| Ruangan | `pages/lainnya-02-ruangan.png` — satu ikon muat ulang di kanan judul, satu "← Kembali ke menu", **"+ Tambah room" di bawah daftar** |
| Editor room | `pages/lainnya-03-editor-room.png` — hanya satu tombol kembali, labelnya "← Kembali ke daftar room"; judul "Ubah DELUXE" |
| Foto room | `pages/lainnya-04-editor-foto-bawah.png` — daftar foto dulu, baru "Tambah dari galeri" / "Ambil foto", lalu "Hapus room" |
| F&B | `pages/lainnya-07-fnb.png` — "Tambah kategori F&B" di bawah daftar kategori; "Tambah item F&B" di bawah daftar item |
| Sesi | `pages/lainnya-08-sesi.png` — dua baris menu keluar (dengan chevron) + satu tombol "Tutup panel admin" yang bentuknya berbeda |
| Offline (server tidak terjangkau lewat `adb reverse --remove tcp:8000`, lalu tekan muat ulang) | `pages/lainnya-06-offline-tanpa-galat.png` — **tidak ada pesan galat apa pun**, 3 room tetap tampil |

Belum terverifikasi secara visual: layar **Pengguna** (baris "Pengguna" ada di bawah
lipatan menu dan tidak berhasil ditekan dengan koordinat adb pada percobaan ini).
Kodenya memakai komponen yang sama (`AdminAddButton` di bawah daftar) yang sudah
terbukti di layar Ruangan & F&B; build dan uji unit lulus.

Perintah mengulang verifikasi:

```bash
adb reverse tcp:8000 tcp:8000
cd app && ./gradlew assembleDebug -PBOOKPLAY_API_BASE_URL=http://localhost:8000/api/v1/
adb install -r app/build/outputs/apk/debug/app-debug.apk
# Profil → Buka panel admin → tab Lainnya
```

> Catatan: APK di `app/build/outputs/apk/debug/` hasil verifikasi ini dibangun dengan
> `-PBOOKPLAY_API_BASE_URL=http://localhost:8000/api/v1/`. Build biasa tetap memakai
> nilai di `local.properties` (ngrok) karena `-P` hanya berlaku untuk build tersebut.

---

## 6. Sisa / saran lanjutan

- Ambil tangkapan layar layar **Pengguna** (dan Cabang) untuk melengkapi bukti.
- Empat editor lain (Kategori, Bundling, F&B, Jam operasional) memakai pola yang sama
  dengan editor room; layak difoto sekali saat demo skripsi.
- Bila nanti ingin daftar tetap bisa dimuat ulang dengan tarik-ke-bawah, `SubScreen`
  bisa dibungkus `PullToRefreshBox` supaya ikon muat ulang tidak perlu diklik.
