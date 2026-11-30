<?php

namespace App\Policies;

use App\Models\OperatingHour;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class OperatingHourPolicy
{
    use ChecksBranchAccess;

    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, OperatingHour $hour): bool { return $this->inBranch($user, $hour->branch_id); }
    public function delete(User $user, OperatingHour $hour): bool { return $this->inBranch($user, $hour->branch_id); }
}