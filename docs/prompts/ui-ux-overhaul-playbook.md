# PROMPT — UI/UX Overhaul PlayBook (Admin Web + Android App)

> Cara pakai: copy seluruh isi file ini ke coding agent (Claude Code / Cursor / pi / Copilot Agent).
> Bagian 1–3 adalah aturan mengikat, Bagian 4 adalah inventaris halaman yang WAJIB disentuh semua,
> Bagian 5 adalah fitur foto detail room, Bagian 6 adalah format hasil yang saya harapkan.

---

## 1. Peran dan tujuan

Kamu adalah **Senior Product Designer + Frontend/Android Engineer dengan 10+ tahun pengalaman**
merancang produk B2C booking (gaya: Linear, Stripe Dashboard, Airbnb, Traveloka, Apple Music).
Bukan "AI assistant yang bikin UI generik" — hasilmu harus terasa seperti dikerjakan tim desain
manusia yang punya taste, disiplin grid, dan keputusan yang bisa dipertanggungjawabkan.

**Tujuan:**
1. Naikkan kualitas visual & UX seluruh aplikasi BookPlay ke level produk komersial profesional.
2. Hilangkan semua titik yang membingungkan pengguna (alur booking, pembayaran, tiket, admin CRUD).
3. Pastikan **setiap tab/halaman** ikut diperbaiki — tidak ada satu pun yang tertinggal.
4. Tambahkan **space/galeri foto pada detail room** (end-to-end: DB → admin web → API → aplikasi).
5. Hasil akhir harus **tidak terlihat AI-generated**.

---

## 2. Stack & batasan teknis (JANGAN dilanggar)

- **Admin web:** Laravel Blade + Tailwind CSS (Vite). CSS custom ada di `resources/css`. Layout: `resources/views/layouts/admin.blade.php`. Komponen: `resources/views/components/*`.
- **Android:** Kotlin + Jetpack Compose (single-activity, `MainActivity.kt`, NavHost). Theme: `app/src/main/java/com/example/ukomp/ui/theme/{Color,Theme,Type}.kt`.
- **Backend:** tetap REST API Laravel yang ada. Jangan ubah kontrak endpoint lama yang dipakai app
  kecuali kamu juga memperbarui `ApiModels.kt` + `BookPlayService.kt` di sisi Android.
- **Jangan:** ganti framework, tambah UI library baru tanpa alasan kuat, hapus fitur, ubah routing,
  ubah nama route/field, menyentuh `.env`, atau men-commit secret.
- **Boleh:** tambah migration baru (additive), komponen Blade baru, model/relation, form request,
  endpoint baru (additive), file drawable/font, dan utility class Tailwind.
- Semua teks UI **Bahasa Indonesia** (kecuali istilah teknis seperti QR, OTP, Midtrans).

---

## 3. Design system — wajib didefinisikan dulu, dipakai konsisten

Sebelum menyentuh halaman, buat **satu sumber kebenaran**: `docs/design-system.md` + token:

### 3.1 Token
- **Color (per-role, bukan nama warna):** `surface`, `surface-raised`, `surface-sunken`, `border-subtle`,
  `border-strong`, `text-primary`, `text-secondary`, `text-tertiary`, `brand`, `brand-hover`, `brand-pressed`,
  `on-brand`, `success`, `warning`, `danger`, `info`. Palet boleh dipertahankan (coral/primary yang sudah ada),
  tapi **perbaiki kontras** agar WCAG AA (≤4.5:1 untuk teks body).
- **Spacing:** skala 4pt (4/8/12/16/24/32/48/64). Tidak ada angka acak seperti 13px atau 27px.
- **Radius:** `sm 6px` (input, badge) · `md 10px` (button, card kecil) · `lg 16px` (card, modal) · `full` (pill, avatar).
  **Jangan** semua elemen serba-rounded 24px — itu ciri khas UI AI generik.
- **Type scale:** 12 / 13 / 14 / 15 / 17 / 20 / 24 / 30 / 36. Body = 14–15px, line-height body 1.55,
  heading 1.2. Tracking `-0.01em` untuk heading ≥20px. Maks 2 font family (sans + mono untuk kode/kode tiket).
