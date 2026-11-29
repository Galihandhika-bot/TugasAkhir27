# UI/UX Audit — PlayBook

Referensi aturan: `bookplay-backend/docs/design-system.md` dan
`docs/prompts/ui-ux-overhaul-playbook.md`.

Status: `done` = sudah diperbaiki di commit ini · `next` = teridentifikasi, belum dikerjakan.

## Admin web

| # | Halaman | Masalah | Perbaikan | Status |
|---|---|---|---|---|
| 1 | `admin/auth/login.blade.php` | Form tunggal di tengah tanpa konteks produk | Split layout brand + form, label/error inline, tombol loading, copy Indonesia | done |
| 2 | `admin/dashboard.blade.php` | 7 card kembar tanpa prioritas, campur bahasa | KPI + delta vs kemarin, distribusi status room, daftar room, tabel booking dengan chip, Bahasa Indonesia, tanggal locale `id` | done |
| 3 | `layouts/admin.blade.php` | 13 menu datar, sidebar gelap, judul dobel | Sidebar terang bergrup (Ringkasan/Operasional/Katalog/Pengaturan), topbar breadcrumb + jam + keluar, konten max 1400px | done |
| 4 | `admin/rooms/index.blade.php` | Tanpa foto, status ganda, filter lepas dari tabel | Thumbnail cover + jumlah foto, filter search/status, chip status, aksi ikon | done |
| 5 | `admin/rooms/form.blade.php` | Satu kolom panjang, tanpa media | 2 kolom (Info, Harga, Media / Ketersediaan, Ringkasan, Zona berbahaya), panel foto, sticky action bar | done |
| 6 | `admin/room-categories/index.blade.php` | Tidak menampilkan harga/hitungan | Harga tabular, jumlah room/bundling/fasilitas, chip status | done |
| 7 | `admin/room-categories/form.blade.php` | Field tanpa pengelompokan | Card Identitas / Spesifikasi / Tipe & status, hint + error inline, sticky bar | done |
| 8 | `admin/room-categories/detail.blade.php` | Detail tanpa galeri foto | Seksi **Galeri foto room** (cover + jumlah foto + tautan kelola), fasilitas di kolom kanan | done |
| 9 | `admin/room-facilities/index.blade.php` | Urutan tidak terlihat, drag di tabel kedua | Nomor urut, ikon, drag-and-drop list ringkas, konfirmasi hapus | done |
| 10 | `admin/room-facilities/form.blade.php` | Tanpa pratinjau ikon | Pratinjau ikon + hint class, card tunggal | done |
| 11 | `admin/fnb/categories/index.blade.php` + form | Bahasa campur, aksi `danger` untuk nonaktifkan | Copy Indonesia, chip status, aksi nonaktif netral | done |
| 12 | `admin/fnb/items/index.blade.php` + form | Harga tidak tabular, status dobel | Harga tabular, chip Tersedia/Habis/Nonaktif, form bergrup | done |
| 13 | `admin/bundles/index.blade.php` | Isi paket tidak terlihat | Ringkasan item F&B, chip status, empty state | done |
| 14 | `admin/bundles/form.blade.php` | Header bahasa Inggris | Header `x-page-header` + copy Indonesia (struktur form & modal item dipertahankan) | done |
| 15 | `admin/operating-hours/index.blade.php` | Label Inggris, editor berantakan | Baris per hari, chip jumlah hari, jam tabular, dirty-state simpan | done |
| 16 | `admin/bookings/index.blade.php` | Filter status tidak terbaca, nominal tidak rata | Filter search/tanggal/status/pembayaran, nominal tabular, chip, highlight booking baru | done |
| 17 | `admin/bookings/show.blade.php` | Aksi tersebar, tanpa timeline | Timeline (dibuat → bayar → check-in → check-out), rincian biaya, grup aksi | done |
| 18 | `admin/check-in/index.blade.php` | Header & panel tanpa hierarki | Header standar, panel scanner/input manual disamakan, chip sesi aktif | done |
| 19 | `admin/tickets/index.blade.php` | Status sesi tidak jelas | Chip status tiket + sesi (Berjalan/Selesai/Belum masuk) | done |
| 20 | `admin/tickets/show.blade.php` | QR pihak ketiga tidak terpasang, aksi tidak jelas | Kartu kode tiket, cetak via `window.print()`, aksi check-in/out | done |
| 21 | `admin/transactions/index.blade.php` | Nominal tidak rata, aksi "Lunas" tanpa konfirmasi jelas | Nominal tabular + selisih, chip status, tombol "Tandai lunas" kecil dengan konfirmasi | done |
| 22 | `admin/transactions/show.blade.php` | Attribute HTML rusak (`text-error' :`) | Diperbaiki + rincian selisih, verifikasi pembayaran, tiket terkait | done |
| 23 | `admin/reports/index.blade.php` | Filter periode tidak jelas, chart warna acak | Stat konsisten, grafik warna brand, tabel transaksi dengan chip | done |
| 24 | `admin/reports/pdf.blade.php` | PDF tidak bisa dirender di dompdf (layout admin + `$errors`) | Dokumen cetak mandiri (HTML tabel + CSS inline), tanpa layout web | done |
| 24b | `ReportController` export | Bug lama: `Gate::authorize('export', ReportPolicy::class)` → 403, `StreamedResponse::withHeaders()` tidak ada, return type `RedirectResponse` padahal PDF | 3 bug diperbaiki; CSV & PDF kini 200 (dijaga test) | done |
| 24c | `CheckInController` auto check-out | Bug lama: closure tidak membawa `$expiresAt` → halaman check-in 500 saat ada sesi kedaluwarsa | Variabel ditambahkan + 2 test regresi | done |
| 35 | `payment/finish.blade.php` | Halaman status pembayaran masih mark-up lama (`rounded-xl`, `shadow-lg`, tanpa chip status) | Ditulis ulang: kartu token, ikon status bertint, chip Lunas/Menunggu/Gagal, Order ID `tnum`, CTA 44px + focus ring, deep link tetap | done |
| 36 | `admin/auth/login.blade.php` | Panel gelap masih memakai `text-slate-300/400` | Diganti `primary-foreground/80` dan `/70` + border `primary-foreground/15` | done |
| 37 | `admin/reports/index.blade.php` | Warna grafik hex hardcoded; grafik kosong tanpa pesan | Warna diambil dari token saat runtime; tiga kartu punya empty state ("Belum ada pendapatan", "Room belum terpakai", "Belum ada penjualan F&B") | done |
| 38 | `admin/check-in/index.blade.php` | 41 nilai hex tersebar di CSS scanner | Semua warna dipusatkan di blok `--scan-*` (memakai token + `color-mix`), tidak ada hex tersisa | done |
| 39 | `components/app-button.blade.php` | Ukuran/varian belum ikut skala baru | sm 32px / md 36px / lg 44px, radius 6px, tanpa colored shadow, varian `brand` & `info` ditambah, focus ring `ring-brand` | done |
| 40 | Alur lupa sandi pelanggan (app) | Belum ada sama sekali | `POST /auth/forgot-password` + `/auth/reset-password` (kode OTP 6 digit, 10 menit, maks 3 percobaan, semua token lama dicabut), dialog 2 langkah di layar Masuk, 6 test | done |
| 41 | Banner sinkronisasi Android | Teks "Menyinkronkan…" menabrak jam/ikon status bar (edge-to-edge tanpa inset) | Banner memakai `windowInsetsPadding(WindowInsets.statusBars)`; CTA Ringkasan memakai `WindowInsets.navigationBars` | done |
| 42 | Ringkasan Android | Tombol "Buat booking & bayar" berada di dalam area scroll, jadi baru terlihat setelah menggulir sampai bawah | Area isi dibuat `weight(1f)` yang scroll, bar total + CTA dikeluarkan sehingga selalu terlihat | done |
| 43 | Pesan API berbahasa Inggris | Login gagal menampilkan "The provided credentials are incorrect." | Middleware `SetApiLocale` + `lang/id/validation.php` + `lang/id/auth.php`; 17 pesan controller diterjemahkan; 3 test menjaga | done |
| 44 | Format tanggal Android | Kartu transaksi menampilkan `2026-11-28` | Helper `tanggalId()` → `28 Nov 2026` pada kartu transaksi, rincian, dan tiket | done |
| 45 | URL foto room di aplikasi | API mengirim URL absolut berbasis `APP_URL` (mis. `10.129.76.50`), sehingga foto tidak termuat di HP yang memakai host lain | API kini mengirim path relatif (`/storage/...`) + `absolute_url` sebagai cadangan; aplikasi menyelesaikan path ke base URL API (`RoomImageCache.absolute()`) | done |
| 46 | Foto room asli | Room hanya punya placeholder hasil GD | `RoomPhotoFromFilesSeeder` memasang `regular.jpg`, `deluxe.jpg`, `vvip.webp` (dari `database/seeders/photos/`) sebagai cover tiap tipe room; terverifikasi tampil di pemilih room dan layar detail | done |
| 47 | Halaman masuk admin | Panel kiri berisi teks pemasaran (headline besar + 3 chip fitur) — pola generik dan memecah layar; fokus input memakai ring coral sehingga terbaca seperti galat; tidak ada tombol lihat sandi | Satu kolom yang mengalir ke bawah (maks 440px) berisi formulir saja: error inline + alert ringkas, label sebaris dengan "Lupa sandi?", tombol lihat sandi, catatan akses staf, footer. Snapshot "Hari ini" dihapus atas permintaan (tidak ada data operasional sebelum masuk). Pada layar tinggi kolom ditengahkan, pada layar pendek halaman menggulir; aturan fokus dipisah: coral untuk aksi, navy untuk input | done |
| 48 | Lupa sandi di aplikasi | Kode OTP salah tetap dianggap sukses: dialog langsung tertutup seolah sandi sudah berubah, dan pesan galat tidak muncul | ViewModel memeriksa `data == null` sebelum melaporkan sukses; dialog menampilkan kotak galat bertitle **"Ganti kata sandi gagal"** dengan pesan server ("Kode OTP salah. Kata sandi belum diubah. Sisa percobaan: N."); pesan backend untuk reset diperjelas (salah/kedaluwarsa/terlalu banyak percobaan); 2 assertion baru di test | done |
| 49 | Berhasil ganti kata sandi di aplikasi | Dialog langsung tertutup tanpa konfirmasi; respons sukses server tidak punya `data` sehingga aplikasi sempat membacanya sebagai gagal | Respons `reset-password` menyertakan `data`; setelah sukses muncul dialog ringkas: centang hijau kecil sebaris judul **"Kata sandi diperbarui"**, satu kalimat arahan, dua baris info (**Akun** = email tersamarkan, **Sesi lain** = dikeluarkan), dan satu tombol navy "Kembali ke masuk" — tanpa ikon besar di tengah, tanpa tombol hijau penuh lebar | done |
| 50 | Tiket bisa dipakai check-in dua kali | Tiket yang sudah discan tetap muncul di daftar tiket admin dan di tab Tiket aplikasi, jadi admin bisa memindai QR yang sama berulang | Daftar `Tiket` admin default hanya menampilkan tahap `Siap check-in` (filter tahap: siap / sedang bermain / selesai / semua). Tab Tiket aplikasi menyembunyikan tiket yang `checked_in_at` sudah terisi dan menampilkan status **"Tiket sudah dipakai"**. Data check-in diambil dari tabel `tickets` lokal (bukan hanya cache booking) | done |
| 51 | Halaman check-in terasa seperti template | Hasil scan menutupi seluruh kamera dengan centang hijau besar + tombol hijau, kartu input manual penuh ruang kosong | Hasil scan jadi strip ringkas di bawah kamera (centang 14dp, "Check-in berhasil", detail booking, tautan "Scan berikutnya"). Kartu input manual diisi panduan 3 langkah + daftar **Menunggu check-in** yang bisa diklik untuk mencari, dan kedua kartu rata bawah | done |
| 52 | Check-out menampilkan layar hitam JSON | Tombol Check-out adalah form biasa, tetapi endpoint membalas JSON mentah sehingga browser pindah ke halaman hitam `{"success":true,...}` | `TicketController::checkOut` membalas redirect + flash untuk form biasa dan tetap JSON untuk pemanggil `fetch`/`Accept: application/json`. Pesan sukses/gagal tampil sebagai toast di halaman check-in | done |
| 53 | Halaman hasil pembayaran | Bergaya kartu "success template" (ikon centang besar di lingkaran, kartu mengambang) dan tidak memuat data transaksi karena hanya menerima `order_id` | Didesain ulang seperti struk: label kecil STATUS PEMBAYARAN, nominal besar, baris Status/Ruangan/Jadwal/Kode booking dengan garis pemisah, CTA navy 44px. Nominal & jadwal diambil dari transaksi yang cocok lewat `midtrans_order_id` (tanpa mengubah alur pembayaran); bila order tidak ditemukan, halaman tetap tampil tanpa nominal | done |
| 54 | Detail paket bundling di aplikasi | Daftar paket hanya menampilkan nama dan deskripsi singkat; isi paket tidak terlihat dan semua menu F&B ditampilkan menumpuk di halaman detail | Halaman `paket/{id}` ringkas: nama + harga + durasi, **Isi paket** berupa baris berdivider (nama × jumlah dari `bundle_fnb_items`), pemilih tanggal, **pemilih jam mulai** memakai dialog jam bundar (`TimePickerDialog`) yang sama seperti booking room biasa, dengan batas `s/d HH:mm` agar durasi paket tetap selesai sebelum tutup, lalu bagian **Makanan & minuman** dengan tombol "Tambah F&B". Menu tidak tampil semua: pilihan dibuka lewat panel selebar layar dengan tab kategori (Makanan/Minuman/Snack), daftar bisa di-scroll dengan tinggi tetap (tombol Selesai tidak menimpa baris), stepper netral, dan total tambahan. Item terpilih diringkas di halaman (mis. `2× Nasi Goreng — Rp30.000`) + tautan "Ubah pilihan F&B" | done |
| 55 | Booking paket bundling | Paket diperlakukan sebagai tambahan: customer tetap memilih room & jam, dan harga menagih sewa room lagi | Mode paket: aplikasi mengirim `bundle_id` + `booking_date` (+ F&B) tanpa room/jam. Server memilih room sesuai tipe paket, memakai jam mulai pilihan customer, durasi = durasi paket, total = harga paket + F&B (tanpa sewa room). Ringkasan menampilkan baris Paket / Termasuk / F&B tambahan. Error 422 bila semua room tipe tersebut penuh | done |
| 56 | Rincian pesanan di aplikasi | Hanya menampilkan baris "Booking ruangan" dan F&B diringkas dari teks cache, sehingga item F&B yang dipesan tidak terlihat walau totalnya ikut dihitung | Item F&B dari server disimpan di cache lokal (`bookings.itemsJson`, migrasi Room 7→8) lalu ditampilkan per baris: `Es Teh × 1 · Rp4.000`, `Mix Plater × 1 · Rp20.000`, plus `Total F&B`. Baris sewa room disembunyikan untuk booking paket karena sudah termasuk harga paket | done |
| 57 | Pesan hasil reschedule | "Jadwal booking berhasil diperbarui." disimpan di state global sehingga muncul di dialog semua tiket, berulang setiap dialog dibuka | Pesan kini lokal per dialog (`remember(booking.id)`), hanya diisi lewat callback `rescheduleBooking(..., done)` setelah server sukses, dan hilang saat dialog ditutup — jadi tampil sekali, hanya pada tiket yang benar-benar di-reschedule | done |
| 58 | Email transaksional | Tiga template bergaya berbeda, tanpa preheader/versi teks, subjek generik ("Kode Verifikasi PlayBook", "Invoice Booking …") | Satu layout email `emails/layouts/base` (header brand, preheader tersembunyi, footer bantuan): OTP menampilkan blok kode besar + catatan keamanan, invoice menampilkan status lunas, jadwal bermain, rincian biaya dan total, reset admin punya CTA navy + tautan cadangan. Semua punya versi teks biasa; subjek menyebut kode OTP / kode booking (`Invoice BK-… · PlayBook`) | done |
| 59 | Jendela waktu check-in | Tiket bisa discan kapan saja, termasuk berjam-jam sebelum jam main | Check-in baru dibuka **30 menit sebelum jam mulai** (`config/booking.php`, bisa diubah lewat `BOOKING_CHECK_IN_LEAD_MINUTES`). Server menolak dengan pesan "Check-in dibuka 30 menit sebelum jam mulai, yaitu HH:mm", lookup manual menandai `check_in_too_early` sehingga tombol berubah jadi "Dibuka HH:mm" dan alasan tampil di kartu hasil | done |
| 25 | `admin/users/index.blade.php` | Tanpa avatar/role chip | Avatar inisial, role & status chip, aksi cepat | done |
| 26 | `admin/users/show.blade.php` | Riwayat tidak tampil | Profil + riwayat booking dengan chip | done |
| 27 | `components/*` | Tombol/min varian | Komponen baru: `page-header`, `card`, `stat`, `badge`, `field`, `empty-state` + ikon tambahan | done |
| 28 | `welcome.blade.php` | Halaman default tanpa konteks | Landing ringkas: brand, value props, CTA admin/app | done |
| 29 | `errors/403.blade.php` | Teks polos tanpa style | Halaman 403 dengan token desain | done |
| 30 | `payment/finish.blade.php` | Sudah sesuai (hanya tuning) | Radius/shadow disamakan | done |
| 31 | `emails/*`, `pdf/booking-receipt.blade.php` | Warna brand belum seragam | Email & invoice memakai navy `#102A43` + coral `#FF725E`, tetap tabel-based | done |
| 32 | Alur lupa sandi | Tidak ada route reset | Route + 2 halaman + email reset (khusus admin aktif, throttle 6/menit, token 60 menit), diuji | done |
| 33 | `admin/bundles/form.blade.php` | Kelas lama + label Inggris | Card Info/Tipe room, label Indonesia, sticky action bar, komponen F&B tetap | done |
| 34 | `admin/check-in/index.blade.php` | CSS scanner memakai hex lama | Palet scanner diselaraskan ke token (navy, success, danger) | done |

