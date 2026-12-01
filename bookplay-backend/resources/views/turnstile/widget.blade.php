<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi keamanan</title>
    <style>
        :root { color-scheme: light dark; }
        html, body {
            margin: 0;
            padding: 0;
            background: transparent;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        body { padding: 2px 0; }
        #captcha { display: flex; justify-content: center; }
        #note {
            margin: 6px 0 0;
            font-size: 12px;
            line-height: 16px;
            text-align: center;
            color: #6b7280;
        }
        #note[data-state="ok"] { color: #15803d; }
        #note[data-state="error"] { color: #b91c1c; }
        @media (prefers-color-scheme: dark) {
            #note { color: #9ca3af; }
            #note[data-state="ok"] { color: #4ade80; }
            #note[data-state="error"] { color: #f87171; }
        }
    </style>
</head>
<body>
    <div id="captcha"></div>
    <p id="note" data-state="idle">Menyiapkan verifikasi…</p>

    <script>
        (function () {
            var note = document.getElementById('note');
            var widgetId = null;

            function setNote(text, state) {
                note.textContent = text;
                note.dataset.state = state || 'idle';
            }

            // Jembatan ke aplikasi Android (WebView.addJavascriptInterface).
            function bridgeToken(token) {
                if (window.AndroidTurnstile && token) {
                    window.AndroidTurnstile.postToken(token);
                }
            }

            function bridgeError(message) {
                if (window.AndroidTurnstile) {
                    window.AndroidTurnstile.postError(message);
                }
            }

            // Captcha dimatikan di server (secret key kosong): aplikasi boleh login tanpa token.
            function bridgeDisabled() {
                if (window.AndroidTurnstile && window.AndroidTurnstile.postDisabled) {
                    window.AndroidTurnstile.postDisabled();
                }
            }

            window.__turnstileToken = '';
            window.__onTurnstileSuccess = function (token) {
                // Hindari kirim ganda kalau Cloudflare memanggil callback lebih dari sekali.
                if (!token || token === window.__turnstileToken) return;
                window.__turnstileToken = token;
                setNote('Verifikasi berhasil. Tekan Masuk untuk melanjutkan.', 'ok');
                bridgeToken(token);
            };

            // Tantangan hanya berjalan sekali per ketukan pengguna (execution: execute),
            // jadi tidak ada verifikasi berulang tanpa aksi.
            var executed = false;
            window.__executeTurnstile = function () {
                // Sekali per pemuatan halaman: tidak ada tantangan berulang.
                if (widgetId === null || executed) return;
                executed = true;
                setNote('Memeriksa…', 'idle');
                try {
                    turnstile.execute(widgetId);
                } catch (error) {
                    setNote('Verifikasi gagal dimulai. Ketuk "Muat ulang captcha".', 'error');
                    bridgeError('captcha_execute_failed');
                }
            };
            window.__onTurnstileError = function (code) {
                window.__turnstileToken = '';
                setNote('Verifikasi gagal dimuat. Ketuk "Muat ulang captcha".', 'error');
                bridgeError('captcha_error_' + code);
            };
            window.__onTurnstileExpired = function () {
                window.__turnstileToken = '';
                setNote('Verifikasi kedaluwarsa. Muat ulang captcha.', 'error');
                bridgeError('captcha_expired');
            };

            var siteKey = @json($siteKey);

            window.onTurnstileReady = function () {
                if (!siteKey) {
                    setNote('Verifikasi keamanan belum aktif di server.', 'idle');
                    bridgeDisabled();
                    return;
                }

                try {
                    widgetId = turnstile.render('#captcha', {
                        sitekey: siteKey,
                        size: 'flexible',
                        appearance: 'always',
                        execution: 'execute',
                        retry: 'never',
                        callback: window.__onTurnstileSuccess,
                        'error-callback': window.__onTurnstileError,
                        'expired-callback': window.__onTurnstileExpired,
                        'timeout-callback': window.__onTurnstileExpired
                    });
                    setNote('Menunggu ketukan verifikasi…', 'idle');
                } catch (error) {
                    setNote('Verifikasi gagal dimuat.', 'error');
                    bridgeError('captcha_render_failed');
                }
            };
        })();
    </script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=onTurnstileReady&render=explicit" async defer></script>
</body>
</html>