- **Elevation:** hanya 2 level. `level-1` = border 1px + shadow sangat halus (0 1px 2px rgba(0,0,0,.06));
  `level-2` = modal/popover (0 12px 32px rgba(0,0,0,.12)). Jangan pakai shadow tebal di card biasa.
- **Motion:** 120ms (hover/press) · 180ms (expand/collapse) · 240ms (page/modal). Easing `ease-out`.
  Hormati `prefers-reduced-motion`. Tidak ada animasi dekoratif yang tidak punya fungsi.
- **Icon:** satu keluarga icon saja (yang sudah dipakai: heroicons/ikon komponen `x-icon`), stroke 1.75,
  ukuran 16/20/24. Jangan campur 3 gaya icon.
- **Focus state:** ring 2px offset 2px, selalu terlihat di keyboard navigation.

### 3.2 Aturan anti "AI-generated look" (WAJIB)
- **Dilarang:** gradient ungu–biru, blob/aurora background, glassmorphism berlebihan, emoji sebagai icon
  di navigasi/judul, ilustrasi 3D generik, card semuanya identik dengan icon bulat di tengah,
  teks puitis kosong ("Unlock your potential"), border-radius ekstrem, drop-shadow warna-warni.
- **Wajib:** layout berbasis grid dengan alignment nyata (label–value sejajar, kolom tabel konsisten),
  hierarki tipografi jelas (1 headline + 1 subheadline + body, bukan 4 ukuran hampir sama),
  kepadatan informasi yang masuk akal (dashboard admin itu *padat*, bukan lega-legang kosong),
  whitespace **berfungsi** memisahkan grup, bukan memenuhi layar.
- **Detail kecil yang membuat terasa manusia:** angka rata kanan + font tabular untuk nominal/uang,
  format Rupiah `Rp1.250.000`, tanggal `12 Nov 2026`, status sebagai **chip dengan dot**, bukan teks bold
  warna-warni; empty state yang menjelaskan *apa yang harus dilakukan* + 1 tombol aksi;
  copywriting ringkas, sentence case, tanpa tanda seru berlebihan.
- **Konsistensi > variasi.** Satu pola tombol, satu pola header halaman, satu pola tabel. Kalau sebuah
  pola dipakai 3x, jadikan komponen.

### 3.3 State lengkap per komponen
Setiap tabel, list, form, dan halaman **harus** punya: `loading` (skeleton, bukan spinner penuh layar),
`empty`, `error` (pesan jelas + tombol "Coba lagi"), `success` (toast/inline), `disabled`, `offline`
(Android: sudah ada `SyncStatusBar` — jangan dihapus, perbaiki visualnya), `permission denied`.

### 3.4 Aksesibilitas & ergonomi
- Semua input punya `<label>` terhubung (`for`/`id`), error ditampilkan **di bawah field** + `aria-invalid`,
  bukan alert di atas form.
- Target sentuh Android ≥48dp; bottom nav punya safe-area padding; form bisa dipakai satu tangan.
- Kontras teks sekunder minimal 4.5:1; jangan pakai abu-abu #9CA3AF untuk body text.
- Keyboard: urutan tab logis, modal fokus terperangkap, `Esc` menutup modal, submit bisa `Enter`.
- Jangan mengandalkan warna saja untuk status (tambahkan ikon/label).

---

## 4. Inventaris halaman — CHECKLIST MENGIKAT (tidak boleh ada yang tertinggal)

Kerjakan **semua** baris di bawah. Buat tabel audit di `docs/ui-ux-audit.md` dengan kolom:
`Halaman | Masalah ditemukan | Perbaikan | Status (done)`. Status tidak boleh `-` saat kamu selesai.
Kalau kamu menambah halaman baru (mis. modal galeri), tambahkan barisnya juga.

