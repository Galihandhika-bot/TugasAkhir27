<?php

namespace App\Policies;

use App\Models\Bundle;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class BundlePolicy
{
    use ChecksBranchAccess;

    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Bundle $bundle): bool { return $this->inBranch($user, $bundle->branch_id); }
    public function create(User $user): bool { return true; }
    public function update(User $user, Bundle $bundle): bool { return $this->inBranch($user, $bundle->branch_id); }
    public function delete(User $user, Bundle $bundle): bool { return $this->inBranch($user, $bundle->branch_id) && !$bundle->bookings()->exists(); }
    public function deactivate(User $user, Bundle $bundle): bool { return $this->inBranch($user, $bundle->branch_id); }
}
