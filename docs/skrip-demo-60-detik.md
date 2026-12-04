# Skrip demo 60 detik (G6/G7)

Dokumen kerja untuk butir **A8/B4**. Skrip ini yang dilatih 3× sebelum sidang
(`docs/sisa-pekerjaan.md` B4). Timing diambil dari latihan di **M2102J20SG**
(Android 12/MIUI 13) + backend `127.0.0.1:8000` lewat `adb reverse`, 2026-12-04.

## 1. Prasyarat sebelum tampil

| # | Hal | Perintah / bukti |
|---|---|---|
| 1 | Backend hidup | `cd bookplay-backend; php artisan serve` → `http://127.0.0.1:8000` |
| 2 | Queue worker (email struk/notifikasi) | `php artisan queue:work --tries=3 --timeout=120` |
| 3 | Scheduler (auto check-out) | `php artisan schedule:work` |
| 4 | Tunnel USB kedua HP | `start-usb-tunnel.bat` (atau `adb reverse tcp:8000` + `tcp:8080`) |
| 5 | APK sesuai URL final | `./gradlew :app:assembleDebug -PBOOKPLAY_API_BASE_URL=http://localhost:8000/api/v1/`, lalu `adb install -r` |
| 6 | Akun demo | customer `hp-test@playbook.local`, admin `demo.admin@playbook.local` (2FA) |
| 7 | Data demo | lihat §2 — jadwal **sedang berjalan**, bukan yang sudah lewat |
| 8 | Cadangan | APK backup + video demo 60 detik di folder yang sama (`B3`) |

**Jebakan yang sudah pernah menggigit**

- Jadwal yang sudah lewat → scheduler menutup tiket dalam ≤1 menit → tab **Sedang main**
  kosong. Selalu pakai slot yang sedang berjalan.
- `KEYCODE_BACK` di layar admin sekarang menutup detail → layar → baru keluar app
  (`BackHandler`). Tetap hindari back berlebih saat demo.
- Tombol "← Kembali ke menu" ada di area gulir; kalau tidak terlihat, pakai back sistem.
- Keyboard menutup sebagian tombol; tutup keyboard dulu (`KEYCODE_BACK` sekali) sebelum tap
  tombol bawah.

## 2. Menyiapkan data demo (sekali, sebelum tampil)

Satu booking **sedang berjalan** yang sudah lunas + tiket siap scan:

```bash
cd bookplay-backend
php artisan tinker --execute='
use App\Models\{Booking, Transaction, Ticket, Room, User};
$room = Room::where("branch_id",1)->where("status","available")->firstOrFail();
$user = User::where("email","hp-test@playbook.local")->firstOrFail();
$start = now()->copy()->subMinutes(5)->format("H:i");
$end   = now()->copy()->addMinutes(115)->format("H:i");
$b = Booking::factory()->confirmed()->create([
  "user_id"=>$user->id,"room_id"=>$room->id,"branch_id"=>1,
  "booking_date"=>now()->toDateString(),"start_time"=>$start,"end_time"=>$end,
  "duration_hours"=>2,"room_price_per_hour"=>$room->price_per_hour,
  "total_amount"=>$room->price_per_hour*2,
]);
Transaction::query()->create(["booking_id"=>$b->id,"payment_status"=>"paid",
  "payment_method"=>"cash_at_counter","amount"=>$b->total_amount,"paid_at"=>now()]);
Ticket::query()->create(["booking_id"=>$b->id,"status"=>"paid"]);
echo $b->booking_code;'
```

Catat `booking_code` (mis. `BK-9040185918`) — itu yang diketik/dipindai saat demo.

## 3. Timeline 60 detik