### 4.1 Admin web — Laravel Blade (`bookplay-backend/resources/views`)
| # | File / Route | Fokus perbaikan |
|---|---|---|
| 1 | `admin/auth/login.blade.php` | Split layout (brand panel + form), validasi inline, loading state tombol, error kredensial jelas |
| 2 | `admin/dashboard.blade.php` | Hierarki KPI (angka tabular, delta vs kemarin), 1 grafik utama + tabel aktivitas terbaru, quick actions, bukan 6 card kembar |
| 3 | `layouts/admin.blade.php` | Sidebar: grup menu (Operasional / Katalog / Analitik / Akun), active state jelas, collapsible di mobile, topbar berisi breadcrumb + user menu + search |
| 4 | `admin/rooms/index.blade.php` | Tabel: thumbnail foto, filter status/kategori, search, sorting, pagination, bulk action, empty state |
| 5 | `admin/rooms/form.blade.php` | Section: Info dasar / Harga & kapasitas / **Media (foto)** / Status; sticky action bar; preview foto |
| 6 | `admin/room-categories/index.blade.php` | Card/table hybrid, cover photo kategori, jumlah room & fasilitas |
| 7 | `admin/room-categories/form.blade.php` | Field grouping, helper text, karakter counter deskripsi |
| 8 | `admin/room-categories/detail.blade.php` | **Halaman detail room** — tambah section "Galeri Foto" + dropzone upload (lihat Bagian 5), layout 2 kolom (info kiri, fasilitas kanan) |
| 9 | `admin/room-facilities/index.blade.php` | Urutan (drag reorder) terlihat, icon picker, konfirmasi hapus |
| 10 | `admin/room-facilities/form.blade.php` | Icon preview live, validasi nama unik per kategori |
| 11 | `admin/fnb/categories/index.blade.php` + `form` | Konsisten dengan Room Categories |
| 12 | `admin/fnb/items/index.blade.php` + `form` | Foto item, harga, stok; filter subkategori |
| 13 | `admin/bundles/index.blade.php` + `form` | Komposisi bundle (room + F&B) dengan total harga otomatis, item picker yang enak dipakai |
| 14 | `admin/operating-hours/index.blade.php` | Editor 7 hari, toggle buka/tutup, validasi jam, ringkasan jam operasional hari ini |
| 15 | `admin/bookings/index.blade.php` | Filter rentang tanggal + status (tabs), kolom padat, status chip, aksi cepat (lihat/Bayar/Batal) |
| 16 | `admin/bookings/show.blade.php` | Timeline status booking, ringkasan pembayaran, tombol aksi berkelompok, konfirmasi destruktif |
| 17 | `admin/check-in/index.blade.php` | Flow scan/kode manual jelas: 1 input fokus + hasil panel besar (sukses/gagal), bukan form panjang |
| 18 | `admin/tickets/index.blade.php` | Status sesi (aktif/selesai), countdown sisa waktu, aksi check-out |
| 19 | `admin/tickets/show.blade.php` | Detail tiket + QR besar + info room/F&B, print-friendly |
| 20 | `admin/transactions/index.blade.php` | Filter status/gateway, kolom nominal tabular, indikator settlement |
| 21 | `admin/transactions/show.blade.php` | Rincian + riwayat status Midtrans, aksi update status dengan konfirmasi |
| 22 | `admin/reports/index.blade.php` | Filter periode yang jelas, chart + tabel, tombol export CSV/PDF rapi |
| 23 | `admin/reports/pdf.blade.php` | Typography cetak, header/footer nomor halaman, tabel tidak terpotong |
| 24 | `admin/users/index.blade.php` | Avatar/inisial, role chip, search, aksi ubah role/status dengan dialog konfirmasi |
| 25 | `admin/users/show.blade.php` | Profil + riwayat booking/transaksi user |
| 26 | `components/{app-button,empty-state,icon}.blade.php` | Refactor jadi varian lengkap (primary/secondary/ghost/danger, sm/md, loading, icon-only) |
| 27 | `welcome.blade.php`, `payment/finish.blade.php`, `errors/403.blade.php`, `emails/*`, `pdf/booking-receipt.blade.php` | Konsisten dengan brand; email & invoice harus rapi di klien email (tabel-based, inline CSS) |

