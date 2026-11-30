<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchAccess;

class RoomPolicy
{
    use ChecksBranchAccess;

    public function before(User $user): ?bool { return $user->isAdmin() ? null : false; }
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Room $room): bool { return $this->inBranch($user, $room->branch_id); }
    public function create(User $user): bool { return true; }
    public function update(User $user, Room $room): bool { return $this->inBranch($user, $room->branch_id); }
    public function delete(User $user, Room $room): bool { return $this->inBranch($user, $room->branch_id); }
}
