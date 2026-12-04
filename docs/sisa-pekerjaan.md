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
| A1 | ~~Jalankan & rekam **8 uji negatif** wajib~~ **SELESAI 2026-12-04** | 8 lulus / 27 asersi, terangkum di `docs/bukti-uji-negatif.md` (pemetaan per poin + status code) | — |
| A2 | ~~Regresi **web admin** 5 alur~~ **SELESAI (otomatis)** | 30 lulus / 185 asersi (`AdminDashboardTest`, `AdminBookingManagementTest`, `AdminCheckInTest`, `AdminTransactionStatusTest`, `AdminPagesSmokeTest`, `AdminReportApiTest`). Klik manual browser belum | Tambah screenshot browser sebelum sidang |
| A3 | **Device matrix**: 2 HP fisik (Android lama + baru) + 1 emulator | **Sebagian** — dua HP fisik sudah diuji: M2103K19PG (Android 11) + **M2102J20SG** (Android 12 / SDK 31, MIUI 13 V130, back handler + tambah staf lulus). Emulator belum ada (`emulator -list-avds` kosong) | Tambah 1 emulator |
| A4 | Uji kamera QR **dengan tiket QR tercetak** | Hanya input manual yang terbukti; decode kamera belum (`verifikasi-fitur-mobile.md:201`) | Rekaman/screenshot hasil scan |
| A5 | Uji kamera kondisi **cahaya redup** | Belum | Catatan hasil (lolos/gagal + fallback input manual) |
| A6 | Simpan **tangkapan layar 15 layar** untuk lampiran | **Sebagian** — `docs/screenshots/admin/` berisi 15 PNG (01-dashboard … 15-transaksi), `11-laporan.png` diverifikasi setelah fix okupansi; sisanya belum diperiksa mata | Pemeriksaan visual + masukkan ke lampiran |
| A7 | ~~Catat hasil `./gradlew :app:testDebugUnitTest`~~ **SELESAI** | **21 tes lulus / 0 gagal**, termasuk 8 langkah `ApiFeatureTest`; cara jalan (captcha nonaktif, `MAIL_MAILER=log`) dicatat di `docs/bukti-uji-negatif.md` | — |
| A8 | **Skrip demo 60 detik** end-to-end | **Sebagian** — skrip + timing ada di `docs/skrip-demo-60-detik.md`; latihan admin (scan → check-in → Tiket) lulus di M2102J20SG; bagian customer (HP A) & laptop belum dijalankan bersamaan | Latihan penuh 3× dengan dua HP + laptop |
| E9 | Uji ulang **check-out tiket dari layar** setelah fix `Accept: application/json` + `expectsJson()` | Ditemukan 2026-12-04: POST check-out tanpa body dijawab redirect HTML → app menampilkan "Unauthenticated."; server + tes sudah diperbaiki dan suite **470 hijau / 2.312 asersi**, uji perangkat tertunda karena USB terlepas. Bukti di `docs/verifikasi-fitur-mobile.md` §4r | Rekam hasil 200 + notice "Check-out berhasil." |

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
| C7 | **Sebagian** — kerangka BAB 4–5 sudah diisi bukti nyata di `docs/draf-bab-4-5.md`; tinggal merapikan kalimat, menempel screenshot, dan verifikasi angka final |
| C8 | Rapikan catatan historis yang sudah kedaluwarsa: `docs/api-admin.md` §19.1 masih menulis "layar operasional belum dikerjakan" padahal 15 layar sudah ada |

## D. Celah fitur yang benar-benar belum ada

| # | Task | Temuan |
|---|---|---|
| D1 | ~~**Tambah akun staf admin baru** (web + API + Android)~~ **SELESAI 2026-12-04** | `POST /staff` (web) + `POST /api/v1/admin/staff` (API) lewat `StoreStaffRequest` + `StaffActions`; form "+ Staf" di layar Pengguna; kata sandi sementara 12 karakter hanya tampil sekali; tes `AdminStaffCreateTest` (5) + `AdminStaffApiTest` (5 create). Detail di `docs/tahap-pengerjaan.md` Tahap 8.12 |
| D2 | ~~Verifikasi **hapus staf admin** lewat layar Pengguna~~ **SELESAI** | `DELETE /admin/users/45` **200**, "User deleted."; bukti di `docs/tahap-pengerjaan.md` Tahap 8.11. Hapus staf memakai endpoint users yang sama (policy super admin) — tidak perlu endpoint baru |
| D3 | **Pagination katalog di Android** | Katalog dimuat penuh (`docs/android.md:304`); aman untuk 2 cabang, belum untuk data besar |

## E. Utang teknis / housekeeping

| # | Task | Catatan |
|---|---|---|
| E1 | ~~**Commit pekerjaan G1–G5**~~ **SELESAI 2026-12-04** | `f284bc1` (G1–G5), `76f75b4` (fix okupansi + bukti G6), `eb6be06` (BackHandler). Idealnya tetap dipecah per menu sesudah ini |
| E2 | ~~Masukkan artefak uji ke `.gitignore`~~ **SELESAI** | `.ui.xml` diabaikan; `tap.sh` sudah di-commit |
| E3 | ~~Perbarui angka tes di dokumentasi~~ **SELESAI** | `docs/README.md:44`, `docs/rencana-admin-mobile.md:270`, `docs/bukti-uji-negatif.md`, `docs/draf-bab-4-5.md` sekarang **469 tes / 2.306 asersi** backend + 21 `@Test` Android; route admin API **80** |
| E4 | ~~Perbarui tabel status `rencana-admin-mobile.md` §13~~ **SELESAI** | Baris 10/11 → Selesai; baris 12 → Sebagian (device matrix & QR fisik belum) |
| E5 | Pertimbangkan **nilai absolut/`cover_url`** saat host berubah | Batasan (`docs/android.md:305`): URL foto relatif, mengikuti base URL — bukan bug, tapi perlu dicatat di laporan |
| E6 | ~~Uji perangkat **BackHandler** (Tahap 8.11)~~ **SELESAI 2026-12-04** | Lulus di M2102J20SG: Laporan → back sistem → menu Lainnya, app tetap fokus (`mCurrentActivity`). Bukti di `docs/tahap-pengerjaan.md` Tahap 8.13 |
| E8 | ~~Uji perangkat **form tambah staf** (Tahap 8.12)~~ **SELESAI 2026-12-04** | Lulus di M2102J20SG: "+ Staf" → Simpan → `POST /admin/staff` **201** (974 ms) + dialog kata sandi sementara; DB user #47 (admin, cabang Sedati, 2FA null, pivot ada); login akun baru berhenti di **enrollment QR**. Akun uji #46/#47 sudah dihapus |
| E7 | Tombol "← Kembali ke menu" masih di dalam area gulir | Di layar panjang tombol tergulung; sekarang back sistem menutup layar, tapi tombolnya sebaiknya dipindah ke header tetap |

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

1. ~~**E1** commit dulu~~ **selesai** (`f284bc1`).
2. ~~**A1, A2, A7** bukti otomatis~~ **selesai** (`docs/bukti-uji-negatif.md`).
3. **A4, A5, A6, A3** (kamera QR fisik, cahaya redup, screenshot, device kedua).
4. ~~**D2** hapus staf~~ **selesai**; ~~**D1** tambah staf (web + API + Android)~~ **selesai 2026-12-04** (`docs/tahap-pengerjaan.md` Tahap 8.12).
5. **A8, B1–B5, C1–C8** (demo, APK final, BAB 4–5).
