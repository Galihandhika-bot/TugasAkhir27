<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Pengaturan aplikasi yang aman diubah admin (informasi, bukan aturan uang).
 *
 * Nilai disimpan di tabel `settings` sebagai key/value sehingga penambahan
 * pengaturan baru tidak memerlukan migrasi kolom. Tidak ada cache di memori:
 * tabel ini hanya berisi beberapa baris, dan pembacaan langsung membuat
 * perubahan dari halaman admin langsung terlihat pada permintaan berikutnya.
 */
class AppSettings
{
    /** Nilai bawaan dipakai bila baris belum ada di database. */
    public const DEFAULTS = [
        'business_name' => 'PlayBook',
        'contact_phone' => '',
        'contact_email' => '',
        'cancellation_policy' => 'Booking dapat dibatalkan selama tiket belum dipindai di kasir. Stok F&B dikembalikan otomatis saat pembatalan.',
        'checkin_policy' => 'Datang paling lambat 30 menit sebelum jam mulai dan tunjukkan QR tiket. Check-in setelah jam selesai tidak dilayani.',
    ];

    /** @return array<string, string> */
    public function all(): array
    {
        $stored = Setting::query()->pluck('value', 'key')->all();

        return collect(self::DEFAULTS)
            ->map(fn (string $default, string $key) => (string) ($stored[$key] ?? $default))
            ->all();
    }

    public function get(string $key): string
    {
        return $this->all()[$key] ?? '';
    }

    /** @param array<string, string|null> $values */
    public function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            }

            Setting::query()->updateOrCreate(['key' => $key], ['value' => (string) ($value ?? '')]);
        }
    }
}
