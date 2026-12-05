<?php

namespace App\Services;

use App\Models\Closure;

/**
 * Penutupan cabang/room per tanggal (libur, perbaikan, acara).
 *
 * Dipakai jalur yang menentukan ketersediaan: cek ketersediaan pelanggan,
 * pembuatan booking, ubah jadwal, dan booking walk-in admin.
 */
class ClosureService
{
    /** Penutupan tingkat cabang (room_id null) pada tanggal tersebut. */
    public function branchClosure(int $branchId, string $date): ?Closure
    {
        return Closure::query()
            ->where('branch_id', $branchId)
            ->whereNull('room_id')
            ->whereDate('date', $date)
            ->first();
    }

    /** Penutupan untuk satu room pada tanggal tersebut. */
    public function roomClosure(int $branchId, int $roomId, string $date): ?Closure
    {
        return Closure::query()
            ->where('branch_id', $branchId)
            ->where('room_id', $roomId)
            ->whereDate('date', $date)
            ->first();
    }

    /** Alasan penutupan yang berlaku untuk room ini (cabang atau room). */
    public function blockReason(int $branchId, ?int $roomId, string $date): ?string
    {
        $branchClosure = $this->branchClosure($branchId, $date);
        if ($branchClosure !== null) {
            return $branchClosure->reason ?: 'Cabang tutup pada tanggal tersebut.';
        }

        if ($roomId !== null) {
            $roomClosure = $this->roomClosure($branchId, $roomId, $date);
            if ($roomClosure !== null) {
                return $roomClosure->reason ?: 'Ruangan tutup pada tanggal tersebut.';
            }
        }

        return null;
    }
}
