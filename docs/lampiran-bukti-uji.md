# Lampiran B — Bukti pengujian

Bahan **C4** untuk BAB 4/5. Semua angka di sini adalah hasil yang benar-benar dijalankan,
bukan target. Rincian mentah ada di `docs/bukti-uji-negatif.md`,
`docs/verifikasi-fitur-mobile.md`, dan `docs/tahap-pengerjaan.md`.

## B.1 Ringkasan angka

| Jenis uji | Hasil | Perintah / sumber |
|---|---|---|
| Backend PHPUnit (suite penuh) | **496 lulus / 2.430 asersi** (26,5 s) | `cd bookplay-backend && php artisan test` |
| Uji negatif wajib (8 poin) | **8 lulus / 27 asersi** (1,78 s) | `php artisan test tests/Feature/Api/Admin{Auth,Scope,CheckIn,Booking}ApiTest.php --filter=…` |
| Regresi web admin (5 alur) | **30 lulus / 185 asersi** (19 tes G3 + 11 tes halaman/laporan) | 6 berkas tes di `docs/bukti-uji-negatif.md` |
| Unit test Android (JVM) | **21 tes** = 13 unit murni + 8 langkah `ApiFeatureTest` (butuh backend hidup) | `./gradlew :app:testDebugUnitTest -PBOOKPLAY_API_BASE_URL=…` |
| Build aplikasi | `assembleDebug` **BUILD SUCCESSFUL** (APK ± 57 MB) | `./gradlew :app:assembleDebug` |
| Route admin API | **83** (7 auth + 76 operasional) | `php artisan route:list --path=api/v1/admin` |
| Uji perangkat | 2 HP fisik: M2103K19PG (Android 11) & M2102J20SG (Android 12/MIUI 13) | `docs/verifikasi-fitur-mobile.md` |

## B.2 Delapan uji negatif wajib (sering ditanya penguji)

| # | Skenario | Hasil yang diharapkan | Status |
|---|---|---|---|
| 1 | Akun admin login di endpoint customer `POST /api/auth/login` | ditolak `admin_requires_console` | ✅ |
| 2 | Token admin tanpa enrollment TOTP memanggil `/api/admin/*` | **403** | ✅ |
| 3 | Admin cabang A membuka booking cabang B | **403** | ✅ |
| 4 | Admin cabang A mengubah room cabang B memakai ID tebakan | **403** (bukan 404 yang membocorkan) | ✅ |
| 5 | Token customer memanggil `/api/admin/*` | **403** | ✅ |
| 6 | Token admin yang sudah logout dipakai lagi | **401** | ✅ |
| 7 | Tiket yang sudah check-in dipindai ulang | ditolak **422** | ✅ |
| 8 | Tiket belum lunas dipindai tanpa izin admin | ditolak **422**; lolos setelah `allow-scan` | ✅ |

Nama tes dan asersi per poin: `docs/bukti-uji-negatif.md` (pemetaan 1–8 → nama method).

## B.3 Bukti di perangkat (yang tidak bisa diuji otomatis)

| Uji | Bukti | Berkas |
|---|---|---|
| Check-out tiket dari layar (fix `expectsJson()`) | `POST /admin/tickets/170/check-out` **200 OK** (0-byte body), notice “Tiket sudah check-out.”, `activity_logs` `checkout` | `docs/screenshots/devices/04-M2103K19PG-checkout-200.png` |
| Tombol “← Kembali ke menu” menempel di header | bounds `y = 328` sebelum & sesudah 2× gulir pada layar Laporan | `docs/screenshots/devices/03-M2103K19PG-laporan-header-tetap.png` |
| Pemilih cabang super admin (E10) | topbar “Galih Sugeng · PlayBook Gedangan”; `GET /admin/bookings|tickets|transactions?branch_id=1` **200**; check-in `BK-1558783305` tercatat di `activity_logs` | `docs/screenshots/devices/05-M2103K19PG-cabang-aktif.png` |
| Tambah staf (D1) | `POST /admin/staff` **201**, dialog kata sandi sementara sekali tampil | `docs/tahap-pengerjaan.md` Tahap 8.12 |
| BackHandler pada layar operasional | Laporan → back sistem → menu Lainnya, app tetap fokus | `docs/tahap-pengerjaan.md` Tahap 8.13 |
| 15 layar admin final | 15 berkas 1080×2400, tiap layar diverifikasi teks `uiautomator` sebelum disimpan | `docs/lampiran-screenshots.md` |

## B.4 Cara mereproduksi (untuk lampiran skripsi)

```bash
# 1. Backend + basis data
cd bookplay-backend
composer install
php artisan migrate --seed
php artisan serve                     # http://127.0.0.1:8000
php artisan test                      # 496 lulus / 2.430 asersi

# 2. Aplikasi Android
cd ../app
./gradlew :app:testDebugUnitTest      # 21 tes (8 di antaranya butuh backend hidup)
./gradlew :app:assembleDebug
adb install -r app/build/outputs/apk/debug/app-debug.apk

# 3. Uji perangkat
adb reverse tcp:8000 tcp:8000
python ../docs/screenshots/shoot-admin.py     # 15 tangkapan layar
```

Catatan lingkungan uji: `TURNSTILE_SECRET_KEY` harus kosong saat menjalankan
`ApiFeatureTest` (kalau terisi, login ditolak `422 captcha_required` — disengaja), dan
`MAIL_MAILER=log` supaya OTP/invoice tidak butuh SMTP.

## B.5 Yang belum diuji (jujur)

Kamera QR dengan tiket **tercetak**, kamera **cahaya redup**, emulator pada device matrix,
serta pembayaran Midtrans dengan uang nyata. Semuanya tercatat di
`docs/batasan-sistem.md` butir 9, 13, 14 dan `docs/sisa-pekerjaan.md`.
