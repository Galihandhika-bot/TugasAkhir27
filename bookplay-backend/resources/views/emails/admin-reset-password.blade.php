@extends('emails.layouts.base', [
    'mailTitle' => 'Atur ulang kata sandi admin',
    'eyebrow' => 'PlayBook Admin',
    'preheader' => 'Tautan atur ulang kata sandi admin berlaku ' . $expiresInMinutes . ' menit.',
    'footerNote' => 'Email ini hanya dikirim ke admin PlayBook. Kalau kamu tidak merasa meminta atur ulang kata sandi, segera hubungi pemilik sistem.',
    'helpNote' => 'Butuh bantuan? Hubungi pemilik sistem PlayBook untuk verifikasi manual.',
])

@section('content')
    <p class="pb-title" style="margin:0;font-family:'Segoe UI',Arial,sans-serif;font-size:22px;font-weight:600;line-height:1.3;color:#102A43;">
        Atur ulang kata sandi admin
    </p>
    <p style="margin:12px 0 0;font-family:'Segoe UI',Arial,sans-serif;font-size:14px;line-height:1.65;color:#4A5568;">
        Hai {{ $name }}, kami menerima permintaan atur ulang kata sandi untuk akun admin
        <strong style="color:#102A43;">{{ $email }}</strong>. Tautan di bawah hanya bisa dipakai sekali.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 0;">
        <tr>
            <td style="background-color:#102A43;border-radius:8px;">
                <a href="{{ $url }}"
                   style="display:inline-block;padding:12px 22px;font-family:'Segoe UI',Arial,sans-serif;font-size:14px;font-weight:600;color:#FFFFFF;text-decoration:none;">
                    Buat kata sandi baru
                </a>
            </td>
        </tr>
    </table>

    <p style="margin:16px 0 0;font-family:'Segoe UI',Arial,sans-serif;font-size:12px;line-height:1.65;color:#7B8794;">
        Tautan berlaku {{ $expiresInMinutes }} menit. Kalau kamu tidak meminta perubahan ini, abaikan email ini — kata sandi lama tetap berlaku.
    </p>

    <p style="margin:18px 0 0;font-family:'Segoe UI',Arial,sans-serif;font-size:11px;line-height:1.6;color:#8A94A6;">
        Tombol tidak berfungsi? Salin tautan berikut ke browser:<br>
        <span style="color:#4A5568;word-break:break-all;">{{ $url }}</span>
    </p>
@endsection
