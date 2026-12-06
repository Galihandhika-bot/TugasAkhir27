# AGENTS.md

## Project: BookPlay

Platform booking ruang PlayStation: pelanggan (Android), admin web, backend Laravel REST API, payment Midtrans.

### Structure
- `app/` — Android app (Kotlin, Jetpack Compose/Views)
- `bookplay-backend/` — Laravel backend + admin web
- `PRD.md` — product requirements

### Tech stack
- Mobile: Kotlin, Gradle (KTS), Android
- Backend: Laravel (PHP, Composer), MySQL, REST API
- Payment: Midtrans

### Commands
- Backend: `cd bookplay-backend; composer install; php artisan serve`
- Android: open `app/` in Android Studio, `./gradlew assembleDebug`
- Tests: `cd bookplay-backend; php artisan test`
- Tunnel ke HP lewat USB: `start-usb-tunnel.bat` (adb reverse, URL `http://localhost:8000/api/v1/`)
- Tunnel lewat ngrok (Wi-Fi, tanpa USB): `use-ngrok.bat` — membaca URL tunnel aktif dari
  `http://127.0.0.1:4040`, menulisnya ke `app/local.properties`, lalu build + install.
  Jalankan ulang setiap ngrok di-restart karena URL gratisnya berubah.
- `-PBOOKPLAY_API_BASE_URL=...` saat build **menang** atas `local.properties`.

### Conventions
- Keep changes minimal and focused
- Follow existing code style in each module
- Do not commit secrets (.env)
