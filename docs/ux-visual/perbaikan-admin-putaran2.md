# Perbaikan Admin Mobile — putaran 2 (foto, F&B, cabang, hari tutup, scan, jam operasional)

Tanggal: 8 Desember 2026
Lingkup: `app/` (Kotlin) + `bookplay-backend/` (Laravel API) + 1 perbaikan konfigurasi server.
Status: **selesai dan diuji di HP** (1080×2400, Android).

---

## 1. Foto ruangan tidak konsisten / sering tidak muncul

### Penyebab (bukan di aplikasi)

`bookplay-backend/public/storage` adalah **symlink mati** yang menunjuk
`C:\ukomp\bookplay-backend\storage\app\public`, padahal proyek ada di
`C:\TA27\bookplay-backend`. Akibatnya **semua** URL `/storage/rooms/...` menjawab
**404**:

```
GET /storage/rooms/12/deluxe-20261128121832.jpg → 404 (text/html)
```

File aslinya ada di `storage/app/public/rooms/12/...`, jadi masalahnya murni
symlink, bukan unggahan atau path di database.

### Perbaikan

1. **Server (akar masalah)**
   ```bash
   rm bookplay-backend/public/storage
   cd bookplay-backend && php artisan storage:link
   ```
   Sekarang `public/storage -> C:\TA27\...\storage\app\public` dan URL foto menjawab
   `200 image/jpeg` (82.719 byte untuk foto DELUXE).

2. **Aplikasi — pemuat gambar dibuat tahan** (`ui/components/RoomMedia.kt`)
   - decode **downsample** (`inSampleSize`) sesuai pemakaian: thumbnail 320px,
     galeri 1080px. Sebelumnya foto 3–5 MP di-decode penuh hanya untuk thumbnail
     56dp (lambat + rawan kehabisan memori).
   - cache memori memakai **LruCache** 1/8 memori aplikasi (dulu `ConcurrentHashMap`
     tanpa batas, sehingga bisa menahan semua foto besar).
   - cache disk tidak menyimpan respons non-2xx (dulu `inputStream` pada 404 tetap
     dibaca → halaman HTML galat bisa tersimpan sebagai "foto").
   - **3 percobaan** dengan jeda bertahap (400/800 ms), bukan 2.
   - `RoomImageCache.refresh()` + `revision`: menekan ikon muat ulang di layar
     Ruangan memicu semua foto yang sempat gagal untuk dicoba lagi, tanpa perlu
     menutup layar.
   - komponen baru `LocalRoomImage(uri)` untuk pratinjau foto lokal (belum diunggah).

### Bukti
`docs/ux-visual/pages/fix-01-ruangan-foto.png` — ketiga kartu room menampilkan
thumbnail foto interior asli (DELUXE hijau, REGULAR gelap-biru, VVIP hangat),
bukan ikon placeholder.

---

## 2. Tidak ada tambah foto saat membuat room baru

Dulu bagian foto hanya dirender saat `room.id != 0`, jadi room baru tidak bisa
diberi foto sama sekali.

- `AdminRoomsUiState.pendingPhotos: List<Uri>` menampung foto yang dipilih sebelum
  room punya id.
