<?php

namespace App\Policies;

use App\Models\Closure;
use App\Models\User;

/**
 * Tanggal tutup (closure) per cabang/room.
 *
 * Admin cabang hanya boleh mengelola cabangnya sendiri; super admin semua cabang.
 * Pada mode "semua cabang", penulisan tetap ditolak lebih dulu oleh `writableBranchId()`
 * di controller API (422), sama seperti menu operasional lain.
 */
class ClosurePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Closure $closure): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isBranchAdmin() && (int) $closure->branch_id === (int) $user->branch_id;
    }
}
