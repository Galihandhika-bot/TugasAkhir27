# Batasan sistem BookPlay

Bahan **C6** untuk BAB 5 (pembahasan keterbatasan) dan daftar “Future Development”.
Setiap butir disertai **alasan** dan **dampak bila tidak dikerjakan**, bukan hanya daftar.

## 1. Batasan fungsional yang disengaja (di luar lingkup MVP)

| # | Batasan | Alasan | Dampak sekarang |
|---|---|---|---|
| 1 | **Tidak ada refund otomatis** dan rekonsiliasi pembayaran | Butuh kebijakan bisnis (potongan, syarat) yang belum ditetapkan pemilik usaha; Midtrans sandbox belum mendukung uji dana nyata | Pembatalan hanya mengembalikan stok F&B; pengembalian uang dilakukan manual di luar sistem |
| 2 | **Belum ada pajak, service charge, deposit, atau pembulatan** | Harga di katalog sudah harga final yang disepakati pemilik; penambahan komponen mengubah seluruh perhitungan dan struk | Total transaksi = harga room/paket + F&B, tanpa komponen pajak |
| 3 | **Belum ada kebijakan no-show & buffer/cleaning time** | Operasional 2 cabang masih ditangani manual oleh admin di lokasi | Slot berdampingan bisa terasa mepet; tidak ada penalti no-show |
| 4 | **Role `operator` belum ada** | Fungsi operasional (scan, check-in/out) sudah bisa dijalankan admin cabang; menambah role berarti menambah matriks izin dan tes baru | Semua petugas memakai akun admin cabang (akses katalog ikut terbuka) |
| 5 | **Pengaturan sistem (pajak, deposit, kebijakan batal) belum ada** | Menyusul butir 1–3; halaman pengaturan tanpa aturan bisnis hanya menambah permukaan uji | Nilai tersebut masih ditanam di kode/kebijakan manual |
| 6 | **Promo, voucher, loyalty, ulasan belum ada** | Fokus MVP pada alur booking → bayar → tiket → check-in/out | Tidak ada mekanisme retensi pelanggan di dalam aplikasi |

## 2. Batasan teknis

| # | Batasan | Alasan | Dampak / mitigasi |
|---|---|---|---|
| 7 | **Realtime dashboard belum aktif** (`BROADCAST_CONNECTION=log`) | Server Reverb/Echo belum dijalankan di lingkungan uji; broadcast hanya untuk notifikasi perangkat | Admin memakai tombol **Muat ulang**; tab yang dipilih memuat ulang otomatis saat dipilih |
| 8 | **Notifikasi pelanggan masih lokal (polling 8 detik), belum FCM** | FCM butuh proyek Firebase + kredensial server; pengujian dilakukan tanpa ketergantungan pihak ketiga | Notifikasi “Check-in berhasil” hanya muncul bila aplikasi hidup; tidak ada push saat aplikasi ditutup total |
| 9 | **Midtrans baru diuji di sandbox** | Belum ada izin produksi/merchant aktif saat pengembangan | Perlu uji ulang tanda tangan webhook dan status pembayaran sebelum go-live |
| 10 | **Email memakai `MAIL_MAILER=log` saat pengujian** | Server SMTP produksi belum disiapkan | OTP/invoice terbaca di `storage/logs/laravel.log`; pada produksi cukup mengganti konfigurasi `.env` |
| 11 | **Katalog Android dimuat penuh (belum pagination)** | Dataset 2 cabang masih kecil (± 6 room, puluhan item F&B); pagination menambah kompleksitas cache offline | Aman untuk skala sekarang; perlu pagination bila katalog bertambah besar (D3) |
| 12 | **`cover_url` foto relatif terhadap base URL** | Server mengirim path relatif agar host mudah diganti (localhost/ngrok/LAN) | Gambar lama bisa gagal tampil bila host berubah; cache gambar di Room perlu disegarkan |
| 13 | **Kamera QR belum diuji dengan tiket tercetak & cahaya redup** | Butuh printer dan pengaturan pencahayaan fisik (A4/A5) | Jalur cadangan **input kode manual** sudah terbukti dan dipakai saat demo |
| 14 | **Device matrix belum memakai emulator** | SDK di mesin pengembangan tidak memuat `cmdline-tools`/system image | Diuji pada 2 HP fisik (Android 11 & Android 12/MIUI 13); emulator menyusul |
| 15 | **Satu database tanpa read replica/sharding** | Skala UMKM; pemisahan data cukup lewat `branch_id` + `BranchContext` | Penambahan cabang tidak butuh database baru; perlu indeks/perubahan arsitektur bila transaksi sangat besar |

## 3. Batasan pengujian (yang harus disebut jujur di sidang)

| # | Hal | Bukti/penjelasan |
|---|---|---|
| 16 | Uji otomatis backend **515 tes / 2.505 asersi** hijau, tetapi cakupan tidak 100% | Fokus pada aturan bisnis (stok, jadwal, izin scan, isolasi cabang) dan endpoint admin |
| 17 | 21 tes Android = **13 unit murni + 8 langkah `ApiFeatureTest`** yang memanggil API nyata | Tanpa backend hidup, 8 langkah itu gagal; cara menjalankan ada di `docs/bukti-uji-negatif.md` |
| 18 | Uji perangkat memakai `adb`/`uiautomator`, bukan framework instrumentasi | `ExampleInstrumentedTest` baru berupa kerangka; verifikasi layar dilakukan lewat dump UI + tangkapan layar |
| 19 | Tidak ada uji beban/performance test | Beban realistis 2 cabang jauh di bawah kapasitas; disebut sebagai pekerjaan lanjutan |
| 20 | Keamanan: belum ada 2FA pelanggan, manajemen sesi aktif, atau pembatasan laju per endpoint selain OTP/TOTP | Admin sudah memakai kata sandi + TOTP; token Sanctum dapat dicabut (`logout`, `logout-all`) |

## 4. Ringkasan untuk BAB 5

Tiga kelompok batasan di atas dipakai sebagai dasar **Future Development**:
(1) kebijakan bisnis (refund, pajak, deposit, no-show), (2) infrastruktur produksi
(FCM, Reverb, SMTP/Midtrans produksi, backup & monitoring), dan (3) skala
(pagination katalog, laporan tren, lebih dari 2 cabang). Butir yang **bukan** bug tetapi
perlu disebut: nomor 8, 11, 12, 14.
