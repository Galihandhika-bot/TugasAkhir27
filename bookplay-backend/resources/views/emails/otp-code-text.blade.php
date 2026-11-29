PlayBook - {{ ($purpose ?? 'register') === 'reset_password' ? 'Atur ulang kata sandi' : 'Verifikasi email' }}

Hai {{ $recipientName }},

{{ ($purpose ?? 'register') === 'reset_password'
    ? 'Kami menerima permintaan untuk mengatur ulang kata sandi akun PlayBook kamu. Masukkan kode berikut di aplikasi:'
    : 'Terima kasih sudah mendaftar di PlayBook. Masukkan kode berikut di aplikasi untuk menyelesaikan verifikasi:' }}

    {{ $code }}

Kode berlaku {{ $expiresInMinutes }} menit sejak email ini dikirim.

Jangan bagikan kode ini kepada siapa pun, termasuk yang mengaku petugas PlayBook.
{{ ($purpose ?? 'register') === 'reset_password'
    ? 'Kalau kamu tidak meminta atur ulang kata sandi, abaikan email ini - kata sandi lama tetap berlaku.'
    : 'Kalau kamu tidak merasa mendaftar, abaikan email ini.' }}

Email ini dikirim otomatis oleh sistem PlayBook.
