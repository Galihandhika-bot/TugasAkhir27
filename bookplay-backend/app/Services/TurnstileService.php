<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Verifikasi token Cloudflare Turnstile di sisi server (siteverify).
 *
 * Widget di aplikasi Android memuat halaman /api/v1/auth/turnstile-widget,
 * lalu token hasil tantangan dikirim bersama permintaan login.
 */
class TurnstileService
{
    /** Captcha hanya aktif kalau secret key sudah diisi di .env. */
    public function enabled(): bool
    {
        return filled(config('services.turnstile.secret_key'));
    }

    public function siteKey(): string
    {
        return (string) config('services.turnstile.site_key');
    }

    /**
     * Kirim token ke Cloudflare. Token sekali pakai dan berlaku sekitar 5 menit.
     */
    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        $token = trim((string) $token);

        if ($token === '' || strlen($token) > 2048) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post((string) config('services.turnstile.verify_url'), array_filter([
                    'secret' => (string) config('services.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]));

            if (! $response->successful()) {
                Log::warning('Turnstile siteverify HTTP error', ['status' => $response->status()]);

                return false;
            }

            $payload = $response->json();

            if (! is_array($payload) || ($payload['success'] ?? false) !== true) {
                Log::info('Turnstile verification rejected', [
                    'error_codes' => is_array($payload) ? ($payload['error-codes'] ?? null) : null,
                ]);

                return false;
            }

            $expected = (array) config('services.turnstile.expected_hostnames', []);
            if ($expected !== []) {
                $hostname = (string) ($payload['hostname'] ?? '');
                if (! in_array($hostname, $expected, true)) {
                    Log::warning('Turnstile hostname mismatch', ['hostname' => $hostname]);

                    return false;
                }
            }

            return true;
        } catch (\Throwable $exception) {
            Log::error('Turnstile verification failed', ['error' => $exception->getMessage()]);

            return false;
        }
    }
}
