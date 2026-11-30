<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, User $target): bool
    {
        return $this->canReach($user, $target);
    }

    public function update(User $user, User $target): bool
    {
        return ! $user->is($target) && $this->canReach($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        return ! $user->is($target) && $this->canReach($user, $target);
    }

    /**
     * super_admin: semua user.
     * admin cabang: semua akun pelanggan (direktori global).
     */
    private function canReach(User $user, User $target): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($target->role !== 'user') {
            return false;
        }

        // Direktori pelanggan global; admin cabang boleh melihat/mengelola akun
        // pelanggan dari cabang mana pun. Booking tetap dibatasi per cabang.
        return $target->role === 'user' && app(\App\Support\BranchContext::class)->id() !== null;
    }
}
