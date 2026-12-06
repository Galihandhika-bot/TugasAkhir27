# UX Visual — Aplikasi Mobile BookPlay (admin + pelanggan)

Tanggal: 5 Desember 2026 · Perangkat: HP fisik 1080×2400 (Android, density 401)
Metode: tangkapan layar dari perangkat (`adb screencap`) + penilaian visual (`look_at_image`)
+ pembacaan kode Compose. Semua screenshot ada di `docs/ux-visual/pages/`.

## Ringkasan

Masalah utamanya bukan "kurang hiasan", tetapi **satu bahasa visual yang belum ada**:
semua layar memakai kartu bawaan Material yang identik, warna permukaan mengikuti
palet ungu default Material3 (bukan token BookPlay), aksi ditulis sebagai teks
polos ("Muat ulang", "Selesaikan pembayaran"), dan layar login tidak punya
penanda merek sama sekali. Itu yang membuat aplikasi terbaca seperti template AI,
terutama di admin.

## Temuan (sebelum perbaikan)

| id | level | layar | masalah | bukti |
|---|---|---|---|---|
| A1 | P1 | semua | Kartu/nav bar memakai `surfaceContainer` bawaan M3 → ungu-lavender, bukan netral BookPlay | `admin/01-dashboard.png`, `admin/11-more.png` |
| A2 | P1 | Dashboard admin | Error bahasa Inggris mentah "Unauthenticated." + 65–70% layar kosong; error sesi lama tetap tampil setelah login ulang | `admin/14-dashboard-auth.png` |
| A3 | P1 | Lainnya (admin) | 12 kartu identik setinggi ±100dp, chevron melayang, tombol keluar di bawah fold | `admin/11-more.png`, `admin/12-more-bottom.png` |
| A4 | P1 | Login admin | Tanpa merek, tanpa toggle sandi, tombol nonaktif abu-abu di atas abu-abu, 60% layar kosong | `admin/10-login.png` |
| A5 | P1 | Login admin (2FA) | Satu field teks generik, dua tautan pemulihan berjarak tak beraturan | `admin/13-login-2fa.png` |
| A6 | P1 | Profil pelanggan | Baris "Buka panel admin" terpotong navigation bar (kepadatan baris terlalu longgar) | `customer/profil.png` |
| A7 | P2 | Dashboard admin | Empat kartu KPI identik; label "belum ada pembanding" muncul dua kali seperti data | `admin/15-dashboard-reload.png` |
| A8 | P2 | Beranda pelanggan | Hero berisi slogan ("MULAI DARI SINI"), tiga kartu aksi hampir kosong, tautan "Selesaikan pembayaran" muncul di sebelah booking yang sudah lunas | `customer/01-dashboard.png` |
| A9 | P2 | Login pelanggan | Lencana teks "PLAYBOOK" kecil, judul 26sp bersaing dengan subjudul | kode `AuthScreen` (tanpa screenshot: sesi pelanggan tidak dikeluarkan) |
| A10 | P3 | Semua | Dua sistem warna (admin lavender vs pelanggan biru-putih) | `admin/01-dashboard.png` vs `customer/01-dashboard.png` |

## Perbaikan yang diterapkan

1. **Token warna (akar masalah A1/A10).** `ui/theme/Color.kt` sekarang mendefinisikan
   seluruh peran `surfaceContainer*`, `surfaceDim/Bright`, `surfaceTint` untuk tema
   terang dan gelap. Kartu, NavigationBar, dan dialog tidak lagi memakai ungu default
   Material. Ini satu perubahan yang memperbaiki semua layar.
2. **Komponen bersama** (`ui/components/Surfaces.kt`): `SectionCard`, `SectionHeader`,
   `MenuGroup`/`MenuRow` (ikon + chevron rata), `StatTile`, `BrandMark`,
   `PrimaryAction`, `InitialsAvatar`, `ScreenBottomPadding`. Semua layar yang diubah
   memakai komponen ini, jadi tidak ada lagi gaya tempelan per layar.
