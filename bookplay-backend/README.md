<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Local Android device

When testing from a physical Android device, start the API server on all host
interfaces so the device can reach it over Wi-Fi:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

The device and development computer must be on the same network. If the
computer's Wi-Fi address changes, rebuild the Android app with
`-PBOOKPLAY_API_BASE_URL=http://<host-ip>:8000/api/v1`.

## Real-time admin bookings

The admin bookings page listens for new mobile bookings through Laravel Reverb
on the private `channel.admin.bookings` channel. Run Reverb alongside Laravel:

```bash
php artisan reverb:start --host=0.0.0.0 --port=8080
```

Keep the Laravel web server and Reverb process running. When a mobile booking
is created, the admin bookings table updates and shows a notification without
refreshing the page.

## Email OTP verification

New mobile accounts are created with the `pending` status and must confirm a
6-digit code sent to the registered email address before they can log in.
The code expires after 10 minutes, allows up to 5 attempts, and can be resent
after a 60 second cooldown. Configuration lives in `config/otp.php`.

| Method | Endpoint | Body |
| --- | --- | --- |
| POST | `/api/v1/auth/register` | `name`, `email`, `password`, `password_confirmation` |
| POST | `/api/v1/auth/verify-otp` | `email`, `code` |
| POST | `/api/v1/auth/resend-otp` | `email` |

`register` responds with `201` and `{ data: { email, expires_in, resend_cooldown } }`
without a token. `verify-otp` responds with `{ data: { user, token } }`. Login
returns `422` with `error: email_not_verified` while the account is still pending.

```bash
curl -X POST http://localhost:8000/api/v1/auth/register \
  -H "Accept: application/json" \
  -d "name=Mobile User" -d "email=user@example.com" \
  -d "password=password123" -d "password_confirmation=password123"
```

### Sending real email

The default `MAIL_MAILER=log` writes the email body (including the code) to
`storage/logs/laravel.log`, which is the intended local development flow. To
deliver codes to a real inbox, configure SMTP:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your-smtp-user
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="PlayBook"
```

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
