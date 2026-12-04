# Sisa pekerjaan BookPlay

Daftar ini disusun ulang dari sumber yang ada di repo per **2026-12-04**:
`docs/tahap-pengerjaan.md`, `docs/rencana-admin-mobile.md` (Bagian 5–7, 12–13),
`PRD.md` (Development Roadmap + Keterbatasan), `docs/verifikasi-fitur-mobile.md`
(4m/4n), `docs/api-admin.md`, dan `git status`.

Gerbang yang belum lulus: **G5 selesai**, **G6 (pengujian/regresi)** dan
**G7 (APK final + demo)** belum. Urutan di bawah mengikuti gerbang, bukan selera.

---

## A. G6 — pengujian, regresi, bukti (prioritas tertinggi)

| # | Task | Kondisi sekarang | Bukti yang harus dikumpulkan |
|---|---|---|---|
| A1 | Jalankan & rekam **8 uji negatif** wajib | Sudah ada sebagai feature test (`AdminAuthApiTest`, `AdminScopeApiTest`, `AdminCheckInApiTest`, `ApiIntegrationTest`), tetapi belum pernah dirangkum per poin | Output `php artisan test --filter=...` per poin + status code |
| A2 | Regresi **web admin** manual 5 alur (dashboard, booking, check-in, transaksi, laporan) | Belum dicatat | Catatan klik + screenshot tiap alur |
| A3 | **Device matrix**: 2 HP fisik (Android lama + baru) + 1 emulator | Baru 1 perangkat (M2103K19PG) | Screenshot + versi Android tiap perangkat |
| A4 | Uji kamera QR **dengan tiket QR tercetak** | Hanya input manual yang terbukti; decode kamera belum (`verifikasi-fitur-mobile.md:201`) | Rekaman/screenshot hasil scan |
| A5 | Uji kamera kondisi **cahaya redup** | Belum | Catatan hasil (lolos/gagal + fallback input manual) |
| A6 | Simpan **tangkapan layar 15 layar** untuk lampiran | Folder screenshot belum ada di repo | `docs/screenshots/` (atau lampiran laporan) |
| A7 | Catat hasil `./gradlew :app:testDebugUnitTest` | 21 `@Test` (termasuk 8 di `ApiFeatureTest` yang butuh backend menyala); hasil run belum masuk gerbang | Output gradle + jumlah lulus/gagal |
| A8 | Latihan **skrip demo 60 detik** end-to-end (HP A customer + HP B admin + laptop web) | Belum pernah dijalankan penuh | Catatan waktu tiap langkah |

## B. G7 — rilis, APK, demo

| # | Task | Catatan |
|---|---|---|
| B1 | Kunci **satu URL ngrok** sebelum build final | Risiko "ngrok mati/URL berubah" (`rencana §9`) |
| B2 | Build **APK final** dengan `BOOKPLAY_API_BASE_URL` final | Pastikan bukan URL sementara |
| B3 | Simpan **APK cadangan** + rekaman **video demo 60 detik** | Untuk keadaan darurat sidang |
| B4 | Latihan demo **3×** sampai di bawah 60 detik tanpa membaca catatan | G7 |
| B5 | Cek `adb reverse`/tunnel di mesin demo | `run-all.bat`, `start-usb-tunnel.bat` |

## C. Dokumen laporan TA (BAB 4–5)

| # | Task |
|---|---|
| C1 | **Diagram arsitektur**: 1 backend, 2 klien, alur token admin |
| C2 | **Tabel 15 menu → layar → endpoint** (bahan sudah ada di `docs/api-admin.md`) |
| C3 | Lampiran **15 screenshot** (hasil A6) |
| C4 | Lampiran **bukti 8 uji negatif** + regresi web (hasil A1–A2) |
| C5 | **Skrip + video demo 60 detik** (hasil B3–B4) |
| C6 | **Daftar batasan** (Bagian 2.2 + `PRD.md` Keterbatasan) dengan alasan |
| C7 | Tulis **BAB 4 (implementasi)** dan **BAB 5 (pengujian)** |
| C8 | Rapikan catatan historis yang sudah kedaluwarsa: `docs/api-admin.md` §19.1 masih menulis "layar operasional belum dikerjakan" padahal 15 layar sudah ada |

