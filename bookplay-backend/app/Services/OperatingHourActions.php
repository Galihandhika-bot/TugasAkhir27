<?php

namespace App\Services;

use App\Models\OperatingHour;

/**
 * Aturan jam operasional — dipakai web (`Admin\OperatingHourController`) dan API
 * (`Api\AdminController`), supaya validasi hari, penonaktifan jam, dan pesan
 * tidak pernah berbeda antara dua kanal (A1/A6).
 */
class OperatingHourActions
{
    public const DAY_NAMES = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public function dayName(int $dayOfWeek): string
    {
        return self::DAY_NAMES[$dayOfWeek] ?? 'Day';
    }

    /**
     * Normalisasi payload: hari tutup tidak menyimpan jam.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalize(array $data, bool $isOpen): array
    {
        $data['is_open'] = $isOpen;

        if (!$isOpen) {
            $data['open_time'] = null;
            $data['close_time'] = null;
        }

        return $data;
    }

    /**
     * Hari dianggap sudah dipakai bila ada baris cabang ini **atau** baris global
     * (`branch_id` null) — sama dengan pengecekan di web.
     */
    public function duplicateExists(int $dayOfWeek, ?int $branchId, ?int $ignoreId = null): bool
    {
        return OperatingHour::query()
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where(function ($query) use ($branchId): void {
                $query->where('branch_id', $branchId)->orWhereNull('branch_id');
            })
            ->exists();
    }

    public function delete(OperatingHour $hour): string
    {
        $dayName = $hour->day_name;
        $hour->delete();

        return "Operating hours for {$dayName} removed. Bookings on that day will be rejected until it is configured again.";
    }
}