3. **Login admin ditulis ulang** (`AdminLoginScreen.kt`): monogram BookPlay + judul
   per langkah, field 10dp dengan toggle lihat sandi, aksi utama seragam, catatan
   keamanan, dan pesan error di dalam kartu merah lembut (bukan teks polos).
   Langkah 2FA memakai field monospace berjarak lebar dan menjelaskan masa berlaku kode.
4. **Login pelanggan**: penanda merek `BrandMark` + kata "PlayBook" menggantikan
   lencana teks; judul 22sp, subjudul 13sp. Toggle sandi sudah ada sebelumnya.
5. **Kerangka admin** (`AdminShell.kt`): top bar memakai monogram + "BookPlay Admin"
   dan hanya menampilkan cabang aktif (nama akun pindah ke menu), tab konten diberi
   padding bawah 28dp, dan semua ViewModel dimuat ulang saat `session.token` berganti
   sehingga error sesi lama tidak tertinggal.
6. **Menu Lainnya** menjadi daftar bergrup: identitas akun ringkas, grup
   **Operasional / Laporan / Organisasi / Sesi** dengan ikon dan chevron rata,
   sehingga tombol keluar tidak lagi terkubur di bawah fold.
7. **Dashboard admin**: satu kartu "Ringkasan hari ini" berisi dua angka utama
   (pendapatan & booking) dipisah garis, dua tile kecil (belum bayar, room terpakai)
   dengan keterangan yang bisa ditindaklanjuti, lalu rincian per cabang dalam satu
   kartu. Placeholder "belum ada pembanding" hanya muncul bila datanya ada.
8. **Pesan 401** dipetakan ke "Sesi admin berakhir. Masuk ulang untuk melanjutkan."
   (`AdminHttp.kt`) — tidak ada lagi teks Inggris mentah dari server.
9. **Beranda pelanggan**: hero slogan diganti baris aksi ringkas ("Pesan room" +
   "Cari room"), tile aksi 64dp tanpa ruang mati, dan tautan "Selesaikan pembayaran"
   hanya muncul untuk booking yang memang belum lunas.
10. **Profil pelanggan**: baris menu dirapatkan (14dp → 10dp) dan padding bawah 28dp
    supaya baris terakhir tidak menempel ke navigation bar.

## Verifikasi

| cek | hasil |
|---|---|
| `./gradlew assembleDebug` | BUILD SUCCESSFUL |
| unit test logika (5 kelas) | lulus |
| Dashboard admin sesudah | `pages/admin/20-dashboard-after.png` — tidak ada teks Inggris, tidak ada ungu default, tidak ada placeholder ganda |
| Menu Lainnya sesudah | `pages/admin/21-more-after.png` — daftar bergrup, ikon, chevron satu kolom |
| Beranda pelanggan sesudah | `pages/customer/home-after.png` — hero ringkas, tile 64dp, tanpa tautan bayar yang salah konteks |
| Login admin sesudah | `pages/admin/23-login-after.png` — **belum diverifikasi visual** (kuota baca gambar harian habis); keluar dari sesi admin dipastikan lewat `shared_prefs` |
| Profil pelanggan sesudah | `pages/customer/profil-after2.png` — baris dirapatkan; pemotongan visual belum dicek ulang dengan model gambar |

## Catatan & sisa pekerjaan

- Kuota `look_at_image` (20/hari) habis pada verifikasi terakhir, jadi dua screenshot
  terakhir (login admin, profil) belum dinilai ulang secara visual. Keduanya lolos
  kompilasi dan mengikuti komponen yang sama dengan layar yang sudah diverifikasi.
- Layar admin lain (Booking, Tiket, Transaksi, Ruangan, Pengguna) masih memakai pola
  kartu per baris; token warna baru membuatnya netral, tetapi kepadatan daftarnya
  belum diaudit satu per satu.
- Tile "Aksi cepat" di beranda bisa lebih padat lagi (56dp) bila ingin lebih ringkas.
- Login pelanggan masih menampilkan widget captcha; pertimbangkan menyembunyikannya di
  balik tautan "Verifikasi keamanan" agar formulir terasa lebih tenang.
