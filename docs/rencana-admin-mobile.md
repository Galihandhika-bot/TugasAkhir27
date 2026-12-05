# Rencana & Batasan: Admin Mobile (BookPlay)

Dokumen ini mengikat lingkup kerja penambahan fungsi admin ke aplikasi Android.
Setiap pekerjaan yang tidak tercantum di **Bagian 2** dianggap di luar lingkup dan
harus lewat **Bagian 10 (Change Control)** sebelum dikerjakan.

| | |
|---|---|
| Versi | 1.0 |
| Tanggal | 2026-12-02 |
| Konteks | Tugas Akhir SMK |
| Durasi | 13 minggu (±90 hari) |
| Alokasi | 6 jam/hari |
| Basis kode | `app/` (Android), `bookplay-backend/` (Laravel) |

---

## 1. Keputusan yang sudah dikunci

Keputusan berikut tidak dibuka lagi kecuali ada perubahan tertulis di dokumen ini.

1. **Satu backend Laravel.** Tidak ada backend kedua, tidak ada database kedua.
2. **Satu APK Android**, role-based. Bukan dua APK, bukan PWA, bukan aplikasi terpisah.
3. **Web admin tetap backoffice** dan tetap berjalan seperti sekarang. Tidak ada redesign web.
4. **Parity penuh 15 menu sidebar disetujui** — semua pekerjaan admin dapat dilakukan dari HP.
5. **Scan tiket QR wajib** memakai kamera; input kode manual tetap ada sebagai fallback.
6. **Mode demo memakai ngrok.** Mode offline, antrean sinkronisasi admin, dan FCM **tidak** termasuk.
7. Peran di aplikasi: `user` (customer), `admin` (admin cabang), `super_admin` (semua cabang).

Alasan parity penuh diterima: waktu tersedia (±540 jam) melebihi estimasi kerja (±390 jam),
sehingga cadangan ±150 jam cukup untuk pengujian, laporan, dan bug.

---

## 2. Lingkup

### 2.1 Di dalam lingkup (mobile)

| # | Menu sidebar | Layar mobile | Catatan |
|---|---|---|---|
| 1 | Dashboard | Ringkasan hari ini + branch switcher | Superadmin: agregat semua cabang |
| 2 | Booking | List, detail, ubah status, tandai pembayaran | Filter cabang otomatis |
| 3 | Check-in | Scan kamera + input kode manual | Inti demo |
| 4 | Tiket | List, detail, check-out | — |
| 5 | Transaksi | List + detail | Ubah status pembayaran |
| 6 | Ruangan | CRUD + kamera/galeri + reorder + cover | Upload multipart |
| 7 | Kategori Ruangan | CRUD + fasilitas + reorder | — |
| 8 | Kategori F&B | CRUD | — |
| 9 | Item F&B | CRUD + foto + toggle stok | — |
| 10 | Bundling | CRUD + pilih item | — |
| 11 | Jam Operasional | CRUD per hari | — |
| 12 | Laporan | Filter tanggal, grafik, export CSV/PDF | Export via share sheet |
| 13 | Pengguna | List, detail, ubah role/status, hapus | Superadmin |
| 14 | Log Aktivitas | List + filter + pagination | Read-only |
| 15 | Cabang & Staf | CRUD cabang, test email, CRUD staf | Superadmin |

### 2.2 Di luar lingkup (tegas)

- FCM / push notification nyata, realtime (Reverb), refund, pajak, deposit, promo.
- Role `operator` atau role baru apa pun.
- Perubahan alur customer (booking, pembayaran, tiket) kecuali perbaikan bug yang disetujui.
- Redesign web admin, perubahan design system, migrasi framework.
- Deployment produksi, monitoring, CI/CD.
- Multi-bahasa, dark mode khusus admin, tablet layout.

---

## 3. Aturan arsitektur (tidak bisa dinegosiasikan)

**A1 — Satu sumber otorisasi.**
Semua cek akses lewat `Gate::authorize()` / Policy yang sama dengan web.
Dilarang menulis `if ($user->role === ...)` atau `isSuperAdmin()` langsung di controller API.
Policy yang dipakai: `BookingPolicy`, `RoomPolicy`, `TicketPolicy`, `UserPolicy`, `BranchPolicy`.

**A2 — Scope cabang di query, bukan di UI.**
Setiap query admin cabang wajib terfilter `branch_id`. Superadmin melihat semua.
Menyembunyikan menu bukan kontrol akses. Bukti wajib: uji negatif (Bagian 7).

