<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode Verifikasi PlayBook</title>
</head>
<body style="margin:0;padding:24px;background:#f3f5f8;font-family:Arial,Helvetica,sans-serif;color:#0f2035;">
    <div style="max-width:480px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">
        <h1 style="margin:0 0 8px;font-size:22px;color:#0f2035;">Verifikasi Email</h1>
        <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
            Hai {{ $recipientName }}, gunakan kode berikut untuk menyelesaikan pendaftaran akun PlayBook.
        </p>
        <p style="margin:0 0 8px;font-size:34px;font-weight:bold;letter-spacing:8px;color:#f2683c;text-align:center;">
            {{ $code }}
        </p>
        <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
            Kode ini berlaku selama {{ $expiresInMinutes }} menit.
        </p>
        <p style="margin:16px 0 0;font-size:13px;line-height:1.6;color:#8a94a6;">
            Jangan bagikan kode ini kepada siapa pun. Jika Anda tidak merasa mendaftar di PlayBook, abaikan email ini.
        </p>
    </div>
</body>
</html>
