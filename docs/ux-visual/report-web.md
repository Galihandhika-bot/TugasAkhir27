# UX Visual — Web Admin BookPlay

Tanggal: 6 Desember 2026 · Basis: `bookplay-backend` (Blade + Tailwind v4)
Metode: tangkapan layar headless Edge 1440×900 lewat CDP (`docs/ux-visual/tools/cdp-shots.mjs`),
ditambah pengukuran DOM di halaman yang sama (overflow, spill tabel, ukuran target sentuh,
histogram ukuran font) dan penilaian visual model (`look_at_image`).

Screenshot sebelum: `docs/ux-visual/pages/web/` · sesudah: `docs/ux-visual/pages/web-after/`
· versi ponsel: `docs/ux-visual/pages/web-mobile/` (390×844).
(tiap `.png` berpasangan dengan `.json` berisi hasil audit halaman itu).

Alat: `node docs/ux-visual/tools/cdp-shots.mjs <outDir> <email> <password> <totp> [lebar]x[tinggi]`
(log masuk lewat form + 2FA, lalu kunjungi tiap rute). Tanpa dependensi: `fetch`
+ `WebSocket` bawaan Node 22 dan Edge/Chrome headless.

## Cakupan

| # | Permukaan | Rute | Catatan |
|---|---|---|---|
| 01 | Login staf | `/admin/login` | termasuk tautan "Lupa sandi?" dan daftar akun |
| 02 | Verifikasi 2FA | `/admin/two-factor` | langkah kedua login |
| 03 | Dashboard | `/admin/dashboard` | KPI, ringkasan cabang, booking terbaru, status room |
| 04 | Booking | `/admin/bookings` | tabel padat + paginasi |
| 05 | Staf | `/admin/staff` | form per baris (peran, cabang, kata sandi + 2FA) |
| 06 | Dialog pindah cabang | dashboard + header | modal login ulang |

Tidak diaudit ulang (sudah didesain & diuji di putaran sebelumnya): halaman scan
check-in, laporan/PDF, alur pembayaran, dan struktur sidebar.

## Ringkasan

Bahasa visual web admin sudah konsisten: token warna (`--color-*`), skala tipografi
(10/11/12/14/16/18/22/24 px), komponen bersama (`x-card`, `x-stat`, `x-badge`,
`x-app-button`, `x-page-header`, `x-field`), dan tidak ada overflow horizontal di
halaman mana pun (lebar konten 1184 px, `hOverflow: 0` di semua tangkapan).

Yang bermasalah bukan "gaya", tetapi **tiga hal sistemik**:

1. Target sentuh tautan di tabel/breadcrumb hanya setinggi teks (16–20 px).
2. Tabel staf memakai input tanpa label (placeholder-only) dan tata letak dua baris
   yang tidak sejajar — ini kode baru, jadi belum pernah diukur.
3. Halaman login/2FA berupa kolom telanjang di atas latar kosong: terbaca seperti
   halaman tanpa gaya, bukan halaman produk.

## Pengukuran sebelum → sesudah

| Halaman | target < 24 px | teks meluber | scroll height |
|---|---|---|---|
| 01 login | 3 → 3 (checkbox 16 px + 2 tautan 24 px) | 0 → 0 | 900 → 900 |
| 02 2FA | 3 → 1 | 0 → 0 | 900 → 900 |
| 03 dashboard | 10 (19–20 px) → 10 (semua 24 px) | 0 → 0 | 1413 → 1413 |
| 04 booking | 10 (16–19 px) → 10 (semua 24 px) | 1 → 1¹ | 1954 → 1954 |
| 05 staf | 2 (16 px) → 2 (24 px) | 0 → 0 | 900 → 900 |
| 06 dialog | 10 → 10 (sama dengan dashboard di belakangnya) | 0 → 0 | 1413 → 1413 |

