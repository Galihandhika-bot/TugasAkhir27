# Dokumentasi Project BookPlay

BookPlay adalah platform booking ruang PlayStation yang terdiri dari tiga modul:

- **Aplikasi pelanggan (Android)** — Kotlin, Jetpack Compose, MVVM, Retrofit + Room cache, antrean sinkronisasi offline.
- **Web admin** — Laravel Blade + Tailwind, design system, multi-cabang, laporan CSV/PDF.
- **Backend REST API** — Laravel 13, MySQL, Sanctum, Midtrans Snap + webhook, email OTP/invoice, scheduler auto check-out.

## Struktur repositori

```
C:\ukomp\
├── app/                          # Aplikasi Android (Kotlin, Gradle KTS)
├── bookplay-backend/             # Backend Laravel + web admin
│   ├── app/                      # Kontroler, model, service
│   ├── database/                 # Migration, seeder, factories
│   ├── docs/                     # Dokumentasi backend (setup, QA, design system, audit)
│   ├── resources/views/          # Blade admin
│   ├── resources/css/            # Tailwind + design token
│   ├── routes/api.php            # Endpoint REST /api/v1
│   └── tests/                    # PHPUnit feature tests
├── PRD.md                        # Persyaratan produk (PRD)
├── AGENTS.md                     # Panduan agent (project root)
├── docs/                         # Dokumentasi root (file ini)
│   ├── README.md                 # Ringkasan project & arsitektur (ini)
│   ├── api.md                    # Referensi REST API
│   └── android.md                # Dokumentasi aplikasi Android
├── run-all.bat                   # Jalankan backend + tunnel + build Android sekaligus
└── start-usb-tunnel.bat          # Tunnel USB agar HP bisa menghubungi localhost:8000
```

## Teknologi

| Modul | Teknologi | Status |
|-------|-----------|--------|
| Mobile | Kotlin, Jetpack Compose, Material 3, MVVM, Navigation Compose | Diterapkan |
| HTTP Mobile | Retrofit + OkHttp | Diterapkan |
| Cache Mobile | Room (skema 9) + SharedPreferences | Diterapkan |
| Pembayaran Mobile | Midtrans UIKit (Snap, sandbox) | Diterapkan |
| Web admin | Laravel + Blade + Tailwind | Diterapkan |
| Backend | Laravel 13, PHP, MySQL, REST `/api/v1` | Diterapkan |
| Auth API | Sanctum | Diterapkan |
| Pembayaran Backend | Midtrans Snap + webhook SHA-512 | Diterapkan (sandbox) |
| Pengujian | PHPUnit (515 tes / 2.505 asersi), Android unit test (21 tes) | Diterapkan |

## Cara menjalankan

### Backend (Laravel)

```bash
cd bookplay-backend
composer install
cp .env.example .env      # isi DB_*, APP_URL, MIDTRANS_*, MAIL_*
php artisan key:generate
php artisan migrate
php artisan storage:link  # WAJIB untuk foto room & invoice
npm install && npm run build
php artisan serve
```

Proses pendukung saat development (dijalankan otomatis oleh `run-all.bat`):

```bash
php artisan queue:work --tries=3 --timeout=120   # email struk booking
php artisan schedule:work                        # auto check-out tiap menit
```

### Android

```bash
cd app
./gradlew assembleDebug
adb install -r app/build/outputs/apk/debug/app-debug.apk
```

Base URL API diambil dari `BOOKPLAY_API_BASE_URL` (default `http://10.68.17.50:8000/api/v1/`). Sesuaikan dengan IP mesin backend.

### Sem sekaligus (Windows)

```powershell
.\run-all.bat
```

## Dokumentasi terkait

