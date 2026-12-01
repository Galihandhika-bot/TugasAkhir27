@php
    $purposeKey = $purpose ?? 'register';
@endphp
PlayBook - {{ match ($purposeKey) { 'reset_password' => 'Atur ulang kata sandi', 'admin_login' => 'Kode masuk admin', 'login' => 'Kode verifikasi masuk', default => 'Verifikasi email' } }}

Hai {{ $recipientName }},

{{ match ($purposeKey) {
    'reset_password' => 'Kami menerima permintaan untuk mengatur ulang kata sandi akun PlayBook kamu. Masukkan kode berikut di aplikasi:',
    'admin_login' => 'Kami menerima percobaan masuk ke konsol admin PlayBook. Masukkan kode berikut di halaman verifikasi:',
    'login' => 'Kami menerima percobaan masuk ke akun PlayBook kamu. Masukkan kode berikut di aplikasi untuk melanjutkan:',
    default => 'Terima kasih sudah mendaftar di PlayBook. Masukkan kode berikut di aplikasi untuk menyelesaikan verifikasi:',
} }}

    {{ $code }}

Kode berlaku {{ $expiresInMinutes }} menit sejak email ini dikirim.

Jangan bagikan kode ini kepada siapa pun, termasuk yang mengaku petugas PlayBook.
{{ match ($purposeKey) {
    'reset_password' => 'Kalau kamu tidak meminta atur ulang kata sandi, abaikan email ini - kata sandi lama tetap berlaku.',
    'admin_login' => 'Kalau kamu tidak mencoba masuk ke admin, segera ganti kata sandi dan beri tahu super admin.',
    'login' => 'Kalau kamu tidak mencoba masuk, segera ganti kata sandi akunmu.',
    default => 'Kalau kamu tidak merasa mendaftar, abaikan email ini.',
} }}

Email ini dikirim otomatis oleh sistem PlayBook.
