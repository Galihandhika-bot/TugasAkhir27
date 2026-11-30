<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait ChecksBranchAccess
{
    /**
     * super_admin: semua cabang.
     * admin cabang: hanya cabangnya (baris tanpa cabang tetap boleh, data lama).
     */
    protected function inBranch(User $user, ?int $branchId): bool
    {
        return app(\App\Support\BranchContext::class)->allows($branchId);
    }
}