**A3 — Autentikasi admin terpisah.**
`/api/auth/login` tetap menolak akun admin (`admin_requires_console`).
Jalur admin: `POST /api/admin/auth/login` → `POST /api/admin/auth/two-factor` (TOTP).
Middleware `admin.2fa` wajib dipasang pada seluruh grup `routes/api.php` prefix `admin`.
Ini perbaikan keamanan, bukan fitur — tulis di laporan.

**A4 — Token.**
Sanctum, ability `admin`, masa berlaku pendek, dapat dicabut per perangkat.
Wajib ada endpoint logout dan "logout semua perangkat". Token admin disimpan terpisah
dari token customer.

**A5 — Struktur Android.**
Kode admin di paket `ui/admin/` dan `data/admin/`. **Dilarang** menambah layar admin ke
`MainActivity.kt` (sudah 4.359 baris). `AdminApiClient` terpisah dari client customer.
Setelah login, router memilih `AdminShell` atau shell customer berdasarkan role.

**A6 — Validasi bersama.**
Validasi memakai `FormRequest` yang sama dengan web. Aturan web dan API tidak boleh berbeda.

**A7 — Kinerja.**
Semua list wajib paginasi. Dilarang N+1; pakai eager loading.

**A8 — Tidak ada rahasia di repo.**
`.env`, kunci Midtrans, secret TOTP tidak masuk git maupun APK.

---

## 4. Peta layar → endpoint

| Layar | Endpoint (prefix `/api/v1/admin`) |
|---|---|
| Login admin | `POST auth/login`, `POST auth/two-factor` |
| Dashboard | `GET dashboard/summary` |
| Branch switcher | `POST branch/switch`, `GET branches` |
| Booking | `GET bookings`, `GET bookings/{id}`, `PATCH bookings/{id}/status`, `PATCH bookings/{id}/payment`, `POST bookings/{id}/cancel`, `POST bookings/{id}/resend-receipt` |
| Check-in | `POST check-in/lookup`, `POST bookings/{id}/check-in`, `POST bookings/{id}/allow-scan`, `POST bookings/{id}/revoke-scan` |
| Tiket | `GET tickets`, `GET tickets/{id}`, `POST tickets/{id}/check-out` |
| Transaksi | `GET transactions`, `GET transactions/{id}`, `PATCH transactions/{id}/status` |
| Ruangan | `GET/POST rooms`, `GET/PUT/DELETE rooms/{id}`, `POST rooms/{id}/photos`, `POST rooms/{id}/photos/{p}/cover`, `POST rooms/{id}/photos/{p}/move`, `DELETE rooms/{id}/photos/{p}` |
| Kategori Ruangan | `GET/POST room-categories`, `PUT/DELETE room-categories/{id}`, `GET/POST room-categories/{id}/facilities`, `PUT/DELETE .../facilities/{f}`, `POST .../facilities/reorder` |
| Kategori F&B | `GET/POST fnb/categories`, `DELETE fnb/categories/{id}` |
| Item F&B | `GET/POST fnb/items`, `PUT/DELETE fnb/items/{id}` |
| Bundling | `GET/POST bundles`, `PUT/DELETE bundles/{id}` |
| Jam Operasional | `GET operating-hours`, `POST/PUT/DELETE operating-hours/{id}` |
| Laporan | `GET reports`, `GET reports/export-csv`, `GET reports/export-pdf` |
| Pengguna | `GET users`, `GET users/{id}`, `PATCH users/{id}/role`, `PATCH users/{id}/status`, `DELETE users/{id}` |
| Log Aktivitas | `GET activity-logs` |
| Cabang & Staf | `GET/POST branches`, `PUT/DELETE branches/{id}`, `POST branches/{id}/test-email`, `GET staff`, `PATCH staff/{id}`, `POST staff/{id}/reset-two-factor` |

Kontrak rinci (payload, status code, aturan scope) ditulis terpisah di
`docs/api-admin.md` sebelum endpoint dikerjakan.

---

## 5. Definisi Selesai (DoD)

Sebuah layar dianggap **selesai** hanya jika seluruh poin terpenuhi:

- [ ] Endpoint punya feature test (happy path + minimal 1 kasus negatif).
- [ ] Policy/scope cabang berlaku di server, dibuktikan uji.
- [ ] Layar punya state: loading, kosong, error, sukses.
- [ ] Aksi destruktif punya konfirmasi.
- [ ] Tidak ada teks hardcode yang seharusnya dari API.
- [ ] Diuji di HP fisik, bukan hanya emulator.
- [ ] Tidak menambah baris ke `MainActivity.kt`.
- [ ] Tangkapan layar disimpan untuk lampiran laporan.

Gerbang global: `php artisan test` hijau, `./gradlew assembleDebug` sukses, web admin
tidak regresi.

---

## 6. Milestone

