# Diagram arsitektur BookPlay

Bahan **C1** untuk BAB 4. Berkas gambar siap tempel:
**`docs/diagrams/arsitektur-bookplay.svg`** (1200×900, sudah diperiksa tata letaknya).
Untuk Word/LibreOffice, ekspor SVG ke PNG 2× agar tidak pecah:

```bash
# Windows (Chrome/Edge headless)
"C:/Program Files/Google/Chrome/Application/chrome.exe" --headless=new --disable-gpu \
  --window-size=2400,1800 --screenshot=docs/diagrams/arsitektur-bookplay.png \
  "file:///C:/TA27/docs/diagrams/arsitektur-bookplay.svg"
```

## Yang digambarkan

| Lapis | Isi |
|---|---|
| Klien | Aplikasi pelanggan (Compose/MVVM/Room), aplikasi admin (15 layar + TOTP + CameraX), web admin (Blade + Tailwind) |
| Backend | Laravel 13: route `/api/v1`, middleware `auth:sanctum` · `admin` · `admin.2fa` · `api.branch.scope`, pola Controller → FormRequest → Service → Policy → Eloquent, idempotency, scheduler auto check-out, queue email, audit log |
| Data | MySQL satu database, pemisahan lewat `branch_id` + `BranchContext` |
| Eksternal | Midtrans Snap + webhook SHA-512, SMTP (OTP & invoice), Google Sign-In |

Tiga hal yang ingin ditonjolkan di sidang:

1. **Satu backend melayani tiga klien** dengan mekanisme autentikasi berbeda:
   token Sanctum ability `customer` (aplikasi pelanggan), token ability `admin` + TOTP
   (aplikasi admin), dan sesi + CSRF (web admin).
2. **Pemisahan cabang terjadi di server**, bukan di tampilan: `api.branch.scope` +
   `SetApiActiveBranch` mengisi `BranchContext`, lalu Policy menolak akses lintas cabang
   dengan 403 (bukan 404, agar tidak membocorkan keberadaan data).
3. **Konsistensi transaksi** dijaga di backend: idempotency key, `lockForUpdate` untuk
   stok F&B dan check-in, serta scheduler yang menutup sesi lewat jam selesai.

## Sumber (mermaid)

Kalau perlu versi yang bisa diubah, tempel blok ini ke <https://mermaid.live>:

```mermaid
flowchart TB
    subgraph K["Klien"]
        A["Aplikasi Pelanggan<br/>Kotlin · Compose · Room<br/>token Sanctum (customer)"]
        B["Aplikasi Admin<br/>Compose · 15 layar<br/>token admin + TOTP"]
        C["Web Admin<br/>Blade · Tailwind<br/>sesi + OTP email"]
    end

    subgraph S["Backend Laravel 13 — /api/v1"]
        M["Middleware<br/>auth:sanctum · admin · admin.2fa · api.branch.scope"]
        L["Controller → FormRequest → Service → Policy → Eloquent"]
        J["Scheduler: bookings:auto-checkout"]
        Q["Queue: invoice email (PDF)"]
        G["Audit: activity_logs"]
    end

    D[("MySQL — satu database<br/>branch_id + BranchContext")]
    P["Midtrans Snap<br/>webhook SHA-512"]
    E["SMTP: OTP + invoice"]
    I["Google Sign-In"]

    A -->|JSON/HTTPS| M
    B -->|JSON/HTTPS| M
    C -->|HTTP sesi + CSRF| L
    M --> L
    L --> D
    L --> P
    P -->|webhook| L
    L --> Q
    Q --> E
    L --> I
    J --> D
    L --> G
```

## Catatan angka

- Route admin API: **80** (7 auth + 73 operasional), `php artisan route:list --path=api/v1/admin`.
- Pemetaan menu → endpoint: `docs/pemetaan-menu-endpoint.md`.
- Bukti pembatasan cabang: `docs/bukti-uji-negatif.md` poin 3–4.