| Dokumen | Lokasi | Isi |
|---------|--------|-----|
| Persyaratan produk | `PRD.md` | Ringkasan produk, alur user, aturan bisnis, roadmap |
| Setup backend & operasional | `bookplay-backend/docs/setup.md` | Instalasi, foto room, reset kata sandi, multi-cabang, OTP admin, Android, deploy |
| Laporan QA lengkap | `bookplay-backend/docs/qa-full-2026-11-30.md` | Hasil pengujian semua alur (30 Nov 2026) || Laporan QA E2E | `bookplay-backend/docs/qa-e2e-2026-11-30.md` | Pengujian ujung-ke-ujung |
| Audit UI/UX | `bookplay-backend/docs/ui-ux-audit.md` | Daftar perbaikan UI admin + Android |
| Audit visual web admin | `docs/ux-visual/report-web.md` + `docs/ux-visual/pages/web-after/` | Temuan, pengukuran DOM, keputusan perbaikan 6 permukaan web + tangkapan sebelum/sesudah |
| Rencana polish mobile | `docs/ux-visual/report-mobile-polish.md` | Prioritas P1–P3 untuk seluruh app Android + yang sudah dikerjakan |
| Design system | `bookplay-backend/docs/design-system.md` | Token warna, spasi, radius, tipografi, state komponen |
| Playbook UI/UX | `docs/prompts/ui-ux-overhaul-playbook.md` | Panduan perbaikan visual & UX |
| Prompt development | `docs/prompts/development-prompt-library.md` | Prompt siap pakai untuk fitur, bug, database, test, review, dan dokumentasi |
| Verifikasi fitur mobile | `docs/verifikasi-fitur-mobile.md` | Cara menguji aplikasi Android terhadap backend |
| Brand & ikon | `docs/brand/README.md` | Logo, ikon peluncur Android, skrip pembuatan ulang |
| Rencana admin mobile | `docs/rencana-admin-mobile.md` | Lingkup, aturan A1–A8, DoD, milestone, uji negatif |
| Kontrak admin API | `docs/api-admin.md` | Payload, status code, scope cabang, 88 route admin |
| Scan tiket web admin | `docs/fitur-scan-web-admin.md` | Mekanisme, state scanner, aturan bisnis, pesan, endpoint, checklist QA |
| Tahap pengerjaan | `docs/tahap-pengerjaan.md` | Riwayat tiap tahap + bukti untuk BAB 4 |
| Bukti 8 uji negatif | `docs/bukti-uji-negatif.md` | Pemetaan uji, perintah, hasil, regresi web, uji Android |
| Sisa pekerjaan | `docs/sisa-pekerjaan.md` | Daftar task belum selesai (G6/G7, celah fitur, housekeeping) |
| Pemetaan menu → endpoint | `docs/pemetaan-menu-endpoint.md` | 15 menu admin → layar Compose → endpoint API (bahan BAB 4) |
| Diagram arsitektur | `docs/diagram-arsitektur.md` + `docs/diagrams/arsitektur-bookplay.svg` | Gambar 1 backend, 3 klien, 2 layanan eksternal (bahan BAB 4) |
| Draf BAB 4–5 | `docs/draf-bab-4-5.md` | Kerangka laporan implementasi + pengujian |
| Lampiran tangkapan layar | `docs/lampiran-screenshots.md` | 15 layar admin + caption + endpoint (Gambar A.1–A.15) |
| Lampiran bukti uji | `docs/lampiran-bukti-uji.md` | Ringkasan 511 tes, 8 uji negatif, bukti perangkat, cara reproduksi |
| Batasan sistem | `docs/batasan-sistem.md` | 20 batasan fungsional/teknis/pengujian + alasan (bahan BAB 5) |
| Tangkapan layar | `docs/screenshots/admin/` + `docs/screenshots/shoot-admin.py` | 15 layar admin (01-dashboard … 15-transaksi) + skrip adb untuk mengulang |
| Referensi REST API | `docs/api.md` | Endpoint pelanggan dan admin |
| Dokumentasi Android | `docs/android.md` | Struktur, build, konfigurasi, cache offline |

## Konvensi

- Perubahan minimal dan fokus.
- Ikuti gaya kode yang ada di setiap modul.
- Jangan commit rahasia (`.env`).
- Dokumentasi selaras dengan `PRD.md` (versi 3.0, MVP terintegrasi multi-cabang).
