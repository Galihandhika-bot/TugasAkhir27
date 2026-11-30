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
     * admin cabang: hanya customer yang pernah booking di cabangnya.
     */
    private function canReach(User $user, User $target): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($target->role !== 'user') {
            return false;
        }

        $branchId = app(\App\Support\BranchContext::class)->id();

        if ($branchId === null) {
            return false;
        }

        return $target->bookings()
            ->where(function ($query) use ($branchId): void {
                $query->where('branch_id', $branchId)->orWhereNull('branch_id');
            })
            ->exists();
    }
}