| Minggu | Fokus | Gerbang keluar |
|---|---|---|
| 1–2 | Fondasi: auth admin API, TOTP, `admin.2fa`, `BranchContext`, Policy, `AdminApiClient`, `AdminShell` | **G1** — login admin + TOTP dari HP berhasil, token ber-ability `admin` |
| 3–4 | Scan + Check-in (CameraX + ML Kit + input manual) | **G2** — scan tiket asli berhasil di HP fisik. Jika gagal: ganti ke `zxing-android-embedded` |
| 5–6 | Dashboard, Booking, Tiket, Transaksi | **G3** — alur operasional harian lengkap |
| 7–8 | Ruangan + foto, Kategori Ruangan + fasilitas, Kategori F&B, Item F&B, Bundling | **G4** — katalog lengkap |
| 9 | Jam Operasional, Pengguna, Log Aktivitas | — |
| 10 | Laporan + export, Cabang, Staf, branch switcher superadmin | **G5** — semua 15 menu ada |
| 11 | Pengujian: uji negatif, regresi web, device matrix | **G6** — semua uji di Bagian 7 hijau |
| 12 | Penulisan BAB 4–5, lampiran, diagram | — |
| 13 | APK final, APK cadangan, video demo, latihan 3× | **G7** — demo siap |

Aturan: **jangan lanjut milestone jika gerbang sebelumnya belum lulus.** Menumpuk utang
di fondasi adalah penyebab utama proyek TA gagal.

---

## 7. Strategi pengujian

**Uji negatif wajib (sering ditanya penguji):**

1. Akun admin ditolak di `POST /api/auth/login` customer → `admin_requires_console`.
2. Admin tanpa TOTP ditolak di seluruh `/api/admin/*` → 403/redirect.
3. Admin cabang A membuka booking cabang B → 403.
4. Admin cabang A memanggil endpoint cabang B dengan ID tebakan → 403, bukan 404 yang membocorkan.
5. Customer memanggil `/api/admin/*` → 403.
6. Token admin yang sudah logout → 401.
7. Tiket yang sudah check-in dipindai ulang → ditolak.
8. Tiket belum lunas dipindai tanpa izin → ditolak.

**Regresi web admin:** jalankan `php artisan test` penuh + klik manual 5 alur utama
(dashboard, booking, check-in, transaksi, laporan).

**Device matrix:** minimal 2 HP fisik (satu Android lama, satu baru) + 1 emulator.
Uji kamera di kondisi cahaya redup.

**ngrok:** kunci satu URL sebelum build APK final. Simpan APK cadangan + rekaman video
60 detik untuk keadaan darurat saat sidang.

---

## 8. Skrip demo (60 detik)

1. **HP A (customer):** pilih cabang → booking → bayar → QR tampil.
2. **HP B (admin cabang):** login + TOTP → Scan → arahkan ke QR HP A → check-in berhasil.
3. **Laptop (web admin):** buka Tiket → status sudah berubah jadi check-in.
4. **HP B:** buka Tiket → check-out.
5. **Laptop:** Laporan hari ini bertambah.

Latih sampai di bawah 60 detik tanpa membaca catatan.

---

## 9. Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Kamera/ML Kit gagal di HP demo | Demo inti hilang | Input kode manual selalu ada; cadangan `zxing-android-embedded` |
| Ngrok mati / URL berubah | App tidak bisa konek | Kunci URL sebelum build; APK + video cadangan |
| `MainActivity.kt` makin monolitik | Sulit dirawat, penguji bertanya | Paket `ui/admin/` wajib sejak awal |
| Dua logika otorisasi (web vs API) | Tidak "perfect", bug akses | Satu Policy, satu FormRequest (A1, A6) |
| Scope creep dari menu kecil | Deadline jebol | Change Control (Bagian 10) |
| Laporan ditulis di akhir | Waktu habis | Simpan bukti tiap minggu (Bagian 11) |

---

## 10. Change Control

- Permintaan di luar Bagian 2 **tidak dikerjakan** sampai dicatat di sini.
- Format catatan: tanggal, permintaan, alasan, dampak jam, keputusan (terima/tolak/tunda).

**Catatan 2026-12-03 — penyelarasan nomor gerbang.** Tabel pemetaan di
`docs/api-admin.md` bagian 18 memakai penomoran gerbang yang berbeda (G3 hanya booking +
transaksi, G4 katalog, G5 operasional, G6 laporan/cabang). Akibatnya Dashboard tidak masuk
gerbang mana pun dan G6–G7 tidak muncul. Keputusan: **rencana bagian 6 menjadi acuan**,
`api-admin.md` bagian 18 disamakan. Dampak jam: 0 (hanya dokumen).