## Aplikasi Android

| # | Layar | Masalah | Perbaikan | Status |
|---|---|---|---|---|
| 1 | `MainActivity` NavHost | Detail room hanya dialog, tanpa foto | Route baru `room/{id}` → `RoomDetailScreen` (carousel foto, spesifikasi, fasilitas, CTA sticky) | done |
| 2 | `ui/components/RoomMedia.kt` | Belum ada pemuat gambar | `RemoteRoomImage`, `RoomPhotoGallery` (pager + dot), `RoomThumbnail`, cache memori | done |
| 3 | `ApiModels` | `RoomItem` tanpa foto | `RoomPhotoItem` + `photos`/`cover_url` (default kosong, aman untuk data lama) | done |
| 4 | Room picker di Booking | Hanya teks + radio | Thumbnail cover per room, tombol Detail membuka layar penuh | done |
| 5 | `ui/theme` | Radius/shadow tidak seragam | Shapes 6/10/16/20dp, headline letter-spacing, dark mode CTA jadi coral | done |
| 6 | Auth / OTP | Dua form besar, error tidak inline | Segment Masuk/Daftar, error inline, validasi tombol, OTP besar + countdown | done |
| 7 | Beranda | Hero besar, kartu aksi 150dp | Hero ringkas, 3 aksi 84dp, kartu booking dengan foto + chip status | done |
| 8 | Ringkasan / pembayaran / transaksi / tiket / profil | Belum diseragamkan | Card + sticky CTA + StatusChip + EmptyStateCard + ErrorCard | done |
| 9 | Booking list / tiket | Belum menampilkan foto room | `photos`/`cover_url` kini ikut di payload booking; thumbnail dipakai di beranda & pemilih room | done |
| 10 | State global | Spinner penuh layar, error tanpa aksi | `LoadingRow`, `ErrorCard` + "Coba lagi", banner sinkronisasi hanya saat bermasalah | done |

