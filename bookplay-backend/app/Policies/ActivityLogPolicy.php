<?php

namespace App\Policies;

use App\Models\User;

/**
 * Log aktivitas — hanya admin & super admin (sama dengan `abort_unless(isAdmin)`
 * yang dulu dipakai `Admin\ActivityLogController`).
 */
class ActivityLogPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }
}