## D. Celah fitur yang benar-benar belum ada

| # | Task | Temuan |
|---|---|---|
| D1 | **Tambah akun staf admin baru** (web + API + Android) | Lingkup Bagian 2.1 #15 menyebut "CRUD staf", tetapi route hanya `GET /staff`, `PATCH /staff/{id}`, `POST /staff/{id}/reset-two-factor` (`routes/web.php:110-113`, `routes/api.php:135-137`). Tidak ada create. Hapus staf bisa lewat `DELETE /admin/users/{id}` (super admin), jadi yang hilang hanya pembuatan akun |
| D2 | Verifikasi **hapus staf admin** lewat layar Pengguna | Policy `UserPolicy@delete` mengizinkan super admin; belum diuji di perangkat (uji perangkat hanya akun pelanggan #44) |
| D3 | **Pagination katalog di Android** | Katalog dimuat penuh (`docs/android.md:304`); aman untuk 2 cabang, belum untuk data besar |

## E. Utang teknis / housekeeping

| # | Task | Catatan |
|---|---|---|
| E1 | **Commit pekerjaan G1–G5** | `git status`: 25 file modified + 23 untracked, belum di-commit sejak `693e33b` (2026-12-01). Satu menu = satu commit (aturan §11) belum dipenuhi |
| E2 | Masukkan artefak uji ke `.gitignore` | `.ui.xml` (dump uiautomator) belum diabaikan; `tap.sh` sebaiknya ikut di-commit sebagai alat uji |
| E3 | Perbarui angka tes di dokumentasi | `docs/README.md:44` masih "PHPUnit 213 tes / Android unit test 12 tes" (sekarang **458 tes / 2.233 asersi** backend, 21 `@Test` Android); `docs/rencana-admin-mobile.md:270` masih "213 tes hijau" |
| E4 | Perbarui tabel status `rencana-admin-mobile.md` §13 | Baris 10 masih "Sebagian", baris 11 "Belum", padahal Cabang/Staf/branch switcher sudah selesai |
| E5 | Pertimbangkan **nilai absolut/`cover_url`** saat host berubah | Batasan (`docs/android.md:305`): URL foto relatif, mengikuti base URL — bukan bug, tapi perlu dicatat di laporan |

## F. Di luar lingkup MVP (belum, keputusan: tidak dikerjakan)

Dari `PRD.md` Future Development + `docs/rencana-admin-mobile.md` §2.2 — **jangan
dikerjakan** tanpa Change Control:

- FCM push notification nyata (sekarang notifikasi lokal).
- Realtime dashboard (Reverb/Echo; `BROADCAST_CONNECTION=log`).
- Refund + rekonsiliasi pembayaran.
- Kebijakan pembatalan berbayar, deposit, pajak/service charge, buffer time.
- Role `operator` atau role baru.
- Jadwal visual per room (timeline harian).
- Promo/voucher, loyalty, ulasan.
- Multi-cabang lebih dari 2 + laporan tren 30 hari.
- Midtrans produksi (sekarang sandbox), SMTP produksi (sekarang `MAIL_MAILER=log`).

---

## Ringkasan urutan kerja yang disarankan

1. **E1** commit dulu (agar G6 tidak mencampur perubahan besar).
2. **A1, A2, A7** (bukti otomatis + regresi web) — cepat, tidak butuh perangkat baru.
3. **A4, A5, A6, A3** (kamera QR fisik, cahaya redup, screenshot, device kedua).
4. **D1, D2** jika waktu masih ada (celah "CRUD staf" yang disebut lingkup).
5. **A8, B1–B5, C1–C8** (demo, APK final, BAB 4–5).