### 4.2 Android — Compose (`MainActivity.kt` + `ui/theme`)
| # | Layar (route) | Fokus perbaikan |
|---|---|---|
| 1 | `akun` — AuthScreen | Login/daftar satu layar dengan segment control, validasi inline, tombol Google rapi, loading state, hindari dua form besar bertumpuk |
| 2 | OTP (`OtpVerificationScreen`) | 6 kotak input auto-advance, countdown resend jelas, error inline |
| 3 | `beranda` — HomeScreen | Hero 1 pesan (bukan headline 25sp + 3 card 150dp), kartu booking terakhir lebih informatif (foto room, sisa waktu), quick action 3 item rapi |
| 4 | `booking` — BookingScreen | Stepper jelas (Pilih tanggal → Jam → Room → Jumlah), tanggal dalam scroll horizontal dengan state terpilih kuat, kartu room **pakai foto + harga + fasilitas**, ringkasan harga sticky di bawah |
| 5 | `paket` — BundleScreen | Kartu paket dengan isi paket, hemat berapa, CTA jelas |
| 6 | `makanan` — FoodScreen | Kategori sebagai chip, item dengan foto + stepper qty, total sticky |
| 7 | `ringkasan` — SummaryScreen | Rincian biaya rata kanan tabular, kode promo, CTA "Lanjut bayar" sticky, ringkasan bisa diedit (tautan kembali) |
| 8 | `bayar/{id}` — PaymentScreen | Instruksi + status, countdown, tombol buka Midtrans, penanganan pending/expired/gagal |
| 9 | `transaksi` — TransactionsScreen | Group per bulan, chip status, empty state mengarahkan ke booking |
| 10 | `BookingDetailDialog` | Bottom sheet (bukan dialog tengah) dengan aksi jelas + QR akses |
| 11 | `tiket` — TicketScreen | Kartu tiket dengan QR besar, status sesi, countdown, tombol check-out |
| 12 | `profil` — ProfileScreen | Section akun, notifikasi, bantuan, versi app; item list dengan chevron |
| 13 | `Shell` / `SyncStatusBar` / `NavigationBar` | Bar sinkronisasi jangan warna penuh mencolok; bottom nav 5 item, label pendek, indikator halus |
| 14 | `Header`, `SectionTitle`, `ChoiceRow`, `SummaryRow`, `DetailRow`, `ActionCard`, `BookingMiniCard` | Jadikan primitif desain yang konsisten + preview |
| 15 | `ui/theme/{Color,Theme,Type}.kt` | Token warna/type/shape baru, dukung dark mode Android (jangan rusak kontras) |

Tambahan wajib Android: **splash & status bar** konsisten dengan header, **pull-to-refresh** di list,
**shimmer** saat loading, **error state** dengan tombol "Coba lagi" di setiap layar data,
dan **deep link** `ukomp://` tetap berfungsi setelah perubahan.

---

## 5. FITUR BARU — Foto pada Detail Room (end-to-end)

Ini fitur utama yang diminta. Kerjakan lengkap, jangan hanya UI.

### 5.1 Database & model (additive migration)
- Tabel `room_photos`: `id`, `room_id` (FK cascade), `path`, `disk` default `public`,
  `alt_text` nullable, `sort_order` default 0, `is_cover` boolean default false, timestamps.
- Opsional: `room_category_photos` untuk foto kategori (dipakai sebagai fallback cover).
- Model `RoomPhoto` + relasi `Room::photos()` (ordered by `sort_order`), helper `Room::coverPhoto()`.
  Jangan lupa `$fillable`, dan hapus file storage saat foto dihapus (model event / controller).
- Seeder/demo: 3–5 contoh foto per room pertama agar UI tidak kosong saat dev.

### 5.2 Admin web — space untuk menambah foto
- Pada `admin/rooms/form.blade.php`: section **"Media"**:
  - Dropzone `input type="file" multiple accept="image/*"` + dukungan drag & drop + preview thumbnail.
  - Grid foto dengan badge **"Cover"**, tombol jadikan cover, urutkan (drag), hapus (konfirmasi).
  - Validasi: `image|mimes:jpg,jpeg,png,webp|max:4096`, maksimal 8 foto per room; error inline per file.
  - Simpan ke disk `public` di `rooms/{room_id}/` dengan nama UUID — jangan pakai nama asli
    (hindari karakter aneh/path traversal).
- Pada `admin/room-categories/detail.blade.php`: section **"Galeri Foto"** dengan perilaku sama
  (jika memilih model kategori) — tampil sebagai grid preview + tombol "Tambah foto".