- `uploadPhotos()` pada room baru **menambah antrean** (bukan error "Simpan room
  dulu…"); `removePendingPhoto(uri)` membatalkan satu foto.
- `save()` untuk room baru: `POST /admin/rooms` → bila sukses dan ada antrean,
  langsung `POST /admin/rooms/{id}/photos`, lalu pesan
  "Room disimpan. N foto diunggah.".
- Layar editor menampilkan bagian **Foto room** untuk room baru: daftar pratinjau
  lokal + "Hapus", teks "Foto yang dipilih akan diunggah otomatis setelah room
  disimpan. Maksimal 8 foto.", lalu tombol "Tambah dari galeri" / "Ambil foto"
  (tetap di bawah daftar).

### Bukti
`docs/ux-visual/pages/fix-02-room-baru-foto.png` — form "Room baru" menampilkan
seksi Foto room + dua tombol unggah walau room belum disimpan.

---

## 3. Tombol tambah kategori & item F&B berdekatan

`AdminFnbScreen.kt`: "Tambah kategori F&B" tetap **di bawah daftar kategori**;
"Tambah item F&B" dipindah dari bawah daftar item ke **tepat di bawah judul
"Item F&B"**. Hasilnya dua tombol tambah tampil berurutan sebagai satu pasangan,
dan filter/daftar item ada di bawahnya.

### Bukti
`docs/ux-visual/pages/fix-03-fnb.png` — urutan: kategori → **+ Tambah kategori F&B**
→ judul "Item F&B" → **+ Tambah item F&B** → chip filter → daftar item.

---

## 4. Menu tambah cabang dihapus

Cabang hanya dibuat lewat seeder/hard code, jadi tombol "+ Tambah cabang" dihapus
dari `AdminBranchesScreen` (dan `onNew` dilepas dari `AdminShell`). Sebagai gantinya
ada keterangan: "Cabang baru dikelola lewat data awal aplikasi (hard code), bukan
dari menu ini. Di sini Anda bisa mengubah data, menjadikan cabang aktif, atau
menonaktifkannya." Subteks menu diubah menjadi "Ubah, aktifkan, nonaktifkan".
Fungsi ubah/aktifkan/nonaktifkan tetap ada.

---

## 5. Hari tutup dipilih per **cabang**, bukan per room

### Backend (`bookplay-backend`)

- `StoreClosureRequest` menerima `branch_id` (0 = semua cabang, kosong = cabang aktif).
- `AdminController::storeClosure` menulis satu baris `closures` per cabang tujuan,
  melewati cabang yang tanggalnya sudah tutup, dan mengembalikan
  `created_count` / `skipped_count` + pesan ("… untuk 2 cabang",
  "… 1 cabang dilewati karena tanggalnya sudah tutup.").
- `closureBranchIds()`: super admin boleh `0` (semua) atau id cabang mana pun;
  admin cabang hanya cabangnya sendiri (selain itu `422`).
- Endpoint pelanggan baru: `GET /api/v1/closures?branch_id=` (sanctum) →
  penutupan tingkat cabang mulai hari ini (maks 10), dipakai Beranda.

Contoh respons nyata (admin cabang, `branch_id: 0`):
```json
{"data":{"id":4,"date":"2026-12-25","reason":"Libur Natal","room_id":null,
 "branch_id":1,"branch_name":"PlayBook Gedangan"},
 "created_count":1,"skipped_count":0,"message":"Tanggal tutup ditambahkan."}
```

### Aplikasi

- `AdminClosureRequest` mengirim `branch_id`; `room_id` selalu `null`.
- Form "Berlaku untuk" memakai **chip**, bukan radio room:
  super admin melihat **"Semua cabang" + nama tiap cabang aktif** (mis. PlayBook
  Gedangan, PlayBook Sedati); admin cabang melihat satu chip **"Cabang aktif"**.
  Daftar cabang hanya diminta saat super admin membuka layar (`loadBranches()`).
- Daftar menampilkan **nama cabang + alasan** (`scopeLabel`), bukan "Seluruh cabang".

### Bukti
`docs/ux-visual/pages/fix-06-hari-tutup.png` (daftar: 25-12-2026 · PlayBook Gedangan
· Libur Natal) dan `fix-07-hari-tutup-form.png` (chip "Cabang aktif" + penjelasan).

---

## 6. Tanggal tutup langsung muncul di Beranda pelanggan

- API pelanggan `GET /closures` (lihat bagian 5) mengembalikan penutupan mendatang
  untuk cabang aktif.
- `UiState.closures` diisi pada `refreshServerData()` (kegagalan memuatnya tidak
  menggagalkan seluruh Beranda).
- `HomeScreen` menampilkan kartu **"Tanggal tutup"**: tanggal (mis. "25 Des 2026"),
  alasan, dan catatan "Booking pada tanggal ini ditolak. Pilih tanggal lain."
- Route `beranda` memanggil `refreshServerData()` saat layar dibuka, jadi hari libur
  yang baru ditambahkan admin **langsung terlihat** tanpa tarik-untuk-muat-ulang.
- Saat ganti cabang, `closures` dikosongkan lalu dimuat ulang.

### Bukti
`docs/ux-visual/pages/fix-18-beranda-pelanggan.png` — Beranda pelanggan menampilkan
"Tanggal tutup · 25 Des 2026 · Libur Natal · Booking pada tanggal ini ditolak."

---

## 7. Scan: "Stop" menampilkan frame terakhir, bukan layar kosong

Penyebab: cuplikan hanya diambil di `onDispose` (`previewView.bitmap`), dan pada
saat itu surface kamera sudah dilepas sehingga sering menghasilkan `null` → kotak
hitam.

Perbaikan (`QrScanCamera.kt` + `AdminScanScreen.kt`):
- cuplikan diambil **berkala tiap 1,2 detik** selama kamera hidup, bukan hanya saat
  dilepas;
- saat kamera mati, bingkai terakhir digambar dengan lapisan gelap 45% dan label
  **"Cuplikan terakhir · kamera berhenti"**;
- placeholder "Kamera belum aktif" hanya tampil bila **belum ada** cuplikan
  (`AdminScanUiState.lastFrameVisible` lewat callback `onFrame`).

### Bukti
`docs/ux-visual/pages/fix-12-scan-stop2.png` — setelah Stop, pratinjau tetap
menampilkan suasana ruangan (kabel, dinding) dengan label "Cuplikan terakhir ·
kamera berhenti" dan tombol "Mulai kamera".

---

## 8. Jam operasional tidak membingungkan

- **Daftar**: tiap hari = nama hari + jam ("00:00 – 23:00") atau status ("Tutup" /
  "Belum diatur") + keterangan "Booking tidak tersedia" + chevron. Teks ganda
  ("Tutup · booking ditolak" di kiri dan "Tutup" di kanan) dihapus; teks kanan dulu
  terlihat seperti tombol.
- **Petunjuk** di atas: "Jam inilah yang boleh dipesan pelanggan. Ketuk satu hari
  untuk mengubah jam buka/tutupnya."
- **Legenda** di bawah daftar menjelaskan bedanya "Tutup" dan "Belum diatur".
- **Editor**: status dipilih lewat chip **"Buka" / "Tutup / libur"** (bukan saklar
  "Buka pada hari ini"), field berlabel **"Jam buka"** dan **"Jam tutup"** dengan
  placeholder 10:00 / 22:00, teks bantuan berbeda untuk tiap status, dan tombol
  simpan berlabel **"Simpan jam Minggu"** (nama hari ikut).
- Kembali dari editor berlabel "← Kembali ke daftar hari".

### Bukti
`docs/ux-visual/pages/fix-04-jam-list.png` dan `fix-05-jam-editor.png`.

---

## 9. Verifikasi

| Cek | Hasil |
|---|---|
| `GET /storage/rooms/12/…jpg` | 200 `image/jpeg` 82.719 byte (sebelumnya 404) |
| `./gradlew assembleDebug` | BUILD SUCCESSFUL |
| `./gradlew testDebugUnitTest` (AdminNetworkErrorTest, AppFormatTest) | lulus |
| `php artisan test` (backend, 409 tes) | **409 passed** (1.974 assertion) |
| Uji HP: foto ruangan | 3 thumbnail foto asli tampil |
| Uji HP: room baru | seksi Foto room + tombol unggah tersedia |
| Uji HP: F&B | dua tombol tambah berurutan sesuai permintaan |
| Uji HP: hari tutup | daftar menampilkan cabang; form memakai chip cabang |
| Uji HP: Beranda pelanggan | kartu "Tanggal tutup 25 Des 2026 · Libur Natal" tampil |
| Uji HP: scan stop | bingkai terakhir tampil + label "Cuplikan terakhir" |
| Uji HP: jam operasional | daftar & editor sesuai rancangan |

Catatan uji: akun yang tersedia di perangkat adalah **admin cabang**, jadi tampilan
chip **"Semua cabang" + nama tiap cabang** (khusus super admin) belum difoto; jalur
kodenya sama dan backend sudah diuji lewat `branch_id` 0.

Bukti gambar: `docs/ux-visual/pages/fix-*.png`.

---

## 10. Berkas yang diubah

Backend:
- `routes/api.php` (route `/closures` pelanggan)
- `app/Http/Controllers/Api/PlayBookController.php` (`closures()`)
- `app/Http/Controllers/Api/AdminController.php` (`storeClosure`, `closureBranchIds`)
- `app/Http/Requests/Admin/StoreClosureRequest.php` (`branch_id`)
- `public/storage` (symlink diperbaiki lewat `php artisan storage:link`)

Android:
- `ui/components/RoomMedia.kt` (loader + `LocalRoomImage` + revisi cache)
- `ui/admin/AdminRoomsViewModel.kt`, `AdminRoomsScreen.kt` (foto room baru)
- `ui/admin/AdminFnbScreen.kt` (posisi tombol item)
- `ui/admin/AdminBranchesScreen.kt`, `AdminShell.kt` (hapus tambah cabang)
- `ui/admin/AdminClosuresViewModel.kt`, `AdminClosuresScreen.kt` (per cabang)
- `ui/admin/QrScanCamera.kt`, `AdminScanScreen.kt`, `AdminScanViewModel.kt`
  (frame terakhir)
- `ui/admin/AdminOperatingHoursScreen.kt` (UX jam operasional)
- `data/admin/AdminModels.kt`, `AdminClosureRepository.kt` (`branch_id`, daftar cabang)
- `data/model/ApiModels.kt`, `data/BookPlayService.kt`, `data/BookPlayRepository.kt`
  (`ClosureNotice`, endpoint `/closures`)
- `BookPlayModels.kt`, `BookPlayViewModel.kt`, `CustomerHome.kt`, `MainActivity.kt`
  (kartu "Tanggal tutup" + muat ulang Beranda)

---

## 11. Sisa / saran

- Data uji: satu baris `closures` untuk **25 Desember 2026 (Libur Natal)** di cabang
  Gedangan. Hapus dari layar Hari tutup bila tidak dipakai saat demo.
- Bila backend dipindah folder lain, jalankan `php artisan storage:link` lagi —
  symlink menyimpan path absolut dan tidak ikut berpindah.
- Uji dengan akun **super admin** untuk memotret chip "Semua cabang / Gedangan /
  Sedati" saat menyiapkan bukti skripsi.

---

## 12. Susulan: urutan tingkatan room & grup Organisasi

### 12.1 Ruangan diurutkan menurut tingkatan

Daftar Ruangan sebelumnya mengikuti urutan pembuatan dari server, sehingga DELUXE
muncul sebelum REGULAR. Sekarang daftar diurutkan naik berdasarkan harga per jam di
`AdminRoomsScreen` (REGULAR → DELUXE → VVIP), jadi terbaca sebagai tangga kelas room.

Bukti: `docs/ux-visual/pages/fix2-01-ruangan-urut.png` — REGULAR Rp11.000, DELUXE
Rp19.000, VVIP Rp37.000.

### 12.2 Menu Cabang dihapus dari grup Organisasi

Karena cabang hanya dibuat lewat hard code, baris **Cabang** (beserta layarnya)
dihapus dari menu Lainnya. Grup **Organisasi** kini hanya berisi **Pengguna** untuk
admin cabang.

Catatan untuk super admin: baris **Cabang aktif** (pemilih cabang) dan
**Pengaturan aplikasi** tetap dipertahankan karena keduanya dipakai sehari-hari —
mis. petunjuk di tab Scan menyuruh memilih cabang di menu Lainnya. Yang dihapus
adalah **pengelolaan cabang** (ubah data/nonaktifkan), bukan pemilih cabang.

Berkas: `ui/admin/AdminShell.kt` (baris menu + state `showBranches` dihapus),
`ui/admin/AdminBranchesScreen.kt` dihapus. `AdminBranchesViewModel` tetap ada untuk
pemilih cabang dan verifikasi ulang (kata sandi + 2FA).

Bukti: `docs/ux-visual/pages/fix2-02-organisasi.png` — Organisasi hanya "Pengguna",
tanpa baris Cabang.