## Catatan teknis

- **Fitur foto room (end-to-end):** tabel `room_photos`, model `RoomPhoto` (hapus file saat record dihapus),
  unggah multi-file + cover + urutan + hapus di admin, `photos` & `cover_url` di API rooms/available,
  layar detail room Android. Batas 8 foto/room, 4 MB/file, JPG/PNG/WEBP.
- **URL gambar admin memakai path relatif** `/storage/...` supaya tetap tampil di host/port apa pun;
  API mengirim URL absolut untuk aplikasi. `php artisan storage:link` wajib dijalankan sekali per mesin/server.
- **Payload booking** kini membawa `room.photos` + `cover_url`, dan idempotency memakai satu jalur serialisasi
  (`bookingPayload()`) sehingga replay identik dengan respons pertama.
- **Seeder demo foto:** `php artisan db:seed --class=RoomPhotoDemoSeeder` (membuat 3 foto per room yang belum punya foto).
- **Upload saat create:** form tambah room punya dropzone `photos[]`; file disimpan bersama room.
- **Batas foto & kompresi** diatur di `config/room_photos.php` (8 foto, 4 MB, resize 1600px, JPEG q82).
- **Test:** 169 test hijau — termasuk 5 test foto room, 3 test reset kata sandi, smoke test 30 halaman admin,
  test export CSV/PDF, 2 test auto check-out, 6 test atur ulang sandi pelanggan, dan 3 test pesan berbahasa Indonesia. Kegagalan lama `BookingRescheduleTest::idempotency`
  sudah diperbaiki (akar masalah: event broadcast memuat relasi `user` setelah payload idempotency disimpan).