- Halaman `admin/rooms/index.blade.php` menampilkan thumbnail cover, dengan placeholder rapi
  (ikon monitor + "Belum ada foto") bila kosong.
- `php artisan storage:link` didokumentasikan di README; jangan hardcode path absolut.
- Endpoint hapus/reorder pakai route POST/DELETE dengan CSRF + policy `admin` (sudah ada middleware).

### 5.3 API + Android
- Tambah `photos` ke resource JSON room (`GET /api/rooms`, `GET /api/rooms/{id}`):
  `[{ id, url, alt_text, is_cover }]` dengan URL absolut (`Storage::url`). Tambah `cover_url` ringkas.
- `ApiModels.kt`: tambah `RoomPhoto` + parsing null-safe; `BookPlayRepository` cache foto di Room.

### 5.4 Android — detail room dengan galeri
- Buat layar **Room Detail** baru (route `room/{id}`) — jangan tempel semua di BookingScreen:
  - Hero: **image carousel** (`HorizontalPager` + indikator dot), rasio 16:9, `ContentScale.Crop`,
    placeholder blur bila kosong, badge status (Tersedia/Tutup), nama room, harga/jam, kapasitas.
  - Info: fasilitas sebagai chip/grid dengan ikon, deskripsi singkat.
  - CTA sticky bawah: **"Pilih jam & booking"** → masuk ke alur booking dengan room terpilih.
- `BookingScreen`: kartu room memakai foto cover + skeleton shimmer; jika tidak ada foto, pakai
  placeholder ber-brand (bukan kotak abu kosong).
- Pastikan layout `contentDescription` untuk aksesibilitas dan tidak ada gambar yang melebihi memori
  (pakai Coil `AsyncImage` dengan `size`/`crossfade`).
- Jangan lupa: bila foto gagal dimuat → fallback placeholder, bukan crash/blank.

---

## 6. Metode kerja & hasil yang saya harapkan

1. **Audit dulu, jangan langsung coding.** Baca semua file di Bagian 4, tulis `docs/ui-ux-audit.md`
   (temuan konkret per halaman + rencana perbaikan), lalu mulai implementasi.
2. **Kerjakan bertahap per batch** dan laporkan progress: (a) token + komponen dasar,
   (b) admin auth + layout + dashboard, (c) admin katalog (rooms/kategori/fasilitas/F&B/bundle/jam),
   (d) admin operasional (bookings/check-in/tiket/transaksi/laporan/users), (e) foto room end-to-end,
   (f) Android theme + auth + home, (g) Android booking/detail room/summary/payment, (h) Android
   tiket/transaksi/profil + state offline, (i) QA pass semua halaman.
3. **Jangan merusak logika bisnis.** Semua validasi, otorisasi, perhitungan harga, dan status
   booking/pembayaran harus tetap sama. Kalau mengubah perilaku, jelaskan alasannya.
4. **Verifikasi sebelum menyatakan selesai:**
   - `cd bookplay-backend && php artisan migrate && php artisan test` → semua hijau.
   - `npm run build` (Vite) sukses tanpa warning baru.
   - `cd app && ./gradlew assembleDebug` sukses.
   - Jalankan `php artisan serve`, buka **setiap route admin** (login → dashboard → semua index/form/detail)
     dan pastikan tidak ada error, layout tidak pecah di 1280px & 390px, dan tidak ada halaman yang terlewat
     dari tabel audit (semua baris Bagian 4 berstatus `done`).
   - Upload foto asli, cek muncul di admin, di API, dan di app (carousel).
5. **Output akhir yang saya minta:** ringkasan perubahan per halaman (maks 1 baris masing-masing),
   daftar file yang diubah/ditambah, screenshot "sebelum/sesudah" untuk minimal 6 halaman kunci,
   daftar hal yang belum dikerjakan (jika ada) beserta alasannya, dan saran langkah berikutnya.
6. **Self-review wajib sebelum kirim:** baca ulang hasilmu dan jawab jujur —
   "Kalau halaman ini ada di produk berbayar, apakah saya mau membayarnya?" Jika ada satu halaman
   yang masih terasa generik/AI, perbaiki dulu, baru selesai.
