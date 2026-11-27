<?php

namespace App\Policies;

use App\Models\RoomFacility;
use App\Models\User;

class RoomFacilityPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, RoomFacility $roomFacility): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, RoomFacility $roomFacility): bool
    {
        return true;
    }

    public function delete(User $user, RoomFacility $roomFacility): bool
    {
        return true;
    }
}