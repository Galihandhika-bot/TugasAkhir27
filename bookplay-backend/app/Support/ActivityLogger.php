<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu pintu pencatatan audit agar format log konsisten di seluruh admin.
 * Tidak pernah menggagalkan aksi utama: kegagalan log hanya ditulis ke Laravel log.
 */
class ActivityLogger
{
    public static function log(string $action, string $description, ?Model $subject = null, array $meta = []): void
    {
        try {
            $user = auth()->user();

            ActivityLog::create([
                'user_id' => $user?->id,
                'branch_id' => $user?->branchId() ?? $subject?->branch_id,
                'action' => $action,
                'description' => $description,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'meta' => $meta ?: null,
                'ip_address' => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Activity log failed: '.$e->getMessage());
        }
    }
}