| Detik | Layar | Aksi | Target |
|---|---|---|---|
| 0–3 | Laptop | Buka web admin, tunjukkan Dashboard hari ini | 3 |
| 3–12 | **HP A (customer)** | Sudah login → pilih room → tanggal/jam → F&B (1 item) → **Pesan** | 9 |
| 12–20 | HP A | Pilih **Cash di kasir/QRIS** → bayar → **QR tiket tampil** | 8 |
| 20–28 | **HP B (admin)** | Login admin (email + kata sandi) → **kode TOTP** | 8 |
| 28–38 | HP B | Tab **Scan** → arahkan kamera ke QR HP A (atau ketik kode) → kartu rincian | 10 |
| 38–44 | HP B | **Check-in sekarang** → konfirmasi → banner "Check-in berhasil." | 6 |
| 44–49 | HP B | Tab **Tiket** → **Sedang main** → tiket muncul | 5 |
| 49–58 | HP B | Buka tiket → **Check-out sekarang** → konfirmasi → "Check-out berhasil." | 9 |
| 58–60 | Laptop | Tab Laporan → Booking/Pendapatan hari ini bertambah | 2 |

Total anggaran **60 detik**; latihan harus ≤60 tanpa membaca catatan.

## 4. Timing terukur (latihan 2026-12-04, M2102J20SG)

| Langkah | Waktu server | Catatan UI |
|---|---|---|
| Login admin → layar TOTP | 885 ms | layar TOTP muncul ±1–2 dtk setelah **Lanjut** |
| Kirim TOTP → Dashboard | 200 | pindah layar ±1–2 dtk |
| Cari tiket (`check-in/lookup`) | 528–541 ms | rincian + "Tiket siap check-in." |
| Check-in | 563–590 ms | "Check-in berhasil." + "Tiket sudah terpakai." |
| Pindah tab Tiket (`stage=playing`) | 538–547 ms | langsung "1 tiket", tanpa Muat ulang |
| Check-out | server 200 | sempat gagal parse di klien (bug, sudah diperbaiki); uji ulang tertunda |

Angka di atas ±1–2 detik lebih lambat dari target manusia karena otomasi memakai
`sleep` + dump; pada demo manual beat 20–44 detik realistis.

## 5. Jika ada yang gagal saat tampil

| Gejala | Tindakan cepat |
|---|---|
| Kamera tidak membaca QR | Ketik `booking_code` di kolom **Kode tiket / booking** → **Cari tiket** (fallback resmi) |
| Layar error "Unauthenticated." | Tutup pesan → **Mulai ulang login** admin → TOTP baru |
| Tiket tidak muncul di Tiket | Tap tab **Tiket** sekali lagi (auto-refresh) atau **Muat ulang** |
| Ngrok mati | Pakai `localhost` + `start-usb-tunnel.bat`, atau putar **video demo 60 detik** |
| Aplikasi crash | Pasang **APK cadangan** yang sudah terpasang di folder demo |

## 6. Catatan latihan

| Tanggal | Perangkat | Bagian yang dijalankan | Hasil |
|---|---|---|---|
| 2026-12-04 | M2102J20SG (Android 12) | Login admin + TOTP, Scan (manual), check-in, Tiket **Sedang main**, check-out (server) | Lulus; check-out UI menemukan bug parse lalu diperbaiki; uji ulang klien tertunda |
| 2026-12-04 | M2103K19PG (Android 11) | Login admin + TOTP, Scan (manual), check-in, Dashboard live | Lulus (Tahap 8.7) |
| — | dua HP + laptop | Latihan penuh 3× | **belum** — butir A8/B4 |

## 7. Checklist H-1

- [ ] URL API final terkunci (`B1`), APK final + cadangan (`B2`, `B3`).
- [ ] Data demo dibuat **30 menit sebelum tampil** (slot sedang berjalan).
- [ ] Kedua HP: izin kamera & notifikasi aktif, baterai >50%, mode jangan ganggu mati.
- [ ] Laptop: backend, queue, scheduler, tunnel jalan; tab Laporan sudah dimuat.
- [ ] Rekam sekali latihan terakhir sebagai video cadangan.
