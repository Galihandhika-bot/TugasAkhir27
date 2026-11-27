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

### Conventions
- Keep changes minimal and focused
- Follow existing code style in each module
- Do not commit secrets (.env)
