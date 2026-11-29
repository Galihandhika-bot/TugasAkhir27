# PlayBook Design System

Satu sumber kebenaran untuk admin web (Blade) dan aplikasi (Compose). Semua nilai diambil dari
`bookplay-backend/resources/css/app.css` (`@theme`) dan `app/.../ui/theme/*.kt`.

## 1. Prinsip

1. **Kepadatan yang jujur.** Dashboard admin padat informasi; tidak ada ruang kosong dekoratif.
2. **Satu pola, banyak tempat.** Header, tabel, form, aksi destruktif: satu bentuk, dipakai di semua halaman.
3. **Warna untuk makna, bukan hiasan.** Warna hanya menandai status/aksi, tidak untuk gradien.
4. **Teks menjelaskan, ikon membantu.** Ikon tanpa label hanya untuk aksi yang sudah sangat dikenal (tutup, kembali).
5. **Konsisten > kreatif.** Bila ragu, tiru pola yang sudah ada di halaman lain.

## 2. Token

### Warna (role)
| Token | Nilai | Pakai untuk |
|---|---|---|
| `surface` | #FFFFFF | card, tabel, form |
| `surface-sunken` | #F1F5F9 | header tabel, kelompok filter, hover baris |
| `background` | #F8FAFC | latar halaman |
| `border-subtle` | #E9EEF5 | garis card/tabel default |
| `border-strong` | #CBD5E1 | border input fokus, dashed empty state |
| `text-primary` | #182433 | judul, isi utama |
| `text-secondary` | #475569 | deskripsi, label |
| `text-muted` | #64748B | metadata, hint (kontras ≥ 4.5:1) |
| `primary` | #102A43 | aksi utama, sidebar brand |
| `secondary` | #FF725E | aksen, indikator aktif, tautan penting |
| `success/warning/error/info` | #16A34A / #D97706 / #DC2626 / #2563EB | hanya status |

Status **selalu** `chip` (`<x-badge>`) dengan dot + teks, tidak pernah hanya teks berwarna.

### Spasi
Skala 4pt: 4 / 8 / 12 / 16 / 20 / 24 / 32 / 40 / 48 / 64. Padding card = 20px, gap grid = 16px,
padding halaman = 16 mobile / 32 desktop.

### Radius
`sm 6px` input & badge · `md 10px` tombol & sel · `lg 16px` card & modal · `full` avatar/pill.

### Tipografi
| Peran | Ukuran | Berat | Catatan |
|---|---|---|---|
| Judul halaman | 24px (20 mobile) | 600 | tracking -0.011em |
| Judul section | 14px | 600 | header card |
| Body | 14px | 400 | line-height 1.55 |
| Metadata | 12px | 400 | `text-text-muted` |
| Angka uang/jumlah | 24px / 14px | 600 | `class="tnum"` (tabular) |
| Kode tiket | 13px | 500 | mono, tracking lebar |

### Elevasi
Hanya dua: `shadow-sm` (border 1px + hairline) untuk card; `shadow-lg` untuk popover/modal.
Tidak ada shadow berwarna atau bertumpuk.

### Gerak
120ms hover/press · 180ms expand · 240ms modal. Easing `ease-out`. Hormati `prefers-reduced-motion`.

## 2b. Fokus & state

- **Aksi** (tautan, tombol): outline coral 2px, offset 2px.
- **Isian teks** (input, select, textarea): outline navy 2px — fokus pada input tidak boleh terbaca sebagai galat.
- **Galat** hanya ditandai border `error` + pesan di bawah field, bukan dengan warna fokus.
- **Disabled**: opasitas 50% + `pointer-events: none`, tanpa efek hover.

## 3. Komponen wajib

| Komponen | File | Aturan |
|---|---|---|
| Page header | `components/page-header.blade.php` | Selalu: judul + deskripsi 1 baris + slot `actions` |
| Card | `components/card.blade.php` | Flat, `title` opsional, slot `actions` di kanan |
| Stat | `components/stat.blade.php` | Label uppercase 12px, nilai tabular, delta opsional |
| Badge | `components/badge.blade.php` | `variant` = success/warning/danger/info/brand/neutral |
| Field | `components/field.blade.php` | Label + kontrol + error inline + hint |
| Empty state | `components/empty-state.blade.php` | Ikon, judul, penjelasan, 1 aksi |
| Button | `components/app-button.blade.php` | primary / brand / secondary / ghost / danger / success / warning / info · ukuran sm 32px, md 36px, lg 44px · radius 6px, tanpa colored shadow |
| Icon | `components/icon.blade.php` | Satu keluarga, stroke 1.75, ukuran 16/20/24 |

## 4. Pola halaman

### Index
`page-header` (judul + tombol tambah) → filter bar dalam card (search dulu, lalu filter, reset bila aktif)
→ tabel dalam card tanpa padding (header `surface-sunken`, baris hover) → pagination.
Kolom angka rata kanan + `tnum`. Kolom aksi rata kanan, ikon 16px.

### Form
Dua kolom di ≥1024px (utama 2/3, samping 1/3). Tiap grup dalam `card` berjudul. Aksi simpan di
sticky bar bawah, `Batal` di kiri tombol simpan. Error di bawah field. Teks bantuan 12px.

### Detail
Header dengan tombol kembali + chip status. Ringkasan kunci di grid 2–3 kolom, lalu timeline/aktivitas.

### Destruktif
Selalu dialog konfirmasi dengan nama objek disebut. Tombol destruktif `variant="danger"`, bukan merah terang.
Aksi utama memakai `variant="primary"` (navy) atau `brand` (coral); jangan mencampur keduanya dalam satu baris aksi.

## 5. Anti pola (dilarang)

- Gradient ungu–biru, blob/aurora, glassmorphism, emoji sebagai ikon navigasi.
- Semua card identik dengan ikon bulat di tengah; teks pemasaran kosong.
- Border-radius 24px pada semua elemen, shadow tebal, animasi dekoratif.
- Bahasa campur aduk Inggris–Indonesia dalam satu layar.
- Angka tidak rata kanan pada tabel nominal.

## 6. Copywriting

- Bahasa Indonesia, sentence case, tanpa tanda seru ganda.
- Tombol = kata kerja: "Simpan room", "Kirim ulang struk", "Batalkan booking".
- Error = apa yang salah + cara memperbaiki: "Harga per jam wajib diisi dan minimal Rp0."
- Rupiah: `Rp1.250.000`. Tanggal: `12 Nov 2026`. Jam: `14:00`.
