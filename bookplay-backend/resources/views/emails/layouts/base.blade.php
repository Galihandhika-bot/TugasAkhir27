<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light only">
    <title>{{ $mailTitle ?? 'PlayBook' }}</title>
    <style>
        body { margin: 0; padding: 0; }
        table { border-collapse: collapse; }
        img { border: 0; line-height: 100%; }
        @media (max-width: 600px) {
            .pb-shell { width: 100% !important; }
            .pb-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .pb-title { font-size: 20px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#F4F6F9;">
{{-- Preheader: teks kecil yang muncul di daftar email, tidak terlihat di badan email. --}}
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#F4F6F9;opacity:0;">
    {{ $preheader ?? '' }}
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F4F6F9;">
    <tr>
        <td align="center" style="padding:28px 12px;">

            <table role="presentation" class="pb-shell" width="560" cellpadding="0" cellspacing="0"
                   style="width:560px;max-width:560px;background-color:#FFFFFF;border:1px solid #E4E9F0;border-radius:10px;overflow:hidden;">

                {{-- Header brand --}}
                <tr>
                    <td class="pb-pad" style="padding:22px 32px;border-bottom:1px solid #EEF1F6;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td width="36" valign="middle">
                                    <div style="width:32px;height:32px;background-color:#102A43;border-radius:8px;color:#FFFFFF;font-family:'Segoe UI',Arial,sans-serif;font-size:15px;font-weight:700;line-height:32px;text-align:center;">
                                        P
                                    </div>
                                </td>
                                <td valign="middle" style="padding-left:10px;">
                                    <p style="margin:0;font-family:'Segoe UI',Arial,sans-serif;font-size:15px;font-weight:700;color:#102A43;letter-spacing:-0.2px;">
                                        PlayBook
                                    </p>
                                    <p style="margin:2px 0 0;font-family:'Segoe UI',Arial,sans-serif;font-size:11px;color:#7B8794;">
                                        {{ $eyebrow ?? 'Booking ruang PlayStation' }}
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Isi email --}}
                <tr>
                    <td class="pb-pad" style="padding:28px 32px;">
                        @yield('content')
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td class="pb-pad" style="padding:18px 32px 24px;border-top:1px solid #EEF1F6;">
                        <p style="margin:0 0 6px;font-family:'Segoe UI',Arial,sans-serif;font-size:11px;line-height:1.6;color:#8A94A6;">
                            {{ $footerNote ?? 'Email ini dikirim otomatis oleh sistem PlayBook. Mohon jangan membalas ke alamat pengirim.' }}
                        </p>
                        <p style="margin:0;font-family:'Segoe UI',Arial,sans-serif;font-size:11px;line-height:1.6;color:#8A94A6;">
                            {{ $helpNote ?? 'Butuh bantuan? Balas email ini, tim PlayBook akan membantu.' }}
                        </p>
                    </td>
                </tr>
            </table>

            <p style="margin:14px 0 0;font-family:'Segoe UI',Arial,sans-serif;font-size:11px;color:#9AA5B4;">
                PlayBook &middot; Booking ruang PlayStation
            </p>
        </td>
    </tr>
</table>
</body>
</html>