**Catatan 2026-12-03 — G3 selesai.** Empat menu G3 (Dashboard, Booking, Tiket,
Transaksi) sudah punya endpoint ber-tes dan layar Android. Angka dashboard dihitung
`App\Services\DashboardSummary`, aksi booking di `App\Services\BookingActions`, dan
aksi transaksi di `App\Services\TransactionActions` — semua dipakai web dan API.
Bukti: `php artisan test` 352 tes hijau, `assembleDebug` sukses, uji perangkat di
`docs/verifikasi-fitur-mobile.md` bagian 4g. Dampak jam: sesuai rencana (G3 minggu 5–6).

**Catatan 2026-12-03 — dashboard di G3.** Sesuai rencana bagian 6, G3 mencakup Dashboard.
Yang dikerjakan putaran ini: `GET /admin/dashboard/summary` (satu sumber angka dengan web
via `App\Services\DashboardSummary`), layar `AdminDashboardScreen`, dan penutupan celah
scope/otorisasi di `Api\AdminController`. Branch switcher tetap di G5.
- Jika waktu tersisa < 3 minggu dan ada milestone tertinggal, urutan pemangkasan:
  1. Log Aktivitas → tampilkan link "buka di web"
  2. Laporan → hanya CSV via share sheet
  3. Cabang & Staf → link "buka di web"
  4. Transaksi → read-only
- Pemangkasan dicatat di BAB batasan, bukan disembunyikan.

---

## 11. Aturan kerja

1. **Urutan:** backend (endpoint + test) dulu, Android setelahnya. Tidak ada layar yang
   dikerjakan sebelum endpoint-nya hijau.
2. **Satu menu = satu commit** yang bisa diuji. Jangan campur beberapa menu.
3. **Jangan sentuh alur customer** tanpa persetujuan tertulis.
4. **Setiap endpoint baru:** feature test. Setiap layar baru: state loading/kosong/error.
5. **Dokumentasi hidup:** perbarui tabel status di bawah dan `docs/api-admin.md` setiap
   ada perubahan kontrak.
6. **Tanpa dependensi baru** tanpa catatan alasan (CameraX + ML Kit sudah disetujui).
7. **Setiap minggu:** simpan 3–5 tangkapan layar + catatan keputusan teknis untuk BAB 4–5.

---

## 12. Bukti untuk laporan TA

- [ ] Diagram arsitektur: 1 backend, 2 klien, alur token admin.
- [ ] Tabel 15 menu → layar → endpoint.
- [ ] Tangkapan layar tiap layar (minimal 15).
- [ ] Bukti 8 uji negatif (output test / status code).
- [ ] Bukti regresi web admin (507 tes hijau).
- [ ] Skrip + video demo 60 detik.
- [ ] Daftar batasan (Bagian 2.2) dengan alasan.

---

## 13. Status

| # | Item | Status |
|---|---|---|
| 1 | Dokumen rencana & batasan | Selesai |
| 2 | `docs/api-admin.md` (kontrak endpoint) | Selesai |
| 3 | Auth admin API + TOTP | Selesai (backend) |
| 4 | Middleware `admin.2fa` di API | Selesai |
| 5 | Policy & branch scope bersama | Selesai (Policy dipakai semua endpoint `AdminController`; list ter-scope `BranchContext`; super admin tanpa cabang → 422 pada endpoint tulis) |
| 6 | `AdminApiClient` + `AdminShell` | Selesai (tanpa layar operasional) |
| 7 | Scan + Check-in | Selesai (backend + layar Android; input manual & check-in teruji di HP, decode QR kamera perlu uji dengan QR tercetak) |
| 8 | Dashboard, Booking, Tiket, Transaksi | Selesai (API + 4 layar + tes; teruji di HP M2103K19PG) |
| 9 | Katalog (5 menu) | Selesai — Ruangan + foto, Kategori ruangan + fasilitas, F&B (kategori + item, stok), Bundling (API + layar + tes + uji HP) |
| 10 | Jam Operasional, Pengguna, Log | Sebagian — Jam operasional, Pengguna, Log aktivitas, Laporan + export CSV/PDF selesai (API + layar + tes + uji HP); Cabang & staf + reset 2FA selesai (API + layar Android); branch switcher super admin selesai (baris di tab Lainnya) |
| 11 | Laporan, Cabang, Staf | Selesai — API + layar Android + tes; uji perangkat 2026-12-04 (`docs/verifikasi-fitur-mobile.md` 4m/4n) |
| 12 | Pengujian & regresi | Sebagian — 8 uji negatif + regresi otomatis + 21 tes Android hijau (`docs/bukti-uji-negatif.md`); device matrix & kamera QR fisik belum |
| 13 | Demo & APK final | Belum |