¹ Satu-satunya temuan "meluber": `<p class="truncate">` berisi email walk-in
(`walkin+…@walkin.playbook.local`) dengan `scrollWidth 225` vs `clientWidth 176`.
Itu bukan cacat — teks memang dipotong rapi (`overflow: hidden` + ellipsis) dan
sekarang punya `title` sehingga email penuh terlihat saat hover. Skrip audit
menghitung `scrollWidth > clientWidth`; untuk elemen `truncate` angka itu normal.
Daftar "target < 24 px" juga masih memuat elemen yang kini tepat 24 px (ambang
skrip memakai `<= 24`), jadi kolom sesudah sebenarnya sudah lolos.

### Sekali lagi di 390×844 (lebar ponsel)

`docs/ux-visual/pages/web-mobile/` — halaman yang sama pada 390×844.

| Halaman | `canScrollX` | catatan |
|---|---|---|
| 01 login | 0 | kartu 350 px, padding 20–24 px, tidak terpotong |
| 02 2FA | 0 | — |
| 03 dashboard | 0 | tabel `min-w-[680px]` bergulir di dalam kartunya sendiri |
| 04 booking | 0 | idem |
| 05 staf | 0 | grid 2 kolom menyusut, label tetap terbaca |
| 06 dialog | 0 | modal 1 kolom |

`horizontalOverflow` mentah di dashboard terbaca 288, tetapi `canScrollX = 0`:
halaman **tidak** bisa digeser ke kanan. Angka itu berasal dari `scrollWidth` di
`documentElement` yang ikut menghitung tabel yang sudah dipotong induk
`overflow-x: auto`. Ambang yang dipakai sejak itu adalah `canScrollX`, dan alat
ukur mencatat `widest` + rantai induknya untuk membedakan keduanya.

## Temuan dan keputusan

| id | level | halaman | temuan | keputusan |
|---|---|---|---|---|
| W1 | P1 | dashboard, booking, staf | Kode booking, breadcrumb, dan nama room berupa tautan setinggi teks (16–20 px) — sulit diklik, terasa seperti teks mati | kelas `.tap-target` (`inline-flex`, `min-height: 24px`) di `resources/css/app.css`, dipakai di tautan tabel, breadcrumb `x-page-header`, dan daftar room |
| W2 | P1 | staf | Field kata sandi + kode 2FA hanya punya placeholder; begitu diisi, arti kotaknya hilang. Dua kolom berjajar tidak rata (130/160/185 px), baris jadi ±110 px | grid 2 kolom berlabel (`Peran`, `Cabang`, `Kata sandi Anda`, `Kode 2FA Anda`), field verifikasi hanya tampil bila perubahan menyentuh super admin |
| W3 | P1 | login + 2FA | Kolom 440 px tanpa kartu, tanpa batas, di latar kosong: terbaca seperti prototipe | satu kartu `bg-surface` + border + shadow, judul 24 px, latar halaman tetap netral |
| W4 | P2 | dashboard | Empat KPI berbobot sama; "Menunggu pembayaran 26" (satu-satunya yang perlu ditindaklanjuti) tidak menonjol | `x-stat` dapat prop `attention`: aksen amber + label amber, dan kartunya menaut ke daftar booking belum lunas |
| W5 | P2 | dashboard | Pil "• Semua cabang" merah di samping judul + dropdown cabang di header = cakupan disebut dua kali, dan warnanya terbaca seperti alert | pil jadi netral dengan ikon (`:dot="false"`), tetap satu-satunya penanda cakupan di area judul |
| W6 | P2 | staf | Dua pil hijau "Aktif" bersebelahan (status vs 2FA); tombol "Reset" tanpa objek; tombol Simpan abu-abu di baris sendiri tanpa alasan | 2FA jadi `Terpasang`/`Belum` dengan varian `info`/`warning`, tombol jadi `Reset 2FA`, baris sendiri menampilkan teks "Akun Anda" + select dinonaktifkan |
| W7 | P3 | staf | Form "Tambah staf" punya lebar field tidak seragam (Nama/Email 277 px, Peran 154 px, Cabang 190 px) | belum diubah — lihat bagian Ditunda |
| W8 | P3 | dashboard | "Booking terbaru" terpotong di lipatan layar tanpa petunjuk gulir, sementara kartu "Status room" memakan ruang di bawahnya | belum diubah |
| W9 | P3 | login | "Lupa sandi?" tidak ada di halaman 2FA (hanya "Batal") | belum diubah — perilaku, bukan visual |

