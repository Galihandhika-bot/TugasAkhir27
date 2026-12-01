# Brand & ikon aplikasi

Sumber logo: `logo-bp-source.jpg` (736×736, monogram B+P terang di latar `#1E1E1E`).

## Ikon peluncur Android

Aset yang dipakai aplikasi:

| Berkas | Fungsi |
|---|---|
`app/.../res/drawable/ic_launcher_foreground.png` | Lapisan depan adaptive icon (432px, monogram 52% → aman di safe zone 66dp) |
`app/.../res/drawable/ic_launcher_monochrome.png` | Ikon bertema Android 13+ (putih transparan, diwarnai sistem) |
`app/.../res/mipmap-*/ic_launcher.webp` | Ikon legacy 48–192px |
`app/.../res/mipmap-*/ic_launcher_round.webp` | Ikon legacy bulat |
`app/.../res/mipmap-anydpi-v26/ic_launcher*.xml` | Adaptive icon: background `@color/ic_launcher_background` (#1E1E1E) + foreground + monochrome |
`app/.../res/values/colors.xml` | `ic_launcher_background` = `#FF1E1E1E` |

## Membuat ulang ikon

```bash
python -m pip install pillow      # sekali saja
python docs/brand/make-app-icon.py
```

Skrip memisahkan monogram dari latar memakai ambang kecerahan (90–140), lalu menyusun
ulang di kanvas yang bersih sehingga tidak ada sisa kompresi JPEG di tepi huruf.
Sesudahnya build ulang aplikasi (`./gradlew assembleDebug`) dan install ulang agar
peluncur menyegarkan cache ikon.

## Aset logo terpadu (web + Android)

Sumber tunggal sekarang `docs/brand/make-brand-assets.py`:

```bash
python docs/brand/make-brand-assets.py
```

Menggunakan artwork resmi `docs/brand/logo-bp-source.jpg` apa adanya (monogram **BP** terang di latar `#1E1E1E`):

- Web: `bookplay-backend/public/brand/playbook-logo.png`, `playbook-logo-32.png`,
  `apple-touch-icon.png`, `favicon.png`, serta `public/favicon.ico`.
- Android: `drawable/ic_launcher_foreground.png`, `ic_launcher_monochrome.png`,
  dan `mipmap-*/ic_launcher[_round].webp`.

Sidebar admin, halaman login/OTP, halaman pembayaran, dan landing page memakai gambar
logo yang sama; ikon peluncur Android (adaptive, legacy, bulat, monochrome) dibuat dari
artwork yang sama sehingga identitas web dan aplikasi identik.
