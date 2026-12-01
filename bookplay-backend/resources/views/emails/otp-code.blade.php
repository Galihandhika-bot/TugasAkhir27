@extends('emails.layouts.base', [
    'mailTitle' => match ($purpose ?? 'register') {
        'reset_password' => 'Kode atur ulang kata sandi',
        'admin_login' => 'Kode verifikasi masuk admin',
        'login' => 'Kode verifikasi masuk',
        default => 'Kode verifikasi',
    },
    'eyebrow' => 'Keamanan akun',
    'preheader' => 'Kode ' . $code . ' berlaku ' . $expiresInMinutes . ' menit. Jangan bagikan kode ini.',
    'footerNote' => 'Kode ini hanya berlaku sekali. Email ini dikirim otomatis dan tidak perlu dibalas.',
])

@section('content')
    <p class="pb-title" style="margin:0;font-family:'Segoe UI',Arial,sans-serif;font-size:22px;font-weight:600;line-height:1.3;color:#102A43;">
        {{ match ($purpose ?? 'register') {
            'reset_password' => 'Atur ulang kata sandi',
            'admin_login' => 'Masuk ke konsol admin',
            'login' => 'Masuk ke akun kamu',
            default => 'Verifikasi email kamu',
        } }}
    </p>

    <p style="margin:12px 0 0;font-family:'Segoe UI',Arial,sans-serif;font-size:14px;line-height:1.65;color:#4A5568;">
        Hai {{ $recipientName }},
        @if (($purpose ?? 'register') === 'reset_password')
            kami menerima permintaan untuk mengatur ulang kata sandi akun PlayBook kamu. Masukkan kode berikut di aplikasi.
        @elseif (($purpose ?? 'register') === 'admin_login')
            kami menerima percobaan masuk ke konsol admin PlayBook. Masukkan kode berikut di halaman verifikasi untuk melanjutkan.
        @elseif (($purpose ?? 'register') === 'login')
            kami menerima percobaan masuk ke akun PlayBook kamu. Masukkan kode berikut di aplikasi untuk melanjutkan.
        @else
            terima kasih sudah mendaftar di PlayBook. Masukkan kode berikut di aplikasi untuk menyelesaikan verifikasi.
        @endif
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 0;">
        <tr>
            <td align="center" style="background-color:#F7F9FC;border:1px solid #E4E9F0;border-radius:10px;padding:22px 16px;">
                <p style="margin:0;font-family:'Segoe UI',Arial,sans-serif;font-size:11px;letter-spacing:1.4px;text-transform:uppercase;color:#7B8794;">
                    Kode verifikasi
                </p>
                <p style="margin:8px 0 0;font-family:'Courier New',Courier,monospace;font-size:32px;font-weight:700;letter-spacing:10px;color:#102A43;">
                    {{ $code }}
                </p>
                <p style="margin:10px 0 0;font-family:'Segoe UI',Arial,sans-serif;font-size:12px;color:#7B8794;">
                    Berlaku {{ $expiresInMinutes }} menit sejak email ini dikirim
                </p>
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0 0;">
        <tr>
            <td style="background-color:#FBF1EF;border-left:3px solid #FF725E;border-radius:4px;padding:12px 14px;">
                <p style="margin:0;font-family:'Segoe UI',Arial,sans-serif;font-size:12px;line-height:1.6;color:#8A4B3F;">
                    <strong style="color:#7A3B30;">Jangan bagikan kode ini</strong> kepada siapa pun, termasuk orang yang mengaku sebagai petugas PlayBook.
                    @if (($purpose ?? 'register') === 'reset_password')
                        Kalau kamu tidak meminta atur ulang kata sandi, abaikan email ini — kata sandi lama tetap berlaku.
                    @elseif (($purpose ?? 'register') === 'login')
                        Kalau kamu tidak mencoba masuk, segera ganti kata sandi akunmu.
                    @else
                        Kalau kamu tidak merasa mendaftar, abaikan email ini.
                    @endif
                </p>
            </td>
        </tr>
    </table>
@endsection