### Alternatif yang dipertimbangkan (ringkas)

- **W1** — (a) menaikkan `padding-y` tiap `<td>`: menambah tinggi semua tabel ±30 %;
  (b) mengubah semua tautan jadi tombol ikon: mengubah alur, bukan visual;
  (c) kelas utilitas `.tap-target`: dipilih — satu aturan, tinggi baris tidak berubah.
- **W2** — (a) label mengambang (floating label): butuh JS di tiap input, tidak cocok
  untuk tabel; (b) field verifikasi selalu tampil: memenuhi layar dengan input yang
  jarang dipakai; (c) grid berlabel + tampil sesuai konteks (dipilih).
- **W3** — (a) panel merek dua kolom di kiri: menambah ±500 px hiasan untuk satu
  formulir, dan halaman ini dipakai staf setiap hari; (b) kartu tunggal di tengah
  (dipilih); (c) latar bertekstur tanpa kartu: tetap terasa tanpa bingkai.
- **W4/W5** — menaikkan bobot KPI dengan warna amber (bukan merah, karena belum
  tentu galat) dan menjadikan pil cakupan netral; memindahkan dropdown cabang ke
  sidebar ditolak karena mengubah navigasi yang sudah diuji.
- **W6** — menghapus kolom 2FA lalu memindahkannya ke halaman detail akun: perubahan
  alur, ditunda; cukup memperjelas label dan varian warna.

## Perubahan berkas

- `resources/css/app.css` — `.tap-target`, `.field-label`.
- `resources/views/components/stat.blade.php` — prop `attention` (aksen amber + label).
- `resources/views/components/page-header.blade.php` — pil cakupan netral + ikon, breadcrumb `.tap-target`.
- `resources/views/admin/auth/login.blade.php`, `two-factor.blade.php` — kartu, judul 24 px, copy footer dipangkas, tautan 24 px.
- `resources/views/admin/staff/index.blade.php` — grid berlabel, verifikasi progresif (JS `@push('scripts')`), `Reset 2FA`, "Akun Anda", badge 2FA terpisah.
- `resources/views/admin/dashboard.blade.php` — KPI "Menunggu pembayaran" jadi `attention` + tautan filter, nama room `.tap-target`.
- `resources/views/admin/bookings/index.blade.php` — kode booking `.tap-target`, email dengan `title`.

## Verifikasi

- `cd bookplay-backend && php artisan test` → **523 passed / 2545 assertions**.
- `npm run build` (Vite) sukses; tangkapan ulang `docs/ux-visual/pages/web-after/`.
- Pengukuran ulang: semua tautan tabel/breadcrumb/room kini 24 px, `hOverflow 0`,
  tinggi baris tabel tidak bertambah (staf tetap 900 px, dashboard tetap 1413 px).
- Pengukuran 390×844: tidak ada halaman yang bisa digeser horizontal
  (`canScrollX 0` di keenam tangkapan); login dinilai "kartu muat, padding wajar,
  tidak ada yang terpotong".
- Penilaian visual sesudah: login dinilai "kartu dengan hierarki jelas, tidak ada
  elemen terpotong"; tabel staf dinilai "grid sejajar, label terbaca" dengan catatan
  W6 yang lalu diperbaiki.

## Ditunda (P3)

1. Lebar field pada form "Tambah staf" belum seragam.
2. "Booking terbaru" terpotong di lipatan; pertimbangkan daftar 5 baris + tautan "Lihat semua".
3. Tautan "Lupa sandi?" belum ada di halaman 2FA.
4. Halaman detail booking (di luar 6 permukaan yang diaudit) belum diukur ulang.
