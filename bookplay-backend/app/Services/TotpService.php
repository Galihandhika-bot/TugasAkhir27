<?php

namespace App\Services;

/**
 * Implementasi TOTP (RFC 6238) yang kompatibel dengan Google Authenticator.
 *
 * Ditulis sendiri (tanpa dependency eksternal) karena library pihak ketiga tidak
 * tersedia di lingkungan build ini: HMAC-SHA1, 6 digit, langkah waktu 30 detik.
 */
class TotpService
{
    public const DIGITS = 6;

    public const PERIOD = 30;

    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** Secret acak 160-bit dalam base32 (32 karakter), format yang dipakai Google Authenticator. */
    public function generateSecret(int $length = 32): string
    {
        $bytes = random_bytes($length);

        return substr($this->base32Encode($bytes), 0, $length);
    }

    /** Kode 6 digit untuk time-slice tertentu (default sekarang). */
    public function code(string $secret, ?int $timeSlice = null): string
    {
        $slice = $timeSlice ?? $this->currentTimeSlice();
        $key = $this->base32Decode($secret);
        $binary = pack('N*', 0).pack('N*', $slice);
        $hash = hash_hmac('sha1', $binary, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        ) % (10 ** self::DIGITS);

        return str_pad((string) $value, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Cocokkan kode dengan toleransi satu langkah waktu ke belakang/maju
     * (mengakomodasi selisih jam perangkat).
     *
     * @return int|null Time-slice yang cocok, atau null bila kode tidak valid.
     */
    public function verify(string $secret, string $code, int $window = 1, ?int $now = null): ?int
    {
        $code = trim($code);

        if (! preg_match('/^\d{'.self::DIGITS.'}$/', $code)) {
            return null;
        }

        $current = $now ?? $this->currentTimeSlice();

        for ($offset = -$window; $offset <= $window; $offset++) {
            $slice = $current + $offset;
            if (hash_equals($this->code($secret, $slice), $code)) {
                return $slice;
            }
        }

        return null;
    }

    /** URI otpauth:// untuk QR code Google Authenticator. */
    public function provisioningUri(string $secret, string $account, string $issuer = 'PlayBook', string $issuerLabel = 'PlayBook Admin'): string
    {
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            rawurlencode($issuerLabel),
            rawurlencode($account),
            $secret,
            rawurlencode($issuer),
            self::DIGITS,
            self::PERIOD
        );
    }

    /** Secret base32 dikelompokkan per 4 karakter supaya mudah diketik manual. */
    public function formatSecretForDisplay(string $secret): string
    {
        return trim(chunk_split($secret, 4, ' '));
    }

    public function currentTimeSlice(): int
    {
        return (int) floor(time() / self::PERIOD);
    }

    /** Detik tersisa pada langkah waktu berjalan (untuk indikator waktu di UI). */
    public function secondsRemaining(): int
    {
        return self::PERIOD - (time() % self::PERIOD);
    }

    public function base32Encode(string $binary): string
    {
        $bits = '';
        foreach (str_split($binary) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        foreach (str_split($bits, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $encoded .= self::BASE32_ALPHABET[bindec($chunk)];
        }

        return $encoded;
    }

    public function base32Decode(string $encoded): string
    {
        $encoded = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $encoded) ?? '');
        $bits = '';

        foreach (str_split($encoded) as $char) {
            $position = strpos(self::BASE32_ALPHABET, $char);
            if ($position === false) {
                continue;
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }

        $binary = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $binary .= chr(bindec($byte));
            }
        }

        return $binary;
    }

    /** Kode pemulihan sekali pakai: ABCD-EFGH (tanpa karakter ambigu). */
    public function generateRecoveryCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return substr($code, 0, 4).'-'.substr($code, 4, 4);
    }
}
