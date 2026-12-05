<?php

namespace App\Services;

use App\Models\Closure;
use App\Support\ActivityLogger;

/**
 * Tanggal tutup (B4) — dipakai halaman web `Admin\ClosureController` dan API
 * (`Api\AdminController`), supaya aturan duplikat, pesan, dan log audit sama (A1/A6).
 */
class ClosureActions
{
    public function duplicateExists(int $branchId, string $date, ?int $roomId): bool
    {
        return Closure::query()
            ->where('branch_id', $branchId)
            ->whereDate('date', $date)
            ->when(
                $roomId === null,
                fn ($query) => $query->whereNull('room_id'),
                fn ($query) => $query->where('room_id', $roomId)
            )
            ->exists();
    }

    /**
     * @param  array{date: string, room_id?: int|null, reason?: string|null}  $data
     */
    public function create(int $branchId, array $data): Closure
    {
        $closure = Closure::query()->create([
            'branch_id' => $branchId,
            'room_id' => $data['room_id'] ?? null,
            'date' => $data['date'],
            'reason' => $data['reason'] ?? null,
        ]);

        ActivityLogger::log(
            'closure.create',
            'Tanggal tutup '.$data['date'].' ditambahkan'.(($data['reason'] ?? null) ? ' ('.$data['reason'].')' : '').'.',
            null,
            ['branch_id' => $branchId, 'room_id' => $data['room_id'] ?? null]
        );

        return $closure;
    }

    public function delete(Closure $closure): void
    {
        $label = $closure->date?->toDateString();

        $closure->delete();

        ActivityLogger::log('closure.delete', 'Tanggal tutup '.$label.' dihapus.');
    }

    /** @return array<string, mixed> */
    public function payload(Closure $closure): array
    {
        return [
            'id' => $closure->id,
            'date' => $closure->date?->toDateString(),
            'reason' => $closure->reason,
            'room_id' => $closure->room_id,
            'room_name' => $closure->room?->name,
            'branch_id' => $closure->branch_id,
            'branch_name' => $closure->branch?->name,
        ];
    }
}
