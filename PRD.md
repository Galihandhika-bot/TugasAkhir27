# Product Requirements Document (PRD)

## BookPlay

### Versi dokumen: 2.0
### Status: MVP terintegrasi (Android + Laravel + Admin Web + Midtrans)
### Tanggal pembaruan: 2026-11-23

## Daftar Isi

1. [Product Overview](#product-overview)
2. [Product Goals](#product-goals)
3. [Target Users](#target-users)
4. [Technology Stack](#technology-stack)
5. [Mobile Application Requirements](#mobile-application-requirements)
6. [Admin Web Requirements](#admin-web-requirements)
7. [Main User Flow](#main-user-flow)
8. [Payment Requirements](#payment-requirements)
9. [Business Rules](#business-rules)
10. [Non-Functional Requirements](#non-functional-requirements)
11. [Development Roadmap](#development-roadmap)
12. [Acceptance Criteria](#acceptance-criteria)
13. [Future Development](#future-development)

## Product Overview

### Nama produk
BookPlay

### Deskripsi aplikasi
BookPlay adalah platform layanan booking ruang PlayStation yang dirancang untuk memudahkan pelanggan dalam memesan ruangan, menambahkan F&B, dan melakukan pembayaran secara cepat dan terstruktur. Aplikasi ini mencakup kebutuhan pelanggan dari proses pencarian ruang, pemilihan waktu, hingga aktivasi tiket digital, serta kebutuhan operasional admin dalam mengelola booking, transaksi, ruangan, dan pelanggan.

### Latar belakang pengembangan
Project BookPlay dikembangkan sebagai solusi untuk kebutuhan bisnis usaha PlayStation yang membutuhkan sistem booking yang lebih teratur dibandingkan proses manual. Dalam praktik umum, proses pemesanan sering kali dilakukan secara konvensional, sehingga rentan terhadap tumpang tindih jadwal, kesalahan pencatatan, keterlambatan pembayaran, dan sulitnya pengelolaan operasional. BookPlay hadir untuk menggabungkan kebutuhan pelanggan dan operasional dalam satu ekosistem digital.

### Permasalahan yang ingin diselesaikan
- Booking ruangan sering kali belum terintegrasi dengan sistem jadwal yang jelas.
- Pelanggan sulit mengetahui ketersediaan ruangan dan jam operasional secara real-time.
- Proses pemesanan makanan dan minuman masih terpisah dari proses booking.
- Pembayaran belum terintegrasi secara otomatis dengan status transaksi dan tiket.
- Admin sulit memantau operasional booking, ruangan, transaksi, dan pelanggan dalam satu sistem.
- Proses monitoring dan laporan masih bersifat manual dan tidak konsisten.

### Solusi yang ditawarkan
BookPlay menawarkan kanal digital yang menghubungkan pelanggan, admin, dan operator dalam satu alur kerja:
- pelanggan dapat memilih ruangan, tanggal, jam, durasi, dan paket F&B dalam satu proses booking;
- admin dapat memantau jadwal, ruangan, transaksi, dan pelanggan melalui dashboard web;
- sistem menyiapkan alur pembayaran, tiket aktif, dan status transaksi yang dapat dipantau;
- aplikasi dibangun dengan backend Laravel, database MySQL, API REST, dan integrasi payment gateway Midtrans.

### Tujuan pengembangan
Tujuan utama BookPlay adalah menciptakan ekosistem booking PlayStation yang lebih rapi, lebih cepat, dan lebih transparan. Secara khusus, project ini bertujuan untuk:
- mempermudah pelanggan melakukan booking ruangan dengan alur yang sederhana;
- menampilkan informasi jadwal dan ketersediaan ruangan secara terstruktur;
- mempermudah pemesanan makanan dan minuman dalam satu transaksi;
- menyediakan prosedur pembayaran yang jelas dan terverifikasi;
- mendukung admin dalam mengelola operasional secara lebih efisien;
- mengintegrasikan aplikasi mobile dan web admin melalui backend.

### Kondisi project saat ini
Berdasarkan analisis struktur project terbaru, BookPlay sudah berada pada tahap MVP terintegrasi, bukan lagi prototipe UI lokal. Saat ini:
- aplikasi mobile Android sudah terhubung ke backend Laravel melalui Retrofit/OkHttp;
- autentikasi mobile sudah mendukung email/password, OTP email, Google login, dan token Sanctum;
- backend Laravel sudah memiliki API `/api/v1`, database MySQL, Sanctum, OTP, katalog, booking, transaksi, tiket, dan Midtrans;
- integrasi pembayaran Midtrans Snap, webhook, dan status transaksi sudah berjalan;
- web admin sudah terhubung ke data database nyata untuk dashboard, room, room category, facility, F&B, bundle, operating hours, booking, dan user;
- aplikasi sudah memiliki offline cache dan queue sinkronisasi untuk booking, pembatalan, dan perubahan profil;
- integrasi pembayaran Midtrans Snap, webhook, dan status transaksi sudah berjalan;
- invoice/receipt pembayaran (email + PDF) sudah diterapkan (webhook, admin updatePayment, admin resend);
- halaman admin check-in sudah tersedia (scanner QR manual + daftar ruangan sedang berjalan);
- beberapa fitur operasional lanjutan masih belum tersedia, seperti role operator, tiket QR, laporan, notifikasi push, refund, reschedule, dan audit log.

## Product Goals

Goal utama BookPlay adalah menyediakan sistem booking PlayStation yang terstandarisasi dan mudah digunakan, baik bagi pelanggan maupun pengelola operasional. Tujuan yang dijelaskan dalam project adalah sebagai berikut:

- Mempermudah pelanggan melakukan booking PlayStation secara cepat dan terstruktur.
- Menampilkan informasi serta ketersediaan ruangan dengan jelas sebelum pemesanan.
- Mempermudah proses pemesanan makanan dan minuman dalam satu transaksi.
- Menyediakan mekanisme pembayaran dan tiket digital yang dapat dipantau statusnya.
- Mempermudah admin mengelola seluruh operasional mulai dari jadwal, ruangan, transaksi, hingga pelanggan.
- Mengintegrasikan aplikasi mobile dan web admin melalui backend agar data dapat terhubung secara konsisten.

## Target Users

### 1. Customer
Customer adalah pengguna aplikasi mobile BookPlay. Mereka biasanya ingin melakukan booking ruangan secara cepat tanpa harus datang langsung atau menanyakan jadwal secara manual. Customer membutuhkan pengalaman yang mudah dipahami dan cepat dalam memilih ruangan, waktu, paket, dan metode pembayaran.

### 2. Admin
Admin adalah pengguna yang mengelola seluruh sistem. Mereka bertanggung jawab terhadap pengaturan operasional, visibilitas booking, transaksi, pelanggan, dan laporan. Admin perlu melihat kondisi keseluruhan bisnis dari dashboard web agar dapat mengambil keputusan dengan cepat.

### 3. Operator
Operator adalah petugas operasional yang berinteraksi langsung dengan pelanggan di lokasi. Mereka menangani validasi booking, pemantauan jadwal harian, pengecekan tiket, dan memastikan ruangan siap digunakan sesuai jadwal. Operator memerlukan akses yang cepat terhadap jadwal dan status booking.

**Status saat ini:** role operator belum diimplementasikan. Sistem baru memiliki role `user` dan `admin`.

## Technology Stack

### Mobile Application
| Komponen | Teknologi | Status |
|---|---|---|
| Bahasa pemrograman | Kotlin | Sudah diterapkan |
| UI framework | Jetpack Compose | Sudah diterapkan |
| Design system | Material 3 | Sudah diterapkan |
| Arsitektur | MVVM | Sudah diterapkan |
| Navigasi | Navigation Compose | Sudah diterapkan |
| State management | StateFlow | Sudah diterapkan |
| Persistence lokal | SharedPreferences + Room | Sudah diterapkan |
| DataStore | AndroidX DataStore Preferences | Tersedia di dependency, belum dipergunakan secara signifikan |
| HTTP client | Retrofit / OkHttp | Sudah diterapkan |
| Autentikasi Google | Google Identity / Credential Manager | Sudah diterapkan |
| Pembayaran | Midtrans UIKit Sandbox | Sudah diterapkan |
| Offline sync | Room + queue sinkronisasi | Sudah diterapkan |
| Push notification | FCM | Belum diterapkan |
| QR/barcode tiket | - | Belum diterapkan |

### Admin Web
| Komponen | Teknologi | Status |
|---|---|---|
| Framework | Laravel | Sudah diterapkan |
| Template engine | Blade | Sudah diterapkan |
| Frontend | HTML, CSS, JavaScript | Sudah diterapkan |
| UI styling | Tailwind CSS + custom CSS | Sudah diterapkan |
| Visualisasi data | Chart.js | Belum diterapkan |
| Data source | MySQL via Eloquent | Sudah diterapkan |
| Realtime | Laravel Reverb / Echo | Konfigurasi dan event broadcast tersedia; listener admin UI belum aktif |
| Export laporan | CSV/PDF | Belum diterapkan |

### Backend
| Komponen | Teknologi | Status |
|---|---|---|
| REST API | Laravel REST API `/api/v1` | Sudah diterapkan |
| Database | MySQL | Sudah diterapkan |
| Autentikasi API | Laravel Sanctum | Sudah diterapkan |
| Integrasi data | Mobile + web admin via backend | Sudah diterapkan |
| Idempotency | Tabel `idempotency_keys` | Sudah diterapkan |
| Rate limiting | Laravel throttle | Sebagian diterapkan pada API; belum ada throttle khusus login admin |
| Testing | PHPUnit feature tests | Sudah diterapkan untuk modul inti |

### Payment Gateway
| Komponen | Teknologi | Status |
|---|---|---|
| Pembayaran digital | Midtrans | Sudah diterapkan |
| Metode | QRIS, e-wallet, VA, kartu kredit, convenience store, paylater | Sudah diterapkan melalui Snap |
| Implementasi saat ini | Midtrans Snap + webhook + status check | Sudah diterapkan |
| Cash di tempat | Admin/manual verification | Sudah diterapkan |
| Refund | - | Belum diterapkan |
| Invoice/receipt | Email + PDF (queue) | Sudah diterapkan |

## Mobile Application Requirements

### 1. Splash Screen
- Deskripsi: Layar pembuka saat aplikasi pertama kali dibuka.
- Tujuan: Memberikan kesan produk yang modern dan menyiapkan transisi ke layar autentikasi atau beranda.
- Alur penggunaan: Aplikasi dibuka, lalu splash screen tampil selama beberapa saat, kemudian masuk ke halaman autentikasi atau beranda sesuai status login.
- Data yang diperlukan: Tidak ada input user; hanya state login status dari shared preferences.
- Expected behavior: Layar tampil singkat dan beralih otomatis tanpa input user.
- Acceptance criteria: Splash screen tampil dan beralik ke halaman akun atau beranda sesuai kondisi login.
- Status: Sudah diterapkan.

### 2. Login
- Deskripsi: Form masuk untuk akun pengguna.
- Tujuan: Memastikan hanya pelanggan yang terdaftar dapat menggunakan fitur booking.
- Alur penggunaan: User memasukkan email dan password lalu menekan tombol masuk. Tersedia juga login dengan Google.
- Data yang diperlukan: Email, password, atau Google ID token.
- Expected behavior: Validasi format email dan panjang password, lalu proses autentikasi berhasil atau gagal dengan pesan yang sesuai.
- Acceptance criteria: Login berhasil untuk akun valid; login gagal untuk email/password yang salah; user menerima feedback jelas.
- Status: Sudah diterapkan.
- Catatan: Belum ada lupa password, reset password, ganti password, atau manajemen sesi aktif.

### 3. Register
- Deskripsi: Form pendaftaran akun baru.
- Tujuan: Memungkinkan pelanggan baru membuat akun.
- Alur penggunaan: User memilih mode daftar, memasukkan nama/email/password, lalu memverifikasi kode OTP 6 digit yang dikirim ke email.
- Data yang diperlukan: Nama, email, password, kode OTP.
- Expected behavior: Sistem mencegah pendaftaran duplikat, memvalidasi format email dan panjang password, serta mewajibkan verifikasi OTP sebelum akun aktif.
- Acceptance criteria: Akun baru dibuat dalam status pending; OTP dikirim; setelah verifikasi akun aktif dan user dapat login.
- Status: Sudah diterapkan.

### 4. Home / Dashboard
- Deskripsi: Beranda utama setelah login.
- Tujuan: Memberikan akses cepat ke fitur booking, paket, F&B, riwayat transaksi, dan tiket aktif.
- Alur penggunaan: User masuk ke aplikasi lalu masuk ke layar beranda yang menampilkan greeting, tombol aksi cepat, dan booking terakhir.
- Data yang diperlukan: State user, ruang terpilih, booking terakhir, dan status transaksi.
- Expected behavior: Menampilkan greeting, tombol aksi cepat, dan ringkasan booking yang paling baru.
- Acceptance criteria: User dapat berpindah ke booking, paket, F&B, transaksi, tiket, atau profil dari layar beranda.
- Status: Sudah diterapkan.

### 5. Room Booking
- Deskripsi: Proses perencanaan booking ruangan.
- Tujuan: Memungkinkan user memilih ruang, tanggal, jam, dan durasi sesuai kebutuhan.
- Alur penggunaan: User masuk ke menu booking, memilih tanggal, jam mulai, durasi, dan ruangan yang tersedia.
- Data yang diperlukan: Nama ruangan, tanggal, waktu mulai, durasi, harga per jam, sisa ketersediaan, dan status ruangan.
- Expected behavior: Booking dibuat berdasarkan kombinasi data yang dipilih, dengan skema pembayaran dan item tambahan berikutnya.
- Acceptance criteria: User dapat menetapkan tanggal, jam mulai, durasi, dan ruangan dalam satu sesi booking.
- Status: Sudah diterapkan.
- Catatan: Belum ada reschedule/ubah jadwal, extend durasi, atau booking notes.

### 6. Room Selection
- Deskripsi: Pemilihan tipe ruangan yang tersedia.
- Tujuan: Mempermudah user memilih ruangan berdasarkan tipe dan harga.
- Alur penggunaan: User memilih dari daftar ruangan yang tersedia pada tanggal/jam yang dipilih.
- Data yang diperlukan: Daftar ruangan, harga per jam, sisa unit.
- Expected behavior: Opsi ruangan yang dipilih terlihat aktif serta sesuai dengan harga yang ditentukan.
- Acceptance criteria: Salah satu ruang dapat dipilih dan digunakan sebagai dasar perhitungan total booking.
- Status: Sudah diterapkan.
- Catatan: Room category dan facility belum ditampilkan di aplikasi customer, meskipun API dan admin CRUD tersedia.

### 7. Pemilihan tanggal booking
- Deskripsi: Penetapan hari booking.
- Tujuan: Memastikan reservasi dilakukan pada tanggal yang diinginkan.
- Alur penggunaan: User menekan tombol tanggal dan memilih tanggal pada date picker.
- Data yang diperlukan: Tanggal yang dipilih.
- Expected behavior: Tanggal disimpan dalam format yang dapat dibaca secara konsisten dan muncul di ringkasan.
- Acceptance criteria: User dapat memilih tanggal yang valid dan melihatnya kembali di ringkasan booking.
- Status: Sudah diterapkan.
- Catatan: Belum ada closure/holiday per tanggal; jam operasional masih per hari dalam minggu.

### 8. Pemilihan jam mulai
- Deskripsi: Menentukan jam mulai sesi bermain.
- Tujuan: Mengatur waktu mulai booking sesuai kebutuhan pelanggan.
- Alur penggunaan: User memilih waktu mulai melalui dialog waktu.
- Data yang diperlukan: Jam dan menit mulai.
- Expected behavior: Jam mulai disimpan dalam format HH:mm dan dapat berubah ulang.
- Acceptance criteria: User dapat memilih jam mulai; sistem menampilkan jam yang dipilih dengan benar.
- Status: Sudah diterapkan.

### 9. Pemilihan durasi
- Deskripsi: Menentukan lamanya sesi booking.
- Tujuan: Menghitung total harga serta jam selesai.
- Alur penggunaan: User memilih durasi dari daftar 1-12 jam.
- Data yang diperlukan: Durasi dalam jam.
- Expected behavior: Durasi dapat dipilih sesuai periode yang tersedia dan digunakan untuk perhitungan total.
- Acceptance criteria: Durasi 1-12 jam bisa dipilih; durasi aktif terlihat pada ringkasan.
- Status: Sudah diterapkan.

### 10. Perhitungan otomatis jam selesai
- Deskripsi: Sistem menghitung waktu berakhir berdasarkan waktu mulai dan durasi.
- Tujuan: Menjamin transparansi jadwal dan memudahkan operator.
- Alur penggunaan: Setelah user memilih jam mulai dan durasi, sistem menampilkan jam selesai secara otomatis.
- Data yang diperlukan: Jam mulai dan durasi.
- Expected behavior: Jam selesai dihitung otomatis dengan logika penjumlahan waktu.
- Acceptance criteria: Jam selesai selalu konsisten dengan jam mulai dan durasi yang dipilih.
- Status: Sudah diterapkan.

### 11. F&B Ordering
- Deskripsi: Menambahkan menu makanan dan minuman ke booking.
- Tujuan: Memenuhi kebutuhan pelanggan yang ingin memesan tambahan selama sesi bermain.
- Alur penggunaan: User membuka menu F&B, memilih kategori, menambah atau mengurangi jumlah item, lalu kembali ke ringkasan.
- Data yang diperlukan: Nama item, jumlah, harga item, kategori.
- Expected behavior: Item yang dipilih dihitung per jumlah dan disimpan dalam keranjang.
- Acceptance criteria: User dapat menambah, mengurangi, dan melihat total F&B secara real-time.
- Status: Sudah diterapkan.
- Catatan: Belum ada foto menu, status fulfillment F&B, atau catatan pesanan.

### 12. Bundling Packages
- Deskripsi: Menyediakan paket bundling yang menggabungkan ruangan, camilan, dan minuman.
- Tujuan: Memberikan pilihan lebih hemat dan mengurangi kebutuhan input manual.
- Alur penggunaan: User memilih salah satu paket bundling dan menggunakan paket tersebut pada booking.
- Data yang diperlukan: Nama paket, detail isi paket, harga paket, tipe ruangan, durasi.
- Expected behavior: Paket dipilih secara eksplisit dan ikut masuk dalam total pembayaran.
- Acceptance criteria: Paket dapat dipilih dan muncul pada ringkasan booking dengan harga yang benar.
- Status: Sudah diterapkan.
- Catatan: Harga bundle saat ini bersifat additive terhadap harga room. Perlu diperjelas apakah bundle mencakup room atau hanya add-on. Bundle juga belum difilter berdasarkan tipe ruangan/durasi di aplikasi.

### 13. Booking Summary
- Deskripsi: Layar ringkasan booking sebelum konfirmasi.
- Tujuan: Memberikan kesempatan user memeriksa kembali seluruh item sebelum lanjut ke pembayaran.
- Alur penggunaan: User meninjau ruangan, jam, F&B, dan paket, lalu menekan tombol lanjut bayar.
- Data yang diperlukan: Ruangan, tanggal, jam, durasi, harga, F&B, paket, total.
- Expected behavior: Sistem menghitung total akhir dari komponen booking.
- Acceptance criteria: Ringkasan menampilkan item yang valid dan total akhir sesuai hitungan.
- Status: Sudah diterapkan.
- Catatan: Belum ada tax, service charge, deposit, diskon, atau voucher.

### 14. Payment
- Deskripsi: Proses validasi pembayaran atas booking yang sudah dibuat.
- Tujuan: Mengubah status booking dari draft menjadi aktif setelah pembayaran berhasil.
- Alur penggunaan: User memilih Midtrans atau cash di tempat. Untuk Midtrans, user membuka Payment Sheet dan menyelesaikan pembayaran.
- Data yang diperlukan: Nomor booking, total tagihan, metode pembayaran, status transaksi.
- Expected behavior: Status transaksi dan tiket diperbarui berdasarkan webhook Midtrans atau konfirmasi admin.
- Acceptance criteria: User dapat menyelesaikan pembayaran melalui Midtrans; status transaksi dan tiket berubah setelah pembayaran dikonfirmasi.
- Status: Sudah diterapkan.
- Catatan: Belum ada refund, invoice/receipt, payment proof, atau verifikasi status pembayaran aktif dari aplikasi.

### 15. Transaction History
- Deskripsi: Riwayat semua booking dan pembayaran user.
- Tujuan: Memudahkan user melihat aktivitas dan status transaksi sebelumnya.
- Alur penggunaan: User membuka menu transaksi dan melihat daftar booking yang pernah dibuat.
- Data yang diperlukan: ID booking, tanggal, total, status pembayaran, status booking.
- Expected behavior: Daftar transaksi menampilkan status yang konsisten dan memungkinkan pembayaran lanjutan atau pembatalan jika masih belum dibayar.
- Acceptance criteria: User dapat melihat riwayat transaksi dan menjalankan tindakan yang relevan sesuai status booking.
- Status: Sudah diterapkan.
- Catatan: UI mobile masih menggunakan data booking sebagai sumber utama; endpoint transaksi dan tiket belum dikonsumsi secara langsung.

### 16. Active Ticket
- Deskripsi: Tiket digital yang muncul setelah pembayaran berhasil.
- Tujuan: Menjadi bukti validasi dan akses masuk untuk sesi bermain.
- Alur penggunaan: User membuka menu tiket aktif untuk melihat status dan detail sesi yang telah dibayar.
- Data yang diperlukan: ID booking, ruangan, tanggal, jam mulai, jam selesai, status tiket.
- Expected behavior: Tiket aktif hanya tampil untuk booking yang sudah lunas.
- Acceptance criteria: Booking yang belum dibayar tidak muncul sebagai tiket aktif; booking yang berhasil dibayar muncul dengan status aktif.
- Status: Sudah diterapkan dalam bentuk teks status.
- Catatan: Belum ada QR/barcode, kode tiket unik, check-in/check-out, atau validasi tiket oleh operator.

### 17. Profile
- Deskripsi: Halaman profil pengguna.
- Tujuan: Mengelola data profil dan logout.
- Alur penggunaan: User membuka profil, memperbarui nama, dan logout ketika selesai.
- Data yang diperlukan: Nama, email, status akun, data lokal.
- Expected behavior: Nama dapat diubah dan disimpan ke server; logout mengembalikan aplikasi ke mode masuk.
- Acceptance criteria: User dapat melihat profil, memperbarui nama, dan logout dengan sukses.
- Status: Sudah diterapkan.
- Catatan: Belum ada ganti password, lupa password, hapus akun, foto profil, notifikasi, atau pengaturan akun lain.

### 18. Offline Sync
- Deskripsi: Menjaga pengalaman booking saat koneksi terputus.
- Tujuan: Mencegah kehilangan data dan memungkinkan sinkronisasi otomatis saat online kembali.
- Alur penggunaan: Saat offline, booking/cancel/perubahan profil disimpan ke Room dan queue lokal. Saat online, queue dikirim ke backend.
- Data yang diperlukan: Local cache, pending sync queue, token, user ID.
- Expected behavior: Perubahan lokal tersinkron otomatis ketika koneksi pulih; konflik ditampilkan ke user.
- Acceptance criteria: Booking offline tersimpan sebagai draft; setelah online data terkirim dan status diperbarui.
- Status: Sudah diterapkan untuk booking, cancel, dan profil.
- Catatan: Ketersediaan ruangan dan pembayaran Midtrans tetap membutuhkan koneksi internet.

## Admin Web Requirements

Admin web BookPlay berfungsi sebagai dashboard operasional yang menghubungkan aktivitas booking, transaksi, ruangan, pelanggan, dan laporan. Saat ini, admin web sudah terhubung ke database nyata melalui Laravel dan Eloquent.

### 1. Dashboard
- Fungsi: Menampilkan ringkasan operasional harian dan bulanan seperti total pelanggan aktif, pendapatan, booking aktif, dan keadaan ruangan.
- Hubungan dengan mobile: Menjadi sumber pandangan agregat untuk melihat kebutuhan pelanggan dan performa bisnis.
- Status: Sudah diterapkan dengan data database nyata.
- Catatan: Belum ada grafik tren, okupansi, atau export laporan.

### 2. Manajemen Booking
- Fungsi: Memantau daftar booking, status, tanggal, ruang, pelanggan, dan pembayaran.
- Hubungan dengan mobile: Data booking dari mobile masuk ke admin web melalui API/database.
- Status: Sudah diterapkan dengan filter, pagination, detail, update status, update payment, dan cancel.

### 3. Jadwal Booking
- Fungsi: Menampilkan jadwal pemesanan per hari untuk memastikan tidak ada overlap waktu antar booking.
- Hubungan dengan mobile: Jadwal di mobile harus selaras dengan data di admin web agar operasional tidak bertabrakan.
- Status: Belum diterapkan sebagai tampilan kalender/jadwal visual.
- Catatan: Data booking sudah tersedia dan validasi overlap sudah berjalan di backend.

### 4. Manajemen Ruangan
- Fungsi: Mengelola daftar ruangan, tipe ruang, harga, status ketersediaan, dan kondisi pemeliharaan.
- Hubungan dengan mobile: Ruangan yang dipilih di mobile merujuk pada data yang sama di admin.
- Status: Sudah diterapkan CRUD room dan room category/facility.

### 5. Manajemen F&B
- Fungsi: Mengelola katalog makanan, minuman, dan snack, termasuk stok dan status ketersediaan.
- Hubungan dengan mobile: Data menu yang ditampilkan di mobile harus konsisten dengan katalog admin.
- Status: Sudah diterapkan CRUD F&B category dan item.
- Catatan: Belum ada foto menu dan status fulfillment pesanan.

### 6. Manajemen Bundling
- Fungsi: Mengelola paket bundling yang terdiri dari ruang, makanan, minuman, atau kombinasi tertentu.
- Hubungan dengan mobile: Paket bundling di mobile harus didasarkan pada katalog yang dikelola dari admin.
- Status: Sudah diterapkan CRUD bundle.

### 7. Manajemen Transaksi
- Fungsi: Melacak transaksi, metode pembayaran, status pembayaran, dan jumlah tagihan.
- Hubungan dengan mobile: Status pembayaran dari aplikasi pelanggan harus sinkron dengan data admin.
- Status: Sebagian diterapkan melalui detail booking.
- Catatan: Belum ada halaman transaksi khusus, rekonsiliasi pembayaran, refund, atau export.

### 8. Manajemen Pelanggan
- Fungsi: Menampilkan profil pelanggan, aktivitas booking, dan total nilai transaksi.
- Hubungan dengan mobile: Data pelanggan harus datang dari akun pengguna yang dibuat di aplikasi atau backend.
- Status: Sudah diterapkan list, detail, role, status, dan delete user.

### 9. Manajemen Tiket
- Fungsi: Melihat tiket aktif, tiket yang digunakan, dan status tiket berdasarkan booking yang sudah dibayar.
- Hubungan dengan mobile: Tiket aktif di customer mobile harus konsisten dengan data admin.
- Status: Check-in admin sudah diterapkan; halaman admin tiket khusus belum.
- Catatan: Status tiket sudah ada di database, check-in admin tersedia; belum ada check-out, QR, atau halaman tiket.

### 10. Laporan
- Fungsi: Menyediakan laporan pendapatan, status booking, performa ruangan, dan tren pelanggan.
- Hubungan dengan mobile: Memberikan pandangan bisnis yang dapat dibandingkan dengan transaksi yang dibuat pelanggan.
- Status: Belum diterapkan.
- Catatan: Dashboard hanya menampilkan ringkasan angka dasar.

### 11. Pengaturan Sistem
- Fungsi: Mengatur preferensi aplikasi, pengaturan umum, dan aturan operasional dasar.
- Hubungan dengan mobile: Menentukan konfigurasi yang berlaku untuk pengalaman pelanggan dan operasional.
- Status: Belum diterapkan.
- Catatan: Belum ada tax, service charge, deposit, cancellation policy, buffer time, atau contact/support settings.

### 12. Pengaturan Jam Operasional
- Fungsi: Menentukan jam buka, jam tutup, dan blok waktu yang tersedia untuk booking.
- Hubungan dengan mobile: Aplikasi pelanggan harus menampilkan jam operasional yang sesuai dengan konfigurasi admin.
- Status: Sudah diterapkan per hari dalam minggu.
- Catatan: Belum ada override per tanggal, holiday, atau maintenance schedule.

### 13. Pengaturan Harga Ruangan
- Fungsi: Mengatur tarif berdasarkan tipe ruangan, durasi, dan peraturan khusus.
- Hubungan dengan mobile: Harga yang tampil di aplikasi mobile harus mengikuti data harga yang dikelola di admin.
- Status: Sudah diterapkan harga per room.
- Catatan: `room_categories.price_per_hour` tersedia tetapi aplikasi mobile masih memakai harga dari tabel `rooms`. Belum ada dynamic pricing.

## Main User Flow

### Alur utama pelanggan
1. Login/Register di aplikasi mobile.
2. Masuk ke Home / Dashboard.
3. Pilih tanggal, jam mulai, durasi, dan ruangan yang tersedia.
4. Tambahkan F&B atau pilih bundling paket.
5. Melihat Booking Summary.
6. Konfirmasi booking dan lanjut ke pembayaran.
7. Melakukan pembayaran via Midtrans atau memilih cash di tempat.
8. Menerima tiket aktif setelah pembayaran berhasil.
9. Menunjukkan tiket saat datang ke lokasi.

### Alur utama admin
1. Admin masuk ke panel admin web.
2. Melihat Dashboard dan status operasional hari ini.
3. Memantau booking, ruangan, F&B, dan pelanggan.
4. Mengelola transaksi dan pembayaran melalui detail booking.
5. Memperbarui status booking dan pembayaran.
6. Mengelola harga ruangan, jam operasional, dan katalog.

### Alur operator yang direncanakan
1. Operator masuk ke panel operasional.
2. Melihat jadwal dan booking hari ini.
3. Memvalidasi tiket pelanggan.
4. Melakukan check-in dan check-out.
5. Memperbarui status sesi dan F&B.

**Status saat ini:** alur operator belum diimplementasikan.

## Payment Requirements

### Alur pembayaran yang sudah diterapkan
- Pembuatan transaksi dilakukan setelah booking disimpan.
- Pelanggan memilih Midtrans atau cash di tempat.
- Pembayaran Midtrans menggunakan Snap dengan kanal QRIS, e-wallet, VA, kartu kredit, convenience store, dan paylater.
- Notifikasi pembayaran diterima melalui webhook Midtrans di backend.
- Backend memverifikasi signature webhook.
- Status transaksi dan tiket diperbarui berdasarkan hasil verifikasi.
- Tiket aktif setelah pembayaran berhasil.
- Pembayaran gagal/kedaluwarsa diproses dengan status yang sesuai.
- Admin dapat memperbarui status pembayaran cash secara manual.

### Status implementasi saat ini
- Midtrans Snap sudah terintegrasi.
- Webhook signature sudah diverifikasi.
- Status transaksi dan tiket sudah dipetakan dari Midtrans.
- Cash di tempat sudah didukung dan dapat dikonfirmasi admin.
- Aplikasi mobile belum memanggil endpoint status pembayaran secara aktif; status bergantung pada webhook dan refresh data.
- Belum ada refund, payment proof, split payment, atau rekonsiliasi pembayaran. Invoice/receipt sudah diterapkan.

## Business Rules

- Satu ruangan tidak boleh memiliki booking aktif yang bertabrakan waktunya. **Sudah divalidasi di backend.**
- Durasi menentukan jam selesai secara otomatis berdasarkan jam mulai. **Sudah diterapkan.**
- Harga booking dihitung berdasarkan tarif ruangan dan durasi. **Sudah diterapkan.**
- Harga F&B dan bundling masuk dalam total perhitungan booking. **Sudah diterapkan.**
- Tiket hanya aktif setelah pembayaran berhasil. **Sudah diterapkan.**
- Pembatalan booking harus memperbarui ketersediaan ruangan. **Sudah diterapkan untuk pembatalan oleh customer; pembatalan oleh admin belum mengembalikan stok F&B.**
- Status booking, pembayaran, dan tiket harus konsisten pada seluruh sistem. **Sebagian diterapkan; perlu perbaikan pada alur cancel/refund.**
- Data pelanggan dan transaksi harus terdokumentasi secara rapi untuk keperluan laporan. **Data tersedia; laporan belum dibuat.**
- Admin harus dapat melihat kondisi ruangan, pelanggan, dan pembayaran dalam satu dashboard. **Sudah diterapkan.**

### Aturan yang belum ada
- Batas waktu pembayaran untuk booking pending/cash.
- Cancellation policy dan grace period.
- Deposit atau pembayaran muka.
- Tax, service charge, biaya admin, atau pembulatan.
- Buffer/cleaning time antar sesi.
- Dynamic pricing peak/off-peak.
- Closure/holiday per tanggal.
- Aturan refund dan pengembalian stok saat refund.
- Aturan no-show dan auto-complete booking.

## Non-Functional Requirements

### Performance
- Aplikasi harus responsif saat berpindah antar layar. **Sudah diterapkan.**
- Proses booking dan pembayaran tidak menimbulkan delay yang mengganggu pengalaman user. **Sudah diterapkan.**
- Dashboard admin harus cepat diakses dengan dataset yang masuk akal. **Sudah diterapkan.**
- Catatan: mobile mengambil seluruh halaman data sekaligus; perlu pagination/search untuk dataset besar.

### Security
- Autentikasi akun harus aman dan memvalidasi input user. **Sudah diterapkan melalui Sanctum dan validasi Laravel.**
- Data akun dan transaksi harus diproteksi sesuai kebutuhan produksi. **Sudah diterapkan.**
- API backend perlu menerapkan metode autentikasi, validasi, dan otorisasi yang tepat. **Sudah diterapkan.**
- Catatan: belum ada 2FA admin, throttle login admin, reset password, atau manajemen sesi aktif.

### Reliability
- Sistem harus menjaga konsistensi status booking, pembayaran, dan tiket. **Sebagian diterapkan; perlu perbaikan pada cancel/refund.**
- Data lokal dalam aplikasi harus tetap dapat dipulihkan jika perangkat restart. **Sudah diterapkan melalui Room/SharedPreferences.**
- Admin web harus menampilkan status operasional yang dapat dipercaya. **Sudah diterapkan.**

### Maintainability
- Struktur code dan modul harus terorganisasi agar mudah dikembangkan. **Sudah diterapkan.**
- Arsitektur MVVM serta modularisasi layar membantu pengembangan berkelanjutan. **Sudah diterapkan.**
- UI dan business logic harus dipisahkan dengan jelas. **Sudah diterapkan.**
- Feature tests tersedia untuk modul inti.

### Scalability
- Sistem harus dapat berkembang sesuai dengan jumlah pelanggan, ruangan, dan transaksi. **Sebagian diterapkan.**
- Backend harus dirancang agar scaling data dan API dapat dilakukan tanpa merombak arsitektur utama. **Sudah menggunakan Laravel/MySQL.**
- Catatan: belum ada multi-branch, multi-location, atau sharding.

### Responsive Design
- Aplikasi mobile harus optimal pada berbagai ukuran layar Android. **Sudah diterapkan.**
- Web admin harus mendukung penggunaan desktop dengan layout yang jelas dan rapi. **Sudah diterapkan.**

### User Experience
- Alur booking harus simple, jelas, dan cepat. **Sudah diterapkan.**
- Informasi penting seperti harga, jam, status, dan tiket harus mudah dipahami. **Sudah diterapkan.**
- UI harus konsisten menggunakan design language yang modern dan mudah dipelajari. **Sudah diterapkan.**
- Catatan: belum ada foto ruangan/menu, notifikasi push, dan QR tiket.

## Development Roadmap

| Tahap | Fokus pengembangan | Status saat ini |
|---|---|---|
| 1. Mobile frontend | UI Android pelanggan dengan Jetpack Compose, booking, F&B, tiket, dan profil | Selesai untuk MVP |
| 2. Admin web frontend | Dashboard admin dan modul operasional berbasis Blade/Tailwind | Selesai untuk modul inti |
| 3. Backend Laravel | API, autentikasi, logika bisnis, dan data master | Selesai untuk MVP |
| 4. Integrasi database MySQL | Struktur data booking, user, transaksi, room, F&B | Selesai |
| 5. Integrasi REST API | Sinkronisasi antara mobile dan admin melalui backend | Selesai |
| 6. Integrasi payment gateway Midtrans | QRIS dan verifikasi pembayaran | Selesai |
| 7. Role operator dan check-in tiket | Operator, validasi tiket, QR/barcode, check-in/out | Belum diterapkan |
| 8. Laporan dan export | Laporan pendapatan, okupansi, F&B, export | Belum diterapkan |
| 9. Notifikasi push | FCM untuk status booking, pembayaran, tiket | Belum diterapkan |
| 10. Pengaturan business rules | Tax, deposit, cancellation policy, buffer time, holiday | Belum diterapkan |
| 11. Refund dan reschedule | Refund, ubah jadwal, extend durasi | Belum diterapkan |
| 12. Testing dan deployment | QA, staging, deployment, dan monitoring produksi | Sebagian; tests ada, deployment produksi belum |

## Acceptance Criteria

### Dari sisi pelanggan
- Pelanggan dapat masuk ke aplikasi, melihat beranda, dan melakukan booking dengan alur yang jelas. **Terpenuhi.**
- Pelanggan dapat memilih ruangan, tanggal, jam mulai, durasi, dan menambahkan F&B atau bundle. **Terpenuhi.**
- Pelanggan dapat melihat ringkasan total dan melanjutkan ke pembayaran. **Terpenuhi.**
- Pelanggan dapat melihat riwayat transaksi dan tiket aktif setelah pembayaran berhasil. **Terpenuhi dalam bentuk teks.**
- Pelanggan dapat melakukan check-in dengan QR/barcode. **Belum terpenuhi.**
- Pelanggan dapat melakukan refund atau reschedule. **Belum terpenuhi.**

### Dari sisi admin
- Admin dapat melihat dashboard operasional dan menjaga kelengkapan data booking, transaksi, dan pelanggan. **Terpenuhi.**
- Admin dapat mengatur ruangan, jadwal, dan harga secara konsisten. **Terpenuhi untuk room, room category, facility, dan operating hours.**
- Admin dapat memantau status booking dan transaksi dengan cara yang terorganisir. **Terpenuhi.**
- Admin dapat mengelola tiket dan check-in. **Sebagian terpenuhi (check-in admin tersedia; check-out & halaman tiket belum).**
- Admin dapat melihat laporan dan export. **Belum terpenuhi.**
- Admin dapat mengatur tax, deposit, cancellation policy, dan business rules. **Belum terpenuhi.**

### Dari sisi backend
- Backend dapat menangani autentikasi, validasi, pengelolaan data, dan penyimpanan status transaksi secara konsisten. **Terpenuhi.**
- Backend dapat menjaga integritas data transaksi, booking, dan tiket. **Terpenuhi sebagian; perlu perbaikan cancel/refund.**
- API dapat memfasilitasi komunikasi antara mobile customer dan admin web. **Terpenuhi.**

### Dari sisi integrasi sistem
- Data pelanggan, booking, ruangan, dan transaksi memiliki sinkronisasi yang konsisten antar channel. **Terpenuhi.**
- Pembayaran melalui Midtrans dapat menghasilkan status yang terverifikasi. **Terpenuhi.**
- Webhook dan verifikasi pembayaran dapat mengubah status transaksi dan tiket secara otomatis. **Terpenuhi.**
- Notifikasi push dan realtime dashboard. **Belum terpenuhi.**

## Future Development

### Fitur yang direncanakan
- Role operator dan panel operasional.
- Check-in/check-out tiket (check-in sudah tersedia).
- Tiket QR/barcode dan scanner (scanner admin tersedia; QR tiket belum).
- Halaman admin tiket dan transaksi.
- Jadwal booking visual per room.
- Laporan pendapatan, okupansi, F&B, dan export CSV/PDF.
- Notifikasi push FCM.
- Refund dan rekonsiliasi pembayaran.
- Reschedule/extend booking.
- Tax, service charge, deposit, cancellation policy, buffer time, dan holiday override.
- Foto/media room, room category, F&B, dan bundle.
- Reset password, ganti password, hapus akun, dan manajemen sesi.
- Audit log aktivitas admin/operator.
- Promo/voucher, loyalty, review/rating, dan referral.
- Support/chat/FAQ, syarat & ketentuan, privacy policy.
- Multi-branch/multi-location.
- Realtime dashboard listener Reverb.
- Pagination/search mobile untuk dataset besar.

### Fitur yang saat ini sudah tersedia
- Aplikasi Android dengan alur booking terintegrasi backend.
- Autentikasi email/password, OTP, Google login, dan Sanctum token.
- Booking ruangan dengan validasi ketersediaan dan overlap.
- F&B cart dan bundling.
- Pembayaran Midtrans Snap dan cash di tempat.
- Webhook dan status pembayaran Midtrans.
- Tiket aktif berbasis status pembayaran.
- Offline cache dan queue sinkronisasi.
- Admin dashboard, room, room category/facility, F&B, bundle, operating hours, booking, dan user management.
- Feature tests untuk modul inti.

### Fitur yang belum tersedia secara nyata
- Role operator.
- Check-in/check-out tiket (check-in admin sudah ada; check-out belum).
- Tiket QR/barcode (scanner admin ada; QR tiket belum).
- Halaman admin tiket dan transaksi.
- Jadwal booking visual.
- Laporan dan export.
- Push notification.
- Refund.
- Reschedule.
- Tax/deposit/cancellation policy.
- Foto/media.
- Reset/change password.
- Audit log.
- Promo/loyalty/review.
- Multi-branch.

## Ringkasan

Dokumen PRD ini diperbarui untuk mencerminkan kondisi BookPlay saat ini sebagai MVP terintegrasi. Aplikasi Android, backend Laravel, database MySQL, web admin, dan pembayaran Midtrans sudah terhubung. Alur inti booking, F&B, bundling, pembayaran, tiket berbasis status, offline sync, dan manajemen admin sudah berjalan.

Namun, BookPlay belum menjadi sistem operasional produksi penuh. Fitur yang masih menjadi prioritas pengembangan meliputi role operator, check-out tiket, tiket QR, halaman admin tiket/transaksi, jadwal visual, laporan/export, notifikasi push, refund, reschedule, pengaturan business rules, foto/media, reset password, audit log, promo/loyalty/review, dan multi-branch. PRD ini menjadi acuan untuk pengembangan lanjutan sesuai kondisi project saat ini.